<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\JournalEntry;
use App\Models\ChartOfAccount;
use App\Services\JournalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

use App\Traits\HasListFilters;

use Illuminate\Support\Facades\DB;

class JournalEntryController extends Controller
{
    use HasListFilters;

    public function __construct(
        private JournalService $journalService,
        private \App\Services\ApprovalService $approvalService
    ) {}

    public function index(Request $request): View
    {
        $query = JournalEntry::with(['creator', 'poster', 'lines.chartOfAccount'])
            ->whereNull('reference_type');

        $query = $this->applySearch($query, $request, ['entry_number', 'description']);
        $query = $this->applyFilter($query, $request, 'status');
        $query = $this->applyDateRange($query, $request, 'entry_date');
        $query = $this->applySort($query, $request, ['entry_number', 'entry_date', 'status', 'created_at'], 'entry_date', 'desc');

        $perPage = (int) $request->get('per_page', 10);
        $entries = $query->paginate($perPage)->withQueryString();

        return view('accounting.journals.index', compact('entries'));
    }

    public function create(): View
    {
        $accounts = ChartOfAccount::where('is_active', true)->orderBy('code')->get();
        return view('accounting.journals.create', compact('accounts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $lines = $request->lines ?? [];
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($lines as $i => $line) {
            $lines[$i]['debit'] = $this->parseAmount($line['debit'] ?? 0);
            $lines[$i]['credit'] = $this->parseAmount($line['credit'] ?? 0);
            $totalDebit += $lines[$i]['debit'];
            $totalCredit += $lines[$i]['credit'];
        }
        $request->merge(['lines' => $lines]);

        $request->validate([
            'entry_date'            => 'required|date',
            'description'           => 'required|string|max:255',
            'lines'                 => 'required|array|min:2',
            'lines.*.chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'lines.*.debit'         => 'required|numeric|min:0',
            'lines.*.credit'        => 'required|numeric|min:0',
        ], [
            'description.required' => 'Keterangan transaksi wajib diisi.',
            'lines.*.chart_of_account_id.required' => 'Pilih akun COA untuk setiap baris transaksi.',
            'lines.*.chart_of_account_id.exists' => 'Akun COA yang dipilih tidak valid.',
            'lines.min' => 'Memorial jurnal minimal harus memiliki 2 baris akun.',
        ]);

        if (abs($totalDebit - $totalCredit) > 0.01 || $totalDebit <= 0) {
            return back()->withInput()->with('error', 'Jurnal tidak balance! Total Debit (Rp ' . number_format($totalDebit, 0, ',', '.') . ') tidak sama dengan Total Kredit (Rp ' . number_format($totalCredit, 0, ',', '.') . '). Selisih: Rp ' . number_format(abs($totalDebit - $totalCredit), 0, ',', '.'));
        }

        try {
            app(\App\Services\AccountingPeriodService::class)->assertDateNotLocked(\Carbon\Carbon::parse($request->entry_date));
        } catch (\App\Exceptions\PeriodClosedException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $entry = DB::transaction(function () use ($request) {
            $entry = JournalEntry::create([
                'entry_number' => $this->journalService->generateEntryNumber(),
                'entry_date'   => \Carbon\Carbon::parse($request->entry_date)->toDateString(),
                'description'  => $request->description,
                'status'       => 'draft',
                'created_by'   => auth()->id(),
            ]);

            foreach ($request->lines as $line) {
                if (($line['debit'] ?? 0) > 0 || ($line['credit'] ?? 0) > 0) {
                    $entry->lines()->create([
                        'chart_of_account_id' => $line['chart_of_account_id'],
                        'debit'               => $line['debit'] ?? 0,
                        'credit'              => $line['credit'] ?? 0,
                        'description'         => $line['description'] ?? null,
                    ]);
                }
            }

            return $entry;
        });

        return redirect()->route('accounting.journals.index')
            ->with('success', "Journal Entry {$entry->entry_number} berhasil dibuat sebagai draft.");
    }

    public function show(JournalEntry $journal): View
    {
        $journal->load(['lines.chartOfAccount', 'creator', 'poster']);
        return view('accounting.journals.show', compact('journal'));
    }

    public function edit(JournalEntry $journal): View
    {
        abort_if($journal->reference_type !== null, 403, 'Jurnal otomatis dari modul lain tidak dapat diedit melalui Memorial Jurnal.');
        abort_if($journal->status === 'posted', 403, 'Journal yang sudah diposting tidak dapat diedit.');
        $journal->load('lines.chartOfAccount');
        $accounts = ChartOfAccount::where('is_active', true)->orderBy('code')->get();
        return view('accounting.journals.edit', compact('journal', 'accounts'));
    }

    public function update(Request $request, JournalEntry $journal): RedirectResponse
    {
        abort_if($journal->reference_type !== null, 403, 'Jurnal otomatis dari modul lain tidak dapat diubah melalui Memorial Jurnal.');
        abort_if($journal->status === 'posted', 403, 'Journal yang sudah diposting tidak dapat diubah.');

        $lines = $request->lines ?? [];
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($lines as $i => $line) {
            $lines[$i]['debit'] = $this->parseAmount($line['debit'] ?? 0);
            $lines[$i]['credit'] = $this->parseAmount($line['credit'] ?? 0);
            $totalDebit += $lines[$i]['debit'];
            $totalCredit += $lines[$i]['credit'];
        }
        $request->merge(['lines' => $lines]);

        $request->validate([
            'entry_date'  => 'required|date',
            'description' => 'required|string|max:255',
            'lines'       => 'required|array|min:2',
            'lines.*.chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'lines.*.debit'         => 'required|numeric|min:0',
            'lines.*.credit'        => 'required|numeric|min:0',
        ], [
            'description.required' => 'Keterangan transaksi wajib diisi.',
            'lines.*.chart_of_account_id.required' => 'Pilih akun COA untuk setiap baris transaksi.',
            'lines.*.chart_of_account_id.exists' => 'Akun COA yang dipilih tidak valid.',
            'lines.min' => 'Memorial jurnal minimal harus memiliki 2 baris akun.',
        ]);

        if (abs($totalDebit - $totalCredit) > 0.01 || $totalDebit <= 0) {
            return back()->withInput()->with('error', 'Jurnal tidak balance! Total Debit (Rp ' . number_format($totalDebit, 0, ',', '.') . ') tidak sama dengan Total Kredit (Rp ' . number_format($totalCredit, 0, ',', '.') . '). Selisih: Rp ' . number_format(abs($totalDebit - $totalCredit), 0, ',', '.'));
        }

        try {
            app(\App\Services\AccountingPeriodService::class)->assertDateNotLocked(\Carbon\Carbon::parse($request->entry_date));
        } catch (\App\Exceptions\PeriodClosedException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        DB::transaction(function () use ($request, $journal) {
            $journal->update([
                'entry_date'  => \Carbon\Carbon::parse($request->entry_date)->toDateString(),
                'description' => $request->description,
            ]);

            $journal->lines()->delete();
            foreach ($request->lines as $line) {
                if (($line['debit'] ?? 0) > 0 || ($line['credit'] ?? 0) > 0) {
                    $journal->lines()->create([
                        'chart_of_account_id' => $line['chart_of_account_id'],
                        'debit'               => $line['debit'] ?? 0,
                        'credit'              => $line['credit'] ?? 0,
                        'description'         => $line['description'] ?? null,
                    ]);
                }
            }
        });

        return redirect()->route('accounting.journals.show', $journal)
            ->with('success', "Journal Entry {$journal->entry_number} berhasil diperbarui.");
    }

    public function destroy(JournalEntry $journal): RedirectResponse
    {
        abort_if($journal->reference_type !== null, 403, 'Jurnal otomatis dari modul lain tidak dapat dihapus melalui Memorial Jurnal.');
        abort_if($journal->status === 'posted', 403, 'Journal yang sudah diposting tidak dapat dihapus.');
        $journal->lines()->delete();
        $journal->delete();
        return redirect()->route('accounting.journals.index')
            ->with('success', 'Journal Entry berhasil dihapus.');
    }

    public function post(JournalEntry $journal): RedirectResponse
    {
        if (!in_array($journal->status, ['draft', 'revised', 'rejected'], true)) {
            return back()->with('error', 'Hanya Journal berstatus Draft / Revisi yang dapat diajukan.');
        }

        try {
            DB::transaction(function () use ($journal) {
                $journal = JournalEntry::lockForUpdate()->findOrFail($journal->id);
                $journal->update(['status' => 'waiting_approval']);
                $totalAmount = (float) $journal->lines()->sum('debit');
                $this->approvalService->request(
                    JournalEntry::class,
                    $journal->id,
                    $totalAmount,
                    'Pengajuan posting Journal #' . $journal->entry_number
                );
            });
            return back()->with('success', "Journal #{$journal->entry_number} berhasil diajukan untuk approval.");
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function processApproval(JournalEntry $journal, int $approverId): void
    {
        $journal = JournalEntry::lockForUpdate()->findOrFail($journal->id);
        $this->journalService->postEntry($journal);
    }

    private function generateNumber(): string
    {
        return $this->journalService->generateEntryNumber();
    }

    /**
     * Normalisasi nominal dari input currency Indonesia, misalnya 1.000.000.
     * Input dari browser dapat berupa string terformat, bukan angka mentah.
     */
    private function parseAmount(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0;
        }

        $value = preg_replace('/[^0-9,.-]/', '', (string) $value);

        if (str_contains($value, ',')) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } else {
            $value = str_replace('.', '', $value);
        }

        return max(0, (float) $value);
    }
}
