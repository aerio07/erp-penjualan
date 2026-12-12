<?php

namespace Tests\Feature;

use App\Enums\GoodsReceiptStatus;
use App\Enums\PurchaseInvoiceStatus;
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
use App\Services\JournalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoodsReceiptInventoryJournalDiscountTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Supplier $supplier;
    private Warehouse $warehouse;
    private Product $productA;
    private Product $productB;
    private ChartOfAccount $coaPersediaan;
    private ChartOfAccount $coaBelumTertagih;
    private ChartOfAccount $coaPpnMasukan;
    private ChartOfAccount $coaHutang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'superadmin']);

        $this->supplier = Supplier::create([
            'code'              => 'SUP-GRN-DISC',
            'name'              => 'Supplier Diskon Test',
            'payment_term_days' => 30,
            'is_active'         => true,
        ]);

        $this->warehouse = Warehouse::create([
            'code'      => 'WH-GRN-DISC',
            'name'      => 'Gudang Diskon Test',
            'is_active' => true,
        ]);

        $this->productA = Product::create([
            'sku'            => 'SKU-GRN-A',
            'name'           => 'Produk A Diskon',
            'unit'           => 'pcs',
            'purchase_price' => 125000,
            'sell_price'     => 150000,
            'is_active'      => true,
        ]);

        $this->productB = Product::create([
            'sku'            => 'SKU-GRN-B',
            'name'           => 'Produk B Diskon',
            'unit'           => 'pcs',
            'purchase_price' => 250000,
            'sell_price'     => 300000,
            'is_active'      => true,
        ]);

        $this->setupAccountsAndInterfaces();
    }

    private function setupAccountsAndInterfaces(): void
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

        $mappings = [
            'var_persediaan'    => $this->coaPersediaan,
            'var_belumtertagih' => $this->coaBelumTertagih,
            'var_ppn_masukkan'  => $this->coaPpnMasukan,
            'var_ap'            => $this->coaHutang,
        ];

        foreach ($mappings as $varName => $coa) {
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

    private function createConfirmedPoViaRoute(array $items, float $discountHeader, float $taxRate): PurchaseOrder
    {
        $pr = PurchaseRequest::create([
            'pr_number'     => 'PR-DISC-' . uniqid(),
            'user_id'       => $this->admin->id,
            'warehouse_id'  => $this->warehouse->id,
            'request_date'  => now()->toDateString(),
            'required_date' => now()->addDays(7)->toDateString(),
            'status'        => 'confirmed',
        ]);

        foreach ($items as $item) {
            PurchaseRequestItem::create([
                'purchase_request_id' => $pr->id,
                'product_id'          => $item['product_id'],
                'qty'                 => $item['qty_ordered'],
            ]);
        }

        $res = $this->actingAs($this->admin)->post(route('purchase.orders.store'), [
            'purchase_request_id' => $pr->id,
            'supplier_id'         => $this->supplier->id,
            'order_date'          => now()->toDateString(),
            'expected_date'       => now()->addDays(5)->toDateString(),
            'tax_rate'            => $taxRate,
            'discount_amount'     => $discountHeader,
            'items'               => $items,
        ]);

        $res->assertRedirect();

        $po = PurchaseOrder::with('items')
            ->where('purchase_request_id', $pr->id)
            ->firstOrFail();

        $po->update(['status' => PurchaseOrderStatus::Confirmed]);

        return $po->fresh(['items']);
    }

    private function createGrnViaRoute(PurchaseOrder $po, array $qtyByPoItemId): GoodsReceipt
    {
        $payloadItems = [];
        foreach ($qtyByPoItemId as $poItemId => $qtyPhysical) {
            $payloadItems[] = [
                'purchase_order_item_id' => $poItemId,
                'qty_physical'           => $qtyPhysical,
                'qty_rejected'           => 0,
                'condition'              => 'Good',
                'shortage_reason'        => $qtyPhysical > 0 ? 'none' : 'not_shipped',
            ];
        }

        $res = $this->actingAs($this->admin)->post(route('purchase.goods-receipts.store'), [
            'purchase_order_id' => $po->id,
            'warehouse_id'      => $this->warehouse->id,
            'received_date'     => now()->toDateString(),
            'items'             => $payloadItems,
        ]);

        $res->assertRedirect(route('purchase.goods-receipts.index'));
        $res->assertSessionHas('success');

        return GoodsReceipt::with('items')
            ->where('purchase_order_id', $po->id)
            ->latest('id')
            ->firstOrFail();
    }

    private function createAndPostInvoiceViaRoute(PurchaseOrder $po, GoodsReceipt $grn, float $taxRate): PurchaseInvoice
    {
        $resStore = $this->actingAs($this->admin)->post(route('purchase.invoices.store'), [
            'purchase_order_id' => $po->id,
            'goods_receipt_id'  => $grn->id,
            'invoice_date'      => now()->toDateString(),
            'due_date'          => now()->addDays(30)->toDateString(),
            'tax_rate'          => $taxRate,
        ]);
        $resStore->assertRedirect(route('purchase.invoices.index'));

        $invoice = PurchaseInvoice::where('goods_receipt_id', $grn->id)->firstOrFail();

        $resPost = $this->actingAs($this->admin)->post(route('purchase.invoices.post', $invoice));
        $resPost->assertRedirect(route('purchase.invoices.show', $invoice));

        $approval = ApprovalRequest::where('approvable_type', PurchaseInvoice::class)
            ->where('approvable_id', $invoice->id)
            ->where('status', 'pending')
            ->firstOrFail();

        $this->actingAs($this->admin)->patch(route('approvals.approve', $approval));
        $invoice->refresh();

        $this->assertEquals(PurchaseInvoiceStatus::Unpaid, $invoice->status);

        return $invoice;
    }

    private function netAccountBalance(ChartOfAccount $coa): float
    {
        $totals = JournalLine::where('chart_of_account_id', $coa->id)
            ->whereHas('journalEntry', fn ($q) => $q->where('status', 'posted'))
            ->selectRaw('COALESCE(SUM(credit), 0) - COALESCE(SUM(debit), 0) as net_credit')
            ->first();

        return round((float) ($totals->net_credit ?? 0), 2);
    }

    public function test_full_receipt_with_item_discount_posts_dpp_to_inventory_and_clears_grni_on_invoice(): void
    {
        // PO: 10 pcs @ 100.000, item disc 10% -> DPP 900.000, PPN 11% = 99.000, Total = 999.000
        $po = $this->createConfirmedPoViaRoute([
            [
                'product_id'       => $this->productA->id,
                'qty_ordered'      => 10,
                'unit_price'       => 100000,
                'discount_percent' => 10,
            ],
        ], 0, 11);

        $this->assertEquals(99000, (float) $po->tax_amount);
        $this->assertEquals(999000, (float) $po->total_amount);

        $poItem = $po->items->first();
        $grn = $this->createGrnViaRoute($po, [$poItem->id => 10]);

        $this->assertEquals(90000.0, (float) $grn->items->first()->unit_cost);

        $this->submitAndApproveGoodsReceipt($grn, $this->admin);
        $this->assertEquals(GoodsReceiptStatus::Confirmed, $grn->status);

        $movement = StockMovement::where('reference_type', GoodsReceipt::class)
            ->where('reference_id', $grn->id)
            ->firstOrFail();
        $this->assertEquals(90000.0, (float) $movement->unit_cost);

        $grnJournal = JournalEntry::with('lines')
            ->where('reference_type', GoodsReceipt::class)
            ->where('reference_id', $grn->id)
            ->where('status', 'posted')
            ->firstOrFail();

        $expectedDpp = (float) $po->total_amount - (float) $po->tax_amount;
        $this->assertEquals(900000.0, $expectedDpp);

        $debitPersediaan = (float) $grnJournal->lines
            ->where('chart_of_account_id', $this->coaPersediaan->id)
            ->sum('debit');
        $creditBelumTertagih = (float) $grnJournal->lines
            ->where('chart_of_account_id', $this->coaBelumTertagih->id)
            ->sum('credit');

        $this->assertEquals($expectedDpp, $debitPersediaan);
        $this->assertEquals($expectedDpp, $creditBelumTertagih);

        $invoice = $this->createAndPostInvoiceViaRoute($po, $grn, 11);
        $this->assertEquals(900000.0, (float) $invoice->amount);

        $piJournal = JournalEntry::with('lines')
            ->where('reference_type', PurchaseInvoice::class)
            ->where('reference_id', $invoice->id)
            ->where('status', 'posted')
            ->firstOrFail();

        $debitBelumTertagih = (float) $piJournal->lines
            ->where('chart_of_account_id', $this->coaBelumTertagih->id)
            ->sum('debit');
        $this->assertEquals(900000.0, $debitBelumTertagih);
        $this->assertEquals(0.0, $this->netAccountBalance($this->coaBelumTertagih));
    }

    public function test_full_receipt_with_item_and_header_discount_posts_exact_total_minus_tax(): void
    {
        // PO: A 100 @ 125.000 disc 5% (11.875.000) + B 20 @ 250.000 (5.000.000)
        // Subtotal net = 16.875.000; Header disc = 250.000 -> DPP = 16.625.000; PPN 11% = 1.828.750; Total = 18.453.750
        $po = $this->createConfirmedPoViaRoute([
            [
                'product_id'       => $this->productA->id,
                'qty_ordered'      => 100,
                'unit_price'       => 125000,
                'discount_percent' => 5,
            ],
            [
                'product_id'       => $this->productB->id,
                'qty_ordered'      => 20,
                'unit_price'       => 250000,
                'discount_percent' => 0,
            ],
        ], 250000, 11);

        $poItemA = $po->items->firstWhere('product_id', $this->productA->id);
        $poItemB = $po->items->firstWhere('product_id', $this->productB->id);

        $grn = $this->createGrnViaRoute($po, [$poItemA->id => 100, $poItemB->id => 20]);
        $this->submitAndApproveGoodsReceipt($grn, $this->admin);

        $grnJournal = JournalEntry::with('lines')
            ->where('reference_type', GoodsReceipt::class)
            ->where('reference_id', $grn->id)
            ->where('status', 'posted')
            ->firstOrFail();

        $expectedDpp = (float) $po->total_amount - (float) $po->tax_amount;
        $this->assertEquals(16625000.0, $expectedDpp);
        $this->assertEquals($expectedDpp, (float) $grnJournal->lines->where('chart_of_account_id', $this->coaPersediaan->id)->sum('debit'));
        $this->assertEquals($expectedDpp, (float) $grnJournal->lines->where('chart_of_account_id', $this->coaBelumTertagih->id)->sum('credit'));

        $this->createAndPostInvoiceViaRoute($po, $grn, 11);
        $this->assertEquals(0.0, $this->netAccountBalance($this->coaBelumTertagih));
    }

    public function test_partial_receipts_with_discounts_prorate_dpp_and_reconcile_grni_to_zero(): void
    {
        $po = $this->createConfirmedPoViaRoute([
            [
                'product_id'       => $this->productA->id,
                'qty_ordered'      => 100,
                'unit_price'       => 125000,
                'discount_percent' => 5,
            ],
            [
                'product_id'       => $this->productB->id,
                'qty_ordered'      => 20,
                'unit_price'       => 250000,
                'discount_percent' => 0,
            ],
        ], 250000, 11);

        $poItemA = $po->items->firstWhere('product_id', $this->productA->id);
        $poItemB = $po->items->firstWhere('product_id', $this->productB->id);

        // Buat LPB 1 & LPB 2 sebagai Draft terlebih dahulu sebelum di-approve bertahap
        $grn1 = $this->createGrnViaRoute($po, [$poItemA->id => 60, $poItemB->id => 20]);
        $grn2 = $this->createGrnViaRoute($po, [$poItemA->id => 40, $poItemB->id => 0]);

        $this->submitAndApproveGoodsReceipt($grn1, $this->admin);
        $journal1 = JournalEntry::with('lines')
            ->where('reference_type', GoodsReceipt::class)
            ->where('reference_id', $grn1->id)
            ->where('status', 'posted')
            ->firstOrFail();

        $this->assertEquals(11945370.0, (float) $journal1->lines->where('chart_of_account_id', $this->coaPersediaan->id)->sum('debit'));
        $this->assertEquals(11945370.0, (float) $journal1->lines->where('chart_of_account_id', $this->coaBelumTertagih->id)->sum('credit'));

        $this->submitAndApproveGoodsReceipt($grn2, $this->admin);
        $journal2 = JournalEntry::with('lines')
            ->where('reference_type', GoodsReceipt::class)
            ->where('reference_id', $grn2->id)
            ->where('status', 'posted')
            ->firstOrFail();

        $this->assertEquals(4679630.0, (float) $journal2->lines->where('chart_of_account_id', $this->coaPersediaan->id)->sum('debit'));
        $this->assertEquals(4679630.0, (float) $journal2->lines->where('chart_of_account_id', $this->coaBelumTertagih->id)->sum('credit'));

        $totalInventoryPosted = (float) $journal1->lines->where('chart_of_account_id', $this->coaPersediaan->id)->sum('debit')
            + (float) $journal2->lines->where('chart_of_account_id', $this->coaPersediaan->id)->sum('debit');
        $this->assertEquals((float) $po->total_amount - (float) $po->tax_amount, $totalInventoryPosted);

        $inv1 = $this->createAndPostInvoiceViaRoute($po, $grn1, 11);
        $inv2 = $this->createAndPostInvoiceViaRoute($po, $grn2, 11);

        $this->assertEquals(11945370.0, (float) $inv1->amount);
        $this->assertEquals(4679630.0, (float) $inv2->amount);
        $this->assertEquals(0.0, $this->netAccountBalance($this->coaBelumTertagih));
    }

    public function test_updating_draft_goods_receipt_preserves_net_unit_cost(): void
    {
        $po = $this->createConfirmedPoViaRoute([
            [
                'product_id'       => $this->productA->id,
                'qty_ordered'      => 10,
                'unit_price'       => 100000,
                'discount_percent' => 10,
            ],
        ], 90000, 11);

        $poItem = $po->items->first();
        $expectedUnitCost = app(JournalService::class)->calculatePoItemNetUnitCost($po, $poItem);
        $this->assertEquals(81000.0, $expectedUnitCost);

        $grn = $this->createGrnViaRoute($po, [$poItem->id => 4]);
        $this->assertEquals($expectedUnitCost, (float) $grn->items->first()->unit_cost);

        $resUpdate = $this->actingAs($this->admin)->put(route('purchase.goods-receipts.update', $grn), [
            'warehouse_id'  => $this->warehouse->id,
            'received_date' => now()->toDateString(),
            'items'         => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'qty_physical'           => 8,
                    'qty_rejected'           => 0,
                    'condition'              => 'Good',
                    'shortage_reason'        => 'none',
                ],
            ],
        ]);
        $resUpdate->assertRedirect(route('purchase.goods-receipts.index'));

        $grn->refresh();
        $grn->load('items');
        $this->assertEquals(8, $grn->items->first()->qty_received);
        $this->assertEquals($expectedUnitCost, (float) $grn->items->first()->unit_cost);
    }

    public function test_full_receipt_without_discount_regression_posts_exact_dpp(): void
    {
        $po = $this->createConfirmedPoViaRoute([
            [
                'product_id'       => $this->productA->id,
                'qty_ordered'      => 10,
                'unit_price'       => 50000,
                'discount_percent' => 0,
            ],
        ], 0, 11);

        $poItem = $po->items->first();
        $grn = $this->createGrnViaRoute($po, [$poItem->id => 10]);

        $this->assertEquals(50000.0, (float) $grn->items->first()->unit_cost);
        $this->submitAndApproveGoodsReceipt($grn, $this->admin);

        $journal = JournalEntry::with('lines')
            ->where('reference_type', GoodsReceipt::class)
            ->where('reference_id', $grn->id)
            ->where('status', 'posted')
            ->firstOrFail();

        $this->assertEquals(500000.0, (float) $journal->lines->where('chart_of_account_id', $this->coaPersediaan->id)->sum('debit'));
        $this->assertEquals(500000.0, (float) $journal->lines->where('chart_of_account_id', $this->coaBelumTertagih->id)->sum('credit'));

        $this->createAndPostInvoiceViaRoute($po, $grn, 11);
        $this->assertEquals(0.0, $this->netAccountBalance($this->coaBelumTertagih));
    }
}
