@extends('layouts.app')
@section('title', 'Detail Periode: ' . $period->period_name)
@section('page-title', 'Detail Periode Akuntansi')

@section('content')
<div class="animate-in flex flex-col gap-6" x-data="{ showReopenModal: false }">
    {{-- Header Section --}}
    <div class="page-header flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                @can('accounting.periods.view')
                <a href="{{ route('accounting.periods.index', ['year' => $period->fiscal_year]) }}" class="hover:text-blue-600 transition-colors">Periode Akuntansi</a>
                @endcan
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="text-slate-700 font-bold">{{ $period->period_name }}</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Periode: {{ $period->period_name }}</h1>
            <p class="text-xs text-slate-500">Rentang pembukuan: {{ $period->start_date->format('d/m/Y') }} s/d {{ $period->end_date->format('d/m/Y') }}</p>
        </div>
        <div class="flex items-center gap-3">
            @can('accounting.periods.view')
            <a href="{{ route('accounting.periods.index', ['year' => $period->fiscal_year]) }}" class="btn btn-secondary px-4 py-2 rounded-xl text-xs font-bold">
                <i class="fa-solid fa-arrow-left mr-1.5"></i>
                <span>Kembali</span>
            </a>
            @endcan
        </div>
    </div>

    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm flex items-center gap-3 shadow-xs">
        <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center text-emerald-600 shrink-0">
            <i class="fa-solid fa-circle-check text-base"></i>
        </div>
        <div>
            <div class="font-bold">Berhasil!</div>
            <div class="text-xs text-emerald-700 mt-0.5">{{ session('success') }}</div>
        </div>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-sm flex items-center gap-3 shadow-xs">
        <div class="w-8 h-8 rounded-lg bg-rose-100 flex items-center justify-center text-rose-600 shrink-0">
            <i class="fa-solid fa-triangle-exclamation text-base"></i>
        </div>
        <div>
            <div class="font-bold">Gagal Melakukan Aksi</div>
            <div class="text-xs text-rose-700 mt-0.5">{{ session('error') }}</div>
        </div>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Kolom Kiri: Status & Audit Trail --}}
        <div class="lg:col-span-1 flex flex-col gap-6">
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs">
                <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Status Pembukuan</div>
                <div class="flex items-center gap-3 mb-6">
                    @if($period->isClosed())
                    <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-extrabold bg-rose-100 text-rose-700">
                        <i class="fa-solid fa-lock text-xs"></i>
                        <span>Periode Ditutup (Locked)</span>
                    </span>
                    @else
                    <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-700">
                        <i class="fa-solid fa-lock-open text-xs"></i>
                        <span>Periode Terbuka (Open)</span>
                    </span>
                    @endif
                </div>

                <div class="space-y-3.5 text-xs border-t border-slate-100 pt-4">
                    <div>
                        <span class="text-slate-400 block mb-0.5">Tahun Fiskal</span>
                        <span class="font-bold text-slate-900">{{ $period->fiscal_year }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block mb-0.5">Bulan Ke</span>
                        <span class="font-bold text-slate-900">{{ $period->month }} ({{ $period->start_date->format('F') }})</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block mb-0.5">Tanggal Mulai</span>
                        <span class="font-semibold text-slate-700">{{ $period->start_date->format('d/m/Y') }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block mb-0.5">Tanggal Berakhir</span>
                        <span class="font-semibold text-slate-700">{{ $period->end_date->format('d/m/Y') }}</span>
                    </div>
                </div>

                @if($period->isClosed())
                <div class="mt-6 pt-4 border-t border-slate-100 text-xs text-slate-600 bg-rose-50/50 p-3.5 rounded-xl border border-rose-100">
                    <div class="font-bold text-rose-800 flex items-center gap-1.5 mb-1">
                        <i class="fa-solid fa-shield-halved text-[11px]"></i>
                        <span>Informasi Penutupan</span>
                    </div>
                    <div class="mt-2 space-y-1 text-[11px]">
                        <div>Ditutup oleh: <strong class="text-slate-800">{{ $period->closedBy?->name ?? 'Admin' }}</strong></div>
                        <div>Waktu: <span class="text-slate-700">{{ $period->closed_at?->format('d M Y H:i') ?? '-' }}</span></div>
                    </div>
                </div>
                @endif

                @if($period->reopened_at)
                <div class="mt-4 text-xs text-slate-600 bg-amber-50/50 p-3.5 rounded-xl border border-amber-200">
                    <div class="font-bold text-amber-800 flex items-center gap-1.5 mb-1">
                        <i class="fa-solid fa-clock-rotate-left text-[11px]"></i>
                        <span>Riwayat Buka Kembali</span>
                    </div>
                    <div class="mt-2 space-y-1 text-[11px]">
                        <div>Dibuka oleh: <strong class="text-slate-800">{{ $period->reopenedBy?->name ?? 'Admin' }}</strong></div>
                        <div>Waktu: <span class="text-slate-700">{{ $period->reopened_at->format('d M Y H:i') }}</span></div>
                        <div class="pt-1 text-slate-600 italic">"{{ $period->reopen_reason }}"</div>
                    </div>
                </div>
                @endif
            </div>

            {{-- Action Box --}}
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs">
                <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Tindakan Periode</div>

                @if(!auth()->user()->isSuperAdmin())
                    <div class="w-full py-3 px-3 rounded-xl text-xs font-semibold bg-slate-50 text-slate-500 border border-slate-200 flex items-center justify-center gap-2 text-center">
                        <i class="fa-solid fa-user-shield text-sm"></i>
                        <span>Tutup / buka kembali periode hanya dapat dilakukan oleh Super Admin.</span>
                    </div>
                @elseif($period->isOpen())
                    @if($checklist['can_close'])
                    @can('accounting.periods.close')
                    <form id="form-close-period" method="POST" action="{{ route('accounting.periods.close', $period) }}">
                        @csrf
                        @can('accounting.periods.close')
                        <button type="button" class="w-full btn btn-primary py-3 rounded-xl font-bold flex items-center justify-center gap-2 bg-rose-600 hover:bg-rose-700 border-rose-600 shadow-md shadow-rose-600/20"
                            data-confirm-swal="form-close-period"
                            data-swal-title="Tutup Periode {{ $period->period_name }}"
                            data-swal-html="Yakin ingin menutup periode <strong>{{ $period->period_name }}</strong>?<br><span style='font-size:12.5px; color:#64748b;'>Transaksi baru atau posting jurnal bertanggal periode ini akan dikunci.</span>"
                            data-swal-icon="warning"
                            data-swal-icon-color="#e11d48"
                            data-swal-btn-text="Ya, Tutup Periode"
                            data-swal-btn-icon="fa-solid fa-lock"
                            data-swal-btn-class="btn btn-danger"
                        >
                            <i class="fa-solid fa-lock text-sm"></i>
                            <span>Tutup Periode Ini</span>
                        </button>
                        @endcan
                    </form>
                    @endcan
                    <p class="text-[11px] text-slate-400 text-center mt-2.5">
                        Semua checklist pra-closing telah terpenuhi. Periode siap ditutup.
                    </p>
                    @else
                    <button type="button" disabled class="w-full py-3 rounded-xl font-bold bg-slate-100 text-slate-400 border border-slate-200 cursor-not-allowed flex items-center justify-center gap-2">
                        <i class="fa-solid fa-lock text-sm"></i>
                        <span>Tutup Periode (Belum Siap)</span>
                    </button>
                    <p class="text-[11px] text-rose-500 text-center mt-2.5">
                        Lengkapi checklist di sebelah kanan sebelum menutup periode ini.
                    </p>
                    @endif
                @else
                    <button @click="showReopenModal = true" type="button" class="w-full btn btn-secondary py-3 rounded-xl font-bold flex items-center justify-center gap-2 text-amber-700 bg-amber-50 hover:bg-amber-100 border-amber-200 shadow-xs">
                        <i class="fa-solid fa-lock-open text-sm"></i>
                        <span>Buka Kembali Periode</span>
                    </button>
                    <p class="text-[11px] text-slate-400 text-center mt-2.5">
                        Membuka kembali periode memerlukan alasan koreksi untuk kebutuhan audit trail.
                    </p>
                @endif
            </div>
        </div>

        {{-- Kolom Kanan: Checklist Pra-Closing --}}
        <div class="lg:col-span-2 flex flex-col gap-6">
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Checklist Pra-Closing</h2>
                        <p class="text-xs text-slate-500">3 syarat yang harus dipenuhi sebelum pembukuan bulan ini dapat dikunci secara resmi.</p>
                    </div>
                </div>

                <div class="space-y-4 mt-6">
                    {{-- Syarat 1: Trial Balance Balance --}}
                    <div class="p-4 rounded-xl border {{ $checklist['is_balanced'] ? 'border-emerald-200 bg-emerald-50/40' : 'border-rose-200 bg-rose-50/40' }} flex items-start gap-4">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 {{ $checklist['is_balanced'] ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600' }}">
                            @if($checklist['is_balanced'])
                            <i class="fa-solid fa-check text-base"></i>
                            @else
                            <i class="fa-solid fa-xmark text-base"></i>
                            @endif
                        </div>
                        <div class="flex-1">
                            <div class="flex items-center justify-between">
                                <h3 class="text-sm font-bold text-slate-900">1. Keseimbangan Neraca Saldo (Trial Balance)</h3>
                                <span class="text-xs font-bold {{ $checklist['is_balanced'] ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $checklist['is_balanced'] ? 'Seimbang (Balanced)' : 'Tidak Seimbang' }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">
                                Total mutasi Debit harus tepat sama dengan total mutasi Kredit untuk seluruh transaksi posted pada periode ini.
                            </p>
                            <div class="grid grid-cols-2 gap-3 mt-3 bg-white p-3 rounded-lg border border-slate-200 text-xs">
                                <div>
                                    <span class="text-slate-400 block text-[10px] uppercase">Total Debit Periode</span>
                                    <span class="font-bold text-slate-900">Rp {{ number_format($checklist['total_debit'], 2, ',', '.') }}</span>
                                </div>
                                <div>
                                    <span class="text-slate-400 block text-[10px] uppercase">Total Kredit Periode</span>
                                    <span class="font-bold text-slate-900">Rp {{ number_format($checklist['total_credit'], 2, ',', '.') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Syarat 3: Outstanding Transactions --}}
                    <div class="p-4 rounded-xl border {{ $checklist['outstanding_valid'] ? 'border-emerald-200 bg-emerald-50/40' : 'border-rose-200 bg-rose-50/40' }} flex items-start gap-4">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 {{ $checklist['outstanding_valid'] ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600' }}">
                            @if($checklist['outstanding_valid'])
                            <i class="fa-solid fa-check text-base"></i>
                            @else
                            <i class="fa-solid fa-xmark text-base"></i>
                            @endif
                        </div>
                        <div class="flex-1">
                            <div class="flex items-center justify-between">
                                <h3 class="text-sm font-bold text-slate-900">2. Outstanding Transaction (Draft / Pending)</h3>
                                <span class="text-xs font-bold {{ $checklist['outstanding_valid'] ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $checklist['outstanding_count'] }} Outstanding
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">
                                Seluruh memorial jurnal, faktur, penerimaan/pengiriman, cash bank receipt, cash bank expense, nota, stock opname, stock adjustment, konfirmasi asset, disposal asset, dan jadwal penyusutan bulan ini harus sudah diposting/diselesaikan.
                            </p>

                            <div class="mt-3 bg-white rounded-lg border border-slate-200 overflow-hidden">
                                <table class="w-full text-xs">
                                    <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                                        <tr>
                                            <th class="px-3 py-2 text-left w-10">No</th>
                                            <th class="px-3 py-2 text-left">Transaksi</th>
                                            <th class="px-3 py-2 text-center w-24">Jumlah</th>
                                            <th class="px-3 py-2 text-center w-24">Detail</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse($checklist['outstanding_transactions'] as $idx => $out)
                                        <tr>
                                            <td class="px-3 py-2 text-slate-500">{{ $idx + 1 }}</td>
                                            <td class="px-3 py-2 font-semibold text-slate-800">{{ $out['label'] }}</td>
                                            <td class="px-3 py-2 text-center font-bold text-rose-600">{{ $out['count'] }}</td>
                                            <td class="px-3 py-2 text-center">
                                                <a href="{{ $out['url'] }}" class="text-blue-600 font-bold hover:underline">
                                                    Lihat <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="4" class="px-3 py-4 text-center text-slate-400">
                                                No outstanding transactions
                                            </td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- Syarat 4: Sequential Closing --}}
                    <div class="p-4 rounded-xl border {{ $checklist['sequence_valid'] ? 'border-emerald-200 bg-emerald-50/40' : 'border-rose-200 bg-rose-50/40' }} flex items-start gap-4">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 {{ $checklist['sequence_valid'] ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600' }}">
                            @if($checklist['sequence_valid'])
                            <i class="fa-solid fa-check text-base"></i>
                            @else
                            <i class="fa-solid fa-xmark text-base"></i>
                            @endif
                        </div>
                        <div class="flex-1">
                            <div class="flex items-center justify-between">
                                <h3 class="text-sm font-bold text-slate-900">3. Urutan Periode (Bulan Sebelumnya Sudah Ditutup)</h3>
                                <span class="text-xs font-bold {{ $checklist['sequence_valid'] ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $checklist['sequence_valid'] ? 'Sesuai Urutan' : 'Belum Urut' }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">
                                @if($checklist['sequence_valid'])
                                    Urutan periode valid (tidak ada periode terbuka sejak bulan jurnal pertama yang belum ditutup).
                                @else
                                    Periode sebelumnya (<strong>{{ $checklist['previous_open_period']?->period_name }}</strong>) masih berstatus Open. Tutup periode tersebut terlebih dahulu.
                                @endif
                            </p>
                            @if(!$checklist['sequence_valid'] && $checklist['previous_open_period'])
                            <div class="mt-2">
                                @can('accounting.periods.view')
                                <a href="{{ route('accounting.periods.show', $checklist['previous_open_period']) }}" class="text-xs font-bold text-blue-600 hover:underline inline-flex items-center gap-1">
                                    <span>Buka periode {{ $checklist['previous_open_period']->period_name }}</span>
                                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </a>
                                @endcan
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Saldo Awal Periode Ini (dari Saldo Akhir Bulan Sebelumnya) saat masih Open --}}
                @if($period->isOpen() && isset($previousClosedPeriod) && $previousClosedPeriod && $previousClosedPeriod->balances->isNotEmpty())
                <div class="mt-6 bg-white rounded-xl border border-slate-200 overflow-hidden">
                    <div class="px-4 py-3 bg-blue-50/70 border-b border-blue-100 flex items-center justify-between">
                        <div>
                            <div class="text-xs font-extrabold text-blue-900">Saldo Awal Periode {{ $period->period_name }} (Carry-Forward dari {{ $previousClosedPeriod->period_name }})</div>
                            <div class="text-[11px] text-blue-700">Nilai saldo akhir penutupan bulan {{ $previousClosedPeriod->period_name }} menjadi saldo awal bulan ini.</div>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                                <tr>
                                    <th class="px-3 py-2 text-left">Akun (CoA)</th>
                                    <th class="px-3 py-2 text-right">Saldo Awal Bulan Ini</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($previousClosedPeriod->balances->sortBy(fn($b) => $b->chartOfAccount?->code) as $bal)
                                <tr>
                                    <td class="px-3 py-2">
                                        <span class="font-mono font-bold text-slate-700">{{ $bal->chartOfAccount?->code }}</span>
                                        <span class="text-slate-600 ml-1">{{ $bal->chartOfAccount?->name }}</span>
                                    </td>
                                    <td class="px-3 py-2 text-right font-mono font-bold text-slate-900">Rp {{ number_format((float) $bal->closing_balance, 0, ',', '.') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif

                {{-- Catatan Penjelas & Snapshot Saldo Akhir Carry-Forward --}}
                @if($period->isClosed() && $period->balances->isNotEmpty())
                <div class="mt-6 bg-white rounded-xl border border-slate-200 overflow-hidden">
                    <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <div>
                            <div class="text-xs font-extrabold text-slate-800">Snapshot Saldo Akhir Periode (Carry-Forward)</div>
                            <div class="text-[11px] text-slate-500">Saldo akhir periode ini otomatis menjadi saldo awal bulan berikutnya.</div>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                                <tr>
                                    <th class="px-3 py-2 text-left">Akun (CoA)</th>
                                    <th class="px-3 py-2 text-right">Saldo Awal</th>
                                    <th class="px-3 py-2 text-right">Mutasi Debit</th>
                                    <th class="px-3 py-2 text-right">Mutasi Kredit</th>
                                    <th class="px-3 py-2 text-right">Saldo Akhir</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($period->balances->sortBy(fn($b) => $b->chartOfAccount?->code) as $bal)
                                <tr>
                                    <td class="px-3 py-2">
                                        <span class="font-mono font-bold text-slate-700">{{ $bal->chartOfAccount?->code }}</span>
                                        <span class="text-slate-600 ml-1">{{ $bal->chartOfAccount?->name }}</span>
                                    </td>
                                    <td class="px-3 py-2 text-right font-mono">Rp {{ number_format((float) $bal->opening_balance, 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right font-mono text-emerald-700">Rp {{ number_format((float) $bal->period_debit, 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right font-mono text-rose-700">Rp {{ number_format((float) $bal->period_credit, 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right font-mono font-bold text-slate-900">Rp {{ number_format((float) $bal->closing_balance, 0, ',', '.') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif

                <div class="mt-6 p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600">
                    <div class="font-bold text-slate-800 mb-1 flex items-center gap-1.5">
                        <i class="fa-solid fa-circle-info text-blue-500"></i>
                        <span>Prinsip Saldo Berjalan & Carry-Forward</span>
                    </div>
                    <p class="text-slate-500 leading-relaxed">
                        Penutupan periode mengunci seluruh tanggal pada bulan ini dan menyimpan snapshot saldo akhir setiap akun untuk menjadi saldo awal bulan berikutnya.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Reopen Periode --}}
    @if(auth()->user()->isSuperAdmin())
    <template x-teleport="body">
        <div x-show="showReopenModal" 
             x-cloak 
             style="position: fixed; inset: 0; width: 100vw; height: 100vh; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); z-index: 99999; display: flex; align-items: center; justify-content: center; padding: 20px; box-sizing: border-box;">
            <div @click.outside="showReopenModal = false" 
                 style="background: #ffffff; border-radius: 16px; max-width: 480px; width: 100%; margin: auto; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35); border: 1px solid #e2e8f0; position: relative;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 36px; height: 36px; border-radius: 10px; background: #fef3c7; color: #d97706; display: flex; align-items: center; justify-content: center; font-size: 15px;">
                        <i class="fa-solid fa-lock-open"></i>
                    </div>
                    <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: #0f172a;">Buka Kembali Periode</h3>
                </div>
                <button @click="showReopenModal = false" type="button" style="background: none; border: none; color: #94a3b8; font-size: 20px; cursor: pointer; padding: 4px; line-height: 1;">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <p style="font-size: 12.5px; color: #64748b; margin: 0 0 16px 0; line-height: 1.5;">
                Membuka kembali periode <strong>{{ $period->period_name }}</strong> akan mengizinkan pembuatan dan pengeditan transaksi bertanggal di periode ini. Harap cantumkan alasan yang jelas untuk audit trail.
            </p>
            @can('accounting.periods.reopen')
            <form method="POST" action="{{ route('accounting.periods.reopen', $period) }}">
                @csrf
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 8px;">
                        Alasan Pembukaan Kembali <span style="color: #ef4444;">*</span>
                    </label>
                    <textarea name="reopen_reason" rows="3" required placeholder="Contoh: Perlu menginput faktur pembelian retur yang terlambat diterima dari vendor..." class="form-control"
                              style="width: 100%; min-height: 80px; padding: 10px 14px; font-size: 13px; border-radius: 8px; border: 1px solid #cbd5e1; box-sizing: border-box;"></textarea>
                </div>
                <div style="display: flex; align-items: center; justify-content: flex-end; gap: 10px; padding-top: 14px; border-top: 1px solid #f1f5f9;">
                    <button @click="showReopenModal = false" type="button" class="btn btn-secondary btn-sm" style="padding: 8px 16px; border-radius: 8px; font-weight: 600;">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-warning btn-sm" style="padding: 8px 18px; border-radius: 8px; font-weight: 600; box-shadow: 0 4px 6px -1px rgba(217, 119, 6, 0.2);">
                        <i class="fa-solid fa-lock-open" style="margin-right: 6px;"></i> Konfirmasi Buka Kembali
                    </button>
                </div>
            </form>
            @endcan
            </div>
        </div>
    </template>
    @endif
</div>
@endsection
