@extends('layouts.pdf')

@section('title', ($payment->voucher_type ?? 'BBK') . ' - ' . $payment->voucher_number)
@section('doc-title', $payment->voucher_title)
@section('doc-subtitle', 'No. Voucher: ' . $payment->voucher_number)

@section('content')
    {{-- SUPPLIER & PAYMENT DETAILS SECTION (Side by Side) --}}
    <table class="parties-table">
        <tr>
            <td style="width: 52%; vertical-align: top; padding-right: 15px;">
                <div class="section-heading">DIBAYARKAN KEPADA (SUPPLIER)</div>
                <div class="party-name">{{ $payment->purchaseInvoice->purchaseOrder->supplier->name ?? '-' }}</div>
                <div class="party-info">
                    @if($payment->purchaseInvoice->purchaseOrder->supplier?->address)
                        {{ $payment->purchaseInvoice->purchaseOrder->supplier->address }}<br>
                    @endif
                    @if($payment->purchaseInvoice->purchaseOrder->supplier?->phone)
                        Telp: {{ $payment->purchaseInvoice->purchaseOrder->supplier->phone }}<br>
                    @endif
                    @if($payment->purchaseInvoice->purchaseOrder->supplier?->email)
                        Email: {{ $payment->purchaseInvoice->purchaseOrder->supplier->email }}<br>
                    @endif
                    @if($payment->purchaseInvoice->purchaseOrder->supplier?->bank_name || $payment->purchaseInvoice->purchaseOrder->supplier?->bank_account_number)
                        <div style="margin-top: 5px; padding-top: 5px; border-top: 1px dashed #cccccc;">
                            <strong>Rekening Supplier:</strong><br>
                            {{ $payment->purchaseInvoice->purchaseOrder->supplier->bank_name ?? 'Bank' }} - {{ $payment->purchaseInvoice->purchaseOrder->supplier->bank_account_number }}
                            @if($payment->purchaseInvoice->purchaseOrder->supplier->bank_account_holder)
                                (a.n {{ $payment->purchaseInvoice->purchaseOrder->supplier->bank_account_holder }})
                            @endif
                        </div>
                    @endif
                </div>
            </td>
            <td style="width: 48%; vertical-align: top;">
                <div class="section-heading">RINCIAN PEMBAYARAN</div>
                <table class="details-table">
                    <tr>
                        <td class="detail-label">No. Voucher</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value">{{ $payment->voucher_number }}</td>
                    </tr>
                    <tr>
                        <td class="detail-label">Tanggal Pembayaran</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value">{{ $payment->payment_date ? $payment->payment_date->format('d/m/Y') : '-' }}</td>
                    </tr>
                    <tr>
                        <td class="detail-label">Metode Pembayaran</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value" style="font-weight: bold; text-transform: uppercase;">{{ $payment->method }} ({{ $payment->voucher_type }})</td>
                    </tr>
                    @if(!empty(trim($payment->reference_number ?? '')))
                    <tr>
                        <td class="detail-label">No. Ref / Transfer</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value">{{ $payment->reference_number }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td class="detail-label">Total Pembayaran</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value" style="font-weight: 700;">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- ITEMS SECTION --}}
    <div class="items-section">
        <div class="section-heading">RINCIAN INVOICE</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 5%;">No.</th>
                    <th class="text-left" style="width: 22%;">No. Invoice Pembelian</th>
                    <th class="text-center" style="width: 13%;">Tanggal Invoice</th>
                    <th class="text-center" style="width: 13%;">Tgl Jatuh Tempo</th>
                    <th class="text-right" style="width: 16%;">Total Nilai Tagihan</th>
                    <th class="text-right" style="width: 16%;">Jumlah Bayar</th>
                    <th class="text-right" style="width: 15%;">Sisa Hutang</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="text-center">1</td>
                    <td class="text-left">
                        <span style="font-weight: 600; color: #111;">{{ $payment->purchaseInvoice->invoice_number ?? '-' }}</span>
                        @if($payment->purchaseInvoice->supplier_invoice_number)
                            <br><span style="font-size: 7.5pt; color: #555555;">(No. Faktur Vendor: {{ $payment->purchaseInvoice->supplier_invoice_number }})</span>
                        @endif
                    </td>
                    <td class="text-center">{{ $payment->purchaseInvoice->invoice_date ? $payment->purchaseInvoice->invoice_date->format('d/m/Y') : '-' }}</td>
                    <td class="text-center">{{ $payment->purchaseInvoice->due_date ? $payment->purchaseInvoice->due_date->format('d/m/Y') : '-' }}</td>
                    <td class="text-right">Rp {{ number_format($payment->purchaseInvoice->effective_total_amount ?? $payment->purchaseInvoice->total_amount, 0, ',', '.') }}</td>
                    <td class="text-right" style="font-weight: 600; color: #111;">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($payment->purchaseInvoice->outstanding_amount ?? 0, 0, ',', '.') }}</td>
                </tr>
            </tbody>
            <tfoot>
                <tr class="grand-total-row">
                    <td colspan="5" class="text-right" style="font-weight: 700; padding: 7px 8px; text-transform: uppercase; border-top: 1px solid #e0e0e0; border-bottom: 1px solid #e2e8f0;">TOTAL PEMBAYARAN:</td>
                    <td class="text-right" style="font-weight: 700; padding: 7px 8px; color: #111; border-top: 1px solid #e0e0e0; border-bottom: 1px solid #e2e8f0;">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                    <td style="border-top: 1px solid #e0e0e0; border-bottom: 1px solid #e2e8f0;"></td>
                </tr>
                <tr style="background: #f8fafc;">
                    <td colspan="7" style="padding: 6px 10px; font-size: 8.5pt; border-bottom: 1px solid #e2e8f0;">
                        <span style="font-weight: 700; color: #333;">Terbilang:</span>
                        <span style="font-style: italic; color: #0f172a; font-weight: 600;"># {{ terbilang($payment->amount) }} #</span>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    {{-- NOTES SECTION --}}
    @if(!empty(trim($payment->notes ?? '')))
    <div class="terms-section" style="margin-top: 15px;">
        <div class="section-heading">KETERANGAN / NOTES:</div>
        <div class="terms-content" style="font-size: 8.5pt; color: #333; line-height: 1.5;">
            {{ $payment->notes }}
        </div>
    </div>
    @endif
@endsection

@section('signatures')
    @include('pdf.partials.signatures', [
        'cols' => [
            ['label' => 'Dibuat Oleh', 'name' => $payment->user->name ?? 'Staff Keuangan', 'role' => 'Keuangan & Akuntansi'],
            ['label' => 'Disetujui / Dibayarkan', 'name' => 'Manajer Keuangan', 'role' => 'Otorisasi Kas/Bank'],
        ]
    ])
@endsection
