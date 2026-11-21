<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\CashBankExpense;
use App\Models\CashBankExpenseItem;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Services\AccountingPeriodService;
use App\Services\JournalService;
use App\Traits\HasListFilters;
use App\Traits\GeneratesDocumentNumber;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CashBankExpenseController extends Controller
{
    use HasListFilters, GeneratesDocumentNumber;

    public function index(Request $request): View
    {
        $query = CashBankExpense::with(['account', 'creator']);

        $query = $this->applySearch($query, $request, ['expense_number', 'voucher_number', 'notes']);
        $query = $this->applyFilter($query, $request, 'status');
        $query = $this->applyFilter($query, $request, 'type');
        $query = $this->applyFilter($query, $request, 'group');
        $query = $this->applyDateRange($query, $request, 'transaction_date');
        $query = $this->applySort($query, $request, ['expense_number', 'transaction_date', 'amount', 'status', 'created_at'], 'transaction_date', 'desc');

        $perPage = (int) $request->get('per_page', 10);
        $expenses = $query->paginate($perPage)->withQueryString();
        $groups = CashBankExpense::GROUPS;

        return view('accounting.cash-bank-expenses.index', compact('expenses', 'groups'));
    }

    protected function getKasAccounts()
    {
        // Cari akun induk KAS (nama 'Kas' atau kode '1-1100')
        $kasParent = ChartOfAccount::where('is_active', true)
            ->where(function ($q) {
                $q->whereRaw('LOWER(name) = ?', ['kas'])
                  ->orWhere('code', '1-1100');
            })->first();

        if ($kasParent && $kasParent->children()->where('is_active', true)->exists()) {
            return $kasParent->children()->where('is_active', true)->orderBy('code')->get();
        }

        return ChartOfAccount::where('is_active', true)
            ->where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%kas%'])
                  ->orWhere('code', 'like', '1-110%');
            })
            ->whereRaw('LOWER(name) NOT LIKE ?', ['%bank%'])
            ->orderBy('code')
            ->get();
    }

    protected function getBankAccounts()
    {
        // Cari akun induk BANK (nama 'Bank' atau kode '1-1150' atau '1-1100')
        $bankParent = ChartOfAccount::where('is_active', true)
            ->where(function ($q) {
                $q->whereRaw('LOWER(name) = ?', ['bank'])
                  ->orWhere('code', '1-1150');
            })->first();

        if ($bankParent && $bankParent->children()->where('is_active', true)->exists()) {
            return $bankParent->children()->where('is_active', true)->orderBy('code')->get();
        }

        return ChartOfAccount::where('is_active', true)
            ->where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%bank%'])
                  ->orWhere('code', 'like', '1-111%')
                  ->orWhere('code', 'like', '1-112%');
            })
            ->orderBy('code')
            ->get();
    }

    public function create(): View
    {
        $kasAccounts = $this->getKasAccounts();
        $bankAccounts = $this->getBankAccounts();
        $accounts = ChartOfAccount::where('type', 'expense')->where('is_active', true)->orderBy('code')->get();
        if ($accounts->isEmpty()) {
            $accounts = ChartOfAccount::where('is_active', true)->orderBy('code')->get();
        }
        $groups = CashBankExpense::GROUPS;

        return view('accounting.cash-bank-expenses.create', compact('kasAccounts', 'bankAccounts', 'accounts', 'groups'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'company_name'        => 'nullable|string|max:255',
            'type'                => 'required|in:KAS,BANK',
            'group'               => 'nullable|string|in:' . implode(',', array_keys(CashBankExpense::GROUPS)),
            'transaction_date'    => 'required|date',
            'chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'notes'               => 'required|string',
            'document_file'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'items'               => 'required|array|min:1',
            'items.*.chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'items.*.amount'      => 'required|numeric|min:0.01',
            'items.*.notes'       => 'required|string',
        ], [
            'items.required' => 'Minimal harus menambahkan 1 rincian item pengeluaran.',
            'items.min'      => 'Minimal harus menambahkan 1 rincian item pengeluaran.',
        ]);

        return DB::transaction(function () use ($request) {
            $docFile = null;
            if ($request->hasFile('document_file')) {
                $docFile = $request->file('document_file')->store('cash-bank-expenses', 'public');
            }

            $totalAmount = collect($request->items ?? [])->sum(fn($i) => (float)($i['amount'] ?? 0));

            $expense = CashBankExpense::create([
                'company_name'        => $request->company_name ?? '',
                'expense_number'      => $this->generateDocumentNumber(CashBankExpense::class, 'expense_number', 'CBK'),
                'voucher_number'      => $request->voucher_number,
                'type'                => $request->type,
                'transaction_date'    => $request->transaction_date,
                'group'               => $request->group,
                'chart_of_account_id' => $request->chart_of_account_id,
                'reference_number'    => $request->reference_number,
                'notes'               => $request->notes,
                'document_file'       => $docFile,
                'amount'              => $totalAmount,
                'status'              => 'draft',
                'created_by'          => Auth::id() ?? 1,
            ]);

            foreach ($request->items ?? [] as $item) {
                if (!empty($item['chart_of_account_id']) && (float)($item['amount'] ?? 0) > 0) {
                    $expense->items()->create([
                        'chart_of_account_id' => $item['chart_of_account_id'],
                        'description'         => $item['description'] ?? null,
                        'amount'              => (float) $item['amount'],
                        'notes'               => $item['notes'] ?? null,
                    ]);
                }
            }

            return redirect()->route('accounting.cash-bank-expenses.index')
                ->with('success', "Cash Bank Expense {$expense->expense_number} berhasil disimpan sebagai Draft.");
        });
    }

    public function show(CashBankExpense $cashBankExpense): View
    {
        $cashBankExpense->load(['account', 'items.account', 'creator', 'poster', 'journalEntry.lines.chartOfAccount']);
        return view('accounting.cash-bank-expenses.show', compact('cashBankExpense'));
    }

    public function edit(CashBankExpense $cashBankExpense): View
    {
        abort_if($cashBankExpense->isPosted(), 403, 'Dokumen yang sudah diposting tidak dapat diedit.');
        $cashBankExpense->load(['items.account']);
        $kasAccounts = $this->getKasAccounts();
        $bankAccounts = $this->getBankAccounts();
        $accounts = ChartOfAccount::where('type', 'expense')->where('is_active', true)->orderBy('code')->get();
        if ($accounts->isEmpty()) {
            $accounts = ChartOfAccount::where('is_active', true)->orderBy('code')->get();
        }
        $groups = CashBankExpense::GROUPS;

        return view('accounting.cash-bank-expenses.edit', compact('cashBankExpense', 'kasAccounts', 'bankAccounts', 'accounts', 'groups'));
    }

    public function update(Request $request, CashBankExpense $cashBankExpense): RedirectResponse
    {
        abort_if($cashBankExpense->isPosted(), 403, 'Dokumen yang sudah diposting tidak dapat diubah.');

        $request->validate([
            'company_name'        => 'nullable|string|max:255',
            'type'                => 'required|in:KAS,BANK',
            'group'               => 'nullable|string|in:' . implode(',', array_keys(CashBankExpense::GROUPS)),
            'transaction_date'    => 'required|date',
            'chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'notes'               => 'required|string',
            'document_file'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'items'               => 'required|array|min:1',
            'items.*.chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'items.*.amount'      => 'required|numeric|min:0.01',
            'items.*.notes'       => 'required|string',
        ], [
            'items.required' => 'Minimal harus menambahkan 1 rincian item pengeluaran.',
            'items.min'      => 'Minimal harus menambahkan 1 rincian item pengeluaran.',
        ]);

        return DB::transaction(function () use ($request, $cashBankExpense) {
            $docFile = $cashBankExpense->document_file;
            if ($request->hasFile('document_file')) {
                if ($docFile) Storage::disk('public')->delete($docFile);
                $docFile = $request->file('document_file')->store('cash-bank-expenses', 'public');
            }

            $totalAmount = collect($request->items ?? [])->sum(fn($i) => (float)($i['amount'] ?? 0));

            $cashBankExpense->update([
                'company_name'        => $request->company_name ?? ($cashBankExpense->company_name ?? ''),
                'voucher_number'      => $request->voucher_number,
                'type'                => $request->type,
                'transaction_date'    => $request->transaction_date,
                'group'               => $request->group,
                'chart_of_account_id' => $request->chart_of_account_id,
                'reference_number'    => $request->reference_number,
                'notes'               => $request->notes,
                'document_file'       => $docFile,
                'amount'              => $totalAmount,
            ]);

            $cashBankExpense->items()->delete();
            foreach ($request->items ?? [] as $item) {
                if (!empty($item['chart_of_account_id']) && (float)($item['amount'] ?? 0) > 0) {
                    $cashBankExpense->items()->create([
                        'chart_of_account_id' => $item['chart_of_account_id'],
                        'description'         => $item['description'] ?? null,
                        'amount'              => (float) $item['amount'],
                        'notes'               => $item['notes'] ?? null,
                    ]);
                }
            }

            return redirect()->route('accounting.cash-bank-expenses.index')
                ->with('success', "Cash Bank Expense {$cashBankExpense->expense_number} berhasil diperbarui.");
        });
    }

    public function destroy(CashBankExpense $cashBankExpense): RedirectResponse
    {
        abort_if($cashBankExpense->isPosted(), 403, 'Dokumen yang sudah diposting tidak dapat dihapus.');
        $cashBankExpense->items()->delete();
        if ($cashBankExpense->document_file) {
            Storage::disk('public')->delete($cashBankExpense->document_file);
        }
        $cashBankExpense->delete();
        return redirect()->route('accounting.cash-bank-expenses.index')
            ->with('success', 'Cash Bank Expense berhasil dihapus.');
    }

    public function post(CashBankExpense $cashBankExpense): RedirectResponse
    {
        abort_if($cashBankExpense->isPosted(), 403, 'Dokumen sudah diposting.');

        $cashBankExpense->loadMissing(['items', 'account']);

        if ($cashBankExpense->items->isEmpty() || (float)$cashBankExpense->amount <= 0) {
            return back()->with('error', 'Dokumen pengeluaran harus memiliki minimal 1 rincian item dengan nominal > 0.');
        }

        try {
            app(AccountingPeriodService::class)->assertDateNotLocked(Carbon::parse($cashBankExpense->transaction_date));
        } catch (\Exception $e) {
            if (str_contains($e->getMessage(), 'Terkunci')) {
                return back()->with('error', $e->getMessage());
            }
        }

        return DB::transaction(function () use ($cashBankExpense) {
            $userId = Auth::id() ?? $cashBankExpense->created_by ?? 1;

            $journalService = app(JournalService::class);
            $entryNumber = $journalService->generateEntryNumber();

            $journalEntry = JournalEntry::create([
                'entry_number'   => $entryNumber,
                'entry_date'     => $cashBankExpense->transaction_date,
                'reference_type' => CashBankExpense::class,
                'reference_id'   => $cashBankExpense->id,
                'description'    => "Pengeluaran Kas/Bank #{$cashBankExpense->expense_number}" . ($cashBankExpense->company_name ? " - {$cashBankExpense->company_name}" : '') . ($cashBankExpense->notes ? " ({$cashBankExpense->notes})" : ''),
                'status'         => 'posted',
                'created_by'     => $userId,
                'posted_by'      => $userId,
                'posted_at'      => now(),
            ]);

            // Debet: Akun-akun Beban / Tujuan dari rincian item
            foreach ($cashBankExpense->items as $item) {
                $lineAmt = (float) $item->amount;
                if ($lineAmt <= 0) continue;

                JournalLine::create([
                    'journal_entry_id'    => $journalEntry->id,
                    'chart_of_account_id' => $item->chart_of_account_id,
                    'debit'               => $lineAmt,
                    'credit'              => 0,
                    'description'         => $item->notes ?: ($item->description ?: "Pengeluaran #{$cashBankExpense->expense_number}"),
                ]);
            }

            // Kredit: Akun Kas/Bank induk (sumber dana keluar)
            JournalLine::create([
                'journal_entry_id'    => $journalEntry->id,
                'chart_of_account_id' => $cashBankExpense->chart_of_account_id,
                'debit'               => 0,
                'credit'              => (float) $cashBankExpense->amount,
                'description'         => "Pengeluaran Kas/Bank #{$cashBankExpense->expense_number}" . ($cashBankExpense->company_name ? " - {$cashBankExpense->company_name}" : ''),
            ]);

            $cashBankExpense->update([
                'status'           => 'posted',
                'journal_entry_id' => $journalEntry->id,
                'posted_by'        => $userId,
                'posted_at'        => now(),
            ]);

            return redirect()->route('accounting.cash-bank-expenses.index')->with('success', "Cash Bank Expense {$cashBankExpense->expense_number} berhasil diposting dan dijurnal ke Buku Besar.");
        });
    }

    public function cancel(CashBankExpense $cashBankExpense): RedirectResponse
    {
        if ($cashBankExpense->isCancelled()) {
            return back()->with('info', 'Dokumen sudah berstatus dibatalkan.');
        }

        return DB::transaction(function () use ($cashBankExpense) {
            if ($cashBankExpense->journal_entry_id) {
                $je = JournalEntry::find($cashBankExpense->journal_entry_id);
                if ($je) {
                    $je->lines()->delete();
                    $je->delete();
                }
            }

            $cashBankExpense->update([
                'status'           => 'cancelled',
                'journal_entry_id' => null,
            ]);

            return back()->with('success', "Cash Bank Expense {$cashBankExpense->expense_number} berhasil dibatalkan dan jurnal dihapus dari Buku Besar.");
        });
    }
}
