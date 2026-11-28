<?php

namespace Tests\Feature;

use App\Models\AccountingPeriod;
use App\Models\CashBankExpense;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\UnpostLog;
use App\Models\User;
use App\Services\AccountingPeriodService;
use Database\Seeders\ChartOfAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminUnpostTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $admin;
    protected User $finance;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ChartOfAccountSeeder::class);

        $this->superAdmin = User::factory()->create(['role' => 'superadmin']);
        $this->admin      = User::factory()->create(['role' => 'admin']);
        $this->finance    = User::factory()->create(['role' => 'finance']);
    }

    private function postedExpense(string $date = null): CashBankExpense
    {
        $account = ChartOfAccount::first();
        $date ??= now()->toDateString();

        $expense = CashBankExpense::create([
            'company_name'        => 'PT Uji',
            'expense_number'      => 'CBE-UJI-0001',
            'type'                => 'KAS',
            'transaction_date'    => $date,
            'chart_of_account_id' => $account->id,
            'amount'              => 1500000,
            'status'              => 'draft',
            'created_by'          => $this->admin->id,
        ]);
        $expense->items()->create([
            'chart_of_account_id' => $account->id,
            'description'         => 'Biaya',
            'amount'              => 1500000,
        ]);

        $this->actingAs($this->admin)->patch(route('accounting.cash-bank-expenses.post', $expense));

        return $expense->refresh();
    }

    // ---- Role ----

    public function test_superadmin_inherits_access_to_role_restricted_pages(): void
    {
        $this->actingAs($this->superAdmin)->get(route('accounting.cash-bank-expenses.index'))->assertOk();
        $this->actingAs($this->superAdmin)->get(route('master.users.index'))->assertOk();
        $this->assertTrue($this->superAdmin->isAdmin());
    }

    public function test_admin_cannot_promote_user_to_superadmin(): void
    {
        $target = User::factory()->create(['role' => 'sales']);

        $this->actingAs($this->admin)->put(route('master.users.update', $target), [
            'name' => $target->name, 'email' => $target->email, 'role' => 'superadmin',
        ])->assertSessionHasErrors('role');

        $this->assertSame('sales', $target->fresh()->role);
    }

    public function test_admin_cannot_edit_or_delete_superadmin_account(): void
    {
        $this->actingAs($this->admin)->get(route('master.users.edit', $this->superAdmin))->assertForbidden();
        $this->actingAs($this->admin)->delete(route('master.users.destroy', $this->superAdmin))->assertForbidden();
        $this->assertNotNull($this->superAdmin->fresh());
    }

    public function test_superadmin_can_create_another_superadmin(): void
    {
        $this->actingAs($this->superAdmin)->post(route('master.users.store'), [
            'name' => 'SA Dua', 'email' => 'sa2@erp.test', 'role' => 'superadmin',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'sa2@erp.test', 'role' => 'superadmin']);
    }

    // ---- Closing / Unclose ----

    public function test_only_superadmin_can_close_and_reopen_period(): void
    {
        app(AccountingPeriodService::class)->generateYearPeriods(2020);
        $period = AccountingPeriod::where('fiscal_year', 2020)->where('month', 1)->first();

        foreach ([$this->admin, $this->finance] as $user) {
            $this->actingAs($user)->post(route('accounting.periods.close', $period))->assertForbidden();
            $this->actingAs($user)->post(route('accounting.periods.reopen', $period), ['reopen_reason' => 'koreksi data'])->assertForbidden();
        }
        $this->assertTrue($period->fresh()->isOpen());

        $this->actingAs($this->superAdmin)->post(route('accounting.periods.close', $period));
        $this->assertTrue($period->fresh()->isClosed());

        $this->actingAs($this->superAdmin)->post(route('accounting.periods.reopen', $period), ['reopen_reason' => 'koreksi data']);
        $this->assertTrue($period->fresh()->isOpen());
    }

    // ---- Unpost ----

    public function test_non_superadmin_cannot_unpost(): void
    {
        $expense = $this->postedExpense();

        foreach ([$this->admin, $this->finance] as $user) {
            $this->actingAs($user)->post(route('accounting.unpost.store', ['type' => 'cash-bank-expense', 'id' => $expense->id]), [
                'unpost_reason' => 'salah input akun',
            ])->assertForbidden();
        }

        $this->assertSame('posted', $expense->fresh()->status);
    }

    public function test_superadmin_unpost_returns_document_to_draft_and_removes_journal(): void
    {
        $expense = $this->postedExpense();
        $journalId = $expense->journal_entry_id;
        $this->assertNotNull($journalId);

        $this->actingAs($this->superAdmin)->post(route('accounting.unpost.store', ['type' => 'cash-bank-expense', 'id' => $expense->id]), [
            'unpost_reason' => 'salah input akun lawan',
        ])->assertSessionHas('success');

        $expense->refresh();
        $this->assertSame('draft', $expense->status);
        $this->assertNull($expense->journal_entry_id);
        $this->assertNull($expense->posted_at);
        $this->assertDatabaseMissing('journal_entries', ['id' => $journalId]);
        $this->assertSame(0, JournalLine::where('journal_entry_id', $journalId)->count());

        $log = UnpostLog::first();
        $this->assertSame('cash-bank-expense', $log->document_type);
        $this->assertSame('CBE-UJI-0001', $log->document_number);
        $this->assertSame('posted', $log->previous_status);
        $this->assertSame('salah input akun lawan', $log->reason);
        $this->assertSame($this->superAdmin->id, $log->unposted_by);
        $this->assertCount(2, $log->journal_snapshot[0]['lines']);

        // Setelah unpost, dokumen bisa diposting ulang
        $this->actingAs($this->admin)->patch(route('accounting.cash-bank-expenses.post', $expense))->assertSessionHas('success');
        $this->assertSame('posted', $expense->fresh()->status);
    }

    public function test_unpost_requires_reason(): void
    {
        $expense = $this->postedExpense();

        $this->actingAs($this->superAdmin)->post(route('accounting.unpost.store', ['type' => 'cash-bank-expense', 'id' => $expense->id]), [
            'unpost_reason' => '',
        ])->assertSessionHasErrors('unpost_reason');

        $this->assertSame('posted', $expense->fresh()->status);
    }

    public function test_unpost_blocked_in_closed_period(): void
    {
        $expense = $this->postedExpense('2020-01-15');

        app(AccountingPeriodService::class)->generateYearPeriods(2020);
        AccountingPeriod::where('fiscal_year', 2020)->where('month', 1)->update(['status' => 'closed']);

        $this->actingAs($this->superAdmin)->post(route('accounting.unpost.store', ['type' => 'cash-bank-expense', 'id' => $expense->id]), [
            'unpost_reason' => 'salah input akun',
        ]);

        $expense->refresh();
        $this->assertSame('posted', $expense->status);
        $this->assertNotNull($expense->journal_entry_id);
        $this->assertSame(0, UnpostLog::count());
    }

    public function test_auto_journal_cannot_be_unposted_directly(): void
    {
        $expense = $this->postedExpense();

        $this->actingAs($this->superAdmin)->post(route('accounting.unpost.store', ['type' => 'journal', 'id' => $expense->journal_entry_id]), [
            'unpost_reason' => 'coba unpost jurnal otomatis',
        ])->assertSessionHas('error');

        $this->assertSame('posted', JournalEntry::find($expense->journal_entry_id)->status);
    }

    public function test_unpost_button_only_visible_for_superadmin(): void
    {
        $expense = $this->postedExpense();

        $this->actingAs($this->admin)->get(route('accounting.cash-bank-expenses.show', $expense))
            ->assertOk()->assertDontSee('Alasan Unpost');
        $this->actingAs($this->superAdmin)->get(route('accounting.cash-bank-expenses.show', $expense))
            ->assertOk()->assertSee('Alasan Unpost');
    }

    public function test_unpost_log_page_only_for_superadmin(): void
    {
        $this->actingAs($this->admin)->get(route('accounting.unpost-logs.index'))->assertForbidden();
        $this->actingAs($this->superAdmin)->get(route('accounting.unpost-logs.index'))->assertOk()->assertSee('Riwayat Unpost');
    }
}
