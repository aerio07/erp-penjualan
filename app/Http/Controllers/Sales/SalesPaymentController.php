<?php

namespace App\Http\Controllers\Sales;

use App\Enums\PaymentStatus;
use App\Enums\SalesInvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\AppInterface;
use App\Models\ChartOfAccount;
use App\Models\SalesInvoice;
use App\Models\SalesPayment;
use App\Services\JournalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

use App\Traits\HasListFilters;
use App\Traits\ExportsPdfDocument;

class SalesPaymentController extends Controller
{
    use HasListFilters, ExportsPdfDocument;

    public function __construct(
        private JournalService $journalService,
        private \App\Services\ApprovalService $approvalService
    ) {}

    public function index(Request $request): View
    {
        $query = SalesPayment::with(['salesInvoice.salesOrder.customer', 'user', 'chartOfAccount']);

        $query = $this->applySearch($query, $request, ['payment_number', 'reference_number', 'salesInvoice.invoice_number', 'salesInvoice.salesOrder.customer.name', 'notes']);
        $query = $this->applyFilter($query, $request, 'method');
        $query = $this->applyFilter($query, $request, 'status');
        $query = $this->applyFilter($query, $request, 'payment_type');
        $query = $this->applyFilter($query, $request, 'chart_of_account_id');
        $query = $this->applyDateRange($query, $request, 'payment_date');
        $query = $this->applySort($query, $request, ['payment_number', 'payment_date', 'amount', 'status', 'method', 'created_at'], 'payment_date', 'desc');

        $perPage = (int) $request->get('per_page', 10);
        $payments = $query->paginate($perPage)->withQueryString();

        $coas = $this->getKasAccounts()
            ->merge($this->getBankAccounts())
            ->unique('id')
            ->sortBy('code')
            ->values();

        return view('sales.payments.index', compact('payments', 'coas'));
    }

    /**
     * Ambil daftar Chart of Account dari Interface Akuntansi berdasarkan kode/nama variabel.
     */
    protected function getAccountsFromInterface(string $variableName): Collection
    {
        $interface = AppInterface::where('status', true)
            ->whereHas('interfaceVariable', function ($q) use ($variableName) {
                $q->where('status', true)
                    ->where(function ($sub) use ($variableName) {
                        $sub->whereRaw('LOWER(value1) = ?', [strtolower($variableName)])
                            ->orWhereRaw('LOWER(code) = ?', [strtolower($variableName)]);
                    });
            })
            ->with(['details' => function ($q) {
                $q->where('status', true)->with('chartOfAccount');
            }])
            ->first();

        if (!$interface || $interface->details->isEmpty()) {
            return collect();
        }

        return $interface->details
            ->map(fn($detail) => $detail->chartOfAccount)
            ->filter(fn($coa) => $coa && $coa->is_active)
            ->sortBy('code')
            ->values();
    }

    protected function getKasAccounts(): Collection
    {
        return $this->getAccountsFromInterface('var_kas');
    }

    protected function getBankAccounts(): Collection
    {
        return $this->getAccountsFromInterface('var_bank');
    }

    protected function getPiutangAccounts(): Collection
    {
        return $this->getAccountsFromInterface('var_ar');
    }

    public function create(Request $request): View
    {
        $selectedInvoiceId = $request->query('invoice_id');
        $unpaidInvoices = SalesInvoice::with(['salesOrder.customer', 'payments', 'items'])
            ->whereIn('status', [SalesInvoiceStatus::Unpaid->value, SalesInvoiceStatus::Partial->value])
            ->orderByDesc('id')
            ->get()
            ->filter(fn($invoice) => $invoice->outstanding_amount > 0)
            ->values();

        $kasAccounts = $this->getKasAccounts();
        $bankAccounts = $this->getBankAccounts();
        $piutangConfigured = $this->getPiutangAccounts()->isNotEmpty();

        $missingInterfaces = [];
        if ($kasAccounts->isEmpty()) $missingInterfaces[] = 'var_kas';
        if ($bankAccounts->isEmpty()) $missingInterfaces[] = 'var_bank';
        if (!$piutangConfigured) $missingInterfaces[] = 'var_ar';

        return view('sales.payments.create', compact('unpaidInvoices', 'selectedInvoiceId', 'kasAccounts', 'bankAccounts', 'piutangConfigured', 'missingInterfaces'));
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->has('amount')) {
            $cleanAmount = str_replace('.', '', (string) $request->amount);
            $cleanAmount = str_replace(',', '.', $cleanAmount);
            $request->merge(['amount' => $cleanAmount]);
        }

        $request->validate([
            'sales_invoice_id'    => 'required|exists:sales_invoices,id',
            'chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'payment_type'        => 'required|in:kas,bank',
            'amount'              => 'required|numeric|min:1',
            'payment_date'        => 'required|date',
            'method'              => 'required|in:cash,transfer,cek',
            'reference_number'    => 'nullable|string',
            'notes'               => 'nullable|string',
        ], [
            'sales_invoice_id.required'    => 'Invoice Penjualan wajib dipilih.',
            'chart_of_account_id.required' => 'Akun Kas / Bank (COA) wajib dipilih.',
            'payment_type.required'        => 'Tipe Pembayaran (Kas/Bank) wajib dipilih.',
            'amount.required'              => 'Nominal penerimaan wajib diisi.',
            'amount.min'                   => 'Nominal penerimaan harus lebih besar dari 0.',
            'payment_date.required'        => 'Tanggal penerimaan wajib diisi.',
            'method.required'              => 'Metode pembayaran wajib dipilih.',
        ]);

        app(\App\Services\AccountingPeriodService::class)->assertDateNotLocked($request->payment_date);

        $varName = ($request->payment_type === 'kas') ? 'var_kas' : 'var_bank';
        $typeName = strtoupper($request->payment_type);
        $validAccounts = ($request->payment_type === 'kas') ? $this->getKasAccounts() : $this->getBankAccounts();

        if ($validAccounts->isEmpty()) {
            return back()->with('error', "Akun {$typeName} ({$varName}) belum di-setting pada Interface Akuntansi. Silakan atur di menu Interface Akuntansi terlebih dahulu.")->withInput();
        }

        if (!$validAccounts->pluck('id')->contains($request->chart_of_account_id)) {
            return back()->with('error', "Akun COA yang dipilih bukan merupakan akun {$typeName} yang terdaftar pada {$varName} di Interface Akuntansi.")->withInput();
        }

        return DB::transaction(function () use ($request) {
            $invoice = SalesInvoice::with(['payments', 'items'])->lockForUpdate()->findOrFail($request->sales_invoice_id);

            if ($invoice->isDraft()) {
                return back()->with('error', 'Invoice masih berstatus Draft dan belum diposting. Pembayaran piutang tidak dapat dicatat.')->withInput();
            }

            if ($request->amount > $invoice->outstanding_amount + 0.01) {
                return back()->with('error', "Jumlah penerimaan (Rp " . number_format($request->amount, 0, ',', '.') . ") melebihi sisa piutang (Rp " . number_format($invoice->outstanding_amount, 0, ',', '.') . ").")->withInput();
            }

            $paymentNumber = SalesPayment::generatePaymentNumber($request->method, $request->payment_date, $request->payment_type);

            SalesPayment::create([
                'payment_number'      => $paymentNumber,
                'sales_invoice_id'    => $invoice->id,
                'chart_of_account_id' => $request->chart_of_account_id,
                'user_id'             => Auth::id(),
                'amount'              => $request->amount,
                'status'              => PaymentStatus::Draft,
                'payment_date'        => $request->payment_date,
                'payment_type'        => $request->payment_type,
                'method'              => $request->method,
                'reference_number'    => $request->reference_number,
                'notes'               => $request->notes,
            ]);

            return redirect()->route('sales.payments.index')
                ->with('success', 'Draft Penerimaan Piutang berhasil disimpan. Silakan buka detail pembayaran untuk memposting.');
        });
    }

    public function show(SalesPayment $payment): View
    {
        $payment->load(['salesInvoice.salesOrder.customer', 'salesInvoice.payments', 'user', 'chartOfAccount']);
        $invoice = $payment->salesInvoice;
        $otherPaid = $invoice
            ? (float) $invoice->payments->filter(fn($p) => $p->id !== $payment->id && $p->status === PaymentStatus::Posted)->sum('amount')
            : 0;
        $maxAllowed = $invoice ? max(0, $invoice->effective_total_amount - $otherPaid) : 0;

        $piutangConfigured = $this->getPiutangAccounts()->isNotEmpty();

        return view('sales.payments.show', compact('payment', 'invoice', 'otherPaid', 'maxAllowed', 'piutangConfigured'));
    }

    public function edit(SalesPayment $payment): View
    {
        abort_if($payment->isPosted(), 403, 'Penerimaan piutang yang sudah diposting tidak dapat diedit.');

        $payment->load(['salesInvoice.salesOrder.customer', 'salesInvoice.payments', 'chartOfAccount']);
        $invoice = $payment->salesInvoice;

        $otherPaid = (float) $invoice->payments->filter(fn($p) => $p->id !== $payment->id && $p->status === PaymentStatus::Posted)->sum('amount');
        $maxAllowed = max(0, $invoice->effective_total_amount - $otherPaid);

        $kasAccounts = $this->getKasAccounts();
        $bankAccounts = $this->getBankAccounts();
        $piutangConfigured = $this->getPiutangAccounts()->isNotEmpty();

        return view('sales.payments.edit', compact('payment', 'invoice', 'maxAllowed', 'otherPaid', 'kasAccounts', 'bankAccounts', 'piutangConfigured'));
    }

    public function update(Request $request, SalesPayment $payment): RedirectResponse
    {
        abort_if($payment->isPosted(), 403, 'Penerimaan piutang yang sudah diposting tidak dapat diubah.');

        if ($request->has('amount')) {
            $cleanAmount = str_replace('.', '', (string) $request->amount);
            $cleanAmount = str_replace(',', '.', $cleanAmount);
            $request->merge(['amount' => $cleanAmount]);
        }

        $request->validate([
            'chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'payment_type'        => 'required|in:kas,bank',
            'amount'              => 'required|numeric|min:1',
            'payment_date'        => 'required|date',
            'method'              => 'required|in:cash,transfer,cek',
            'reference_number'    => 'nullable|string',
            'notes'               => 'nullable|string',
        ], [
            'chart_of_account_id.required' => 'Akun Kas / Bank (COA) wajib dipilih.',
            'payment_type.required'        => 'Tipe Pembayaran (Kas/Bank) wajib dipilih.',
            'amount.required'              => 'Nominal penerimaan wajib diisi.',
            'amount.min'                   => 'Nominal penerimaan harus lebih besar dari 0.',
            'payment_date.required'        => 'Tanggal penerimaan wajib diisi.',
            'method.required'              => 'Metode pembayaran wajib dipilih.',
        ]);

        app(\App\Services\AccountingPeriodService::class)->assertDateNotLocked($request->payment_date);

        $varName = ($request->payment_type === 'kas') ? 'var_kas' : 'var_bank';
        $typeName = strtoupper($request->payment_type);
        $validAccounts = ($request->payment_type === 'kas') ? $this->getKasAccounts() : $this->getBankAccounts();

        if ($validAccounts->isEmpty()) {
            return back()->with('error', "Akun {$typeName} ({$varName}) belum di-setting pada Interface Akuntansi. Silakan atur di menu Interface Akuntansi terlebih dahulu.")->withInput();
        }

        if (!$validAccounts->pluck('id')->contains($request->chart_of_account_id)) {
            return back()->with('error', "Akun COA yang dipilih bukan merupakan akun {$typeName} yang terdaftar pada {$varName} di Interface Akuntansi.")->withInput();
        }

        return DB::transaction(function () use ($request, $payment) {
            $invoice = SalesInvoice::with(['payments', 'items'])->lockForUpdate()->findOrFail($payment->sales_invoice_id);

            $otherPaid = $invoice->payments()->where('id', '!=', $payment->id)->where('status', '!=', PaymentStatus::Draft->value)->sum('amount');
            $maxAllowed = $invoice->effective_total_amount - $otherPaid;

            if ($request->amount > $maxAllowed + 0.01) {
                return back()->with('error', "Jumlah penerimaan (Rp " . number_format($request->amount, 0, ',', '.') . ") melebihi sisa piutang tagihan (Maks: Rp " . number_format($maxAllowed, 0, ',', '.') . ").")->withInput();
            }

            $payment->update([
                'chart_of_account_id' => $request->chart_of_account_id,
                'payment_type'        => $request->payment_type,
                'amount'              => $request->amount,
                'payment_date'        => $request->payment_date,
                'method'              => $request->method,
                'reference_number'    => $request->reference_number,
                'notes'               => $request->notes,
            ]);

            return redirect()->route('sales.payments.index')
                ->with('success', 'Draft Penerimaan Piutang berhasil diperbarui.');
        });
    }

    public function post(SalesPayment $payment): RedirectResponse
    {
        abort_if($payment->isPosted(), 422, 'Penerimaan piutang ini sudah berstatus posted.');
        if ($payment->status === PaymentStatus::WaitingApproval) {
            return back()->with('error', 'Penerimaan piutang ini sedang menunggu approval.');
        }

        if ($this->getPiutangAccounts()->isEmpty()) {
            return back()->with('error', "Akun Pembayaran Piutang (var_ar) belum di-setting pada Interface Akuntansi. Silakan atur di menu Interface Akuntansi terlebih dahulu.");
        }

        return DB::transaction(function () use ($payment) {
            $payment = SalesPayment::lockForUpdate()->findOrFail($payment->id);
            $invoice = SalesInvoice::with(['payments', 'items'])->lockForUpdate()->findOrFail($payment->sales_invoice_id);

            if ($payment->amount > $invoice->outstanding_amount + 0.01) {
                return back()->with('error', "Jumlah penerimaan (Rp " . number_format($payment->amount, 0, ',', '.') . ") melebihi sisa piutang (Rp " . number_format($invoice->outstanding_amount, 0, ',', '.') . ").");
            }

            $payment->update(['status' => PaymentStatus::WaitingApproval]);
            $this->approvalService->request(
                SalesPayment::class,
                $payment->id,
                (float) $payment->amount,
                'Pengajuan posting Penerimaan Piutang #' . ($payment->payment_number ?? $payment->voucher_number)
            );

            return redirect()->route('sales.payments.show', $payment)
                ->with('success', 'Penerimaan Piutang berhasil diajukan untuk approval.');
        });
    }

    public function processApproval(SalesPayment $payment, int $approverId): void
    {
        $payment = SalesPayment::lockForUpdate()->findOrFail($payment->id);
        $invoice = SalesInvoice::with(['payments', 'items'])->lockForUpdate()->findOrFail($payment->sales_invoice_id);

        if ($payment->amount > $invoice->outstanding_amount + 0.01) {
            throw new \InvalidArgumentException("Jumlah penerimaan (Rp " . number_format($payment->amount, 0, ',', '.') . ") melebihi sisa piutang (Rp " . number_format($invoice->outstanding_amount, 0, ',', '.') . ").");
        }

        $payment->update(['status' => PaymentStatus::Posted]);

        $invoice->unsetRelation('payments');
        $newTotalPaid = (float) $invoice->payments()->where('status', PaymentStatus::Posted->value)->sum('amount');
        $status = ($newTotalPaid >= $invoice->effective_total_amount - 0.01) ? SalesInvoiceStatus::Paid : ($newTotalPaid > 0 ? SalesInvoiceStatus::Partial : SalesInvoiceStatus::Unpaid);
        $invoice->update(['status' => $status]);

        // Jurnal Otomatis
        $entry = $this->journalService->createFromSalesPayment($payment);
        $this->journalService->postEntry($entry);
    }

    public function destroy(SalesPayment $payment): RedirectResponse
    {
        abort_if($payment->isPosted(), 403, 'Penerimaan piutang yang sudah diposting tidak dapat dihapus.');

        $payment->delete();

        return redirect()->route('sales.payments.index')
            ->with('success', 'Draft Penerimaan Piutang berhasil dihapus.');
    }

    public function exportPdf(SalesPayment $payment)
    {
        abort_if(!$payment->isPosted(), 403, 'PDF bukti penerimaan pembayaran hanya dapat dicetak setelah status Posted.');

        $payment->load(['salesInvoice.salesOrder.customer', 'user']);
        $safeNumber = $payment->voucher_number;

        return $this->streamPdf('pdf.sales-payment', compact('payment'), $safeNumber);
    }
}
