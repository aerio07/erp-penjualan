<?php

namespace Tests\Feature;

use App\Enums\GoodsReceiptStatus;
use App\Enums\PurchaseOrderStatus;
use App\Models\AppInterface;
use App\Models\ApprovalRequest;
use App\Models\ChartOfAccount;
use App\Models\General;
use App\Models\GoodsReceipt;
use App\Models\InterfaceDetail;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoodsReceiptDirectPostAndBalanceSheetTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Supplier $supplier;
    private Warehouse $warehouse;
    private Product $product;
    private ChartOfAccount $coaPersediaan;
    private ChartOfAccount $coaBelumTertagih;
    private ChartOfAccount $coaPpnMasukan;
    private ChartOfAccount $coaHutang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'superadmin']);

        $this->supplier = Supplier::create([
            'code'              => 'SUP-POST-01',
            'name'              => 'Supplier Direct Post',
            'payment_term_days' => 30,
            'is_active'         => true,
        ]);

        $this->warehouse = Warehouse::create([
            'code'      => 'WH-POST-01',
            'name'      => 'Gudang Direct Post',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'sku'            => 'SKU-POST-01',
            'name'           => 'Produk Direct Post',
            'unit'           => 'pcs',
            'purchase_price' => 100000,
            'sell_price'     => 150000,
            'is_active'      => true,
        ]);
    }

    private function setupPurchaseInterfaces(): void
    {
        $this->coaPersediaan = ChartOfAccount::firstOrCreate(['code' => '1-1400'], [
            'name'           => 'Persediaan Barang Dagang',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        $this->coaPpnMasukan = ChartOfAccount::firstOrCreate(['code' => '1-1500'], [
            'name'           => 'PPN Masukan',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        $this->coaHutang = ChartOfAccount::firstOrCreate(['code' => '2-1100'], [
            'name'           => 'Hutang Usaha',
            'type'           => 'liability',
            'normal_balance' => 'credit',
            'is_active'      => true,
        ]);

        $this->coaBelumTertagih = ChartOfAccount::firstOrCreate(['code' => '2-20002'], [
            'name'           => 'Pembelian Belum Tertagih',
            'type'           => 'liability',
            'normal_balance' => 'credit',
            'is_active'      => true,
        ]);

        foreach ([
            'var_persediaan'    => $this->coaPersediaan,
            'var_belumtertagih' => $this->coaBelumTertagih,
            'var_ppn_masukkan'  => $this->coaPpnMasukan,
            'var_ap'            => $this->coaHutang,
        ] as $varName => $coa) {
            $variable = General::create([
                'group'  => 'm_interface_variable',
                'code'   => $varName,
                'value1' => $varName,
                'status' => true,
            ]);

            $interface = AppInterface::create([
                'variable_id' => $variable->id,
                'notes'       => $varName,
                'status'      => true,
            ]);

            InterfaceDetail::create([
                'interface_id'        => $interface->id,
                'chart_of_account_id' => $coa->id,
                'status'              => true,
            ]);
        }
    }

    private function createConfirmedPoWithGrn(float $itemDiscPct = 10, float $headerDiscPct = 5): array
    {
        $pr = PurchaseRequest::create([
            'pr_number'     => 'PR-POST-' . uniqid(),
            'user_id'       => $this->admin->id,
            'warehouse_id'  => $this->warehouse->id,
            'request_date'  => now()->toDateString(),
            'required_date' => now()->addDays(7)->toDateString(),
            'status'        => 'confirmed',
        ]);

        PurchaseRequestItem::create([
            'purchase_request_id' => $pr->id,
            'product_id'          => $this->product->id,
            'qty'                 => 10,
        ]);

        $this->actingAs($this->admin)->post(route('purchase.orders.store'), [
            'purchase_request_id' => $pr->id,
            'supplier_id'         => $this->supplier->id,
            'order_date'          => now()->toDateString(),
            'expected_date'       => now()->addDays(5)->toDateString(),
            'tax_rate'            => 11,
            'discount_percent'    => $headerDiscPct,
            'items'               => [
                [
                    'product_id'       => $this->product->id,
                    'qty_ordered'      => 10,
                    'unit_price'       => 100000,
                    'discount_percent' => $itemDiscPct,
                ],
            ],
        ])->assertRedirect();

        $po = PurchaseOrder::with('items')->where('purchase_request_id', $pr->id)->firstOrFail();
        $po->update(['status' => PurchaseOrderStatus::Confirmed]);
        $poItem = $po->items->first();

        $this->actingAs($this->admin)->post(route('purchase.goods-receipts.store'), [
            'purchase_order_id' => $po->id,
            'warehouse_id'      => $this->warehouse->id,
            'received_date'     => now()->toDateString(),
            'items'             => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'qty_physical'           => 10,
                    'qty_rejected'           => 0,
                    'condition'              => 'Good',
                    'shortage_reason'        => 'none',
                ],
            ],
        ])->assertRedirect(route('purchase.goods-receipts.index'));

        $grn = GoodsReceipt::with('items')->where('purchase_order_id', $po->id)->firstOrFail();

        return [$po, $grn];
    }

    public function test_goods_receipt_posts_directly_without_approval_and_records_dpp_inventory_journal(): void
    {
        $this->setupPurchaseInterfaces();

        // Gross: 1.000.000, item disc 10% = 900.000, header disc 5% = -45.000 -> DPP = 855.000, PPN 11% = 94.050, Total = 949.050
        [$po, $grn] = $this->createConfirmedPoWithGrn(10, 5);

        // Sebelum posting: tombol Posting tampil, bukan Ajukan Approval
        $beforeShow = $this->actingAs($this->admin)->get(route('purchase.goods-receipts.show', $grn));
        $beforeShow->assertOk();
        $beforeShow->assertSee('Posting');
        $beforeShow->assertDontSee('Ajukan Approval');

        // Posting langsung via route purchase.goods-receipts.post
        $postRes = $this->actingAs($this->admin)->post(route('purchase.goods-receipts.post', $grn));
        $postRes->assertRedirect(route('purchase.goods-receipts.show', $grn));
        $postRes->assertSessionHas('success');

        $grn->refresh();
        $this->assertEquals(GoodsReceiptStatus::Confirmed, $grn->status);
        $this->assertEquals('Posted', $grn->status_label);
        $this->assertEquals($this->admin->id, $grn->approved_by);

        // Tidak ada antrean approval yang dibuat untuk LPB ini
        $this->assertEquals(
            0,
            ApprovalRequest::where('approvable_type', GoodsReceipt::class)
                ->where('approvable_id', $grn->id)
                ->count()
        );

        // Stok masuk langsung tercatat dengan net unit_cost (85.500)
        $movement = StockMovement::where('reference_type', GoodsReceipt::class)
            ->where('reference_id', $grn->id)
            ->firstOrFail();
        $this->assertEquals(10, (int) $movement->quantity);
        $this->assertEquals(85500.00, (float) $movement->unit_cost);

        // Jurnal persediaan langsung terbentuk sebesar DPP = Total - Pajak = 855.000
        $journal = JournalEntry::where('reference_type', GoodsReceipt::class)
            ->where('reference_id', $grn->id)
            ->where('status', 'posted')
            ->firstOrFail();

        $debitPersediaan = (float) JournalLine::where('journal_entry_id', $journal->id)
            ->where('chart_of_account_id', $this->coaPersediaan->id)
            ->sum('debit');
        $creditBelumTertagih = (float) JournalLine::where('journal_entry_id', $journal->id)
            ->where('chart_of_account_id', $this->coaBelumTertagih->id)
            ->sum('credit');

        $expectedDpp = round((float) $po->total_amount - (float) $po->tax_amount, 2);
        $this->assertEquals(855000.00, $expectedDpp);
        $this->assertEquals($expectedDpp, $debitPersediaan);
        $this->assertEquals($expectedDpp, $creditBelumTertagih);

        // Guard idempotency: post ulang tidak membuat stok/jurnal ganda
        $secondPost = $this->actingAs($this->admin)->post(route('purchase.goods-receipts.post', $grn));
        $secondPost->assertSessionHas('error');
        $this->assertEquals(1, StockMovement::where('reference_type', GoodsReceipt::class)->where('reference_id', $grn->id)->count());
        $this->assertEquals(1, JournalEntry::where('reference_type', GoodsReceipt::class)->where('reference_id', $grn->id)->count());
    }

    public function test_purchase_invoice_create_and_edit_display_readonly_auto_generated_pi_number(): void
    {
        $this->setupPurchaseInterfaces();
        [$po, $grn] = $this->createConfirmedPoWithGrn(0, 0);

        // Post GRN langsung
        $this->actingAs($this->admin)->post(route('purchase.goods-receipts.post', $grn));

        // Form Create PI harus menampilkan nomor PI otomatis (readonly disabled) & memisahkan No. Faktur Supplier
        $createRes = $this->actingAs($this->admin)->get(route('purchase.invoices.create'));
        $createRes->assertOk();
        $createRes->assertSee('No. Faktur Pembelian / PI');
        $createRes->assertSee('PINV-' . date('d/m/Y') . '-0001');
        $createRes->assertSee('No. Faktur / Nota dari Supplier');

        // Simpan PI -> nomor PI digenerate urut otomatis oleh sistem, terpisah dari supplier_invoice_number
        $storeRes = $this->actingAs($this->admin)->post(route('purchase.invoices.store'), [
            'purchase_order_id'       => $po->id,
            'goods_receipt_id'        => $grn->id,
            'supplier_invoice_number' => 'SUP-INV-MANUAL-88',
            'invoice_date'            => now()->toDateString(),
            'due_date'                => now()->addDays(30)->toDateString(),
            'tax_rate'                => 11,
        ]);
        $storeRes->assertRedirect(route('purchase.invoices.index'));

        $invoice = PurchaseInvoice::where('goods_receipt_id', $grn->id)->firstOrFail();
        $this->assertEquals('PINV-' . date('d/m/Y') . '-0001', $invoice->invoice_number);
        $this->assertEquals('SUP-INV-MANUAL-88', $invoice->supplier_invoice_number);

        // Form Edit PI menampilkan nomor PI sebagai readonly
        $editRes = $this->actingAs($this->admin)->get(route('purchase.invoices.edit', $invoice));
        $editRes->assertOk();
        $editRes->assertSee($invoice->invoice_number);
        $editRes->assertSee('Digenerate otomatis urut oleh sistem');
    }

    public function test_balance_sheet_handles_sgf_coa_dynamic_equity_contra_asset_and_inactive_accounts(): void
    {
        // Buat akun dengan kode SGF (bukan 3-1100 / 3-1200) + akun non-aktif bersaldo historis
        $kas        = ChartOfAccount::create(['code' => '1010101', 'name' => 'KAS KECIL', 'type' => 'asset', 'normal_balance' => 'debit', 'is_active' => true]);
        $persediaan = ChartOfAccount::create(['code' => '101050101', 'name' => 'PERSEDIAAN BARANG DAGANGAN', 'type' => 'asset', 'normal_balance' => 'debit', 'is_active' => true]);
        $asetLama   = ChartOfAccount::create(['code' => '1010999', 'name' => 'KAS LAMA NON AKTIF', 'type' => 'asset', 'normal_balance' => 'debit', 'is_active' => true]);
        $akmSusut   = ChartOfAccount::create(['code' => '1030101', 'name' => 'AKM.PENYUSUTAN BANGUNAN', 'type' => 'asset', 'normal_balance' => 'debit', 'is_active' => true]);
        $headerZero = ChartOfAccount::create(['code' => '101', 'name' => 'AKTIVA LANCAR HEADER', 'type' => 'asset', 'normal_balance' => 'debit', 'is_active' => true]);

        $hutang     = ChartOfAccount::create(['code' => '2010101', 'name' => 'HUTANG USAHA', 'type' => 'liability', 'normal_balance' => 'credit', 'is_active' => true]);
        $modal      = ChartOfAccount::create(['code' => '301', 'name' => 'MODAL USAHA', 'type' => 'equity', 'normal_balance' => 'credit', 'is_active' => true]);
        $prive      = ChartOfAccount::create(['code' => '305', 'name' => 'PRIVE', 'type' => 'equity', 'normal_balance' => 'credit', 'is_active' => true]);
        $penjualan  = ChartOfAccount::create(['code' => '40101', 'name' => 'PENJUALAN USAHA', 'type' => 'revenue', 'normal_balance' => 'credit', 'is_active' => true]);
        $hpp        = ChartOfAccount::create(['code' => '601', 'name' => 'HARGA POKOK PENJUALAN', 'type' => 'expense', 'normal_balance' => 'credit', 'is_active' => true]);
        $bebanSusut = ChartOfAccount::create(['code' => '7060101', 'name' => 'BIAYA PENYUSUTAN BANGUNAN', 'type' => 'expense', 'normal_balance' => 'debit', 'is_active' => true]);

        $postJe = function (string $num, array $lines) {
            $je = JournalEntry::create([
                'entry_number' => $num,
                'entry_date'   => '2026-12-01',
                'status'       => 'posted',
                'created_by'   => $this->admin->id,
                'posted_by'    => $this->admin->id,
                'posted_at'    => now(),
            ]);
            foreach ($lines as [$acc, $debit, $credit]) {
                JournalLine::create([
                    'journal_entry_id'    => $je->id,
                    'chart_of_account_id' => $acc->id,
                    'debit'               => $debit,
                    'credit'              => $credit,
                ]);
            }
        };

        // 1. Modal Awal 100.000.000
        $postJe('JE-BS-1', [[$kas, 100000000, 0], [$modal, 0, 100000000]]);
        // 2. Prive 10.000.000 (mengurangi ekuitas)
        $postJe('JE-BS-2', [[$prive, 10000000, 0], [$kas, 0, 10000000]]);
        // 3. Pindah 2.000.000 ke akun aset lama lalu nonaktifkan akunnya
        $postJe('JE-BS-3', [[$asetLama, 2000000, 0], [$kas, 0, 2000000]]);
        $asetLama->update(['is_active' => false]);
        // 4. Beli persediaan kredit 20.000.000
        $postJe('JE-BS-4', [[$persediaan, 20000000, 0], [$hutang, 0, 20000000]]);
        // 5. Penjualan tunai 30.000.000 & HPP 18.000.000
        $postJe('JE-BS-5', [[$kas, 30000000, 0], [$penjualan, 0, 30000000]]);
        $postJe('JE-BS-6', [[$hpp, 18000000, 0], [$persediaan, 0, 18000000]]);
        // 6. Penyusutan 5.000.000 (contra asset kredit)
        $postJe('JE-BS-7', [[$bebanSusut, 5000000, 0], [$akmSusut, 0, 5000000]]);

        // Ekspektasi:
        // Aset: Kas 118jt + AsetLama 2jt + Persediaan 2jt - AkmSusut 5jt = 117.000.000
        // Kewajiban: Hutang 20.000.000
        // Ekuitas: Modal 100jt - Prive 10jt + Laba Berjalan (30jt - 18jt - 5jt = 7jt) = 97.000.000
        // Kewajiban + Ekuitas = 117.000.000 == Aset (BALANCED!)
        $res = $this->actingAs($this->admin)->get(route('accounting.reports.balance-sheet', ['as_of_date' => '2026-12-12']));
        $res->assertOk();

        $res->assertViewHas('totalAssets', 117000000.0);
        $res->assertViewHas('totalLiabilities', 20000000.0);
        $res->assertViewHas('ownerCapital', 100000000.0);
        $res->assertViewHas('currentProfit', 7000000.0);
        $res->assertViewHas('totalEquity', 97000000.0);
        $res->assertViewHas('totalLiabilitiesAndEquity', 117000000.0);
        $res->assertViewHas('isBalanced', true);

        $res->assertSee('301 - MODAL USAHA');
        $res->assertSee('305 - PRIVE');
        $res->assertSee('1010999 - KAS LAMA NON AKTIF');
        $res->assertDontSee('AKTIVA LANCAR HEADER'); // bersaldo 0 disembunyikan default
        $res->assertSee('BALANCED');

        // Dengan show_zero=1, akun bersaldo 0 tampil
        $resZero = $this->actingAs($this->admin)->get(route('accounting.reports.balance-sheet', [
            'as_of_date' => '2026-12-12',
            'show_zero'  => 1,
        ]));
        $resZero->assertOk();
        $resZero->assertSee('AKTIVA LANCAR HEADER');
    }

    public function test_balance_sheet_surfaces_unbalanced_posted_journal_warning(): void
    {
        $kas   = ChartOfAccount::create(['code' => '1-1100', 'name' => 'Kas', 'type' => 'asset', 'normal_balance' => 'debit', 'is_active' => true]);
        $modal = ChartOfAccount::create(['code' => '3-1100', 'name' => 'Modal', 'type' => 'equity', 'normal_balance' => 'credit', 'is_active' => true]);

        $badJe = JournalEntry::create([
            'entry_number' => 'JE-BAD-999',
            'entry_date'   => '2026-12-05',
            'status'       => 'posted',
            'created_by'   => $this->admin->id,
        ]);
        JournalLine::create(['journal_entry_id' => $badJe->id, 'chart_of_account_id' => $kas->id, 'debit' => 500000, 'credit' => 0]);
        JournalLine::create(['journal_entry_id' => $badJe->id, 'chart_of_account_id' => $modal->id, 'debit' => 0, 'credit' => 400000]);

        $res = $this->actingAs($this->admin)->get(route('accounting.reports.balance-sheet', ['as_of_date' => '2026-12-12']));
        $res->assertOk();
        $res->assertViewHas('isBalanced', false);
        $res->assertViewHas('difference', 100000.0);
        $res->assertSee('UNBALANCED');
        $res->assertSee('JE-BAD-999');
    }
}
