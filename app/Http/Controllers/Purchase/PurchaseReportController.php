<?php

namespace App\Http\Controllers\Purchase;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use App\Models\PurchasePayment;
use App\Models\Supplier;
use App\Traits\ExportsPdfDocument;
use App\Traits\HasListFilters;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseReportController extends Controller
{
    use HasListFilters, ExportsPdfDocument;

    /**
     * Laporan Monitoring Fulfillment Purchase Order (PO -> LPB -> Retur -> Invoice -> Pembayaran)
     */
    public function fulfillment(Request $request): View
    {
        return view('purchase.reports.fulfillment', $this->fulfillmentData($request));
    }

    public function fulfillmentPdf(Request $request)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to')) {
            return redirect()->route('purchase.reports.fulfillment')
                ->with('error', 'Silakan isi Tanggal Mulai dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->fulfillmentData($request, true);
        $filename = "Status-Pemenuhan-PO-{$data['dateFrom']}-sd-{$data['dateTo']}";

        return $this->streamPdf('pdf.purchase-fulfillment', $data, $filename, 'a4', 'landscape');
    }

    public function fulfillmentExcel(Request $request)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to')) {
            return redirect()->route('purchase.reports.fulfillment')
                ->with('error', 'Silakan isi Tanggal Mulai dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->fulfillmentData($request, true);
        $filename = "Status-Pemenuhan-PO-{$data['dateFrom']}-sd-{$data['dateTo']}.xls";

        $html = view('purchase.reports.fulfillment-excel', $data)->render();

        return response("\xEF\xBB\xBF" . $html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }

    private function fulfillmentData(Request $request, bool $forceLoad = false): array
    {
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
                'orders'                 => collect(),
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
            'orders'                 => $orders,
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

        return response("\xEF\xBB\xBF" . $html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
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
}
