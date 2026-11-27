<?php

namespace App\Http\Controllers\Accounting;

use App\Enums\PurchaseInvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\AssetConfirmation;
use App\Models\AssetDepreciationSchedule;
use App\Models\FixedAsset;
use App\Models\JournalEntry;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Services\AccountingPeriodService;
use App\Services\JournalService;
use App\Traits\HasListFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AssetConfirmationController extends Controller
{
    use HasListFilters;

    public function index(Request $request): View
    {
        $query = AssetConfirmation::with(['fixedAsset.category', 'purchaseInvoice', 'creator']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('confirmation_number', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('fixedAsset', function ($aq) use ($search) {
                        $aq->where('name', 'like', "%{$search}%")
                            ->orWhere('asset_code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('purchaseInvoice', function ($iq) use ($search) {
                        $iq->where('invoice_number', 'like', "%{$search}%");
                    });
            });
        }

        $query = $this->applyFilter($query, $request, 'status');
        $query = $this->applySort($query, $request, ['confirmation_number', 'confirmation_date', 'acquisition_cost', 'status', 'created_at'], 'id', 'desc');

        $perPage = (int) $request->get('per_page', 10);
        $confirmations = $query->paginate($perPage)->withQueryString();

        return view('fixed-asset.t_asset-confirmations.index', compact('confirmations'));
    }

    public function create(Request $request): View
    {
        $usedInvoiceItemIds = AssetConfirmation::whereNotNull('purchase_invoice_item_id')
            ->where('status', '!=', 'cancelled')
            ->pluck('purchase_invoice_item_id')
            ->toArray();

        $availableInvoiceItems = PurchaseInvoiceItem::with([
            'purchaseInvoice.purchaseOrder.supplier',
            'fixedAsset.category',
        ])
            ->whereNotNull('fixed_asset_id')
            ->whereNotIn('id', $usedInvoiceItemIds)
            ->whereHas('purchaseInvoice', function ($q) {
                $q->whereIn('status', [
                    PurchaseInvoiceStatus::Unpaid->value,
                    PurchaseInvoiceStatus::Partial->value,
                    PurchaseInvoiceStatus::Paid->value,
                ]);
            })
            ->orderByDesc('id')
            ->get();

        $fixedAssets = FixedAsset::with('category')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $selectedInvoiceItemId = $request->query('invoice_item_id', '');

        return view('fixed-asset.t_asset-confirmations.create', compact(
            'availableInvoiceItems',
            'fixedAssets',
            'selectedInvoiceItemId'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'purchase_invoice_item_id' => 'nullable|exists:purchase_invoice_items,id',
            'fixed_asset_id'           => 'required|exists:fixed_assets,id',
            'confirmation_date'        => 'required|date',
            'acquisition_cost'         => 'required|numeric|min:0',
            'salvage_value'            => 'nullable|numeric|min:0',
            'useful_life_months'       => 'required|integer|min:0',
            'depreciation_method'      => 'required|in:straight_line,declining_balance,none',
            'location'                 => 'nullable|string|max:255',
            'serial_number'            => 'nullable|string|max:255',
            'notes'                    => 'nullable|string',
        ], [
            'fixed_asset_id.required'      => 'Asset wajib dipilih.',
            'confirmation_date.required'   => 'Tanggal konfirmasi / perolehan wajib diisi.',
            'acquisition_cost.required'    => 'Harga perolehan wajib diisi.',
            'useful_life_months.required'  => 'Masa manfaat wajib diisi.',
            'depreciation_method.required' => 'Metode penyusutan wajib dipilih.',
        ]);

        app(AccountingPeriodService::class)->assertDateNotLocked($validated['confirmation_date']);

        return DB::transaction(function () use ($validated) {
            $invoiceId = null;
            $invoiceItemId = $validated['purchase_invoice_item_id'] ?? null;
            $fixedAssetId = (int) $validated['fixed_asset_id'];

            if ($invoiceItemId) {
                $alreadyConfirmed = AssetConfirmation::where('purchase_invoice_item_id', $invoiceItemId)
                    ->where('status', '!=', 'cancelled')
                    ->exists();

                if ($alreadyConfirmed) {
                    return back()
                        ->with('error', 'Item faktur pembelian tersebut sudah pernah dibuatkan Asset Confirmation.')
                        ->withInput();
                }

                $invItem = PurchaseInvoiceItem::with('purchaseInvoice')->findOrFail($invoiceItemId);
                if (!$invItem->fixed_asset_id) {
                    return back()
                        ->with('error', 'Item faktur pembelian yang dipilih bukan merupakan item Fixed Asset.')
                        ->withInput();
                }

                $invoiceId = $invItem->purchase_invoice_id;
                $fixedAssetId = (int) $invItem->fixed_asset_id;
            }

            $confirmation = AssetConfirmation::create([
                'confirmation_number'      => $this->generateNumber(),
                'purchase_invoice_id'      => $invoiceId,
                'purchase_invoice_item_id' => $invoiceItemId,
                'fixed_asset_id'           => $fixedAssetId,
                'confirmation_date'        => $validated['confirmation_date'],
                'acquisition_cost'         => $validated['acquisition_cost'],
                'salvage_value'            => $validated['salvage_value'] ?? 0,
                'useful_life_months'       => $validated['useful_life_months'],
                'depreciation_method'      => $validated['depreciation_method'],
                'location'                 => $validated['location'] ?? null,
                'serial_number'            => $validated['serial_number'] ?? null,
                'status'                   => 'draft',
                'notes'                    => $validated['notes'] ?? null,
                'created_by'               => Auth::id() ?? 1,
            ]);

            return redirect()->route('accounting.asset-confirmations.index')
                ->with('success', "Asset Confirmation {$confirmation->confirmation_number} berhasil dibuat (Draft).");
        });
    }

    public function show(AssetConfirmation $assetConfirmation): View
    {
        $assetConfirmation->load([
            'fixedAsset.category.account',
            'fixedAsset.category.accumulatedDepreciationAccount',
            'fixedAsset.category.depreciationExpenseAccount',
            'purchaseInvoice.purchaseOrder.supplier',
            'purchaseInvoiceItem',
            'depreciationSchedules.journalEntry.lines.chartOfAccount',
            'creator',
            'confirmer',
        ]);

        $generalJournal = null;
        if ($assetConfirmation->purchase_invoice_id) {
            $generalJournal = JournalEntry::with('lines.chartOfAccount')
                ->where('reference_type', PurchaseInvoice::class)
                ->where('reference_id', $assetConfirmation->purchase_invoice_id)
                ->first();
        } elseif ($assetConfirmation->fixedAsset?->journal_entry_id) {
            $generalJournal = JournalEntry::with('lines.chartOfAccount')
                ->find($assetConfirmation->fixedAsset->journal_entry_id);
        }

        return view('fixed-asset.t_asset-confirmations.show', compact('assetConfirmation', 'generalJournal'));
    }

    public function edit(AssetConfirmation $assetConfirmation): View|RedirectResponse
    {
        if (!$assetConfirmation->isDraft()) {
            return redirect()->route('accounting.asset-confirmations.show', $assetConfirmation)
                ->with('error', 'Hanya Asset Confirmation berstatus Draft yang dapat diedit.');
        }

        $assetConfirmation->load(['fixedAsset.category', 'purchaseInvoice']);

        $usedInvoiceItemIds = AssetConfirmation::whereNotNull('purchase_invoice_item_id')
            ->where('status', '!=', 'cancelled')
            ->where('id', '!=', $assetConfirmation->id)
            ->pluck('purchase_invoice_item_id')
            ->toArray();

        $availableInvoiceItems = PurchaseInvoiceItem::with([
            'purchaseInvoice.purchaseOrder.supplier',
            'fixedAsset.category',
        ])
            ->whereNotNull('fixed_asset_id')
            ->whereNotIn('id', $usedInvoiceItemIds)
            ->whereHas('purchaseInvoice', function ($q) {
                $q->whereIn('status', [
                    PurchaseInvoiceStatus::Unpaid->value,
                    PurchaseInvoiceStatus::Partial->value,
                    PurchaseInvoiceStatus::Paid->value,
                ]);
            })
            ->orderByDesc('id')
            ->get();

        $fixedAssets = FixedAsset::with('category')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('fixed-asset.t_asset-confirmations.edit', compact(
            'assetConfirmation',
            'availableInvoiceItems',
            'fixedAssets'
        ));
    }

    public function update(Request $request, AssetConfirmation $assetConfirmation): RedirectResponse
    {
        if (!$assetConfirmation->isDraft()) {
            return redirect()->route('accounting.asset-confirmations.show', $assetConfirmation)
                ->with('error', 'Hanya Asset Confirmation berstatus Draft yang dapat diedit.');
        }

        $validated = $request->validate([
            'purchase_invoice_item_id' => 'nullable|exists:purchase_invoice_items,id',
            'fixed_asset_id'           => 'required|exists:fixed_assets,id',
            'confirmation_date'        => 'required|date',
            'acquisition_cost'         => 'required|numeric|min:0',
            'salvage_value'            => 'nullable|numeric|min:0',
            'useful_life_months'       => 'required|integer|min:0',
            'depreciation_method'      => 'required|in:straight_line,declining_balance,none',
            'location'                 => 'nullable|string|max:255',
            'serial_number'            => 'nullable|string|max:255',
            'notes'                    => 'nullable|string',
        ], [
            'fixed_asset_id.required'      => 'Asset wajib dipilih.',
            'confirmation_date.required'   => 'Tanggal konfirmasi / perolehan wajib diisi.',
            'acquisition_cost.required'    => 'Harga perolehan wajib diisi.',
            'useful_life_months.required'  => 'Masa manfaat wajib diisi.',
            'depreciation_method.required' => 'Metode penyusutan wajib dipilih.',
        ]);

        return DB::transaction(function () use ($validated, $assetConfirmation) {
            $invoiceId = null;
            $invoiceItemId = $validated['purchase_invoice_item_id'] ?? null;
            $fixedAssetId = (int) $validated['fixed_asset_id'];

            if ($invoiceItemId) {
                $alreadyConfirmed = AssetConfirmation::where('purchase_invoice_item_id', $invoiceItemId)
                    ->where('status', '!=', 'cancelled')
                    ->where('id', '!=', $assetConfirmation->id)
                    ->exists();

                if ($alreadyConfirmed) {
                    return back()
                        ->with('error', 'Item faktur pembelian tersebut sudah pernah dibuatkan Asset Confirmation.')
                        ->withInput();
                }

                $invItem = PurchaseInvoiceItem::with('purchaseInvoice')->findOrFail($invoiceItemId);
                $invoiceId = $invItem->purchase_invoice_id;
                $fixedAssetId = (int) $invItem->fixed_asset_id;
            }

            $assetConfirmation->update([
                'purchase_invoice_id'      => $invoiceId,
                'purchase_invoice_item_id' => $invoiceItemId,
                'fixed_asset_id'           => $fixedAssetId,
                'confirmation_date'        => $validated['confirmation_date'],
                'acquisition_cost'         => $validated['acquisition_cost'],
                'salvage_value'            => $validated['salvage_value'] ?? 0,
                'useful_life_months'       => $validated['useful_life_months'],
                'depreciation_method'      => $validated['depreciation_method'],
                'location'                 => $validated['location'] ?? null,
                'serial_number'            => $validated['serial_number'] ?? null,
                'notes'                    => $validated['notes'] ?? null,
            ]);

            return redirect()->route('accounting.asset-confirmations.show', $assetConfirmation)
                ->with('success', "Asset Confirmation {$assetConfirmation->confirmation_number} berhasil diperbarui.");
        });
    }

    public function confirm(AssetConfirmation $assetConfirmation): RedirectResponse
    {
        if (!$assetConfirmation->isDraft()) {
            return redirect()->route('accounting.asset-confirmations.show', $assetConfirmation)
                ->with('error', 'Hanya Asset Confirmation berstatus Draft yang dapat dikonfirmasi.');
        }

        try {
            return DB::transaction(function () use ($assetConfirmation) {
                app(AccountingPeriodService::class)->assertDateNotLocked($assetConfirmation->confirmation_date);

                $assetConfirmation->update([
                    'status'       => 'confirmed',
                    'confirmed_by' => Auth::id() ?? 1,
                    'confirmed_at' => now(),
                ]);

                $fixedAsset = $assetConfirmation->fixedAsset;
                if ($fixedAsset) {
                    $fixedAsset->update([
                        'acquisition_type'    => 'purchase',
                        'purchase_date'       => $assetConfirmation->confirmation_date,
                        'purchase_cost'       => $assetConfirmation->acquisition_cost,
                        'salvage_value'       => $assetConfirmation->salvage_value,
                        'useful_life_months'  => $assetConfirmation->useful_life_months,
                        'depreciation_method' => $assetConfirmation->depreciation_method,
                        'location'            => $assetConfirmation->location ?: $fixedAsset->location,
                        'serial_number'       => $assetConfirmation->serial_number ?: $fixedAsset->serial_number,
                        'status'              => 'active',
                    ]);
                }

                $this->generateDepreciationSchedule($assetConfirmation);

                return redirect()->route('accounting.asset-confirmations.index')
                    ->with('success', "Asset Confirmation {$assetConfirmation->confirmation_number} berhasil dikonfirmasi dan jadwal penyusutan telah dibuat.");
            });
        } catch (\App\Exceptions\PeriodClosedException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function postDepreciation(AssetDepreciationSchedule $schedule, JournalService $journalService): RedirectResponse
    {
        if (!$schedule->isPending()) {
            return back()->with('error', 'Jadwal penyusutan ini sudah diposting atau dihentikan.');
        }

        $hasEarlierPending = AssetDepreciationSchedule::where('asset_confirmation_id', $schedule->asset_confirmation_id)
            ->where('period_number', '<', $schedule->period_number)
            ->where('status', 'pending')
            ->exists();

        if ($hasEarlierPending) {
            return back()->with('error', 'Harap posting jadwal penyusutan bulan sebelumnya terlebih dahulu secara berurutan.');
        }

        try {
            DB::transaction(function () use ($schedule, $journalService) {
                $entry = $journalService->createFromAssetDepreciation($schedule);

                $schedule->update([
                    'status'           => 'posted',
                    'journal_entry_id' => $entry->id,
                    'posted_by'        => Auth::id() ?? 1,
                    'posted_at'        => now(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Jurnal penyusutan bulan ke-{$schedule->period_number} berhasil diposting.");
    }

    private function generateDepreciationSchedule(AssetConfirmation $confirmation): void
    {
        $confirmation->depreciationSchedules()->delete();

        $months = (int) $confirmation->useful_life_months;
        $cost = (float) $confirmation->acquisition_cost;
        $salvage = min($cost, max(0, (float) $confirmation->salvage_value));
        $method = $confirmation->depreciation_method;

        if ($method === 'none' || $months <= 0 || $cost <= $salvage) {
            return;
        }

        $startDate = $confirmation->confirmation_date;
        $currentBookValue = $cost;
        $accumulated = 0.0;
        $depreciableAmount = $cost - $salvage;

        $baseStraightLine = round($depreciableAmount / $months, 2);
        $ddbMonthlyRate = 2 / $months;

        for ($i = 1; $i <= $months; $i++) {
            $bookBefore = round($currentBookValue, 2);

            if ($i === $months) {
                $expense = max(0, round($bookBefore - $salvage, 2));
            } elseif ($method === 'declining_balance') {
                $raw = round($bookBefore * $ddbMonthlyRate, 2);
                $maxAllowed = max(0, round($bookBefore - $salvage, 2));
                $expense = min($raw, $maxAllowed);
            } else {
                $maxAllowed = max(0, round($bookBefore - $salvage, 2));
                $expense = min($baseStraightLine, $maxAllowed);
            }

            $accumulated = round($accumulated + $expense, 2);
            $bookAfter = max($salvage, round($bookBefore - $expense, 2));
            $currentBookValue = $bookAfter;

            AssetDepreciationSchedule::create([
                'asset_confirmation_id'    => $confirmation->id,
                'fixed_asset_id'           => $confirmation->fixed_asset_id,
                'period_number'            => $i,
                'depreciation_date'        => $startDate->copy()->addMonthsNoOverflow($i),
                'book_value_before'        => $bookBefore,
                'depreciation_expense'     => $expense,
                'accumulated_depreciation' => $accumulated,
                'book_value_after'         => $bookAfter,
                'status'                   => 'pending',
            ]);
        }
    }

    public function destroy(AssetConfirmation $assetConfirmation): RedirectResponse
    {
        if (!$assetConfirmation->isDraft()) {
            return redirect()->route('accounting.asset-confirmations.show', $assetConfirmation)
                ->with('error', 'Hanya Asset Confirmation berstatus Draft yang dapat dihapus.');
        }

        $number = $assetConfirmation->confirmation_number;
        $assetConfirmation->delete();

        return redirect()->route('accounting.asset-confirmations.index')
            ->with('success', "Asset Confirmation {$number} berhasil dihapus.");
    }

    private function generateNumber(): string
    {
        $prefix = 'AC-' . date('Ym') . '-';
        $last = AssetConfirmation::where('confirmation_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $next = $last ? ((int) substr($last->confirmation_number, -4) + 1) : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
