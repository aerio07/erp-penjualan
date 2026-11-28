@extends('layouts.pdf')

@section('title', 'Debet Note - ' . $debitNote->dn_number)
@section('doc-title', 'BUKTI DEBET NOTE')
@section('doc-subtitle', 'No. Debet Note: ' . $debitNote->dn_number)

@php
    $partner = $debitNote->dn_type === 'AP' ? $debitNote->supplier : $debitNote->customer;
@endphp

@section('content')
    {{-- PARTNER & DEBIT NOTE DETAILS SECTION (Side by Side) --}}
    <table class="parties-table">
        <tr>
            <td style="width: 52%; vertical-align: top; padding-right: 15px;">
                <div class="section-heading">PIHAK TERKAIT ({{ $debitNote->dn_type === 'AP' ? 'SUPPLIER / VENDOR' : 'CUSTOMER' }})</div>
                <div class="party-name">{{ $debitNote->partner_name }}</div>
                <div class="party-info">
                    @if($partner?->address)
                        {{ $partner->address }}<br>
                    @endif
                    @if($partner?->phone)
                        Telp: {{ $partner->phone }}<br>
                    @endif
                    @if($partner?->email)
                        Email: {{ $partner->email }}<br>
                    @endif
                </div>
            </td>
            <td style="width: 48%; vertical-align: top;">
                <div class="section-heading">RINCIAN DEBET NOTE</div>
                <table class="details-table">
                    <tr>
                        <td class="detail-label">No. Debet Note</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value">{{ $debitNote->dn_number }}</td>
                    </tr>
                    <tr>
                        <td class="detail-label">Tanggal Transaksi</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value">{{ $debitNote->dn_date ? $debitNote->dn_date->format('d/m/Y') : '-' }}</td>
                    </tr>
                    <tr>
                        <td class="detail-label">Tipe Debet Note</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value">{{ $debitNote->dn_type }} ({{ $debitNote->dn_type === 'AP' ? 'Potong Hutang Vendor' : 'Potong Piutang Customer' }})</td>
                    </tr>
                    <tr>
                        <td class="detail-label">Pengaturan Pajak</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value">{{ $debitNote->tax_type }} ({{ $debitNote->tax_rate }}%)</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- INVOICES SECTION --}}
    <div class="items-section">
        <div class="section-heading">RINCIAN FAKTUR YANG DIPOTONG</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 5%;">No.</th>
                    <th class="text-left" style="width: 21%;">No. Invoice</th>
                    <th class="text-left" style="width: 17%;">No. Surat Jalan / Reff</th>
                    <th class="text-center" style="width: 12%;">Tanggal Inv</th>
                    <th class="text-right" style="width: 15%;">Sisa Tagihan</th>
                    <th class="text-right" style="width: 15%;">Potongan DN</th>
                    <th class="text-right" style="width: 15%;">Sisa Akhir</th>
                </tr>
            </thead>
            <tbody>
                @forelse($debitNote->invoices as $idx => $inv)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-left" style="font-weight: 600; color: #111;">{{ $inv->invoice_number }}</td>
                    <td class="text-left">{{ $inv->delivery_order_number ?: '-' }}</td>
                    <td class="text-center">{{ $inv->invoice_date ? $inv->invoice_date->format('d/m/Y') : '-' }}</td>
                    <td class="text-right">Rp {{ number_format($inv->remaining_amount, 0, ',', '.') }}</td>
                    <td class="text-right" style="font-weight: 600; color: #111;">Rp {{ number_format($inv->dn_amount, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($inv->balance_amount, 0, ',', '.') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 15px; color: #888;">Tidak ada rincian faktur.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- COA ALLOCATION SECTION --}}
    <div class="items-section" style="margin-top: 14px;">
        <div class="section-heading">ALOKASI AKUN PEMBUKUAN (COA)</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 5%;">No.</th>
                    <th class="text-left" style="width: 24%;">Akun Debet</th>
                    <th class="text-left" style="width: 24%;">Akun Kredit</th>
                    <th class="text-left" style="width: 21%;">Keterangan</th>
                    <th class="text-right" style="width: 14%;">Nominal DN</th>
                    <th class="text-right" style="width: 12%;">Pajak</th>
                </tr>
            </thead>
            <tbody>
                @forelse($debitNote->accounts as $idx => $acc)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-left" style="font-weight: 600; color: #111;">{{ $acc->debitAccount->code ?? '' }} - {{ $acc->debitAccount->name ?? '-' }}</td>
                    <td class="text-left" style="font-weight: 600; color: #111;">{{ $acc->creditAccount->code ?? '' }} - {{ $acc->creditAccount->name ?? '-' }}</td>
                    <td class="text-left" style="font-size: 8pt; color: #555;">{{ $acc->notes ?: '-' }}</td>
                    <td class="text-right" style="font-weight: 600;">Rp {{ number_format($acc->dn_amount, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($acc->tax_amount, 0, ',', '.') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center" style="padding: 15px; color: #888;">Tidak ada alokasi akun.</td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="grand-total-row">
                    <td colspan="4" class="text-right" style="font-weight: 700; padding: 7px 8px; text-transform: uppercase; border-top: 1px solid #e0e0e0; border-bottom: 1px solid #e2e8f0;">TOTAL POTONGAN DN:</td>
                    <td colspan="2" class="text-right" style="font-weight: 700; padding: 7px 8px; color: #111; border-top: 1px solid #e0e0e0; border-bottom: 1px solid #e2e8f0;">Rp {{ number_format($debitNote->total_amount, 0, ',', '.') }}</td>
                </tr>
                <tr style="background: #f8fafc;">
                    <td colspan="6" style="padding: 6px 10px; font-size: 8.5pt; border-bottom: 1px solid #e2e8f0;">
                        <span style="font-weight: 700; color: #333;">Terbilang:</span>
                        <span style="font-style: italic; color: #0f172a; font-weight: 600;"># {{ terbilang($debitNote->total_amount) }} #</span>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    {{-- NOTES SECTION --}}
    @if(!empty(trim($debitNote->notes ?? '')))
    <div class="terms-section" style="margin-top: 15px;">
        <div class="section-heading">KETERANGAN / NOTES:</div>
        <div class="terms-content" style="font-size: 8.5pt; color: #333; line-height: 1.5;">
            {{ $debitNote->notes }}
        </div>
    </div>
    @endif
@endsection

@section('signatures')
    @include('pdf.partials.signatures', [
        'cols' => [
            ['label' => 'Dibuat Oleh', 'name' => $debitNote->creator->name ?? 'Staff Keuangan', 'role' => 'Keuangan & Akuntansi'],
            ['label' => 'Diperiksa Oleh', 'name' => 'Supervisor Keuangan', 'role' => 'Verifikasi'],
            ['label' => 'Disetujui Oleh', 'name' => $debitNote->poster->name ?? 'Manajer Keuangan', 'role' => 'Otorisasi'],
        ]
    ])
@endsection
