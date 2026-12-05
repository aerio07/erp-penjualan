@extends('layouts.pdf')

@section('title', 'Stock Opname - ' . $stockOpname->opname_number)
@section('doc-title', $stockOpname->isDraft() ? 'FORMULIR STOCK OPNAME' : 'BUKTI STOCK OPNAME')
@section('doc-subtitle', 'Gudang: ' . ($stockOpname->warehouse->name ?? '-'))

@section('content')
    {{-- WAREHOUSE & DOCUMENT DETAILS SECTION --}}
    <table class="parties-table">
        <tr>
            <td style="width: 52%; vertical-align: top; padding-right: 15px;">
                <div class="section-heading">INFORMASI GUDANG</div>
                <div class="party-name">{{ $stockOpname->warehouse->name ?? '-' }}</div>
                <div class="party-info">
                    @if($stockOpname->warehouse?->code)
                        Kode Gudang: {{ $stockOpname->warehouse->code }}<br>
                    @endif
                    @if($stockOpname->warehouse?->address)
                        {{ $stockOpname->warehouse->address }}<br>
                    @endif
                </div>
            </td>
            <td style="width: 48%; vertical-align: top;">
                <div class="section-heading">RINCIAN STOCK OPNAME</div>
                <table class="details-table">
                    <tr>
                        <td class="detail-label">No. Stock Opname</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value">{{ $stockOpname->opname_number }}</td>
                    </tr>
                    <tr>
                        <td class="detail-label">Tanggal Opname</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value">{{ $stockOpname->opname_date ? $stockOpname->opname_date->format('d/m/Y') : '-' }}</td>
                    </tr>
                    <tr>
                        <td class="detail-label">Status</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value" style="font-weight: 700;">{{ strtoupper($stockOpname->status_label) }}</td>
                    </tr>
                    <tr>
                        <td class="detail-label">Petugas</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value">{{ $stockOpname->user->name ?? '-' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- ITEMS SECTION --}}
    <div class="items-section">
        <div class="section-heading">DAFTAR PRODUK STOCK OPNAME</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 5%;">No.</th>
                    <th class="text-left" style="width: 15%;">SKU</th>
                    <th class="text-left" style="width: 26%;">Nama Produk</th>
                    <th class="text-center" style="width: 8%;">Satuan</th>
                    <th class="text-right" style="width: 11%;">Stok Sistem</th>
                    <th class="text-right" style="width: 11%;">Qty Riil</th>
                    <th class="text-right" style="width: 10%;">Selisih</th>
                    <th class="text-left" style="width: 14%;">Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($stockOpname->items as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-left" style="font-family: monospace; font-weight: 600;">{{ $item->product->sku ?? '-' }}</td>
                    <td class="text-left" style="font-weight: 600; color: #111;">{{ $item->product->name ?? '-' }}</td>
                    <td class="text-center">{{ $item->product->unit ?? '-' }}</td>
                    <td class="text-right">{{ number_format($item->system_qty) }}</td>
                    <td class="text-right" style="font-weight: 600; color: #111; height: 22px;">
                        {{ number_format($item->physical_qty) }}
                    </td>
                    <td class="text-right" style="font-weight: 700; color: {{ $item->difference > 0 ? '#15803d' : ($item->difference < 0 ? '#b91c1c' : '#334155') }};">
                        {{ $item->difference > 0 ? '+' . number_format($item->difference) : number_format($item->difference) }}
                    </td>
                    <td class="text-left" style="font-size: 8pt; color: #555;">
                        {{ $item->notes ?: '-' }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 15px; color: #888;">Tidak ada daftar produk.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- NOTES SECTION --}}
    @if(!empty(trim($stockOpname->notes ?? '')))
    <div class="terms-section" style="margin-top: 15px;">
        <div class="section-heading">KETERANGAN / NOTES:</div>
        <div class="terms-content" style="font-size: 8.5pt; color: #333; line-height: 1.5;">
            {{ $stockOpname->notes }}
        </div>
    </div>
    @endif
@endsection

@section('signatures')
    @include('pdf.partials.signatures', [
        'cols' => [
            ['label' => 'Petugas Hitung', 'name' => $stockOpname->user->name ?? 'Staff Gudang', 'role' => 'Gudang'],
            ['label' => 'Diperiksa / Disetujui Oleh', 'name' => $stockOpname->confirmer->name ?? 'Kepala Gudang', 'role' => 'Supervisor Gudang'],
        ]
    ])
@endsection
