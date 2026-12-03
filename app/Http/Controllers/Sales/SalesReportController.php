<?php

namespace App\Http\Controllers\Sales;

use App\Enums\DeliveryStatus;
use App\Enums\SalesInvoiceStatus;
use App\Enums\SalesOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\SalesPayment;
use App\Models\Warehouse;
use App\Services\XlsxExportService;
use App\Traits\ExportsPdfDocument;
use App\Traits\HasListFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalesReportController extends Controller
{
    use HasListFilters, ExportsPdfDocument;

    public function lookupDocuments(Request $request): JsonResponse
    {
        $docKey      = (string) $request->input('doc_key', 'so');
        $dateFrom    = trim((string) $request->input('date_from', ''));
        $dateTo      = trim((string) $request->input('date_to', ''));
        $customerId  = trim((string) $request->input('customer_id', ''));
        $warehouseId = trim((string) $request->input('warehouse_id', ''));
        $status      = trim((string) $request->input('status', ''));

        $items = match ($docKey) {
            'so' => SalesOrder::with('customer')
                ->when($dateFrom !== '', fn($q) => $q->whereDate('order_date', '>=', $dateFrom))
                ->when($dateTo !== '', fn($q) => $q->whereDate('order_date', '<=', $dateTo))
                ->when($customerId !== '', fn($q) => $q->where('customer_id', $customerId))
                ->when($status !== '', fn($q) => $q->where('status', $status))
                ->orderByDesc('order_date')
                ->orderByDesc('id')
                ->limit(300)
                ->get()
                ->map(fn($r) => [
                    'number' => $r->so_number,
                    'date'   => $r->order_date?->format('d/m/Y') ?? '-',
                    'party'  => $r->customer?->name ?? '-',
                    'status' => $r->status_label,
                ]),
            'sj' => Delivery::with(['salesOrder.customer', 'warehouse'])
                ->when($dateFrom !== '', fn($q) => $q->whereDate('delivery_date', '>=', $dateFrom))
                ->when($dateTo !== '', fn($q) => $q->whereDate('delivery_date', '<=', $dateTo))
                ->when($customerId !== '', fn($q) => $q->whereHas('salesOrder', fn($so) => $so->where('customer_id', $customerId)))
                ->when($warehouseId !== '', fn($q) => $q->where('warehouse_id', $warehouseId))
                ->when($status !== '', fn($q) => $q->where('status', $status))
                ->orderByDesc('delivery_date')
                ->orderByDesc('id')
                ->limit(300)
                ->get()
                ->map(fn($r) => [
                    'number' => $r->delivery_number,
                    'date'   => $r->delivery_date?->format('d/m/Y') ?? '-',
                    'party'  => ($r->recipient_name ?? $r->salesOrder?->customer?->name ?? '-') . ($r->warehouse ? ' · ' . $r->warehouse->name : ''),
                    'status' => $r->status_label,
                ]),
            'si', 'recap', 'omset' => SalesInvoice::with('salesOrder.customer')
                ->when($dateFrom !== '', fn($q) => $q->whereDate('invoice_date', '>=', $dateFrom))
                ->when($dateTo !== '', fn($q) => $q->whereDate('invoice_date', '<=', $dateTo))
                ->when($customerId !== '', fn($q) => $q->whereHas('salesOrder', fn($so) => $so->where('customer_id', $customerId)))
                ->when(
                    $status !== '',
                    fn($q) => $q->where('status', $status),
                    fn($q) => $docKey === 'si' ? $q : $q->whereNotIn('status', ['draft'])
                )
                ->orderByDesc('invoice_date')
                ->orderByDesc('id')
                ->limit(300)
                ->get()
                ->map(fn($r) => [
                    'number' => $r->invoice_number,
                    'date'   => $r->invoice_date?->format('d/m/Y') ?? '-',
                    'party'  => $r->salesOrder?->customer?->name ?? '-',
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
     * Laporan Monitoring Fulfillment Sales Order (SO -> SJ -> Retur -> Invoice -> Pembayaran)
     */
    public function fulfillment(Request $request): View
    {
        return view('sales.reports.fulfillment', $this->fulfillmentData($request));
    }

    public function fulfillmentPdf(Request $request)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to')) {
            return redirect()->route('sales.reports.fulfillment')
                ->with('error', 'Silakan isi Tanggal Mulai dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->fulfillmentData($request, true);
        $filename = "Status-Pemenuhan-SO-{$data['dateFrom']}-sd-{$data['dateTo']}";

        return $this->streamPdf('pdf.sales-fulfillment', $data, $filename, 'a4', 'landscape');
    }

    public function fulfillmentExcel(Request $request)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to')) {
            return redirect()->route('sales.reports.fulfillment')
                ->with('error', 'Silakan isi Tanggal Mulai dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->fulfillmentData($request, true);
        $filename = "Status-Pemenuhan-SO-{$data['dateFrom']}-sd-{$data['dateTo']}.xls";

        $html = view('sales.reports.fulfillment-excel', $data)->render();

        return app(\App\Services\XlsxExportService::class)->downloadFromHtml($html, $filename, 'Pemenuhan SO');
    }

    private function fulfillmentData(Request $request, bool $forceLoad = false): array
    {
        $dateFrom      = (string) $request->input('date_from', '');
        $dateTo        = (string) $request->input('date_to', '');
        $customerId    = (string) $request->input('customer_id', '');
        $status        = (string) $request->input('status', '');
        $paymentStatus = (string) $request->input('payment_status', '');
        $billingStatus = (string) $request->input('billing_status', '');
        $hasViewed     = $forceLoad || ($request->boolean('view') && $dateFrom !== '' && $dateTo !== '');

        $customers = Customer::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']);

        if (!$hasViewed) {
            return [
                'hasViewed'              => false,
                'orders'                 => collect(),
                'customers'              => $customers,
                'totalOrdersCount'       => 0,
                'totalOrdersAmount'      => 0.0,
                'totalInvoicedAmount'    => 0.0,
                'totalPaidAmount'        => 0.0,
                'totalOutstandingAmount' => 0.0,
                'dateFrom'               => $dateFrom,
                'dateTo'                 => $dateTo,
                'customerId'             => $customerId,
                'status'                 => $status,
                'paymentStatus'          => $paymentStatus,
                'billingStatus'          => $billingStatus,
            ];
        }

        $subQuery = SalesOrder::query()
            ->select('sales_orders.*')
            ->selectRaw('(SELECT COALESCE(SUM(qty_ordered), 0) FROM sales_order_items WHERE sales_order_items.sales_order_id = sales_orders.id) as qty_ordered_sum')
            ->selectRaw('(SELECT COALESCE(SUM(di.qty_delivered), 0) FROM delivery_items di JOIN deliveries d ON d.id = di.delivery_id WHERE d.sales_order_id = sales_orders.id) as qty_delivered_sum')
            ->selectRaw("(SELECT COALESCE(SUM(sri.qty), 0) FROM sales_return_items sri JOIN sales_returns sr ON sr.id = sri.sales_return_id JOIN deliveries d ON d.id = sr.delivery_id WHERE d.sales_order_id = sales_orders.id AND sr.status IN ('received', 'completed')) as qty_returned_sum")
            ->selectRaw('(SELECT COALESCE(SUM(sii.qty_invoiced), 0) FROM sales_invoice_items sii JOIN sales_invoices si ON si.id = sii.sales_invoice_id WHERE si.sales_order_id = sales_orders.id) as qty_invoiced_sum')
            ->selectRaw('(SELECT COALESCE(SUM(sii.reversed_qty), 0) FROM sales_invoice_items sii JOIN sales_invoices si ON si.id = sii.sales_invoice_id WHERE si.sales_order_id = sales_orders.id) as qty_reversed_sum')
            ->selectRaw('(SELECT COALESCE(SUM(si.total_amount), 0) FROM sales_invoices si WHERE si.sales_order_id = sales_orders.id) as total_invoice_sum')
            ->selectRaw('(SELECT COALESCE(SUM(CASE WHEN sii.qty_invoiced > 0 THEN ((sii.subtotal + sii.tax_amount) / sii.qty_invoiced) * (CASE WHEN sii.reversed_qty < sii.qty_invoiced THEN sii.reversed_qty ELSE sii.qty_invoiced END) ELSE 0 END), 0) FROM sales_invoice_items sii JOIN sales_invoices si ON si.id = sii.sales_invoice_id WHERE si.sales_order_id = sales_orders.id) as total_reversed_amount_sum')
            ->selectRaw('(SELECT COALESCE(SUM(sp.amount), 0) FROM sales_payments sp JOIN sales_invoices si ON si.id = sp.sales_invoice_id WHERE si.sales_order_id = sales_orders.id) as total_paid_sum');

        $query = SalesOrder::query()
            ->fromSub($subQuery, 'sales_orders')
            ->with([
                'customer',
                'items',
                'deliveries.items',
                'invoices.delivery',
                'invoices.payments',
                'invoices.items',
                'returns.delivery',
                'returns.items.product',
            ]);

        // Filter: customer_id, status, rentang tanggal
        $query = $this->applyFilter($query, $request, 'customer_id');
        $query = $this->applyFilter($query, $request, 'status');
        $query = $this->applyDateRange($query, $request, 'order_date', 'date_from', 'date_to');
        $query = $this->applySearch($query, $request, ['so_number', 'customer.name']);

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

        // Filter: status fulfillment / penagihan
        if ($request->filled('billing_status')) {
            $bs = $request->billing_status;
            if ($bs === 'unbilled') {
                $query->whereRaw('(qty_delivered_sum - qty_returned_sum) > 0 AND (qty_invoiced_sum - qty_reversed_sum) = 0');
            } elseif ($bs === 'partial_billed') {
                $query->whereRaw('(qty_invoiced_sum - qty_reversed_sum) > 0 AND (qty_invoiced_sum - qty_reversed_sum) < (qty_delivered_sum - qty_returned_sum)');
            } elseif ($bs === 'fully_billed') {
                $query->whereRaw('(qty_delivered_sum - qty_returned_sum) > 0 AND (qty_invoiced_sum - qty_reversed_sum) >= (qty_delivered_sum - qty_returned_sum)');
            }
        }

        // Default sort: order_date desc
        $query = $this->applySort($query, $request, ['order_date', 'so_number', 'total_amount', 'created_at'], 'order_date', 'desc');

        $transformOrder = function ($order) {
            $totalInvGross = (float) $order->total_invoice_sum;
            $totalReversed = (float) $order->total_reversed_amount_sum;
            $totalInvEffective = max(0, round($totalInvGross - $totalReversed, 2));
            $totalPaid = (float) $order->total_paid_sum;

            $order->effective_total_invoice = $totalInvEffective;
            $order->remaining_balance = max(0, round($totalInvEffective - $totalPaid, 2));

            // Net Qty (setelah dikurangi retur fisik dan reversed invoice)
            $qtyOrdered = (int) $order->qty_ordered_sum;
            $order->net_qty_delivered = max(0, (int) $order->qty_delivered_sum - (int) $order->qty_returned_sum);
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

            // Status Pengiriman Net
            $order->delivery_progress_percent = $qtyOrdered > 0 ? min(100, round(($order->net_qty_delivered / $qtyOrdered) * 100)) : 0;

            // Status Penagihan Net
            $order->invoice_progress_percent = $order->net_qty_delivered > 0 ? min(100, round(($order->net_qty_invoiced / $order->net_qty_delivered) * 100)) : 0;

            return $order;
        };

        if ($forceLoad) {
            $orders = $query->get()->transform($transformOrder);
        } else {
            $orders = $query->paginate($request->get('per_page', 10))->withQueryString();
            $orders->getCollection()->transform($transformOrder);
        }

        // Metrik Ringkasan (Executive Summary KPI Cards)
        $kpiQuery = SalesOrder::query();
        if ($request->filled('customer_id')) $kpiQuery->where('customer_id', $request->customer_id);
        if ($request->filled('status')) $kpiQuery->where('status', $request->status);
        if ($request->filled('date_from')) $kpiQuery->whereDate('order_date', '>=', $request->date_from);
        if ($request->filled('date_to')) $kpiQuery->whereDate('order_date', '<=', $request->date_to);

        $totalOrdersCount = (clone $kpiQuery)->count();
        $totalOrdersAmount = (clone $kpiQuery)->sum('total_amount');

        // Akumulasi invoice dan payments untuk filter saat ini (menggunakan effective_total_amount)
        $filteredSoIds = (clone $kpiQuery)->pluck('id');
        $filteredInvoices = SalesInvoice::with('items')
            ->whereNotIn('status', ['draft'])
            ->whereIn('sales_order_id', $filteredSoIds)
            ->get();
        $totalInvoicedAmount = (float) $filteredInvoices->sum('effective_total_amount');
        $totalPaidAmount = (float) SalesPayment::whereHas('salesInvoice', fn($q) => $q->whereIn('sales_order_id', $filteredSoIds))->sum('amount');
        $totalOutstandingAmount = max(0, round($totalInvoicedAmount - $totalPaidAmount, 2));

        return [
            'hasViewed'              => true,
            'orders'                 => $orders,
            'customers'              => $customers,
            'totalOrdersCount'       => $totalOrdersCount,
            'totalOrdersAmount'      => $totalOrdersAmount,
            'totalInvoicedAmount'    => $totalInvoicedAmount,
            'totalPaidAmount'        => $totalPaidAmount,
            'totalOutstandingAmount' => $totalOutstandingAmount,
            'dateFrom'               => $dateFrom,
            'dateTo'                 => $dateTo,
            'customerId'             => $customerId,
            'status'                 => $status,
            'paymentStatus'          => $paymentStatus,
            'billingStatus'          => $billingStatus,
        ];
    }

    /**
     * Rekap Penjualan per Barang (dengan Analisis HPP & Margin Kotor)
     */
    public function recapByProduct(Request $request): View
    {
        return view('sales.reports.document-report', $this->buildSalesReportData($request, 'recap'));
    }

    public function recapByProductPdf(Request $request)
    {
        return $this->exportSalesReportPdf($request, 'recap', 'sales.reports.recap-by-product');
    }

    public function recapByProductExcel(Request $request)
    {
        return $this->exportSalesReportExcel($request, 'recap', 'sales.reports.recap-by-product');
    }

    public function soReport(Request $request): View
    {
        return view('sales.reports.document-report', $this->buildSalesReportData($request, 'so'));
    }

    public function soReportPdf(Request $request)
    {
        return $this->exportSalesReportPdf($request, 'so', 'sales.reports.so');
    }

    public function soReportExcel(Request $request)
    {
        return $this->exportSalesReportExcel($request, 'so', 'sales.reports.so');
    }

    public function sjReport(Request $request): View
    {
        return view('sales.reports.document-report', $this->buildSalesReportData($request, 'sj'));
    }

    public function sjReportPdf(Request $request)
    {
        return $this->exportSalesReportPdf($request, 'sj', 'sales.reports.sj');
    }

    public function sjReportExcel(Request $request)
    {
        return $this->exportSalesReportExcel($request, 'sj', 'sales.reports.sj');
    }

    public function siReport(Request $request): View
    {
        return view('sales.reports.document-report', $this->buildSalesReportData($request, 'si'));
    }

    public function siReportPdf(Request $request)
    {
        return $this->exportSalesReportPdf($request, 'si', 'sales.reports.si');
    }

    public function siReportExcel(Request $request)
    {
        return $this->exportSalesReportExcel($request, 'si', 'sales.reports.si');
    }

    public function omsetReport(Request $request): View
    {
        return view('sales.reports.document-report', $this->buildSalesReportData($request, 'omset'));
    }

    public function omsetReportPdf(Request $request)
    {
        return $this->exportSalesReportPdf($request, 'omset', 'sales.reports.omset');
    }

    public function omsetReportExcel(Request $request)
    {
        return $this->exportSalesReportExcel($request, 'omset', 'sales.reports.omset');
    }

    private function exportSalesReportPdf(Request $request, string $docKey, string $redirectRoute)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to')) {
            return redirect()->route($redirectRoute)
                ->with('error', 'Silakan isi Tanggal Mulai dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->buildSalesReportData($request, $docKey, true);
        $typeSlug = $data['reportType'] === 'detail' ? 'Detail' : 'Summary';
        $filename = "Report-" . strtoupper($docKey) . "-{$typeSlug}-{$data['dateFrom']}-sd-{$data['dateTo']}";

        return $this->streamPdf('pdf.sales-document-report', $data, $filename, 'a4', 'landscape');
    }

    private function exportSalesReportExcel(Request $request, string $docKey, string $redirectRoute)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to')) {
            return redirect()->route($redirectRoute)
                ->with('error', 'Silakan isi Tanggal Mulai dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->buildSalesReportData($request, $docKey, true);
        $typeSlug = $data['reportType'] === 'detail' ? 'Detail' : 'Summary';
        $filename = "Report-" . strtoupper($docKey) . "-{$typeSlug}-{$data['dateFrom']}-sd-{$data['dateTo']}.xlsx";

        $html = view('sales.reports.document-report-excel', $data)->render();

        return app(XlsxExportService::class)->downloadFromHtml($html, $filename, 'Report ' . strtoupper($docKey));
    }

    private function buildSalesReportData(Request $request, string $docKey, bool $forceLoad = false): array
    {
        $reportType  = in_array($request->input('report_type'), ['summary', 'detail'], true)
            ? $request->input('report_type')
            : 'summary';
        $groupBy     = in_array($request->input('group_by'), ['by_customer', 'by_item'], true)
            ? $request->input('group_by')
            : 'by_customer';
        $dateFrom    = (string) $request->input('date_from', '');
        $dateTo      = (string) $request->input('date_to', '');
        $customerId  = (string) $request->input('customer_id', '');
        $warehouseId = (string) $request->input('warehouse_id', '');
        $productId   = (string) $request->input('product_id', '');
        $status      = (string) $request->input('status', '');
        $search      = trim((string) $request->input('q', ''));
        $hasViewed   = $forceLoad || ($request->boolean('view') && $dateFrom !== '' && $dateTo !== '');

        $meta = match ($docKey) {
            'so' => [
                'title'               => 'Report Sales Order (SO)',
                'subtitle'            => 'Rekapitulasi pesanan penjualan pelanggan berdasarkan periode',
                'route'               => 'sales.reports.so',
                'pdfRoute'            => 'sales.reports.so.pdf',
                'excelRoute'          => 'sales.reports.so.excel',
                'permission'          => 'sales.reports.so.view',
                'showGroupByFilter'   => false,
                'showCustomerFilter'  => true,
                'showWarehouseFilter' => false,
                'showProductFilter'   => false,
                'showStatusFilter'    => true,
                'showSearchDocFilter' => true,
                'searchLabel'         => 'No. SO',
                'statusEnum'          => SalesOrderStatus::class,
            ],
            'sj' => [
                'title'               => 'Report Surat Jalan (SJ)',
                'subtitle'            => 'Rekapitulasi pengiriman barang ke pelanggan berdasarkan periode',
                'route'               => 'sales.reports.sj',
                'pdfRoute'            => 'sales.reports.sj.pdf',
                'excelRoute'          => 'sales.reports.sj.excel',
                'permission'          => 'sales.reports.sj.view',
                'showGroupByFilter'   => false,
                'showCustomerFilter'  => true,
                'showWarehouseFilter' => true,
                'showProductFilter'   => false,
                'showStatusFilter'    => true,
                'showSearchDocFilter' => true,
                'searchLabel'         => 'No. SJ',
                'statusEnum'          => DeliveryStatus::class,
            ],
            'si' => [
                'title'               => 'Report Sales Invoice (SI)',
                'subtitle'            => 'Rekapitulasi faktur tagihan penjualan pelanggan berdasarkan periode',
                'route'               => 'sales.reports.si',
                'pdfRoute'            => 'sales.reports.si.pdf',
                'excelRoute'          => 'sales.reports.si.excel',
                'permission'          => 'sales.reports.si.view',
                'showGroupByFilter'   => false,
                'showCustomerFilter'  => true,
                'showWarehouseFilter' => false,
                'showProductFilter'   => false,
                'showStatusFilter'    => true,
                'showSearchDocFilter' => true,
                'searchLabel'         => 'No. SI',
                'statusEnum'          => SalesInvoiceStatus::class,
            ],
            'recap' => [
                'title'               => 'Report Rekapitulasi Penjualan',
                'subtitle'            => 'Rekapitulasi penjualan dikelompokkan By Customer atau By Item berdasarkan periode',
                'route'               => 'sales.reports.recap-by-product',
                'pdfRoute'            => 'sales.reports.recap-by-product.pdf',
                'excelRoute'          => 'sales.reports.recap-by-product.excel',
                'permission'          => 'sales.reports.recap-by-product.view',
                'showGroupByFilter'   => true,
                'showCustomerFilter'  => true,
                'showWarehouseFilter' => false,
                'showProductFilter'   => true,
                'showStatusFilter'    => true,
                'showSearchDocFilter' => true,
                'searchLabel'         => 'No. SI',
                'statusEnum'          => SalesInvoiceStatus::class,
            ],
            'omset' => [
                'title'               => 'Report Omset Penjualan',
                'subtitle'            => 'Laporan omset penjualan bersih (DPP, PPN, Grand Total, HPP, dan Laba Kotor)',
                'route'               => 'sales.reports.omset',
                'pdfRoute'            => 'sales.reports.omset.pdf',
                'excelRoute'          => 'sales.reports.omset.excel',
                'permission'          => 'sales.reports.omset.view',
                'showGroupByFilter'   => false,
                'showCustomerFilter'  => true,
                'showWarehouseFilter' => false,
                'showProductFilter'   => false,
                'showStatusFilter'    => true,
                'showSearchDocFilter' => true,
                'searchLabel'         => 'No. SI',
                'statusEnum'          => SalesInvoiceStatus::class,
            ],
        };

        $customers  = $meta['showCustomerFilter'] ? Customer::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']) : collect();
        $warehouses = $meta['showWarehouseFilter'] ? Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']) : collect();
        $products   = $meta['showProductFilter'] ? Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku']) : collect();
        $statusOptions = !empty($meta['statusEnum'])
            ? collect($meta['statusEnum']::cases())->map(fn($c) => [
                'value' => $c->value,
                'label' => method_exists($c, 'label') ? $c->label() : ucfirst(str_replace('_', ' ', $c->value)),
            ])->values()->all()
            : [];

        $columns = [];
        $rows    = collect();
        $totals  = [];

        if ($hasViewed) {
            [$columns, $rows, $totals] = match ($docKey) {
                'so'    => $this->querySoReport($reportType, $dateFrom, $dateTo, $customerId, $status, $search),
                'sj'    => $this->querySjReport($reportType, $dateFrom, $dateTo, $customerId, $warehouseId, $status, $search),
                'si'    => $this->querySiReport($reportType, $dateFrom, $dateTo, $customerId, $status, $search),
                'recap' => $this->querySalesRecapReport($reportType, $groupBy, $dateFrom, $dateTo, $customerId, $productId, $status, $search),
                'omset' => $this->queryOmsetReport($reportType, $dateFrom, $dateTo, $customerId, $status, $search),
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
            'showGroupByFilter'   => $meta['showGroupByFilter'],
            'showCustomerFilter'  => $meta['showCustomerFilter'],
            'showWarehouseFilter' => $meta['showWarehouseFilter'],
            'showProductFilter'   => $meta['showProductFilter'],
            'showStatusFilter'    => $meta['showStatusFilter'] ?? false,
            'showSearchDocFilter' => $meta['showSearchDocFilter'] ?? false,
            'searchLabel'         => $meta['searchLabel'] ?? 'No. Dok',
            'statusOptions'       => $statusOptions,
            'hasViewed'           => $hasViewed,
            'reportType'          => $reportType,
            'groupBy'             => $groupBy,
            'dateFrom'            => $dateFrom,
            'dateTo'              => $dateTo,
            'customerId'          => $customerId,
            'warehouseId'         => $warehouseId,
            'productId'           => $productId,
            'status'              => $status,
            'search'              => $search,
            'customers'           => $customers,
            'warehouses'          => $warehouses,
            'products'            => $products,
            'columns'             => $columns,
            'rows'                => $rows,
            'totals'              => $totals,
        ];
    }

    private function querySoReport(string $reportType, string $dateFrom, string $dateTo, string $customerId, string $status = '', string $search = ''): array
    {
        $sos = SalesOrder::with(['customer', 'deliveries', 'deliveryItems', 'items.product'])
            ->whereDate('order_date', '>=', $dateFrom)
            ->whereDate('order_date', '<=', $dateTo)
            ->when($customerId !== '', fn($q) => $q->where('customer_id', $customerId))
            ->when($status !== '', fn($q) => $q->where('status', $status))
            ->when($search !== '', fn($q) => $this->applyDocSearch($q, 'so_number', $search))
            ->orderBy('order_date')
            ->orderBy('id')
            ->get();

        if ($reportType === 'summary') {
            $columns = [
                ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
                ['key' => 'so_number', 'label' => 'No. SO', 'align' => 'left', 'format' => 'text'],
                ['key' => 'order_date', 'label' => 'Tanggal', 'align' => 'center', 'format' => 'text'],
                ['key' => 'customer', 'label' => 'Customer', 'align' => 'left', 'format' => 'text'],
                ['key' => 'notes', 'label' => 'Notes', 'align' => 'left', 'format' => 'text'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'center', 'format' => 'text'],
                ['key' => 'delivery_status', 'label' => 'Delivery Status', 'align' => 'center', 'format' => 'text'],
                ['key' => 'sj_numbers', 'label' => 'No. SJ', 'align' => 'left', 'format' => 'text'],
                ['key' => 'created_at', 'label' => 'Created Date', 'align' => 'center', 'format' => 'text'],
                ['key' => 'total_qty', 'label' => 'Total Qty', 'align' => 'right', 'format' => 'number'],
                ['key' => 'subtotal', 'label' => 'Subtotal', 'align' => 'right', 'format' => 'number'],
                ['key' => 'discount_amount', 'label' => 'Diskon', 'align' => 'right', 'format' => 'number'],
                ['key' => 'tax_amount', 'label' => 'PPN', 'align' => 'right', 'format' => 'number'],
                ['key' => 'total_amount', 'label' => 'Grand Total', 'align' => 'right', 'format' => 'number'],
            ];
            $rows = $sos->values()->map(function ($so, $i) {
                $totalOrdered = (float) $so->items->sum('qty_ordered');
                $totalDelivered = (float) $so->deliveryItems->sum('qty_delivered');
                $deliveryStatus = ($totalOrdered > 0 && $totalDelivered >= $totalOrdered)
                    ? 'Closed'
                    : ($totalDelivered > 0 ? 'Partial' : 'Open');
                $sjNumbers = $so->deliveries->pluck('delivery_number')->filter()->unique()->implode(', ');

                return [
                    'no'              => $i + 1,
                    'so_number'       => $so->so_number,
                    'order_date'      => $so->order_date?->format('d/m/Y') ?? '-',
                    'customer'        => $so->customer?->name ?? '-',
                    'notes'           => $so->notes ?? '-',
                    'status'          => $so->status_label,
                    'delivery_status' => $deliveryStatus,
                    'sj_numbers'      => $sjNumbers !== '' ? $sjNumbers : '-',
                    'created_at'      => $so->created_at?->format('d/m/Y H:i') ?? '-',
                    'total_qty'       => $totalOrdered,
                    'subtotal'        => (float) $so->subtotal,
                    'discount_amount' => (float) $so->discount_amount,
                    'tax_amount'      => (float) $so->tax_amount,
                    'total_amount'    => (float) $so->total_amount,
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
            ['key' => 'customer', 'label' => 'Customer', 'align' => 'left', 'format' => 'text'],
            ['key' => 'so_number', 'label' => 'No. SO', 'align' => 'left', 'format' => 'text'],
            ['key' => 'created_at', 'label' => 'Created Date', 'align' => 'center', 'format' => 'text'],
            ['key' => 'item_code', 'label' => 'Kode Barang', 'align' => 'left', 'format' => 'text'],
            ['key' => 'sj_numbers', 'label' => 'No. SJ', 'align' => 'left', 'format' => 'text'],
            ['key' => 'item_name', 'label' => 'Nama Barang', 'align' => 'left', 'format' => 'text'],
            ['key' => 'unit', 'label' => 'UOM', 'align' => 'center', 'format' => 'text'],
            ['key' => 'qty', 'label' => 'Qty SO', 'align' => 'right', 'format' => 'number'],
            ['key' => 'qty_closing', 'label' => 'Qty Kirim', 'align' => 'right', 'format' => 'number'],
            ['key' => 'qty_os', 'label' => 'Qty O/S', 'align' => 'right', 'format' => 'number'],
            ['key' => 'unit_price', 'label' => 'Harga Satuan', 'align' => 'right', 'format' => 'number'],
            ['key' => 'discount_percent', 'label' => 'Disc (%)', 'align' => 'center', 'format' => 'text'],
            ['key' => 'subtotal', 'label' => 'Subtotal', 'align' => 'right', 'format' => 'number'],
            ['key' => 'notes', 'label' => 'Notes', 'align' => 'left', 'format' => 'text'],
            ['key' => 'status', 'label' => 'Status', 'align' => 'center', 'format' => 'text'],
            ['key' => 'delivery_status', 'label' => 'Delivery Status', 'align' => 'center', 'format' => 'text'],
        ];
        $rows = collect();
        $no = 1;
        foreach ($sos as $so) {
            $sjNumbers = $so->deliveries->pluck('delivery_number')->filter()->unique()->implode(', ');
            $deliveredByItem = $so->deliveryItems->groupBy('sales_order_item_id');

            foreach ($so->items as $item) {
                $qtySo = (float) $item->qty_ordered;
                $qtyClosing = (float) ($deliveredByItem->get($item->id)?->sum('qty_delivered') ?? 0);
                $qtyOs = max(0.0, $qtySo - $qtyClosing);
                $deliveryStatus = ($qtySo > 0 && $qtyOs <= 0)
                    ? 'Closed'
                    : ($qtyClosing > 0 ? 'Partial' : 'Open');

                $rows->push([
                    'no'               => $no++,
                    'customer'         => $so->customer?->name ?? '-',
                    'so_number'        => $so->so_number,
                    'created_at'       => $so->created_at?->format('d/m/Y H:i') ?? '-',
                    'item_code'        => $item->product?->sku ?? '-',
                    'sj_numbers'       => $sjNumbers !== '' ? $sjNumbers : '-',
                    'item_name'        => $item->product?->name ?? '-',
                    'unit'             => $item->product?->unit ?? 'pcs',
                    'qty'              => $qtySo,
                    'qty_closing'      => $qtyClosing,
                    'qty_os'           => $qtyOs,
                    'unit_price'       => (float) $item->unit_price,
                    'discount_percent' => ((float) $item->discount_percent) > 0 ? fmt_pct($item->discount_percent) . '%' : '-',
                    'subtotal'         => (float) $item->subtotal,
                    'notes'            => $so->notes ?? '-',
                    'status'           => $so->status_label,
                    'delivery_status'  => $deliveryStatus,
                ]);
            }
        }
        $totals = [
            'qty'         => $rows->sum('qty'),
            'qty_closing' => $rows->sum('qty_closing'),
            'qty_os'      => $rows->sum('qty_os'),
            'subtotal'    => $rows->sum('subtotal'),
        ];
        return [$columns, $rows, $totals];
    }

    private function querySjReport(string $reportType, string $dateFrom, string $dateTo, string $customerId, string $warehouseId, string $status = '', string $search = ''): array
    {
        $sjs = Delivery::with(['salesOrder.customer', 'warehouse', 'salesInvoice', 'items.salesOrderItem.product'])
            ->whereDate('delivery_date', '>=', $dateFrom)
            ->whereDate('delivery_date', '<=', $dateTo)
            ->when($customerId !== '', fn($q) => $q->whereHas('salesOrder', fn($so) => $so->where('customer_id', $customerId)))
            ->when($warehouseId !== '', fn($q) => $q->where('warehouse_id', $warehouseId))
            ->when($status !== '', fn($q) => $q->where('status', $status))
            ->when($search !== '', fn($q) => $this->applyDocSearch($q, 'delivery_number', $search))
            ->orderBy('delivery_date')
            ->orderBy('id')
            ->get();

        if ($reportType === 'summary') {
            $columns = [
                ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
                ['key' => 'delivery_number', 'label' => 'No. SJ', 'align' => 'left', 'format' => 'text'],
                ['key' => 'delivery_date', 'label' => 'Tanggal Kirim', 'align' => 'center', 'format' => 'text'],
                ['key' => 'received_date', 'label' => 'Tanggal Terima', 'align' => 'center', 'format' => 'text'],
                ['key' => 'so_number', 'label' => 'No. SO', 'align' => 'left', 'format' => 'text'],
                ['key' => 'customer', 'label' => 'Customer', 'align' => 'left', 'format' => 'text'],
                ['key' => 'warehouse', 'label' => 'Gudang', 'align' => 'left', 'format' => 'text'],
                ['key' => 'notes', 'label' => 'Notes', 'align' => 'left', 'format' => 'text'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'center', 'format' => 'text'],
                ['key' => 'invoice_status', 'label' => 'Invoice Status', 'align' => 'center', 'format' => 'text'],
                ['key' => 'si_number', 'label' => 'No. SI', 'align' => 'left', 'format' => 'text'],
                ['key' => 'created_at', 'label' => 'Created Date', 'align' => 'center', 'format' => 'text'],
                ['key' => 'total_qty', 'label' => 'Total Qty', 'align' => 'right', 'format' => 'number'],
            ];
            $rows = $sjs->values()->map(fn($sj, $i) => [
                'no'              => $i + 1,
                'delivery_number' => $sj->delivery_number,
                'delivery_date'   => $sj->delivery_date?->format('d/m/Y') ?? '-',
                'received_date'   => $sj->received_date?->format('d/m/Y') ?? '-',
                'so_number'       => $sj->salesOrder?->so_number ?? '-',
                'customer'        => $sj->recipient_name ?? $sj->salesOrder?->customer?->name ?? '-',
                'warehouse'       => $sj->warehouse?->name ?? '-',
                'notes'           => $sj->notes ?? '-',
                'status'          => $sj->status_label,
                'invoice_status'  => $sj->salesInvoice ? 'Invoiced' : 'Open',
                'si_number'       => $sj->salesInvoice?->invoice_number ?? '-',
                'created_at'      => $sj->created_at?->format('d/m/Y H:i') ?? '-',
                'total_qty'       => (float) $sj->items->sum('qty_delivered'),
            ]);
            $totals = ['total_qty' => $rows->sum('total_qty')];
            return [$columns, $rows, $totals];
        }

        $columns = [
            ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
            ['key' => 'customer', 'label' => 'Customer', 'align' => 'left', 'format' => 'text'],
            ['key' => 'delivery_number', 'label' => 'No. SJ', 'align' => 'left', 'format' => 'text'],
            ['key' => 'created_at', 'label' => 'Created Date', 'align' => 'center', 'format' => 'text'],
            ['key' => 'so_number', 'label' => 'No. SO', 'align' => 'left', 'format' => 'text'],
            ['key' => 'si_number', 'label' => 'No. SI', 'align' => 'left', 'format' => 'text'],
            ['key' => 'warehouse', 'label' => 'Gudang', 'align' => 'left', 'format' => 'text'],
            ['key' => 'item_code', 'label' => 'Kode Barang', 'align' => 'left', 'format' => 'text'],
            ['key' => 'item_name', 'label' => 'Nama Barang', 'align' => 'left', 'format' => 'text'],
            ['key' => 'unit', 'label' => 'UOM', 'align' => 'center', 'format' => 'text'],
            ['key' => 'qty_so', 'label' => 'Qty SO', 'align' => 'right', 'format' => 'number'],
            ['key' => 'qty_delivered', 'label' => 'Qty Dikirim', 'align' => 'right', 'format' => 'number'],
            ['key' => 'qty_os', 'label' => 'Qty O/S', 'align' => 'right', 'format' => 'number'],
            ['key' => 'condition', 'label' => 'Kondisi', 'align' => 'center', 'format' => 'text'],
            ['key' => 'notes', 'label' => 'Notes', 'align' => 'left', 'format' => 'text'],
            ['key' => 'status', 'label' => 'Status', 'align' => 'center', 'format' => 'text'],
            ['key' => 'invoice_status', 'label' => 'Invoice Status', 'align' => 'center', 'format' => 'text'],
        ];
        $rows = collect();
        $no = 1;
        foreach ($sjs as $sj) {
            foreach ($sj->items as $item) {
                $prod = $item->salesOrderItem?->product;
                $qtySo = (float) ($item->salesOrderItem?->qty_ordered ?? 0);
                $qtyDel = (float) $item->qty_delivered;
                $qtyOs = max(0.0, $qtySo - $qtyDel);
                $rows->push([
                    'no'              => $no++,
                    'customer'        => $sj->recipient_name ?? $sj->salesOrder?->customer?->name ?? '-',
                    'delivery_number' => $sj->delivery_number,
                    'created_at'      => $sj->created_at?->format('d/m/Y H:i') ?? '-',
                    'so_number'       => $sj->salesOrder?->so_number ?? '-',
                    'si_number'       => $sj->salesInvoice?->invoice_number ?? '-',
                    'warehouse'       => $sj->warehouse?->name ?? '-',
                    'item_code'       => $prod?->sku ?? '-',
                    'item_name'       => $prod?->name ?? '-',
                    'unit'            => $prod?->unit ?? 'pcs',
                    'qty_so'          => $qtySo,
                    'qty_delivered'   => $qtyDel,
                    'qty_os'          => $qtyOs,
                    'condition'       => $item->condition ?? 'Good',
                    'notes'           => $sj->notes ?? '-',
                    'status'          => $sj->status_label,
                    'invoice_status'  => $sj->salesInvoice ? 'Invoiced' : 'Open',
                ]);
            }
        }
        $totals = [
            'qty_so'        => $rows->sum('qty_so'),
            'qty_delivered' => $rows->sum('qty_delivered'),
            'qty_os'        => $rows->sum('qty_os'),
        ];
        return [$columns, $rows, $totals];
    }

    private function querySiReport(string $reportType, string $dateFrom, string $dateTo, string $customerId, string $status = '', string $search = ''): array
    {
        $sis = SalesInvoice::with(['salesOrder.customer', 'delivery', 'payments', 'items.product'])
            ->whereDate('invoice_date', '>=', $dateFrom)
            ->whereDate('invoice_date', '<=', $dateTo)
            ->when($customerId !== '', fn($q) => $q->whereHas('salesOrder', fn($so) => $so->where('customer_id', $customerId)))
            ->when($status !== '', fn($q) => $q->where('status', $status))
            ->when($search !== '', fn($q) => $this->applyDocSearch($q, 'invoice_number', $search))
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->get();

        if ($reportType === 'summary') {
            $columns = [
                ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
                ['key' => 'invoice_number', 'label' => 'No. SI', 'align' => 'left', 'format' => 'text'],
                ['key' => 'invoice_date', 'label' => 'Tanggal', 'align' => 'center', 'format' => 'text'],
                ['key' => 'due_date', 'label' => 'Jatuh Tempo', 'align' => 'center', 'format' => 'text'],
                ['key' => 'so_number', 'label' => 'No. SO', 'align' => 'left', 'format' => 'text'],
                ['key' => 'sj_number', 'label' => 'No. SJ', 'align' => 'left', 'format' => 'text'],
                ['key' => 'customer', 'label' => 'Customer', 'align' => 'left', 'format' => 'text'],
                ['key' => 'notes', 'label' => 'Notes', 'align' => 'left', 'format' => 'text'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'center', 'format' => 'text'],
                ['key' => 'payment_status', 'label' => 'Payment Status', 'align' => 'center', 'format' => 'text'],
                ['key' => 'created_at', 'label' => 'Created Date', 'align' => 'center', 'format' => 'text'],
                ['key' => 'dpp', 'label' => 'DPP', 'align' => 'right', 'format' => 'number'],
                ['key' => 'tax_amount', 'label' => 'PPN', 'align' => 'right', 'format' => 'number'],
                ['key' => 'total_amount', 'label' => 'Total Tagihan', 'align' => 'right', 'format' => 'number'],
                ['key' => 'total_paid', 'label' => 'Diterima', 'align' => 'right', 'format' => 'number'],
                ['key' => 'outstanding', 'label' => 'Sisa Piutang', 'align' => 'right', 'format' => 'number'],
            ];
            $rows = $sis->values()->map(function ($si, $i) {
                $totalAmount = (float) $si->total_amount;
                $totalPaid = (float) $si->total_paid;
                $outstanding = (float) $si->outstanding_amount;
                $paymentStatus = ($totalAmount > 0 && $outstanding <= 0)
                    ? 'Paid'
                    : ($totalPaid > 0 ? 'Partial' : 'Unpaid');

                return [
                    'no'             => $i + 1,
                    'invoice_number' => $si->invoice_number,
                    'invoice_date'   => $si->invoice_date?->format('d/m/Y') ?? '-',
                    'due_date'       => $si->due_date?->format('d/m/Y') ?? '-',
                    'so_number'      => $si->salesOrder?->so_number ?? '-',
                    'sj_number'      => $si->delivery?->delivery_number ?? '-',
                    'customer'       => $si->salesOrder?->customer?->name ?? '-',
                    'notes'          => $si->notes ?? '-',
                    'status'         => $si->status_label,
                    'payment_status' => $paymentStatus,
                    'created_at'     => $si->created_at?->format('d/m/Y H:i') ?? '-',
                    'dpp'            => (float) $si->amount,
                    'tax_amount'     => (float) $si->tax_amount,
                    'total_amount'   => $totalAmount,
                    'total_paid'     => $totalPaid,
                    'outstanding'    => $outstanding,
                ];
            });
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
            ['key' => 'customer', 'label' => 'Customer', 'align' => 'left', 'format' => 'text'],
            ['key' => 'invoice_number', 'label' => 'No. SI', 'align' => 'left', 'format' => 'text'],
            ['key' => 'created_at', 'label' => 'Created Date', 'align' => 'center', 'format' => 'text'],
            ['key' => 'so_number', 'label' => 'No. SO', 'align' => 'left', 'format' => 'text'],
            ['key' => 'sj_number', 'label' => 'No. SJ', 'align' => 'left', 'format' => 'text'],
            ['key' => 'item_code', 'label' => 'Kode Barang', 'align' => 'left', 'format' => 'text'],
            ['key' => 'item_name', 'label' => 'Nama Barang', 'align' => 'left', 'format' => 'text'],
            ['key' => 'unit', 'label' => 'UOM', 'align' => 'center', 'format' => 'text'],
            ['key' => 'qty', 'label' => 'Qty', 'align' => 'right', 'format' => 'number'],
            ['key' => 'unit_price', 'label' => 'Harga Satuan', 'align' => 'right', 'format' => 'number'],
            ['key' => 'discount_percent', 'label' => 'Disc (%)', 'align' => 'center', 'format' => 'text'],
            ['key' => 'subtotal', 'label' => 'Subtotal (DPP)', 'align' => 'right', 'format' => 'number'],
            ['key' => 'tax_amount', 'label' => 'PPN', 'align' => 'right', 'format' => 'number'],
            ['key' => 'total', 'label' => 'Total', 'align' => 'right', 'format' => 'number'],
            ['key' => 'notes', 'label' => 'Notes', 'align' => 'left', 'format' => 'text'],
            ['key' => 'status', 'label' => 'Status', 'align' => 'center', 'format' => 'text'],
            ['key' => 'payment_status', 'label' => 'Payment Status', 'align' => 'center', 'format' => 'text'],
        ];
        $rows = collect();
        $no = 1;
        foreach ($sis as $si) {
            $totalAmount = (float) $si->total_amount;
            $totalPaid = (float) $si->total_paid;
            $outstanding = (float) $si->outstanding_amount;
            $paymentStatus = ($totalAmount > 0 && $outstanding <= 0)
                ? 'Paid'
                : ($totalPaid > 0 ? 'Partial' : 'Unpaid');

            foreach ($si->items as $item) {
                $sub = (float) $item->subtotal;
                $tax = (float) $item->tax_amount;
                $rows->push([
                    'no'               => $no++,
                    'customer'         => $si->salesOrder?->customer?->name ?? '-',
                    'invoice_number'   => $si->invoice_number,
                    'created_at'       => $si->created_at?->format('d/m/Y H:i') ?? '-',
                    'so_number'        => $si->salesOrder?->so_number ?? '-',
                    'sj_number'        => $si->delivery?->delivery_number ?? '-',
                    'item_code'        => $item->product?->sku ?? '-',
                    'item_name'        => $item->product?->name ?? '-',
                    'unit'             => $item->product?->unit ?? 'pcs',
                    'qty'              => (float) $item->qty_invoiced,
                    'unit_price'       => (float) $item->unit_price,
                    'discount_percent' => ((float) $item->discount_percent) > 0 ? fmt_pct($item->discount_percent) . '%' : '-',
                    'subtotal'         => $sub,
                    'tax_amount'       => $tax,
                    'total'            => $sub + $tax,
                    'notes'            => $si->notes ?? '-',
                    'status'           => $si->status_label,
                    'payment_status'   => $paymentStatus,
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

    private function querySalesRecapReport(string $reportType, string $groupBy, string $dateFrom, string $dateTo, string $customerId, string $productId, string $status = '', string $search = ''): array
    {
        $sis = SalesInvoice::with(['salesOrder.customer', 'items.product'])
            ->when($status !== '', fn($q) => $q->where('status', $status), fn($q) => $q->whereNotIn('status', ['draft']))
            ->when($search !== '', fn($q) => $this->applyDocSearch($q, 'invoice_number', $search))
            ->whereDate('invoice_date', '>=', $dateFrom)
            ->whereDate('invoice_date', '<=', $dateTo)
            ->when($customerId !== '', fn($q) => $q->whereHas('salesOrder', fn($so) => $so->where('customer_id', $customerId)))
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->get();

        if ($groupBy === 'by_customer') {
            if ($reportType === 'summary') {
                $columns = [
                    ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
                    ['key' => 'customer_code', 'label' => 'Kode Customer', 'align' => 'left', 'format' => 'text'],
                    ['key' => 'customer_name', 'label' => 'Nama Customer', 'align' => 'left', 'format' => 'text'],
                    ['key' => 'invoice_count', 'label' => 'Jml Invoice', 'align' => 'right', 'format' => 'int'],
                    ['key' => 'total_qty', 'label' => 'Total Qty', 'align' => 'right', 'format' => 'number'],
                    ['key' => 'dpp', 'label' => 'DPP', 'align' => 'right', 'format' => 'number'],
                    ['key' => 'tax_amount', 'label' => 'PPN', 'align' => 'right', 'format' => 'number'],
                    ['key' => 'grand_total', 'label' => 'Grand Total', 'align' => 'right', 'format' => 'number'],
                ];
                $grouped = [];
                foreach ($sis as $si) {
                    $cust = $si->salesOrder?->customer;
                    $cid = $cust?->id ?? 0;
                    if (!isset($grouped[$cid])) {
                        $grouped[$cid] = [
                            'customer_code' => $cust?->code ?? '-',
                            'customer_name' => $cust?->name ?? '-',
                            'invoice_count' => 0,
                            'total_qty'     => 0.0,
                            'dpp'           => 0.0,
                            'tax_amount'    => 0.0,
                            'grand_total'   => 0.0,
                        ];
                    }
                    $items = $productId !== '' ? $si->items->where('product_id', (int) $productId) : $si->items;
                    if ($productId !== '' && $items->isEmpty()) {
                        continue;
                    }
                    $grouped[$cid]['invoice_count']++;
                    $grouped[$cid]['total_qty']   += (float) $items->sum('qty_invoiced');
                    $grouped[$cid]['dpp']         += (float) ($productId !== '' ? $items->sum('subtotal') : $si->amount);
                    $grouped[$cid]['tax_amount']  += (float) ($productId !== '' ? $items->sum('tax_amount') : $si->tax_amount);
                    $grouped[$cid]['grand_total'] += (float) ($productId !== '' ? ($items->sum('subtotal') + $items->sum('tax_amount')) : $si->total_amount);
                }
                $rows = collect($grouped)->sortByDesc('grand_total')->values()->map(fn($r, $i) => ['no' => $i + 1] + $r);
                $totals = [
                    'invoice_count' => $rows->sum('invoice_count'),
                    'total_qty'     => $rows->sum('total_qty'),
                    'dpp'           => $rows->sum('dpp'),
                    'tax_amount'    => $rows->sum('tax_amount'),
                    'grand_total'   => $rows->sum('grand_total'),
                ];
                return [$columns, $rows, $totals];
            }

            $columns = [
                ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
                ['key' => 'customer_name', 'label' => 'Customer', 'align' => 'left', 'format' => 'text'],
                ['key' => 'invoice_number', 'label' => 'No. SI', 'align' => 'left', 'format' => 'text'],
                ['key' => 'created_at', 'label' => 'Created Date', 'align' => 'center', 'format' => 'text'],
                ['key' => 'invoice_date', 'label' => 'Tanggal', 'align' => 'center', 'format' => 'text'],
                ['key' => 'item_code', 'label' => 'Kode Barang', 'align' => 'left', 'format' => 'text'],
                ['key' => 'item_name', 'label' => 'Nama Barang', 'align' => 'left', 'format' => 'text'],
                ['key' => 'unit', 'label' => 'UOM', 'align' => 'center', 'format' => 'text'],
                ['key' => 'qty', 'label' => 'Qty', 'align' => 'right', 'format' => 'number'],
                ['key' => 'unit_price', 'label' => 'Harga Satuan', 'align' => 'right', 'format' => 'number'],
                ['key' => 'discount_percent', 'label' => 'Disc (%)', 'align' => 'center', 'format' => 'text'],
                ['key' => 'subtotal', 'label' => 'Subtotal (DPP)', 'align' => 'right', 'format' => 'number'],
                ['key' => 'tax_amount', 'label' => 'PPN', 'align' => 'right', 'format' => 'number'],
                ['key' => 'total', 'label' => 'Total', 'align' => 'right', 'format' => 'number'],
                ['key' => 'notes', 'label' => 'Notes', 'align' => 'left', 'format' => 'text'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'center', 'format' => 'text'],
            ];
            $rawRows = collect();
            foreach ($sis as $si) {
                $items = $productId !== '' ? $si->items->where('product_id', (int) $productId) : $si->items;
                foreach ($items as $item) {
                    $sub = (float) $item->subtotal;
                    $tax = (float) $item->tax_amount;
                    $rawRows->push([
                        'customer_name'    => $si->salesOrder?->customer?->name ?? '-',
                        'invoice_number'   => $si->invoice_number,
                        'created_at'       => $si->created_at?->format('d/m/Y H:i') ?? '-',
                        'invoice_date'     => $si->invoice_date?->format('d/m/Y') ?? '-',
                        'item_code'        => $item->product?->sku ?? '-',
                        'item_name'        => $item->product?->name ?? '-',
                        'unit'             => $item->product?->unit ?? 'pcs',
                        'qty'              => (float) $item->qty_invoiced,
                        'unit_price'       => (float) $item->unit_price,
                        'discount_percent' => ((float) $item->discount_percent) > 0 ? fmt_pct($item->discount_percent) . '%' : '-',
                        'subtotal'         => $sub,
                        'tax_amount'       => $tax,
                        'total'            => $sub + $tax,
                        'notes'            => $si->notes ?? '-',
                        'status'           => $si->status_label,
                    ]);
                }
            }
            $rows = $rawRows->sortBy('customer_name')->values()->map(fn($r, $i) => ['no' => $i + 1] + $r);
            $totals = [
                'qty'        => $rows->sum('qty'),
                'subtotal'   => $rows->sum('subtotal'),
                'tax_amount' => $rows->sum('tax_amount'),
                'total'      => $rows->sum('total'),
            ];
            return [$columns, $rows, $totals];
        }

        // GROUP BY ITEM
        if ($reportType === 'summary') {
            $columns = [
                ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
                ['key' => 'item_code', 'label' => 'Kode Barang', 'align' => 'left', 'format' => 'text'],
                ['key' => 'item_name', 'label' => 'Nama Barang', 'align' => 'left', 'format' => 'text'],
                ['key' => 'unit', 'label' => 'Unit', 'align' => 'center', 'format' => 'text'],
                ['key' => 'tx_count', 'label' => 'Jml Transaksi', 'align' => 'right', 'format' => 'int'],
                ['key' => 'total_qty', 'label' => 'Qty Terjual', 'align' => 'right', 'format' => 'number'],
                ['key' => 'avg_price', 'label' => 'Rata-rata Harga', 'align' => 'right', 'format' => 'number'],
                ['key' => 'dpp', 'label' => 'Total DPP', 'align' => 'right', 'format' => 'number'],
                ['key' => 'tax_amount', 'label' => 'Total PPN', 'align' => 'right', 'format' => 'number'],
                ['key' => 'grand_total', 'label' => 'Grand Total', 'align' => 'right', 'format' => 'number'],
            ];
            $grouped = [];
            foreach ($sis as $si) {
                $items = $productId !== '' ? $si->items->where('product_id', (int) $productId) : $si->items;
                foreach ($items as $item) {
                    $pid = $item->product_id ?? 0;
                    if (!isset($grouped[$pid])) {
                        $grouped[$pid] = [
                            'item_code'   => $item->product?->sku ?? '-',
                            'item_name'   => $item->product?->name ?? '-',
                            'unit'        => $item->product?->unit ?? 'pcs',
                            'tx_count'    => 0,
                            'total_qty'   => 0.0,
                            'dpp'         => 0.0,
                            'tax_amount'  => 0.0,
                            'grand_total' => 0.0,
                        ];
                    }
                    $sub = (float) $item->subtotal;
                    $tax = (float) $item->tax_amount;
                    $grouped[$pid]['tx_count']++;
                    $grouped[$pid]['total_qty']   += (float) $item->qty_invoiced;
                    $grouped[$pid]['dpp']         += $sub;
                    $grouped[$pid]['tax_amount']  += $tax;
                    $grouped[$pid]['grand_total'] += ($sub + $tax);
                }
            }
            $rows = collect($grouped)->sortByDesc('grand_total')->values()->map(function ($r, $i) {
                $r['avg_price'] = $r['total_qty'] > 0 ? ($r['dpp'] / $r['total_qty']) : 0.0;
                return ['no' => $i + 1] + $r;
            });
            $totals = [
                'tx_count'    => $rows->sum('tx_count'),
                'total_qty'   => $rows->sum('total_qty'),
                'dpp'         => $rows->sum('dpp'),
                'tax_amount'  => $rows->sum('tax_amount'),
                'grand_total' => $rows->sum('grand_total'),
            ];
            return [$columns, $rows, $totals];
        }

        $columns = [
            ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
            ['key' => 'item_code', 'label' => 'Kode Barang', 'align' => 'left', 'format' => 'text'],
            ['key' => 'item_name', 'label' => 'Nama Barang', 'align' => 'left', 'format' => 'text'],
            ['key' => 'unit', 'label' => 'UOM', 'align' => 'center', 'format' => 'text'],
            ['key' => 'invoice_number', 'label' => 'No. SI', 'align' => 'left', 'format' => 'text'],
            ['key' => 'created_at', 'label' => 'Created Date', 'align' => 'center', 'format' => 'text'],
            ['key' => 'invoice_date', 'label' => 'Tanggal', 'align' => 'center', 'format' => 'text'],
            ['key' => 'customer_name', 'label' => 'Customer', 'align' => 'left', 'format' => 'text'],
            ['key' => 'qty', 'label' => 'Qty', 'align' => 'right', 'format' => 'number'],
            ['key' => 'unit_price', 'label' => 'Harga Satuan', 'align' => 'right', 'format' => 'number'],
            ['key' => 'discount_percent', 'label' => 'Disc (%)', 'align' => 'center', 'format' => 'text'],
            ['key' => 'subtotal', 'label' => 'Subtotal (DPP)', 'align' => 'right', 'format' => 'number'],
            ['key' => 'tax_amount', 'label' => 'PPN', 'align' => 'right', 'format' => 'number'],
            ['key' => 'total', 'label' => 'Total', 'align' => 'right', 'format' => 'number'],
            ['key' => 'notes', 'label' => 'Notes', 'align' => 'left', 'format' => 'text'],
            ['key' => 'status', 'label' => 'Status', 'align' => 'center', 'format' => 'text'],
        ];
        $rawRows = collect();
        foreach ($sis as $si) {
            $items = $productId !== '' ? $si->items->where('product_id', (int) $productId) : $si->items;
            foreach ($items as $item) {
                $sub = (float) $item->subtotal;
                $tax = (float) $item->tax_amount;
                $rawRows->push([
                    'item_code'        => $item->product?->sku ?? '-',
                    'item_name'        => $item->product?->name ?? '-',
                    'unit'             => $item->product?->unit ?? 'pcs',
                    'invoice_number'   => $si->invoice_number,
                    'created_at'       => $si->created_at?->format('d/m/Y H:i') ?? '-',
                    'invoice_date'     => $si->invoice_date?->format('d/m/Y') ?? '-',
                    'customer_name'    => $si->salesOrder?->customer?->name ?? '-',
                    'qty'              => (float) $item->qty_invoiced,
                    'unit_price'       => (float) $item->unit_price,
                    'discount_percent' => ((float) $item->discount_percent) > 0 ? fmt_pct($item->discount_percent) . '%' : '-',
                    'subtotal'         => $sub,
                    'tax_amount'       => $tax,
                    'total'            => $sub + $tax,
                    'notes'            => $si->notes ?? '-',
                    'status'           => $si->status_label,
                ]);
            }
        }
        $rows = $rawRows->sortBy('item_code')->values()->map(fn($r, $i) => ['no' => $i + 1] + $r);
        $totals = [
            'qty'        => $rows->sum('qty'),
            'subtotal'   => $rows->sum('subtotal'),
            'tax_amount' => $rows->sum('tax_amount'),
            'total'      => $rows->sum('total'),
        ];
        return [$columns, $rows, $totals];
    }

    private function queryOmsetReport(string $reportType, string $dateFrom, string $dateTo, string $customerId, string $status = '', string $search = ''): array
    {
        $sis = SalesInvoice::with(['salesOrder.customer', 'items.product'])
            ->when($status !== '', fn($q) => $q->where('status', $status), fn($q) => $q->whereNotIn('status', ['draft']))
            ->when($search !== '', fn($q) => $this->applyDocSearch($q, 'invoice_number', $search))
            ->whereDate('invoice_date', '>=', $dateFrom)
            ->whereDate('invoice_date', '<=', $dateTo)
            ->when($customerId !== '', fn($q) => $q->whereHas('salesOrder', fn($so) => $so->where('customer_id', $customerId)))
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->get();

        if ($reportType === 'summary') {
            $columns = [
                ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
                ['key' => 'invoice_number', 'label' => 'No. SI', 'align' => 'left', 'format' => 'text'],
                ['key' => 'invoice_date', 'label' => 'Tanggal', 'align' => 'center', 'format' => 'text'],
                ['key' => 'so_number', 'label' => 'No. SO', 'align' => 'left', 'format' => 'text'],
                ['key' => 'customer', 'label' => 'Customer', 'align' => 'left', 'format' => 'text'],
                ['key' => 'notes', 'label' => 'Notes', 'align' => 'left', 'format' => 'text'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'center', 'format' => 'text'],
                ['key' => 'created_at', 'label' => 'Created Date', 'align' => 'center', 'format' => 'text'],
                ['key' => 'total_qty', 'label' => 'Total Qty', 'align' => 'right', 'format' => 'number'],
                ['key' => 'dpp', 'label' => 'Omset (DPP)', 'align' => 'right', 'format' => 'number'],
                ['key' => 'tax_amount', 'label' => 'PPN', 'align' => 'right', 'format' => 'number'],
                ['key' => 'total_amount', 'label' => 'Grand Total', 'align' => 'right', 'format' => 'number'],
                ['key' => 'cogs', 'label' => 'Total HPP', 'align' => 'right', 'format' => 'number'],
                ['key' => 'gross_profit', 'label' => 'Laba Kotor', 'align' => 'right', 'format' => 'number'],
            ];
            $rows = $sis->values()->map(function ($si, $i) {
                $dpp = (float) $si->amount;
                $cogs = (float) $si->items->sum('cogs_amount');
                return [
                    'no'             => $i + 1,
                    'invoice_number' => $si->invoice_number,
                    'invoice_date'   => $si->invoice_date?->format('d/m/Y') ?? '-',
                    'so_number'      => $si->salesOrder?->so_number ?? '-',
                    'customer'       => $si->salesOrder?->customer?->name ?? '-',
                    'notes'          => $si->notes ?? '-',
                    'status'         => $si->status_label,
                    'created_at'     => $si->created_at?->format('d/m/Y H:i') ?? '-',
                    'total_qty'      => (float) $si->items->sum('qty_invoiced'),
                    'dpp'            => $dpp,
                    'tax_amount'     => (float) $si->tax_amount,
                    'total_amount'   => (float) $si->total_amount,
                    'cogs'           => $cogs,
                    'gross_profit'   => $dpp - $cogs,
                ];
            });
            $totals = [
                'total_qty'    => $rows->sum('total_qty'),
                'dpp'          => $rows->sum('dpp'),
                'tax_amount'   => $rows->sum('tax_amount'),
                'total_amount' => $rows->sum('total_amount'),
                'cogs'         => $rows->sum('cogs'),
                'gross_profit' => $rows->sum('gross_profit'),
            ];
            return [$columns, $rows, $totals];
        }

        $columns = [
            ['key' => 'no', 'label' => 'No', 'align' => 'center', 'format' => 'int'],
            ['key' => 'customer', 'label' => 'Customer', 'align' => 'left', 'format' => 'text'],
            ['key' => 'invoice_number', 'label' => 'No. SI', 'align' => 'left', 'format' => 'text'],
            ['key' => 'created_at', 'label' => 'Created Date', 'align' => 'center', 'format' => 'text'],
            ['key' => 'invoice_date', 'label' => 'Tanggal', 'align' => 'center', 'format' => 'text'],
            ['key' => 'item_code', 'label' => 'Kode Barang', 'align' => 'left', 'format' => 'text'],
            ['key' => 'item_name', 'label' => 'Nama Barang', 'align' => 'left', 'format' => 'text'],
            ['key' => 'unit', 'label' => 'UOM', 'align' => 'center', 'format' => 'text'],
            ['key' => 'qty', 'label' => 'Qty', 'align' => 'right', 'format' => 'number'],
            ['key' => 'unit_price', 'label' => 'Harga Satuan', 'align' => 'right', 'format' => 'number'],
            ['key' => 'subtotal', 'label' => 'Omset (DPP)', 'align' => 'right', 'format' => 'number'],
            ['key' => 'cogs', 'label' => 'HPP', 'align' => 'right', 'format' => 'number'],
            ['key' => 'gross_profit', 'label' => 'Laba Kotor', 'align' => 'right', 'format' => 'number'],
            ['key' => 'notes', 'label' => 'Notes', 'align' => 'left', 'format' => 'text'],
            ['key' => 'status', 'label' => 'Status', 'align' => 'center', 'format' => 'text'],
        ];
        $rows = collect();
        $no = 1;
        foreach ($sis as $si) {
            foreach ($si->items as $item) {
                $sub = (float) $item->subtotal;
                $cogs = (float) $item->cogs_amount;
                $rows->push([
                    'no'             => $no++,
                    'customer'       => $si->salesOrder?->customer?->name ?? '-',
                    'invoice_number' => $si->invoice_number,
                    'created_at'     => $si->created_at?->format('d/m/Y H:i') ?? '-',
                    'invoice_date'   => $si->invoice_date?->format('d/m/Y') ?? '-',
                    'item_code'      => $item->product?->sku ?? '-',
                    'item_name'      => $item->product?->name ?? '-',
                    'unit'           => $item->product?->unit ?? 'pcs',
                    'qty'            => (float) $item->qty_invoiced,
                    'unit_price'     => (float) $item->unit_price,
                    'subtotal'       => $sub,
                    'cogs'           => $cogs,
                    'gross_profit'   => $sub - $cogs,
                    'notes'          => $si->notes ?? '-',
                    'status'         => $si->status_label,
                ]);
            }
        }
        $totals = [
            'qty'          => $rows->sum('qty'),
            'subtotal'     => $rows->sum('subtotal'),
            'cogs'         => $rows->sum('cogs'),
            'gross_profit' => $rows->sum('gross_profit'),
        ];
        return [$columns, $rows, $totals];
    }
}
