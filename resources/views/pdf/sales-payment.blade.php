@extends('layouts.pdf')

@section('title', ($payment->voucher_type ?? 'BBM') . ' - ' . $payment->voucher_number)
@section('doc-title', $payment->voucher_title)
@section('doc-subtitle', 'No. Voucher: ' . $payment->voucher_number)

@section('content')
    {{-- CUSTOMER & PAYMENT DETAILS SECTION (Side by Side) --}}
    <table class="parties-table">
        <tr>
            <td style="width: 52%; vertical-align: top; padding-right: 15px;">
                <div class="section-heading">DITERIMA DARI (CUSTOMER)</div>
                <div class="party-name">{{ $payment->salesInvoice->salesOrder->customer->name ?? '-' }}</div>
                <div class="party-info">
                    @if($payment->salesInvoice->salesOrder->customer?->address)
                        {{ $payment->salesInvoice->salesOrder->customer->address }}<br>
                    @endif
                    @if($payment->salesInvoice->salesOrder->customer?->phone)
                        Telp: {{ $payment->salesInvoice->salesOrder->customer->phone }}<br>
                    @endif
                    @if($payment->salesInvoice->salesOrder->customer?->email)
                        Email: {{ $payment->salesInvoice->salesOrder->customer->email }}<br>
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
                    <th class="text-left" style="width: 22%;">No. Invoice Penjualan</th>
                    <th class="text-center" style="width: 13%;">Tanggal Invoice</th>
                    <th class="text-center" style="width: 13%;">Tgl Jatuh Tempo</th>
                    <th class="text-right" style="width: 16%;">Total Nilai Tagihan</th>
                    <th class="text-right" style="width: 16%;">Jumlah Bayar</th>
                    <th class="text-right" style="width: 15%;">Sisa Tagihan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="text-center">1</td>
                    <td class="text-left" style="font-weight: 600; color: #111;">
                        {{ $payment->salesInvoice->invoice_number ?? '-' }}
                    </td>
                    <td class="text-center">{{ $payment->salesInvoice->invoice_date ? $payment->salesInvoice->invoice_date->format('d/m/Y') : '-' }}</td>
                    <td class="text-center">{{ $payment->salesInvoice->due_date ? $payment->salesInvoice->due_date->format('d/m/Y') : '-' }}</td>
                    <td class="text-right">Rp {{ number_format($payment->salesInvoice->effective_total_amount ?? $payment->salesInvoice->total_amount, 0, ',', '.') }}</td>
                    <td class="text-right" style="font-weight: 600; color: #111;">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($payment->salesInvoice->outstanding_amount ?? 0, 0, ',', '.') }}</td>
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
            ['label' => 'Diterima / Dicatat Oleh', 'name' => $payment->user->name ?? 'Staff Keuangan', 'role' => 'Keuangan & Kasir'],
            ['label' => 'Disetujui / Otorisasi', 'name' => 'Manajer Keuangan', 'role' => 'Otorisasi Kas/Bank'],
        ]
    ])
@endsection
