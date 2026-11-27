<?php

namespace App\Http\Controllers\Inventory;

use App\Exceptions\PeriodClosedException;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\Warehouse;
use App\Services\AccountingPeriodService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

use App\Traits\HasListFilters;
use App\Traits\GeneratesDocumentNumber;

class StockOpnameController extends Controller
{
    use HasListFilters, GeneratesDocumentNumber;

    public function __construct(
        private StockService $stockService,
        private \App\Services\JournalService $journalService
    ) {}

    public function index(Request $request): View
    {
        $query = StockOpname::with(['warehouse', 'user']);

        $query = $this->applySearch($query, $request, ['opname_number', 'warehouse.name', 'notes']);
        $query = $this->applyFilter($query, $request, 'status');
        $query = $this->applyFilter($query, $request, 'warehouse_id');
        $query = $this->applyDateRange($query, $request, 'opname_date');
        $query = $this->applySort($query, $request, ['opname_number', 'opname_date', 'status', 'created_at'], 'opname_date', 'desc');

        $perPage = (int) $request->get('per_page', 10);
        $opnames    = $query->paginate($perPage)->withQueryString();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        return view('inventory.opname.index', compact('opnames', 'warehouses'));
    }

    public function create(Request $request): View
    {
        $selectedWarehouseId = $request->query('warehouse_id');
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        $products = collect();
        if ($selectedWarehouseId) {
            $products = Product::where('is_active', true)->orderBy('name')->get()->map(function ($p) use ($selectedWarehouseId) {
                $p->system_qty = $this->stockService->getCurrentStock($p->id, $selectedWarehouseId);
                return $p;
            });
        }

        return view('inventory.opname.create', compact('warehouses', 'selectedWarehouseId', 'products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'warehouse_id'              => 'required|exists:warehouses,id',
            'opname_date'               => 'required|date',
            'notes'                     => 'nullable|string',
            'items'                     => 'required|array|min:1',
            'items.*.product_id'        => 'required|exists:products,id',
            'items.*.system_qty'        => 'required|integer',
            'items.*.physical_qty'      => 'required|integer|min:0',
            'items.*.adjustment_reason' => 'nullable|in:lost,damaged_unrecorded,counting_error,found_extra,other',
            'items.*.adjustment_note'   => 'nullable|string',
        ], [
            'warehouse_id.required'        => 'Gudang wajib dipilih.',
            'opname_date.required'         => 'Tanggal opname wajib diisi.',
            'items.required'               => 'Minimal harus ada 1 produk untuk di-opname.',
            'items.min'                    => 'Minimal harus ada 1 produk untuk di-opname.',
            'items.*.physical_qty.required'=> 'Stok fisik wajib diisi.',
            'items.*.physical_qty.min'     => 'Stok fisik minimal 0.',
        ]);

        $validator->after(function ($validator) use ($request) {
            foreach ($request->input('items', []) as $idx => $item) {
                $sys  = (int) ($item['system_qty'] ?? 0);
                $phys = (int) ($item['physical_qty'] ?? 0);
                if ($sys !== $phys && empty($item['adjustment_reason'])) {
                    $validator->errors()->add("items.{$idx}.adjustment_reason", "Alasan penyesuaian wajib dipilih untuk produk yang memiliki selisih stok.");
                }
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
                'opname_number' => $opnameNumber,
                'warehouse_id'  => $request->warehouse_id,
                'user_id'       => Auth::id(),
                'status'        => 'draft',
                'opname_date'   => $request->opname_date,
                'notes'         => $request->notes,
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
            ->with('success', 'Draft Stock Opname berhasil disimpan.');
    }

    public function show(StockOpname $opname): View
    {
        $opname->load(['warehouse', 'user', 'items.product']);

        return view('inventory.opname.show', compact('opname'));
    }

    public function complete(StockOpname $opname): RedirectResponse
    {
        try {
            app(AccountingPeriodService::class)->assertDateNotLocked($opname->opname_date);
        } catch (PeriodClosedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return DB::transaction(function () use ($opname) {
            $opname = StockOpname::with(['items.product'])->lockForUpdate()->findOrFail($opname->id);
            abort_if($opname->status === 'completed', 403, 'Stock Opname sudah diselesaikan.');

            foreach ($opname->items as $item) {
                if ($item->difference != 0) {
                    $this->stockService->recordMovement([
                        'product_id'     => $item->product_id,
                        'warehouse_id'   => $opname->warehouse_id,
                        'type'           => 'adjustment',
                        'quantity'       => $item->difference,
                        'unit_cost'      => $item->product->purchase_price,
                        'reference_type' => StockOpname::class,
                        'reference_id'   => $opname->id,
                        'movement_date'  => now()->toDateString(),
                        'notes'          => "Penyesuaian Stock Opname #{$opname->opname_number} (Selisih: {$item->difference})",
                        'user_id'        => Auth::id(),
                    ]);

                    if ($item->difference > 0) {
                        $this->stockService->allocateStockToPendingDemands($item->product_id, $opname->warehouse_id);
                    }
                }
            }

            $opname->update(['status' => 'completed']);

            // Auto Journal Posting pada level dokumen Stock Opname
            $this->journalService->createFromStockOpname($opname);

            return back()->with('success', 'Stock Opname telah diselesaikan, penyesuaian stok dan jurnal penyesuaian otomatis dibuat.');
        });
    }

    private function generateNumber(): string
    {
        return $this->generateDocumentNumber(StockOpname::class, 'opname_number', 'SOP');
    }
}
