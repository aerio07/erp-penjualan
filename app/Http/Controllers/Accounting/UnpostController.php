<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\UnpostLog;
use App\Services\UnpostService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class UnpostController extends Controller
{
    public function __construct(
        protected UnpostService $unpostService
    ) {}

    /**
     * Riwayat unpost (audit trail)
     */
    public function index(Request $request): View
    {
        $logs = UnpostLog::with('unpostedBy')
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(fn ($w) => $w->where('document_number', 'like', "%{$s}%")
                    ->orWhere('journal_entry_number', 'like', "%{$s}%")
                    ->orWhere('reason', 'like', "%{$s}%"));
            })
            ->latest('unposted_at')
            ->paginate((int) $request->get('per_page', 15))
            ->withQueryString();

        $typeLabels = collect(UnpostService::TYPES)->map(fn ($t) => $t[1]);

        // Nama akun untuk snapshot jurnal di halaman ini, sekali query
        $accountIds = $logs->getCollection()
            ->flatMap(fn ($log) => collect($log->journal_snapshot ?? [])->flatMap(fn ($je) => array_column($je['lines'] ?? [], 'chart_of_account_id')))
            ->unique()->values();
        $accounts = ChartOfAccount::whereIn('id', $accountIds)->get(['id', 'code', 'name'])->keyBy('id');

        return view('accounting.unpost-logs.index', compact('logs', 'typeLabels', 'accounts'));
    }

    /**
     * Kembalikan dokumen posted ke Draft & hapus jurnalnya (khusus Super Admin)
     */
    public function store(Request $request, string $type, int $id): RedirectResponse
    {
        $request->validate([
            'unpost_reason' => 'required|string|min:5|max:500',
        ], [
            'unpost_reason.required' => 'Alasan unpost wajib diisi untuk audit trail.',
            'unpost_reason.min'      => 'Alasan unpost minimal 5 karakter.',
        ]);

        try {
            $document = $this->unpostService->find($type, $id);
            $log = $this->unpostService->unpost($document, $request->unpost_reason, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Dokumen {$log->document_number} berhasil di-unpost dan dikembalikan ke Draft."
            . ($log->journal_entry_number ? " Jurnal {$log->journal_entry_number} dihapus dari Buku Besar." : ''));
    }
}
