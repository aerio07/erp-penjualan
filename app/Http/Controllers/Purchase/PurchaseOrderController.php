<?php

namespace App\Http\Controllers\Purchase;

use App\Enums\PurchaseOrderStatus;
use App\Enums\PurchaseRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\FixedAsset;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\ApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Barryvdh\DomPDF\Facade\Pdf;

use App\Traits\HasListFilters;
use App\Traits\GeneratesDocumentNumber;
use App\Traits\ExportsPdfDocument;

class PurchaseOrderController extends Controller
{
    use HasListFilters, GeneratesDocumentNumber, ExportsPdfDocument;

    public function __construct(private ApprovalService $approvalService) {}

    public function index(Request $request): View
    {
        $query = PurchaseOrder::with(['supplier', 'user', 'items', 'approvalRequests']);

        $query = $this->applySearch($query, $request, ['po_number', 'supplier.name', 'notes']);
        $query = $this->applyFilter($query, $request, 'status');
        $query = $this->applyFilter($query, $request, 'supplier_id');
        $query = $this->applyDateRange($query, $request, 'order_date');
        $query = $this->applySort($query, $request, ['po_number', 'order_date', 'expected_date', 'total_amount', 'status', 'created_at'], 'order_date', 'desc');

        $perPage = (int) $request->get('per_page', 10);
        $orders = $query->paginate($perPage)->withQueryString();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        return view('purchase.orders.index', compact('orders', 'suppliers'));
    }

    public function create(Request $request): View
    {
        $suppliers   = Supplier::where('is_active', true)->orderBy('name')->get();
        $products    = Product::where('is_active', true)->orderBy('name')->get();
        $fixedAssets = FixedAsset::where('status', 'active')->with('category')->orderBy('name')->get();

        $prefilledProductId = $request->get('product_id');
        $prefilledQty       = $request->get('qty');
        $demandIds          = $request->get('demand_ids');
        $prefilledPrId      = $request->get('purchase_request_id');

        $purchaseRequests = \App\Models\PurchaseRequest::with(['items.product', 'items.fixedAsset'])
            ->where(function($q) use ($prefilledPrId) {
                $q->whereIn('status', ['confirmed', 'approved']);
                if ($prefilledPrId) {
                    $q->orWhere('id', $prefilledPrId);
                }
            })
            ->orderBy('pr_number', 'desc')
            ->get();

        return view('purchase.orders.create', compact('suppliers', 'products', 'fixedAssets', 'prefilledProductId', 'prefilledQty', 'demandIds', 'purchaseRequests', 'prefilledPrId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->sanitizeOrderInputs($request);

        $request->validate([
            'supplier_id'           => 'required|exists:suppliers,id',
            'purchase_request_id'   => 'required|exists:purchase_requests,id',
            'order_date'            => 'required|date',
            'expected_date'         => 'required|date|after_or_equal:order_date',
            'tax_rate'              => 'required|numeric|min:0|max:100',
            'discount_percent'      => 'nullable|numeric|min:0|max:100',
            'discount_amount'       => 'nullable|numeric|min:0',
            'notes'                 => 'nullable|string',
            'ship_to'               => 'nullable|string',
            'items'                    => 'required|array|min:1',
            'items.*.product_id'       => 'nullable|exists:products,id',
            'items.*.fixed_asset_id'   => 'nullable|exists:fixed_assets,id',
            'items.*.qty_ordered'      => 'required|integer|min:1',
            'items.*.unit_price'    => 'required|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'demand_ids'            => 'nullable|array',
            'demand_ids.*'          => 'exists:procurement_demands,id',
        ], [
            'supplier_id.required'         => 'Supplier wajib dipilih.',
            'purchase_request_id.required' => 'Purchase Order wajib merujuk pada Purchase Request (PR) yang telah disetujui.',
            'purchase_request_id.exists'   => 'Purchase Request yang dipilih tidak valid.',
            'order_date.required'          => 'Tanggal PO wajib diisi.',
            'expected_date.required'       => 'Tanggal expected delivery wajib diisi.',
            'expected_date.after_or_equal' => 'Tanggal expected delivery harus sama dengan atau setelah tanggal PO.',
            'discount_percent.numeric'     => 'Diskon header (%) harus berupa angka.',
            'discount_percent.min'         => 'Diskon header (%) minimal 0%.',
            'discount_percent.max'         => 'Diskon header (%) maksimal 100%.',
        ]);

        // Validasi status PR harus sudah disetujui (Approved)
        $pr = \App\Models\PurchaseRequest::with('items')->findOrFail($request->purchase_request_id);
        if (!$pr->status->isApprovedForPo()) {
            return back()
                ->withErrors([
                    'purchase_request_id' => 'Purchase Request #' . $pr->pr_number . ' belum disetujui (Confirmed). PO hanya dapat dibuat dari PR yang telah dikonfirmasi.'
                ])
                ->withInput();
        }

        $isAsset = $pr->isAsset();

        // Qty item otomatis dikunci mengikuti kuantitas PR
        $items = $request->items;
        foreach ($items as &$item) {
            $prItem = $isAsset
                ? $pr->items->firstWhere('fixed_asset_id', $item['fixed_asset_id'] ?? null)
                : $pr->items->firstWhere('product_id', $item['product_id'] ?? null);
            if ($prItem) {
                $item['qty_ordered'] = (int) $prItem->qty;
            }
        }
        unset($item);

        // Hitung subtotal semua item terlebih dahulu untuk memvalidasi diskon header
        $subtotal = 0;
        foreach ($items as $item) {
            $lineSubtotal = $item['qty_ordered'] * $item['unit_price'];
            $disc = $lineSubtotal * (($item['discount_percent'] ?? 0) / 100);
            $subtotal += $lineSubtotal - $disc;
        }

        $discountPercent = round((float) ($request->input('discount_percent') ?? 0), 2);
        if ($discountPercent > 0) {
            $discountHeader = min(round($subtotal, 2), round($subtotal * ($discountPercent / 100), 2));
        } else {
            $discountPercent = 0;
            $discountHeader = (float) ($request->input('discount_amount') ?? 0);
        }

        if ($discountHeader > round($subtotal, 2)) {
            return back()
                ->withErrors([
                    'discount_amount' => 'Diskon header (Rp ' . number_format($discountHeader, 0, ',', '.') . ') tidak boleh melebihi subtotal item (Rp ' . number_format($subtotal, 0, ',', '.') . ').'
                ])
                ->withInput();
        }

        DB::transaction(function () use ($request, $items, $subtotal, $discountPercent, $discountHeader, $pr, $isAsset) {
            // Konsisten dengan PurchaseInvoiceService: gunakan 0 desimal bila
            // subtotal item & diskon header bulat, selain itu 2 desimal.
            $dec             = (round($subtotal) == $subtotal && round($discountHeader) == $discountHeader) ? 0 : 2;
            $taxableAmount   = max(0, $subtotal - $discountHeader);
            $taxAmount       = max(0, round($taxableAmount * ($request->tax_rate / 100), $dec));
            $totalAmount     = round($taxableAmount + $taxAmount, $dec);

            $po = PurchaseOrder::create([
                'po_number'           => $this->generateNumber(),
                'type'                => $pr->type ?? 'non_asset',
                'supplier_id'         => $request->supplier_id,
                'purchase_request_id' => $request->purchase_request_id,
                'user_id'             => Auth::id(),
                'status'              => PurchaseOrderStatus::Draft,
                'order_date'          => $request->order_date,
                'expected_date'       => $request->expected_date,
                'discount_percent'    => $discountPercent,
                'discount_amount'     => $discountHeader,
                'tax_rate'            => $request->tax_rate,
                'tax_amount'          => $taxAmount,
                'total_amount'        => $totalAmount,
                'notes'               => $request->notes,
                'ship_to'             => $request->ship_to,
            ]);

            foreach ($items as $item) {
                $lineSubtotal = $item['qty_ordered'] * $item['unit_price'];
                $discPercent  = $item['discount_percent'] ?? 0;
                $discAmount   = $lineSubtotal * ($discPercent / 100);

                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'product_id'        => $isAsset ? null : ($item['product_id'] ?? null),
                    'fixed_asset_id'    => $isAsset ? ($item['fixed_asset_id'] ?? null) : null,
                    'qty_ordered'       => $item['qty_ordered'],
                    'unit_price'        => $item['unit_price'],
                    'discount_percent'  => $discPercent,
                    'discount_amount'   => $discAmount,
                    'subtotal'          => $lineSubtotal - $discAmount,
                ]);
            }

            // Update tracking Purchase Request jika PO ini berasal dari PR
            if (!empty($request->purchase_request_id)) {
                $pr = \App\Models\PurchaseRequest::with('items')->find($request->purchase_request_id);
                if ($pr) {
                    foreach ($items as $item) {
                        $prItem = $isAsset
                            ? $pr->items->firstWhere('fixed_asset_id', $item['fixed_asset_id'] ?? null)
                            : $pr->items->firstWhere('product_id', $item['product_id'] ?? null);
                        if ($prItem) {
                            $prItem->increment('qty_ordered', $item['qty_ordered']);
                        }
                    }
                    $allFulfilled = $pr->fresh()->items->every(fn($it) => $it->qty_ordered >= $it->qty);
                    $pr->update(['status' => $allFulfilled ? PurchaseRequestStatus::Done : PurchaseRequestStatus::Confirmed]);
                }
            }

            // Hubungkan Procurement Demands ke PO jika berasal dari Demand Hub
            if (!empty($request->demand_ids)) {
                \App\Models\ProcurementDemand::whereIn('id', $request->demand_ids)
                    ->update([
                        'purchase_order_id' => $po->id,
                        'status'            => 'ordered',
                    ]);
            }
        });

        return redirect()->route('purchase.orders.index')
            ->with('success', 'Purchase Order berhasil dibuat.');
    }

    public function show(PurchaseOrder $purchaseOrder): View
    {
        $order = $purchaseOrder;
        $order->load(['supplier', 'purchaseRequest', 'user', 'items.product', 'items.fixedAsset', 'goodsReceipts', 'invoices', 'approvalRequests.approver']);

        return view('purchase.orders.show', compact('order'));
    }


    public function edit(PurchaseOrder $purchaseOrder): View
    {
        $order = $purchaseOrder;
        abort_if($order->status !== PurchaseOrderStatus::Draft, 403, 'PO yang sudah dikonfirmasi tidak dapat diedit.');

        $order->load(['items.product', 'items.fixedAsset', 'purchaseRequest', 'approvalRequests.approver']);
        $suppliers   = Supplier::where('is_active', true)->orderBy('name')->get();
        $products    = Product::where('is_active', true)->orderBy('name')->get();
        $fixedAssets = FixedAsset::where('status', 'active')->with('category')->orderBy('name')->get();

        return view('purchase.orders.edit', compact('order', 'suppliers', 'products', 'fixedAssets'));
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->sanitizeOrderInputs($request);

        $order = $purchaseOrder;
        abort_if($order->status !== PurchaseOrderStatus::Draft, 403);

        // Reuse store validation logic
        $request->validate([
            'supplier_id'    => 'required|exists:suppliers,id',
            'order_date'     => 'required|date',
            'expected_date'  => 'required|date|after_or_equal:order_date',
            'tax_rate'         => 'required|numeric|min:0|max:100',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'discount_amount'  => 'nullable|numeric|min:0',
            'notes'          => 'nullable|string',
            'ship_to'        => 'nullable|string',
            'items'                    => 'required|array|min:1',
            'items.*.product_id'       => 'nullable|exists:products,id',
            'items.*.fixed_asset_id'   => 'nullable|exists:fixed_assets,id',
            'items.*.qty_ordered'      => 'required|integer|min:1',
            'items.*.unit_price'   => 'required|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
        ], [
            'supplier_id.required'         => 'Supplier wajib dipilih.',
            'order_date.required'          => 'Tanggal PO wajib diisi.',
            'expected_date.required'       => 'Tanggal expected delivery wajib diisi.',
            'expected_date.after_or_equal' => 'Tanggal expected delivery harus sama dengan atau setelah tanggal PO.',
            'discount_percent.numeric'     => 'Diskon header (%) harus berupa angka.',
            'discount_percent.min'         => 'Diskon header (%) minimal 0%.',
            'discount_percent.max'         => 'Diskon header (%) maksimal 100%.',
        ]);

        $isAsset = $order->isAsset();

        // Jika PO terkait dengan PR, pastikan qty item terkunci mengikuti kuantitas PR
        $items = $request->items;
        if (!empty($order->purchase_request_id)) {
            $pr = \App\Models\PurchaseRequest::with('items')->find($order->purchase_request_id);
            if ($pr) {
                foreach ($items as &$item) {
                    $prItem = $isAsset
                        ? $pr->items->firstWhere('fixed_asset_id', $item['fixed_asset_id'] ?? null)
                        : $pr->items->firstWhere('product_id', $item['product_id'] ?? null);
                    if ($prItem) {
                        $item['qty_ordered'] = (int) $prItem->qty;
                    }
                }
                unset($item);
            }
        }

        // Hitung subtotal semua item terlebih dahulu untuk memvalidasi diskon header
        $subtotal = 0;
        foreach ($items as $item) {
            $lineSubtotal = $item['qty_ordered'] * $item['unit_price'];
            $disc = $lineSubtotal * (($item['discount_percent'] ?? 0) / 100);
            $subtotal += $lineSubtotal - $disc;
        }

        $discountPercent = round((float) ($request->input('discount_percent') ?? 0), 2);
        if ($discountPercent > 0) {
            $discountHeader = min(round($subtotal, 2), round($subtotal * ($discountPercent / 100), 2));
        } else {
            $discountPercent = 0;
            $discountHeader = (float) ($request->input('discount_amount') ?? 0);
        }

        if ($discountHeader > round($subtotal, 2)) {
            return back()
                ->withErrors([
                    'discount_amount' => 'Diskon header (Rp ' . number_format($discountHeader, 0, ',', '.') . ') tidak boleh melebihi subtotal item (Rp ' . number_format($subtotal, 0, ',', '.') . ').'
                ])
                ->withInput();
        }

        DB::transaction(function () use ($request, $order, $items, $subtotal, $discountPercent, $discountHeader, $isAsset) {
            $order->items()->delete();

            // Konsisten dengan PurchaseInvoiceService: gunakan 0 desimal bila
            // subtotal item & diskon header bulat, selain itu 2 desimal.
            $dec             = (round($subtotal) == $subtotal && round($discountHeader) == $discountHeader) ? 0 : 2;
            $taxableAmount   = max(0, $subtotal - $discountHeader);
            $taxAmount       = max(0, round($taxableAmount * ($request->tax_rate / 100), $dec));
            $totalAmount     = round($taxableAmount + $taxAmount, $dec);

            $order->update([
                'supplier_id'      => $request->supplier_id,
                'order_date'       => $request->order_date,
                'expected_date'    => $request->expected_date,
                'discount_percent' => $discountPercent,
                'discount_amount'  => $discountHeader,
                'tax_rate'       => $request->tax_rate,
                'tax_amount'     => $taxAmount,
                'total_amount'   => $totalAmount,
                'notes'          => $request->notes,
                'ship_to'        => $request->ship_to,
            ]);

            foreach ($items as $item) {
                $lineSubtotal = $item['qty_ordered'] * $item['unit_price'];
                $discPercent  = $item['discount_percent'] ?? 0;
                $discAmount   = $lineSubtotal * ($discPercent / 100);

                PurchaseOrderItem::create([
                    'purchase_order_id' => $order->id,
                    'product_id'        => $isAsset ? null : ($item['product_id'] ?? null),
                    'fixed_asset_id'    => $isAsset ? ($item['fixed_asset_id'] ?? null) : null,
                    'qty_ordered'       => $item['qty_ordered'],
                    'unit_price'        => $item['unit_price'],
                    'discount_percent'  => $discPercent,
                    'discount_amount'   => $discAmount,
                    'subtotal'          => $lineSubtotal - $discAmount,
                ]);
            }
        });

        return redirect()->route('purchase.orders.index')
            ->with('success', 'Purchase Order berhasil diperbarui.');
    }

    public function destroy(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $order = $purchaseOrder;
        abort_if($order->status !== PurchaseOrderStatus::Draft, 403, 'Hanya PO berstatus draft yang dapat dihapus.');

        DB::transaction(function () use ($order) {
            // Reset linked procurement demands if any
            $order->procurementDemands()->update([
                'purchase_order_id' => null,
                'status'            => 'pending',
            ]);

            // Kembalikan kuantitas Purchase Request dan buka kembali status PR ke Confirmed
            $order->reopenPurchaseRequest();

            $order->delete();
        });

        return redirect()->route('purchase.orders.index')
            ->with('success', 'Purchase Order berhasil dihapus dan status Purchase Request telah dibuka kembali.');
    }

    public function confirm(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $order = $purchaseOrder;
        abort_if($order->status !== PurchaseOrderStatus::Draft, 403);

        DB::transaction(function () use ($order) {
            $order->update(['status' => PurchaseOrderStatus::WaitingApproval]);
            $this->approvalService->request(
                PurchaseOrder::class,
                $order->id,
                $order->total_amount,
                "PO #{$order->po_number} membutuhkan approval sebelum dapat diproses."
            );
        });

        return redirect()->route('purchase.orders.index')
            ->with('info', "Purchase Order #{$order->po_number} telah diajukan ke Menu Approval.");
    }

    public function approve(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        abort_if(!Auth::user()->can('purchase.orders.approve'), 403, 'Anda tidak memiliki hak menyetujui Purchase Order.');
        abort_if($purchaseOrder->status !== PurchaseOrderStatus::WaitingApproval, 403, 'Purchase Order tidak dalam status menunggu persetujuan.');

        DB::transaction(function () use ($purchaseOrder) {
            $approval = $purchaseOrder->approvalRequests()->where('status', 'pending')->latest()->first();
            if ($approval) {
                $this->approvalService->approve($approval);
            }

            $purchaseOrder->update(['status' => PurchaseOrderStatus::Confirmed]);
        });

        return back()->with('success', "Purchase Order #{$purchaseOrder->po_number} berhasil disetujui (Approved) dan siap diteruskan ke supplier.");
    }

    public function revise(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        abort_if(!Auth::user()->can('purchase.orders.revise'), 403, 'Anda tidak memiliki hak meminta revisi Purchase Order.');
        abort_if($purchaseOrder->status !== PurchaseOrderStatus::WaitingApproval, 403, 'Purchase Order tidak dalam status menunggu persetujuan.');

        $request->validate([
            'revision_reason' => 'required|string|min:3',
        ], [
            'revision_reason.required' => 'Catatan revisi wajib diisi agar tim purchasing mengetahui apa yang perlu diperbaiki.',
            'revision_reason.min'      => 'Catatan revisi minimal 3 karakter.',
        ]);

        DB::transaction(function () use ($request, $purchaseOrder) {
            $approval = $purchaseOrder->approvalRequests()->where('status', 'pending')->latest()->first();
            if ($approval) {
                $this->approvalService->revise($approval, $request->revision_reason);
            }

            $purchaseOrder->update(['status' => PurchaseOrderStatus::Draft]);
        });

        return back()->with('success', "Purchase Order #{$purchaseOrder->po_number} berhasil dikembalikan ke status Draft untuk direvisi.");
    }

    public function reject(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        abort_if(!Auth::user()->can('purchase.orders.reject'), 403, 'Anda tidak memiliki hak menolak Purchase Order.');
        abort_if($purchaseOrder->status !== PurchaseOrderStatus::WaitingApproval, 403, 'Purchase Order tidak dalam status menunggu persetujuan.');

        $request->validate([
            'rejection_reason' => 'required|string|min:3|max:500',
        ], [
            'rejection_reason.required' => 'Alasan penolakan Purchase Order wajib diisi.',
            'rejection_reason.min'      => 'Alasan penolakan minimal 3 karakter.',
            'rejection_reason.max'      => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        $reason = trim((string) $request->rejection_reason);

        DB::transaction(function () use ($purchaseOrder, $reason) {
            $approval = $purchaseOrder->approvalRequests()->where('status', 'pending')->latest()->first();
            if ($approval) {
                $this->approvalService->reject($approval, $reason);
            }

            // Kembalikan procurement demands ke pending jika ada
            $purchaseOrder->procurementDemands()->update([
                'purchase_order_id' => null,
                'status'            => 'pending',
            ]);

            // Kembalikan kuantitas Purchase Request jika PO berasal dari PR dan buka kembali status PR ke Confirmed
            $purchaseOrder->reopenPurchaseRequest();

            $updateData = ['status' => PurchaseOrderStatus::Cancelled];
            if (\Illuminate\Support\Facades\Schema::hasColumn('purchase_orders', 'cancel_reason')) {
                $updateData['cancel_reason'] = $reason;
            } else {
                $updateData['notes'] = ($purchaseOrder->notes ? $purchaseOrder->notes . "\n" : '') . "[Alasan Penolakan]: " . $reason;
            }

            $purchaseOrder->update($updateData);
        });

        return back()->with('success', "Purchase Order #{$purchaseOrder->po_number} berhasil ditolak (Rejected) dan dibatalkan.");
    }


    public function cancel(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $order = $purchaseOrder;

        if ($order->status === PurchaseOrderStatus::Confirmed) {
            abort_if(!Auth::user()->can('purchase.orders.approve'), 403, 'Hanya approver Purchase Order yang dapat membatalkan PO yang sudah dikonfirmasi.');
            if ($order->goodsReceipts()->where('status', '!=', 'cancelled')->exists()) {
                return back()->with('error', 'Purchase Order tidak dapat dibatalkan karena sudah ada Penerimaan Barang (LPB).');
            }
        } else {
            abort_if(!in_array($order->status, [PurchaseOrderStatus::Draft, PurchaseOrderStatus::WaitingApproval]), 403, 'Purchase Order tidak dapat dibatalkan pada status saat ini.');
        }

        $request->validate([
            'cancel_reason' => 'required|string|min:3|max:500',
        ], [
            'cancel_reason.required' => 'Alasan pembatalan Purchase Order wajib diisi.',
            'cancel_reason.min'      => 'Alasan pembatalan minimal 3 karakter.',
            'cancel_reason.max'      => 'Alasan pembatalan maksimal 500 karakter.',
        ]);

        $reason = trim((string) $request->cancel_reason);

        DB::transaction(function () use ($order, $reason) {
            // Batalkan approval request yang masih pending jika ada
            $order->approvalRequests()->where('status', 'pending')->update([
                'status'           => 'rejected',
                'rejection_reason' => $reason,
            ]);

            // Kembalikan procurement demands ke pending jika ada
            $order->procurementDemands()->update([
                'purchase_order_id' => null,
                'status'            => 'pending',
            ]);

            // Kembalikan kuantitas Purchase Request jika PO berasal dari PR dan buka kembali status PR ke Confirmed
            $order->reopenPurchaseRequest();

            $updateData = ['status' => PurchaseOrderStatus::Cancelled];
            if (\Illuminate\Support\Facades\Schema::hasColumn('purchase_orders', 'cancel_reason')) {
                $updateData['cancel_reason'] = $reason;
            } else {
                $updateData['notes'] = ($order->notes ? $order->notes . "\n" : '') . "[Alasan Pembatalan]: " . $reason;
            }

            $order->update($updateData);
        });

        return back()->with('success', 'Purchase Order #' . $order->po_number . ' berhasil dibatalkan dan status Purchase Request telah dibuka kembali.');
    }

    public function exportPdf(PurchaseOrder $purchaseOrder)
    {
        abort_if(!in_array($purchaseOrder->status, [
            PurchaseOrderStatus::Confirmed,
            PurchaseOrderStatus::PartiallyReceived,
            PurchaseOrderStatus::Done,
        ]), 403, 'PDF hanya dapat diunduh setelah Purchase Order disetujui.');

        $order = $purchaseOrder;
        $order->load(['supplier', 'warehouse', 'user', 'items.product', 'approvalRequests.approver']);

        $safeNumber = str_replace(['/', '\\'], '-', $order->po_number);
        $filename = str_starts_with($safeNumber, 'PO-') ? $safeNumber : "PO-{$safeNumber}";

        return $this->streamPdf('pdf.purchase-order', compact('order'), $filename);
    }

    private function generateNumber(): string
    {
        return $this->generateDocumentNumber(PurchaseOrder::class, 'po_number', 'PO');
    }

    private function sanitizeOrderInputs(Request $request): void
    {
        $mergeData = [];
        if ($request->has('discount_percent') && $request->discount_percent !== null && $request->discount_percent !== '') {
            $cleanedPct = str_replace(',', '.', trim((string) $request->discount_percent));
            if (is_numeric($cleanedPct)) {
                $mergeData['discount_percent'] = (float) $cleanedPct;
            }
        }
        if ($request->has('discount_amount')) {
            $cleaned = str_replace(['.', ','], ['', '.'], (string)$request->discount_amount);
            $mergeData['discount_amount'] = is_numeric($cleaned) ? (float)$cleaned : 0;
        }
        if ($request->has('items') && is_array($request->items)) {
            $items = $request->items;
            foreach ($items as $k => $item) {
                if (isset($item['unit_price'])) {
                    $cleaned = str_replace(['.', ','], ['', '.'], (string)$item['unit_price']);
                    $items[$k]['unit_price'] = is_numeric($cleaned) ? (float)$cleaned : 0;
                }
            }
            $mergeData['items'] = $items;
        }
        if (!empty($mergeData)) {
            $request->merge($mergeData);
        }
    }
}
