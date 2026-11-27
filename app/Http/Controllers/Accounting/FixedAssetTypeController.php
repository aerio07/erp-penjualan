<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AppInterface;
use App\Models\ChartOfAccount;
use App\Models\FixedAssetCategory;
use App\Traits\HasListFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class FixedAssetTypeController extends Controller
{
    use HasListFilters;

    public function index(Request $request): View
    {
        $query = FixedAssetCategory::with(['account', 'accumulatedDepreciationAccount', 'depreciationExpenseAccount'])
            ->withCount('fixedAssets');

        $query = $this->applySearch($query, $request, ['code', 'name', 'description']);
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }
        $query = $this->applySort($query, $request, ['code', 'name', 'is_active', 'created_at'], 'code', 'asc');

        $perPage = (int) $request->get('per_page', 10);
        $types = $query->paginate($perPage)->withQueryString();

        return view('fixed-asset.fixed-asset-types.index', compact('types'));
    }

    public function create(): View
    {
        $assetAccounts = $this->getInterfaceAccounts(['var_fixed_asset', 'var_aset_tetap', 'var_asset']);
        $accumAccounts = $this->getInterfaceAccounts(['var_akumulasi_penyusutan', 'var_accumulated_depreciation']);
        $expenseAccounts = $this->getInterfaceAccounts(['var_beban_penyusutan', 'var_depreciation_expense']);

        $missingInterfaces = [];
        if ($assetAccounts->isEmpty()) $missingInterfaces[] = 'var_fixed_asset';
        if ($accumAccounts->isEmpty()) $missingInterfaces[] = 'var_akumulasi_penyusutan';
        if ($expenseAccounts->isEmpty()) $missingInterfaces[] = 'var_beban_penyusutan';

        return view('fixed-asset.fixed-asset-types.create', compact('assetAccounts', 'accumAccounts', 'expenseAccounts', 'missingInterfaces'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code', ''))),
        ]);

        $validated = $request->validate([
            'code'                               => 'required|string|max:20|unique:fixed_asset_categories,code',
            'name'                               => 'required|string|max:255',
            'chart_of_account_id'                => 'required|exists:chart_of_accounts,id',
            'accumulated_depreciation_account_id' => 'nullable|exists:chart_of_accounts,id',
            'depreciation_expense_account_id'     => 'nullable|exists:chart_of_accounts,id',
            'description'                        => 'nullable|string',
            'is_active'                          => 'required|boolean',
        ], [
            'code.required'                => 'Kode Tipe Asset wajib diisi.',
            'code.unique'                  => 'Kode Tipe Asset sudah digunakan.',
            'name.required'                => 'Nama Tipe Asset wajib diisi.',
            'chart_of_account_id.required' => 'Akun Aset (CoA) wajib dipilih.',
        ]);

        $validated['useful_life_months'] = 0;

        FixedAssetCategory::create($validated);

        return redirect()->route('accounting.fixed-asset-types.index')
            ->with('success', "Tipe Asset {$validated['code']} - {$validated['name']} berhasil ditambahkan.");
    }

    public function show(FixedAssetCategory $fixedAssetType): View
    {
        $fixedAssetType->load(['account', 'accumulatedDepreciationAccount', 'depreciationExpenseAccount'])
            ->loadCount('fixedAssets');

        return view('fixed-asset.fixed-asset-types.show', compact('fixedAssetType'));
    }

    public function edit(FixedAssetCategory $fixedAssetType): View
    {
        $assetAccounts = $this->getInterfaceAccounts(['var_fixed_asset', 'var_aset_tetap', 'var_asset']);
        $accumAccounts = $this->getInterfaceAccounts(['var_akumulasi_penyusutan', 'var_accumulated_depreciation']);
        $expenseAccounts = $this->getInterfaceAccounts(['var_beban_penyusutan', 'var_depreciation_expense']);

        $missingInterfaces = [];
        if ($assetAccounts->isEmpty()) $missingInterfaces[] = 'var_fixed_asset';
        if ($accumAccounts->isEmpty()) $missingInterfaces[] = 'var_akumulasi_penyusutan';
        if ($expenseAccounts->isEmpty()) $missingInterfaces[] = 'var_beban_penyusutan';

        if ($fixedAssetType->account && !$assetAccounts->contains('id', $fixedAssetType->account->id)) {
            $assetAccounts->prepend($fixedAssetType->account);
        }
        if ($fixedAssetType->accumulatedDepreciationAccount && !$accumAccounts->contains('id', $fixedAssetType->accumulatedDepreciationAccount->id)) {
            $accumAccounts->prepend($fixedAssetType->accumulatedDepreciationAccount);
        }
        if ($fixedAssetType->depreciationExpenseAccount && !$expenseAccounts->contains('id', $fixedAssetType->depreciationExpenseAccount->id)) {
            $expenseAccounts->prepend($fixedAssetType->depreciationExpenseAccount);
        }

        return view('fixed-asset.fixed-asset-types.edit', compact('fixedAssetType', 'assetAccounts', 'accumAccounts', 'expenseAccounts', 'missingInterfaces'));
    }

    public function update(Request $request, FixedAssetCategory $fixedAssetType): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code', ''))),
        ]);

        $validated = $request->validate([
            'code'                               => 'required|string|max:20|unique:fixed_asset_categories,code,' . $fixedAssetType->id,
            'name'                               => 'required|string|max:255',
            'chart_of_account_id'                => 'required|exists:chart_of_accounts,id',
            'accumulated_depreciation_account_id' => 'nullable|exists:chart_of_accounts,id',
            'depreciation_expense_account_id'     => 'nullable|exists:chart_of_accounts,id',
            'description'                        => 'nullable|string',
            'is_active'                          => 'required|boolean',
        ], [
            'code.required'                => 'Kode Tipe Asset wajib diisi.',
            'code.unique'                  => 'Kode Tipe Asset sudah digunakan.',
            'name.required'                => 'Nama Tipe Asset wajib diisi.',
            'chart_of_account_id.required' => 'Akun Aset (CoA) wajib dipilih.',
        ]);

        $fixedAssetType->update($validated);

        return redirect()->route('accounting.fixed-asset-types.index')
            ->with('success', "Tipe Asset {$fixedAssetType->code} - {$fixedAssetType->name} berhasil diperbarui.");
    }

    public function destroy(FixedAssetCategory $fixedAssetType): RedirectResponse
    {
        if ($fixedAssetType->fixedAssets()->exists()) {
            return back()->with('error', "Tipe Asset {$fixedAssetType->name} tidak dapat dihapus karena sudah digunakan pada Master Asset.");
        }

        $fixedAssetType->delete();

        return redirect()->route('accounting.fixed-asset-types.index')
            ->with('success', 'Tipe Asset berhasil dihapus.');
    }

    /**
     * Ambil daftar CoA yang terdaftar di Interface Akuntansi sesuai variabel (tanpa fallback).
     */
    protected function getInterfaceAccounts(array $variableNames): Collection
    {
        $lowerNames = array_map('strtolower', $variableNames);

        $interfaces = AppInterface::where('status', true)
            ->whereHas('interfaceVariable', function ($q) use ($lowerNames) {
                $q->where('status', true)
                    ->where(function ($sub) use ($lowerNames) {
                        $sub->whereIn(\DB::raw('LOWER(value1)'), $lowerNames)
                            ->orWhereIn(\DB::raw('LOWER(code)'), $lowerNames);
                    });
            })
            ->with(['details' => function ($q) {
                $q->where('status', true)->with('chartOfAccount');
            }])
            ->get();

        return $interfaces
            ->flatMap(fn ($iface) => $iface->details->map(fn ($d) => $d->chartOfAccount))
            ->filter(fn ($coa) => $coa && $coa->is_active)
            ->unique('id')
            ->sortBy('code')
            ->values();
    }
}
