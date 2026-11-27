@extends('layouts.pdf')

@section('title', ($cashBankExpense->type === 'KAS' ? 'Bukti Kas Keluar' : 'Bukti Bank Keluar') . ' - ' . ($cashBankExpense->voucher_number ?: $cashBankExpense->expense_number))
@section('doc-title', $cashBankExpense->type === 'KAS' ? 'BUKTI KAS KELUAR' : 'BUKTI BANK KELUAR')
@section('doc-subtitle', 'No. Voucher: ' . ($cashBankExpense->voucher_number ?: $cashBankExpense->expense_number))

@section('content')
    {{-- SUMBER DANA & DETAIL TRANSAKSI (Side by Side) --}}
    <table class="parties-table">
        <tr>
            <td style="width: 52%; vertical-align: top; padding-right: 15px;">
                <div class="section-heading">SUMBER DANA & PEMBUAT</div>
                <div class="party-name">
                    @if($cashBankExpense->account)
                        [{{ $cashBankExpense->account->code }}] {{ $cashBankExpense->account->name }}
                    @else
                        -
                    @endif
                </div>
                <div class="party-info">
                    Tipe Kas / Bank: {{ $cashBankExpense->type }}<br>
                    Dibuat Oleh: {{ $cashBankExpense->creator->name ?? '-' }}<br>
                    @if(!empty(trim($cashBankExpense->reference_number ?? '')))
                        No. Reference: {{ $cashBankExpense->reference_number }}<br>
                    @endif
                </div>
            </td>
            <td style="width: 48%; vertical-align: top;">
                <div class="section-heading">RINCIAN PENGELUARAN</div>
                <table class="details-table">
                    <tr>
                        <td class="detail-label">No. Voucher</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value">{{ $cashBankExpense->voucher_number ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="detail-label">No. Pengeluaran</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value">{{ $cashBankExpense->expense_number }}</td>
                    </tr>
                    <tr>
                        <td class="detail-label">Tanggal Transaksi</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value">{{ $cashBankExpense->transaction_date ? $cashBankExpense->transaction_date->format('d/m/Y') : '-' }}</td>
                    </tr>
                    <tr>
                        <td class="detail-label">Total Pengeluaran</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value" style="font-weight: 700;">Rp {{ number_format($cashBankExpense->amount, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- ITEMS SECTION --}}
    <div class="items-section">
        <div class="section-heading">RINCIAN AKUN PENGELUARAN</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 5%;">#</th>
                    <th class="text-left" style="width: 18%;">Kode Akun</th>
                    <th class="text-left" style="width: 28%;">Nama Akun (COA)</th>
                    <th class="text-left" style="width: 29%;">Catatan Detail</th>
                    <th class="text-right" style="width: 20%;">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                @forelse($cashBankExpense->items as $i => $item)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td class="text-left" style="font-family: monospace; font-size: 8pt; color: #444;">
                        {{ $item->account->code ?? '-' }}
                    </td>
                    <td class="text-left" style="font-weight: 600; color: #111;">
                        {{ $item->account->name ?? '-' }}
                    </td>
                    <td class="text-left" style="font-size: 8pt; color: #555;">
                        {{ $item->notes ?: ($item->description ?: '-') }}
                    </td>
                    <td class="text-right" style="font-weight: 600;">
                        Rp {{ number_format($item->amount ?? 0, 0, ',', '.') }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center" style="padding: 15px; color: #888;">Tidak ada rincian item.</td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="grand-total-row">
                    <td colspan="4" class="text-right" style="font-weight: 700; padding: 7px 8px; text-transform: uppercase; border-top: 1px solid #e0e0e0; border-bottom: 1px solid #e2e8f0;">TOTAL PENGELUARAN:</td>
                    <td class="text-right" style="font-weight: 700; padding: 7px 8px; color: #111; border-top: 1px solid #e0e0e0; border-bottom: 1px solid #e2e8f0;">Rp {{ number_format($cashBankExpense->amount, 0, ',', '.') }}</td>
                </tr>
                <tr style="background: #f8fafc;">
                    <td colspan="5" style="padding: 6px 10px; font-size: 8.5pt; border-bottom: 1px solid #e2e8f0;">
                        <span style="font-weight: 700; color: #333;">Terbilang:</span>
                        <span style="font-style: italic; color: #0f172a; font-weight: 600;"># {{ terbilang($cashBankExpense->amount) }} #</span>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    {{-- NOTES SECTION --}}
    @if(!empty(trim($cashBankExpense->notes ?? '')))
    <div class="terms-section" style="margin-top: 15px;">
        <div class="section-heading">KETERANGAN / NOTES:</div>
        <div class="terms-content" style="font-size: 8.5pt; color: #333; line-height: 1.5;">
            {{ $cashBankExpense->notes }}
        </div>
    </div>
    @endif
@endsection

@section('signatures')
    @include('pdf.partials.signatures', [
        'cols' => [
            ['label' => 'Dibuat Oleh', 'name' => $cashBankExpense->creator->name ?? 'Staff Keuangan', 'role' => 'Keuangan & Akuntansi'],
            ['label' => 'Diperiksa Oleh', 'name' => 'Supervisor Keuangan', 'role' => 'Verifikasi'],
            ['label' => 'Disetujui / Dibayarkan', 'name' => 'Manajer Keuangan', 'role' => 'Otorisasi Kas/Bank'],
        ]
    ])
@endsection
