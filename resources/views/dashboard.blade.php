@extends('layouts.app')
@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
<div class="flex flex-col gap-6">

    <!-- ========================================================= -->
    <!-- 1. ALERT BARS (Action Items & Early Warnings) -->
    <!-- ========================================================= -->
    <div class="flex flex-col gap-2">
        {{-- Dokumen Menunggu Approval (Khusus Admin) --}}
        @if(auth()->user()->can('approvals.view') && isset($alerts['pending_approval']) && $alerts['pending_approval'] > 0)
        <div class="bg-[#FBEBD2] border-l-4 border-[#92640B] py-2 px-3.5 rounded-lg flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2.5 text-[#92640B]">
                <span class="material-symbols-outlined text-[18px]">verified_user</span>
                <span class="font-medium text-xs sm:text-sm"><strong>{{ $alerts['pending_approval'] }} Dokumen</strong> (PR/PO/SO) menunggu approval limit otorisasi</span>
            </div>
            @can('approvals.view')
            <a href="{{ route('approvals.index') }}" style="background-color: #03193c; color: #ffffff;" class="px-3 py-1 rounded hover:opacity-90 transition-opacity text-xs font-semibold shadow-sm whitespace-nowrap">
                Review Approval &rarr;
            </a>
            @endcan
        </div>
        @endif

        {{-- Dokumen Membutuhkan Revisi --}}
        @if(isset($alerts['revised_documents']) && $alerts['revised_documents'] > 0)
        <div class="bg-[#fffbeb] border-l-4 border-[#f59e0b] py-2 px-3.5 rounded-lg flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2.5 text-[#b45309]">
                <span class="material-symbols-outlined text-[18px]">warning</span>
                <span class="font-medium text-xs sm:text-sm">
                    <strong>Perlu Tindakan:</strong> Ada <strong>{{ $alerts['revised_documents'] }} Dokumen</strong> dikembalikan oleh approver untuk direvisi.
                </span>
            </div>
            <div class="flex items-center gap-1.5">
                @if(($alerts['revised_pr'] ?? 0) > 0)
                    @can('purchase.requests.view')
                    <a href="{{ route('purchase.requests.index') }}" style="background:#f59e0b; color:#ffffff;" class="px-2.5 py-1 rounded text-xs font-semibold shadow-sm whitespace-nowrap hover:opacity-90">
                        PR ({{ $alerts['revised_pr'] }}) &rarr;
                    </a>
                    @endcan
                @endif
                @if(($alerts['revised_po'] ?? 0) > 0)
                    @can('purchase.orders.view')
                    <a href="{{ route('purchase.orders.index') }}" style="background:#f59e0b; color:#ffffff;" class="px-2.5 py-1 rounded text-xs font-semibold shadow-sm whitespace-nowrap hover:opacity-90">
                        PO ({{ $alerts['revised_po'] }}) &rarr;
                    </a>
                    @endcan
                @endif
                @if(($alerts['revised_so'] ?? 0) > 0)
                    @can('sales.orders.view')
                    <a href="{{ route('sales.orders.index') }}" style="background:#f59e0b; color:#ffffff;" class="px-2.5 py-1 rounded text-xs font-semibold shadow-sm whitespace-nowrap hover:opacity-90">
                        SO ({{ $alerts['revised_so'] }}) &rarr;
                    </a>
                    @endcan
                @endif
            </div>
        </div>
        @endif

        {{-- Piutang Mendekati Jatuh Tempo --}}
        @if(isset($alerts['due_receivables']) && $alerts['due_receivables'] > 0)
        <div class="bg-[#e0f2fe] border-l-4 border-[#0284c7] py-2 px-3.5 rounded-lg flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2.5 text-[#0369a1]">
                <span class="material-symbols-outlined text-[18px]">notifications_active</span>
                <span class="font-medium text-xs sm:text-sm">
                    <strong>{{ $alerts['due_receivables'] }} Invoice Piutang</strong> (Rp {{ number_format($totalUpcomingReceivables, 0, ',', '.') }}) jatuh tempo dalam 7 hari ke depan
                </span>
            </div>
            @can('accounting.reports.receivables-upcoming.view')
            <a href="{{ route('accounting.reports.receivables-upcoming') }}" style="background-color: #0284c7; color: #ffffff;" class="px-3 py-1 rounded hover:opacity-90 transition-opacity text-xs font-semibold shadow-sm whitespace-nowrap">
                Tagih Sekarang &rarr;
            </a>
            @endcan
        </div>
        @endif

        {{-- Hutang Mendekati Jatuh Tempo --}}
        @if(isset($alerts['due_payables']) && $alerts['due_payables'] > 0)
        <div class="bg-[#fee2e2] border-l-4 border-[#dc2626] py-2 px-3.5 rounded-lg flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2.5 text-[#b91c1c]">
                <span class="material-symbols-outlined text-[18px]">schedule</span>
                <span class="font-medium text-xs sm:text-sm">
                    <strong>{{ $alerts['due_payables'] }} Invoice Hutang Supplier</strong> (Rp {{ number_format($totalUpcomingPayables, 0, ',', '.') }}) jatuh tempo dalam 7 hari ke depan
                </span>
            </div>
            @can('accounting.reports.payables-upcoming.view')
            <a href="{{ route('accounting.reports.payables-upcoming') }}" style="background-color: #dc2626; color: #ffffff;" class="px-3 py-1 rounded hover:opacity-90 transition-opacity text-xs font-semibold shadow-sm whitespace-nowrap">
                Alokasi Bayar &rarr;
            </a>
            @endcan
        </div>
        @endif

        {{-- Stok Kritis --}}
        @if(isset($alerts['low_stock']) && $alerts['low_stock'] > 0)
        <div class="bg-[#fff7ed] border-l-4 border-[#ea580c] py-2 px-3.5 rounded-lg flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2.5 text-[#c2410c]">
                <span class="material-symbols-outlined text-[18px]">inventory_2</span>
                <span class="font-medium text-xs sm:text-sm">Stok Kritis: <strong>{{ $alerts['low_stock'] }} Produk</strong> menipis</span>
            </div>
            @can('inventory.stock-summary.view')
            <a href="{{ route('inventory.stock-summary') }}" style="background-color: #c2410c; color: #ffffff;" class="px-3 py-1 rounded hover:opacity-90 transition-opacity text-xs font-semibold shadow-sm whitespace-nowrap">
                Lihat Stok &rarr;
            </a>
            @endcan
        </div>
        @endif

        {{-- Gudang Reject --}}
        @if(isset($alerts['quarantine_pending']) && $alerts['quarantine_pending'] > 0)
        <div class="bg-[#faf5ff] border-l-4 border-[#9333ea] py-2 px-3.5 rounded-lg flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2.5 text-[#7e22ce]">
                <span class="material-symbols-outlined text-[18px]">healing</span>
                <span class="font-medium text-xs sm:text-sm">Gudang Reject: <strong>{{ $alerts['quarantine_pending'] }} Produk</strong> rusak perlu diproses</span>
            </div>
            @can('inventory.dispositions.view')
            <a href="{{ route('inventory.dispositions.index') }}" style="background-color: #7e22ce; color: #ffffff;" class="px-3 py-1 rounded hover:opacity-90 transition-opacity text-xs font-semibold shadow-sm whitespace-nowrap">
                Proses Reject &rarr;
            </a>
            @endcan
        </div>
        @endif
    </div>

    <!-- ========================================================= -->
    <!-- 2. STAT CARDS (4 Main Financial KPIs) -->
    <!-- ========================================================= -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <!-- Card 1: Total Piutang -->
        <div class="bg-white rounded-lg p-5 border-l-4 border-[#0284c7] shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow border border-[#E2E8F0]">
            <div class="flex justify-between items-start mb-2">
                <span class="text-[#44474e] text-xs font-bold uppercase tracking-wider font-sans">Total Piutang Berjalan</span>
                <span class="material-symbols-outlined text-[#0284c7] text-[20px]">account_balance_wallet</span>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-2xl font-bold text-[#0e1b35] tabular-nums font-sans">Rp {{ number_format($totalPiutang, 0, ',', '.') }}</span>
            </div>
            <div class="flex items-center justify-between mt-3 pt-2 border-t border-[#f1f5f9]">
                <span class="text-[11px] text-[#0284c7] font-semibold truncate max-w-[140px]">
                    {{ $alerts['due_receivables'] }} due ≤ 7 hari
                </span>
                @can('accounting.reports.receivables-upcoming.view')
                <a href="{{ route('accounting.reports.receivables-upcoming') }}" class="text-xs text-[#0284c7] font-bold hover:underline">Jatuh Tempo &rarr;</a>
                @endcan
            </div>
        </div>

        <!-- Card 2: Total Hutang -->
        <div class="bg-white rounded-lg p-5 border-l-4 border-[#dc2626] shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow border border-[#E2E8F0]">
            <div class="flex justify-between items-start mb-2">
                <span class="text-[#44474e] text-xs font-bold uppercase tracking-wider font-sans">Total Hutang Supplier</span>
                <span class="material-symbols-outlined text-[#dc2626] text-[20px]">receipt_long</span>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-2xl font-bold text-[#0e1b35] tabular-nums font-sans">Rp {{ number_format($totalHutang, 0, ',', '.') }}</span>
            </div>
            <div class="flex items-center justify-between mt-3 pt-2 border-t border-[#f1f5f9]">
                <span class="text-[11px] text-[#dc2626] font-semibold truncate max-w-[140px]">
                    {{ $alerts['due_payables'] }} due ≤ 7 hari
                </span>
                @can('accounting.reports.payables-upcoming.view')
                <a href="{{ route('accounting.reports.payables-upcoming') }}" class="text-xs text-[#dc2626] font-bold hover:underline">Jatuh Tempo &rarr;</a>
                @endcan
            </div>
        </div>

        <!-- Card 3: Total Laba (Bulan Ini) -->
        <div class="bg-white rounded-lg p-5 border-l-4 border-[#16a34a] shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow border border-[#E2E8F0]">
            <div class="flex justify-between items-start mb-2">
                <span class="text-[#44474e] text-xs font-bold uppercase tracking-wider font-sans">Laba Bersih (Bulan Ini)</span>
                <span class="material-symbols-outlined text-[#16a34a] text-[20px]">payments</span>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-2xl font-bold tabular-nums font-sans {{ $labaBulanIni >= 0 ? 'text-[#166534]' : 'text-[#B91C1C]' }}">
                    Rp {{ number_format($labaBulanIni, 0, ',', '.') }}
                </span>
            </div>
            <div class="flex items-center justify-between mt-3 pt-2 border-t border-[#f1f5f9]">
                <span class="text-[11px] text-[#166534] font-semibold">
                    Net Income
                </span>
                @can('accounting.reports.gross-profit.view')
                <a href="{{ route('accounting.reports.gross-profit') }}" class="text-xs text-[#16a34a] font-bold hover:underline">Tren Margin &rarr;</a>
                @endcan
            </div>
        </div>

        <!-- Card 4: Kas & Bank -->
        <div class="bg-white rounded-lg p-5 border-l-4 border-[#7e22ce] shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow border border-[#E2E8F0]">
            <div class="flex justify-between items-start mb-2">
                <span class="text-[#44474e] text-xs font-bold uppercase tracking-wider font-sans">Kas & Bank Tersedia</span>
                <span class="material-symbols-outlined text-[#7e22ce] text-[20px]">account_balance</span>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-2xl font-bold text-[#0e1b35] tabular-nums font-sans">Rp {{ number_format($saldoKas, 0, ',', '.') }}</span>
            </div>
            <div class="flex items-center justify-between mt-3 pt-2 border-t border-[#f1f5f9]">
                <span class="text-[11px] text-[#7e22ce] font-semibold">
                    Likuiditas Riil
                </span>
                @can('accounting.reports.cash-forecast.view')
                <a href="{{ route('accounting.reports.cash-forecast') }}" class="text-xs text-[#7e22ce] font-bold hover:underline">Forecast 30H &rarr;</a>
                @endcan
            </div>
        </div>

    </div>

    <!-- ========================================================= -->
    <!-- 3. CHARTS GRID (Tren Penjualan & Top 5 Produk) -->
    <!-- ========================================================= -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Tren Penjualan 30 Hari (2 Cols) -->
        <div class="lg:col-span-2 bg-white rounded-lg shadow-sm p-6 flex flex-col border border-[#E2E8F0]">
            <div class="flex justify-between items-center mb-4">
                <div>
                    <h2 class="font-bold text-[#0e1b35] text-lg font-sans">Tren Penjualan 30 Hari Terakhir</h2>
                    <p class="text-xs text-[#44474e]">Total nominal Sales Invoice per hari</p>
                </div>
                <span class="px-2.5 py-1 bg-[#03193c] text-white text-xs font-bold rounded">30 Hari</span>
            </div>
            <div class="flex-1 relative w-full min-h-[260px]">
                <div id="salesTrendChart" class="w-full h-full"></div>
            </div>
        </div>

        <!-- Top 5 Produk Terlaris (1 Col) -->
        <div class="bg-white rounded-lg shadow-sm p-6 flex flex-col border border-[#E2E8F0]">
            <div class="flex justify-between items-center mb-2">
                <div>
                    <h2 class="font-bold text-[#0e1b35] text-base font-sans">Top 5 Produk Terlaris</h2>
                    <p class="text-xs text-[#44474e]">Kuantitas terjual 30 hari terakhir</p>
                </div>
                @can('sales.reports.recap-by-product.view')
                <a href="{{ route('sales.reports.recap-by-product') }}" class="text-xs text-[#03193c] font-bold hover:underline">Rekap &rarr;</a>
                @endcan
            </div>
            <div class="flex-1 relative w-full min-h-[290px] flex items-center justify-center">
                @if(!empty($topProduk['series']) && array_sum($topProduk['series']) > 0)
                    <div id="topProductChart" class="w-full h-full"></div>
                @else
                    <div class="text-center text-slate-400 text-xs py-8">
                        <span class="material-symbols-outlined text-3xl mb-1 text-slate-300">pie_chart</span>
                        <p>Belum ada data penjualan 30 hari ini</p>
                    </div>
                @endif
            </div>
        </div>

    </div>

    <!-- ========================================================= -->
    <!-- 4. OPERATIONAL DASHBOARD: JATUH TEMPO & LOGISTIK QUEUE -->
    <!-- ========================================================= -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch" x-data="{ upcomingTab: 'receivables' }">

        <!-- Kolom Kiri: Tagihan Mendekati Jatuh Tempo (≤ 7 Hari / Tertunggak) -->
        <div class="bg-white rounded-lg shadow-sm flex flex-col border border-[#E2E8F0] overflow-hidden h-full justify-between">
            <div>
                {{-- Header Card --}}
                <div class="p-4 border-b border-[#E2E8F0] bg-slate-50 flex flex-wrap justify-between items-center gap-2">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[#0e1b35] text-[20px]">calendar_clock</span>
                        <h2 class="font-bold text-[#0e1b35] text-base font-sans">Jatuh Tempo (Prioritas Kas)</h2>
                    </div>
                    {{-- Tabs Toggle --}}
                    <div class="flex bg-slate-200/80 p-0.5 rounded text-xs font-semibold">
                        <button type="button" @click="upcomingTab = 'receivables'" 
                                :class="upcomingTab === 'receivables' ? 'bg-white text-[#0284c7] shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                                class="px-2.5 py-1 rounded transition-all flex items-center gap-1.5">
                            <span>Piutang</span>
                            <span class="px-1.5 py-0.2 rounded-full text-[10px]" :class="upcomingTab === 'receivables' ? 'bg-sky-100 text-sky-800' : 'bg-slate-300 text-slate-700'">{{ $allUpcomingReceivables->count() }}</span>
                        </button>
                        <button type="button" @click="upcomingTab = 'payables'" 
                                :class="upcomingTab === 'payables' ? 'bg-white text-[#dc2626] shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                                class="px-2.5 py-1 rounded transition-all flex items-center gap-1.5">
                            <span>Hutang</span>
                            <span class="px-1.5 py-0.2 rounded-full text-[10px]" :class="upcomingTab === 'payables' ? 'bg-rose-100 text-rose-800' : 'bg-slate-300 text-slate-700'">{{ $allUpcomingPayables->count() }}</span>
                        </button>
                    </div>
                </div>

                {{-- 3 Quick Financial Metric Badges (Simetris Sempurna dengan Card Kanan) --}}
                <div class="p-4 grid grid-cols-3 gap-3 border-b border-slate-100 bg-white">
                    <button type="button" @click="upcomingTab = 'receivables'" class="p-2.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-sky-50 hover:border-sky-300 transition-all flex flex-col items-center text-center">
                        <span class="text-sm sm:text-base font-bold text-sky-700 font-sans truncate max-w-full">
                            Rp {{ number_format($totalUpcomingReceivables / 1000000, 1, ',', '.') }} Jt
                        </span>
                        <span class="text-[11px] font-semibold text-slate-600 mt-0.5">Piutang Segera</span>
                    </button>
                    <button type="button" @click="upcomingTab = 'payables'" class="p-2.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-rose-50 hover:border-rose-300 transition-all flex flex-col items-center text-center">
                        <span class="text-sm sm:text-base font-bold text-rose-700 font-sans truncate max-w-full">
                            Rp {{ number_format($totalUpcomingPayables / 1000000, 1, ',', '.') }} Jt
                        </span>
                        <span class="text-[11px] font-semibold text-slate-600 mt-0.5">Hutang Segera</span>
                    </button>
                    @can('accounting.reports.receivables-upcoming.view')
                    <a href="{{ route('accounting.reports.receivables-upcoming') }}" class="p-2.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-amber-50 hover:border-amber-300 transition-all flex flex-col items-center text-center">
                        <span class="text-base sm:text-lg font-bold text-amber-700 font-sans">
                            {{ $allUpcomingReceivables->count() + $allUpcomingPayables->count() }}
                        </span>
                        <span class="text-[11px] font-semibold text-slate-600 mt-0.5">Faktur Prioritas</span>
                    </a>
                    @endcan
                </div>

                {{-- Subheader (Simetris dengan Card Kanan) --}}
                <div class="p-3 bg-slate-50/50 border-b border-slate-100 text-xs font-bold text-slate-700 flex justify-between items-center">
                    <span x-text="upcomingTab === 'receivables' ? 'Daftar Piutang Jatuh Tempo Terdekat' : 'Daftar Hutang Jatuh Tempo Terdekat'"></span>
                    <span class="text-[11px] text-slate-500 font-normal">Prioritas Tagihan</span>
                </div>
            </div>

            {{-- Tab Content: Piutang --}}
            <div x-show="upcomingTab === 'receivables'" class="flex-1 flex flex-col justify-between">
                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                            <tr>
                                <th class="py-2.5 px-3">No. Invoice</th>
                                <th class="py-2.5 px-3">Customer</th>
                                <th class="py-2.5 px-3 text-center">Status Tempo</th>
                                <th class="py-2.5 px-3 text-right">Sisa Tagihan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-sans">
                            @forelse($upcomingReceivables as $inv)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="py-2.5 px-3">
                                    @can('sales.invoices.view')
                                    <a href="{{ route('sales.invoices.show', $inv->id) }}" class="font-bold text-[#0284c7] hover:underline">
                                        {{ $inv->invoice_number }}
                                    </a>
                                    @endcan
                                </td>
                                <td class="py-2.5 px-3 font-medium text-slate-800 truncate max-w-[140px]" title="{{ $inv->salesOrder?->customer?->name ?? 'Customer Umum' }}">
                                    {{ $inv->salesOrder?->customer?->name ?? 'Customer Umum' }}
                                </td>
                                <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                    @if(!empty($inv->is_overdue))
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">
                                            Telat {{ $inv->days_overdue }} hr
                                        </span>
                                    @elseif($inv->days_remaining == 0)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700">
                                            Hari Ini
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-700">
                                            {{ $inv->days_remaining }} hr lagi
                                        </span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-right font-bold text-[#0284c7] whitespace-nowrap">
                                    Rp {{ number_format($inv->outstanding_amount, 0, ',', '.') }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="py-12 text-center text-slate-400">
                                    <span class="material-symbols-outlined text-3xl text-emerald-500 mb-1 block">check_circle</span>
                                    <span class="font-medium text-xs text-slate-600 block">Tidak ada piutang jatuh tempo.</span>
                                    <span class="text-[11px] text-slate-400">Seluruh piutang customer dalam batas aman.</span>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                {{-- Footer Pinned at Bottom --}}
                <div class="p-2.5 bg-slate-50 border-t border-slate-200 text-right mt-auto">
                    @can('accounting.reports.receivables-upcoming.view')
                    <a href="{{ route('accounting.reports.receivables-upcoming') }}" class="text-xs text-[#0284c7] font-bold hover:underline">
                        Lihat Semua Piutang Jatuh Tempo &rarr;
                    </a>
                    @endcan
                </div>
            </div>

            {{-- Tab Content: Hutang --}}
            <div x-show="upcomingTab === 'payables'" x-cloak class="flex-1 flex flex-col justify-between">
                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                            <tr>
                                <th class="py-2.5 px-3">No. Invoice</th>
                                <th class="py-2.5 px-3">Supplier</th>
                                <th class="py-2.5 px-3 text-center">Status Tempo</th>
                                <th class="py-2.5 px-3 text-right">Sisa Hutang</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-sans">
                            @forelse($upcomingPayables as $inv)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="py-2.5 px-3">
                                    @can('purchase.invoices.view')
                                    <a href="{{ route('purchase.invoices.show', $inv->id) }}" class="font-bold text-[#dc2626] hover:underline">
                                        {{ $inv->invoice_number }}
                                    </a>
                                    @endcan
                                </td>
                                <td class="py-2.5 px-3 font-medium text-slate-800 truncate max-w-[140px]" title="{{ $inv->purchaseOrder?->supplier?->name ?? 'Supplier Umum' }}">
                                    {{ $inv->purchaseOrder?->supplier?->name ?? 'Supplier Umum' }}
                                </td>
                                <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                    @if(!empty($inv->is_overdue))
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">
                                            Telat {{ $inv->days_overdue }} hr
                                        </span>
                                    @elseif($inv->days_remaining == 0)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700">
                                            Hari Ini
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-700">
                                            {{ $inv->days_remaining }} hr lagi
                                        </span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-right font-bold text-[#dc2626] whitespace-nowrap">
                                    Rp {{ number_format($inv->outstanding_amount, 0, ',', '.') }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="py-12 text-center text-slate-400">
                                    <span class="material-symbols-outlined text-3xl text-emerald-500 mb-1 block">check_circle</span>
                                    <span class="font-medium text-xs text-slate-600 block">Tidak ada hutang supplier jatuh tempo.</span>
                                    <span class="text-[11px] text-slate-400">Seluruh kewajiban pembayaran supplier dalam batas aman.</span>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Footer Pinned at Bottom --}}
                <div class="p-2.5 bg-slate-50 border-t border-slate-200 text-right mt-auto">
                    @can('accounting.reports.payables-upcoming.view')
                    <a href="{{ route('accounting.reports.payables-upcoming') }}" class="text-xs text-[#dc2626] font-bold hover:underline">
                        Lihat Semua Hutang Jatuh Tempo &rarr;
                    </a>
                    @endcan
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Status Antrian Operasional & Stok Menipis -->
        <div class="bg-white rounded-lg shadow-sm flex flex-col border border-[#E2E8F0] overflow-hidden h-full justify-between">
            <div>
                <div class="p-4 border-b border-[#E2E8F0] bg-slate-50 flex justify-between items-center">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[#0e1b35] text-[20px]">conveyor_belt</span>
                        <h2 class="font-bold text-[#0e1b35] text-base font-sans">Antrian Operasional & Logistik</h2>
                    </div>
                    @can('inventory.stock-summary.view')
                    <a href="{{ route('inventory.stock-summary') }}" class="text-xs text-[#03193c] font-bold hover:underline">Stok &rarr;</a>
                    @endcan
                </div>

                {{-- 3 Quick Operational Metric Badges --}}
                <div class="p-4 grid grid-cols-3 gap-3 border-b border-slate-100 bg-white">
                    @can('sales.orders.view')
                    <a href="{{ route('sales.orders.index') }}" class="p-2.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-sky-50 hover:border-sky-300 transition-all flex flex-col items-center text-center">
                        <span class="text-base sm:text-lg font-bold text-sky-700 font-sans">{{ $operationalQueues['so_ready_to_ship'] ?? 0 }}</span>
                        <span class="text-[11px] font-semibold text-slate-600 mt-0.5">SO Butuh Dikirim</span>
                    </a>
                    @endcan
                    @can('purchase.orders.view')
                    <a href="{{ route('purchase.orders.index') }}" class="p-2.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-indigo-50 hover:border-indigo-300 transition-all flex flex-col items-center text-center">
                        <span class="text-base sm:text-lg font-bold text-indigo-700 font-sans">{{ $operationalQueues['po_waiting_receipt'] ?? 0 }}</span>
                        <span class="text-[11px] font-semibold text-slate-600 mt-0.5">PO Menunggu Masuk</span>
                    </a>
                    @endcan
                    @can('purchase.requests.view')
                    <a href="{{ \Illuminate\Support\Facades\Route::has('purchase.requests.index') ? route('purchase.requests.index') : url('/purchase/requests') }}" class="p-2.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-rose-50 hover:border-rose-300 transition-all flex flex-col items-center text-center">
                        <span class="text-base sm:text-lg font-bold text-rose-700 font-sans">{{ \Illuminate\Support\Facades\Schema::hasTable('purchase_requests') ? \App\Models\PurchaseRequest::where('status', 'waiting_approval')->count() : 0 }}</span>
                        <span class="text-[11px] font-semibold text-slate-600 mt-0.5">PR Menunggu ACC</span>
                    </a>
                    @endcan
                </div>

                {{-- Cuplikan 5 Produk Stok Kritis --}}
                <div class="p-3 bg-slate-50/50 border-b border-slate-100 text-xs font-bold text-slate-700 flex justify-between items-center">
                    <span>Daftar Stok Kritis (Perlu Reorder)</span>
                    <span class="text-[11px] text-slate-500 font-normal">Min. Stock Alert</span>
                </div>
            </div>

            <div class="flex-1 overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="py-2 px-3">Produk</th>
                            <th class="py-2 px-3 text-center">Sisa Stok</th>
                            <th class="py-2 px-3 text-center">Min. Stok</th>
                            <th class="py-2 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-sans">
                        @forelse($lowStockProducts as $prod)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-900">{{ $prod->name }}</div>
                                <div class="text-[11px] text-slate-400">{{ $prod->sku }}</div>
                            </td>
                            <td class="py-2.5 px-3 text-center font-bold text-rose-600">
                                {{ $prod->current_stock }} {{ $prod->unit }}
                            </td>
                            <td class="py-2.5 px-3 text-center text-slate-500">
                                {{ $prod->min_stock }} {{ $prod->unit }}
                            </td>
                            <td class="py-2.5 px-3 text-right">
                                @can('purchase.orders.create')
                                <a href="{{ route('purchase.orders.create') }}" class="px-2 py-1 bg-sky-600 text-white font-bold rounded text-[10px] hover:bg-sky-700 transition-colors">
                                    + PO
                                </a>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="py-12 text-center text-slate-400">
                                <span class="material-symbols-outlined text-3xl text-emerald-500 mb-1 block">check_circle</span>
                                <span class="font-medium text-xs text-slate-600 block">Seluruh stok produk dalam batas aman.</span>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($lowStockProducts->isNotEmpty())
            <div class="p-2.5 bg-slate-50 border-t border-slate-200 text-right mt-auto">
                @can('inventory.stock-summary.view')
                <a href="{{ route('inventory.stock-summary') }}" class="text-xs text-[#03193c] font-bold hover:underline">
                    Lihat Semua Stok Menipis &rarr;
                </a>
                @endcan
            </div>
            @endif
        </div>

    </div>

    <!-- ========================================================= -->
    <!-- 5. RECENT ACTIVITIES (Riwayat Transaksi Terbaru) -->
    <!-- ========================================================= -->
    <div class="bg-white rounded-lg shadow-sm flex flex-col overflow-hidden border border-[#E2E8F0]">
        <div class="p-4 border-b border-[#E2E8F0] bg-slate-50 flex justify-between items-center">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[#0e1b35] text-[20px]">history</span>
                <h2 class="font-bold text-[#0e1b35] text-base font-sans">Recent Activities (Aktivitas Transaksi Terbaru)</h2>
            </div>
            <span class="text-xs font-bold text-[#44474e]">7 Terkini</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200 text-xs">
                    <tr>
                        <th class="py-2.5 px-4">Tipe & Dokumen</th>
                        <th class="py-2.5 px-4">Keterangan</th>
                        <th class="py-2.5 px-4 text-right">Nilai Transaksi</th>
                        <th class="py-2.5 px-4 text-center">Status</th>
                        <th class="py-2.5 px-4 text-right">Waktu</th>
                    </tr>
                </thead>
                <tbody class="font-sans text-[#0e1b35] text-xs">
                    @forelse($aktivitas as $act)
                    <tr class="border-b border-[#E2E8F0] hover:bg-[#F5F6F8] transition-colors">
                        <td class="py-3 px-4 border-l-[3px]" style="border-color: {{ $act['color'] }};">
                            <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">{{ $act['type'] }}</span>
                            <a href="{{ $act['url'] }}" class="text-[#03193c] hover:underline text-xs font-bold">{{ $act['ref'] }}</a>
                        </td>
                        <td class="py-3 px-4 text-[#44474e] text-xs">
                            {{ $act['desc'] }}
                        </td>
                        <td class="py-3 px-4 text-right tabular-nums text-xs font-semibold">
                            @if($act['amount'] !== null)
                                Rp {{ number_format($act['amount'], 0, ',', '.') }}
                            @else
                                -
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center">
                            <x-status-badge :status="$act['status']" />
                        </td>
                        <td class="py-3 px-4 text-right text-slate-400 whitespace-nowrap">
                            {{ \Carbon\Carbon::parse($act['created_at'])->diffForHumans() }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-8 text-center text-[#44474e] text-xs">
                            Belum ada aktivitas transaksi terbaru.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Chart Tren Penjualan
    var salesTrendData = @json($trenPenjualan);
    var salesOptions = {
        series: [{
            name: 'Total Penjualan',
            data: salesTrendData.data || []
        }],
        chart: {
            type: 'area',
            height: 260,
            toolbar: { show: false },
            fontFamily: 'Inter, sans-serif'
        },
        colors: ['#03193c'],
        fill: {
            type: 'gradient',
            gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.05 }
        },
        stroke: { curve: 'smooth', width: 2.5 },
        xaxis: {
            categories: salesTrendData.categories || [],
            labels: {
                rotate: -45,
                rotateAlways: false,
                hideOverlappingLabels: true,
                style: { colors: '#64748b', fontSize: '10px' }
            }
        },
        yaxis: {
            labels: {
                style: { colors: '#64748b', fontSize: '10px' },
                formatter: (v) => 'Rp ' + (v / 1000000).toFixed(1) + ' jt'
            }
        },
        grid: { borderColor: '#E2E8F0', strokeDashArray: 3 },
        dataLabels: { enabled: false },
        tooltip: {
            y: { formatter: (v) => 'Rp ' + new Intl.NumberFormat('id-ID').format(v) }
        }
    };

    var salesChartEl = document.querySelector("#salesTrendChart");
    if (salesChartEl) {
        var salesChart = new ApexCharts(salesChartEl, salesOptions);
        salesChart.render();
    }

    // 2. Chart Top 5 Produk Terlaris (Donut)
    var topProdukData = @json($topProduk);
    var topProductChartEl = document.querySelector("#topProductChart");
    if (topProductChartEl && topProdukData.series && topProdukData.series.length > 0) {
        var donutOptions = {
            series: topProdukData.series || [],
            labels: topProdukData.labels || [],
            chart: {
                type: 'donut',
                height: 290,
                fontFamily: 'Inter, sans-serif',
                toolbar: { show: false }
            },
            colors: ['#0284c7', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899'],
            stroke: {
                width: 2,
                colors: ['#ffffff']
            },
            legend: {
                position: 'bottom',
                horizontalAlign: 'center',
                fontSize: '11px',
                fontFamily: 'Inter, sans-serif',
                labels: { colors: '#475569' },
                itemMargin: {
                    horizontal: 6,
                    vertical: 2
                },
                markers: {
                    width: 8,
                    height: 8,
                    radius: 4
                },
                formatter: function(seriesName, opts) {
                    var val = opts.w.globals.series[opts.seriesIndex];
                    var shortName = seriesName.length > 16 ? seriesName.substring(0, 14) + '...' : seriesName;
                    return shortName + ' (' + val + ' pcs)';
                }
            },
            dataLabels: {
                enabled: false // Nonaktifkan teks di atas slice untuk mencegah bentrok/overlap
            },
            tooltip: {
                enabled: true,
                y: {
                    formatter: function (val) {
                        return val + ' pcs terjual';
                    }
                }
            },
            plotOptions: {
                pie: {
                    donut: {
                        size: '72%',
                        labels: {
                            show: true,
                            name: {
                                show: true,
                                fontSize: '11px',
                                fontFamily: 'Inter, sans-serif',
                                fontWeight: 500,
                                color: '#64748b',
                                offsetY: -6
                            },
                            value: {
                                show: true,
                                fontSize: '18px',
                                fontFamily: 'Inter, sans-serif',
                                fontWeight: 700,
                                color: '#0e1b35',
                                offsetY: 6,
                                formatter: function (val) {
                                    return val + ' pcs';
                                }
                            },
                            total: {
                                show: true,
                                label: 'Total Terjual',
                                fontSize: '11px',
                                fontFamily: 'Inter, sans-serif',
                                fontWeight: 600,
                                color: '#64748b',
                                formatter: function (w) {
                                    return w.globals.seriesTotals.reduce((a, b) => a + b, 0) + ' pcs';
                                }
                            }
                        }
                    }
                }
            }
        };
        var topProductChart = new ApexCharts(topProductChartEl, donutOptions);
        topProductChart.render();
    }
});
</script>
@endpush
