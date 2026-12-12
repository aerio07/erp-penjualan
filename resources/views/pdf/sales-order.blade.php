@extends('layouts.pdf')

@section('title', 'Sales Order - ' . $order->so_number)
@section('doc-title', 'SALES ORDER')
@section('doc-subtitle', 'Sales Order #: ' . $order->so_number)

@section('content')
    @php
        // Item discounts sum
        $pdfItemDiscount = $order->items->sum(function($item) {
            return ($item->discount_amount ?? 0) > 0 
                ? (float) $item->discount_amount 
                : ((($item->qty_ordered ?? 0) * ($item->unit_price ?? 0)) * (($item->discount_percent ?? 0) / 100));
        });

        // Gross subtotal
        $grossSubtotal = $order->items->sum(function($item) {
            return ($item->qty_ordered ?? 0) * ($item->unit_price ?? 0);
        });
    @endphp

    {{-- BILL TO & ORDER DETAILS SECTION (Side by Side) --}}
    <table class="parties-table">
        <tr>
            <td style="width: 52%; vertical-align: top; padding-right: 15px;">
                <div class="section-heading">PELANGGAN / CUSTOMER</div>
                <div class="party-name">{{ $order->customer->name ?? '-' }}</div>
                <div class="party-info">
                    @if(!empty($order->customer->contact_person))
                        U/p: {{ $order->customer->contact_person }}<br>
                    @endif
                    @if(!empty($order->customer->address))
                        {{ $order->customer->address }}<br>
                    @endif
                    @if(!empty($order->customer->phone))
                        Telp: {{ $order->customer->phone }}<br>
                    @endif
                    @if(!empty($order->customer->email))
                        Email: {{ $order->customer->email }}<br>
                    @endif
                </div>
            </td>
            <td style="width: 48%; vertical-align: top;">
                <div class="section-heading">RINCIAN PESANAN</div>
                <table class="details-table">
                    <tr>
                        <td class="detail-label">Tanggal</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value">{{ $order->order_date ? $order->order_date->format('d/m/Y') : date('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <td class="detail-label">Estimasi Pengiriman</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value">{{ $order->expected_delivery_date ? $order->expected_delivery_date->format('d/m/Y') : '-' }}</td>
                    </tr>
                    <tr>
                        <td class="detail-label">Saluran Penjualan</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value">{{ ucfirst($order->channel ?? 'offline') }}</td>
                    </tr>
                    <tr>
                        <td class="detail-label">Tenaga Penjual</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value">{{ $order->user->name ?? '-' }}</td>
                    </tr>
                    @if(!empty($order->expedition))
                    <tr>
                        <td class="detail-label">Ekspedisi</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value">{{ $order->expedition }}</td>
                    </tr>
                    @endif
                    @if(!empty($order->driver_name) || !empty($order->vehicle_number))
                    <tr>
                        <td class="detail-label">Sopir & Kendaraan</td>
                        <td class="detail-colon">:</td>
                        <td class="detail-value">
                            {{ $order->driver_name ?? '-' }}
                            @if(!empty($order->vehicle_number))
                                ({{ $order->vehicle_number }})
                            @endif
                        </td>
                    </tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    {{-- ITEMS SECTION --}}
    <div class="items-section">
        <div class="section-heading">DAFTAR BARANG DIPESAN</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th class="text-left" style="width: 44%;">Deskripsi Barang</th>
                    <th class="text-center" style="width: 14%;">Jumlah</th>
                    <th class="text-right" style="width: 21%;">Harga Satuan</th>
                    <th class="text-right" style="width: 21%;">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($order->items as $item)
                <tr>
                    <td class="text-left">
                        <span style="font-weight: 600; color: #111;">{{ $item->product->name ?? '-' }}</span>
                        @if(!empty($item->product->sku))
                            <span style="font-size: 7.5pt; color: #777;">({{ $item->product->sku }})</span>
                        @endif
                        @if(($item->discount_percent ?? 0) > 0)
                            @php
                                $itemDiscNominal = (($item->qty_ordered ?? 0) * ($item->unit_price ?? 0)) * (($item->discount_percent ?? 0) / 100);
                            @endphp
                            <div style="font-size: 7.5pt; color: #dc2626;">Diskon: {{ $item->discount_percent }}% (-Rp {{ number_format($itemDiscNominal, 0, ',', '.') }})</div>
                        @elseif(($item->discount_amount ?? 0) > 0)
                            <div style="font-size: 7.5pt; color: #dc2626;">Diskon: -Rp {{ number_format($item->discount_amount, 0, ',', '.') }}</div>
                        @endif
                    </td>
                    <td class="text-center">
                        {{ number_format($item->qty_ordered ?? 0) }} {{ $item->product->unit ?? 'Unit' }}
                    </td>
                    <td class="text-right">
                        Rp {{ number_format($item->unit_price ?? 0, 0, ',', '.') }}
                    </td>
                    <td class="text-right" style="font-weight: 600;">
                        Rp {{ number_format($item->subtotal ?? 0, 0, ',', '.') }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center" style="padding: 15px; color: #888;">Tidak ada item.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- TOTALS SECTION (Right Aligned) --}}
    <table class="totals-table">
        <tr>
            <td style="width: 55%; vertical-align: top;">
                @if($order->notes)
                    <div class="section-heading">CATATAN</div>
                    <div style="font-size: 8pt; color: #555; line-height: 1.4; padding-right: 20px;">
                        {{ $order->notes }}
                    </div>
                @endif
            </td>
            <td style="width: 45%; vertical-align: top;">
                <table style="width: 100%;">
                    <tr>
                        <td class="tot-label">Subtotal Item:</td>
                        <td class="tot-value">Rp {{ number_format($grossSubtotal, 0, ',', '.') }}</td>
                    </tr>
                    @if($pdfItemDiscount > 0)
                    <tr>
                        <td class="tot-label tot-discount">Total Diskon Item:</td>
                        <td class="tot-value tot-discount">- Rp {{ number_format($pdfItemDiscount, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                    @if(($order->discount_amount ?? 0) > 0)
                    <tr>
                        <td class="tot-label tot-discount">Diskon Header{{ ($order->discount_percent ?? 0) > 0 ? ' (' . fmt_pct($order->discount_percent) . '%)' : '' }}:</td>
                        <td class="tot-value tot-discount">- Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                    @if($pdfItemDiscount > 0 || ($order->discount_amount ?? 0) > 0)
                    <tr>
                        <td class="tot-label" style="color: #475569;">Setelah Diskon:</td>
                        <td class="tot-value" style="color: #475569;">Rp {{ number_format(max(0, $grossSubtotal - $pdfItemDiscount - ($order->discount_amount ?? 0)), 0, ',', '.') }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td class="tot-label">PPN ({{ $order->tax_rate ?? 0 }}%):</td>
                        <td class="tot-value">Rp {{ number_format($order->tax_amount ?? 0, 0, ',', '.') }}</td>
                    </tr>
                    <tr class="total-final">
                        <td class="tot-label" style="font-size: 10pt; font-weight: 800;">TOTAL:</td>
                        <td class="tot-value" style="font-size: 10pt; font-weight: 800;">Rp {{ number_format($order->total_amount ?? 0, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- TERBILANG SECTION --}}
    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; padding: 7px 10px; margin-top: 10px; margin-bottom: 14px; font-size: 8.5pt;">
        <span style="font-weight: bold; color: #333333;">Terbilang:</span>
        <span style="font-style: italic; color: #0f172a; font-weight: 600;"># {{ terbilang($order->total_amount) }} #</span>
    </div>

    {{-- TERMS & CONDITIONS --}}
    <div class="terms-section">
        <div class="section-heading">SYARAT & KETENTUAN</div>
        <div class="terms-content">
            Barang yang dipesan akan disiapkan dan dikirim sesuai tanggal target pengiriman. Pembayaran resmi ditujukan ke rekening perusahaan yang tertera pada Invoice. Terima kasih atas pesanan Anda.
        </div>
    </div>
@endsection

@section('signatures')
    @php
        $approver = $order->approvalRequests->where('status', 'approved')->first()?->approver?->name;
    @endphp
    @include('pdf.partials.signatures', [
        'cols' => [
            ['label' => 'Dibuat Oleh', 'name' => $order->user->name ?? 'Sales Representative', 'role' => 'Sales'],
            ['label' => 'Disetujui Oleh', 'name' => $approver ?: 'Manajemen / Direktur', 'role' => 'Otorisasi'],
            ['label' => 'Diterima & Disetujui', 'name' => $order->customer->contact_person ?: ($order->customer->name ?? 'Customer'), 'role' => 'Pelanggan / Customer'],
        ]
    ])
@endsection
