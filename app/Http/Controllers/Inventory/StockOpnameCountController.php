<?php

namespace App\Http\Controllers\Inventory;

use App\Exceptions\PeriodClosedException;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockOpnameCount;
use App\Models\StockOpnameCountItem;
use App\Models\Warehouse;
use App\Services\AccountingPeriodService;
use App\Services\ApprovalService;
use App\Services\StockService;
use App\Traits\ExportsPdfDocument;
use App\Traits\GeneratesDocumentNumber;
use App\Traits\HasListFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StockOpnameCountController extends Controller
{
    use HasListFilters, GeneratesDocumentNumber, ExportsPdfDocument;

    public function __construct(
        private StockService $stockService,
        private ApprovalService $approvalService
    ) {}

    public function index(Request $request): View
    {
        $query = StockOpnameCount::with(['warehouse', 'user']);

        $query = $this->applySearch($query, $request, ['opname_number', 'warehouse.name', 'notes']);
        $query = $this->applyFilter($query, $request, 'status');
        $query = $this->applyFilter($query, $request, 'warehouse_id');
        $query = $this->applyDateRange($query, $request, 'opname_date');
        $query = $this->applySort($query, $request, ['opname_number', 'opname_date', 'status', 'created_at'], 'opname_date', 'desc');

        $perPage = (int) $request->get('per_page', 10);
        $opnames = $query->paginate($perPage)->withQueryString();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        return view('inventory.t_stock-opnames.index', compact('opnames', 'warehouses'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $usedWarehouseIds = StockOpnameCount::where('status', '!=', 'rejected')
            ->pluck('warehouse_id')
            ->unique()
            ->toArray();
        $selectedWarehouseId = $request->query('warehouse_id');

        if ($selectedWarehouseId && in_array((int) $selectedWarehouseId, array_map('intval', $usedWarehouseIds), true)) {
            return redirect()->route('inventory.stock-opnames.create')
                ->with('error', 'Gudang yang dipilih sudah melakukan Stock Opname dan tidak dapat membuat Stock Opname lagi di gudang yang sama.');
        }

        $warehouses = Warehouse::where('is_active', true)
            ->whereNotIn('id', $usedWarehouseIds)
            ->orderBy('name')
            ->get();

        $products = collect();
        if ($selectedWarehouseId) {
            $products = Product::where('is_active', true)
                ->orderBy('name')
                ->get();
        }

        return view('inventory.t_stock-opnames.create', compact('warehouses', 'selectedWarehouseId', 'products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'warehouse_id'         => [
                'required',
                'exists:warehouses,id',
                Rule::unique('stock_opname_counts', 'warehouse_id')->where(fn ($q) => $q->where('status', '!=', 'rejected')),
            ],
            'opname_date'          => 'required|date',
            'notes'                => 'nullable|string',
            'items'                => 'required|array|min:1',
            'items.*.product_id'   => 'required|exists:products,id|distinct',
            'items.*.physical_qty' => 'required|integer|min:0',
            'items.*.notes'        => 'nullable|string',
        ], [
            'warehouse_id.required'         => 'Gudang wajib dipilih.',
            'warehouse_id.unique'           => 'Gudang ini sudah melakukan Stock Opname dan tidak dapat membuat Stock Opname lagi di gudang yang sama.',
            'opname_date.required'          => 'Tanggal opname wajib diisi.',
            'items.required'                => 'Minimal harus ada 1 detail produk untuk didaftarkan.',
            'items.min'                     => 'Minimal harus ada 1 detail produk untuk didaftarkan.',
            'items.*.product_id.required'   => 'Produk wajib dipilih.',
            'items.*.product_id.distinct'   => 'Produk yang sama tidak boleh dipilih lebih dari sekali.',
            'items.*.physical_qty.required' => 'Stok fisik wajib diisi.',
            'items.*.physical_qty.min'      => 'Stok fisik minimal 0.',
        ]);

        $validator->validate();

        try {
            app(AccountingPeriodService::class)->assertDateNotLocked($request->opname_date);
        } catch (PeriodClosedException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        DB::transaction(function () use ($request) {
            $opname = StockOpnameCount::create([
                'opname_number' => $this->generateDocumentNumber(StockOpnameCount::class, 'opname_number', 'OPN'),
                'warehouse_id'  => $request->warehouse_id,
                'user_id'       => Auth::id(),
                'status'        => 'draft',
                'opname_date'   => $request->opname_date,
                'notes'         => $request->notes,
            ]);

            foreach ($request->items as $item) {
                $systemQty = $this->stockService->getCurrentStock((int) $item['product_id'], (int) $request->warehouse_id);
                $physicalQty = (int) $item['physical_qty'];

                StockOpnameCountItem::create([
                    'stock_opname_count_id' => $opname->id,
                    'product_id'            => $item['product_id'],
                    'system_qty'            => $systemQty,
                    'physical_qty'          => $physicalQty,
                    'difference'            => $physicalQty - $systemQty,
                    'notes'                 => $item['notes'] ?? null,
                ]);
            }
        });

        return redirect()->route('inventory.stock-opnames.index')
            ->with('success', 'Draft Stock Opname berhasil disimpan.');
    }

    public function show(StockOpnameCount $stockOpname): View
    {
        $stockOpname->load(['warehouse', 'user', 'confirmer', 'items.product']);

        return view('inventory.t_stock-opnames.show', compact('stockOpname'));
    }

    public function edit(StockOpnameCount $stockOpname): View|RedirectResponse
    {
        if (!$stockOpname->canEdit()) {
            return redirect()->route('inventory.stock-opnames.show', $stockOpname)
                ->with('error', 'Hanya Stock Opname berstatus Draft atau Perlu Revisi yang dapat diedit.');
        }

        $stockOpname->load(['warehouse', 'items.product']);
        $products = Product::where('is_active', true)->orderBy('name')->get();

        return view('inventory.t_stock-opnames.edit', compact('stockOpname', 'products'));
    }

    public function update(Request $request, StockOpnameCount $stockOpname): RedirectResponse
    {
        if (!$stockOpname->canEdit()) {
            return redirect()->route('inventory.stock-opnames.show', $stockOpname)
                ->with('error', 'Hanya Stock Opname berstatus Draft atau Perlu Revisi yang dapat diedit.');
        }

        $validator = Validator::make($request->all(), [
            'opname_date'          => 'required|date',
            'notes'                => 'nullable|string',
            'items'                => 'required|array|min:1',
            'items.*.product_id'   => 'required|exists:products,id|distinct',
            'items.*.physical_qty' => 'required|integer|min:0',
            'items.*.notes'        => 'nullable|string',
        ], [
            'opname_date.required'          => 'Tanggal opname wajib diisi.',
            'items.required'                => 'Minimal harus ada 1 detail produk untuk didaftarkan.',
            'items.min'                     => 'Minimal harus ada 1 detail produk untuk didaftarkan.',
            'items.*.product_id.required'   => 'Produk wajib dipilih.',
            'items.*.product_id.distinct'   => 'Produk yang sama tidak boleh dipilih lebih dari sekali.',
            'items.*.physical_qty.required' => 'Stok fisik wajib diisi.',
            'items.*.physical_qty.min'      => 'Stok fisik minimal 0.',
        ]);

        $validator->validate();

        try {
            app(AccountingPeriodService::class)->assertDateNotLocked($request->opname_date);
        } catch (PeriodClosedException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        DB::transaction(function () use ($request, $stockOpname) {
            $stockOpname->update([
                'opname_date' => $request->opname_date,
                'notes'       => $request->notes,
            ]);

            $stockOpname->items()->delete();

            foreach ($request->items as $item) {
                $systemQty = $this->stockService->getCurrentStock((int) $item['product_id'], (int) $stockOpname->warehouse_id);
                $physicalQty = (int) $item['physical_qty'];

                StockOpnameCountItem::create([
                    'stock_opname_count_id' => $stockOpname->id,
                    'product_id'            => $item['product_id'],
                    'system_qty'            => $systemQty,
                    'physical_qty'          => $physicalQty,
                    'difference'            => $physicalQty - $systemQty,
                    'notes'                 => $item['notes'] ?? null,
                ]);
            }
        });

        return redirect()->route('inventory.stock-opnames.show', $stockOpname)
            ->with('success', "Draft Stock Opname {$stockOpname->opname_number} berhasil diperbarui.");
    }

    public function confirm(StockOpnameCount $stockOpname): RedirectResponse
    {
        if (!$stockOpname->canSubmitApproval()) {
            return back()->with('error', 'Stock Opname tidak dalam status yang dapat diajukan approval.');
        }

        try {
            app(AccountingPeriodService::class)->assertDateNotLocked($stockOpname->opname_date);
        } catch (PeriodClosedException $e) {
            return back()->with('error', $e->getMessage());
        }

        DB::transaction(function () use ($stockOpname) {
            $stockOpname->update([
                'status'           => 'waiting_approval',
                'rejection_reason' => null,
            ]);

            $this->approvalService->request(
                StockOpnameCount::class,
                $stockOpname->id,
                0,
                "Pengajuan Stock Opname #{$stockOpname->opname_number}"
            );
        });

        return redirect()->route('inventory.stock-opnames.index')
            ->with('success', "Pengajuan approval Stock Opname {$stockOpname->opname_number} berhasil dikirim ke Menu Approval.");
    }

    /**
     * Dipanggil oleh ApprovalController saat approver menyetujui Stock Opname.
     */
    public function processApproval(StockOpnameCount $stockOpname, ?int $approverId = null): void
    {
        DB::transaction(function () use ($stockOpname, $approverId) {
            $stockOpname = StockOpnameCount::with(['items.product'])->lockForUpdate()->findOrFail($stockOpname->id);
            if ($stockOpname->isConfirmed()) {
                return;
            }

            foreach ($stockOpname->items as $item) {
                if ($item->physical_qty > 0) {
                    $movingAvg = $this->stockService->getMovingAverageCost($item->product_id, $stockOpname->warehouse_id);
                    $this->stockService->recordMovement([
                        'product_id'     => $item->product_id,
                        'warehouse_id'   => $stockOpname->warehouse_id,
                        'type'           => 'opening_balance',
                        'quantity'       => $item->physical_qty,
                        'unit_cost'      => $movingAvg,
                        'reference_type' => StockOpnameCount::class,
                        'reference_id'   => $stockOpname->id,
                        'movement_date'  => $stockOpname->opname_date?->toDateString() ?? now()->toDateString(),
                        'notes'          => "Pengadaan / Stock Opname #{$stockOpname->opname_number}",
                        'user_id'        => $approverId ?? Auth::id(),
                    ]);

                    $this->stockService->allocateStockToPendingDemands($item->product_id, $stockOpname->warehouse_id);
                }
            }

            $stockOpname->update([
                'status'       => 'confirmed',
                'confirmed_by' => $approverId ?? Auth::id(),
                'confirmed_at' => now(),
            ]);
        });
    }

    public function destroy(StockOpnameCount $stockOpname): RedirectResponse
    {
        if (!$stockOpname->canEdit()) {
            return back()->with('error', 'Hanya Stock Opname berstatus Draft atau Perlu Revisi yang dapat dihapus.');
        }

        $number = $stockOpname->opname_number;
        $stockOpname->delete();

        return redirect()->route('inventory.stock-opnames.index')
            ->with('success', "Draft Stock Opname {$number} berhasil dihapus.");
    }

    public function exportPdf(StockOpnameCount $stockOpname)
    {
        $stockOpname->load(['warehouse', 'user', 'confirmer', 'items.product']);

        return $this->streamPdf('pdf.stock-opname', compact('stockOpname'), $stockOpname->opname_number);
    }
}
