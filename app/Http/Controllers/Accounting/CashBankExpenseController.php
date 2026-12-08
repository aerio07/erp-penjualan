<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AppInterface;
use App\Models\CashBankExpense;
use App\Models\CashBankExpenseItem;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Services\AccountingPeriodService;
use App\Services\JournalService;
use App\Traits\ExportsPdfDocument;
use App\Traits\HasListFilters;
use App\Traits\GeneratesDocumentNumber;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CashBankExpenseController extends Controller
{
    use HasListFilters, GeneratesDocumentNumber, ExportsPdfDocument;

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

    /**
     * Ambil daftar Chart of Account dari Interface Akuntansi berdasarkan kode/nama variabel.
     */
    protected function getAccountsFromInterface(string $variableName): Collection
    {
        $interface = AppInterface::where('status', true)
            ->whereHas('interfaceVariable', function ($q) use ($variableName) {
                $q->where('status', true)
                    ->where(function ($sub) use ($variableName) {
                        $sub->whereRaw('LOWER(value1) = ?', [strtolower($variableName)])
                            ->orWhereRaw('LOWER(code) = ?', [strtolower($variableName)]);
                    });
            })
            ->with(['details' => function ($q) {
                $q->where('status', true)->with('chartOfAccount');
            }])
            ->first();

        if (!$interface || $interface->details->isEmpty()) {
            return collect();
        }

        return $interface->details
            ->map(fn($detail) => $detail->chartOfAccount)
            ->filter(fn($coa) => $coa && $coa->is_active)
            ->sortBy('code')
            ->values();
    }

    protected function getKasAccounts(): Collection
    {
        return $this->getAccountsFromInterface('var_kas');
    }

    protected function getBankAccounts(): Collection
    {
        return $this->getAccountsFromInterface('var_bank');
    }

    protected function getExpenseAccounts(): Collection
    {
        return $this->getAccountsFromInterface('var_cash_bank_expense');
    }

    public function create(): View
    {
        $kasAccounts = $this->getKasAccounts();
        $bankAccounts = $this->getBankAccounts();
        $accounts = $this->getExpenseAccounts();
        $groups = CashBankExpense::GROUPS;

        $missingInterfaces = [];
        if ($kasAccounts->isEmpty()) $missingInterfaces[] = 'var_kas';
        if ($bankAccounts->isEmpty()) $missingInterfaces[] = 'var_bank';
        if ($accounts->isEmpty()) $missingInterfaces[] = 'var_cash_bank_expense';

        return view('accounting.cash-bank-expenses.create', compact('kasAccounts', 'bankAccounts', 'accounts', 'groups', 'missingInterfaces'));
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->has('items') && is_array($request->items)) {
            $cleanedItems = $request->items;
            foreach ($cleanedItems as &$item) {
                if (isset($item['amount']) && is_string($item['amount'])) {
                    $item['amount'] = (float) str_replace(['.', ','], ['', '.'], $item['amount']);
                }
            }
            $request->merge(['items' => $cleanedItems]);
        }

        $request->validate([
            'company_name'        => 'nullable|string|max:255',
            'type'                => 'required|in:KAS,BANK',
            'group'               => 'nullable|string',
            'transaction_date'    => 'required|date',
            'chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'notes'               => 'required|string',
            'document_file'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'items'               => 'required|array|min:1',
            'items.*.chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'items.*.amount'      => 'required|numeric|min:0.01',
            'items.*.notes'       => 'required|string',
        ], [
            'transaction_date.required'    => 'Tanggal transaksi wajib diisi.',
            'type.required'                => 'Tipe (KAS / BANK) wajib dipilih.',
            'chart_of_account_id.required' => 'Akun Kas / Bank (Sumber Dana) wajib dipilih.',
            'notes.required'               => 'Notes (keterangan) wajib diisi.',
            'items.required'               => 'Minimal harus menambahkan 1 rincian item pengeluaran.',
            'items.min'                    => 'Minimal harus menambahkan 1 rincian item pengeluaran.',
            'items.*.chart_of_account_id.required' => 'Kode akun pada rincian item wajib dipilih.',
            'items.*.amount.required'      => 'Jumlah nominal pada rincian item wajib diisi.',
            'items.*.amount.min'           => 'Jumlah nominal minimal Rp 1.',
            'items.*.notes.required'       => 'Catatan detail pada rincian item wajib diisi.',
        ]);

        app(AccountingPeriodService::class)->assertDateNotLocked($request->transaction_date);

        return DB::transaction(function () use ($request) {
            $docFile = null;
            if ($request->hasFile('document_file')) {
                $docFile = $request->file('document_file')->store('cash-bank-expenses', 'public');
            }

            $totalAmount = collect($request->items ?? [])->sum(fn($i) => (float)($i['amount'] ?? 0));
            $voucherPrefix = $request->type === 'KAS' ? 'BKK' : 'BBK';

            $expense = CashBankExpense::create([
                'company_name'        => $request->company_name ?? '',
                'expense_number'      => $this->generateDocumentNumber(CashBankExpense::class, 'expense_number', 'CBK'),
                'voucher_number'      => $this->generateDocumentNumber(CashBankExpense::class, 'voucher_number', $voucherPrefix),
                'type'                => $request->type,
                'transaction_date'    => $request->transaction_date,
                'group'               => $request->group ?? 'GENERAL',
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
        $cashBankExpense->load(['items.account', 'account']);
        $kasAccounts = $this->getKasAccounts();
        $bankAccounts = $this->getBankAccounts();
        $accounts = $this->getExpenseAccounts();

        // Pastikan akun sumber dana yang tersimpan tetap ada di pilihan
        if ($cashBankExpense->account) {
            if ($cashBankExpense->type === 'KAS' && !$kasAccounts->contains('id', $cashBankExpense->account->id)) {
                $kasAccounts->prepend($cashBankExpense->account);
            } elseif ($cashBankExpense->type === 'BANK' && !$bankAccounts->contains('id', $cashBankExpense->account->id)) {
                $bankAccounts->prepend($cashBankExpense->account);
            }
        }

        // Pastikan akun detail item yang tersimpan tetap ada di pilihan
        foreach ($cashBankExpense->items as $item) {
            if ($item->account && !$accounts->contains('id', $item->account->id)) {
                $accounts->prepend($item->account);
            }
        }

        $groups = CashBankExpense::GROUPS;

        return view('accounting.cash-bank-expenses.edit', compact('cashBankExpense', 'kasAccounts', 'bankAccounts', 'accounts', 'groups'));
    }

    public function update(Request $request, CashBankExpense $cashBankExpense): RedirectResponse
    {
        abort_if($cashBankExpense->isPosted(), 403, 'Dokumen yang sudah diposting tidak dapat diubah.');

        if ($request->has('items') && is_array($request->items)) {
            $cleanedItems = $request->items;
            foreach ($cleanedItems as &$item) {
                if (isset($item['amount']) && is_string($item['amount'])) {
                    $item['amount'] = (float) str_replace(['.', ','], ['', '.'], $item['amount']);
                }
            }
            $request->merge(['items' => $cleanedItems]);
        }

        $request->validate([
            'company_name'        => 'nullable|string|max:255',
            'type'                => 'required|in:KAS,BANK',
            'group'               => 'nullable|string',
            'transaction_date'    => 'required|date',
            'chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'notes'               => 'required|string',
            'document_file'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'items'               => 'required|array|min:1',
            'items.*.chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'items.*.amount'      => 'required|numeric|min:0.01',
            'items.*.notes'       => 'required|string',
        ], [
            'transaction_date.required'    => 'Tanggal transaksi wajib diisi.',
            'type.required'                => 'Tipe (KAS / BANK) wajib dipilih.',
            'chart_of_account_id.required' => 'Akun Kas / Bank (Sumber Dana) wajib dipilih.',
            'notes.required'               => 'Notes (keterangan) wajib diisi.',
            'items.required'               => 'Minimal harus menambahkan 1 rincian item pengeluaran.',
            'items.min'                    => 'Minimal harus menambahkan 1 rincian item pengeluaran.',
            'items.*.chart_of_account_id.required' => 'Kode akun pada rincian item wajib dipilih.',
            'items.*.amount.required'      => 'Jumlah nominal pada rincian item wajib diisi.',
            'items.*.amount.min'           => 'Jumlah nominal minimal Rp 1.',
            'items.*.notes.required'       => 'Catatan detail pada rincian item wajib diisi.',
        ]);

        app(AccountingPeriodService::class)->assertDateNotLocked($request->transaction_date);

        return DB::transaction(function () use ($request, $cashBankExpense) {
            $docFile = $cashBankExpense->document_file;
            if ($request->hasFile('document_file')) {
                if ($docFile) Storage::disk('public')->delete($docFile);
                $docFile = $request->file('document_file')->store('cash-bank-expenses', 'public');
            }

            $totalAmount = collect($request->items ?? [])->sum(fn($i) => (float)($i['amount'] ?? 0));
            $voucherPrefix = $request->type === 'KAS' ? 'BKK' : 'BBK';
            $voucherNumber = ($cashBankExpense->type !== $request->type || !$cashBankExpense->voucher_number)
                ? $this->generateDocumentNumber(CashBankExpense::class, 'voucher_number', $voucherPrefix)
                : $cashBankExpense->voucher_number;

            $cashBankExpense->update([
                'company_name'        => $request->company_name ?? ($cashBankExpense->company_name ?? ''),
                'voucher_number'      => $voucherNumber,
                'type'                => $request->type,
                'transaction_date'    => $request->transaction_date,
                'group'               => $request->group ?? $cashBankExpense->group ?? 'GENERAL',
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
        if ($cashBankExpense->status === 'waiting_approval') {
            return back()->with('error', 'Dokumen ini sedang menunggu approval.');
        }

        $cashBankExpense->loadMissing(['items', 'account']);

        if ($cashBankExpense->items->isEmpty() || (float)$cashBankExpense->amount <= 0) {
            return back()->with('error', 'Dokumen pengeluaran harus memiliki minimal 1 rincian item dengan nominal > 0.');
        }

        app(AccountingPeriodService::class)->assertDateNotLocked(Carbon::parse($cashBankExpense->transaction_date));

        return DB::transaction(function () use ($cashBankExpense) {
            $cashBankExpense = CashBankExpense::lockForUpdate()->findOrFail($cashBankExpense->id);
            $cashBankExpense->update(['status' => 'waiting_approval']);

            app(\App\Services\ApprovalService::class)->request(
                CashBankExpense::class,
                $cashBankExpense->id,
                (float) $cashBankExpense->amount,
                'Pengajuan Cash Bank Expense #' . $cashBankExpense->expense_number
            );

            return redirect()->route('accounting.cash-bank-expenses.show', $cashBankExpense)
                ->with('success', "Cash Bank Expense {$cashBankExpense->expense_number} berhasil diajukan untuk approval.");
        });
    }

    public function processApproval(CashBankExpense $cashBankExpense, int $approverId): void
    {
        $cashBankExpense = CashBankExpense::with(['items', 'account'])->lockForUpdate()->findOrFail($cashBankExpense->id);
        if ($cashBankExpense->isPosted()) {
            return;
        }

        app(AccountingPeriodService::class)->assertDateNotLocked(Carbon::parse($cashBankExpense->transaction_date));

        $userId = $approverId ?: ($cashBankExpense->created_by ?? 1);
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
    }

    public function cancel(CashBankExpense $cashBankExpense): RedirectResponse
    {
        abort_if($cashBankExpense->isPosted(), 403, 'Dokumen yang sudah diposting tidak dapat dibatalkan.');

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

    public function exportPdf(CashBankExpense $cashBankExpense)
    {
        abort_if(!$cashBankExpense->isPosted(), 403, 'PDF bukti pengeluaran hanya dapat dicetak setelah status Posted.');

        $cashBankExpense->load(['account', 'items.account', 'creator']);

        return $this->streamPdf('pdf.cash-bank-expense', compact('cashBankExpense'), $cashBankExpense->expense_number);
    }
}
