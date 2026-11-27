<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AppInterface;
use App\Models\AssetDepreciationSchedule;
use App\Models\AssetDisposal;
use App\Models\FixedAsset;
use App\Services\AccountingPeriodService;
use App\Services\JournalService;
use App\Traits\HasListFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AssetDisposalController extends Controller
{
    use HasListFilters;

    public function index(Request $request): View
    {
        $query = AssetDisposal::with(['fixedAsset.category', 'creator']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('disposal_number', 'like', "%{$search}%")
                    ->orWhere('reason', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('fixedAsset', function ($aq) use ($search) {
                        $aq->where('name', 'like', "%{$search}%")
                            ->orWhere('asset_code', 'like', "%{$search}%");
                    });
            });
        }

        $query = $this->applyFilter($query, $request, 'status');
        $query = $this->applyFilter($query, $request, 'disposal_type');
        $query = $this->applySort($query, $request, ['disposal_number', 'disposal_date', 'book_value', 'disposal_amount', 'status', 'created_at'], 'id', 'desc');

        $perPage = (int) $request->get('per_page', 10);
        $disposals = $query->paginate($perPage)->withQueryString();

        return view('fixed-asset.t_asset-disposals.index', compact('disposals'));
    }

    public function create(): View
    {
        $assets = $this->getEligibleAssets();
        $paymentAccounts = $this->getPaymentAccounts();
        $gainLossAccounts = $this->getGainLossAccounts();

        $missingInterfaces = [];
        if ($gainLossAccounts->isEmpty()) {
            $missingInterfaces[] = 'var_coa_disposal';
        }
        if ($paymentAccounts->isEmpty()) {
            $missingInterfaces[] = 'var_penerimaan_disposal';
        }

        return view('fixed-asset.t_asset-disposals.create', compact('assets', 'paymentAccounts', 'gainLossAccounts', 'missingInterfaces'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'fixed_asset_id'       => 'required|exists:fixed_assets,id',
            'disposal_date'        => 'required|date',
            'disposal_type'        => 'required|in:disposed,sold',
            'disposal_amount'      => 'nullable|numeric|min:0',
            'tax_rate'             => 'nullable|numeric|min:0|max:100',
            'payment_account_id'   => 'nullable|exists:chart_of_accounts,id',
            'gain_loss_account_id' => 'nullable|exists:chart_of_accounts,id',
            'reason'               => 'nullable|string|max:255',
            'notes'                => 'nullable|string',
        ], [
            'fixed_asset_id.required' => 'Master Asset wajib dipilih.',
            'disposal_date.required'  => 'Tanggal disposal wajib diisi.',
            'disposal_type.required'  => 'Tipe disposal wajib dipilih.',
        ]);

        app(AccountingPeriodService::class)->assertDateNotLocked($validated['disposal_date']);

        $asset = FixedAsset::findOrFail($validated['fixed_asset_id']);
        if (!in_array($asset->status, ['active', 'maintenance'], true)) {
            return back()->with('error', "Asset {$asset->asset_code} sudah berstatus {$asset->status_label} dan tidak dapat didisposal lagi.")->withInput();
        }

        $hasActiveDraft = AssetDisposal::where('fixed_asset_id', $asset->id)
            ->where('status', 'draft')
            ->exists();
        if ($hasActiveDraft) {
            return back()->with('error', "Asset {$asset->asset_code} sudah memiliki dokumen Asset Disposal berstatus Draft.")->withInput();
        }

        $disposalAmount = $validated['disposal_type'] === 'sold' ? (float) ($validated['disposal_amount'] ?? 0) : 0.0;
        $taxRate = ($validated['disposal_type'] === 'sold' && $disposalAmount > 0) ? (float) ($validated['tax_rate'] ?? 0) : 0.0;
        $taxAmount = round($disposalAmount * ($taxRate / 100), 2);
        $totalAmount = round($disposalAmount + $taxAmount, 2);

        if ($validated['disposal_type'] === 'sold' && $totalAmount > 0 && empty($validated['payment_account_id'])) {
            return back()->withErrors(['payment_account_id' => 'Akun Penerimaan wajib dipilih jika asset dijual dengan nilai > 0.'])->withInput();
        }

        $calc = $this->calculateAssetBookValues($asset, $disposalAmount);
        if (abs($calc['gain_loss']) > 0.01 && empty($validated['gain_loss_account_id'])) {
            return back()->withErrors(['gain_loss_account_id' => 'Akun CoA Disposal wajib dipilih.'])->withInput();
        }

        $disposal = AssetDisposal::create([
            'disposal_number'          => $this->generateNumber(),
            'fixed_asset_id'           => $asset->id,
            'disposal_date'            => $validated['disposal_date'],
            'disposal_type'            => $validated['disposal_type'],
            'acquisition_cost'         => $calc['acquisition_cost'],
            'accumulated_depreciation' => $calc['accumulated_depreciation'],
            'book_value'               => $calc['book_value'],
            'disposal_amount'          => $disposalAmount,
            'tax_rate'                 => $taxRate,
            'tax_amount'               => $taxAmount,
            'total_amount'             => $totalAmount,
            'gain_loss'                => $calc['gain_loss'],
            'payment_account_id'       => $totalAmount > 0 ? ($validated['payment_account_id'] ?? null) : null,
            'gain_loss_account_id'     => $validated['gain_loss_account_id'] ?? null,
            'reason'                   => $validated['reason'] ?? null,
            'notes'                    => $validated['notes'] ?? null,
            'status'                   => 'draft',
            'created_by'               => Auth::id() ?? 1,
        ]);

        return redirect()->route('accounting.asset-disposals.index')
            ->with('success', "Asset Disposal {$disposal->disposal_number} berhasil disimpan sebagai Draft.");
    }

    public function show(AssetDisposal $assetDisposal): View
    {
        $assetDisposal->load([
            'fixedAsset.category.account',
            'fixedAsset.category.accumulatedDepreciationAccount',
            'paymentAccount',
            'gainLossAccount',
            'journalEntry.lines.chartOfAccount',
            'creator',
            'poster',
        ]);

        return view('fixed-asset.t_asset-disposals.show', compact('assetDisposal'));
    }

    public function edit(AssetDisposal $assetDisposal): View|RedirectResponse
    {
        if (!$assetDisposal->isDraft()) {
            return redirect()->route('accounting.asset-disposals.show', $assetDisposal)
                ->with('error', 'Hanya Asset Disposal berstatus Draft yang dapat diedit.');
        }

        $assets = $this->getEligibleAssets($assetDisposal->fixed_asset_id);
        $paymentAccounts = $this->getPaymentAccounts();
        $gainLossAccounts = $this->getGainLossAccounts();

        $missingInterfaces = [];
        if ($gainLossAccounts->isEmpty()) {
            $missingInterfaces[] = 'var_coa_disposal';
        }
        if ($paymentAccounts->isEmpty()) {
            $missingInterfaces[] = 'var_penerimaan_disposal';
        }

        return view('fixed-asset.t_asset-disposals.edit', compact('assetDisposal', 'assets', 'paymentAccounts', 'gainLossAccounts', 'missingInterfaces'));
    }

    public function update(Request $request, AssetDisposal $assetDisposal): RedirectResponse
    {
        if (!$assetDisposal->isDraft()) {
            return redirect()->route('accounting.asset-disposals.show', $assetDisposal)
                ->with('error', 'Hanya Asset Disposal berstatus Draft yang dapat diedit.');
        }

        $validated = $request->validate([
            'fixed_asset_id'       => 'required|exists:fixed_assets,id',
            'disposal_date'        => 'required|date',
            'disposal_type'        => 'required|in:disposed,sold',
            'disposal_amount'      => 'nullable|numeric|min:0',
            'tax_rate'             => 'nullable|numeric|min:0|max:100',
            'payment_account_id'   => 'nullable|exists:chart_of_accounts,id',
            'gain_loss_account_id' => 'nullable|exists:chart_of_accounts,id',
            'reason'               => 'nullable|string|max:255',
            'notes'                => 'nullable|string',
        ], [
            'fixed_asset_id.required' => 'Master Asset wajib dipilih.',
            'disposal_date.required'  => 'Tanggal disposal wajib diisi.',
            'disposal_type.required'  => 'Tipe disposal wajib dipilih.',
        ]);

        app(AccountingPeriodService::class)->assertDateNotLocked($validated['disposal_date']);

        $asset = FixedAsset::findOrFail($validated['fixed_asset_id']);
        $disposalAmount = $validated['disposal_type'] === 'sold' ? (float) ($validated['disposal_amount'] ?? 0) : 0.0;
        $taxRate = ($validated['disposal_type'] === 'sold' && $disposalAmount > 0) ? (float) ($validated['tax_rate'] ?? 0) : 0.0;
        $taxAmount = round($disposalAmount * ($taxRate / 100), 2);
        $totalAmount = round($disposalAmount + $taxAmount, 2);

        if ($validated['disposal_type'] === 'sold' && $totalAmount > 0 && empty($validated['payment_account_id'])) {
            return back()->withErrors(['payment_account_id' => 'Akun Penerimaan wajib dipilih jika asset dijual dengan nilai > 0.'])->withInput();
        }

        $calc = $this->calculateAssetBookValues($asset, $disposalAmount);
        if (abs($calc['gain_loss']) > 0.01 && empty($validated['gain_loss_account_id'])) {
            return back()->withErrors(['gain_loss_account_id' => 'Akun CoA Disposal wajib dipilih.'])->withInput();
        }

        $assetDisposal->update([
            'fixed_asset_id'           => $asset->id,
            'disposal_date'            => $validated['disposal_date'],
            'disposal_type'            => $validated['disposal_type'],
            'acquisition_cost'         => $calc['acquisition_cost'],
            'accumulated_depreciation' => $calc['accumulated_depreciation'],
            'book_value'               => $calc['book_value'],
            'disposal_amount'          => $disposalAmount,
            'tax_rate'                 => $taxRate,
            'tax_amount'               => $taxAmount,
            'total_amount'             => $totalAmount,
            'gain_loss'                => $calc['gain_loss'],
            'payment_account_id'       => $totalAmount > 0 ? ($validated['payment_account_id'] ?? null) : null,
            'gain_loss_account_id'     => $validated['gain_loss_account_id'] ?? null,
            'reason'                   => $validated['reason'] ?? null,
            'notes'                    => $validated['notes'] ?? null,
        ]);

        return redirect()->route('accounting.asset-disposals.index')
            ->with('success', "Asset Disposal {$assetDisposal->disposal_number} berhasil diperbarui.");
    }

    public function post(AssetDisposal $assetDisposal, JournalService $journalService): RedirectResponse
    {
        if (!$assetDisposal->isDraft()) {
            return redirect()->route('accounting.asset-disposals.show', $assetDisposal)
                ->with('error', 'Hanya Asset Disposal berstatus Draft yang dapat diposting.');
        }

        app(AccountingPeriodService::class)->assertDateNotLocked($assetDisposal->disposal_date);

        return DB::transaction(function () use ($assetDisposal, $journalService) {
            $assetDisposal->loadMissing(['fixedAsset.category']);
            $asset = $assetDisposal->fixedAsset;

            $calc = $this->calculateAssetBookValues($asset, (float) $assetDisposal->disposal_amount);
            $assetDisposal->update([
                'acquisition_cost'         => $calc['acquisition_cost'],
                'accumulated_depreciation' => $calc['accumulated_depreciation'],
                'book_value'               => $calc['book_value'],
                'gain_loss'                => $calc['gain_loss'],
            ]);

            $entry = $journalService->createFromAssetDisposal($assetDisposal);

            $assetDisposal->update([
                'status'           => 'posted',
                'journal_entry_id' => $entry->id,
                'posted_by'        => Auth::id() ?? 1,
                'posted_at'        => now(),
            ]);

            if ($asset) {
                $asset->update([
                    'status' => $assetDisposal->disposal_type === 'sold' ? 'sold' : 'disposed',
                ]);

                // Hentikan seluruh jadwal penyusutan yang masih pending
                AssetDepreciationSchedule::where('fixed_asset_id', $asset->id)
                    ->where('status', 'pending')
                    ->update(['status' => 'stopped']);
            }

            return redirect()->route('accounting.asset-disposals.index')
                ->with('success', "Asset Disposal {$assetDisposal->disposal_number} berhasil diposting, jurnal terbentuk, dan penyusutan asset dihentikan.");
        });
    }

    public function destroy(AssetDisposal $assetDisposal): RedirectResponse
    {
        if (!$assetDisposal->isDraft()) {
            return redirect()->route('accounting.asset-disposals.show', $assetDisposal)
                ->with('error', 'Hanya Asset Disposal berstatus Draft yang dapat dihapus.');
        }

        $number = $assetDisposal->disposal_number;
        $assetDisposal->delete();

        return redirect()->route('accounting.asset-disposals.index')
            ->with('success', "Asset Disposal {$number} berhasil dihapus.");
    }

    private function calculateAssetBookValues(FixedAsset $asset, float $disposalAmount): array
    {
        $acquisitionCost = round((float) $asset->purchase_cost, 2);
        $accumulated = round((float) AssetDepreciationSchedule::where('fixed_asset_id', $asset->id)
            ->where('status', 'posted')
            ->sum('depreciation_expense'), 2);
        $bookValue = max(0, round($acquisitionCost - $accumulated, 2));
        $gainLoss = round($disposalAmount - $bookValue, 2);

        return [
            'acquisition_cost'         => $acquisitionCost,
            'accumulated_depreciation' => $accumulated,
            'book_value'               => $bookValue,
            'gain_loss'                => $gainLoss,
        ];
    }

    private function getEligibleAssets(?int $includeAssetId = null)
    {
        $assets = FixedAsset::with('category')
            ->where(function ($q) use ($includeAssetId) {
                $q->whereIn('status', ['active', 'maintenance'])
                    ->where(function ($q2) {
                        $q2->whereNotNull('purchase_date')->orWhere('purchase_cost', '>', 0);
                    });
                if ($includeAssetId) {
                    $q->orWhere('id', $includeAssetId);
                }
            })
            ->orderBy('name')
            ->get();

        $postedSums = AssetDepreciationSchedule::whereIn('fixed_asset_id', $assets->pluck('id'))
            ->where('status', 'posted')
            ->groupBy('fixed_asset_id')
            ->selectRaw('fixed_asset_id, SUM(depreciation_expense) as total_acc')
            ->pluck('total_acc', 'fixed_asset_id');

        return $assets->map(function ($ast) use ($postedSums) {
            $cost = round((float) $ast->purchase_cost, 2);
            $acc = round((float) ($postedSums->get($ast->id) ?? 0), 2);
            $ast->accumulated_depreciation_posted = $acc;
            $ast->current_book_value = max(0, round($cost - $acc, 2));
            return $ast;
        });
    }

    private function getPaymentAccounts(): Collection
    {
        return $this->getInterfaceAccounts([
            'var_penerimaan_disposal',
            'var_akun_penerimaan_disposal',
            'var_piutang_penjualan_asset',
            'var_penjualan_asset',
        ]);
    }

    private function getGainLossAccounts(): Collection
    {
        return $this->getInterfaceAccounts([
            'var_coa_disposal',
            'var_pelepasan_asset',
            'var_asset_disposal',
            'var_disposal_asset',
            'var_laba_rugi_pelepasan_asset',
        ]);
    }

    private function getInterfaceAccounts(array $variableNames): Collection
    {
        $lowerNames = array_map('strtolower', $variableNames);

        $interfaces = AppInterface::where('status', true)
            ->whereHas('interfaceVariable', function ($q) use ($lowerNames) {
                $q->where('status', true)
                    ->where(function ($sub) use ($lowerNames) {
                        $sub->whereIn(DB::raw('LOWER(value1)'), $lowerNames)
                            ->orWhereIn(DB::raw('LOWER(code)'), $lowerNames);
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

    private function generateNumber(): string
    {
        $prefix = 'AD-' . date('Ym') . '-';
        $last = AssetDisposal::where('disposal_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $next = $last ? ((int) substr($last->disposal_number, -4) + 1) : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
