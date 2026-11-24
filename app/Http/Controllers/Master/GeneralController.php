<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\General;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GeneralController extends Controller
{
    /**
     * Tampilkan daftar master general.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = General::query();

        // Filter Group
        if ($request->filled('group')) {
            $query->where('group', $request->group);
        }

        // Filter Status
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', filter_var($request->status, FILTER_VALIDATE_BOOLEAN));
        }

        // Search
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('code', 'ilike', "%{$search}%")
                  ->orWhere('group', 'ilike', "%{$search}%")
                  ->orWhere('value1', 'ilike', "%{$search}%")
                  ->orWhere('value2', 'ilike', "%{$search}%")
                  ->orWhere('key1', 'ilike', "%{$search}%");
            });
        }

        $query->orderBy('group', 'asc')->orderBy('code', 'asc');

        $perPage = (int) $request->get('limit', $request->get('per_page', 15));
        $generals = $query->paginate($perPage)->withQueryString();

        // Jika request via API / AJAX JSON
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'data'   => $generals->items(),
                'pagination' => [
                    'total'             => $generals->total(),
                    'page'              => $generals->currentPage(),
                    'totalPages'        => $generals->lastPage(),
                    'limit'             => $generals->perPage(),
                    'currentRowsCount'  => $generals->count(),
                    'next_page'         => $generals->hasMorePages() ? $generals->currentPage() + 1 : null,
                    'prev_page'         => $generals->currentPage() > 1 ? $generals->currentPage() - 1 : null,
                ]
            ]);
        }

        // Ambil daftar unique group untuk filter dropdown
        $availableGroups = General::select('group')
            ->distinct()
            ->orderBy('group', 'asc')
            ->pluck('group');

        return view('master.generals.index', compact('generals', 'availableGroups'));
    }

    /**
     * Form tambah general item.
     */
    public function create(): View
    {
        $availableGroups = General::select('group')
            ->distinct()
            ->orderBy('group', 'asc')
            ->pluck('group');

        return view('master.generals.create', compact('availableGroups'));
    }

    /**
     * Simpan general item baru.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'group'  => 'required|string|max:100',
            'code'   => 'required|string|max:100',
            'key1'   => 'nullable|string|max:255',
            'value1' => 'nullable|string',
            'value2' => 'nullable|string',
            'value3' => 'nullable|string',
            'value4' => 'nullable|string|max:255',
            'value5' => 'nullable|string',
            'status' => 'nullable',
        ]);

        // Cek duplikasi group + code
        $exists = General::where('group', $validated['group'])
            ->where('code', $validated['code'])
            ->exists();

        if ($exists) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Kode '{$validated['code']}' sudah ada di dalam group '{$validated['group']}'."
                ], 422);
            }
            return back()->withInput()->withErrors([
                'code' => "Kode '{$validated['code']}' sudah terdaftar dalam group '{$validated['group']}'."
            ]);
        }

        $general = General::create([
            'group'  => trim($validated['group']),
            'code'   => trim($validated['code']),
            'key1'   => $validated['key1'] ?? null,
            'value1' => $validated['value1'] ?? null,
            'value2' => $validated['value2'] ?? null,
            'value3' => $validated['value3'] ?? null,
            'value4' => $validated['value4'] ?? null,
            'value5' => $validated['value5'] ?? null,
            'status' => $request->has('status') ? filter_var($request->status, FILTER_VALIDATE_BOOLEAN) : true,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'General item berhasil ditambahkan.',
                'data'    => $general,
            ]);
        }

        return redirect()->route('master.generals.index')
            ->with('success', "General item [{$general->code}] berhasil ditambahkan.");
    }

    /**
     * Detail item (modal JSON atau View).
     */
    public function show(General $general, Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'data'   => $general,
            ]);
        }

        return view('master.generals.show', compact('general'));
    }

    /**
     * Form edit item.
     */
    public function edit(General $general): View
    {
        $availableGroups = General::select('group')
            ->distinct()
            ->orderBy('group', 'asc')
            ->pluck('group');

        return view('master.generals.edit', compact('general', 'availableGroups'));
    }

    /**
     * Update item.
     */
    public function update(Request $request, General $general): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'group'  => 'required|string|max:100',
            'code'   => 'required|string|max:100',
            'key1'   => 'nullable|string|max:255',
            'value1' => 'nullable|string',
            'value2' => 'nullable|string',
            'value3' => 'nullable|string',
            'value4' => 'nullable|string|max:255',
            'value5' => 'nullable|string',
            'status' => 'nullable',
        ]);

        // Cek duplikasi code dalam group yang sama kecuali dirinya sendiri
        $exists = General::where('group', $validated['group'])
            ->where('code', $validated['code'])
            ->where('id', '!=', $general->id)
            ->exists();

        if ($exists) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Kode '{$validated['code']}' sudah digunakan data lain di group '{$validated['group']}'."
                ], 422);
            }
            return back()->withInput()->withErrors([
                'code' => "Kode '{$validated['code']}' sudah digunakan di group '{$validated['group']}'."
            ]);
        }

        $general->update([
            'group'  => trim($validated['group']),
            'code'   => trim($validated['code']),
            'key1'   => $validated['key1'] ?? null,
            'value1' => $validated['value1'] ?? null,
            'value2' => $validated['value2'] ?? null,
            'value3' => $validated['value3'] ?? null,
            'value4' => $validated['value4'] ?? null,
            'value5' => $validated['value5'] ?? null,
            'status' => $request->has('status') ? filter_var($request->status, FILTER_VALIDATE_BOOLEAN) : $general->status,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'General item berhasil diperbarui.',
                'data'    => $general,
            ]);
        }

        return redirect()->route('master.generals.index')
            ->with('success', "General item [{$general->code}] berhasil diperbarui.");
    }

    /**
     * Hapus item.
     */
    public function destroy(General $general, Request $request): RedirectResponse|JsonResponse
    {
        $code = $general->code;
        $general->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status'  => 'success',
                'message' => "General item [{$code}] berhasil dihapus.",
            ]);
        }

        return redirect()->route('master.generals.index')
            ->with('success', "General item [{$code}] berhasil dihapus.");
    }
}
