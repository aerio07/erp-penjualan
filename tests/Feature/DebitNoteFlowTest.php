<?php

namespace Tests\Feature;

use App\Enums\PurchaseInvoiceStatus;
use App\Enums\SalesInvoiceStatus;
use App\Models\ChartOfAccount;
use App\Models\Customer;
use App\Models\DebitNote;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\ChartOfAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DebitNoteFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ChartOfAccountSeeder::class);
    }

    public function test_can_view_debit_note_index(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('accounting.debit-notes.index'));
        $response->assertStatus(200);
        $response->assertSee('Debet Note');
    }

    public function test_can_create_and_post_debit_note_for_purchase_invoice_without_manual_accounts_or_tax(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $supplier = Supplier::create([
            'code'         => 'SUP-0001',
            'name'         => 'ALAM LESTARI UNGGUL',
            'phone'        => '08123456789',
            'payment_term' => 'net_30',
        ]);

        $po = PurchaseOrder::create([
            'po_number'    => 'PO-001',
            'supplier_id'  => $supplier->id,
            'user_id'      => $admin->id,
            'order_date'   => now()->toDateString(),
            'status'       => \App\Enums\PurchaseOrderStatus::Confirmed,
            'total_amount' => 10000000,
        ]);

        $invoice = PurchaseInvoice::create([
            'invoice_number' => 'AP-B-SBY-2607-01072',
            'purchase_order_id' => $po->id,
            'amount' => 10000000,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'total_amount' => 10000000,
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'status' => PurchaseInvoiceStatus::Unpaid,
        ]);

        $this->assertEquals(10000000, $invoice->fresh()->outstanding_amount);

        // 1. Submit store as draft WITHOUT accounts and WITHOUT tax
        $payload = [
            'dn_type'       => 'AP',
            'dn_date'       => now()->toDateString(),
            'supplier_id'   => $supplier->id,
            'notes'         => 'POTONG SELISIH 2% BIAYA KIRIM',
            'invoices'      => [
                [
                    'invoice_id'       => $invoice->id,
                    'invoice_number'   => $invoice->invoice_number,
                    'remaining_amount' => 10000000,
                    'paid_amount'      => 0,
                    'dn_amount'        => 200000,
                ],
            ],
        ];

        $response = $this->actingAs($admin)->post(route('accounting.debit-notes.store'), $payload);
        $dn = DebitNote::first();
        $this->assertNotNull($dn);
        $response->assertRedirect(route('accounting.debit-notes.index'));

        // Assert Debit Note created as DRAFT
        $this->assertEquals('draft', $dn->status);
        $this->assertEquals(200000, (float)$dn->total_amount);
        $this->assertNull($dn->journal_entry_id);

        // Accounts automatically generated
        $this->assertCount(1, $dn->accounts);
        $account = $dn->accounts->first();
        $this->assertNotNull($account->debitAccount);
        $this->assertNotNull($account->creditAccount);
        // AP: Hutang Usaha is debited (liability)
        $this->assertEquals('2-1100', $account->debitAccount->code);

        // While draft, invoice outstanding is not yet deducted
        $this->assertEquals(10000000, $invoice->fresh()->outstanding_amount);

        // Check balance amount in invoice record (10.000.000 - 200.000 = 9.800.000)
        $this->assertEquals(9800000, (float)$dn->invoices->first()->balance_amount);

        // 2. Post from View (Show) -> redirects to index!
        $postRes = $this->actingAs($admin)->patch(route('accounting.debit-notes.post', $dn));
        $postRes->assertRedirect(route('accounting.debit-notes.index'));

        $dn->refresh();
        $this->assertEquals('posted', $dn->status);
        $this->assertNotNull($dn->journal_entry_id);

        // After posting, invoice outstanding is reduced
        $this->assertEquals(9800000, $invoice->fresh()->outstanding_amount);

        // Test Print View
        $printRes = $this->actingAs($admin)->get(route('accounting.debit-notes.print', $dn));
        $printRes->assertStatus(200);
        $printRes->assertSee('BUKTI DEBET NOTE');

        // Membatalkan DN posted (= hapus jurnal) khusus Super Admin
        $this->actingAs($admin)->patch(route('accounting.debit-notes.cancel', $dn))->assertSessionHas('error');
        $this->assertEquals('posted', $dn->fresh()->status);

        $superAdmin = User::factory()->create(['role' => 'superadmin']);
        $cancelRes = $this->actingAs($superAdmin)->patch(route('accounting.debit-notes.cancel', $dn));
        $cancelRes->assertRedirect();
        $this->assertEquals('cancelled', $dn->fresh()->status);
        $this->assertEquals(10000000, $invoice->fresh()->outstanding_amount);
    }

    public function test_debit_note_ar_increases_customer_outstanding_receivable(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = Customer::create([
            'code'         => 'CUST-0001',
            'name'         => 'PT MAJU JAYA',
            'phone'        => '08987654321',
            'payment_term' => 'net_30',
        ]);

        $so = SalesOrder::create([
            'so_number'    => 'SO-001',
            'customer_id'  => $customer->id,
            'user_id'      => $admin->id,
            'order_date'   => now()->toDateString(),
            'status'       => \App\Enums\SalesOrderStatus::Confirmed,
            'total_amount' => 5000000,
        ]);

        $invoice = SalesInvoice::create([
            'invoice_number' => 'SI-2026-0001',
            'sales_order_id' => $so->id,
            'amount' => 5000000,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'total_amount' => 5000000,
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'status' => SalesInvoiceStatus::Unpaid,
        ]);

        $this->assertEquals(5000000, $invoice->fresh()->outstanding_amount);

        // Create AR Debit Note: additional charge 500.000 (receivable increases)
        $payload = [
            'dn_type'       => 'AR',
            'dn_date'       => now()->toDateString(),
            'customer_id'   => $customer->id,
            'notes'         => 'TAMBAHAN ONGKOS KIRIM KHUSUS',
            'invoices'      => [
                [
                    'invoice_id'       => $invoice->id,
                    'invoice_number'   => $invoice->invoice_number,
                    'remaining_amount' => 5000000,
                    'paid_amount'      => 0,
                    'dn_amount'        => 500000,
                ],
            ],
        ];

        $response = $this->actingAs($admin)->post(route('accounting.debit-notes.store'), $payload);
        $response->assertRedirect(route('accounting.debit-notes.index'));

        $dn = DebitNote::first();
        $this->assertNotNull($dn);
        $this->assertEquals('AR', $dn->dn_type);

        // Sisa Akhir for AR = 5.000.000 + 500.000 = 5.500.000
        $this->assertEquals(5500000, (float)$dn->invoices->first()->balance_amount);

        // Account generated: Debet Piutang Usaha (1-1200)
        $this->assertEquals('1-1200', $dn->accounts->first()->debitAccount->code);

        // Post Debit Note -> redirects to index!
        $postRes = $this->actingAs($admin)->patch(route('accounting.debit-notes.post', $dn));
        $postRes->assertRedirect(route('accounting.debit-notes.index'));

        // Customer receivable increased to 5.500.000
        $this->assertEquals(5500000, $invoice->fresh()->outstanding_amount);

        // Cancel Debit Note posted: khusus Super Admin
        $this->actingAs(User::factory()->create(['role' => 'superadmin']))->patch(route('accounting.debit-notes.cancel', $dn));
        $this->assertEquals(5000000, $invoice->fresh()->outstanding_amount);
    }
}
