<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\GoodsReceipt;
use App\Models\Product;
use App\Models\PurchaseReturn;
use App\Models\SalesReturn;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\UnitBusiness;
use App\Models\Warehouse;
use App\Models\WarehouseTransfer;
use App\Services\StockService;
use App\Traits\ExportsPdfDocument;
use App\Traits\HasListFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    use HasListFilters, ExportsPdfDocument;

    public function __construct(private StockService $stockService) {}

    public function summary(Request $request): View
    {
        $data = $this->buildStockRecapData($request);

        return view('inventory.stock-summary', $data);
    }

    public function summaryPdf(Request $request)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to')) {
            return redirect()->route('inventory.stock-summary')
                ->with('error', 'Silakan isi Tanggal Mulai dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->buildStockRecapData($request, true);
        $typeLabel = $data['reportType'] === 'detail' ? 'detail' : 'summary';
        $filename = "rekap-stock-{$typeLabel}-{$data['dateFrom']}-sd-{$data['dateTo']}.pdf";

        return $this->streamPdf('pdf.stock-summary', $data, $filename, 'a4', 'landscape');
    }

    public function summaryExcel(Request $request)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to')) {
            return redirect()->route('inventory.stock-summary')
                ->with('error', 'Silakan isi Tanggal Mulai dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->buildStockRecapData($request, true);
        $typeLabel = $data['reportType'] === 'detail' ? 'detail' : 'summary';
        $filename = "rekap-stock-{$typeLabel}-{$data['dateFrom']}-sd-{$data['dateTo']}.xls";

        $html = view('inventory.reports.stock-summary-excel', $data)->render();

        return response("\xEF\xBB\xBF" . $html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }

    /**
     * Bangun data Rekap Stock (Summary atau Detail) berdasarkan periode, gudang, dan item.
     */
    private function buildStockRecapData(Request $request, bool $forceLoad = false): array
    {
        $reportType  = in_array($request->query('report_type'), ['summary', 'detail'], true)
            ? $request->query('report_type')
            : 'summary';
        $dateFrom    = (string) $request->query('date_from', '');
        $dateTo      = (string) $request->query('date_to', '');
        $warehouseId = $request->query('warehouse_id') ? (int) $request->query('warehouse_id') : null;
        $productId   = $request->query('product_id') ? (int) $request->query('product_id') : null;
        $search      = trim((string) $request->query('q', ''));
        $hasViewed   = $forceLoad || ($request->boolean('view') && $dateFrom !== '' && $dateTo !== '');

        $warehouses  = Warehouse::where('is_active', true)->orderBy('name')->get();
        $products    = Product::where('is_active', true)->orderBy('name')->get();
        $companyName = UnitBusiness::where('status', true)->value('name') ?? config('app.name', 'Perusahaan');

        $selectedWarehouse = $warehouseId ? $warehouses->firstWhere('id', $warehouseId) : null;
        $selectedProduct   = $productId ? $products->firstWhere('id', $productId) : null;

        $summaryRows = collect();
        $detailRows  = collect();

        if (!$hasViewed) {
            return compact(
                'hasViewed',
                'reportType',
                'dateFrom',
                'dateTo',
                'warehouseId',
                'productId',
                'search',
                'warehouses',
                'products',
                'companyName',
                'selectedWarehouse',
                'selectedProduct',
                'summaryRows',
                'detailRows'
            );
        }

        $onHandTypes = ['in', 'return_in', 'transfer_in', 'opening_balance', 'out', 'return_out', 'transfer_out', 'adjustment'];

        $baseQuery = StockMovement::with(['product', 'warehouse', 'user'])
            ->whereIn('type', $onHandTypes)
            ->whereDate('movement_date', '<=', $dateTo)
            ->when($warehouseId, fn($q) => $q->where('warehouse_id', $warehouseId))
            ->when($productId, fn($q) => $q->where('product_id', $productId))
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('product', function ($pq) use ($search) {
                    $pq->where('name', 'like', "%{$search}%")
                       ->orWhere('sku', 'like', "%{$search}%");
                });
            });

        $allMovements = $baseQuery->orderBy('movement_date')->orderBy('id')->get();

        // Hitung Opening Balance per (warehouse_id, product_id) sebelum dateFrom
        $openings = [];
        foreach ($allMovements as $m) {
            if ($m->movement_date->toDateString() >= $dateFrom) {
                continue;
            }
            $key = $m->warehouse_id . '_' . $m->product_id;
            if (!isset($openings[$key])) {
                $openings[$key] = ['qty' => 0.0, 'value' => 0.0];
            }
            $isIn = $this->isInMovement($m);
            $qty = abs((float) $m->quantity);
            $val = $qty * (float) $m->unit_cost;

            $openings[$key]['qty']   += $isIn ? $qty : -$qty;
            $openings[$key]['value'] += $isIn ? $val : -$val;
        }

        $summaryRows = collect();
        $detailRows  = collect();

        if ($reportType === 'summary') {
            $summaryRows = $this->buildSummaryRows($allMovements, $openings, $dateFrom, $dateTo, $companyName);
        } else {
            $detailRows = $this->buildDetailRows($allMovements, $openings, $dateFrom, $dateTo, $companyName);
        }

        return compact(
            'hasViewed',
            'reportType',
            'dateFrom',
            'dateTo',
            'warehouseId',
            'productId',
            'search',
            'warehouses',
            'products',
            'companyName',
            'selectedWarehouse',
            'selectedProduct',
            'summaryRows',
            'detailRows'
        );
    }

    private function isInMovement(StockMovement $m): bool
    {
        return in_array($m->type, ['in', 'return_in', 'transfer_in', 'opening_balance'], true)
            || ($m->type === 'adjustment' && (float) $m->quantity > 0);
    }

    private function buildSummaryRows(
        Collection $allMovements,
        array $openings,
        string $dateFrom,
        string $dateTo,
        string $companyName
    ): Collection {
        $grouped = [];

        foreach ($allMovements as $m) {
            if (!$m->product || !$m->warehouse) {
                continue;
            }
            $key = $m->warehouse_id . '_' . $m->product_id;
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'company'              => $companyName,
                    'warehouse_code'       => $m->warehouse->code ?: $m->warehouse->name,
                    'warehouse_name'       => $m->warehouse->name,
                    'item_code'            => $m->product->sku,
                    'item_name'            => $m->product->name,
                    'unit'                 => $m->product->unit ?? 'pcs',
                    'opening_qty'          => $openings[$key]['qty'] ?? 0.0,
                    'opening_value'        => $openings[$key]['value'] ?? 0.0,
                    'purchase_receipt_qty' => 0.0, 'purchase_receipt_val' => 0.0,
                    'return_in_qty'        => 0.0, 'return_in_val'        => 0.0,
                    'transfer_in_qty'      => 0.0, 'transfer_in_val'      => 0.0,
                    'adjustment_in_qty'    => 0.0, 'adjustment_in_val'    => 0.0,
                    'opening_in_qty'       => 0.0, 'opening_in_val'       => 0.0,
                    'sales_issue_qty'      => 0.0, 'sales_issue_val'      => 0.0,
                    'purchase_return_qty'  => 0.0, 'purchase_return_val'  => 0.0,
                    'transfer_out_qty'     => 0.0, 'transfer_out_val'     => 0.0,
                    'adjustment_out_qty'   => 0.0, 'adjustment_out_val'   => 0.0,
                    'total_in_qty'         => 0.0, 'total_in_val'         => 0.0,
                    'total_out_qty'        => 0.0, 'total_out_val'        => 0.0,
                ];
            }

            $mDate = $m->movement_date->toDateString();
            if ($mDate < $dateFrom || $mDate > $dateTo) {
                continue;
            }

            $qty = abs((float) $m->quantity);
            $val = $qty * (float) $m->unit_cost;

            if ($m->type === 'in') {
                $grouped[$key]['purchase_receipt_qty'] += $qty;
                $grouped[$key]['purchase_receipt_val'] += $val;
                $grouped[$key]['total_in_qty'] += $qty;
                $grouped[$key]['total_in_val'] += $val;
            } elseif ($m->type === 'return_in') {
                $grouped[$key]['return_in_qty'] += $qty;
                $grouped[$key]['return_in_val'] += $val;
                $grouped[$key]['total_in_qty'] += $qty;
                $grouped[$key]['total_in_val'] += $val;
            } elseif ($m->type === 'transfer_in') {
                $grouped[$key]['transfer_in_qty'] += $qty;
                $grouped[$key]['transfer_in_val'] += $val;
                $grouped[$key]['total_in_qty'] += $qty;
                $grouped[$key]['total_in_val'] += $val;
            } elseif ($m->type === 'opening_balance') {
                $grouped[$key]['opening_in_qty'] += $qty;
                $grouped[$key]['opening_in_val'] += $val;
                $grouped[$key]['total_in_qty'] += $qty;
                $grouped[$key]['total_in_val'] += $val;
            } elseif ($m->type === 'adjustment' && (float) $m->quantity > 0) {
                $grouped[$key]['adjustment_in_qty'] += $qty;
                $grouped[$key]['adjustment_in_val'] += $val;
                $grouped[$key]['total_in_qty'] += $qty;
                $grouped[$key]['total_in_val'] += $val;
            } elseif ($m->type === 'out') {
                $grouped[$key]['sales_issue_qty'] += $qty;
                $grouped[$key]['sales_issue_val'] += $val;
                $grouped[$key]['total_out_qty'] += $qty;
                $grouped[$key]['total_out_val'] += $val;
            } elseif ($m->type === 'return_out') {
                $grouped[$key]['purchase_return_qty'] += $qty;
                $grouped[$key]['purchase_return_val'] += $val;
                $grouped[$key]['total_out_qty'] += $qty;
                $grouped[$key]['total_out_val'] += $val;
            } elseif ($m->type === 'transfer_out') {
                $grouped[$key]['transfer_out_qty'] += $qty;
                $grouped[$key]['transfer_out_val'] += $val;
                $grouped[$key]['total_out_qty'] += $qty;
                $grouped[$key]['total_out_val'] += $val;
            } elseif ($m->type === 'adjustment' && (float) $m->quantity < 0) {
                $grouped[$key]['adjustment_out_qty'] += $qty;
                $grouped[$key]['adjustment_out_val'] += $val;
                $grouped[$key]['total_out_qty'] += $qty;
                $grouped[$key]['total_out_val'] += $val;
            }
        }

        return collect($grouped)
            ->map(function ($row) {
                $row['closing_qty']   = $row['opening_qty'] + $row['total_in_qty'] - $row['total_out_qty'];
                $row['closing_value'] = $row['opening_value'] + $row['total_in_val'] - $row['total_out_val'];
                return (object) $row;
            })
            ->filter(fn($r) => abs($r->opening_qty) > 0.0001 || $r->total_in_qty > 0 || $r->total_out_qty > 0 || abs($r->closing_qty) > 0.0001)
            ->sortBy([['warehouse_code', 'asc'], ['item_code', 'asc']])
            ->values();
    }

    private function buildDetailRows(
        Collection $allMovements,
        array $openings,
        string $dateFrom,
        string $dateTo,
        string $companyName
    ): Collection {
        $periodMovements = $allMovements->filter(function ($m) use ($dateFrom, $dateTo) {
            $d = $m->movement_date->toDateString();
            return $d >= $dateFrom && $d <= $dateTo && $m->product && $m->warehouse;
        })->values();

        $loadedRefs = $this->preloadMovementReferences($periodMovements);

        $running = $openings;
        $rows = [];

        foreach ($periodMovements as $m) {
            $key = $m->warehouse_id . '_' . $m->product_id;
            if (!isset($running[$key])) {
                $running[$key] = ['qty' => 0.0, 'value' => 0.0];
            }

            $isIn = $this->isInMovement($m);
            $qty = abs((float) $m->quantity);
            $unitCost = (float) $m->unit_cost;
            $amount = $qty * $unitCost;

            $running[$key]['qty']   += $isIn ? $qty : -$qty;
            $running[$key]['value'] += $isIn ? $amount : -$amount;

            $meta = $this->resolveMovementMeta($m, $loadedRefs);

            $rows[] = (object) [
                'company'           => $companyName,
                'date'              => $m->movement_date,
                'warehouse_code'    => $m->warehouse->code ?: $m->warehouse->name,
                'item_code'         => $m->product->sku,
                'item_name'         => $m->product->name,
                'transaction_type'  => $meta['type_label'],
                'transaction_code'  => $meta['code'],
                'source_url'        => $m->source_url,
                'party'             => $meta['party'],
                'transaction_value' => $isIn ? $amount : -$amount,
                'qty_in'            => $isIn ? $qty : 0.0,
                'qty_out'           => $isIn ? 0.0 : $qty,
                'qty_balance'       => $running[$key]['qty'],
                'cogs'              => $unitCost,
                'amount_in'         => $isIn ? $amount : 0.0,
                'amount_out'        => $isIn ? 0.0 : $amount,
                'amount_balance'    => $running[$key]['value'],
            ];
        }

        return collect($rows);
    }

    /**
     * Preload polymorphic references for movements to avoid N+1 queries.
     */
    private function preloadMovementReferences(Collection $movements): array
    {
        $refsByType = $movements->filter(fn($m) => $m->reference_type && $m->reference_id)
            ->groupBy('reference_type');

        $loadedRefs = [];
        foreach ($refsByType as $type => $items) {
            $ids = $items->pluck('reference_id')->unique()->values();
            if ($type === GoodsReceipt::class) {
                $loadedRefs[$type] = GoodsReceipt::with('purchaseOrder.supplier')->whereIn('id', $ids)->get()->keyBy('id');
            } elseif ($type === Delivery::class) {
                $loadedRefs[$type] = Delivery::with('salesOrder.customer')->whereIn('id', $ids)->get()->keyBy('id');
            } elseif ($type === PurchaseReturn::class) {
                $loadedRefs[$type] = PurchaseReturn::with('supplier')->whereIn('id', $ids)->get()->keyBy('id');
            } elseif ($type === SalesReturn::class) {
                $loadedRefs[$type] = SalesReturn::with('customer')->whereIn('id', $ids)->get()->keyBy('id');
            } elseif ($type === WarehouseTransfer::class) {
                $loadedRefs[$type] = WarehouseTransfer::with(['fromWarehouse', 'toWarehouse'])->whereIn('id', $ids)->get()->keyBy('id');
            } elseif ($type === StockOpname::class) {
                $loadedRefs[$type] = StockOpname::whereIn('id', $ids)->get()->keyBy('id');
            }
        }

        return $loadedRefs;
    }

    /**
     * Resolve transaction type label, document number, and party info for a stock movement.
     */
    private function resolveMovementMeta(StockMovement $m, array $loadedRefs): array
    {
        $typeLabel = match ($m->type) {
            'in'              => 'PURCHASE_RECEIPT',
            'out'             => 'DELIVERY_ORDER',
            'return_in'       => 'SALES_RETURN',
            'return_out'      => 'PURCHASE_RETURN',
            'transfer_in'     => 'TRANSFER_IN',
            'transfer_out'    => 'TRANSFER_OUT',
            'opening_balance' => 'OPENING_BALANCE',
            'adjustment'      => (float) $m->quantity >= 0 ? 'ADJUSTMENT_POSITIVE' : 'ADJUSTMENT_NEGATIVE',
            default           => strtoupper($m->type),
        };

        $txCode = '-';
        $party  = $m->user?->name ?? '-';
        $ref    = ($m->reference_type && $m->reference_id)
            ? ($loadedRefs[$m->reference_type][$m->reference_id] ?? null)
            : null;

        if ($ref instanceof GoodsReceipt) {
            $txCode = $ref->gr_number ?? '-';
            $party  = $ref->purchaseOrder?->supplier?->name ?? '-';
        } elseif ($ref instanceof Delivery) {
            $txCode = $ref->delivery_number ?? '-';
            $party  = $ref->salesOrder?->customer?->name ?? '-';
        } elseif ($ref instanceof PurchaseReturn) {
            $txCode = $ref->return_number ?? '-';
            $party  = $ref->supplier?->name ?? '-';
        } elseif ($ref instanceof SalesReturn) {
            $txCode = $ref->return_number ?? '-';
            $party  = $ref->customer?->name ?? '-';
        } elseif ($ref instanceof WarehouseTransfer) {
            $txCode = $ref->transfer_number ?? '-';
            $from   = $ref->fromWarehouse?->code ?: ($ref->fromWarehouse?->name ?? '?');
            $to     = $ref->toWarehouse?->code ?: ($ref->toWarehouse?->name ?? '?');
            $party  = "Transfer: {$from} -> {$to}";
        } elseif ($ref instanceof StockOpname) {
            $txCode = $ref->opname_number ?? '-';
            $party  = $m->user?->name ?? '-';
        }

        return [
            'type_label' => $typeLabel,
            'code'       => $txCode,
            'party'      => $party,
        ];
    }

    public function stockCard(Request $request): View
    {
        $data = $this->buildStockCardData($request);

        return view('inventory.stock-card', $data);
    }

    public function stockCardPdf(Request $request)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to')) {
            return redirect()->route('inventory.stock-card')
                ->with('error', 'Silakan isi Tanggal Mulai dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->buildStockCardData($request, true);
        $filename = "kartu-stock-{$data['dateFrom']}-sd-{$data['dateTo']}.pdf";

        return $this->streamPdf('pdf.stock-card', $data, $filename, 'a4', 'landscape');
    }

    public function stockCardExcel(Request $request)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to')) {
            return redirect()->route('inventory.stock-card')
                ->with('error', 'Silakan isi Tanggal Mulai dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->buildStockCardData($request, true);
        $filename = "kartu-stock-{$data['dateFrom']}-sd-{$data['dateTo']}.xls";

        $html = view('inventory.reports.stock-card-excel', $data)->render();

        return response("\xEF\xBB\xBF" . $html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }

    /**
     * Bangun data Kartu Stok per (Gudang, Barang) dengan Beginning Balance & mutasi berjalan.
     */
    private function buildStockCardData(Request $request, bool $forceLoad = false): array
    {
        $dateFrom    = (string) $request->query('date_from', '');
        $dateTo      = (string) $request->query('date_to', '');
        $warehouseId = $request->query('warehouse_id') ? (int) $request->query('warehouse_id') : null;
        $productId   = $request->query('product_id') ? (int) $request->query('product_id') : null;
        $hasViewed   = $forceLoad || ($request->boolean('view') && $dateFrom !== '' && $dateTo !== '');

        $products    = Product::where('is_active', true)->orderBy('name')->get();
        $warehouses  = Warehouse::where('is_active', true)->orderBy('name')->get();
        $companyName = UnitBusiness::where('status', true)->value('name') ?? config('app.name', 'Perusahaan');

        $selectedWarehouse = $warehouseId ? $warehouses->firstWhere('id', $warehouseId) : null;
        $selectedProduct   = $productId ? $products->firstWhere('id', $productId) : null;
        $cards = collect();

        if (!$hasViewed) {
            return compact(
                'hasViewed',
                'dateFrom',
                'dateTo',
                'warehouseId',
                'productId',
                'products',
                'warehouses',
                'companyName',
                'selectedWarehouse',
                'selectedProduct',
                'cards'
            );
        }

        $onHandTypes = ['in', 'return_in', 'transfer_in', 'opening_balance', 'out', 'return_out', 'transfer_out', 'adjustment'];

        $allMovements = StockMovement::with(['product', 'warehouse', 'user'])
            ->whereIn('type', $onHandTypes)
            ->whereDate('movement_date', '<=', $dateTo)
            ->when($warehouseId, fn($q) => $q->where('warehouse_id', $warehouseId))
            ->when($productId, fn($q) => $q->where('product_id', $productId))
            ->orderBy('movement_date')
            ->orderBy('id')
            ->get();

        $periodMovements = $allMovements->filter(function ($m) use ($dateFrom, $dateTo) {
            $d = $m->movement_date->toDateString();
            return $d >= $dateFrom && $d <= $dateTo && $m->product && $m->warehouse;
        });

        $loadedRefs = $this->preloadMovementReferences($periodMovements);

        $grouped = [];
        foreach ($allMovements as $m) {
            if (!$m->product || !$m->warehouse) {
                continue;
            }
            $key = $m->warehouse_id . '_' . $m->product_id;
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'company'           => $companyName,
                    'warehouse_code'    => $m->warehouse->code ?: $m->warehouse->name,
                    'warehouse_name'    => $m->warehouse->name,
                    'item_code'         => $m->product->sku,
                    'item_name'         => $m->product->name,
                    'beginning_balance' => 0.0,
                    'movements'         => [],
                ];
            }

            $isIn = $this->isInMovement($m);
            $qty = abs((float) $m->quantity);
            $mDate = $m->movement_date->toDateString();

            if ($mDate < $dateFrom) {
                $grouped[$key]['beginning_balance'] += $isIn ? $qty : -$qty;
            } elseif ($mDate <= $dateTo) {
                $grouped[$key]['movements'][] = ['model' => $m, 'is_in' => $isIn, 'qty' => $qty];
            }
        }

        $cards = collect($grouped)
            ->filter(fn($g) => abs($g['beginning_balance']) > 0.0001 || count($g['movements']) > 0)
            ->map(function ($g) use ($loadedRefs) {
                $balance = (float) $g['beginning_balance'];
                $totalIn = 0.0;
                $totalOut = 0.0;

                $rows = [[
                    'no'               => 1,
                    'date'             => null,
                    'transaction_type' => 'BEGINNING BALANCE',
                    'transaction_code' => '-',
                    'source_url'       => null,
                    'qty_in'           => 0.0,
                    'qty_out'          => 0.0,
                    'balance'          => $balance,
                ]];

                $no = 2;
                foreach ($g['movements'] as $entry) {
                    /** @var StockMovement $m */
                    $m = $entry['model'];
                    $qtyIn  = $entry['is_in'] ? $entry['qty'] : 0.0;
                    $qtyOut = $entry['is_in'] ? 0.0 : $entry['qty'];
                    $balance += $qtyIn - $qtyOut;
                    $totalIn += $qtyIn;
                    $totalOut += $qtyOut;

                    $meta = $this->resolveMovementMeta($m, $loadedRefs);
                    $rows[] = [
                        'no'               => $no++,
                        'date'             => $m->movement_date,
                        'transaction_type' => str_replace('_', ' ', $meta['type_label']),
                        'transaction_code' => $meta['code'],
                        'source_url'       => $m->source_url,
                        'qty_in'           => $qtyIn,
                        'qty_out'          => $qtyOut,
                        'balance'          => $balance,
                    ];
                }

                return (object) [
                    'company'           => $g['company'],
                    'warehouse_code'    => $g['warehouse_code'],
                    'warehouse_name'    => $g['warehouse_name'],
                    'item_code'         => $g['item_code'],
                    'item_name'         => $g['item_name'],
                    'beginning_balance' => $g['beginning_balance'],
                    'rows'              => collect($rows)->map(fn($r) => (object) $r),
                    'total_in'          => $totalIn,
                    'total_out'         => $totalOut,
                    'ending_balance'    => $balance,
                ];
            })
            ->sortBy([['warehouse_code', 'asc'], ['item_code', 'asc']])
            ->values();

        return compact(
            'hasViewed',
            'dateFrom',
            'dateTo',
            'warehouseId',
            'productId',
            'products',
            'warehouses',
            'companyName',
            'selectedWarehouse',
            'selectedProduct',
            'cards'
        );
    }

    public function index(Request $request): View
    {
        $query = StockMovement::with(['product', 'warehouse', 'user']);

        $query = $this->applySearch($query, $request, ['product.name', 'product.sku', 'notes']);
        $query = $this->applyFilter($query, $request, 'product_id');
        $query = $this->applyFilter($query, $request, 'warehouse_id');
        $query = $this->applyFilter($query, $request, 'type');
        $query = $this->applyDateRange($query, $request, 'movement_date');
        $query = $this->applySort($query, $request, ['movement_date', 'quantity', 'unit_cost', 'type', 'created_at'], 'movement_date', 'desc');

        $perPage = (int) $request->get('per_page', 10);
        $movements  = $query->paginate($perPage)->withQueryString();
        $products   = Product::where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        return view('inventory.movements.index', compact('movements', 'products', 'warehouses'));
    }
}

