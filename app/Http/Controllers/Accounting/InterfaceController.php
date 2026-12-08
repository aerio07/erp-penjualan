<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AppInterface;
use App\Models\ChartOfAccount;
use App\Models\General;
use App\Models\InterfaceDetail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InterfaceController extends Controller
{
    /**
     * Daftar Interface (Header & Details).
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = AppInterface::with(['interfaceVariable', 'details.chartOfAccount']);

        // Filter Variable
        if ($request->filled('variable_id')) {
            $query->where('variable_id', $request->variable_id);
        }

        // Filter Status
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', filter_var($request->status, FILTER_VALIDATE_BOOLEAN));
        }

        // Search (mendukung parameter 'q' dari x-list-filter-bar dan 'search')
        $search = trim((string) ($request->input('q') ?? $request->input('search', '')));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'ilike', "%{$search}%")
                  ->orWhereHas('interfaceVariable', function ($v) use ($search) {
                      $v->where('value1', 'ilike', "%{$search}%")
                        ->orWhere('code', 'ilike', "%{$search}%");
                  })
                  ->orWhereHas('details.chartOfAccount', function ($c) use ($search) {
                      $c->where('code', 'ilike', "%{$search}%")
                        ->orWhere('name', 'ilike', "%{$search}%");
                  });
            });
        }

        $query->orderBy('created_at', 'desc');

        $perPage = (int) $request->get('limit', $request->get('per_page', 15));
        $interfaces = $query->paginate($perPage)->withQueryString();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'data'   => $interfaces->items(),
                'pagination' => [
                    'total'      => $interfaces->total(),
                    'page'       => $interfaces->currentPage(),
                    'totalPages' => $interfaces->lastPage(),
                ]
            ]);
        }

        $variables = General::where('group', 'm_interface_variable')->where('status', true)->orderBy('value1')->get();

        return view('accounting.t_interfaces.index', compact('interfaces', 'variables'));
    }

    /**
     * Form create interface baru.
     */
    public function create(): View
    {
        // Ambil variabel dari General
        $variables = General::where('group', 'm_interface_variable')
            ->where('status', true)
            ->orderBy('value1')
            ->get();

        if ($variables->isEmpty()) {
            $variables = General::where('status', true)->orderBy('group')->orderBy('value1')->get();
        }

        // Daftar semua akun aktif COA
        $accounts = ChartOfAccount::where('is_active', true)
            ->orderBy('code')
            ->get();

        return view('accounting.t_interfaces.create', compact('variables', 'accounts'));
    }

    /**
     * Simpan interface baru beserta detail COA list-nya.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'variable_id'       => 'required|uuid|exists:generals,id',
            'notes'             => 'nullable|string',
            'status'            => 'nullable',
            'details'           => 'required|array|min:1',
            'details.*.chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'details.*.status'  => 'nullable',
        ], [
            'variable_id.required'       => 'Variable wajib dipilih.',
            'details.required'           => 'Minimal 1 akun COA harus ditambahkan ke dalam daftar detail.',
            'details.min'                => 'Minimal 1 akun COA harus ditambahkan ke dalam daftar detail.',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            $interface = AppInterface::create([
                'variable_id' => $validated['variable_id'],
                'notes'       => $validated['notes'] ?? null,
                'status'      => $request->has('status') ? filter_var($request->status, FILTER_VALIDATE_BOOLEAN) : true,
            ]);

            foreach ($validated['details'] as $detail) {
                InterfaceDetail::create([
                    'interface_id'        => $interface->id,
                    'chart_of_account_id' => $detail['chart_of_account_id'],
                    'status'              => isset($detail['status']) ? filter_var($detail['status'], FILTER_VALIDATE_BOOLEAN) : true,
                ]);
            }

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => 'Interface berhasil disimpan.',
                    'data'    => $interface->load(['interfaceVariable', 'details.chartOfAccount']),
                ]);
            }

            return redirect()->route('accounting.interfaces.index')
                ->with('success', "Interface berhasil dibuat.");
        });
    }

    /**
     * Detail preview interface (JSON modal atau View).
     */
    public function show(AppInterface $interface, Request $request): View|JsonResponse
    {
        $interface->load(['interfaceVariable', 'details.chartOfAccount']);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'data'   => [
                    'id'                => $interface->id,
                    'variable_id'       => $interface->variable_id,
                    'notes'             => $interface->notes,
                    'status'            => $interface->status,
                    'createdAt'         => $interface->created_at?->toISOString(),
                    'updatedAt'         => $interface->updated_at?->toISOString(),
                    'interfaceVariable' => $interface->interfaceVariable,
                    'm_interface_ds'    => $interface->details->map(function ($d) {
                        return [
                            'id'                  => $d->id,
                            'interface_id'        => $d->interface_id,
                            'chart_of_account_id' => $d->chart_of_account_id,
                            'coa_code'            => $d->chartOfAccount?->code,
                            'coa_name'            => $d->chartOfAccount?->name,
                            'status'              => $d->status,
                        ];
                    }),
                ],
            ]);
        }

        return view('accounting.t_interfaces.show', compact('interface'));
    }

    /**
     * Form edit interface.
     */
    public function edit(AppInterface $interface): View
    {
        $interface->load(['interfaceVariable', 'details.chartOfAccount']);
        
        $variables = General::where('group', 'm_interface_variable')
            ->where('status', true)
            ->orderBy('value1')
            ->get();

        if ($variables->isEmpty()) {
            $variables = General::where('status', true)->orderBy('group')->orderBy('value1')->get();
        }

        // Daftar semua akun aktif COA
        $accounts = ChartOfAccount::where('is_active', true)
            ->orderBy('code')
            ->get();

        return view('accounting.t_interfaces.edit', compact('interface', 'variables', 'accounts'));
    }

    /**
     * Update interface dan detail COA list-nya.
     */
    public function update(Request $request, AppInterface $interface): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'variable_id'       => 'required|uuid|exists:generals,id',
            'notes'             => 'nullable|string',
            'status'            => 'nullable',
            'details'           => 'required|array|min:1',
            'details.*.chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'details.*.status'  => 'nullable',
        ]);

        return DB::transaction(function () use ($validated, $request, $interface) {
            $interface->update([
                'variable_id' => $validated['variable_id'],
                'notes'       => $validated['notes'] ?? null,
                'status'      => $request->has('status') ? filter_var($request->status, FILTER_VALIDATE_BOOLEAN) : $interface->status,
            ]);

            // Hapus detail lama lalu insert ulang
            $interface->details()->delete();

            foreach ($validated['details'] as $detail) {
                InterfaceDetail::create([
                    'interface_id'        => $interface->id,
                    'chart_of_account_id' => $detail['chart_of_account_id'],
                    'status'              => isset($detail['status']) ? filter_var($detail['status'], FILTER_VALIDATE_BOOLEAN) : true,
                ]);
            }

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => 'Interface berhasil diperbarui.',
                    'data'    => $interface->load(['interfaceVariable', 'details.chartOfAccount']),
                ]);
            }

            return redirect()->route('accounting.interfaces.index')
                ->with('success', "Interface berhasil diperbarui.");
        });
    }

    /**
     * Hapus interface.
     */
    public function destroy(AppInterface $interface, Request $request): RedirectResponse|JsonResponse
    {
        $interface->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Interface berhasil dihapus.',
            ]);
        }

        return redirect()->route('accounting.interfaces.index')
            ->with('success', 'Interface berhasil dihapus.');
    }

    /**
     * Toggle status aktif.
     */
    public function toggleStatus(AppInterface $interface): RedirectResponse
    {
        $interface->update(['status' => !$interface->status]);
        $statusText = $interface->status ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('accounting.interfaces.index')
            ->with('success', "Interface berhasil {$statusText}.");
    }
}
