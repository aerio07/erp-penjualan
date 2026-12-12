<?php

namespace Tests\Feature;

use App\Enums\GoodsReceiptStatus;
use App\Enums\PurchaseInvoiceStatus;
use App\Enums\PurchaseOrderStatus;
use App\Models\AppInterface;
use App\Models\ApprovalRequest;
use App\Models\ChartOfAccount;
use App\Models\Customer;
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
use App\Models\SalesOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderHeaderDiscountPercentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Supplier $supplier;
    private Customer $customer;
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
            'code'              => 'SUP-PCT',
            'name'              => 'Supplier Persen Diskon',
            'payment_term_days' => 30,
            'is_active'         => true,
        ]);

        $this->customer = Customer::create([
            'code'      => 'CUST-PCT',
            'name'      => 'Customer Persen Diskon',
            'is_active' => true,
        ]);

        $this->warehouse = Warehouse::create([
            'code'      => 'WH-PCT',
            'name'      => 'Gudang Persen Diskon',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'sku'            => 'SKU-PCT-01',
            'name'           => 'Produk Uji Diskon Persen',
            'unit'           => 'pcs',
            'purchase_price' => 100000,
            'sell_price'     => 150000,
            'is_active'      => true,
        ]);
    }

    private function createApprovedPr(int $qty = 10): PurchaseRequest
    {
        $pr = PurchaseRequest::create([
            'pr_number'     => 'PR-PCT-' . uniqid(),
            'user_id'       => $this->admin->id,
            'warehouse_id'  => $this->warehouse->id,
            'request_date'  => now()->toDateString(),
            'required_date' => now()->addDays(7)->toDateString(),
            'status'        => 'confirmed',
        ]);

        PurchaseRequestItem::create([
            'purchase_request_id' => $pr->id,
            'product_id'          => $this->product->id,
            'qty'                 => $qty,
        ]);

        return $pr;
    }

    private function setupPurchaseAccountingInterfaces(): void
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

    public function test_po_store_with_header_discount_percent_computes_amount_tax_total_and_renders_views(): void
    {
        $pr = $this->createApprovedPr(10);

        // Gross: 10 * 100.000 = 1.000.000
        // Item discount 5%: -50.000 -> Net subtotal = 950.000
        // Header discount 10%: -95.000 -> DPP = 855.000
        // PPN 11%: 94.050 -> Total = 949.050
        $res = $this->actingAs($this->admin)->post(route('purchase.orders.store'), [
            'purchase_request_id' => $pr->id,
            'supplier_id'         => $this->supplier->id,
            'order_date'          => now()->toDateString(),
            'expected_date'       => now()->addDays(5)->toDateString(),
            'tax_rate'            => 11,
            'discount_percent'    => 10,
            'discount_amount'     => 999, // harus diabaikan karena discount_percent > 0
            'items'               => [
                [
                    'product_id'       => $this->product->id,
                    'qty_ordered'      => 10,
                    'unit_price'       => 100000,
                    'discount_percent' => 5,
                ],
            ],
        ]);

        $res->assertRedirect(route('purchase.orders.index'));

        $po = PurchaseOrder::where('purchase_request_id', $pr->id)->firstOrFail();
        $this->assertEquals(10.00, (float) $po->discount_percent);
        $this->assertEquals(95000.00, (float) $po->discount_amount);
        $this->assertEquals(94050.00, (float) $po->tax_amount);
        $this->assertEquals(949050.00, (float) $po->total_amount);

        $showRes = $this->actingAs($this->admin)->get(route('purchase.orders.show', $po));
        $showRes->assertOk();
        $showRes->assertSee('Diskon Header (10%)');

        $editRes = $this->actingAs($this->admin)->get(route('purchase.orders.edit', $po));
        $editRes->assertOk();
        $editRes->assertSee('name="discount_percent"', false);

        $pdfHtml = view('pdf.purchase-order', ['order' => $po->fresh(['supplier', 'user', 'items.product', 'purchaseRequest', 'approvalRequests.approver'])])->render();
        $this->assertStringContainsString('Diskon Header (10%):', $pdfHtml);
    }

    public function test_po_supports_comma_decimal_percent_and_switching_between_percent_and_nominal_on_update(): void
    {
        $pr = $this->createApprovedPr(10);

        // Subtotal = 1.000.000, discount_percent = 2,5% -> 25.000
        // DPP = 975.000, PPN 11% = 107.250, Total = 1.082.250
        $res = $this->actingAs($this->admin)->post(route('purchase.orders.store'), [
            'purchase_request_id' => $pr->id,
            'supplier_id'         => $this->supplier->id,
            'order_date'          => now()->toDateString(),
            'expected_date'       => now()->addDays(5)->toDateString(),
            'tax_rate'            => 11,
            'discount_percent'    => '2,5',
            'discount_amount'     => 0,
            'items'               => [
                [
                    'product_id'       => $this->product->id,
                    'qty_ordered'      => 10,
                    'unit_price'       => 100000,
                    'discount_percent' => 0,
                ],
            ],
        ]);
        $res->assertRedirect(route('purchase.orders.index'));

        $po = PurchaseOrder::where('purchase_request_id', $pr->id)->firstOrFail();
        $this->assertEquals(2.50, (float) $po->discount_percent);
        $this->assertEquals(25000.00, (float) $po->discount_amount);
        $this->assertEquals(107250.00, (float) $po->tax_amount);
        $this->assertEquals(1082250.00, (float) $po->total_amount);

        // Switch ke nominal Rp 100.000 (discount_percent = 0)
        $upd1 = $this->actingAs($this->admin)->put(route('purchase.orders.update', $po), [
            'supplier_id'      => $this->supplier->id,
            'order_date'       => now()->toDateString(),
            'expected_date'    => now()->addDays(5)->toDateString(),
            'tax_rate'         => 11,
            'discount_percent' => 0,
            'discount_amount'  => 100000,
            'items'            => [
                [
                    'product_id'       => $this->product->id,
                    'qty_ordered'      => 10,
                    'unit_price'       => 100000,
                    'discount_percent' => 0,
                ],
            ],
        ]);
        $upd1->assertRedirect(route('purchase.orders.index'));

        $po->refresh();
        $this->assertEquals(0.00, (float) $po->discount_percent);
        $this->assertEquals(100000.00, (float) $po->discount_amount);
        $this->assertEquals(99000.00, (float) $po->tax_amount);
        $this->assertEquals(999000.00, (float) $po->total_amount);

        // Switch kembali ke 12.5% -> 125.000, DPP = 875.000, PPN = 96.250, Total = 971.250
        $upd2 = $this->actingAs($this->admin)->put(route('purchase.orders.update', $po), [
            'supplier_id'      => $this->supplier->id,
            'order_date'       => now()->toDateString(),
            'expected_date'    => now()->addDays(5)->toDateString(),
            'tax_rate'         => 11,
            'discount_percent' => 12.5,
            'discount_amount'  => 0,
            'items'            => [
                [
                    'product_id'       => $this->product->id,
                    'qty_ordered'      => 10,
                    'unit_price'       => 100000,
                    'discount_percent' => 0,
                ],
            ],
        ]);
        $upd2->assertRedirect(route('purchase.orders.index'));

        $po->refresh();
        $this->assertEquals(12.50, (float) $po->discount_percent);
        $this->assertEquals(125000.00, (float) $po->discount_amount);
        $this->assertEquals(96250.00, (float) $po->tax_amount);
        $this->assertEquals(971250.00, (float) $po->total_amount);
    }

    public function test_po_rejects_invalid_discount_percent_and_keeps_nominal_only_backward_compatible(): void
    {
        $pr = $this->createApprovedPr(10);

        $badHigh = $this->actingAs($this->admin)->post(route('purchase.orders.store'), [
            'purchase_request_id' => $pr->id,
            'supplier_id'         => $this->supplier->id,
            'order_date'          => now()->toDateString(),
            'expected_date'       => now()->addDays(5)->toDateString(),
            'tax_rate'            => 11,
            'discount_percent'    => 105,
            'items'               => [
                [
                    'product_id'       => $this->product->id,
                    'qty_ordered'      => 10,
                    'unit_price'       => 100000,
                    'discount_percent' => 0,
                ],
            ],
        ]);
        $badHigh->assertSessionHasErrors('discount_percent');

        $badNeg = $this->actingAs($this->admin)->post(route('purchase.orders.store'), [
            'purchase_request_id' => $pr->id,
            'supplier_id'         => $this->supplier->id,
            'order_date'          => now()->toDateString(),
            'expected_date'       => now()->addDays(5)->toDateString(),
            'tax_rate'            => 11,
            'discount_percent'    => -5,
            'items'               => [
                [
                    'product_id'       => $this->product->id,
                    'qty_ordered'      => 10,
                    'unit_price'       => 100000,
                    'discount_percent' => 0,
                ],
            ],
        ]);
        $badNeg->assertSessionHasErrors('discount_percent');

        // Payload lama tanpa field discount_percent harus tetap jalan normal
        $legacy = $this->actingAs($this->admin)->post(route('purchase.orders.store'), [
            'purchase_request_id' => $pr->id,
            'supplier_id'         => $this->supplier->id,
            'order_date'          => now()->toDateString(),
            'expected_date'       => now()->addDays(5)->toDateString(),
            'tax_rate'            => 11,
            'discount_amount'     => 50000,
            'items'               => [
                [
                    'product_id'       => $this->product->id,
                    'qty_ordered'      => 10,
                    'unit_price'       => 100000,
                    'discount_percent' => 0,
                ],
            ],
        ]);
        $legacy->assertRedirect(route('purchase.orders.index'));

        $po = PurchaseOrder::where('purchase_request_id', $pr->id)->firstOrFail();
        $this->assertEquals(0.00, (float) $po->discount_percent);
        $this->assertEquals(50000.00, (float) $po->discount_amount);
        $this->assertEquals(104500.00, (float) $po->tax_amount);
        $this->assertEquals(1054500.00, (float) $po->total_amount);
    }

    public function test_po_header_discount_percent_integrates_cleanly_with_grn_and_purchase_invoice_journals(): void
    {
        $this->setupPurchaseAccountingInterfaces();
        $pr = $this->createApprovedPr(10);

        // Subtotal 1.000.000, header discount 10% = 100.000 -> DPP = 900.000, PPN 11% = 99.000, Total = 999.000
        $res = $this->actingAs($this->admin)->post(route('purchase.orders.store'), [
            'purchase_request_id' => $pr->id,
            'supplier_id'         => $this->supplier->id,
            'order_date'          => now()->toDateString(),
            'expected_date'       => now()->addDays(5)->toDateString(),
            'tax_rate'            => 11,
            'discount_percent'    => 10,
            'items'               => [
                [
                    'product_id'       => $this->product->id,
                    'qty_ordered'      => 10,
                    'unit_price'       => 100000,
                    'discount_percent' => 0,
                ],
            ],
        ]);
        $res->assertRedirect(route('purchase.orders.index'));

        $po = PurchaseOrder::with('items')->where('purchase_request_id', $pr->id)->firstOrFail();
        $po->update(['status' => PurchaseOrderStatus::Confirmed]);
        $poItem = $po->items->first();

        // Buat & approve LPB penuh
        $grnRes = $this->actingAs($this->admin)->post(route('purchase.goods-receipts.store'), [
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
        ]);
        $grnRes->assertRedirect();

        $grn = GoodsReceipt::where('purchase_order_id', $po->id)->firstOrFail();
        $this->submitAndApproveGoodsReceipt($grn, $this->admin);

        $grn->refresh();
        $this->assertEquals(GoodsReceiptStatus::Confirmed, $grn->status);

        $grnJournal = JournalEntry::where('reference_type', GoodsReceipt::class)
            ->where('reference_id', $grn->id)
            ->where('status', 'posted')
            ->firstOrFail();
        $persediaanDebit = (float) JournalLine::where('journal_entry_id', $grnJournal->id)
            ->where('chart_of_account_id', $this->coaPersediaan->id)
            ->sum('debit');
        $this->assertEquals(900000.00, $persediaanDebit);

        // Buat & post Purchase Invoice
        $invRes = $this->actingAs($this->admin)->post(route('purchase.invoices.store'), [
            'purchase_order_id' => $po->id,
            'goods_receipt_id'  => $grn->id,
            'invoice_date'      => now()->toDateString(),
            'due_date'          => now()->addDays(30)->toDateString(),
            'tax_rate'          => 11,
        ]);
        $invRes->assertRedirect(route('purchase.invoices.index'));

        $invoice = PurchaseInvoice::where('goods_receipt_id', $grn->id)->firstOrFail();
        $this->assertEquals(900000.00, (float) $invoice->amount);
        $this->assertEquals(99000.00, (float) $invoice->tax_amount);
        $this->assertEquals(999000.00, (float) $invoice->total_amount);

        $postRes = $this->actingAs($this->admin)->post(route('purchase.invoices.post', $invoice));
        $postRes->assertRedirect(route('purchase.invoices.show', $invoice));

        $approval = ApprovalRequest::where('approvable_type', PurchaseInvoice::class)
            ->where('approvable_id', $invoice->id)
            ->where('status', 'pending')
            ->firstOrFail();
        $this->actingAs($this->admin)->patch(route('approvals.approve', $approval));
        $invoice->refresh();
        $this->assertEquals(PurchaseInvoiceStatus::Unpaid, $invoice->status);

        // Pembelian Belum Tertagih harus nihil (saldo 0)
        $netBelumTertagih = (float) JournalLine::where('chart_of_account_id', $this->coaBelumTertagih->id)
            ->whereHas('journalEntry', fn ($q) => $q->where('status', 'posted'))
            ->sum('credit')
            - (float) JournalLine::where('chart_of_account_id', $this->coaBelumTertagih->id)
                ->whereHas('journalEntry', fn ($q) => $q->where('status', 'posted'))
                ->sum('debit');
        $this->assertEquals(0.00, round($netBelumTertagih, 2));
    }

    public function test_so_store_with_header_discount_percent_computes_amount_tax_total_and_renders_views(): void
    {
        // Gross: 10 * 150.000 = 1.500.000
        // Item discount 10%: -150.000 -> Net subtotal = 1.350.000
        // Header discount 5%: -67.500 -> DPP = 1.282.500
        // PPN 11%: 141.075 -> Total = 1.423.575
        $res = $this->actingAs($this->admin)->post(route('sales.orders.store'), [
            'customer_id'      => $this->customer->id,
            'order_date'       => now()->toDateString(),
            'tax_rate'         => 11,
            'discount_percent' => 5,
            'discount_amount'  => 123, // harus diabaikan karena discount_percent > 0
            'items'            => [
                [
                    'product_id'       => $this->product->id,
                    'qty_ordered'      => 10,
                    'unit_price'       => 150000,
                    'discount_percent' => 10,
                ],
            ],
        ]);
        $res->assertRedirect(route('sales.orders.index'));

        $so = SalesOrder::where('customer_id', $this->customer->id)->firstOrFail();
        $this->assertEquals(5.00, (float) $so->discount_percent);
        $this->assertEquals(67500.00, (float) $so->discount_amount);
        $this->assertEquals(141075.00, (float) $so->tax_amount);
        $this->assertEquals(1423575.00, (float) $so->total_amount);

        $showRes = $this->actingAs($this->admin)->get(route('sales.orders.show', $so));
        $showRes->assertOk();
        $showRes->assertSee('Diskon Header (5%)');

        $editRes = $this->actingAs($this->admin)->get(route('sales.orders.edit', $so));
        $editRes->assertOk();
        $editRes->assertSee('name="discount_percent"', false);

        $pdfHtml = view('pdf.sales-order', ['order' => $so->fresh(['customer', 'user', 'items.product', 'approvalRequests.approver'])])->render();
        $this->assertStringContainsString('Diskon Header (5%):', $pdfHtml);
    }

    public function test_so_supports_comma_decimal_100_percent_and_switching_to_nominal_on_update(): void
    {
        // Subtotal = 1.000.000, discount_percent = 2,5% -> 25.000
        $res = $this->actingAs($this->admin)->post(route('sales.orders.store'), [
            'customer_id'      => $this->customer->id,
            'order_date'       => now()->toDateString(),
            'tax_rate'         => 11,
            'discount_percent' => '2,5',
            'items'            => [
                [
                    'product_id'       => $this->product->id,
                    'qty_ordered'      => 10,
                    'unit_price'       => 100000,
                    'discount_percent' => 0,
                ],
            ],
        ]);
        $res->assertRedirect(route('sales.orders.index'));

        $so = SalesOrder::where('customer_id', $this->customer->id)->firstOrFail();
        $this->assertEquals(2.50, (float) $so->discount_percent);
        $this->assertEquals(25000.00, (float) $so->discount_amount);
        $this->assertEquals(107250.00, (float) $so->tax_amount);
        $this->assertEquals(1082250.00, (float) $so->total_amount);

        $showRes = $this->actingAs($this->admin)->get(route('sales.orders.show', $so));
        $showRes->assertOk();
        $showRes->assertSee('Diskon Header (2,5%)');

        // Update ke 100% -> DPP = 0, PPN = 0, Total = 0
        $upd100 = $this->actingAs($this->admin)->put(route('sales.orders.update', $so), [
            'customer_id'      => $this->customer->id,
            'order_date'       => now()->toDateString(),
            'tax_rate'         => 11,
            'discount_percent' => 100,
            'items'            => [
                [
                    'product_id'       => $this->product->id,
                    'qty_ordered'      => 10,
                    'unit_price'       => 100000,
                    'discount_percent' => 0,
                ],
            ],
        ]);
        $upd100->assertRedirect(route('sales.orders.index'));

        $so->refresh();
        $this->assertEquals(100.00, (float) $so->discount_percent);
        $this->assertEquals(1000000.00, (float) $so->discount_amount);
        $this->assertEquals(0.00, (float) $so->tax_amount);
        $this->assertEquals(0.00, (float) $so->total_amount);

        // Update switch ke nominal Rp 200.000 (discount_percent = 0)
        $updNom = $this->actingAs($this->admin)->put(route('sales.orders.update', $so), [
            'customer_id'      => $this->customer->id,
            'order_date'       => now()->toDateString(),
            'tax_rate'         => 11,
            'discount_percent' => 0,
            'discount_amount'  => 200000,
            'items'            => [
                [
                    'product_id'       => $this->product->id,
                    'qty_ordered'      => 10,
                    'unit_price'       => 100000,
                    'discount_percent' => 0,
                ],
            ],
        ]);
        $updNom->assertRedirect(route('sales.orders.index'));

        $so->refresh();
        $this->assertEquals(0.00, (float) $so->discount_percent);
        $this->assertEquals(200000.00, (float) $so->discount_amount);
        $this->assertEquals(88000.00, (float) $so->tax_amount);
        $this->assertEquals(888000.00, (float) $so->total_amount);
    }

    public function test_so_rejects_invalid_discount_percent_and_keeps_nominal_only_backward_compatible(): void
    {
        $badHigh = $this->actingAs($this->admin)->post(route('sales.orders.store'), [
            'customer_id'      => $this->customer->id,
            'order_date'       => now()->toDateString(),
            'tax_rate'         => 11,
            'discount_percent' => 101,
            'items'            => [
                [
                    'product_id'       => $this->product->id,
                    'qty_ordered'      => 10,
                    'unit_price'       => 150000,
                    'discount_percent' => 0,
                ],
            ],
        ]);
        $badHigh->assertSessionHasErrors('discount_percent');

        $badNeg = $this->actingAs($this->admin)->post(route('sales.orders.store'), [
            'customer_id'      => $this->customer->id,
            'order_date'       => now()->toDateString(),
            'tax_rate'         => 11,
            'discount_percent' => -1,
            'items'            => [
                [
                    'product_id'       => $this->product->id,
                    'qty_ordered'      => 10,
                    'unit_price'       => 150000,
                    'discount_percent' => 0,
                ],
            ],
        ]);
        $badNeg->assertSessionHasErrors('discount_percent');

        $badExceed = $this->actingAs($this->admin)->post(route('sales.orders.store'), [
            'customer_id'     => $this->customer->id,
            'order_date'      => now()->toDateString(),
            'tax_rate'        => 11,
            'discount_amount' => 2000000,
            'items'           => [
                [
                    'product_id'       => $this->product->id,
                    'qty_ordered'      => 10,
                    'unit_price'       => 150000,
                    'discount_percent' => 0,
                ],
            ],
        ]);
        $badExceed->assertSessionHasErrors('discount_amount');

        // Payload lama tanpa field discount_percent tetap berjalan
        $legacy = $this->actingAs($this->admin)->post(route('sales.orders.store'), [
            'customer_id'     => $this->customer->id,
            'order_date'      => now()->toDateString(),
            'tax_rate'        => 11,
            'discount_amount' => 300000,
            'items'           => [
                [
                    'product_id'       => $this->product->id,
                    'qty_ordered'      => 10,
                    'unit_price'       => 150000,
                    'discount_percent' => 0,
                ],
            ],
        ]);
        $legacy->assertRedirect(route('sales.orders.index'));

        $so = SalesOrder::where('customer_id', $this->customer->id)->firstOrFail();
        $this->assertEquals(0.00, (float) $so->discount_percent);
        $this->assertEquals(300000.00, (float) $so->discount_amount);
        $this->assertEquals(132000.00, (float) $so->tax_amount);
        $this->assertEquals(1332000.00, (float) $so->total_amount);

        $pdfHtml = view('pdf.sales-order', ['order' => $so->fresh(['customer', 'user', 'items.product', 'approvalRequests.approver'])])->render();
        $this->assertStringContainsString('Diskon Header:', $pdfHtml);
        $this->assertStringNotContainsString('Diskon Header (0%):', $pdfHtml);
    }
}
