<?php

namespace App\Services;

use App\Enums\GoodsReceiptStatus;
use App\Enums\PurchaseOrderStatus;
use App\Models\AppInterface;
use App\Models\AssetDepreciationSchedule;
use App\Models\AssetDisposal;
use App\Models\ChartOfAccount;
use App\Models\Delivery;
use App\Models\FixedAsset;
use App\Models\FixedAssetCategory;
use App\Models\GoodsReceipt;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchasePayment;
use App\Models\PurchaseReturn;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\SalesPayment;
use App\Models\SalesReturn;
use App\Models\StockDisposition;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Traits\GeneratesDocumentNumber;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class JournalService
{
    use GeneratesDocumentNumber;
    /**
     * Buat journal entry dari purchase invoice.
     * Debit: Persediaan | Credit: Hutang Usaha
     */
    public function createFromPurchaseInvoice(PurchaseInvoice $invoice): JournalEntry
    {
        $existing = JournalEntry::where('reference_type', PurchaseInvoice::class)
            ->where('reference_id', $invoice->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $invoice->loadMissing(['purchaseOrder', 'items.fixedAsset.category.account']);

        $ppnMasukan = $this->findTopInterfaceAccount(['var_ppn_masukkan', 'var_ppn_masukan']);
        if (!$ppnMasukan) {
            throw new \RuntimeException('Akun PPN Masukan (var_ppn_masukkan) belum diatur di Interface Akuntansi.');
        }

        $hutang = $this->findTopInterfaceAccount(['var_ap']);
        if (!$hutang) {
            throw new \RuntimeException('Akun Hutang Usaha (var_ap) belum diatur di Interface Akuntansi.');
        }

        if ($invoice->purchaseOrder?->isAsset()) {
            $lines = [];
            foreach ($invoice->items as $invItem) {
                $assetAcc = $invItem->fixedAsset?->category?->account;
                if (!$assetAcc) {
                    throw new \RuntimeException('Akun Aset (CoA) pada Tipe Asset belum diatur untuk asset: ' . ($invItem->fixedAsset?->name ?? 'Unknown'));
                }
                $lines[] = [
                    'account_id'  => $assetAcc->id,
                    'debit'       => (float) $invItem->subtotal,
                    'credit'      => 0,
                    'description' => 'Pembelian Asset: ' . ($invItem->fixedAsset?->name ?? ''),
                ];
            }
            if ((float) $invoice->tax_amount > 0) {
                $lines[] = ['account_id' => $ppnMasukan->id, 'debit' => $invoice->tax_amount, 'credit' => 0, 'description' => 'PPN Masukan'];
            }
            $lines[] = ['account_id' => $hutang->id, 'debit' => 0, 'credit' => $invoice->total_amount, 'description' => 'Hutang ke Supplier'];

            return $this->createEntry(
                date: $invoice->invoice_date->toDateString(),
                description: "Invoice Pembelian Asset #{$invoice->invoice_number}",
                referenceType: PurchaseInvoice::class,
                referenceId: $invoice->id,
                lines: $lines
            );
        }

        $hasGrnJournal = $invoice->goods_receipt_id && JournalEntry::where('reference_type', GoodsReceipt::class)
            ->where('reference_id', $invoice->goods_receipt_id)
            ->where('status', 'posted')
            ->exists();

        if ($hasGrnJournal) {
            $debitAccount = $this->findTopInterfaceAccount(['var_belumtertagih']);
            if (!$debitAccount) {
                throw new \RuntimeException('Akun Pembelian Belum Tertagih (var_belumtertagih) belum diatur di Interface Akuntansi.');
            }
            $debitDescription = 'Penyelesaian Pembelian Belum Tertagih';
        } else {
            $debitAccount = $this->findTopInterfaceAccount(['var_persediaan']);
            if (!$debitAccount) {
                throw new \RuntimeException('Akun Persediaan (var_persediaan) belum diatur di Interface Akuntansi.');
            }
            $debitDescription = 'Nilai Persediaan';
        }

        return $this->createEntry(
            date: $invoice->invoice_date->toDateString(),
            description: "Invoice Pembelian #{$invoice->invoice_number}",
            referenceType: PurchaseInvoice::class,
            referenceId: $invoice->id,
            lines: [
                ['account_id' => $debitAccount->id, 'debit' => $invoice->amount,     'credit' => 0, 'description' => $debitDescription],
                ['account_id' => $ppnMasukan->id,   'debit' => $invoice->tax_amount, 'credit' => 0, 'description' => 'PPN Masukan'],
                ['account_id' => $hutang->id,       'debit' => 0,                    'credit' => $invoice->total_amount, 'description' => 'Hutang ke Supplier'],
            ]
        );
    }

    /**
     * Buat journal entry dari Penerimaan Barang (LPB / GoodsReceipt) Non-Asset.
     * Debit: Persediaan (var_persediaan) | Credit: Pembelian Belum Tertagih (var_belumtertagih)
     */
    public function createFromGoodsReceipt(GoodsReceipt $goodsReceipt): ?JournalEntry
    {
        $existing = JournalEntry::where('reference_type', GoodsReceipt::class)
            ->where('reference_id', $goodsReceipt->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $goodsReceipt->loadMissing(['purchaseOrder.items.goodsReceiptItems', 'items.purchaseOrderItem']);
        if ($goodsReceipt->purchaseOrder?->isAsset()) {
            return null;
        }

        $totalValue = $this->calculateGoodsReceiptInventoryValue($goodsReceipt);

        if ($totalValue <= 0) {
            return null;
        }

        $persediaan = $this->findTopInterfaceAccount(['var_persediaan']);
        if (!$persediaan) {
            throw new \RuntimeException('Akun Persediaan (var_persediaan) belum diatur di Interface Akuntansi.');
        }

        $belumTertagih = $this->findTopInterfaceAccount(['var_belumtertagih']);
        if (!$belumTertagih) {
            throw new \RuntimeException('Akun Pembelian Belum Tertagih (var_belumtertagih) belum diatur di Interface Akuntansi.');
        }

        $entryDate = $goodsReceipt->received_date
            ? Carbon::parse($goodsReceipt->received_date)->toDateString()
            : now()->toDateString();

        $entry = $this->createEntry(
            date: $entryDate,
            description: "Penerimaan Barang #{$goodsReceipt->receipt_number}" . ($goodsReceipt->purchaseOrder ? " (PO #{$goodsReceipt->purchaseOrder->po_number})" : ''),
            referenceType: GoodsReceipt::class,
            referenceId: $goodsReceipt->id,
            lines: [
                ['account_id' => $persediaan->id,    'debit' => $totalValue, 'credit' => 0,           'description' => 'Nilai Persediaan Barang Diterima'],
                ['account_id' => $belumTertagih->id, 'debit' => 0,           'credit' => $totalValue, 'description' => 'Pembelian Belum Tertagih'],
            ]
        );

        return $this->postEntry($entry);
    }

    /**
     * Hitung harga satuan neto (setelah diskon item & prorata diskon header PO, sebelum pajak)
     * untuk acuan HPP / stok masuk pada Penerimaan Barang.
     */
    public function calculatePoItemNetUnitCost(PurchaseOrder $po, PurchaseOrderItem $poItem): float
    {
        $po->loadMissing('items');

        $totalOrderSubtotal = (float) $po->items->sum('subtotal');
        $poTotalAmount = (float) ($po->total_amount ?? 0);
        $poTotalTax = (float) ($po->tax_amount ?? 0);
        $headerDiscountAmount = (float) ($po->discount_amount ?? 0);

        $poDpp = $poTotalAmount > 0
            ? max(0.0, round($poTotalAmount - $poTotalTax, 2))
            : max(0.0, round($totalOrderSubtotal - $headerDiscountAmount, 2));

        $unitAfterItemDisc = (float) $poItem->unit_price * (1 - ((float) ($poItem->discount_percent ?? 0) / 100));

        if ($totalOrderSubtotal > 0) {
            $ratio = min(1.0, max(0.0, $poDpp / $totalOrderSubtotal));
            return round($unitAfterItemDisc * $ratio, 2);
        }

        return round($unitAfterItemDisc, 2);
    }

    /**
     * Hitung nilai total persediaan (DPP neto: total - pajak, setelah diskon item & prorata diskon header PO)
     * untuk jurnal Penerimaan Barang, konsisten dengan PurchaseInvoiceService.
     */
    public function calculateGoodsReceiptInventoryValue(GoodsReceipt $goodsReceipt): float
    {
        $goodsReceipt->loadMissing(['purchaseOrder.items.goodsReceiptItems', 'items.purchaseOrderItem']);
        $po = $goodsReceipt->purchaseOrder;

        if (!$po) {
            return round((float) $goodsReceipt->items->sum(
                fn ($item) => (float) $item->qty_received * (float) $item->unit_cost
            ), 2);
        }

        $subtotalGrn = $this->computeGrnItemsNetSubtotal($goodsReceipt);
        if ($subtotalGrn <= 0) {
            return 0.0;
        }

        $totalOrderSubtotal = (float) $po->items->sum('subtotal');
        $poTotalTax = (float) ($po->tax_amount ?? 0);
        $poTotalAmount = (float) ($po->total_amount ?? 0);
        $headerDiscountAmount = (float) ($po->discount_amount ?? 0);

        $poDpp = $poTotalAmount > 0
            ? max(0.0, round($poTotalAmount - $poTotalTax, 2))
            : max(0.0, round($totalOrderSubtotal - $headerDiscountAmount, 2));

        if ($headerDiscountAmount <= 0 && $totalOrderSubtotal > $poDpp) {
            $headerDiscountAmount = round($totalOrderSubtotal - $poDpp, 2);
        }

        if ($totalOrderSubtotal <= 0) {
            return $poDpp > 0 ? $poDpp : round($subtotalGrn, 2);
        }

        $isIntegerRupiah = (round($poTotalTax) == $poTotalTax)
            && (round($totalOrderSubtotal) == $totalOrderSubtotal)
            && (round($headerDiscountAmount) == $headerDiscountAmount);
        $dec = $isIntegerRupiah ? 0 : 2;

        $otherGrns = GoodsReceipt::with('items.purchaseOrderItem')
            ->where('purchase_order_id', $po->id)
            ->where('id', '!=', $goodsReceipt->id)
            ->where('status', '!=', GoodsReceiptStatus::Rejected->value)
            ->get();

        $otherPostedJournals = JournalEntry::with('lines')
            ->where('reference_type', GoodsReceipt::class)
            ->whereIn('reference_id', $otherGrns->pluck('id'))
            ->where('status', 'posted')
            ->get()
            ->keyBy('reference_id');

        $usedGrnSubtotal = 0.0;
        $usedHeaderDiscount = 0.0;
        $otherUnjournaledGrnsCount = 0;

        foreach ($otherGrns as $otherGrn) {
            $otherBaseSubtotal = $this->computeGrnItemsNetSubtotal($otherGrn);
            $postedEntry = $otherPostedJournals->get($otherGrn->id);

            if (!$postedEntry) {
                if (!($otherGrn->status === GoodsReceiptStatus::Confirmed && $otherBaseSubtotal <= 0)) {
                    $otherUnjournaledGrnsCount++;
                }
                continue;
            }

            $otherPostedDpp = (float) $postedEntry->lines->sum('debit');
            $usedGrnSubtotal += $otherBaseSubtotal;
            $usedHeaderDiscount += max(0.0, round($otherBaseSubtotal - $otherPostedDpp, 2));
        }

        $poFullyReceived = $po->items->every(function ($item) {
            return ($item->qty_received + $item->qty_rejected) >= $item->qty_ordered;
        });

        $isLastGrnForPo = ($otherUnjournaledGrnsCount === 0) && (
            $poFullyReceived
            || $po->status === PurchaseOrderStatus::Done
            || round($subtotalGrn + $usedGrnSubtotal, 2) >= round($totalOrderSubtotal, 2)
        );

        if ($isLastGrnForPo && $usedGrnSubtotal <= 0 && round($subtotalGrn, 2) === round($totalOrderSubtotal, 2) && $poTotalAmount > 0) {
            return max(0.0, round($poTotalAmount - $poTotalTax, $dec));
        }

        if ($isLastGrnForPo && $headerDiscountAmount > 0) {
            $proratedHeaderDiscount = max(0.0, round($headerDiscountAmount - $usedHeaderDiscount, $dec));
        } else {
            $proratedHeaderDiscount = round(($subtotalGrn / $totalOrderSubtotal) * $headerDiscountAmount, $dec);
        }

        return max(0.0, round($subtotalGrn - $proratedHeaderDiscount, $dec));
    }

    /**
     * Hitung subtotal item LPB setelah diskon item (sebelum prorata diskon header PO & pajak).
     */
    private function computeGrnItemsNetSubtotal(GoodsReceipt $grn): float
    {
        $subtotal = 0.0;
        foreach ($grn->items as $grnItem) {
            $qty = (int) $grnItem->qty_received;
            if ($qty <= 0) {
                continue;
            }
            $poItem = $grnItem->purchaseOrderItem;
            if ($poItem) {
                $lineBase = $qty * (float) $poItem->unit_price;
                $disc = $lineBase * ((float) ($poItem->discount_percent ?? 0) / 100);
                $subtotal += ($lineBase - $disc);
            } else {
                $subtotal += $qty * (float) $grnItem->unit_cost;
            }
        }

        return $subtotal;
    }

    /**
     * Ambil akun Hutang Usaha dari Interface Akuntansi (var_ap).
     */
    public function getHutangAccount(): ChartOfAccount
    {
        $interface = AppInterface::where('status', true)
            ->whereHas('interfaceVariable', function ($q) {
                $q->where('status', true)
                    ->where(function ($sub) {
                        $sub->whereRaw('LOWER(value1) = ?', ['var_ap'])
                            ->orWhereRaw('LOWER(code) = ?', ['var_ap']);
                    });
            })
            ->with(['details' => function ($q) {
                $q->where('status', true)->with('chartOfAccount');
            }])
            ->first();

        if ($interface && $interface->details->isNotEmpty()) {
            $coa = $interface->details->first()?->chartOfAccount;
            if ($coa && $coa->is_active) {
                return $coa;
            }
        }

        throw new \RuntimeException("Akun Pembayaran Hutang (var_ap) belum di-setting pada Interface Akuntansi. Silakan atur terlebih dahulu di menu Interface Akuntansi.");
    }

    /**
     * Buat journal entry dari purchase payment.
     * Debit: Hutang Usaha | Credit: Kas/Bank
     */
    public function createFromPurchasePayment(PurchasePayment $payment): JournalEntry
    {
        $existing = JournalEntry::where('reference_type', PurchasePayment::class)
            ->where('reference_id', $payment->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        if (!$payment->chart_of_account_id) {
            throw new \RuntimeException("Akun Kas / Bank pada Pembayaran Hutang belum dipilih.");
        }

        $hutang = $this->getHutangAccount();
        $kasAccountId = $payment->chart_of_account_id;
        $isKas = ($payment->payment_type === 'kas' || $payment->method === 'cash');

        return $this->createEntry(
            date: $payment->payment_date->toDateString(),
            description: "Pembayaran Hutang #{$payment->purchaseInvoice->invoice_number}",
            referenceType: PurchasePayment::class,
            referenceId: $payment->id,
            lines: [
                ['account_id' => $hutang->id,   'debit' => $payment->amount, 'credit' => 0,              'description' => 'Pelunasan Hutang'],
                ['account_id' => $kasAccountId, 'debit' => 0,                'credit' => $payment->amount, 'description' => $isKas ? 'Kas Keluar' : 'Bank Keluar'],
            ]
        );
    }

    /**
     * Update journal entry dari purchase payment saat diedit.
     */
    public function updateFromPurchasePayment(PurchasePayment $payment): JournalEntry
    {
        $existing = JournalEntry::where('reference_type', PurchasePayment::class)
            ->where('reference_id', $payment->id)
            ->first();

        if (!$existing) {
            $entry = $this->createFromPurchasePayment($payment);
            return $this->postEntry($entry);
        }

        if (!$payment->chart_of_account_id) {
            throw new \RuntimeException("Akun Kas / Bank pada Pembayaran Hutang belum dipilih.");
        }

        $payment->loadMissing(['purchaseInvoice']);
        $hutang = $this->getHutangAccount();
        $kasAccountId = $payment->chart_of_account_id;
        $isKas = ($payment->payment_type === 'kas' || $payment->method === 'cash');

        app(AccountingPeriodService::class)->assertDateNotLocked(Carbon::parse($payment->payment_date));

        return DB::transaction(function () use ($existing, $payment, $hutang, $kasAccountId, $isKas) {
            $existing->update([
                'entry_date'  => $payment->payment_date->toDateString(),
                'description' => "Pembayaran Hutang #{$payment->purchaseInvoice->invoice_number}",
                'status'      => 'posted',
                'posted_by'   => Auth::id() ?? 1,
                'posted_at'   => now(),
            ]);

            $existing->lines()->delete();

            JournalLine::create([
                'journal_entry_id'    => $existing->id,
                'chart_of_account_id' => $hutang->id,
                'debit'               => $payment->amount,
                'credit'              => 0,
                'description'         => 'Pelunasan Hutang',
            ]);

            JournalLine::create([
                'journal_entry_id'    => $existing->id,
                'chart_of_account_id' => $kasAccountId,
                'debit'               => 0,
                'credit'              => $payment->amount,
                'description'         => $isKas ? 'Kas Keluar' : 'Bank Keluar',
            ]);

            return $existing->fresh(['lines.chartOfAccount']);
        });
    }

    /**
     * Buat journal entry dari sales invoice.
     * Debit: Piutang Usaha | Credit: Penjualan
     * Debit: HPP          | Credit: Persediaan
     */
    /**
     * Buat journal entry dari Surat Jalan (Delivery Order).
     * Debit: Barang Terkirim (var_barang_terkirim) | Credit: Persediaan (var_persediaan)
     */
    public function createFromDelivery(Delivery $delivery): ?JournalEntry
    {
        $existing = JournalEntry::where('reference_type', Delivery::class)
            ->where('reference_id', $delivery->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $delivery->loadMissing(['salesOrder', 'items.salesOrderItem.product']);

        $movementCogs = (float) \App\Models\StockMovement::where('reference_type', Delivery::class)
            ->where('reference_id', $delivery->id)
            ->where('type', 'out')
            ->selectRaw('SUM(ABS(quantity) * unit_cost) as total_cogs')
            ->value('total_cogs');

        $stockService = app(StockService::class);
        $cogs = $movementCogs > 0
            ? round($movementCogs, 2)
            : round((float) $delivery->items->sum(
                fn ($item) => (float) $item->qty_delivered * $stockService->getMovingAverageCost(
                    (int) ($item->salesOrderItem?->product_id ?? 0),
                    $delivery->warehouse_id ? (int) $delivery->warehouse_id : null
                )
            ), 2);

        if ($cogs <= 0) {
            return null;
        }

        $barangTerkirim = $this->findTopInterfaceAccount(['var_barang_terkirim', 'var_barangterkirim']);
        if (!$barangTerkirim) {
            throw new \RuntimeException('Akun Barang Terkirim (var_barang_terkirim) belum diatur di Interface Akuntansi.');
        }

        $persediaan = $this->findTopInterfaceAccount(['var_persediaan']);
        if (!$persediaan) {
            throw new \RuntimeException('Akun Persediaan (var_persediaan) belum diatur di Interface Akuntansi.');
        }

        $entryDate = $delivery->delivery_date
            ? Carbon::parse($delivery->delivery_date)->toDateString()
            : now()->toDateString();

        $entry = $this->createEntry(
            date: $entryDate,
            description: "Surat Jalan #{$delivery->delivery_number}" . ($delivery->salesOrder ? " (SO #{$delivery->salesOrder->so_number})" : ''),
            referenceType: Delivery::class,
            referenceId: $delivery->id,
            lines: [
                ['account_id' => $barangTerkirim->id, 'debit' => $cogs, 'credit' => 0,     'description' => 'Barang Terkirim (Pengiriman)'],
                ['account_id' => $persediaan->id,     'debit' => 0,     'credit' => $cogs, 'description' => 'Pengurangan Persediaan Pengiriman'],
            ]
        );

        return $this->postEntry($entry);
    }

    /**
     * Buat journal entry dari Sales Invoice.
     * Debit: Piutang Usaha (var_ar) | Credit: Penjualan (var_penjualan) + PPN Keluaran (var_ppn_keluaran)
     * Debit: HPP (var_hpp)          | Credit: Barang Terkirim (var_barang_terkirim) [atau Persediaan jika SJ lama]
     */
    public function createFromSalesInvoice(SalesInvoice $invoice, float $cogs): JournalEntry
    {
        $existing = JournalEntry::where('reference_type', SalesInvoice::class)
            ->where('reference_id', $invoice->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $piutang = $this->findTopInterfaceAccount(['var_ar']);
        if (!$piutang) {
            throw new \RuntimeException('Akun Piutang Usaha (var_ar) belum diatur di Interface Akuntansi.');
        }

        $penjualan = $this->findTopInterfaceAccount(['var_penjualan']);
        if (!$penjualan) {
            throw new \RuntimeException('Akun Penjualan (var_penjualan) belum diatur di Interface Akuntansi.');
        }

        $ppnKeluaran = $this->findTopInterfaceAccount(['var_ppn_keluaran']);
        if (!$ppnKeluaran) {
            throw new \RuntimeException('Akun PPN Keluaran (var_ppn_keluaran) belum diatur di Interface Akuntansi.');
        }

        $lines = [
            ['account_id' => $piutang->id, 'debit' => $invoice->total_amount, 'credit' => 0, 'description' => 'Piutang Customer'],
        ];

        $creditInventoryAccount = null;
        $creditInventoryDesc = null;

        if ($cogs > 0) {
            $hpp = $this->findTopInterfaceAccount(['var_hpp']);
            if (!$hpp) {
                throw new \RuntimeException('Akun HPP (var_hpp) belum diatur di Interface Akuntansi.');
            }

            $hasDeliveryJournal = $invoice->delivery_id && JournalEntry::where('reference_type', Delivery::class)
                ->where('reference_id', $invoice->delivery_id)
                ->where('status', 'posted')
                ->exists();

            if ($hasDeliveryJournal) {
                $barangTerkirim = $this->findTopInterfaceAccount(['var_barang_terkirim', 'var_barangterkirim']);
                if (!$barangTerkirim) {
                    throw new \RuntimeException('Akun Barang Terkirim (var_barang_terkirim) belum diatur di Interface Akuntansi.');
                }
                $creditInventoryAccount = $barangTerkirim;
                $creditInventoryDesc = 'Penyelesaian Barang Terkirim';
            } else {
                $creditInventoryAccount = $this->findTopInterfaceAccount(['var_persediaan']) ?? $this->findAccount('1-1400');
                $creditInventoryDesc = 'Pengurangan Persediaan';
            }

            $lines[] = ['account_id' => $hpp->id, 'debit' => $cogs, 'credit' => 0, 'description' => 'Harga Pokok Penjualan'];
        }

        $lines[] = ['account_id' => $penjualan->id, 'debit' => 0, 'credit' => $invoice->amount, 'description' => 'Pendapatan Penjualan'];

        if ((float) $invoice->tax_amount > 0) {
            $lines[] = ['account_id' => $ppnKeluaran->id, 'debit' => 0, 'credit' => $invoice->tax_amount, 'description' => 'PPN Keluaran'];
        }

        if ($creditInventoryAccount && $cogs > 0) {
            $lines[] = ['account_id' => $creditInventoryAccount->id, 'debit' => 0, 'credit' => $cogs, 'description' => $creditInventoryDesc];
        }

        return $this->createEntry(
            date: $invoice->invoice_date->toDateString(),
            description: "Invoice Penjualan #{$invoice->invoice_number}",
            referenceType: SalesInvoice::class,
            referenceId: $invoice->id,
            lines: $lines
        );
    }

    /**
     * Ambil akun Piutang Usaha dari Interface Akuntansi (var_ar).
     */
    public function getPiutangAccount(): ChartOfAccount
    {
        $interface = AppInterface::where('status', true)
            ->whereHas('interfaceVariable', function ($q) {
                $q->where('status', true)
                    ->where(function ($sub) {
                        $sub->whereRaw('LOWER(value1) = ?', ['var_ar'])
                            ->orWhereRaw('LOWER(code) = ?', ['var_ar']);
                    });
            })
            ->with(['details' => function ($q) {
                $q->where('status', true)->with('chartOfAccount');
            }])
            ->first();

        if ($interface && $interface->details->isNotEmpty()) {
            $coa = $interface->details->first()?->chartOfAccount;
            if ($coa && $coa->is_active) {
                return $coa;
            }
        }

        throw new \RuntimeException("Akun Pembayaran Piutang (var_ar) belum di-setting pada Interface Akuntansi. Silakan atur terlebih dahulu di menu Interface Akuntansi.");
    }

    /**
     * Buat journal entry dari sales payment.
     * Debit: Kas/Bank | Credit: Piutang Usaha
     */
    public function createFromSalesPayment(SalesPayment $payment): JournalEntry
    {
        $existing = JournalEntry::where('reference_type', SalesPayment::class)
            ->where('reference_id', $payment->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        if (!$payment->chart_of_account_id) {
            throw new \RuntimeException("Akun Kas / Bank pada Pembayaran Piutang belum dipilih.");
        }

        $kasId = $payment->chart_of_account_id;
        $piutang = $this->getPiutangAccount();
        $kasDesc = ($payment->payment_type === 'bank' || $payment->method !== 'cash') ? 'Bank Masuk' : 'Kas Masuk';

        return $this->createEntry(
            date: $payment->payment_date->toDateString(),
            description: "Penerimaan Pembayaran #{$payment->salesInvoice->invoice_number}",
            referenceType: SalesPayment::class,
            referenceId: $payment->id,
            lines: [
                ['account_id' => $kasId,       'debit' => $payment->amount, 'credit' => 0,               'description' => $kasDesc],
                ['account_id' => $piutang->id, 'debit' => 0,                'credit' => $payment->amount, 'description' => 'Pelunasan Piutang'],
            ]
        );
    }

    /**
     * Update journal entry dari sales payment saat diedit.
     */
    public function updateFromSalesPayment(SalesPayment $payment): JournalEntry
    {
        $existing = JournalEntry::where('reference_type', SalesPayment::class)
            ->where('reference_id', $payment->id)
            ->first();

        if (!$existing) {
            $entry = $this->createFromSalesPayment($payment);
            return $this->postEntry($entry);
        }

        if (!$payment->chart_of_account_id) {
            throw new \RuntimeException("Akun Kas / Bank pada Pembayaran Piutang belum dipilih.");
        }

        $payment->loadMissing(['salesInvoice']);
        $kasId = $payment->chart_of_account_id;
        $piutang = $this->getPiutangAccount();
        $kasDesc = ($payment->payment_type === 'bank' || $payment->method !== 'cash') ? 'Bank Masuk' : 'Kas Masuk';

        app(AccountingPeriodService::class)->assertDateNotLocked(Carbon::parse($payment->payment_date));

        return DB::transaction(function () use ($existing, $payment, $kasId, $piutang, $kasDesc) {
            $existing->update([
                'entry_date'  => $payment->payment_date->toDateString(),
                'description' => "Penerimaan Pembayaran #{$payment->salesInvoice->invoice_number}",
                'status'      => 'posted',
                'posted_by'   => Auth::id() ?? 1,
                'posted_at'   => now(),
            ]);

            $existing->lines()->delete();

            JournalLine::create([
                'journal_entry_id'    => $existing->id,
                'chart_of_account_id' => $kasId,
                'debit'               => $payment->amount,
                'credit'              => 0,
                'description'         => $kasDesc,
            ]);

            JournalLine::create([
                'journal_entry_id'    => $existing->id,
                'chart_of_account_id' => $piutang->id,
                'debit'               => 0,
                'credit'              => $payment->amount,
                'description'         => 'Pelunasan Piutang',
            ]);

            return $existing->fresh(['lines.chartOfAccount']);
        });
    }

    /**
     * Buat journal entry dari retur pembelian (Purchase Return).
     *
     * Logika:
     * - Per item retur: lookup SEMUA invoice items terkait LPB item ybs (->get(), bukan ->first())
     * - qty_to_reverse = min(qty_returned, total_invoiced - total_reversed)  → anti double-reversal
     * - Nominal dari stored subtotal/tax_amount (weighted average) → sudah termasuk prorate diskon header
     * - reversed_qty di-increment FIFO per invoice item
     * - Item 'accepted' → kredit Persediaan, item 'rejected' → kredit Retur Pembelian
     * - Idempotency: skip jika JournalEntry sudah pernah dibuat untuk retur ini
     * - Semua angka di-round(2) untuk menghindari akumulasi selisih pembulatan
     *
     * Debit : Hutang Usaha (2-1100)
     * Kredit: PPN Masukan (1-1500)
     * Kredit: Persediaan (1-1400) — jika source_type='accepted'
     * Kredit: Retur Pembelian (5-1200) — jika source_type='rejected'
     */
    /**
     * Buat journal entry dari Retur Pembelian (PurchaseReturn) untuk barang yang sudah masuk stok.
     *
     * Debit: Pembelian Belum Tertagih (var_belumtertagih)
     * Kredit: Persediaan (var_persediaan)
     */
    public function createFromPurchaseReturn(PurchaseReturn $return): ?JournalEntry
    {
        $existing = JournalEntry::where('reference_type', PurchaseReturn::class)
            ->where('reference_id', $return->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $return->loadMissing(['items', 'goodsReceipt']);

        $totalReturnValue = round((float) $return->items
            ->where('source_type', 'accepted')
            ->sum(fn ($item) => (float) $item->qty * (float) $item->unit_cost), 2);

        if ($totalReturnValue <= 0) {
            return null;
        }

        $persediaan = $this->findTopInterfaceAccount(['var_persediaan']);
        if (!$persediaan) {
            throw new \RuntimeException('Akun Persediaan (var_persediaan) belum diatur di Interface Akuntansi.');
        }

        $belumTertagih = $this->findTopInterfaceAccount(['var_belumtertagih']);
        if (!$belumTertagih) {
            throw new \RuntimeException('Akun Pembelian Belum Tertagih (var_belumtertagih) belum diatur di Interface Akuntansi.');
        }

        $entryDate = $return->return_date
            ? Carbon::parse($return->return_date)->toDateString()
            : now()->toDateString();

        $entry = $this->createEntry(
            date: $entryDate,
            description: "Retur Pembelian #{$return->return_number}" . ($return->goodsReceipt ? " (LPB #{$return->goodsReceipt->receipt_number})" : ''),
            referenceType: PurchaseReturn::class,
            referenceId: $return->id,
            lines: [
                ['account_id' => $belumTertagih->id, 'debit' => $totalReturnValue, 'credit' => 0,                 'description' => 'Pengurangan Pembelian Belum Tertagih'],
                ['account_id' => $persediaan->id,    'debit' => 0,                 'credit' => $totalReturnValue, 'description' => 'Pengurangan Persediaan Retur Pembelian'],
            ]
        );

        return $this->postEntry($entry);
    }

    /**
     * Buat journal entry dari retur penjualan (Sales Return).
     *
     * Logika:
     * - Per item retur: lookup SEMUA invoice items terkait delivery_item_id ybs
     * - qty_to_reverse = min(qty_returned, total_invoiced - total_reversed)
     * - DPP & PPN dari stored subtotal/tax_amount (weighted average)
     * - COGS dari stored cogs_amount (snapshot, proporsional)
     * - Kondisi 'baik' → debet Persediaan + kredit HPP (barang masuk stok sellable)
     * - Kondisi 'rusak' → skip sisi Persediaan & HPP (barang masuk karantina)
     * - Idempotency + anti double-reversal + round(2)
     *
     * Debit : Retur Penjualan (4-1200) + PPN Keluaran (2-1400) [+ Persediaan jika baik]
     * Kredit: Piutang Usaha (1-1200) [+ HPP jika baik]
     */
    /**
     * Buat journal entry dari Retur Penjualan (SalesReturn) untuk barang kondisi baik yang kembali ke stok.
     *
     * Debit: Persediaan (var_persediaan)
     * Kredit: Barang Terkirim (var_barang_terkirim)
     */
    public function createFromSalesReturn(SalesReturn $return): ?JournalEntry
    {
        $existing = JournalEntry::where('reference_type', SalesReturn::class)
            ->where('reference_id', $return->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $return->loadMissing(['items.product', 'delivery']);

        $totalReturnCost = round((float) $return->items
            ->where('condition', 'baik')
            ->sum(fn ($item) => (float) $item->qty * (float) ($item->product?->purchase_price ?? 0)), 2);

        if ($totalReturnCost <= 0) {
            return null;
        }

        $persediaan = $this->findTopInterfaceAccount(['var_persediaan']);
        if (!$persediaan) {
            throw new \RuntimeException('Akun Persediaan (var_persediaan) belum diatur di Interface Akuntansi.');
        }

        $barangTerkirim = $this->findTopInterfaceAccount(['var_barang_terkirim', 'var_barangterkirim']);
        if (!$barangTerkirim) {
            throw new \RuntimeException('Akun Barang Terkirim (var_barang_terkirim) belum diatur di Interface Akuntansi.');
        }

        $entryDate = $return->return_date
            ? Carbon::parse($return->return_date)->toDateString()
            : now()->toDateString();

        $entry = $this->createEntry(
            date: $entryDate,
            description: "Retur Penjualan #{$return->return_number}" . ($return->delivery ? " (SJ #{$return->delivery->delivery_number})" : ''),
            referenceType: SalesReturn::class,
            referenceId: $return->id,
            lines: [
                ['account_id' => $persediaan->id,     'debit' => $totalReturnCost, 'credit' => 0,                'description' => 'Pengembalian Persediaan (Barang Baik)'],
                ['account_id' => $barangTerkirim->id, 'debit' => 0,                'credit' => $totalReturnCost, 'description' => 'Pengurangan Barang Terkirim Retur Penjualan'],
            ]
        );

        return $this->postEntry($entry);
    }

    /**
     * Buat journal entry dari penyelesaian barang karantina (Stock Disposition).
     *
     * Logika:
     * - write_off: Debet Kerugian Persediaan Rusak (5-1300), Kredit Persediaan (1-1400)
     * - sold_as_reject: Debet Kas (1-1100), Kredit Pendapatan Penjualan Reject (4-1400),
     *                   Debet HPP Penjualan Reject (5-1400), Kredit Persediaan (1-1400)
     */
    public function createFromStockDisposition(StockDisposition $disposition): JournalEntry
    {
        $existing = JournalEntry::where('reference_type', StockDisposition::class)
            ->where('reference_id', $disposition->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $disposition->load(['product', 'warehouse']);

        $totalCost  = round((float) $disposition->qty * (float) $disposition->unit_cost, 2);
        $persediaan = $this->findAccount('1-1400'); // Persediaan Barang

        if ($disposition->resolution_type === 'write_off') {
            $kerugian = $this->findAccount('5-1300'); // Kerugian Persediaan Rusak

            $lines = [
                ['account_id' => $kerugian->id,   'debit' => $totalCost, 'credit' => 0,          'description' => "Penghapusan Stok Rusak {$disposition->product->name}"],
                ['account_id' => $persediaan->id, 'debit' => 0,          'credit' => $totalCost, 'description' => "Pengurangan Persediaan (Write Off)"],
            ];
            $desc = "Write-off Stok Rusak #{$disposition->disposition_number}";
        } else {
            $saleAmount = round((float) $disposition->qty * (float) ($disposition->sale_price ?? 0), 2);
            $kas        = $this->findAccount('1-1100'); // Kas / Bank
            $pendapatan = $this->findAccount('4-1400'); // Pendapatan Penjualan Reject
            $hppReject  = $this->findAccount('5-1400'); // HPP Penjualan Reject

            $lines = [
                ['account_id' => $kas->id,        'debit' => $saleAmount, 'credit' => 0,          'description' => "Penerimaan Kas Penjualan Reject {$disposition->product->name}"],
                ['account_id' => $pendapatan->id, 'debit' => 0,           'credit' => $saleAmount, 'description' => "Pendapatan Penjualan Reject"],
                ['account_id' => $hppReject->id,  'debit' => $totalCost,  'credit' => 0,          'description' => "HPP Penjualan Reject"],
                ['account_id' => $persediaan->id, 'debit' => 0,           'credit' => $totalCost,  'description' => "Pengurangan Persediaan (Sold as Reject)"],
            ];
            $desc = "Penjualan Barang Reject #{$disposition->disposition_number}";
        }

        $entry = $this->createEntry(
            date: $disposition->disposed_at->toDateString(),
            description: $desc,
            referenceType: StockDisposition::class,
            referenceId: $disposition->id,
            lines: $lines
        );

        return $this->postEntry($entry);
    }

    /**
     * Buat journal entry dari dokumen Stock Opname (teragregasi per sesi opname).
     *
     * Logika:
     * - Defisit: Debet Kerugian Selisih Stok Opname (5-1600), Kredit Persediaan (1-1400)
     * - Surplus: Debet Persediaan (1-1400), Kredit Pendapatan Selisih Stok Opname (4-1500)
     *
     * Menjamin nominal selalu absolut (tidak pernah negatif) dan mengabaikan produk bernilai Rp0.
     */
    public function createFromStockOpname(StockOpname $opname): ?JournalEntry
    {
        // Idempotency guard pada level dokumen Stock Opname
        $existing = JournalEntry::where('reference_type', StockOpname::class)
            ->where('reference_id', $opname->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $opname->loadMissing(['items.product', 'warehouse', 'adjustmentAccount']);

        $lines = [];
        $persediaan = $this->findTopInterfaceAccount(['var_persediaan']) ?? $this->findAccount('1-1400'); // Persediaan Barang (var_persediaan paling atas)
        $adjustmentCoa = $opname->adjustmentAccount;

        $isPlusCoa = fn ($coa) => $coa && ($coa->type === 'revenue' || str_starts_with((string) $coa->code, '4'));
        $isMinusCoa = fn ($coa) => $coa && ($coa->type === 'expense' || str_starts_with((string) $coa->code, '5'));

        $adjInterfaces = \App\Models\AppInterface::where('status', true)
            ->whereHas('interfaceVariable', function ($q) {
                $vars = ['var_adjustment_stock', 'var_stock_adjustment', 'var_akun_stock_adjustment', 'var_penyesuaian_stok'];
                $q->where('status', true)
                    ->where(fn ($sub) => $sub->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(value1)'), $vars)
                        ->orWhereIn(\Illuminate\Support\Facades\DB::raw('LOWER(code)'), $vars));
            })
            ->with(['details' => fn ($q) => $q->where('status', true)->orderBy('id')->with('chartOfAccount')])
            ->get()
            ->flatMap(fn ($iface) => $iface->details->map(fn ($d) => $d->chartOfAccount))
            ->filter(fn ($coa) => $coa && $coa->is_active);

        $kerugian   = $isMinusCoa($adjustmentCoa)
            ? $adjustmentCoa
            : ($adjInterfaces->first($isMinusCoa) ?? $adjustmentCoa ?? $this->findAccount('5-1600'));
        $pendapatan = $isPlusCoa($adjustmentCoa)
            ? $adjustmentCoa
            : ($adjInterfaces->first($isPlusCoa) ?? $adjustmentCoa ?? $this->findAccount('4-1500'));

        $recordedMovements = \App\Models\StockMovement::where('reference_type', StockOpname::class)
            ->where('reference_id', $opname->id)
            ->get()
            ->keyBy('product_id');

        foreach ($opname->items as $item) {
            $selisih = $item->physical_qty - $item->system_qty;
            if ($selisih === 0) {
                continue;
            }

            $unitCost = (float) ($recordedMovements->get($item->product_id)?->unit_cost ?? 0);
            if ($unitCost <= 0) {
                $unitCost = (float) ($item->product->purchase_price ?? 0);
            }
            if ($unitCost <= 0) {
                // Lewati item bernilai 0 untuk mencegah jurnal Rp0
                continue;
            }

            $absAmount = round(abs($selisih) * $unitCost, 2);
            if ($absAmount <= 0) {
                continue;
            }

            $productName = $item->product->name ?? 'Produk #' . $item->product_id;

            if ($selisih < 0) {
                // DEFISIT -> Beban Kerugian bertambah (Debit), Persediaan berkurang (Kredit)
                $lines[] = [
                    'account_id'  => $kerugian->id,
                    'debit'       => $absAmount,
                    'credit'      => 0,
                    'description' => "Beban Selisih Kurang Stok Opname - {$productName} (" . abs($selisih) . " unit)",
                ];
                $lines[] = [
                    'account_id'  => $persediaan->id,
                    'debit'       => 0,
                    'credit'      => $absAmount,
                    'description' => "Pengurangan Persediaan Stok Opname - {$productName} (" . abs($selisih) . " unit)",
                ];
            } else {
                // SURPLUS -> Persediaan bertambah (Debit), Pendapatan bertambah (Kredit)
                $lines[] = [
                    'account_id'  => $persediaan->id,
                    'debit'       => $absAmount,
                    'credit'      => 0,
                    'description' => "Penambahan Persediaan Stok Opname - {$productName} (" . abs($selisih) . " unit)",
                ];
                $lines[] = [
                    'account_id'  => $pendapatan->id,
                    'debit'       => 0,
                    'credit'      => $absAmount,
                    'description' => "Pendapatan Selisih Lebih Stok Opname - {$productName} (" . abs($selisih) . " unit)",
                ];
            }
        }

        if (empty($lines)) {
            return null;
        }

        $warehouseName = $opname->warehouse->name ?? 'Gudang #' . $opname->warehouse_id;
        $entry = $this->createEntry(
            date: $opname->opname_date?->toDateString() ?? now()->toDateString(),
            description: "Penyesuaian Stok Opname #{$opname->opname_number} ({$warehouseName})",
            referenceType: StockOpname::class,
            referenceId: $opname->id,
            lines: $lines
        );

        return $this->postEntry($entry);
    }

    /**
     * Ambil akun aktif paling atas (urutan detail pertama) dari Interface Akuntansi.
     */
    private function findTopInterfaceAccount(array $lowerNames): ?ChartOfAccount
    {
        $interface = AppInterface::where('status', true)
            ->whereHas('interfaceVariable', function ($q) use ($lowerNames) {
                $q->where('status', true)
                    ->where(function ($sub) use ($lowerNames) {
                        $sub->whereIn(DB::raw('LOWER(value1)'), $lowerNames)
                            ->orWhereIn(DB::raw('LOWER(code)'), $lowerNames);
                    });
            })
            ->with(['details' => function ($q) {
                $q->where('status', true)->orderBy('id')->with('chartOfAccount');
            }])
            ->first();

        if (!$interface) {
            return null;
        }

        foreach ($interface->details as $detail) {
            $coa = $detail->chartOfAccount;
            if ($coa && $coa->is_active) {
                return $coa;
            }
        }

        return null;
    }

    /**
     * Buat journal entry dari single StockOpnameItem (mendukung pemanggilan per baris item).
     */
    public function createFromStockAdjustment(StockOpnameItem $item): ?JournalEntry
    {
        $existing = JournalEntry::where('reference_type', StockOpnameItem::class)
            ->where('reference_id', $item->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $item->loadMissing(['product', 'stockOpname']);

        $selisih = $item->physical_qty - $item->system_qty;
        if ($selisih === 0) {
            return null;
        }

        $unitCost = (float) ($item->product->purchase_price ?? 0);
        if ($unitCost <= 0) {
            return null;
        }

        $absAmount = round(abs($selisih) * $unitCost, 2);
        if ($absAmount <= 0) {
            return null;
        }

        $persediaan = $this->findAccount('1-1400');
        $productName = $item->product->name ?? 'Produk #' . $item->product_id;
        $opnameNum = $item->stockOpname->opname_number ?? $item->stock_opname_id;

        if ($selisih < 0) {
            $kerugian = $this->findAccount('5-1600');
            $lines = [
                ['account_id' => $kerugian->id,   'debit' => $absAmount, 'credit' => 0,          'description' => "Beban Selisih Kurang Stok Opname - {$productName}"],
                ['account_id' => $persediaan->id, 'debit' => 0,          'credit' => $absAmount, 'description' => "Pengurangan Persediaan Stok Opname - {$productName}"],
            ];
            $desc = "Penyesuaian Stok Opname (Defisit) #{$opnameNum} - {$productName}";
        } else {
            $pendapatan = $this->findAccount('4-1500');
            $lines = [
                ['account_id' => $persediaan->id, 'debit' => $absAmount, 'credit' => 0,          'description' => "Penambahan Persediaan Stok Opname - {$productName}"],
                ['account_id' => $pendapatan->id, 'debit' => 0,          'credit' => $absAmount, 'description' => "Pendapatan Selisih Lebih Stok Opname - {$productName}"],
            ];
            $desc = "Penyesuaian Stok Opname (Surplus) #{$opnameNum} - {$productName}";
        }

        $entry = $this->createEntry(
            date: $item->stockOpname->opname_date?->toDateString() ?? now()->toDateString(),
            description: $desc,
            referenceType: StockOpnameItem::class,
            referenceId: $item->id,
            lines: $lines
        );

        return $this->postEntry($entry);
    }

    /**
     * Buat journal entry dari Saldo Awal Persediaan (Opening Balance).
     * Debit: Persediaan (1-1400) | Credit: Modal Pemilik (3-1100).
     * Tidak menyentuh akun pendapatan atau beban di Laba/Rugi.
     */
    public function createFromOpeningBalance(StockMovement $movement): ?JournalEntry
    {
        $existing = JournalEntry::where('reference_type', StockMovement::class)
            ->where('reference_id', $movement->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $movement->loadMissing(['product', 'warehouse']);

        $unitCost = (float) ($movement->unit_cost ?? $movement->product->purchase_price ?? 0);
        $amount = round(abs($movement->quantity) * $unitCost, 2);

        if ($amount <= 0) {
            return null;
        }

        $persediaan = $this->findAccount('1-1400'); // Persediaan Barang
        $modal      = $this->findAccount('3-1100'); // Modal Pemilik
        $productName = $movement->product->name ?? 'Produk #' . $movement->product_id;
        $whName = $movement->warehouse->name ?? 'Gudang #' . $movement->warehouse_id;

        $lines = [
            ['account_id' => $persediaan->id, 'debit' => $amount, 'credit' => 0,       'description' => "Saldo Awal Persediaan {$productName} ({$whName})"],
            ['account_id' => $modal->id,      'debit' => 0,       'credit' => $amount, 'description' => "Modal Awal Persediaan {$productName} ({$whName})"],
        ];

        $desc = "Saldo Awal Persediaan - {$productName} ({$whName})";

        $entry = $this->createEntry(
            date: $movement->movement_date?->toDateString() ?? now()->toDateString(),
            description: $desc,
            referenceType: StockMovement::class,
            referenceId: $movement->id,
            lines: $lines
        );

        return $this->postEntry($entry);
    }

    /**
     * Helper: buat JournalEntry beserta JournalLines dalam satu transaksi DB.
     */
    private function createEntry(
        string $date,
        string $description,
        string $referenceType,
        int $referenceId,
        array $lines
    ): JournalEntry {
        app(AccountingPeriodService::class)->assertDateNotLocked(Carbon::parse($date));

        return DB::transaction(function () use ($date, $description, $referenceType, $referenceId, $lines) {
            $entry = JournalEntry::create([
                'entry_number'   => $this->generateEntryNumber(),
                'entry_date'     => $date,
                'reference_type' => $referenceType,
                'reference_id'   => $referenceId,
                'description'    => $description,
                'status'         => 'draft',
                'created_by'     => Auth::id() ?? \App\Models\User::first()?->id ?? 1,
            ]);

            foreach ($lines as $line) {
                JournalLine::create([
                    'journal_entry_id'    => $entry->id,
                    'chart_of_account_id' => $line['account_id'],
                    'debit'               => $line['debit'],
                    'credit'              => $line['credit'],
                    'description'         => $line['description'] ?? null,
                ]);
            }

            return $entry;
        });
    }

    /**
     * Post journal entry (draft → posted).
     */
    public function postEntry(JournalEntry $entry): JournalEntry
    {
        if (!$entry->isBalanced()) {
            throw new \RuntimeException("Journal entry #{$entry->entry_number} tidak balance!");
        }

        $entry->update([
            'status'    => 'posted',
            'posted_by' => Auth::id(),
            'posted_at' => now(),
        ]);

        return $entry->fresh();
    }

    /**
     * Buat atau update jurnal Saldo Awal Neraca (Opening Balance).
     * Memvalidasi keseimbangan Debit == Kredit.
     */
    public function postOpeningBalance(array $lines, string $date, ?string $notes = null): JournalEntry
    {
        $totalDebit  = 0;
        $totalCredit = 0;
        $validLines  = [];

        foreach ($lines as $line) {
            $debit  = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);

            if ($debit > 0 || $credit > 0) {
                $totalDebit  += $debit;
                $totalCredit += $credit;
                $validLines[] = [
                    'account_id'  => (int) $line['account_id'],
                    'debit'       => $debit,
                    'credit'      => $credit,
                    'description' => $line['description'] ?? 'Saldo Awal',
                ];
            }
        }

        if (abs($totalDebit - $totalCredit) > 0.01) {
            $diff = abs($totalDebit - $totalCredit);
            $formattedDiff = number_format($diff, 2, ',', '.');
            throw new \InvalidArgumentException("Saldo awal neraca tidak seimbang! Total Debit (Rp " . number_format($totalDebit, 2, ',', '.') . ") ≠ Total Kredit (Rp " . number_format($totalCredit, 2, ',', '.') . "). Selisih: Rp {$formattedDiff}.");
        }

        if (empty($validLines)) {
            throw new \InvalidArgumentException("Tidak ada baris saldo awal yang memiliki nilai nominal > 0.");
        }

        app(AccountingPeriodService::class)->assertDateNotLocked(Carbon::parse($date));

        return DB::transaction(function () use ($date, $notes, $validLines) {
            $entry = JournalEntry::where('reference_type', 'OpeningBalance')->first();

            if ($entry) {
                $entry->update([
                    'entry_date'  => $date,
                    'description' => $notes ?: 'Saldo Awal Neraca (Opening Balance)',
                    'status'      => 'waiting_approval',
                    'posted_by'   => null,
                    'posted_at'   => null,
                ]);
                $entry->lines()->delete();
            } else {
                $entry = JournalEntry::create([
                    'entry_number'   => $this->generateEntryNumber(),
                    'entry_date'     => $date,
                    'reference_type' => 'OpeningBalance',
                    'reference_id'   => null,
                    'description'    => $notes ?: 'Saldo Awal Neraca (Opening Balance)',
                    'status'         => 'waiting_approval',
                    'created_by'     => Auth::id() ?? 1,
                    'posted_by'      => null,
                    'posted_at'      => null,
                ]);
            }

            foreach ($validLines as $vl) {
                JournalLine::create([
                    'journal_entry_id'    => $entry->id,
                    'chart_of_account_id' => $vl['account_id'],
                    'debit'               => $vl['debit'],
                    'credit'              => $vl['credit'],
                    'description'         => $vl['description'],
                ]);
            }

            return $entry->fresh(['lines.chartOfAccount']);
        });
    }

    /**
     * Buat jurnal pembelian tunai aset tetap:
     * Debit: Akun Aset Tetap Kategori | Kredit: Kas/Bank
     */
    public function createFromFixedAssetPurchase(
        FixedAssetCategory $category,
        float $totalCost,
        int $paymentAccountId,
        string $date,
        string $description,
        ?string $batchRef = null
    ): JournalEntry {
        if ($totalCost <= 0) {
            throw new \InvalidArgumentException("Nilai pembelian aset harus lebih besar dari 0.");
        }

        return DB::transaction(function () use ($category, $totalCost, $paymentAccountId, $date, $description) {
            $entry = JournalEntry::create([
                'entry_number'   => $this->generateEntryNumber(),
                'entry_date'     => $date,
                'reference_type' => FixedAsset::class,
                'reference_id'   => null,
                'description'    => $description,
                'status'         => 'posted',
                'created_by'     => Auth::id() ?? 1,
                'posted_by'      => Auth::id() ?? 1,
                'posted_at'      => now(),
            ]);

            // Baris 1: Debit Akun Aset Tetap
            JournalLine::create([
                'journal_entry_id'    => $entry->id,
                'chart_of_account_id' => $category->chart_of_account_id,
                'debit'               => $totalCost,
                'credit'              => 0,
                'description'         => "Perolehan Aset Tetap: {$category->name}",
            ]);

            // Baris 2: Kredit Akun Kas/Bank
            JournalLine::create([
                'journal_entry_id'    => $entry->id,
                'chart_of_account_id' => $paymentAccountId,
                'debit'               => 0,
                'credit'              => $totalCost,
                'description'         => "Pembelian Tunai Aset - {$category->name}",
            ]);

            return $entry;
        });
    }

    public function createFromAssetDepreciation(AssetDepreciationSchedule $schedule): JournalEntry
    {
        $existing = JournalEntry::where('reference_type', AssetDepreciationSchedule::class)
            ->where('reference_id', $schedule->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $schedule->loadMissing(['fixedAsset.category', 'assetConfirmation']);
        app(AccountingPeriodService::class)->assertDateNotLocked(Carbon::parse($schedule->depreciation_date));
        $asset = $schedule->fixedAsset;
        $category = $asset?->category;

        if (!$category || !$category->depreciation_expense_account_id || !$category->accumulated_depreciation_account_id) {
            throw new \RuntimeException(
                "CoA Beban Penyusutan atau Akumulasi Penyusutan belum dikonfigurasi pada Tipe Asset '" . ($category->name ?? '-') . "'."
            );
        }

        $amount = (float) $schedule->depreciation_expense;
        if ($amount <= 0) {
            throw new \RuntimeException("Nominal penyusutan pada periode ke-{$schedule->period_number} harus lebih dari 0.");
        }

        return DB::transaction(function () use ($schedule, $asset, $category, $amount) {
            $entry = JournalEntry::create([
                'entry_number'   => $this->generateEntryNumber(),
                'entry_date'     => $schedule->depreciation_date,
                'reference_type' => AssetDepreciationSchedule::class,
                'reference_id'   => $schedule->id,
                'description'    => "Penyusutan Asset {$asset->asset_code} - {$asset->name} (Bulan ke-{$schedule->period_number})",
                'status'         => 'posted',
                'created_by'     => Auth::id() ?? 1,
                'posted_by'      => Auth::id() ?? 1,
                'posted_at'      => now(),
            ]);

            JournalLine::create([
                'journal_entry_id'    => $entry->id,
                'chart_of_account_id' => $category->depreciation_expense_account_id,
                'debit'               => $amount,
                'credit'              => 0,
                'description'         => "Beban Penyusutan {$asset->asset_code} - {$asset->name} (Periode {$schedule->period_number})",
            ]);

            JournalLine::create([
                'journal_entry_id'    => $entry->id,
                'chart_of_account_id' => $category->accumulated_depreciation_account_id,
                'debit'               => 0,
                'credit'              => $amount,
                'description'         => "Akumulasi Penyusutan {$asset->asset_code} - {$asset->name} (Periode {$schedule->period_number})",
            ]);

            return $entry;
        });
    }

    public function createFromAssetDisposal(AssetDisposal $disposal): JournalEntry
    {
        $existing = JournalEntry::where('reference_type', AssetDisposal::class)
            ->where('reference_id', $disposal->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $disposal->loadMissing(['fixedAsset.category']);
        app(AccountingPeriodService::class)->assertDateNotLocked(Carbon::parse($disposal->disposal_date));

        $asset = $disposal->fixedAsset;
        $category = $asset?->category;

        if (!$category || !$category->chart_of_account_id) {
            throw new \RuntimeException(
                "CoA Asset belum dikonfigurasi pada Tipe Asset '" . ($category->name ?? '-') . "'."
            );
        }

        $cost = round((float) $disposal->acquisition_cost, 2);
        $accumulated = round((float) $disposal->accumulated_depreciation, 2);
        $disposalAmount = round((float) $disposal->disposal_amount, 2);
        $taxAmount = round((float) ($disposal->tax_amount ?? 0), 2);
        $totalReceived = round((float) ($disposal->total_amount ?: ($disposalAmount + $taxAmount)), 2);
        $gainLoss = round((float) $disposal->gain_loss, 2);

        if ($accumulated > 0 && !$category->accumulated_depreciation_account_id) {
            throw new \RuntimeException(
                "CoA Akumulasi Penyusutan belum dikonfigurasi pada Tipe Asset '{$category->name}'."
            );
        }

        if ($totalReceived > 0 && !$disposal->payment_account_id) {
            throw new \RuntimeException('Akun Kas/Bank penerima belum dipilih untuk penjualan asset.');
        }

        if (abs($gainLoss) > 0.01 && !$disposal->gain_loss_account_id) {
            throw new \RuntimeException('Akun Laba/Rugi Pelepasan Asset belum dipilih.');
        }

        $ppnKeluaran = $taxAmount > 0 ? $this->findAccount('2-1400') : null;

        return DB::transaction(function () use ($disposal, $asset, $category, $cost, $accumulated, $totalReceived, $taxAmount, $ppnKeluaran, $gainLoss) {
            $entry = JournalEntry::create([
                'entry_number'   => $this->generateEntryNumber(),
                'entry_date'     => $disposal->disposal_date,
                'reference_type' => AssetDisposal::class,
                'reference_id'   => $disposal->id,
                'description'    => "Asset Disposal {$disposal->disposal_number} - {$asset->asset_code} ({$asset->name})",
                'status'         => 'posted',
                'created_by'     => Auth::id() ?? 1,
                'posted_by'      => Auth::id() ?? 1,
                'posted_at'      => now(),
            ]);

            if ($totalReceived > 0) {
                JournalLine::create([
                    'journal_entry_id'    => $entry->id,
                    'chart_of_account_id' => $disposal->payment_account_id,
                    'debit'               => $totalReceived,
                    'credit'              => 0,
                    'description'         => "Penerimaan Penjualan Asset {$asset->asset_code}",
                ]);
            }

            if ($accumulated > 0) {
                JournalLine::create([
                    'journal_entry_id'    => $entry->id,
                    'chart_of_account_id' => $category->accumulated_depreciation_account_id,
                    'debit'               => $accumulated,
                    'credit'              => 0,
                    'description'         => "Penghapusan Akumulasi Penyusutan {$asset->asset_code}",
                ]);
            }

            if ($gainLoss < -0.01) {
                JournalLine::create([
                    'journal_entry_id'    => $entry->id,
                    'chart_of_account_id' => $disposal->gain_loss_account_id,
                    'debit'               => abs($gainLoss),
                    'credit'              => 0,
                    'description'         => "Rugi Pelepasan Asset {$asset->asset_code}",
                ]);
            }

            if ($cost > 0) {
                JournalLine::create([
                    'journal_entry_id'    => $entry->id,
                    'chart_of_account_id' => $category->chart_of_account_id,
                    'debit'               => 0,
                    'credit'              => $cost,
                    'description'         => "Pengeluaran Nilai Perolehan Asset {$asset->asset_code}",
                ]);
            }

            if ($taxAmount > 0 && $ppnKeluaran) {
                JournalLine::create([
                    'journal_entry_id'    => $entry->id,
                    'chart_of_account_id' => $ppnKeluaran->id,
                    'debit'               => 0,
                    'credit'              => $taxAmount,
                    'description'         => "PPN Keluaran Penjualan Asset {$asset->asset_code}",
                ]);
            }

            if ($gainLoss > 0.01) {
                JournalLine::create([
                    'journal_entry_id'    => $entry->id,
                    'chart_of_account_id' => $disposal->gain_loss_account_id,
                    'debit'               => 0,
                    'credit'              => $gainLoss,
                    'description'         => "Laba Pelepasan Asset {$asset->asset_code}",
                ]);
            }

            return $entry;
        });
    }

    private function findAccount(string $code): ChartOfAccount
    {
        $account = ChartOfAccount::where('code', $code)->first();

        if (!$account) {
            throw new \RuntimeException("Chart of Account dengan kode '{$code}' tidak ditemukan. Pastikan seeder sudah dijalankan.");
        }

        return $account;
    }

    public function generateEntryNumber(): string
    {
        return $this->generateDocumentNumber(JournalEntry::class, 'entry_number', 'JE');
    }
}

