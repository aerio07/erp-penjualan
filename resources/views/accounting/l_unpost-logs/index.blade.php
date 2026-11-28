@extends('layouts.app')
@section('title', 'Riwayat Unpost')
@section('page-title', 'Riwayat Unpost')

@section('content')
<div class="animate-in">
    <x-page-header
        title="Riwayat Unpost"
        subtitle="Audit trail dokumen yang dikembalikan ke Draft oleh Super Admin beserta snapshot jurnal yang dihapus"
    />

    <x-list-filter-bar :action="route('accounting.unpost-logs.index')" placeholder="Cari no. dokumen, no. jurnal, alasan..." />

    <div class="card">
        <div class="card-header">
            <h3>Daftar Unpost</h3>
            <span style="font-size:13px; color:var(--text-secondary);">{{ $logs->total() }} catatan</span>
        </div>
        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>Waktu Unpost</th>
                        <th>Jenis</th>
                        <th>No. Dokumen</th>
                        <th>Tgl Dokumen</th>
                        <th>Status Sebelumnya</th>
                        <th>Jurnal Dihapus</th>
                        <th>Alasan</th>
                        <th>Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    <tr x-data="{ open: false }">
                        <td style="white-space:nowrap;">{{ $log->unposted_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $typeLabels[$log->document_type] ?? $log->document_type }}</td>
                        <td style="font-weight:600;">{{ $log->document_number }}</td>
                        <td style="white-space:nowrap;">{{ $log->document_date?->format('d/m/Y') ?? '-' }}</td>
                        <td>{{ ucfirst($log->previous_status) }}</td>
                        <td>
                            @if($log->journal_snapshot)
                                <button type="button" @click="open = !open" class="btn btn-secondary btn-sm" style="font-size:12px;">
                                    {{ $log->journal_entry_number }} <i class="fa-solid fa-chevron-down" style="margin-left:4px;"></i>
                                </button>
                                <div x-show="open" x-cloak style="margin-top:8px; font-size:12px;">
                                    @foreach($log->journal_snapshot as $je)
                                        <div style="font-weight:600; margin-top:6px;">{{ $je['entry_number'] }} &middot; {{ $je['entry_date'] }}</div>
                                        <table style="width:100%; border-collapse:collapse;">
                                            @foreach($je['lines'] as $line)
                                            @php $acc = $accounts[$line['chart_of_account_id']] ?? null; @endphp
                                            <tr>
                                                <td style="padding:2px 6px 2px 0;">{{ $acc ? $acc->code . ' ' . $acc->name : '#' . $line['chart_of_account_id'] }}</td>
                                                <td style="text-align:right; padding:2px 6px;">{{ $line['debit'] ? number_format($line['debit'], 0, ',', '.') : '' }}</td>
                                                <td style="text-align:right; padding:2px 0;">{{ $line['credit'] ? number_format($line['credit'], 0, ',', '.') : '' }}</td>
                                            </tr>
                                            @endforeach
                                        </table>
                                    @endforeach
                                </div>
                            @else
                                <span style="color:var(--text-secondary);">-</span>
                            @endif
                        </td>
                        <td style="max-width:280px;">{{ $log->reason }}</td>
                        <td>{{ $log->unpostedBy?->name ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" style="text-align:center; padding:48px; color:var(--text-secondary);">Belum ada dokumen yang di-unpost</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
        <div class="card-footer" style="padding: 12px 20px; border-top: 1px solid var(--border);">
            {{ $logs->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
