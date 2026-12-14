<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
// Master Data
use App\Http\Controllers\Master\ProductController;
use App\Http\Controllers\Master\ProductCategoryController;
use App\Http\Controllers\Master\WarehouseController;
use App\Http\Controllers\Master\SupplierController;
use App\Http\Controllers\Master\CustomerController;
use App\Http\Controllers\Master\ChartOfAccountController;
use App\Http\Controllers\Master\UserController;
use App\Http\Controllers\Master\RoleController;
use App\Http\Controllers\Master\GeneralController;
// Purchase
use App\Http\Controllers\Purchase\PurchaseRequestController;
use App\Http\Controllers\Purchase\PurchaseOrderController;
use App\Http\Controllers\Purchase\ProcurementDemandController;
use App\Http\Controllers\Purchase\GoodsReceiptController;
use App\Http\Controllers\Purchase\PurchaseInvoiceController;
use App\Http\Controllers\Purchase\PurchaseReturnController;
use App\Http\Controllers\Purchase\PurchasePaymentController;
use App\Http\Controllers\Purchase\PurchaseReportController;
// Inventory
use App\Http\Controllers\Inventory\StockMovementController;
use App\Http\Controllers\Inventory\WarehouseTransferController;
use App\Http\Controllers\Inventory\StockOpnameController;
use App\Http\Controllers\Inventory\StockOpnameCountController;
use App\Http\Controllers\Inventory\StockDispositionController;
use App\Http\Controllers\Inventory\InventoryReportController;
// Sales
use App\Http\Controllers\Sales\SalesOrderController;
use App\Http\Controllers\Sales\DeliveryController;
use App\Http\Controllers\Sales\SalesInvoiceController;
use App\Http\Controllers\Sales\SalesReturnController;
use App\Http\Controllers\Sales\SalesPaymentController;
use App\Http\Controllers\Sales\SalesReportController;
// Accounting
use App\Http\Controllers\Accounting\JournalEntryController;
use App\Http\Controllers\Accounting\ReportController;
use App\Http\Controllers\Accounting\FixedAssetController;
use App\Http\Controllers\Accounting\AssetConfirmationController;
use App\Http\Controllers\Accounting\AssetDisposalController;
use App\Http\Controllers\Accounting\FixedAssetTypeController;
use App\Http\Controllers\Accounting\OpeningBalanceController;
use App\Http\Controllers\Accounting\PeriodController;
use App\Http\Controllers\Accounting\CashBankReceiptController;
use App\Http\Controllers\Accounting\CashBankExpenseController;
use App\Http\Controllers\Accounting\DebitNoteController;
use App\Http\Controllers\Accounting\CreditNoteController;
use App\Http\Controllers\Accounting\InterfaceController;
use App\Http\Controllers\Accounting\UnpostController;
// Approval
use App\Http\Controllers\ApprovalController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware(['auth', 'verified'])->group(function () {

    // --- Dashboard ---
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // --- Profile (Breeze) ---
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // =========================================================
    // MASTER DATA
    // =========================================================
    Route::middleware('permission')->prefix('master')->name('master.')->group(function () {
        Route::patch('products/{product}/toggle-status', [ProductController::class, 'toggleStatus'])->name('products.toggle-status');
        Route::resource('products', ProductController::class);
        Route::patch('categories/{category}/toggle-status', [ProductCategoryController::class, 'toggleStatus'])->name('categories.toggle-status');
        Route::resource('categories', ProductCategoryController::class);
        Route::patch('warehouses/{warehouse}/toggle-status', [WarehouseController::class, 'toggleStatus'])->name('warehouses.toggle-status');
        Route::resource('warehouses', WarehouseController::class);
        Route::patch('suppliers/{supplier}/toggle-status', [SupplierController::class, 'toggleStatus'])->name('suppliers.toggle-status');
        Route::resource('suppliers', SupplierController::class);
        Route::patch('customers/{customer}/toggle-status', [CustomerController::class, 'toggleStatus'])->name('customers.toggle-status');
        Route::resource('customers', CustomerController::class);
        Route::resource('generals', GeneralController::class);
    });

    Route::middleware('permission')->prefix('master')->name('master.')->group(function () {
        Route::patch('chart-of-accounts/{chart_of_account}/toggle-status', [ChartOfAccountController::class, 'toggleStatus'])->name('chart-of-accounts.toggle-status');
        Route::resource('chart-of-accounts', ChartOfAccountController::class);
    });

    Route::middleware('permission')->prefix('master')->name('master.')->group(function () {
        Route::resource('users', UserController::class);
        // Role & Hak Akses (default khusus Super Admin, lihat Role::SUPERADMIN_ONLY)
        Route::resource('roles', RoleController::class)->except(['show']);
    });

    // =========================================================
    // PURCHASE MODULE
    // =========================================================
    Route::middleware('permission')->prefix('purchase')->name('purchase.')->group(function () {
        Route::get('requests/{purchase_request}/items-json', [PurchaseRequestController::class, 'apiGetItems'])->name('requests.items-json');
        Route::patch('requests/{purchase_request}/submit', [PurchaseRequestController::class, 'submit'])->name('requests.submit');
        Route::patch('requests/{purchase_request}/approve', [PurchaseRequestController::class, 'approve'])->name('requests.approve');
        Route::patch('requests/{purchase_request}/reject', [PurchaseRequestController::class, 'reject'])->name('requests.reject');
        Route::patch('requests/{purchase_request}/revise', [PurchaseRequestController::class, 'revise'])->name('requests.revise');
        Route::resource('requests', PurchaseRequestController::class)->parameters(['requests' => 'purchase_request']);
    });

    Route::middleware('permission')->prefix('purchase')->name('purchase.')->group(function () {
        Route::get('demands', [ProcurementDemandController::class, 'index'])->name('demands.index');
        Route::resource('orders', PurchaseOrderController::class)->parameters(['orders' => 'purchase_order']);
        Route::patch('orders/{purchase_order}/confirm', [PurchaseOrderController::class, 'confirm'])->name('orders.confirm');
        Route::patch('orders/{purchase_order}/cancel', [PurchaseOrderController::class, 'cancel'])->name('orders.cancel');

        Route::middleware('permission')->group(function () {
            Route::patch('orders/{purchase_order}/approve', [PurchaseOrderController::class, 'approve'])->name('orders.approve');
            Route::patch('orders/{purchase_order}/revise',  [PurchaseOrderController::class, 'revise'])->name('orders.revise');
            Route::patch('orders/{purchase_order}/reject',  [PurchaseOrderController::class, 'reject'])->name('orders.reject');
        });

        Route::resource('returns', PurchaseReturnController::class)->only(['index', 'create', 'store', 'show']);
        Route::patch('returns/{return}/send', [PurchaseReturnController::class, 'send'])->name('returns.send');
        Route::patch('returns/{return}/complete', [PurchaseReturnController::class, 'complete'])->name('returns.complete');
    });


    Route::middleware('permission')->prefix('purchase')->name('purchase.')->group(function () {
        Route::post('goods-receipts/{goods_receipt}/post', [GoodsReceiptController::class, 'post'])->name('goods-receipts.post');
        Route::post('goods-receipts/{goods_receipt}/submit', [GoodsReceiptController::class, 'post'])->name('goods-receipts.submit');
        Route::resource('goods-receipts', GoodsReceiptController::class);
    });

    Route::middleware('permission')->prefix('purchase')->name('purchase.')->group(function () {
        Route::post('invoices/{invoice}/post', [PurchaseInvoiceController::class, 'post'])->name('invoices.post');
        Route::resource('invoices', PurchaseInvoiceController::class);
    });

    Route::middleware('permission')->prefix('purchase')->name('purchase.')->group(function () {
        Route::post('payments/{payment}/post', [PurchasePaymentController::class, 'post'])->name('payments.post');
        Route::resource('payments', PurchasePaymentController::class);
    });

    Route::get('purchase/reports/lookup-documents', [PurchaseReportController::class, 'lookupDocuments'])->name('purchase.reports.lookup-documents');
    Route::middleware('permission')->prefix('purchase')->name('purchase.')->group(function () {
        Route::get('reports/pr', [PurchaseReportController::class, 'prReport'])->name('reports.pr');
        Route::get('reports/pr/pdf', [PurchaseReportController::class, 'prReportPdf'])->name('reports.pr.pdf');
        Route::get('reports/pr/excel', [PurchaseReportController::class, 'prReportExcel'])->name('reports.pr.excel');
        Route::get('reports/po', [PurchaseReportController::class, 'poReport'])->name('reports.po');
        Route::get('reports/po/pdf', [PurchaseReportController::class, 'poReportPdf'])->name('reports.po.pdf');
        Route::get('reports/po/excel', [PurchaseReportController::class, 'poReportExcel'])->name('reports.po.excel');
        Route::get('reports/fulfillment', [PurchaseReportController::class, 'fulfillment'])->name('reports.fulfillment');
        Route::get('reports/fulfillment/pdf', [PurchaseReportController::class, 'fulfillmentPdf'])->name('reports.fulfillment.pdf');
        Route::get('reports/fulfillment/excel', [PurchaseReportController::class, 'fulfillmentExcel'])->name('reports.fulfillment.excel');
        Route::get('reports/pb', [PurchaseReportController::class, 'pbReport'])->name('reports.pb');
        Route::get('reports/pb/pdf', [PurchaseReportController::class, 'pbReportPdf'])->name('reports.pb.pdf');
        Route::get('reports/pb/excel', [PurchaseReportController::class, 'pbReportExcel'])->name('reports.pb.excel');
        Route::get('reports/pi', [PurchaseReportController::class, 'piReport'])->name('reports.pi');
        Route::get('reports/pi/pdf', [PurchaseReportController::class, 'piReportPdf'])->name('reports.pi.pdf');
        Route::get('reports/pi/excel', [PurchaseReportController::class, 'piReportExcel'])->name('reports.pi.excel');
        Route::get('reports/recap-by-product', [PurchaseReportController::class, 'recapByProduct'])->name('reports.recap-by-product');
        Route::get('reports/recap-by-product/pdf', [PurchaseReportController::class, 'recapByProductPdf'])->name('reports.recap-by-product.pdf');
        Route::get('reports/recap-by-product/excel', [PurchaseReportController::class, 'recapByProductExcel'])->name('reports.recap-by-product.excel');
    });

    // =========================================================
    // INVENTORY MODULE
    // =========================================================
    Route::middleware('permission')->prefix('inventory')->name('inventory.')->group(function () {
        Route::get('stock-card', [StockMovementController::class, 'stockCard'])->name('stock-card');
        Route::get('stock-card/pdf', [StockMovementController::class, 'stockCardPdf'])->name('stock-card.pdf');
        Route::get('stock-card/excel', [StockMovementController::class, 'stockCardExcel'])->name('stock-card.excel');
        Route::get('movements', [StockMovementController::class, 'index'])->name('movements.index');
        Route::resource('transfers', WarehouseTransferController::class)->except(['destroy']);
        Route::patch('transfers/{transfer}/ship', [WarehouseTransferController::class, 'ship'])->name('transfers.ship');
        Route::patch('transfers/{transfer}/receive', [WarehouseTransferController::class, 'receive'])->name('transfers.receive');
        Route::patch('transfers/{transfer}/cancel', [WarehouseTransferController::class, 'cancel'])->name('transfers.cancel');
        Route::resource('stock-opnames', StockOpnameCountController::class);
        Route::patch('stock-opnames/{stockOpname}/confirm', [StockOpnameCountController::class, 'confirm'])->name('stock-opnames.confirm');
        Route::get('stock-opnames/{stockOpname}/pdf', [StockOpnameCountController::class, 'exportPdf'])->name('stock-opnames.pdf');
        Route::resource('opname', StockOpnameController::class)->only(['index', 'create', 'store', 'show']);
        Route::patch('opname/{opname}/complete', [StockOpnameController::class, 'complete'])->name('opname.complete');
        Route::resource('dispositions', StockDispositionController::class)->only(['index', 'create', 'store']);
    });

    Route::middleware('permission')->prefix('inventory')->name('inventory.')->group(function () {
        Route::get('stock-summary', [StockMovementController::class, 'summary'])->name('stock-summary');
        Route::get('stock-summary/pdf', [StockMovementController::class, 'summaryPdf'])->name('stock-summary.pdf');
        Route::get('stock-summary/excel', [StockMovementController::class, 'summaryExcel'])->name('stock-summary.excel');
        Route::get('reports/returns-by-product', [InventoryReportController::class, 'returnsByProduct'])->name('reports.returns-by-product');
    });

    // =========================================================
    // SALES MODULE
    // =========================================================
    Route::middleware('permission')->prefix('sales')->name('sales.')->group(function () {
        Route::resource('orders', SalesOrderController::class)->parameters(['orders' => 'sales_order']);
        Route::patch('orders/{sales_order}/confirm', [SalesOrderController::class, 'confirm'])->name('orders.confirm');
        Route::patch('orders/{sales_order}/cancel', [SalesOrderController::class, 'cancel'])->name('orders.cancel');

        Route::middleware('permission')->group(function () {
            Route::patch('orders/{sales_order}/approve', [SalesOrderController::class, 'approve'])->name('orders.approve');
            Route::patch('orders/{sales_order}/revise', [SalesOrderController::class, 'revise'])->name('orders.revise');
            Route::patch('orders/{sales_order}/reject', [SalesOrderController::class, 'reject'])->name('orders.reject');
        });

        Route::resource('returns', SalesReturnController::class)->only(['index', 'create', 'store', 'show']);
        Route::patch('returns/{return}/receive', [SalesReturnController::class, 'receive'])->name('returns.receive');
        Route::patch('returns/{return}/complete', [SalesReturnController::class, 'complete'])->name('returns.complete');
    });

    Route::middleware('permission')->prefix('sales')->name('sales.')->group(function () {
        Route::patch('deliveries/{delivery}/confirm-receipt', [DeliveryController::class, 'confirmReceipt'])->name('deliveries.confirm-receipt');
        Route::resource('deliveries', DeliveryController::class)->only(['index', 'create', 'store', 'show']);
    });

    Route::middleware('permission')->prefix('sales')->name('sales.')->group(function () {
        Route::patch('invoices/{invoice}/tax-invoice', [SalesInvoiceController::class, 'updateTaxInvoice'])->name('invoices.tax-invoice.update');
        Route::post('invoices/{invoice}/post', [SalesInvoiceController::class, 'post'])->name('invoices.post');
        Route::resource('invoices', SalesInvoiceController::class);
        Route::post('payments/{payment}/post', [SalesPaymentController::class, 'post'])->name('payments.post');
        Route::resource('payments', SalesPaymentController::class);
    });

    Route::get('sales/reports/lookup-documents', [SalesReportController::class, 'lookupDocuments'])->name('sales.reports.lookup-documents');
    Route::middleware('permission')->prefix('sales')->name('sales.')->group(function () {
        Route::get('reports/so', [SalesReportController::class, 'soReport'])->name('reports.so');
        Route::get('reports/so/pdf', [SalesReportController::class, 'soReportPdf'])->name('reports.so.pdf');
        Route::get('reports/so/excel', [SalesReportController::class, 'soReportExcel'])->name('reports.so.excel');
        Route::get('reports/sj', [SalesReportController::class, 'sjReport'])->name('reports.sj');
        Route::get('reports/sj/pdf', [SalesReportController::class, 'sjReportPdf'])->name('reports.sj.pdf');
        Route::get('reports/sj/excel', [SalesReportController::class, 'sjReportExcel'])->name('reports.sj.excel');
        Route::get('reports/si', [SalesReportController::class, 'siReport'])->name('reports.si');
        Route::get('reports/si/pdf', [SalesReportController::class, 'siReportPdf'])->name('reports.si.pdf');
        Route::get('reports/si/excel', [SalesReportController::class, 'siReportExcel'])->name('reports.si.excel');
        Route::get('reports/omset', [SalesReportController::class, 'omsetReport'])->name('reports.omset');
        Route::get('reports/omset/pdf', [SalesReportController::class, 'omsetReportPdf'])->name('reports.omset.pdf');
        Route::get('reports/omset/excel', [SalesReportController::class, 'omsetReportExcel'])->name('reports.omset.excel');
        Route::get('reports/fulfillment', [SalesReportController::class, 'fulfillment'])->name('reports.fulfillment');
        Route::get('reports/fulfillment/pdf', [SalesReportController::class, 'fulfillmentPdf'])->name('reports.fulfillment.pdf');
        Route::get('reports/fulfillment/excel', [SalesReportController::class, 'fulfillmentExcel'])->name('reports.fulfillment.excel');
        Route::get('reports/recap-by-product', [SalesReportController::class, 'recapByProduct'])->name('reports.recap-by-product');
        Route::get('reports/recap-by-product/pdf', [SalesReportController::class, 'recapByProductPdf'])->name('reports.recap-by-product.pdf');
        Route::get('reports/recap-by-product/excel', [SalesReportController::class, 'recapByProductExcel'])->name('reports.recap-by-product.excel');
    });

    // =========================================================
    // ACCOUNTING MODULE
    // =========================================================
    Route::middleware('permission')->prefix('accounting')->name('accounting.')->group(function () {
        Route::resource('journals', JournalEntryController::class);
        Route::patch('journals/{journal}/post', [JournalEntryController::class, 'post'])->name('journals.post');

        // Fixed Assets & Inventaris (Master Tipe Asset, Master Asset & Transaksi)
        Route::resource('fixed-asset-types', FixedAssetTypeController::class);
        Route::resource('fixed-assets', FixedAssetController::class);
        Route::resource('asset-confirmations', AssetConfirmationController::class);
        Route::patch('asset-confirmations/{assetConfirmation}/confirm', [AssetConfirmationController::class, 'confirm'])->name('asset-confirmations.confirm');
        Route::patch('asset-depreciations/{schedule}/post', [AssetConfirmationController::class, 'postDepreciation'])->name('asset-depreciations.post');
        Route::resource('asset-disposals', AssetDisposalController::class);
        Route::patch('asset-disposals/{assetDisposal}/post', [AssetDisposalController::class, 'post'])->name('asset-disposals.post');

        // Saldo Awal Neraca
        Route::get('opening-balance', [OpeningBalanceController::class, 'index'])->name('opening-balance.index');
        Route::post('opening-balance', [OpeningBalanceController::class, 'store'])->name('opening-balance.store');

        // Periode Akuntansi & Closing
        Route::get('periods', [PeriodController::class, 'index'])->name('periods.index');
        Route::post('periods/generate', [PeriodController::class, 'generate'])->name('periods.generate');
        Route::get('periods/{period}', [PeriodController::class, 'show'])->name('periods.show');

        // Closing, Unclose (reopen) & Unpost hanya Super Admin
        Route::middleware('permission')->group(function () {
            Route::post('periods/{period}/close', [PeriodController::class, 'close'])->name('periods.close');
            Route::post('periods/{period}/reopen', [PeriodController::class, 'reopen'])->name('periods.reopen');

            Route::get('unpost-logs', [UnpostController::class, 'index'])->name('unpost-logs.index');
            Route::post('unpost/{type}/{id}', [UnpostController::class, 'store'])
                ->whereIn('type', array_keys(\App\Services\UnpostService::TYPES))
                ->whereNumber('id')
                ->name('unpost.store');
        });

        // Interface Akuntansi (Mapping General -> CoA)
        Route::patch('interfaces/{interface}/toggle-status', [InterfaceController::class, 'toggleStatus'])->name('interfaces.toggle-status');
        Route::resource('interfaces', InterfaceController::class);

        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('general-journal', [ReportController::class, 'generalJournal'])->name('general-journal');
            Route::get('general-journal/pdf', [ReportController::class, 'generalJournalPdf'])->name('general-journal.pdf');
            Route::get('general-journal/excel', [ReportController::class, 'generalJournalExcel'])->name('general-journal.excel');
            Route::get('ledger', [ReportController::class, 'ledger'])->name('ledger');
            Route::get('ledger/pdf', [ReportController::class, 'ledgerPdf'])->name('ledger.pdf');
            Route::get('trial-balance', [ReportController::class, 'trialBalance'])->name('trial-balance');
            Route::get('cash-flow', [ReportController::class, 'cashFlow'])->name('cash-flow');
            Route::get('cash-flow/pdf', [ReportController::class, 'cashFlowPdf'])->name('cash-flow.pdf');
            Route::get('cash-flow/excel', [ReportController::class, 'cashFlowExcel'])->name('cash-flow.excel');
            Route::get('cash-forecast', [ReportController::class, 'cashForecast'])->name('cash-forecast');
            Route::get('cash-forecast/pdf', [ReportController::class, 'cashForecastPdf'])->name('cash-forecast.pdf');
            Route::get('cash-forecast/excel', [ReportController::class, 'cashForecastExcel'])->name('cash-forecast.excel');
            Route::get('receivables', [ReportController::class, 'receivables'])->name('receivables');
            Route::get('receivables/pdf', [ReportController::class, 'receivablesPdf'])->name('receivables.pdf');
            Route::get('receivables/excel', [ReportController::class, 'receivablesExcel'])->name('receivables.excel');
            Route::get('payables', [ReportController::class, 'payables'])->name('payables');
            Route::get('payables/pdf', [ReportController::class, 'payablesPdf'])->name('payables.pdf');
            Route::get('payables/excel', [ReportController::class, 'payablesExcel'])->name('payables.excel');
            Route::get('receivables-upcoming', [ReportController::class, 'receivablesUpcoming'])->name('receivables-upcoming');
            Route::get('receivables-upcoming/pdf', [ReportController::class, 'receivablesUpcomingPdf'])->name('receivables-upcoming.pdf');
            Route::get('receivables-upcoming/excel', [ReportController::class, 'receivablesUpcomingExcel'])->name('receivables-upcoming.excel');
            Route::get('payables-upcoming', [ReportController::class, 'payablesUpcoming'])->name('payables-upcoming');
            Route::get('payables-upcoming/pdf', [ReportController::class, 'payablesUpcomingPdf'])->name('payables-upcoming.pdf');
            Route::get('payables-upcoming/excel', [ReportController::class, 'payablesUpcomingExcel'])->name('payables-upcoming.excel');
            Route::get('payables-by-vendor', [ReportController::class, 'payablesByVendor'])->name('payables-by-vendor');
            Route::get('payables-by-vendor/pdf', [ReportController::class, 'payablesByVendorPdf'])->name('payables-by-vendor.pdf');
            Route::get('payables-by-vendor/excel', [ReportController::class, 'payablesByVendorExcel'])->name('payables-by-vendor.excel');
            Route::get('receivables-by-customer', [ReportController::class, 'receivablesByCustomer'])->name('receivables-by-customer');
            Route::get('receivables-by-customer/pdf', [ReportController::class, 'receivablesByCustomerPdf'])->name('receivables-by-customer.pdf');
            Route::get('receivables-by-customer/excel', [ReportController::class, 'receivablesByCustomerExcel'])->name('receivables-by-customer.excel');
            Route::get('ledger-payable/{supplier}', [ReportController::class, 'ledgerPayable'])->name('ledger-payable');
            Route::get('ledger-receivable/{customer}', [ReportController::class, 'ledgerReceivable'])->name('ledger-receivable');
            Route::get('profit-loss', [ReportController::class, 'profitLoss'])->name('profit-loss');
            Route::get('profit-loss/pdf', [ReportController::class, 'profitLossPdf'])->name('profit-loss.pdf');
            Route::get('profit-loss/excel', [ReportController::class, 'profitLossExcel'])->name('profit-loss.excel');
            Route::get('gross-profit', [ReportController::class, 'grossProfit'])->name('gross-profit');
            Route::get('balance-sheet', [ReportController::class, 'balanceSheet'])->name('balance-sheet');
            Route::get('balance-sheet/pdf', [ReportController::class, 'balanceSheetPdf'])->name('balance-sheet.pdf');
            Route::get('balance-sheet/excel', [ReportController::class, 'balanceSheetExcel'])->name('balance-sheet.excel');
            Route::get('stock-valuation', [ReportController::class, 'stockValuation'])->name('stock-valuation');
        });

        // Cash Bank Receipt
        Route::resource('cash-bank-receipts', CashBankReceiptController::class);
        Route::patch('cash-bank-receipts/{cashBankReceipt}/post', [CashBankReceiptController::class, 'post'])->name('cash-bank-receipts.post');
        Route::patch('cash-bank-receipts/{cashBankReceipt}/cancel', [CashBankReceiptController::class, 'cancel'])->name('cash-bank-receipts.cancel');

        // Cash Bank Expense
        Route::resource('cash-bank-expenses', CashBankExpenseController::class);
        Route::patch('cash-bank-expenses/{cashBankExpense}/post', [CashBankExpenseController::class, 'post'])->name('cash-bank-expenses.post');
        Route::patch('cash-bank-expenses/{cashBankExpense}/cancel', [CashBankExpenseController::class, 'cancel'])->name('cash-bank-expenses.cancel');

        // Debet Note
        Route::get('debit-notes/invoices', [DebitNoteController::class, 'getInvoices'])->name('debit-notes.invoices');
        Route::get('debit-notes/{debitNote}/print', [DebitNoteController::class, 'print'])->name('debit-notes.print');
        Route::patch('debit-notes/{debitNote}/post', [DebitNoteController::class, 'post'])->name('debit-notes.post');
        Route::patch('debit-notes/{debitNote}/cancel', [DebitNoteController::class, 'cancel'])->name('debit-notes.cancel');
        Route::resource('debit-notes', DebitNoteController::class)->parameters(['debit-notes' => 'debitNote']);

        // Credit Note
        Route::get('credit-notes/invoices', [CreditNoteController::class, 'getInvoices'])->name('credit-notes.invoices');
        Route::get('credit-notes/{creditNote}/print', [CreditNoteController::class, 'print'])->name('credit-notes.print');
        Route::patch('credit-notes/{creditNote}/post', [CreditNoteController::class, 'post'])->name('credit-notes.post');
        Route::patch('credit-notes/{creditNote}/cancel', [CreditNoteController::class, 'cancel'])->name('credit-notes.cancel');
        Route::resource('credit-notes', CreditNoteController::class)->parameters(['credit-notes' => 'creditNote']);
    });

    // =========================================================
    // APPROVALS (default: Admin, diatur di Role & Hak Akses)
    // =========================================================
    Route::middleware('permission')->prefix('approvals')->name('approvals.')->group(function () {
        Route::get('/', [ApprovalController::class, 'index'])->name('index');
        Route::patch('{approval}/approve', [ApprovalController::class, 'approve'])->name('approve');
        Route::patch('{approval}/revise', [ApprovalController::class, 'revise'])->name('revise');
        Route::patch('{approval}/reject', [ApprovalController::class, 'reject'])->name('reject');
    });

    // =========================================================
    // WILAYAH / REGIONS CASCADING DROPDOWN
    // =========================================================
    Route::prefix('regions')->name('regions.')->group(function () {
        Route::get('provinces', [\App\Http\Controllers\RegionController::class, 'provinces'])->name('provinces');
        Route::get('provinces/{provinceId}/regencies', [\App\Http\Controllers\RegionController::class, 'regencies'])->name('regencies');
        Route::get('regencies/{regencyId}/districts', [\App\Http\Controllers\RegionController::class, 'districts'])->name('districts');
        Route::get('districts/{districtId}/villages', [\App\Http\Controllers\RegionController::class, 'villages'])->name('villages');
    });

    // =========================================================
    // PDF EXPORT
    // =========================================================
    Route::middleware('permission')->prefix('pdf')->name('pdf.')->group(function () {
        Route::get('purchase-request/{purchase_request}', [PurchaseRequestController::class, 'exportPdf'])->name('purchase-request');
        Route::get('purchase-order/{purchase_order}', [PurchaseOrderController::class, 'exportPdf'])->name('purchase-order');
        Route::get('purchase-invoice/{invoice}', [PurchaseInvoiceController::class, 'exportPdf'])->name('purchase-invoice');
        Route::get('delivery/{delivery}', [DeliveryController::class, 'exportPdf'])->name('delivery');
        Route::get('sales-order/{sales_order}', [SalesOrderController::class, 'exportPdf'])->name('sales-order');
        Route::get('sales-invoice/{invoice}', [SalesInvoiceController::class, 'exportPdf'])->name('sales-invoice');
        Route::get('purchase-payment/{payment}', [PurchasePaymentController::class, 'exportPdf'])->name('purchase-payment');
        Route::get('sales-payment/{payment}', [SalesPaymentController::class, 'exportPdf'])->name('sales-payment');
        Route::get('cash-bank-expense/{cashBankExpense}', [CashBankExpenseController::class, 'exportPdf'])->name('cash-bank-expense');
        Route::get('cash-bank-receipt/{cashBankReceipt}', [CashBankReceiptController::class, 'exportPdf'])->name('cash-bank-receipt');
    });
});

require __DIR__.'/auth.php';
