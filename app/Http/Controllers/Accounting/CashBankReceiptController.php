<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AppInterface;
use App\Models\CashBankReceipt;
use App\Models\CashBankReceiptItem;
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

class CashBankReceiptController extends Controller
{
    use HasListFilters, GeneratesDocumentNumber, ExportsPdfDocument;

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

    protected function getReceiptAccounts(): Collection
    {
        return $this->getAccountsFromInterface('var_cash_bank_receipt');
    }

    public function create(): View
    {
        $kasAccounts = $this->getKasAccounts();
        $bankAccounts = $this->getBankAccounts();
        $accounts = $this->getReceiptAccounts();
        $groups = CashBankReceipt::GROUPS;

        $missingInterfaces = [];
        if ($kasAccounts->isEmpty()) $missingInterfaces[] = 'var_kas';
        if ($bankAccounts->isEmpty()) $missingInterfaces[] = 'var_bank';
        if ($accounts->isEmpty()) $missingInterfaces[] = 'var_cash_bank_receipt';

        return view('accounting.cash-bank-receipts.create', compact('kasAccounts', 'bankAccounts', 'accounts', 'groups', 'missingInterfaces'));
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
            'items.required'               => 'Minimal harus menambahkan 1 rincian item penerimaan.',
            'items.min'                    => 'Minimal harus menambahkan 1 rincian item penerimaan.',
            'items.*.chart_of_account_id.required' => 'Kode akun pada rincian item wajib dipilih.',
            'items.*.amount.required'      => 'Jumlah nominal pada rincian item wajib diisi.',
            'items.*.amount.min'           => 'Jumlah nominal minimal Rp 1.',
            'items.*.notes.required'       => 'Catatan detail pada rincian item wajib diisi.',
        ]);

        app(AccountingPeriodService::class)->assertDateNotLocked($request->transaction_date);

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
            $voucherPrefix = $request->type === 'KAS' ? 'BKM' : 'BBM';

            $receipt = CashBankReceipt::create([
                'company_name'        => $request->company_name ?? '',
                'receipt_number'      => $this->generateDocumentNumber(CashBankReceipt::class, 'receipt_number', 'CBM'),
                'voucher_number'      => $this->generateDocumentNumber(CashBankReceipt::class, 'voucher_number', $voucherPrefix),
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
        $cashBankReceipt->load(['items.account', 'account']);
        $kasAccounts = $this->getKasAccounts();
        $bankAccounts = $this->getBankAccounts();
        $accounts = $this->getReceiptAccounts();

        // Pastikan akun sumber dana yang tersimpan tetap ada di pilihan
        if ($cashBankReceipt->account) {
            if ($cashBankReceipt->type === 'KAS' && !$kasAccounts->contains('id', $cashBankReceipt->account->id)) {
                $kasAccounts->prepend($cashBankReceipt->account);
            } elseif ($cashBankReceipt->type === 'BANK' && !$bankAccounts->contains('id', $cashBankReceipt->account->id)) {
                $bankAccounts->prepend($cashBankReceipt->account);
            }
        }

        // Pastikan akun detail item yang tersimpan tetap ada di pilihan
        foreach ($cashBankReceipt->items as $item) {
            if ($item->account && !$accounts->contains('id', $item->account->id)) {
                $accounts->prepend($item->account);
            }
        }

        $groups = CashBankReceipt::GROUPS;

        return view('accounting.cash-bank-receipts.edit', compact('cashBankReceipt', 'kasAccounts', 'bankAccounts', 'accounts', 'groups'));
    }

    public function update(Request $request, CashBankReceipt $cashBankReceipt): RedirectResponse
    {
        abort_if($cashBankReceipt->isPosted(), 403, 'Dokumen yang sudah diposting tidak dapat diubah.');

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
            'items.required'               => 'Minimal harus menambahkan 1 rincian item penerimaan.',
            'items.min'                    => 'Minimal harus menambahkan 1 rincian item penerimaan.',
            'items.*.chart_of_account_id.required' => 'Kode akun pada rincian item wajib dipilih.',
            'items.*.amount.required'      => 'Jumlah nominal pada rincian item wajib diisi.',
            'items.*.amount.min'           => 'Jumlah nominal minimal Rp 1.',
            'items.*.notes.required'       => 'Catatan detail pada rincian item wajib diisi.',
        ]);

        app(AccountingPeriodService::class)->assertDateNotLocked($request->transaction_date);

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
            $voucherPrefix = $request->type === 'KAS' ? 'BKM' : 'BBM';
            $voucherNumber = ($cashBankReceipt->type !== $request->type || !$cashBankReceipt->voucher_number)
                ? $this->generateDocumentNumber(CashBankReceipt::class, 'voucher_number', $voucherPrefix)
                : $cashBankReceipt->voucher_number;

            $cashBankReceipt->update([
                'company_name'        => $request->company_name ?? ($cashBankReceipt->company_name ?? ''),
                'voucher_number'      => $voucherNumber,
                'type'                => $request->type,
                'transaction_date'    => $request->transaction_date,
                'group'               => $request->group ?? $cashBankReceipt->group ?? 'GENERAL',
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
        if ($cashBankReceipt->status === 'waiting_approval') {
            return back()->with('error', 'Dokumen ini sedang menunggu approval.');
        }

        $cashBankReceipt->loadMissing(['items', 'account']);

        if ($cashBankReceipt->items->isEmpty() || (float)$cashBankReceipt->amount <= 0) {
            return back()->with('error', 'Dokumen penerimaan harus memiliki minimal 1 rincian item dengan nominal > 0.');
        }

        app(AccountingPeriodService::class)->assertDateNotLocked(Carbon::parse($cashBankReceipt->transaction_date));

        return DB::transaction(function () use ($cashBankReceipt) {
            $cashBankReceipt = CashBankReceipt::lockForUpdate()->findOrFail($cashBankReceipt->id);
            $cashBankReceipt->update(['status' => 'waiting_approval']);

            app(\App\Services\ApprovalService::class)->request(
                CashBankReceipt::class,
                $cashBankReceipt->id,
                (float) $cashBankReceipt->amount,
                'Pengajuan Cash Bank Receipt #' . $cashBankReceipt->receipt_number
            );

            return redirect()->route('accounting.cash-bank-receipts.show', $cashBankReceipt)
                ->with('success', "Cash Bank Receipt {$cashBankReceipt->receipt_number} berhasil diajukan untuk approval.");
        });
    }

    public function processApproval(CashBankReceipt $cashBankReceipt, int $approverId): void
    {
        $cashBankReceipt = CashBankReceipt::with(['items', 'account'])->lockForUpdate()->findOrFail($cashBankReceipt->id);
        if ($cashBankReceipt->isPosted()) {
            return;
        }

        app(AccountingPeriodService::class)->assertDateNotLocked(Carbon::parse($cashBankReceipt->transaction_date));

        $userId = $approverId ?: ($cashBankReceipt->created_by ?? 1);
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
    }

    public function cancel(CashBankReceipt $cashBankReceipt): RedirectResponse
    {
        abort_if($cashBankReceipt->isPosted(), 403, 'Dokumen yang sudah diposting tidak dapat dibatalkan.');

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

    public function exportPdf(CashBankReceipt $cashBankReceipt)
    {
        abort_if(!$cashBankReceipt->isPosted(), 403, 'PDF bukti penerimaan hanya dapat dicetak setelah status Posted.');

        $cashBankReceipt->load(['account', 'items.account', 'creator']);

        return $this->streamPdf('pdf.cash-bank-receipt', compact('cashBankReceipt'), $cashBankReceipt->receipt_number);
    }
}
