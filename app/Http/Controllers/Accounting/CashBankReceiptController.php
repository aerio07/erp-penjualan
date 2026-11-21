<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\CashBankReceipt;
use App\Models\CashBankReceiptItem;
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

class CashBankReceiptController extends Controller
{
    use HasListFilters, GeneratesDocumentNumber;

    public function index(Request $request): View
    {
        $query = CashBankReceipt::with(['account', 'creator']);

        $query = $this->applySearch($query, $request, ['receipt_number', 'voucher_number', 'notes']);
        $query = $this->applyFilter($query, $request, 'status');
        $query = $this->applyFilter($query, $request, 'type');
        $query = $this->applyFilter($query, $request, 'group');
        $query = $this->applyDateRange($query, $request, 'transaction_date');
        $query = $this->applySort($query, $request, ['receipt_number', 'transaction_date', 'amount', 'status', 'created_at'], 'transaction_date', 'desc');

        $perPage = (int) $request->get('per_page', 10);
        $receipts = $query->paginate($perPage)->withQueryString();
        $groups = CashBankReceipt::GROUPS;

        return view('accounting.cash-bank-receipts.index', compact('receipts', 'groups'));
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
        $accounts = ChartOfAccount::where('type', 'revenue')->where('is_active', true)->orderBy('code')->get();
        if ($accounts->isEmpty()) {
            $accounts = ChartOfAccount::where('is_active', true)->orderBy('code')->get();
        }
        $groups = CashBankReceipt::GROUPS;

        return view('accounting.cash-bank-receipts.create', compact('kasAccounts', 'bankAccounts', 'accounts', 'groups'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'company_name'        => 'nullable|string|max:255',
            'type'                => 'required|in:KAS,BANK',
            'group'               => 'nullable|string|in:' . implode(',', array_keys(CashBankReceipt::GROUPS)),
            'transaction_date'    => 'required|date',
            'chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'notes'               => 'required|string',
            'document_file'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'items'               => 'required|array|min:1',
            'items.*.chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'items.*.amount'      => 'required|numeric|min:0.01',
            'items.*.notes'       => 'required|string',
        ], [
            'items.required' => 'Minimal harus menambahkan 1 rincian item penerimaan.',
            'items.min'      => 'Minimal harus menambahkan 1 rincian item penerimaan.',
        ]);

        $validItems = collect($request->items ?? [])->filter(fn($i) => !empty($i['chart_of_account_id']) && (float)($i['amount'] ?? 0) > 0);
        if ($validItems->isEmpty()) {
            return back()->withInput()->with('error', 'Minimal harus menambahkan 1 rincian item penerimaan dengan nominal lebih dari 0.');
        }

        return DB::transaction(function () use ($request) {
            $docFile = null;
            if ($request->hasFile('document_file')) {
                $docFile = $request->file('document_file')->store('cash-bank-receipts', 'public');
            }

            $totalAmount = collect($request->items ?? [])->sum(fn($i) => (float)($i['amount'] ?? 0));

            $receipt = CashBankReceipt::create([
                'company_name'        => $request->company_name ?? '',
                'receipt_number'      => $this->generateDocumentNumber(CashBankReceipt::class, 'receipt_number', 'CBM'),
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
                    $receipt->items()->create([
                        'chart_of_account_id' => $item['chart_of_account_id'],
                        'description'         => $item['description'] ?? null,
                        'amount'              => (float) $item['amount'],
                        'notes'               => $item['notes'] ?? null,
                    ]);
                }
            }

            return redirect()->route('accounting.cash-bank-receipts.index')
                ->with('success', "Cash Bank Receipt {$receipt->receipt_number} berhasil disimpan sebagai Draft.");
        });
    }

    public function show(CashBankReceipt $cashBankReceipt): View
    {
        $cashBankReceipt->load(['account', 'items.account', 'creator', 'poster', 'journalEntry.lines.chartOfAccount']);
        return view('accounting.cash-bank-receipts.show', compact('cashBankReceipt'));
    }

    public function edit(CashBankReceipt $cashBankReceipt): View
    {
        abort_if($cashBankReceipt->isPosted(), 403, 'Dokumen yang sudah diposting tidak dapat diedit.');
        $cashBankReceipt->load(['items.account']);
        $kasAccounts = $this->getKasAccounts();
        $bankAccounts = $this->getBankAccounts();
        $accounts = ChartOfAccount::where('type', 'revenue')->where('is_active', true)->orderBy('code')->get();
        if ($accounts->isEmpty()) {
            $accounts = ChartOfAccount::where('is_active', true)->orderBy('code')->get();
        }
        $groups = CashBankReceipt::GROUPS;

        return view('accounting.cash-bank-receipts.edit', compact('cashBankReceipt', 'kasAccounts', 'bankAccounts', 'accounts', 'groups'));
    }

    public function update(Request $request, CashBankReceipt $cashBankReceipt): RedirectResponse
    {
        abort_if($cashBankReceipt->isPosted(), 403, 'Dokumen yang sudah diposting tidak dapat diubah.');

        $request->validate([
            'company_name'        => 'nullable|string|max:255',
            'type'                => 'required|in:KAS,BANK',
            'group'               => 'nullable|string|in:' . implode(',', array_keys(CashBankReceipt::GROUPS)),
            'transaction_date'    => 'required|date',
            'chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'notes'               => 'required|string',
            'document_file'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'items'               => 'required|array|min:1',
            'items.*.chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'items.*.amount'      => 'required|numeric|min:0.01',
            'items.*.notes'       => 'required|string',
        ], [
            'items.required' => 'Minimal harus menambahkan 1 rincian item penerimaan.',
            'items.min'      => 'Minimal harus menambahkan 1 rincian item penerimaan.',
        ]);

        $validItems = collect($request->items ?? [])->filter(fn($i) => !empty($i['chart_of_account_id']) && (float)($i['amount'] ?? 0) > 0);
        if ($validItems->isEmpty()) {
            return back()->withInput()->with('error', 'Minimal harus menambahkan 1 rincian item penerimaan dengan nominal lebih dari 0.');
        }

        return DB::transaction(function () use ($request, $cashBankReceipt) {
            $docFile = $cashBankReceipt->document_file;
            if ($request->hasFile('document_file')) {
                if ($docFile) Storage::disk('public')->delete($docFile);
                $docFile = $request->file('document_file')->store('cash-bank-receipts', 'public');
            }

            $totalAmount = collect($request->items ?? [])->sum(fn($i) => (float)($i['amount'] ?? 0));

            $cashBankReceipt->update([
                'company_name'        => $request->company_name ?? ($cashBankReceipt->company_name ?? ''),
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

            $cashBankReceipt->items()->delete();
            foreach ($request->items ?? [] as $item) {
                if (!empty($item['chart_of_account_id']) && (float)($item['amount'] ?? 0) > 0) {
                    $cashBankReceipt->items()->create([
                        'chart_of_account_id' => $item['chart_of_account_id'],
                        'description'         => $item['description'] ?? null,
                        'amount'              => (float) $item['amount'],
                        'notes'               => $item['notes'] ?? null,
                    ]);
                }
            }

            return redirect()->route('accounting.cash-bank-receipts.index')
                ->with('success', "Cash Bank Receipt {$cashBankReceipt->receipt_number} berhasil diperbarui.");
        });
    }

    public function destroy(CashBankReceipt $cashBankReceipt): RedirectResponse
    {
        abort_if($cashBankReceipt->isPosted(), 403, 'Dokumen yang sudah diposting tidak dapat dihapus.');
        $cashBankReceipt->items()->delete();
        if ($cashBankReceipt->document_file) {
            Storage::disk('public')->delete($cashBankReceipt->document_file);
        }
        $cashBankReceipt->delete();
        return redirect()->route('accounting.cash-bank-receipts.index')
            ->with('success', 'Cash Bank Receipt berhasil dihapus.');
    }

    public function post(CashBankReceipt $cashBankReceipt): RedirectResponse
    {
        abort_if($cashBankReceipt->isPosted(), 403, 'Dokumen sudah diposting.');

        $cashBankReceipt->loadMissing(['items', 'account']);

        if ($cashBankReceipt->items->isEmpty() || (float)$cashBankReceipt->amount <= 0) {
            return back()->with('error', 'Dokumen penerimaan harus memiliki minimal 1 rincian item dengan nominal > 0.');
        }

        try {
            app(AccountingPeriodService::class)->assertDateNotLocked(Carbon::parse($cashBankReceipt->transaction_date));
        } catch (\Exception $e) {
            if (str_contains($e->getMessage(), 'Terkunci')) {
                return back()->with('error', $e->getMessage());
            }
        }

        return DB::transaction(function () use ($cashBankReceipt) {
            $userId = Auth::id() ?? $cashBankReceipt->created_by ?? 1;

            $journalService = app(JournalService::class);
            $entryNumber = $journalService->generateEntryNumber();

            $journalEntry = JournalEntry::create([
                'entry_number'   => $entryNumber,
                'entry_date'     => $cashBankReceipt->transaction_date,
                'reference_type' => CashBankReceipt::class,
                'reference_id'   => $cashBankReceipt->id,
                'description'    => "Penerimaan Kas/Bank #{$cashBankReceipt->receipt_number}" . ($cashBankReceipt->company_name ? " - {$cashBankReceipt->company_name}" : '') . ($cashBankReceipt->notes ? " ({$cashBankReceipt->notes})" : ''),
                'status'         => 'posted',
                'created_by'     => $userId,
                'posted_by'      => $userId,
                'posted_at'      => now(),
            ]);

            // Debet: Akun Kas/Bank induk di header (saldo kas bertambah)
            JournalLine::create([
                'journal_entry_id'    => $journalEntry->id,
                'chart_of_account_id' => $cashBankReceipt->chart_of_account_id,
                'debit'               => (float) $cashBankReceipt->amount,
                'credit'              => 0,
                'description'         => "Penerimaan Kas/Bank #{$cashBankReceipt->receipt_number}" . ($cashBankReceipt->company_name ? " - {$cashBankReceipt->company_name}" : ''),
            ]);

            // Kredit: Akun-akun Pendapatan / Sumber dana dari rincian item
            foreach ($cashBankReceipt->items as $item) {
                $lineAmt = (float) $item->amount;
                if ($lineAmt <= 0) continue;

                JournalLine::create([
                    'journal_entry_id'    => $journalEntry->id,
                    'chart_of_account_id' => $item->chart_of_account_id,
                    'debit'               => 0,
                    'credit'              => $lineAmt,
                    'description'         => $item->notes ?: ($item->description ?: "Penerimaan #{$cashBankReceipt->receipt_number}"),
                ]);
            }

            $cashBankReceipt->update([
                'status'           => 'posted',
                'journal_entry_id' => $journalEntry->id,
                'posted_by'        => $userId,
                'posted_at'        => now(),
            ]);

            return redirect()->route('accounting.cash-bank-receipts.index')
                ->with('success', "Cash Bank Receipt {$cashBankReceipt->receipt_number} berhasil diposting dan dijurnal ke Buku Besar.");
        });
    }

    public function cancel(CashBankReceipt $cashBankReceipt): RedirectResponse
    {
        if ($cashBankReceipt->isCancelled()) {
            return back()->with('info', 'Dokumen sudah berstatus dibatalkan.');
        }

        return DB::transaction(function () use ($cashBankReceipt) {
            if ($cashBankReceipt->journal_entry_id) {
                $je = JournalEntry::find($cashBankReceipt->journal_entry_id);
                if ($je) {
                    $je->lines()->delete();
                    $je->delete();
                }
            }

            $cashBankReceipt->update([
                'status'           => 'cancelled',
                'journal_entry_id' => null,
            ]);

            return back()->with('success', "Cash Bank Receipt {$cashBankReceipt->receipt_number} berhasil dibatalkan dan jurnal dihapus dari Buku Besar.");
        });
    }
}
