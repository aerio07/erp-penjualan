<?php

namespace App\Http\Controllers\Inventory;

use App\Exceptions\PeriodClosedException;
use App\Http\Controllers\Controller;
use App\Models\AppInterface;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockOpnameCount;
use App\Models\StockOpnameItem;
use App\Models\Warehouse;
use App\Services\AccountingPeriodService;
use App\Services\JournalService;
use App\Services\StockService;
use App\Traits\GeneratesDocumentNumber;
use App\Traits\HasListFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class StockOpnameController extends Controller
{
    use HasListFilters, GeneratesDocumentNumber;

    public function __construct(
        private StockService $stockService,
        private JournalService $journalService,
        private \App\Services\ApprovalService $approvalService
    ) {}

    public function index(Request $request): View
    {
        $query = StockOpname::with(['warehouse', 'user', 'stockOpnameCount', 'adjustmentAccount']);

        $query = $this->applySearch($query, $request, ['opname_number', 'warehouse.name', 'notes']);
        $query = $this->applyFilter($query, $request, 'status');
        $query = $this->applyFilter($query, $request, 'warehouse_id');
        $query = $this->applyDateRange($query, $request, 'opname_date');
        $query = $this->applySort($query, $request, ['opname_number', 'opname_date', 'status', 'created_at'], 'opname_date', 'desc');

        $perPage = (int) $request->get('per_page', 10);
        $opnames    = $query->paginate($perPage)->withQueryString();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        return view('inventory.t_opname.index', compact('opnames', 'warehouses'));
    }

    public function create(Request $request): View
    {
        $selectedWarehouseId = $request->query('warehouse_id');
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        $adjustmentAccounts = $this->getAdjustmentAccounts();
        $inventoryAccount = $this->getInventoryAccount();

        $missingInterfaces = [];
        if (!$inventoryAccount) {
            $missingInterfaces[] = 'var_persediaan';
        }
        if ($adjustmentAccounts->isEmpty()) {
            $missingInterfaces[] = 'var_adjustment_stock';
        }

        $products = collect();
        if ($selectedWarehouseId) {
            $products = Product::where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(function ($p) use ($selectedWarehouseId) {
                    $p->system_qty = $this->stockService->getCurrentStock($p->id, $selectedWarehouseId);
                    return $p;
                });
        }

        return view('inventory.t_opname.create', compact(
            'warehouses',
            'selectedWarehouseId',
            'products',
            'adjustmentAccounts',
            'missingInterfaces'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $inventoryAccount = $this->getInventoryAccount();
        if (!$inventoryAccount) {
            return back()->with('error', 'CoA Persediaan (var_persediaan) belum didaftarkan di Interface Akuntansi.')->withInput();
        }

        $adjustmentAccounts = $this->getAdjustmentAccounts();
        if ($adjustmentAccounts->isEmpty()) {
            return back()->with('error', 'CoA Stock Adjustment (var_adjustment_stock) belum didaftarkan di Interface Akuntansi.')->withInput();
        }

        $validator = Validator::make($request->all(), [
            'warehouse_id'              => 'required|exists:warehouses,id',
            'stock_opname_count_id'     => 'nullable|exists:stock_opname_counts,id',
            'adjustment_account_id'     => 'required|exists:chart_of_accounts,id',
            'opname_date'               => 'required|date',
            'notes'                     => 'nullable|string',
            'items'                     => 'required|array|min:1',
            'items.*.product_id'        => 'required|exists:products,id|distinct',
            'items.*.system_qty'        => 'required|integer',
            'items.*.physical_qty'      => 'required|integer|min:0',
            'items.*.adjustment_reason' => 'nullable|in:lost,damaged_unrecorded,counting_error,found_extra,other',
            'items.*.adjustment_note'   => 'nullable|string',
        ], [
            'warehouse_id.required'          => 'Gudang wajib dipilih.',
            'adjustment_account_id.required' => 'Akun Stock Adjustment (CoA) wajib dipilih.',
            'opname_date.required'           => 'Tanggal adjustment wajib diisi.',
            'items.required'                 => 'Minimal harus ada 1 produk untuk di-adjust.',
            'items.min'                      => 'Minimal harus ada 1 produk untuk di-adjust.',
            'items.*.physical_qty.required'  => 'Stok fisik wajib diisi.',
            'items.*.physical_qty.min'       => 'Stok fisik minimal 0.',
        ]);

        $validator->after(function ($validator) use ($request) {
            $hasDeficit = false;
            $hasSurplus = false;

            foreach ($request->input('items', []) as $idx => $item) {
                $sys  = (int) ($item['system_qty'] ?? 0);
                $phys = (int) ($item['physical_qty'] ?? 0);
                if ($phys < $sys) {
                    $hasDeficit = true;
                } elseif ($phys > $sys) {
                    $hasSurplus = true;
                }
            }

            if ($hasDeficit && $hasSurplus) {
                $validator->errors()->add(
                    'mixed_adjustment',
                    'Tidak dapat menggabungkan selisih Minus (Defisit) dan Plus (Surplus) dalam satu dokumen Stock Adjustment. Silakan buat 2 dokumen terpisah: 1 dokumen untuk selisih minus dan 1 dokumen untuk selisih plus.'
                );
            }
        });

        $validator->validate();

        try {
            app(AccountingPeriodService::class)->assertDateNotLocked($request->opname_date);
        } catch (PeriodClosedException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        DB::transaction(function () use ($request) {
            $opnameNumber = $this->generateNumber();

            $opname = StockOpname::create([
                'opname_number'         => $opnameNumber,
                'warehouse_id'          => $request->warehouse_id,
                'stock_opname_count_id' => $request->stock_opname_count_id ?: null,
                'adjustment_account_id' => $request->adjustment_account_id,
                'user_id'               => Auth::id(),
                'status'                => 'draft',
                'opname_date'           => $request->opname_date,
                'notes'                 => $request->notes,
            ]);

            foreach ($request->items as $item) {
                $systemQty   = (int) $item['system_qty'];
                $physicalQty = (int) $item['physical_qty'];
                $difference  = $physicalQty - $systemQty;

                StockOpnameItem::create([
                    'stock_opname_id'   => $opname->id,
                    'product_id'        => $item['product_id'],
                    'system_qty'        => $systemQty,
                    'physical_qty'      => $physicalQty,
                    'difference'        => $difference,
                    'adjustment_reason' => $difference !== 0 ? ($item['adjustment_reason'] ?? null) : null,
                    'adjustment_note'   => $difference !== 0 ? ($item['adjustment_note'] ?? null) : null,
                    'notes'             => $item['notes'] ?? null,
                ]);
            }
        });

        return redirect()->route('inventory.opname.index')
            ->with('success', 'Draft Stock Adjustment berhasil disimpan.');
    }

    public function show(StockOpname $opname): View
    {
        $opname->load(['warehouse', 'user', 'stockOpnameCount', 'adjustmentAccount', 'items.product']);

        $journal = JournalEntry::with('lines.chartOfAccount')
            ->where('reference_type', StockOpname::class)
            ->where('reference_id', $opname->id)
            ->first();

        return view('inventory.t_opname.show', compact('opname', 'journal'));
    }

    public function complete(StockOpname $opname): RedirectResponse
    {
        try {
            app(AccountingPeriodService::class)->assertDateNotLocked($opname->opname_date);
        } catch (PeriodClosedException $e) {
            return back()->with('error', $e->getMessage());
        }

        if (!$opname->adjustment_account_id) {
            $fallbackId = $this->getAdjustmentAccounts()->first()?->id;
            if (!$fallbackId) {
                return back()->with('error', 'Akun Stock Adjustment (var_adjustment_stock) belum didaftarkan di Interface Akuntansi.');
            }
            $opname->update(['adjustment_account_id' => $fallbackId]);
        }

        return DB::transaction(function () use ($opname) {
            $opname = StockOpname::lockForUpdate()->findOrFail($opname->id);
            abort_if($opname->status === 'completed', 403, 'Stock Adjustment sudah diselesaikan.');
            if ($opname->status === 'waiting_approval') {
                return back()->with('error', 'Stock Adjustment ini sedang menunggu approval.');
            }

            $opname->update(['status' => 'waiting_approval']);
            $this->approvalService->request(
                StockOpname::class,
                $opname->id,
                0,
                'Pengajuan Stock Adjustment #' . $opname->opname_number
            );

            return redirect()->route('inventory.opname.show', $opname)
                ->with('success', 'Stock Adjustment berhasil diajukan untuk approval.');
        });
    }

    public function processApproval(StockOpname $opname, int $approverId): void
    {
        $opname = StockOpname::with(['items.product', 'adjustmentAccount'])->lockForUpdate()->findOrFail($opname->id);
        if ($opname->status === 'completed') {
            return;
        }

        foreach ($opname->items as $item) {
            if ($item->difference != 0) {
                $movingAvg = $this->stockService->getMovingAverageCost($item->product_id, $opname->warehouse_id);
                $this->stockService->recordMovement([
                    'product_id'     => $item->product_id,
                    'warehouse_id'   => $opname->warehouse_id,
                    'type'           => 'adjustment',
                    'quantity'       => $item->difference,
                    'unit_cost'      => $movingAvg,
                    'reference_type' => StockOpname::class,
                    'reference_id'   => $opname->id,
                    'movement_date'  => $opname->opname_date?->toDateString() ?? now()->toDateString(),
                    'notes'          => "Penyesuaian Stock Adjustment #{$opname->opname_number} (Selisih: {$item->difference})",
                    'user_id'        => $approverId,
                ]);

                if ($item->difference > 0) {
                    $this->stockService->allocateStockToPendingDemands($item->product_id, $opname->warehouse_id);
                }
            }
        }

        $opname->update(['status' => 'completed']);
        $this->journalService->createFromStockOpname($opname);
    }

    private function getInventoryAccount(): ?\App\Models\ChartOfAccount
    {
        return $this->getInterfaceAccounts(['var_persediaan'], preserveOrder: true)->first();
    }

    private function getAdjustmentAccounts(): Collection
    {
        return $this->getInterfaceAccounts([
            'var_adjustment_stock',
            'var_stock_adjustment',
            'var_akun_stock_adjustment',
            'var_penyesuaian_stok',
        ]);
    }

    private function getInterfaceAccounts(array $lowerNames, bool $preserveOrder = false): Collection
    {
        $interfaces = AppInterface::where('status', true)
            ->whereHas('interfaceVariable', function ($q) use ($lowerNames) {
                $q->where('status', true)
                    ->where(function ($sub) use ($lowerNames) {
                        $sub->whereIn(DB::raw('LOWER(value1)'), $lowerNames)
                            ->orWhereIn(DB::raw('LOWER(code)'), $lowerNames);
                    });
            })
            ->with(['details' => function ($q) {
                $q->where('status', true)->orderBy('id')->with('chartOfAccount');
            }])
            ->get();

        $accounts = $interfaces
            ->flatMap(fn ($iface) => $iface->details->map(fn ($d) => $d->chartOfAccount))
            ->filter(fn ($coa) => $coa && $coa->is_active)
            ->unique('id');

        return $preserveOrder
            ? $accounts->values()
            : $accounts->sortBy('code')->values();
    }

    private function generateNumber(): string
    {
        return $this->generateDocumentNumber(StockOpname::class, 'opname_number', 'ADJ');
    }
}
