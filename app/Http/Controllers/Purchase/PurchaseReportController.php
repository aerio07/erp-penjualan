<?php

namespace App\Http\Controllers\Purchase;

use App\Enums\GoodsReceiptStatus;
use App\Enums\PurchaseInvoiceStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\PurchaseRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\GoodsReceipt;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use App\Models\PurchasePayment;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\XlsxExportService;
use App\Traits\ExportsPdfDocument;
use App\Traits\HasListFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseReportController extends Controller
{
    use HasListFilters, ExportsPdfDocument;

    public function lookupDocuments(Request $request): JsonResponse
    {
        $docKey      = (string) $request->input('doc_key', 'pr');
        $dateFrom    = trim((string) $request->input('date_from', ''));
        $dateTo      = trim((string) $request->input('date_to', ''));
        $supplierId  = trim((string) $request->input('supplier_id', ''));
        $warehouseId = trim((string) $request->input('warehouse_id', ''));
        $status      = trim((string) $request->input('status', ''));

        $items = match ($docKey) {
            'pr' => PurchaseRequest::query()
                ->when($dateFrom !== '', fn($q) => $q->whereDate('request_date', '>=', $dateFrom))
                ->when($dateTo !== '', fn($q) => $q->whereDate('request_date', '<=', $dateTo))
                ->when($status !== '', fn($q) => $q->where('status', $status))
                ->orderByDesc('request_date')
                ->orderByDesc('id')
                ->limit(300)
                ->get()
                ->map(fn($r) => [
                    'number' => $r->pr_number,
                    'date'   => $r->request_date?->format('d/m/Y') ?? '-',
                    'party'  => $r->division ?? 'Umum',
                    'status' => $r->status_label,
                ]),
            'po', 'po_status' => PurchaseOrder::with('supplier')
                ->when($dateFrom !== '', fn($q) => $q->whereDate('order_date', '>=', $dateFrom))
                ->when($dateTo !== '', fn($q) => $q->whereDate('order_date', '<=', $dateTo))
                ->when($supplierId !== '', fn($q) => $q->where('supplier_id', $supplierId))
                ->when($status !== '', fn($q) => $q->where('status', $status))
                ->orderByDesc('order_date')
                ->orderByDesc('id')
                ->limit(300)
                ->get()
                ->map(fn($r) => [
                    'number' => $r->po_number,
                    'date'   => $r->order_date?->format('d/m/Y') ?? '-',
                    'party'  => $r->supplier?->name ?? '-',
                    'status' => $r->status_label,
                ]),
            'pb' => GoodsReceipt::with(['purchaseOrder.supplier', 'warehouse'])
                ->when($dateFrom !== '', fn($q) => $q->whereDate('received_date', '>=', $dateFrom))
                ->when($dateTo !== '', fn($q) => $q->whereDate('received_date', '<=', $dateTo))
                ->when($supplierId !== '', fn($q) => $q->whereHas('purchaseOrder', fn($po) => $po->where('supplier_id', $supplierId)))
                ->when($warehouseId !== '', fn($q) => $q->where('warehouse_id', $warehouseId))
                ->when($status !== '', fn($q) => $q->where('status', $status))
                ->orderByDesc('received_date')
                ->orderByDesc('id')
                ->limit(300)
                ->get()
                ->map(fn($r) => [
                    'number' => $r->receipt_number,
                    'date'   => $r->received_date?->format('d/m/Y') ?? '-',
                    'party'  => ($r->purchaseOrder?->supplier?->name ?? '-') . ($r->warehouse ? ' · ' . $r->warehouse->name : ''),
                    'status' => $r->status_label,
                ]),
            'pi' => PurchaseInvoice::with('purchaseOrder.supplier')
                ->when($dateFrom !== '', fn($q) => $q->whereDate('invoice_date', '>=', $dateFrom))
                ->when($dateTo !== '', fn($q) => $q->whereDate('invoice_date', '<=', $dateTo))
                ->when($supplierId !== '', fn($q) => $q->whereHas('purchaseOrder', fn($po) => $po->where('supplier_id', $supplierId)))
                ->when($status !== '', fn($q) => $q->where('status', $status))
                ->orderByDesc('invoice_date')
                ->orderByDesc('id')
                ->limit(300)
                ->get()
                ->map(fn($r) => [
                    'number' => $r->invoice_number,
                    'date'   => $r->invoice_date?->format('d/m/Y') ?? '-',
                    'party'  => $r->purchaseOrder?->supplier?->name ?? '-',
                    'status' => $r->status_label,
                ]),
            default => collect(),
        };

        return response()->json(['documents' => $items->values()]);
    }

    private function applyDocSearch($query, string $column, string $search): void
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', $search)), fn($v) => $v !== ''));
        if (count($parts) > 1) {
            $query->whereIn($column, $parts);
        } elseif (count($parts) === 1) {
            $query->where($column, 'like', "%{$parts[0]}%");
        }
    }

    /**
     * Report PO Status (Summary & Detail, tampilan seragam dengan Report PO)
     */
    public function fulfillment(Request $request): View
    {
        return view('purchase.reports.document-report', $this->buildDocumentReportData($request, 'po_status'));
    }

    public function fulfillmentPdf(Request $request)
    {
        return $this->exportDocumentReportPdf($request, 'po_status', 'purchase.reports.fulfillment');
    }

    public function fulfillmentExcel(Request $request)
    {
        return $this->exportDocumentReportExcel($request, 'po_status', 'purchase.reports.fulfillment');
    }

    private function fulfillmentData(Request $request, bool $forceLoad = false): array
    {
        $reportType    = in_array($request->input('report_type'), ['summary', 'detail'], true)
            ? $request->input('report_type')
            : 'summary';
        $dateFrom      = (string) $request->input('date_from', '');
        $dateTo        = (string) $request->input('date_to', '');
        $supplierId    = (string) $request->input('supplier_id', '');
        $status        = (string) $request->input('status', '');
        $paymentStatus = (string) $request->input('payment_status', '');
        $billingStatus = (string) $request->input('billing_status', '');
        $hasViewed     = $forceLoad || ($request->boolean('view') && $dateFrom !== '' && $dateTo !== '');

        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']);

        if (!$hasViewed) {
            return [
                'hasViewed'              => false,
                'reportType'             => $reportType,
                'orders'                 => collect(),
                'detailRows'             => collect(),
                'suppliers'              => $suppliers,
                'totalOrdersCount'       => 0,
                'totalOrdersAmount'      => 0.0,
                'totalInvoicedAmount'    => 0.0,
                'totalPaidAmount'        => 0.0,
                'totalOutstandingAmount' => 0.0,
                'dateFrom'               => $dateFrom,
                'dateTo'                 => $dateTo,
                'supplierId'             => $supplierId,
                'status'                 => $status,
                'paymentStatus'          => $paymentStatus,
                'billingStatus'          => $billingStatus,
            ];
        }

        $subQuery = PurchaseOrder::query()
            ->select('purchase_orders.*')
            ->selectRaw('(SELECT COALESCE(SUM(qty_ordered), 0) FROM purchase_order_items WHERE purchase_order_items.purchase_order_id = purchase_orders.id) as qty_ordered_sum')
            ->selectRaw('(SELECT COALESCE(SUM(gri.qty_received), 0) FROM goods_receipt_items gri JOIN goods_receipts gr ON gr.id = gri.goods_receipt_id WHERE gr.purchase_order_id = purchase_orders.id) as qty_received_sum')
            ->selectRaw("(SELECT COALESCE(SUM(pri.qty), 0) FROM purchase_return_items pri JOIN purchase_returns pr ON pr.id = pri.purchase_return_id JOIN goods_receipts gr ON gr.id = pr.goods_receipt_id WHERE gr.purchase_order_id = purchase_orders.id AND pr.status = 'completed' AND pri.source_type = 'accepted') as qty_returned_sum")
            ->selectRaw('(SELECT COALESCE(SUM(pii.qty_invoiced), 0) FROM purchase_invoice_items pii JOIN purchase_invoices pi ON pi.id = pii.purchase_invoice_id WHERE pi.purchase_order_id = purchase_orders.id) as qty_invoiced_sum')
            ->selectRaw('(SELECT COALESCE(SUM(pii.reversed_qty), 0) FROM purchase_invoice_items pii JOIN purchase_invoices pi ON pi.id = pii.purchase_invoice_id WHERE pi.purchase_order_id = purchase_orders.id) as qty_reversed_sum')
            ->selectRaw('(SELECT COALESCE(SUM(pi.total_amount), 0) FROM purchase_invoices pi WHERE pi.purchase_order_id = purchase_orders.id) as total_invoice_sum')
            ->selectRaw('(SELECT COALESCE(SUM(CASE WHEN pii.qty_invoiced > 0 THEN ((pii.subtotal + pii.tax_amount) / pii.qty_invoiced) * (CASE WHEN pii.reversed_qty < pii.qty_invoiced THEN pii.reversed_qty ELSE pii.qty_invoiced END) ELSE 0 END), 0) FROM purchase_invoice_items pii JOIN purchase_invoices pi ON pi.id = pii.purchase_invoice_id WHERE pi.purchase_order_id = purchase_orders.id) as total_reversed_amount_sum')
            ->selectRaw('(SELECT COALESCE(SUM(pp.amount), 0) FROM purchase_payments pp JOIN purchase_invoices pi ON pi.id = pp.purchase_invoice_id WHERE pi.purchase_order_id = purchase_orders.id) as total_paid_sum');

        $query = PurchaseOrder::query()
            ->fromSub($subQuery, 'purchase_orders')
            ->with([
                'supplier',
                'items',
                'goodsReceipts.items',
                'invoices.goodsReceipt',
                'invoices.payments',
                'invoices.items',
                'returns.goodsReceipt',
                'returns.items.product',
            ]);

        // Filter: supplier_id, status, rentang tanggal
        $query = $this->applyFilter($query, $request, 'supplier_id');
        $query = $this->applyFilter($query, $request, 'status');
        $query = $this->applyDateRange($query, $request, 'order_date', 'date_from', 'date_to');
        $query = $this->applySearch($query, $request, ['po_number', 'supplier.name']);

        // Filter: status pembayaran
        if ($request->filled('payment_status')) {
            $ps = $request->payment_status;
            if ($ps === 'no_invoice') {
                $query->where('total_invoice_sum', '<=', 0);
            } elseif ($ps === 'unpaid') {
                $query->whereRaw('total_invoice_sum > total_reversed_amount_sum AND total_paid_sum <= 0');
            } elseif ($ps === 'partial') {
                $query->whereRaw('total_invoice_sum > total_reversed_amount_sum AND total_paid_sum > 0 AND total_paid_sum < (total_invoice_sum - total_reversed_amount_sum)');
            } elseif ($ps === 'paid') {
                $query->whereRaw('(total_invoice_sum > 0 AND (total_invoice_sum - total_reversed_amount_sum) <= 0) OR (total_invoice_sum > 0 AND total_paid_sum >= (total_invoice_sum - total_reversed_amount_sum))');
            }
        }

        // Filter: status penerimaan & penagihan
        if ($request->filled('billing_status')) {
            $bs = $request->billing_status;
            if ($bs === 'unbilled') {
                $query->whereRaw('(qty_received_sum - qty_returned_sum) > 0 AND (qty_invoiced_sum - qty_reversed_sum) = 0');
            } elseif ($bs === 'partial_billed') {
                $query->whereRaw('(qty_invoiced_sum - qty_reversed_sum) > 0 AND (qty_invoiced_sum - qty_reversed_sum) < (qty_received_sum - qty_returned_sum)');
            } elseif ($bs === 'fully_billed') {
                $query->whereRaw('(qty_received_sum - qty_returned_sum) > 0 AND (qty_invoiced_sum - qty_reversed_sum) >= (qty_received_sum - qty_returned_sum)');
            }
        }

        // Default sort: order_date desc
        $query = $this->applySort($query, $request, ['order_date', 'po_number', 'total_amount', 'created_at'], 'order_date', 'desc');

        $transformOrder = function ($order) {
            $totalInvGross = (float) $order->total_invoice_sum;
            $totalReversed = (float) $order->total_reversed_amount_sum;
            $totalInvEffective = max(0, round($totalInvGross - $totalReversed, 2));
            $totalPaid = (float) $order->total_paid_sum;

            $order->effective_total_invoice = $totalInvEffective;
            $order->remaining_balance = max(0, round($totalInvEffective - $totalPaid, 2));

            // Net Qty (setelah dikurangi retur fisik dan reversed invoice)
            $qtyOrdered = (int) $order->qty_ordered_sum;
            $order->net_qty_received = max(0, (int) $order->qty_received_sum - (int) $order->qty_returned_sum);
            $order->net_qty_invoiced = max(0, (int) $order->qty_invoiced_sum - (int) $order->qty_reversed_sum);

            // Status Bayar
            if ($totalInvGross <= 0) {
                $order->payment_status_label = 'Belum Ada Invoice';
                $order->payment_status_badge = 'secondary';
            } elseif ($totalInvEffective <= 0) {
                $order->payment_status_label = 'Lunas (Diretur Penuh)';
                $order->payment_status_badge = 'done';
            } elseif ($totalPaid <= 0) {
                $order->payment_status_label = 'Belum Dibayar';
                $order->payment_status_badge = 'danger';
            } elseif ($totalPaid < $totalInvEffective) {
                $order->payment_status_label = 'Sebagian';
                $order->payment_status_badge = 'warning';
            } else {
                $order->payment_status_label = 'Lunas';
                $order->payment_status_badge = 'done';
            }

            // Status Penerimaan LPB Net
            $order->receipt_progress_percent = $qtyOrdered > 0 ? min(100, round(($order->net_qty_received / $qtyOrdered) * 100)) : 0;

            // Status Penagihan Net
            $order->invoice_progress_percent = $order->net_qty_received > 0 ? min(100, round(($order->net_qty_invoiced / $order->net_qty_received) * 100)) : 0;

            return $order;
        };

        if ($forceLoad) {
            $orders = $query->get()->transform($transformOrder);
        } else {
            $orders = $query->paginate($request->get('per_page', 10))->withQueryString();
            $orders->getCollection()->transform($transformOrder);
        }

        $detailRows = collect();
        if ($reportType === 'detail') {
            $ordersForDetail = $forceLoad ? $orders : $orders->getCollection();
            $ordersForDetail->loadMissing(['items.product', 'items.fixedAsset', 'goodsReceipts.items', 'invoices.items', 'returns.items']);

            foreach ($ordersForDetail as $po) {
                $grItemsByPoItem = $po->goodsReceipts->flatMap->items->groupBy('purchase_order_item_id');
                $invItemsByPoItem = $po->invoices->flatMap->items->groupBy('purchase_order_item_id');
                $retQtyByProd = $po->returns->where('status', 'completed')
                    ->flatMap->items->where('source_type', 'accepted')->groupBy('product_id');

                foreach ($po->items as $item) {
                    $qtyOrdered = (float) $item->qty_ordered;
                    $qtyReceived = (float) ($grItemsByPoItem->get($item->id)?->sum('qty_received') ?? 0);
                    $qtyInvoiced = (float) ($invItemsByPoItem->get($item->id)?->sum('qty_invoiced') ?? 0);
                    $qtyReturned = $item->product_id ? (float) ($retQtyByProd->get($item->product_id)?->sum('qty') ?? 0) : 0;

                    $detailRows->push((object) [
                        'po_number'     => $po->po_number,
                        'order_date'    => $po->order_date,
                        'supplier_name' => $po->supplier?->name ?? '-',
                        'item_code'     => $item->product?->sku ?? $item->fixedAsset?->asset_code ?? '-',
                        'item_name'     => $item->product?->name ?? $item->fixedAsset?->name ?? '-',
                        'qty_ordered'   => $qtyOrdered,
                        'qty_received'  => $qtyReceived,
                        'qty_remaining' => max(0, $qtyOrdered - $qtyReceived),
                        'qty_returned'  => $qtyReturned,
                        'qty_invoiced'  => $qtyInvoiced,
                        'unit_price'    => (float) $item->unit_price,
                        'subtotal'      => (float) $item->subtotal,
                        'status_label'  => $po->status_label,
                    ]);
                }
            }
        }

        // Metrik Ringkasan (Executive Summary KPI Cards)
        $kpiQuery = PurchaseOrder::query();
        if ($request->filled('supplier_id')) $kpiQuery->where('supplier_id', $request->supplier_id);
        if ($request->filled('status')) $kpiQuery->where('status', $request->status);
        if ($request->filled('date_from')) $kpiQuery->whereDate('order_date', '>=', $request->date_from);
        if ($request->filled('date_to')) $kpiQuery->whereDate('order_date', '<=', $request->date_to);

        $totalOrdersCount = (clone $kpiQuery)->count();
        $totalOrdersAmount = (clone $kpiQuery)->sum('total_amount');

        // Akumulasi invoice dan payments untuk filter saat ini (menggunakan effective_total_amount)
        $filteredPoIds = (clone $kpiQuery)->pluck('id');
        $filteredInvoices = PurchaseInvoice::with('items')->where('status', '!=', 'draft')->whereIn('purchase_order_id', $filteredPoIds)->get();
        $totalInvoicedAmount = (float) $filteredInvoices->sum('effective_total_amount');
        $totalPaidAmount = (float) PurchasePayment::whereHas('purchaseInvoice', fn($q) => $q->where('status', '!=', 'draft')->whereIn('purchase_order_id', $filteredPoIds))->sum('amount');
        $totalOutstandingAmount = max(0, round($totalInvoicedAmount - $totalPaidAmount, 2));

        return [
            'hasViewed'              => true,
            'reportType'             => $reportType,
            'orders'                 => $orders,
            'detailRows'             => $detailRows,
            'suppliers'              => $suppliers,
            'totalOrdersCount'       => $totalOrdersCount,
            'totalOrdersAmount'      => $totalOrdersAmount,
            'totalInvoicedAmount'    => $totalInvoicedAmount,
            'totalPaidAmount'        => $totalPaidAmount,
            'totalOutstandingAmount' => $totalOutstandingAmount,
            'dateFrom'               => $dateFrom,
            'dateTo'                 => $dateTo,
            'supplierId'             => $supplierId,
            'status'                 => $status,
            'paymentStatus'          => $paymentStatus,
            'billingStatus'          => $billingStatus,
        ];
    }

    /**
     * Rekap Pembelian per Barang
     */
    public function recapByProduct(Request $request): View
    {
        return view('purchase.reports.recap-by-product', $this->recapByProductData($request));
    }

    public function recapByProductPdf(Request $request)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to')) {
            return redirect()->route('purchase.reports.recap-by-product')
                ->with('error', 'Silakan isi Tanggal Mulai dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->recapByProductData($request, true);
        $filename = "Rekap-Beli-Barang-{$data['dateFrom']}-sd-{$data['dateTo']}";

        return $this->streamPdf('pdf.purchase-recap-by-product', $data, $filename, 'a4', 'landscape');
    }

    public function recapByProductExcel(Request $request)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to')) {
            return redirect()->route('purchase.reports.recap-by-product')
                ->with('error', 'Silakan isi Tanggal Mulai dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->recapByProductData($request, true);
        $filename = "Rekap-Beli-Barang-{$data['dateFrom']}-sd-{$data['dateTo']}.xls";

        $html = view('purchase.reports.recap-by-product-excel', $data)->render();

        return app(\App\Services\XlsxExportService::class)->downloadFromHtml($html, $filename, 'Rekap Beli Barang');
    }

    private function recapByProductData(Request $request, bool $forceLoad = false): array
    {
        $dateFrom   = (string) $request->input('date_from', '');
        $dateTo     = (string) $request->input('date_to', '');
        $categoryId = (string) $request->input('category_id', '');
        $productId  = (string) $request->input('product_id', '');
        $search     = (string) $request->input('q', '');
        $hasViewed  = $forceLoad || ($request->boolean('view') && $dateFrom !== '' && $dateTo !== '');

        $categories     = ProductCategory::where('is_active', true)->orderBy('name')->get();
        $productOptions = Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku']);

        if (!$hasViewed) {
            return [
                'hasViewed'           => false,
                'products'            => collect(),
                'categories'          => $categories,
                'productOptions'      => $productOptions,
                'totalItemsPurchased' => 0.0,
                'totalSpend'          => 0.0,
                'dateFrom'            => $dateFrom,
                'dateTo'              => $dateTo,
                'categoryId'          => $categoryId,
                'productId'           => $productId,
                'search'              => $search,
            ];
        }

        $query = Product::with(['productCategory', 'category'])
            ->where('is_active', true)
            ->withSum(['purchaseInvoiceItems as total_qty' => function ($q) use ($dateFrom, $dateTo) {
                if ($dateFrom) $q->whereHas('purchaseInvoice', fn($pi) => $pi->where('invoice_date', '>=', $dateFrom));
                if ($dateTo)   $q->whereHas('purchaseInvoice', fn($pi) => $pi->where('invoice_date', '<=', $dateTo));
            }], 'qty_invoiced')
            ->withSum(['purchaseInvoiceItems as total_amount' => function ($q) use ($dateFrom, $dateTo) {
                if ($dateFrom) $q->whereHas('purchaseInvoice', fn($pi) => $pi->where('invoice_date', '>=', $dateFrom));
                if ($dateTo)   $q->whereHas('purchaseInvoice', fn($pi) => $pi->where('invoice_date', '<=', $dateTo));
            }], 'subtotal')
            ->withCount(['purchaseInvoiceItems as transaction_count' => function ($q) use ($dateFrom, $dateTo) {
                if ($dateFrom) $q->whereHas('purchaseInvoice', fn($pi) => $pi->where('invoice_date', '>=', $dateFrom));
                if ($dateTo)   $q->whereHas('purchaseInvoice', fn($pi) => $pi->where('invoice_date', '<=', $dateTo));
            }]);

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($productId) {
            $query->where('id', $productId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        $transformProduct = function ($p) {
            $p->avg_price = $p->total_qty > 0 ? round($p->total_amount / $p->total_qty, 2) : $p->purchase_price;
            $p->category_name = $p->productCategory->name ?? ($p->category?->name ?? '-');
            return $p;
        };

        if ($forceLoad) {
            $products = $query->orderByDesc('total_amount')->get()->transform($transformProduct);
        } else {
            $perPage = $request->integer('per_page', 10);
            $products = $query->orderByDesc('total_amount')->paginate($perPage)->withQueryString();
            $products->getCollection()->transform($transformProduct);
        }

        // Metrik Ringkasan (KPI Cards)
        $summaryQuery = Product::where('is_active', true);
        if ($categoryId) $summaryQuery->where('category_id', $categoryId);
        if ($productId)  $summaryQuery->where('id', $productId);
        if ($search) {
            $summaryQuery->where(fn($q) => $q->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
        }
        $totalItemsPurchased = (float) $summaryQuery->withSum(['purchaseInvoiceItems as total_qty' => function ($q) use ($dateFrom, $dateTo) {
            if ($dateFrom) $q->whereHas('purchaseInvoice', fn($pi) => $pi->where('invoice_date', '>=', $dateFrom));
            if ($dateTo)   $q->whereHas('purchaseInvoice', fn($pi) => $pi->where('invoice_date', '<=', $dateTo));
        }], 'qty_invoiced')->get()->sum('total_qty');

        $totalSpend = (float) $summaryQuery->withSum(['purchaseInvoiceItems as total_amt' => function ($q) use ($dateFrom, $dateTo) {
            if ($dateFrom) $q->whereHas('purchaseInvoice', fn($pi) => $pi->where('invoice_date', '>=', $dateFrom));
            if ($dateTo)   $q->whereHas('purchaseInvoice', fn($pi) => $pi->where('invoice_date', '<=', $dateTo));
        }], 'subtotal')->get()->sum('total_amt');

        return [
            'hasViewed'           => true,
            'products'            => $products,
            'categories'          => $categories,
            'productOptions'      => $productOptions,
            'totalItemsPurchased' => $totalItemsPurchased,
            'totalSpend'          => $totalSpend,
            'dateFrom'            => $dateFrom,
            'dateTo'              => $dateTo,
            'categoryId'          => $categoryId,
            'productId'           => $productId,
            'search'              => $search,
        ];
    }

    // =========================================================================
    // REPORT PR, PO, PB, PI (SUMMARY & DETAIL)
    // =========================================================================

    public function prReport(Request $request): View
    {
        return view('purchase.reports.document-report', $this->buildDocumentReportData($request, 'pr'));
    }

    public function prReportPdf(Request $request)
    {
        return $this->exportDocumentReportPdf($request, 'pr', 'purchase.reports.pr');
    }

    public function prReportExcel(Request $request)
    {
        return $this->exportDocumentReportExcel($request, 'pr', 'purchase.reports.pr');
    }

    public function poReport(Request $request): View
    {
        return view('purchase.reports.document-report', $this->buildDocumentReportData($request, 'po'));
    }

    public function poReportPdf(Request $request)
    {
        return $this->exportDocumentReportPdf($request, 'po', 'purchase.reports.po');
    }

    public function poReportExcel(Request $request)
    {
        return $this->exportDocumentReportExcel($request, 'po', 'purchase.reports.po');
    }

    public function pbReport(Request $request): View
    {
        return view('purchase.reports.document-report', $this->buildDocumentReportData($request, 'pb'));
    }

    public function pbReportPdf(Request $request)
    {
        return $this->exportDocumentReportPdf($request, 'pb', 'purchase.reports.pb');
    }

    public function pbReportExcel(Request $request)
    {
        return $this->exportDocumentReportExcel($request, 'pb', 'purchase.reports.pb');
    }

    public function piReport(Request $request): View
    {
        return view('purchase.reports.document-report', $this->buildDocumentReportData($request, 'pi'));
    }

    public function piReportPdf(Request $request)
    {
        return $this->exportDocumentReportPdf($request, 'pi', 'purchase.reports.pi');
    }

    public function piReportExcel(Request $request)
    {
        return $this->exportDocumentReportExcel($request, 'pi', 'purchase.reports.pi');
    }

    private function exportDocumentReportPdf(Request $request, string $docKey, string $redirectRoute)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to')) {
            return redirect()->route($redirectRoute)
                ->with('error', 'Silakan isi Tanggal Mulai dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->buildDocumentReportData($request, $docKey, true);
        $typeSlug = $data['reportType'] === 'detail' ? 'Detail' : 'Summary';
        $filename = "Report-" . strtoupper($docKey) . "-{$typeSlug}-{$data['dateFrom']}-sd-{$data['dateTo']}";

        return $this->streamPdf('pdf.purchase-document-report', $data, $filename, 'a4', 'landscape');
    }

    private function exportDocumentReportExcel(Request $request, string $docKey, string $redirectRoute)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to')) {
            return redirect()->route($redirectRoute)
                ->with('error', 'Silakan isi Tanggal Mulai dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->buildDocumentReportData($request, $docKey, true);
        $typeSlug = $data['reportType'] === 'detail' ? 'Detail' : 'Summary';
        $filename = "Report-" . strtoupper($docKey) . "-{$typeSlug}-{$data['dateFrom']}-sd-{$data['dateTo']}.xlsx";

        $html = view('purchase.reports.document-report-excel', $data)->render();

        return app(XlsxExportService::class)->downloadFromHtml($html, $filename, 'Report ' . strtoupper($docKey));
    }

    private function buildDocumentReportData(Request $request, string $docKey, bool $forceLoad = false): array
    {
        $reportType  = in_array($request->input('report_type'), ['summary', 'detail'], true)
            ? $request->input('report_type')
            : 'summary';
        $dateFrom    = (string) $request->input('date_from', '');
        $dateTo      = (string) $request->input('date_to', '');
        $supplierId  = (string) $request->input('supplier_id', '');
        $warehouseId = (string) $request->input('warehouse_id', '');
        $status      = (string) $request->input('status', '');
        $search      = trim((string) $request->input('q', ''));
        $hasViewed   = $forceLoad || ($request->boolean('view') && $dateFrom !== '' && $dateTo !== '');

        $meta = match ($docKey) {
            'pr' => [
                'title'               => 'Report Purchase Request (PR)',
                'subtitle'            => 'Rekapitulasi pengajuan pembelian barang berdasarkan periode',
                'route'               => 'purchase.reports.pr',
                'pdfRoute'            => 'purchase.reports.pr.pdf',
                'excelRoute'          => 'purchase.reports.pr.excel',
                'permission'          => 'purchase.reports.pr.view',
                'showSupplierFilter'  => false,
                'showWarehouseFilter' => false,
                'showStatusFilter'    => true,
                'showSearchDocFilter' => true,
                'searchLabel'         => 'No. PR',
                'statusEnum'          => PurchaseRequestStatus::class,
            ],
            'po' => [
                'title'               => 'Report Purchase Order (PO)',
                'subtitle'            => 'Rekapitulasi pesanan pembelian ke supplier berdasarkan periode',
                'route'               => 'purchase.reports.po',
                'pdfRoute'            => 'purchase.reports.po.pdf',
                'excelRoute'          => 'purchase.reports.po.excel',
                'permission'          => 'purchase.reports.po.view',
                'showSupplierFilter'  => true,
                'showWarehouseFilter' => false,
                'showStatusFilter'    => true,
                'showSearchDocFilter' => true,
                'searchLabel'         => 'No. PO',
                'statusEnum'          => PurchaseOrderStatus::class,
            ],
            'po_status' => [
                'title'               => 'Report PO Status',
                'subtitle'            => 'Monitoring status pemenuhan Purchase Order (Order, Penerimaan PB, Retur, Tagihan & Pembayaran)',
                'route'               => 'purchase.reports.fulfillment',
                'pdfRoute'            => 'purchase.reports.fulfillment.pdf',
                'excelRoute'          => 'purchase.reports.fulfillment.excel',
                'permission'          => 'purchase.reports.fulfillment.view',
                'showSupplierFilter'  => true,
                'showWarehouseFilter' => false,
                'showStatusFilter'    => true,
                'showSearchDocFilter' => true,
                'searchLabel'         => 'No. PO',
                'statusEnum'          => PurchaseOrderStatus::class,
            ],
            'pb' => [
                'title'               => 'Report Penerimaan Barang (PB)',
                'subtitle'            => 'Rekapitulasi penerimaan barang dari supplier berdasarkan periode',
                'route'               => 'purchase.reports.pb',
                'pdfRoute'            => 'purchase.reports.pb.pdf',
                'excelRoute'          => 'purchase.reports.pb.excel',
                'permission'          => 'purchase.reports.pb.view',
                'showSupplierFilter'  => true,
                'showWarehouseFilter' => true,
                'showStatusFilter'    => true,
                'showSearchDocFilter' => true,
                'searchLabel'         => 'No. PB',
                'statusEnum'          => GoodsReceiptStatus::class,
            ],
            'pi' => [
                'title'               => 'Report Purchase Invoice (PI)',
                'subtitle'            => 'Rekapitulasi faktur tagihan pembelian supplier berdasarkan periode',
                'route'               => 'purchase.reports.pi',
                'pdfRoute'            => 'purchase.reports.pi.pdf',
                'excelRoute'          => 'purchase.reports.pi.excel',
                'permission'          => 'purchase.reports.pi.view',
                'showSupplierFilter'  => true,
                'showWarehouseFilter' => false,
                'showStatusFilter'    => true,
                'showSearchDocFilter' => true,
                'searchLabel'         => 'No. PI',
                'statusEnum'          => PurchaseInvoiceStatus::class,
            ],
        };

        $suppliers     = $meta['showSupplierFilter'] ? Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']) : collect();
        $warehouses    = $meta['showWarehouseFilter'] ? Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']) : collect();
        $statusClass   = $meta['statusEnum'];
        $statusOptions = $meta['showStatusFilter']
            ? collect($statusClass::cases())->map(fn($s) => ['value' => $s->value, 'label' => $s->label()])
            : collect();

        $columns = [];
        $rows    = collect();
        $totals  = [];

        if ($hasViewed) {
            [$columns, $rows, $totals] = match ($docKey) {
                'pr'        => $this->queryPrReport($reportType, $dateFrom, $dateTo, $status, $search),
                'po'        => $this->queryPoReport($reportType, $dateFrom, $dateTo, $supplierId, $status, $search),
                'po_status' => $this->queryPoStatusReport($reportType, $dateFrom, $dateTo, $supplierId, $status, $search),
                'pb'        => $this->queryPbReport($reportType, $dateFrom, $dateTo, $supplierId, $warehouseId, $status, $search),
                'pi'        => $this->queryPiReport($reportType, $dateFrom, $dateTo, $supplierId, $status, $search),
            };
        }

        return [
            'docKey'              => $docKey,
            'reportTitle'         => $meta['title'],
            'reportSubtitle'      => $meta['subtitle'],
            'reportRoute'         => $meta['route'],
            'pdfRoute'            => $meta['pdfRoute'],
            'excelRoute'          => $meta['excelRoute'],
            'permission'          => $meta['permission'],
            'showSupplierFilter'  => $meta['showSupplierFilter'],
            'showWarehouseFilter' => $meta['showWarehouseFilter'],
            'showStatusFilter'    => $meta['showStatusFilter'],
            'showSearchDocFilter' => $meta['showSearchDocFilter'],
            'searchLabel'         => $meta['searchLabel'],
            'hasViewed'           => $hasViewed,
            'reportType'          => $reportType,
            'dateFrom'            => $dateFrom,
            'dateTo'              => $dateTo,
            'supplierId'          => $supplierId,
            'warehouseId'         => $warehouseId,
            'status'              => $status,
            'search'              => $search,
            'suppliers'           => $suppliers,
            'warehouses'          => $warehouses,
            'statusOptions'       => $statusOptions,
            'columns'             => $columns,
            'rows'                => $rows,
            'totals'              => $totals,
        ];
    }

    private function queryPrReport(string $reportType, string $dateFrom, string $dateTo, string $status, string $search): array
    {
        $prs = PurchaseRequest::with(['user', 'approver', 'warehouse', 'items.product', 'items.fixedAsset', 'purchaseOrders.items', 'approvalRequests'])
            ->whereDate('request_date', '>=', $dateFrom)
            ->whereDate('request_date', '<=', $dateTo)
            ->when($status !== '', fn($q) => $q->where('status', $status))
            ->when($search !== '', fn($q) => $this->applyDocSearch($q, 'pr_number', $search))
            ->orderBy('request_date')
            ->orderBy('id')
            ->get();

        $resolveRequestStatus = static function (float $qtyPr, float $qtyPo): string {
            if ($qtyPr <= 0 || $qtyPo <= 0) {
                return 'Open';
            }
            return $qtyPo >= $qtyPr ? 'Closed' : 'Partial';
        };

        if ($reportType === 'summary') {
            $columns = [
                ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
                ['key' => 'pr_number', 'label' => 'No. Purchase Request', 'align' => 'left', 'format' => 'text'],
                ['key' => 'required_date', 'label' => 'Required Date', 'align' => 'center', 'format' => 'text'],
                ['key' => 'expired_date', 'label' => 'Expired Date', 'align' => 'center', 'format' => 'text'],
                ['key' => 'division', 'label' => 'Divisi', 'align' => 'left', 'format' => 'text'],
                ['key' => 'notes', 'label' => 'Notes', 'align' => 'left', 'format' => 'text'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'center', 'format' => 'text'],
                ['key' => 'request_status', 'label' => 'Request Status', 'align' => 'center', 'format' => 'text'],
                ['key' => 'created_date', 'label' => 'Created Date', 'align' => 'center', 'format' => 'text'],
                ['key' => 'approve_date', 'label' => 'Approve Date', 'align' => 'center', 'format' => 'text'],
                ['key' => 'approved_by', 'label' => 'Approved By', 'align' => 'left', 'format' => 'text'],
            ];

            $rows = $prs->values()->map(function ($pr, $i) use ($resolveRequestStatus) {
                $qtyPr = (float) $pr->items->sum('qty');
                $qtyPo = (float) $pr->items->sum('qty_ordered');

                return [
                    'no'             => $i + 1,
                    'pr_number'      => $pr->pr_number,
                    'required_date'  => $pr->required_date?->format('d/m/Y') ?? '-',
                    'expired_date'   => $pr->expired_date?->format('d/m/Y') ?? '-',
                    'division'       => $pr->division ?: ($pr->warehouse?->name ?? '-'),
                    'notes'          => $pr->notes ?: '-',
                    'status'         => $pr->status_label,
                    'request_status' => $resolveRequestStatus($qtyPr, $qtyPo),
                    'created_date'   => ($pr->created_at ?? $pr->request_date)?->format('d/m/Y') ?? '-',
                    'approve_date'   => $pr->approved_at?->format('d/m/Y') ?? '-',
                    'approved_by'    => $pr->approver?->name ?? '-',
                ];
            });

            return [$columns, $rows, []];
        }

        $columns = [
            ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
            ['key' => 'division', 'label' => 'Divisi', 'align' => 'left', 'format' => 'text'],
            ['key' => 'pr_number', 'label' => 'No. PR', 'align' => 'left', 'format' => 'text'],
            ['key' => 'created_date', 'label' => 'Created Date', 'align' => 'center', 'format' => 'text'],
            ['key' => 'item_code', 'label' => 'Item Code', 'align' => 'left', 'format' => 'text'],
            ['key' => 'po_number', 'label' => 'No. PO', 'align' => 'left', 'format' => 'text'],
            ['key' => 'item_name', 'label' => 'Item Name', 'align' => 'left', 'format' => 'text'],
            ['key' => 'uom', 'label' => 'UOM', 'align' => 'center', 'format' => 'text'],
            ['key' => 'qty_pr', 'label' => 'QTY PR', 'align' => 'right', 'format' => 'number'],
            ['key' => 'qty_po_closing', 'label' => 'QTY PO CLOSING', 'align' => 'right', 'format' => 'number'],
            ['key' => 'qty_os', 'label' => 'QTY O/S', 'align' => 'right', 'format' => 'number'],
            ['key' => 'notes', 'label' => 'NOTES', 'align' => 'left', 'format' => 'text'],
            ['key' => 'status', 'label' => 'STATUS', 'align' => 'center', 'format' => 'text'],
            ['key' => 'request_status', 'label' => 'REQUEST STATUS', 'align' => 'center', 'format' => 'text'],
        ];

        $rows = collect();
        $no = 1;
        foreach ($prs as $pr) {
            foreach ($pr->items as $item) {
                $qtyPr = (float) $item->qty;
                $qtyPo = (float) $item->qty_ordered;
                $qtyOs = max(0, $qtyPr - $qtyPo);

                $poNumbers = $pr->purchaseOrders
                    ->filter(function ($po) use ($item) {
                        return $po->items->contains(function ($poItem) use ($item) {
                            if ($item->product_id && $poItem->product_id == $item->product_id) {
                                return true;
                            }
                            if ($item->fixed_asset_id && $poItem->fixed_asset_id == $item->fixed_asset_id) {
                                return true;
                            }
                            return false;
                        });
                    })
                    ->pluck('po_number')
                    ->unique()
                    ->implode(', ');

                $rows->push([
                    'no'             => $no++,
                    'division'       => $pr->division ?: ($pr->warehouse?->name ?? '-'),
                    'pr_number'      => $pr->pr_number,
                    'created_date'   => ($pr->created_at ?? $pr->request_date)?->format('d/m/Y') ?? '-',
                    'item_code'      => $item->product?->sku ?? $item->fixedAsset?->asset_code ?? '-',
                    'po_number'      => $poNumbers !== '' ? $poNumbers : '-',
                    'item_name'      => $item->product?->name ?? $item->fixedAsset?->name ?? '-',
                    'uom'            => $item->product?->unit ?? 'unit',
                    'qty_pr'         => $qtyPr,
                    'qty_po_closing' => $qtyPo,
                    'qty_os'         => $qtyOs,
                    'notes'          => $item->notes ?: ($pr->notes ?: '-'),
                    'status'         => $pr->status_label,
                    'request_status' => $resolveRequestStatus($qtyPr, $qtyPo),
                ]);
            }
        }

        $totals = [
            'qty_pr'         => $rows->sum('qty_pr'),
            'qty_po_closing' => $rows->sum('qty_po_closing'),
            'qty_os'         => $rows->sum('qty_os'),
        ];

        return [$columns, $rows, $totals];
    }

    private function queryPoReport(string $reportType, string $dateFrom, string $dateTo, string $supplierId, string $status, string $search): array
    {
        $pos = PurchaseOrder::with(['supplier', 'purchaseRequest', 'goodsReceipts.items', 'items.product', 'items.fixedAsset'])
            ->whereDate('order_date', '>=', $dateFrom)
            ->whereDate('order_date', '<=', $dateTo)
            ->when($supplierId !== '', fn($q) => $q->where('supplier_id', $supplierId))
            ->when($status !== '', fn($q) => $q->where('status', $status))
            ->when($search !== '', fn($q) => $this->applyDocSearch($q, 'po_number', $search))
            ->orderBy('order_date')
            ->orderBy('id')
            ->get();

        $resolveFulfillStatus = static function (float $qtyPo, float $qtyPb): string {
            if ($qtyPo <= 0 || $qtyPb <= 0) {
                return 'Open';
            }
            return $qtyPb >= $qtyPo ? 'Closed' : 'Partial';
        };

        if ($reportType === 'summary') {
            $columns = [
                ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
                ['key' => 'po_number', 'label' => 'No. PO', 'align' => 'left', 'format' => 'text'],
                ['key' => 'order_date', 'label' => 'Tgl PO', 'align' => 'center', 'format' => 'text'],
                ['key' => 'pr_number', 'label' => 'No. PR', 'align' => 'left', 'format' => 'text'],
                ['key' => 'supplier', 'label' => 'Supplier', 'align' => 'left', 'format' => 'text'],
                ['key' => 'notes', 'label' => 'Notes', 'align' => 'left', 'format' => 'text'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'center', 'format' => 'text'],
                ['key' => 'order_status', 'label' => 'Order Status', 'align' => 'center', 'format' => 'text'],
                ['key' => 'total_qty', 'label' => 'Total Qty', 'align' => 'right', 'format' => 'number'],
                ['key' => 'subtotal', 'label' => 'Subtotal', 'align' => 'right', 'format' => 'number'],
                ['key' => 'discount_amount', 'label' => 'Diskon', 'align' => 'right', 'format' => 'number'],
                ['key' => 'tax_amount', 'label' => 'PPN', 'align' => 'right', 'format' => 'number'],
                ['key' => 'total_amount', 'label' => 'Grand Total', 'align' => 'right', 'format' => 'number'],
                ['key' => 'created_date', 'label' => 'Created Date', 'align' => 'center', 'format' => 'text'],
            ];
            $rows = $pos->values()->map(function ($po, $i) use ($resolveFulfillStatus) {
                $qtyPo = (float) $po->items->sum('qty_ordered');
                $qtyPb = (float) $po->goodsReceipts->flatMap->items->sum('qty_received');
                return [
                    'no'              => $i + 1,
                    'po_number'       => $po->po_number,
                    'order_date'      => $po->order_date?->format('d/m/Y') ?? '-',
                    'pr_number'       => $po->purchaseRequest?->pr_number ?? '-',
                    'supplier'        => $po->supplier?->name ?? '-',
                    'notes'           => $po->notes ?: '-',
                    'status'          => $po->status_label,
                    'order_status'    => $resolveFulfillStatus($qtyPo, $qtyPb),
                    'total_qty'       => $qtyPo,
                    'subtotal'        => (float) $po->subtotal,
                    'discount_amount' => (float) $po->discount_amount,
                    'tax_amount'      => (float) $po->tax_amount,
                    'total_amount'    => (float) $po->total_amount,
                    'created_date'    => ($po->created_at ?? $po->order_date)?->format('d/m/Y') ?? '-',
                ];
            });
            $totals = [
                'total_qty'       => $rows->sum('total_qty'),
                'subtotal'        => $rows->sum('subtotal'),
                'discount_amount' => $rows->sum('discount_amount'),
                'tax_amount'      => $rows->sum('tax_amount'),
                'total_amount'    => $rows->sum('total_amount'),
            ];
            return [$columns, $rows, $totals];
        }

        $columns = [
            ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
            ['key' => 'po_number', 'label' => 'No. PO', 'align' => 'left', 'format' => 'text'],
            ['key' => 'created_date', 'label' => 'Created Date', 'align' => 'center', 'format' => 'text'],
            ['key' => 'pr_number', 'label' => 'No. PR', 'align' => 'left', 'format' => 'text'],
            ['key' => 'supplier', 'label' => 'Supplier', 'align' => 'left', 'format' => 'text'],
            ['key' => 'item_code', 'label' => 'Item Code', 'align' => 'left', 'format' => 'text'],
            ['key' => 'item_name', 'label' => 'Item Name', 'align' => 'left', 'format' => 'text'],
            ['key' => 'uom', 'label' => 'UOM', 'align' => 'center', 'format' => 'text'],
            ['key' => 'qty_po', 'label' => 'QTY PO', 'align' => 'right', 'format' => 'number'],
            ['key' => 'qty_pb', 'label' => 'QTY PB CLOSING', 'align' => 'right', 'format' => 'number'],
            ['key' => 'qty_os', 'label' => 'QTY O/S', 'align' => 'right', 'format' => 'number'],
            ['key' => 'unit_price', 'label' => 'Harga Satuan', 'align' => 'right', 'format' => 'number'],
            ['key' => 'discount_percent', 'label' => 'Disc (%)', 'align' => 'center', 'format' => 'text'],
            ['key' => 'subtotal', 'label' => 'Subtotal', 'align' => 'right', 'format' => 'number'],
            ['key' => 'notes', 'label' => 'NOTES', 'align' => 'left', 'format' => 'text'],
            ['key' => 'status', 'label' => 'STATUS', 'align' => 'center', 'format' => 'text'],
            ['key' => 'order_status', 'label' => 'ORDER STATUS', 'align' => 'center', 'format' => 'text'],
        ];
        $rows = collect();
        $no = 1;
        foreach ($pos as $po) {
            $grItemsByPoItem = $po->goodsReceipts->flatMap->items->groupBy('purchase_order_item_id');
            foreach ($po->items as $item) {
                $qtyPo = (float) $item->qty_ordered;
                $qtyPb = (float) ($grItemsByPoItem->get($item->id)?->sum('qty_received') ?? 0);
                $rows->push([
                    'no'               => $no++,
                    'po_number'        => $po->po_number,
                    'created_date'     => ($po->created_at ?? $po->order_date)?->format('d/m/Y') ?? '-',
                    'pr_number'        => $po->purchaseRequest?->pr_number ?? '-',
                    'supplier'         => $po->supplier?->name ?? '-',
                    'item_code'        => $item->product?->sku ?? $item->fixedAsset?->asset_code ?? '-',
                    'item_name'        => $item->product?->name ?? $item->fixedAsset?->name ?? '-',
                    'uom'              => $item->product?->unit ?? 'unit',
                    'qty_po'           => $qtyPo,
                    'qty_pb'           => $qtyPb,
                    'qty_os'           => max(0, $qtyPo - $qtyPb),
                    'unit_price'       => (float) $item->unit_price,
                    'discount_percent' => ((float) $item->discount_percent) > 0 ? fmt_pct($item->discount_percent) . '%' : '-',
                    'subtotal'         => (float) $item->subtotal,
                    'notes'            => $po->notes ?: '-',
                    'status'           => $po->status_label,
                    'order_status'     => $resolveFulfillStatus($qtyPo, $qtyPb),
                ]);
            }
        }
        $totals = [
            'qty_po'   => $rows->sum('qty_po'),
            'qty_pb'   => $rows->sum('qty_pb'),
            'qty_os'   => $rows->sum('qty_os'),
            'subtotal' => $rows->sum('subtotal'),
        ];
        return [$columns, $rows, $totals];
    }

    private function queryPoStatusReport(string $reportType, string $dateFrom, string $dateTo, string $supplierId, string $status, string $search): array
    {
        $pos = PurchaseOrder::with([
            'supplier',
            'purchaseRequest',
            'items.product',
            'items.fixedAsset',
            'goodsReceipts.items',
            'invoices.items',
            'invoices.payments',
            'returns.items',
        ])
            ->whereDate('order_date', '>=', $dateFrom)
            ->whereDate('order_date', '<=', $dateTo)
            ->when($supplierId !== '', fn($q) => $q->where('supplier_id', $supplierId))
            ->when($status !== '', fn($q) => $q->where('status', $status))
            ->when($search !== '', fn($q) => $this->applyDocSearch($q, 'po_number', $search))
            ->orderBy('order_date')
            ->orderBy('id')
            ->get();

        if ($reportType === 'summary') {
            $columns = [
                ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
                ['key' => 'po_number', 'label' => 'No. PO', 'align' => 'left', 'format' => 'text'],
                ['key' => 'order_date', 'label' => 'Tgl PO', 'align' => 'center', 'format' => 'text'],
                ['key' => 'pr_number', 'label' => 'No. PR', 'align' => 'left', 'format' => 'text'],
                ['key' => 'supplier', 'label' => 'Supplier', 'align' => 'left', 'format' => 'text'],
                ['key' => 'status', 'label' => 'Status PO', 'align' => 'center', 'format' => 'text'],
                ['key' => 'qty_ordered', 'label' => 'QTY Order', 'align' => 'right', 'format' => 'number'],
                ['key' => 'qty_received', 'label' => 'QTY PB', 'align' => 'right', 'format' => 'number'],
                ['key' => 'qty_remaining', 'label' => 'QTY O/S', 'align' => 'right', 'format' => 'number'],
                ['key' => 'qty_returned', 'label' => 'QTY Retur', 'align' => 'right', 'format' => 'number'],
                ['key' => 'qty_invoiced', 'label' => 'QTY Invoice', 'align' => 'right', 'format' => 'number'],
                ['key' => 'total_amount', 'label' => 'Nilai PO', 'align' => 'right', 'format' => 'number'],
                ['key' => 'total_invoiced', 'label' => 'Total Tagihan', 'align' => 'right', 'format' => 'number'],
                ['key' => 'total_paid', 'label' => 'Sudah Dibayar', 'align' => 'right', 'format' => 'number'],
                ['key' => 'outstanding', 'label' => 'Sisa Hutang', 'align' => 'right', 'format' => 'number'],
                ['key' => 'payment_status', 'label' => 'Status Bayar', 'align' => 'center', 'format' => 'text'],
            ];

            $rows = $pos->values()->map(function ($po, $i) {
                $qtyOrdered  = (float) $po->items->sum('qty_ordered');
                $qtyReceived = (float) $po->goodsReceipts->flatMap->items->sum('qty_received');
                $qtyReturned = (float) $po->returns->where('status', 'completed')
                    ->flatMap->items->where('source_type', 'accepted')->sum('qty');
                $qtyInvoiced = (float) $po->invoices->flatMap->items->sum('qty_invoiced');

                $totalInvoiced = (float) $po->invoices->sum('effective_total_amount');
                $totalPaid     = (float) $po->invoices->sum('total_paid');
                $outstanding   = max(0, $totalInvoiced - $totalPaid);

                $paymentStatus = 'Belum Ada Invoice';
                if ($totalInvoiced > 0) {
                    if ($outstanding <= 0.01) {
                        $paymentStatus = 'Lunas';
                    } elseif ($totalPaid > 0) {
                        $paymentStatus = 'Sebagian';
                    } else {
                        $paymentStatus = 'Belum Dibayar';
                    }
                }

                return [
                    'no'             => $i + 1,
                    'po_number'      => $po->po_number,
                    'order_date'     => $po->order_date?->format('d/m/Y') ?? '-',
                    'pr_number'      => $po->purchaseRequest?->pr_number ?? '-',
                    'supplier'       => $po->supplier?->name ?? '-',
                    'status'         => $po->status_label,
                    'qty_ordered'    => $qtyOrdered,
                    'qty_received'   => $qtyReceived,
                    'qty_remaining'  => max(0, $qtyOrdered - $qtyReceived),
                    'qty_returned'   => $qtyReturned,
                    'qty_invoiced'   => $qtyInvoiced,
                    'total_amount'   => (float) $po->total_amount,
                    'total_invoiced' => $totalInvoiced,
                    'total_paid'     => $totalPaid,
                    'outstanding'    => $outstanding,
                    'payment_status' => $paymentStatus,
                ];
            });

            $totals = [
                'qty_ordered'    => $rows->sum('qty_ordered'),
                'qty_received'   => $rows->sum('qty_received'),
                'qty_remaining'  => $rows->sum('qty_remaining'),
                'qty_returned'   => $rows->sum('qty_returned'),
                'qty_invoiced'   => $rows->sum('qty_invoiced'),
                'total_amount'   => $rows->sum('total_amount'),
                'total_invoiced' => $rows->sum('total_invoiced'),
                'total_paid'     => $rows->sum('total_paid'),
                'outstanding'    => $rows->sum('outstanding'),
            ];

            return [$columns, $rows, $totals];
        }

        $columns = [
            ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
            ['key' => 'po_number', 'label' => 'No. PO', 'align' => 'left', 'format' => 'text'],
            ['key' => 'created_date', 'label' => 'Created Date', 'align' => 'center', 'format' => 'text'],
            ['key' => 'pr_number', 'label' => 'No. PR', 'align' => 'left', 'format' => 'text'],
            ['key' => 'supplier', 'label' => 'Supplier', 'align' => 'left', 'format' => 'text'],
            ['key' => 'item_code', 'label' => 'Item Code', 'align' => 'left', 'format' => 'text'],
            ['key' => 'item_name', 'label' => 'Item Name', 'align' => 'left', 'format' => 'text'],
            ['key' => 'uom', 'label' => 'UOM', 'align' => 'center', 'format' => 'text'],
            ['key' => 'qty_ordered', 'label' => 'QTY Order', 'align' => 'right', 'format' => 'number'],
            ['key' => 'qty_received', 'label' => 'QTY PB Closing', 'align' => 'right', 'format' => 'number'],
            ['key' => 'qty_remaining', 'label' => 'QTY O/S', 'align' => 'right', 'format' => 'number'],
            ['key' => 'qty_returned', 'label' => 'QTY Retur', 'align' => 'right', 'format' => 'number'],
            ['key' => 'qty_invoiced', 'label' => 'QTY Invoice', 'align' => 'right', 'format' => 'number'],
            ['key' => 'unit_price', 'label' => 'Harga Satuan', 'align' => 'right', 'format' => 'number'],
            ['key' => 'discount_percent', 'label' => 'Disc (%)', 'align' => 'center', 'format' => 'text'],
            ['key' => 'subtotal', 'label' => 'Subtotal', 'align' => 'right', 'format' => 'number'],
            ['key' => 'status', 'label' => 'Status PO', 'align' => 'center', 'format' => 'text'],
        ];

        $rows = collect();
        $no = 1;
        foreach ($pos as $po) {
            $grItemsByPoItem = $po->goodsReceipts->flatMap->items->groupBy('purchase_order_item_id');
            $invItemsByPoItem = $po->invoices->flatMap->items->groupBy('purchase_order_item_id');
            $retQtyByProd = $po->returns->where('status', 'completed')
                ->flatMap->items->where('source_type', 'accepted')->groupBy('product_id');

            foreach ($po->items as $item) {
                $qtyOrdered  = (float) $item->qty_ordered;
                $qtyReceived = (float) ($grItemsByPoItem->get($item->id)?->sum('qty_received') ?? 0);
                $qtyInvoiced = (float) ($invItemsByPoItem->get($item->id)?->sum('qty_invoiced') ?? 0);
                $qtyReturned = $item->product_id ? (float) ($retQtyByProd->get($item->product_id)?->sum('qty') ?? 0) : 0;

                $rows->push([
                    'no'               => $no++,
                    'po_number'        => $po->po_number,
                    'created_date'     => ($po->created_at ?? $po->order_date)?->format('d/m/Y') ?? '-',
                    'pr_number'        => $po->purchaseRequest?->pr_number ?? '-',
                    'supplier'         => $po->supplier?->name ?? '-',
                    'item_code'        => $item->product?->sku ?? $item->fixedAsset?->asset_code ?? '-',
                    'item_name'        => $item->product?->name ?? $item->fixedAsset?->name ?? '-',
                    'uom'              => $item->product?->unit ?? 'unit',
                    'qty_ordered'      => $qtyOrdered,
                    'qty_received'     => $qtyReceived,
                    'qty_remaining'    => max(0, $qtyOrdered - $qtyReceived),
                    'qty_returned'     => $qtyReturned,
                    'qty_invoiced'     => $qtyInvoiced,
                    'unit_price'       => (float) $item->unit_price,
                    'discount_percent' => ((float) $item->discount_percent) > 0 ? fmt_pct($item->discount_percent) . '%' : '-',
                    'subtotal'         => (float) $item->subtotal,
                    'status'           => $po->status_label,
                ]);
            }
        }

        $totals = [
            'qty_ordered'   => $rows->sum('qty_ordered'),
            'qty_received'  => $rows->sum('qty_received'),
            'qty_remaining' => $rows->sum('qty_remaining'),
            'qty_returned'  => $rows->sum('qty_returned'),
            'qty_invoiced'  => $rows->sum('qty_invoiced'),
            'subtotal'      => $rows->sum('subtotal'),
        ];

        return [$columns, $rows, $totals];
    }

    private function queryPbReport(string $reportType, string $dateFrom, string $dateTo, string $supplierId, string $warehouseId, string $status, string $search): array
    {
        $pbs = GoodsReceipt::with(['purchaseOrder.supplier', 'warehouse', 'approvedBy', 'purchaseInvoice', 'items.purchaseOrderItem.product', 'items.purchaseOrderItem.fixedAsset'])
            ->whereDate('received_date', '>=', $dateFrom)
            ->whereDate('received_date', '<=', $dateTo)
            ->when($supplierId !== '', fn($q) => $q->whereHas('purchaseOrder', fn($po) => $po->where('supplier_id', $supplierId)))
            ->when($warehouseId !== '', fn($q) => $q->where('warehouse_id', $warehouseId))
            ->when($status !== '', fn($q) => $q->where('status', $status))
            ->when($search !== '', fn($q) => $this->applyDocSearch($q, 'receipt_number', $search))
            ->orderBy('received_date')
            ->orderBy('id')
            ->get();

        if ($reportType === 'summary') {
            $columns = [
                ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
                ['key' => 'receipt_number', 'label' => 'No. PB (LPB)', 'align' => 'left', 'format' => 'text'],
                ['key' => 'received_date', 'label' => 'Tgl Terima', 'align' => 'center', 'format' => 'text'],
                ['key' => 'po_number', 'label' => 'No. PO', 'align' => 'left', 'format' => 'text'],
                ['key' => 'supplier', 'label' => 'Supplier', 'align' => 'left', 'format' => 'text'],
                ['key' => 'warehouse', 'label' => 'Gudang', 'align' => 'left', 'format' => 'text'],
                ['key' => 'notes', 'label' => 'Notes', 'align' => 'left', 'format' => 'text'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'center', 'format' => 'text'],
                ['key' => 'billing_status', 'label' => 'Invoice Status', 'align' => 'center', 'format' => 'text'],
                ['key' => 'qty_good', 'label' => 'Qty Baik', 'align' => 'right', 'format' => 'number'],
                ['key' => 'qty_reject', 'label' => 'Qty Reject', 'align' => 'right', 'format' => 'number'],
                ['key' => 'total_value', 'label' => 'Total Nilai', 'align' => 'right', 'format' => 'number'],
                ['key' => 'created_date', 'label' => 'Created Date', 'align' => 'center', 'format' => 'text'],
                ['key' => 'approve_date', 'label' => 'Approve Date', 'align' => 'center', 'format' => 'text'],
                ['key' => 'approved_by', 'label' => 'Approved By', 'align' => 'left', 'format' => 'text'],
            ];
            $rows = $pbs->values()->map(function ($pb, $i) {
                $totalVal = $pb->items->sum(fn($it) => (float) $it->qty_received * (float) $it->unit_cost);
                return [
                    'no'             => $i + 1,
                    'receipt_number' => $pb->receipt_number,
                    'received_date'  => $pb->received_date?->format('d/m/Y') ?? '-',
                    'po_number'      => $pb->purchaseOrder?->po_number ?? '-',
                    'supplier'       => $pb->purchaseOrder?->supplier?->name ?? '-',
                    'warehouse'      => $pb->warehouse?->name ?? '-',
                    'notes'          => $pb->notes ?: '-',
                    'status'         => $pb->status_label,
                    'billing_status' => $pb->is_invoiced ? ($pb->purchaseInvoice?->invoice_number ?? 'Invoiced') : 'Open',
                    'qty_good'       => (float) $pb->items->sum('qty_received'),
                    'qty_reject'     => (float) $pb->items->sum('qty_rejected'),
                    'total_value'    => (float) $totalVal,
                    'created_date'   => ($pb->created_at ?? $pb->received_date)?->format('d/m/Y') ?? '-',
                    'approve_date'   => $pb->approved_at?->format('d/m/Y') ?? '-',
                    'approved_by'    => $pb->approvedBy?->name ?? '-',
                ];
            });
            $totals = [
                'qty_good'    => $rows->sum('qty_good'),
                'qty_reject'  => $rows->sum('qty_reject'),
                'total_value' => $rows->sum('total_value'),
            ];
            return [$columns, $rows, $totals];
        }

        $columns = [
            ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
            ['key' => 'receipt_number', 'label' => 'No. PB (LPB)', 'align' => 'left', 'format' => 'text'],
            ['key' => 'created_date', 'label' => 'Created Date', 'align' => 'center', 'format' => 'text'],
            ['key' => 'po_number', 'label' => 'No. PO', 'align' => 'left', 'format' => 'text'],
            ['key' => 'supplier', 'label' => 'Supplier', 'align' => 'left', 'format' => 'text'],
            ['key' => 'warehouse', 'label' => 'Gudang', 'align' => 'left', 'format' => 'text'],
            ['key' => 'item_code', 'label' => 'Item Code', 'align' => 'left', 'format' => 'text'],
            ['key' => 'item_name', 'label' => 'Item Name', 'align' => 'left', 'format' => 'text'],
            ['key' => 'uom', 'label' => 'UOM', 'align' => 'center', 'format' => 'text'],
            ['key' => 'qty_good', 'label' => 'Qty Baik', 'align' => 'right', 'format' => 'number'],
            ['key' => 'qty_reject', 'label' => 'Qty Reject', 'align' => 'right', 'format' => 'number'],
            ['key' => 'unit_cost', 'label' => 'Harga Satuan', 'align' => 'right', 'format' => 'number'],
            ['key' => 'subtotal', 'label' => 'Subtotal', 'align' => 'right', 'format' => 'number'],
            ['key' => 'notes', 'label' => 'NOTES', 'align' => 'left', 'format' => 'text'],
            ['key' => 'status', 'label' => 'STATUS', 'align' => 'center', 'format' => 'text'],
        ];
        $rows = collect();
        $no = 1;
        foreach ($pbs as $pb) {
            foreach ($pb->items as $item) {
                $qtyGood = (float) $item->qty_received;
                $unitCost = (float) $item->unit_cost;
                $poItem = $item->purchaseOrderItem;
                $rows->push([
                    'no'             => $no++,
                    'receipt_number' => $pb->receipt_number,
                    'created_date'   => ($pb->created_at ?? $pb->received_date)?->format('d/m/Y') ?? '-',
                    'po_number'      => $pb->purchaseOrder?->po_number ?? '-',
                    'supplier'       => $pb->purchaseOrder?->supplier?->name ?? '-',
                    'warehouse'      => $pb->warehouse?->name ?? '-',
                    'item_code'      => $poItem?->product?->sku ?? $poItem?->fixedAsset?->asset_code ?? '-',
                    'item_name'      => $poItem?->product?->name ?? $poItem?->fixedAsset?->name ?? '-',
                    'uom'            => $poItem?->product?->unit ?? 'unit',
                    'qty_good'       => $qtyGood,
                    'qty_reject'     => (float) $item->qty_rejected,
                    'unit_cost'      => $unitCost,
                    'subtotal'       => $qtyGood * $unitCost,
                    'notes'          => $item->shortage_reason ?: ($pb->notes ?: '-'),
                    'status'         => $pb->status_label,
                ]);
            }
        }
        $totals = [
            'qty_good'   => $rows->sum('qty_good'),
            'qty_reject' => $rows->sum('qty_reject'),
            'subtotal'   => $rows->sum('subtotal'),
        ];
        return [$columns, $rows, $totals];
    }

    private function queryPiReport(string $reportType, string $dateFrom, string $dateTo, string $supplierId, string $status, string $search): array
    {
        $pis = PurchaseInvoice::with(['purchaseOrder.supplier', 'goodsReceipt', 'payments', 'items.product', 'items.fixedAsset'])
            ->whereDate('invoice_date', '>=', $dateFrom)
            ->whereDate('invoice_date', '<=', $dateTo)
            ->when($supplierId !== '', fn($q) => $q->whereHas('purchaseOrder', fn($po) => $po->where('supplier_id', $supplierId)))
            ->when($status !== '', fn($q) => $q->where('status', $status))
            ->when($search !== '', fn($q) => $this->applyDocSearch($q, 'invoice_number', $search))
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->get();

        if ($reportType === 'summary') {
            $columns = [
                ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
                ['key' => 'invoice_number', 'label' => 'No. PI', 'align' => 'left', 'format' => 'text'],
                ['key' => 'supplier_inv', 'label' => 'Inv Supplier', 'align' => 'left', 'format' => 'text'],
                ['key' => 'invoice_date', 'label' => 'Tgl Invoice', 'align' => 'center', 'format' => 'text'],
                ['key' => 'due_date', 'label' => 'Jatuh Tempo', 'align' => 'center', 'format' => 'text'],
                ['key' => 'po_number', 'label' => 'No. PO', 'align' => 'left', 'format' => 'text'],
                ['key' => 'pb_number', 'label' => 'No. PB', 'align' => 'left', 'format' => 'text'],
                ['key' => 'supplier', 'label' => 'Supplier', 'align' => 'left', 'format' => 'text'],
                ['key' => 'notes', 'label' => 'Notes', 'align' => 'left', 'format' => 'text'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'center', 'format' => 'text'],
                ['key' => 'dpp', 'label' => 'DPP', 'align' => 'right', 'format' => 'number'],
                ['key' => 'tax_amount', 'label' => 'PPN', 'align' => 'right', 'format' => 'number'],
                ['key' => 'total_amount', 'label' => 'Total Tagihan', 'align' => 'right', 'format' => 'number'],
                ['key' => 'total_paid', 'label' => 'Dibayar', 'align' => 'right', 'format' => 'number'],
                ['key' => 'outstanding', 'label' => 'Sisa Hutang', 'align' => 'right', 'format' => 'number'],
                ['key' => 'created_date', 'label' => 'Created Date', 'align' => 'center', 'format' => 'text'],
            ];
            $rows = $pis->values()->map(fn($pi, $i) => [
                'no'             => $i + 1,
                'invoice_number' => $pi->invoice_number,
                'supplier_inv'   => $pi->supplier_invoice_number ?: '-',
                'invoice_date'   => $pi->invoice_date?->format('d/m/Y') ?? '-',
                'due_date'       => $pi->due_date?->format('d/m/Y') ?? '-',
                'po_number'      => $pi->purchaseOrder?->po_number ?? '-',
                'pb_number'      => $pi->goodsReceipt?->receipt_number ?? '-',
                'supplier'       => $pi->purchaseOrder?->supplier?->name ?? '-',
                'notes'          => $pi->notes ?: '-',
                'status'         => $pi->status_label,
                'dpp'            => (float) $pi->amount,
                'tax_amount'     => (float) $pi->tax_amount,
                'total_amount'   => (float) $pi->total_amount,
                'total_paid'     => (float) $pi->total_paid,
                'outstanding'    => (float) $pi->outstanding_amount,
                'created_date'   => ($pi->created_at ?? $pi->invoice_date)?->format('d/m/Y') ?? '-',
            ]);
            $totals = [
                'dpp'          => $rows->sum('dpp'),
                'tax_amount'   => $rows->sum('tax_amount'),
                'total_amount' => $rows->sum('total_amount'),
                'total_paid'   => $rows->sum('total_paid'),
                'outstanding'  => $rows->sum('outstanding'),
            ];
            return [$columns, $rows, $totals];
        }

        $columns = [
            ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
            ['key' => 'invoice_number', 'label' => 'No. PI', 'align' => 'left', 'format' => 'text'],
            ['key' => 'created_date', 'label' => 'Created Date', 'align' => 'center', 'format' => 'text'],
            ['key' => 'po_number', 'label' => 'No. PO', 'align' => 'left', 'format' => 'text'],
            ['key' => 'pb_number', 'label' => 'No. PB', 'align' => 'left', 'format' => 'text'],
            ['key' => 'supplier', 'label' => 'Supplier', 'align' => 'left', 'format' => 'text'],
            ['key' => 'item_code', 'label' => 'Item Code', 'align' => 'left', 'format' => 'text'],
            ['key' => 'item_name', 'label' => 'Item Name', 'align' => 'left', 'format' => 'text'],
            ['key' => 'uom', 'label' => 'UOM', 'align' => 'center', 'format' => 'text'],
            ['key' => 'qty', 'label' => 'QTY', 'align' => 'right', 'format' => 'number'],
            ['key' => 'unit_price', 'label' => 'Harga Satuan', 'align' => 'right', 'format' => 'number'],
            ['key' => 'discount_percent', 'label' => 'Disc (%)', 'align' => 'center', 'format' => 'text'],
            ['key' => 'subtotal', 'label' => 'Subtotal (DPP)', 'align' => 'right', 'format' => 'number'],
            ['key' => 'tax_amount', 'label' => 'PPN', 'align' => 'right', 'format' => 'number'],
            ['key' => 'total', 'label' => 'Total', 'align' => 'right', 'format' => 'number'],
            ['key' => 'status', 'label' => 'STATUS', 'align' => 'center', 'format' => 'text'],
        ];
        $rows = collect();
        $no = 1;
        foreach ($pis as $pi) {
            foreach ($pi->items as $item) {
                $sub = (float) $item->subtotal;
                $tax = (float) $item->tax_amount;
                $rows->push([
                    'no'               => $no++,
                    'invoice_number'   => $pi->invoice_number,
                    'created_date'     => ($pi->created_at ?? $pi->invoice_date)?->format('d/m/Y') ?? '-',
                    'po_number'        => $pi->purchaseOrder?->po_number ?? '-',
                    'pb_number'        => $pi->goodsReceipt?->receipt_number ?? '-',
                    'supplier'         => $pi->purchaseOrder?->supplier?->name ?? '-',
                    'item_code'        => $item->product?->sku ?? $item->fixedAsset?->asset_code ?? '-',
                    'item_name'        => $item->product?->name ?? $item->fixedAsset?->name ?? '-',
                    'uom'              => $item->product?->unit ?? 'unit',
                    'qty'              => (float) $item->qty_invoiced,
                    'unit_price'       => (float) $item->unit_price,
                    'discount_percent' => ((float) $item->discount_percent) > 0 ? fmt_pct($item->discount_percent) . '%' : '-',
                    'subtotal'         => $sub,
                    'tax_amount'       => $tax,
                    'total'            => $sub + $tax,
                    'status'           => $pi->status_label,
                ]);
            }
        }
        $totals = [
            'qty'        => $rows->sum('qty'),
            'subtotal'   => $rows->sum('subtotal'),
            'tax_amount' => $rows->sum('tax_amount'),
            'total'      => $rows->sum('total'),
        ];
        return [$columns, $rows, $totals];
    }
}
