<?php

namespace App\Http\Controllers;

use App\Enums\GoodsReceiptStatus;
use App\Enums\PaymentStatus;
use App\Enums\PurchaseInvoiceStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\PurchaseReturnStatus;
use App\Enums\SalesInvoiceStatus;
use App\Enums\SalesOrderStatus;
use App\Enums\SalesReturnStatus;
use App\Http\Controllers\Accounting\CashBankExpenseController;
use App\Http\Controllers\Accounting\CashBankReceiptController;
use App\Http\Controllers\Accounting\CreditNoteController;
use App\Http\Controllers\Accounting\DebitNoteController;
use App\Http\Controllers\Accounting\JournalEntryController;
use App\Http\Controllers\Inventory\StockOpnameController;
use App\Http\Controllers\Inventory\StockOpnameCountController;
use App\Http\Controllers\Inventory\WarehouseTransferController;
use App\Http\Controllers\Purchase\GoodsReceiptController;
use App\Http\Controllers\Purchase\PurchaseInvoiceController;
use App\Http\Controllers\Purchase\PurchasePaymentController;
use App\Http\Controllers\Purchase\PurchaseReturnController;
use App\Http\Controllers\Sales\SalesInvoiceController;
use App\Http\Controllers\Sales\SalesPaymentController;
use App\Http\Controllers\Sales\SalesReturnController;
use App\Models\ApprovalRequest;
use App\Models\CashBankExpense;
use App\Models\CashBankReceipt;
use App\Models\CreditNote;
use App\Models\DebitNote;
use App\Models\GoodsReceipt;
use App\Models\JournalEntry;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use App\Models\PurchasePayment;
use App\Models\PurchaseRequest;
use App\Models\PurchaseReturn;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\SalesPayment;
use App\Models\SalesReturn;
use App\Models\StockOpname;
use App\Models\StockOpnameCount;
use App\Models\WarehouseTransfer;
use App\Services\ApprovalService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

use App\Traits\HasListFilters;

class ApprovalController extends Controller
{
    use HasListFilters;

    public function __construct(
        private ApprovalService $approvalService,
        private StockService $stockService
    ) {}

    public function index(Request $request): View
    {
        $query = ApprovalRequest::with(['requester', 'approvable']);

        $query = $this->applySearch($query, $request, ['request_number', 'notes', 'rejection_reason']);
        $query = $this->applyFilter($query, $request, 'status');
        $query = $this->applyFilter($query, $request, 'approvable_type');
        $query = $this->applyDateRange($query, $request, 'created_at');
        $query = $this->applySort($query, $request, ['request_number', 'amount', 'status', 'created_at'], 'created_at', 'desc');

        $perPage = (int) $request->get('per_page', 10);
        $pendingApprovals = (clone $query)->where('status', 'pending')->paginate($perPage, ['*'], 'pending_page')->withQueryString();

        $myApprovals = ApprovalRequest::with(['requester', 'approvable', 'approver'])
            ->whereIn('status', ['approved', 'rejected', 'revised'])
            ->orderByRaw('COALESCE(approved_at, updated_at) DESC')
            ->paginate(10, ['*'], 'history_page')
            ->withQueryString();

        return view('approvals.index', compact('pendingApprovals', 'myApprovals'));
    }

    public function approve(ApprovalRequest $approval): RedirectResponse
    {
        try {
            DB::transaction(function () use ($approval) {
                $this->approvalService->approve($approval);

                $approvable = $approval->approvable;
                if ($approvable && method_exists($approvable, 'update')) {
                    $approverId = auth()->id() ?? 1;
                    $controllerMap = [
                        GoodsReceipt::class      => GoodsReceiptController::class,
                        StockOpnameCount::class  => StockOpnameCountController::class,
                        PurchaseInvoice::class   => PurchaseInvoiceController::class,
                        SalesInvoice::class      => SalesInvoiceController::class,
                        PurchasePayment::class   => PurchasePaymentController::class,
                        SalesPayment::class      => SalesPaymentController::class,
                        PurchaseReturn::class    => PurchaseReturnController::class,
                        SalesReturn::class       => SalesReturnController::class,
                        StockOpname::class       => StockOpnameController::class,
                        WarehouseTransfer::class => WarehouseTransferController::class,
                        JournalEntry::class      => JournalEntryController::class,
                        CashBankReceipt::class   => CashBankReceiptController::class,
                        CashBankExpense::class   => CashBankExpenseController::class,
                        DebitNote::class         => DebitNoteController::class,
                        CreditNote::class        => CreditNoteController::class,
                    ];

                    $class = get_class($approvable);
                    if (isset($controllerMap[$class])) {
                        app($controllerMap[$class])->processApproval($approvable, $approverId);
                    } elseif ($approvable instanceof PurchaseRequest) {
                        $approvable->update([
                            'status'      => PurchaseRequestStatus::Confirmed,
                            'approved_by' => $approverId,
                            'approved_at' => now(),
                        ]);
                    } else {
                        $status = ($approvable instanceof SalesOrder) ? SalesOrderStatus::Confirmed : PurchaseOrderStatus::Confirmed;
                        $approvable->update(['status' => $status]);

                        if ($approvable instanceof SalesOrder) {
                            $this->stockService->allocateStockForSalesOrder($approvable);
                        }
                    }
                }
            });

            return back()->with('success', "Approval #{$approval->request_number} berhasil disetujui.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menyetujui approval: ' . $e->getMessage());
        }
    }

    public function reject(Request $request, ApprovalRequest $approval): RedirectResponse
    {
        $request->validate(['rejection_reason' => 'nullable|string']);

        $this->approvalService->reject($approval, $request->rejection_reason);

        $approvable = $approval->approvable;
        if ($approvable && method_exists($approvable, 'update')) {
            if ($approvable instanceof GoodsReceipt) {
                $approvable->update([
                    'status'           => GoodsReceiptStatus::Rejected,
                    'rejection_reason' => $request->rejection_reason,
                    'approved_by'      => auth()->id(),
                    'approved_at'      => now(),
                ]);
            } elseif ($approvable instanceof StockOpnameCount) {
                $approvable->update([
                    'status'           => 'rejected',
                    'rejection_reason' => $request->rejection_reason,
                    'confirmed_by'     => auth()->id(),
                    'confirmed_at'     => now(),
                ]);
            } elseif ($approvable instanceof PurchaseRequest) {
                $approvable->update([
                    'status'           => PurchaseRequestStatus::Rejected,
                    'rejection_reason' => $request->rejection_reason,
                    'approved_by'      => auth()->id(),
                    'approved_at'      => now(),
                ]);
            } elseif ($approvable instanceof SalesOrder || $approvable instanceof PurchaseOrder) {
                $status = ($approvable instanceof SalesOrder) ? SalesOrderStatus::Cancelled : PurchaseOrderStatus::Cancelled;
                $approvable->update(['status' => $status]);

                if ($approvable instanceof SalesOrder) {
                    $this->stockService->releaseReservationsForSalesOrder($approvable);
                } elseif ($approvable instanceof PurchaseOrder) {
                    $approvable->procurementDemands()->update([
                        'purchase_order_id' => null,
                        'status'            => 'pending',
                    ]);
                    $approvable->reopenPurchaseRequest();
                }
            } else {
                $rejectStatus = match (true) {
                    $approvable instanceof PurchaseInvoice => PurchaseInvoiceStatus::Rejected,
                    $approvable instanceof SalesInvoice    => SalesInvoiceStatus::Rejected,
                    $approvable instanceof PurchasePayment,
                    $approvable instanceof SalesPayment    => PaymentStatus::Rejected,
                    $approvable instanceof PurchaseReturn  => PurchaseReturnStatus::Rejected,
                    $approvable instanceof SalesReturn     => SalesReturnStatus::Rejected,
                    default                                => 'rejected',
                };
                $approvable->update(['status' => $rejectStatus]);
            }
        }

        return back()->with('success', "Approval #{$approval->request_number} berhasil ditolak.");
    }

    public function revise(Request $request, ApprovalRequest $approval): RedirectResponse
    {
        $request->validate(['revision_reason' => 'required|string|min:3'], [
            'revision_reason.required' => 'Alasan revisi wajib diisi!',
            'revision_reason.min'      => 'Alasan revisi minimal 3 karakter!',
        ]);

        $this->approvalService->revise($approval, $request->revision_reason);

        $approvable = $approval->approvable;
        if ($approvable && method_exists($approvable, 'update')) {
            if ($approvable instanceof GoodsReceipt) {
                $approvable->update([
                    'status'           => GoodsReceiptStatus::Revised,
                    'rejection_reason' => $request->revision_reason,
                ]);
            } elseif ($approvable instanceof StockOpnameCount) {
                $approvable->update([
                    'status'           => 'revised',
                    'rejection_reason' => $request->revision_reason,
                ]);
            } elseif ($approvable instanceof PurchaseRequest) {
                $approvable->update([
                    'status'           => PurchaseRequestStatus::Revised,
                    'rejection_reason' => $request->revision_reason,
                ]);
            } elseif ($approvable instanceof PurchaseOrder) {
                $approvable->update([
                    'status'        => PurchaseOrderStatus::Draft,
                    'cancel_reason' => $request->revision_reason,
                ]);
                $approvable->procurementDemands()->update([
                    'purchase_order_id' => null,
                    'status'            => 'pending',
                ]);
            } elseif ($approvable instanceof SalesOrder) {
                $approvable->update([
                    'status'             => SalesOrderStatus::Draft,
                    'fulfillment_status' => 'pending',
                ]);
                $this->stockService->releaseReservationsForSalesOrder($approvable);
            } else {
                $reviseStatus = match (true) {
                    $approvable instanceof PurchaseInvoice => PurchaseInvoiceStatus::Revised,
                    $approvable instanceof SalesInvoice    => SalesInvoiceStatus::Revised,
                    $approvable instanceof PurchasePayment,
                    $approvable instanceof SalesPayment    => PaymentStatus::Revised,
                    $approvable instanceof PurchaseReturn  => PurchaseReturnStatus::Revised,
                    $approvable instanceof SalesReturn     => SalesReturnStatus::Revised,
                    default                                => 'revised',
                };
                $approvable->update(['status' => $reviseStatus]);
            }
        }

        return back()->with('success', "Approval #{$approval->request_number} dikembalikan untuk revisi.");
    }
}
