<?php

namespace Tests\Feature;

use App\Models\ChartOfAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChartOfAccountParentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $finance;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->finance = User::factory()->create(['role' => 'finance']);
    }

    public function test_can_create_parent_and_child_account(): void
    {
        // 1. Create parent account
        $responseParent = $this->actingAs($this->finance)->post(route('master.chart-of-accounts.store'), [
            'code'           => '1-1100',
            'name'           => 'Kas & Bank',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'parent_id'      => null,
            'is_active'      => 1,
        ]);

        $responseParent->assertRedirect(route('master.chart-of-accounts.index'));

        $parent = ChartOfAccount::where('code', '1-1100')->first();
        $this->assertNotNull($parent);
        $this->assertNull($parent->parent_id);

        // 2. Create child account
        $responseChild = $this->actingAs($this->finance)->post(route('master.chart-of-accounts.store'), [
            'code'           => '1-1110',
            'name'           => 'Bank BCA',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'parent_id'      => $parent->id,
            'is_active'      => 1,
        ]);

        $responseChild->assertRedirect(route('master.chart-of-accounts.index'));

        $child = ChartOfAccount::where('code', '1-1110')->first();
        $this->assertNotNull($child);
        $this->assertEquals($parent->id, $child->parent_id);
        $this->assertEquals('Kas & Bank', $child->parent->name);
        $this->assertTrue($parent->children->contains($child));
    }

    public function test_can_create_child_account_with_sub_code_only(): void
    {
        $parent = ChartOfAccount::create([
            'code'           => '1-1100',
            'name'           => 'Kas & Bank',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'parent_id'      => null,
            'is_active'      => true,
        ]);

        // User hanya menginput kode sub-akun "01" (tanpa mengetik 1-1100)
        $response = $this->actingAs($this->finance)->post(route('master.chart-of-accounts.store'), [
            'code'           => '01',
            'name'           => 'Kas Kecil',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'parent_id'      => $parent->id,
            'is_active'      => 1,
        ]);

        $response->assertRedirect(route('master.chart-of-accounts.index'));

        $child = ChartOfAccount::where('code', '1-1100-01')->first();
        $this->assertNotNull($child);
        $this->assertEquals($parent->id, $child->parent_id);
        $this->assertEquals('Kas Kecil', $child->name);
    }

    public function test_can_search_chart_of_accounts_by_name(): void
    {
        ChartOfAccount::create([
            'code'           => '1-1110',
            'name'           => 'Bank BCA Operasional',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        ChartOfAccount::create([
            'code'           => '1-1200',
            'name'           => 'Piutang Usaha Lokal',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        // Pencarian dengan huruf kecil "bca"
        $response1 = $this->actingAs($this->finance)->get(route('master.chart-of-accounts.index', ['q' => 'bca']));
        $response1->assertOk();
        $response1->assertSee('Bank BCA Operasional');
        $response1->assertDontSee('Piutang Usaha Lokal');

        // Pencarian dengan huruf kecil "piutang"
        $response2 = $this->actingAs($this->finance)->get(route('master.chart-of-accounts.index', ['q' => 'piutang']));
        $response2->assertOk();
        $response2->assertSee('Piutang Usaha Lokal');
        $response2->assertDontSee('Bank BCA Operasional');
    }

    public function test_can_update_account_parent(): void
    {
        $parent1 = ChartOfAccount::create([
            'code'           => '1-1100',
            'name'           => 'Kas & Bank',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        $parent2 = ChartOfAccount::create([
            'code'           => '1-1200',
            'name'           => 'Piutang Usaha',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        $child = ChartOfAccount::create([
            'code'           => '1-1199',
            'name'           => 'Akun Uji',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'parent_id'      => $parent1->id,
            'is_active'      => true,
        ]);

        // Update to parent 2
        $response = $this->actingAs($this->finance)->put(route('master.chart-of-accounts.update', $child), [
            'code'           => '1-1199',
            'name'           => 'Akun Uji Diperbarui',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'parent_id'      => $parent2->id,
            'is_active'      => 1,
        ]);

        $response->assertRedirect(route('master.chart-of-accounts.index'));

        $child->refresh();
        $this->assertEquals($parent2->id, $child->parent_id);
    }

    public function test_cannot_set_self_as_parent(): void
    {
        $acc = ChartOfAccount::create([
            'code'           => '1-1100',
            'name'           => 'Kas & Bank',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        $response = $this->actingAs($this->finance)->put(route('master.chart-of-accounts.update', $acc), [
            'code'           => '1-1100',
            'name'           => 'Kas & Bank',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'parent_id'      => $acc->id,
            'is_active'      => 1,
        ]);

        $response->assertSessionHasErrors('parent_id');
    }

    public function test_cannot_delete_parent_account_that_has_children(): void
    {
        $parent = ChartOfAccount::create([
            'code'           => '1-1100',
            'name'           => 'Kas & Bank',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        $child = ChartOfAccount::create([
            'code'           => '1-1110',
            'name'           => 'Bank BCA',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'parent_id'      => $parent->id,
            'is_active'      => true,
        ]);

        $response = $this->actingAs($this->finance)->delete(route('master.chart-of-accounts.destroy', $parent));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('chart_of_accounts', ['id' => $parent->id]);
    }

    public function test_can_view_chart_of_account_detail_page_with_journal_entries(): void
    {
        $account = ChartOfAccount::create([
            'code'           => '1-1110',
            'name'           => 'Bank BCA',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        $entry = \App\Models\JournalEntry::create([
            'entry_number' => 'JE-TEST-001',
            'entry_date'   => now()->toDateString(),
            'description'  => 'Test Jurnal',
            'status'       => 'posted',
            'created_by'   => $this->admin->id,
            'posted_by'    => $this->admin->id,
            'posted_at'    => now(),
        ]);

        \App\Models\JournalLine::create([
            'journal_entry_id'   => $entry->id,
            'chart_of_account_id' => $account->id,
            'debit'              => 5000000,
            'credit'             => 0,
            'description'        => 'Setoran modal',
        ]);

        $response = $this->actingAs($this->finance)->get(route('master.chart-of-accounts.show', $account));
        $response->assertStatus(200);
        $response->assertSee('Bank BCA');
        $response->assertSee('JE-TEST-001');
        $response->assertSee('5.000.000');
    }

    public function test_dynamic_hierarchical_leaf_accounts_for_kas_and_bank(): void
    {
        // Induk Kas & Bank
        $kasBankInduk = ChartOfAccount::create([
            'code'           => '1-1000',
            'name'           => 'Kas & Bank',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        // Induk Kas
        $kasInduk = ChartOfAccount::create([
            'parent_id'      => $kasBankInduk->id,
            'code'           => '1-1100',
            'name'           => 'Kas',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        // Anak Kas: Kas Kecil & Kas Besar
        $kasKecil = ChartOfAccount::create([
            'parent_id'      => $kasInduk->id,
            'code'           => '1-1101',
            'name'           => 'Kas Kecil',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        $kasBesar = ChartOfAccount::create([
            'parent_id'      => $kasInduk->id,
            'code'           => '1-1102',
            'name'           => 'Kas Besar',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        // Sub-anak (Cucu) di bawah Kas Kecil: Kas IDR & Kas USD
        $kasIdr = ChartOfAccount::create([
            'parent_id'      => $kasKecil->id,
            'code'           => '1-1101-01',
            'name'           => 'Kas Kecil IDR',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        $kasUsd = ChartOfAccount::create([
            'parent_id'      => $kasKecil->id,
            'code'           => '1-1101-02',
            'name'           => 'Kas Kecil USD',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        // Induk Bank
        $bankInduk = ChartOfAccount::create([
            'parent_id'      => $kasBankInduk->id,
            'code'           => '1-1150',
            'name'           => 'Bank',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        // Anak Bank: BCA, Mandiri, BNI
        $bankBca = ChartOfAccount::create([
            'parent_id'      => $bankInduk->id,
            'code'           => '1-1110',
            'name'           => 'Bank BCA',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        $bankMandiri = ChartOfAccount::create([
            'parent_id'      => $bankInduk->id,
            'code'           => '1-1120',
            'name'           => 'Bank Mandiri',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        // 1. Verifikasi getActiveKasAccounts hanya menghasilkan akun leaf (ujung)
        $kasLeaves = ChartOfAccount::getActiveKasAccounts();
        $kasCodes = $kasLeaves->pluck('code')->all();

        // Kas Kecil bukan leaf karena punya anak (Kas IDR & Kas USD)
        $this->assertNotContains('1-1100', $kasCodes, 'Induk Kas tidak boleh muncul');
        $this->assertNotContains('1-1101', $kasCodes, 'Kas Kecil tidak boleh muncul karena punya sub-anak');
        $this->assertContains('1-1101-01', $kasCodes, 'Kas Kecil IDR harus muncul');
        $this->assertContains('1-1101-02', $kasCodes, 'Kas Kecil USD harus muncul');
        $this->assertContains('1-1102', $kasCodes, 'Kas Besar harus muncul');

        // 2. Verifikasi getActiveBankAccounts
        $bankLeaves = ChartOfAccount::getActiveBankAccounts();
        $bankCodes = $bankLeaves->pluck('code')->all();

        $this->assertNotContains('1-1150', $bankCodes, 'Induk Bank tidak boleh muncul');
        $this->assertContains('1-1110', $bankCodes, 'Bank BCA harus muncul');
        $this->assertContains('1-1120', $bankCodes, 'Bank Mandiri harus muncul');

        // 3. Verifikasi pada tampilan Cash Bank Expense create form
        $response = $this->actingAs($this->finance)->get(route('accounting.cash-bank-expenses.create'));
        $response->assertStatus(200);
        $response->assertSee('Kas Kecil IDR');
        $response->assertSee('Kas Kecil USD');
        $response->assertSee('Kas Besar');
        $response->assertSee('Bank BCA');
        $response->assertSee('Bank Mandiri');
    }
}
