@extends('layouts.app')
@section('title', 'Detail Stock Adjustment - ' . $opname->opname_number)
@section('page-title', 'Detail Stock Adjustment')

@section('content')
<div class="animate-in" x-data="{ showJournalModal: false }">
    @if($opname->status === 'draft')
    @can('inventory.opname.complete')
    <form id="form-complete-opname" method="POST" action="{{ route('inventory.opname.complete', $opname) }}" style="display:none;">
        @csrf @method('PATCH')
    </form>
    @endcan
    @endif

    <x-page-header
        :title="$opname->opname_number"
        :back-url="route('inventory.opname.index')"
    >
        <x-slot:subtitle>
            Gudang: <strong>{{ $opname->warehouse->name ?? '-' }}</strong> &bull; Tgl Adjustment: {{ $opname->opname_date ? $opname->opname_date->format('d/m/Y') : '-' }}
        </x-slot:subtitle>
        <x-slot:actions>
            @if($opname->status === 'draft')
            @can('inventory.opname.complete')
            <button type="button" class="btn btn-primary"
                data-confirm-swal="form-complete-opname"
                data-swal-title="Posting Jurnal"
                data-swal-html="Posting adjustment <strong>{{ $opname->opname_number }}</strong> dan sesuaikan stok otomatis di sistem?<br><span style='font-size:12.5px; color:#64748b;'>Jurnal penyesuaian stok akan otomatis diterbitkan ke Akun Stock Adjustment.</span>"
                data-swal-icon="question"
                data-swal-icon-color="#2563eb"
                data-swal-btn-text="Ya, Posting Jurnal"
                data-swal-btn-icon="fa-solid fa-check"
                data-swal-btn-class="btn btn-primary"
            >
                <i class="fa-solid fa-check"></i> Posting Jurnal
            </button>
            @endcan
            @elseif($opname->status === 'completed' && $journal)
            <button type="button" @click="showJournalModal = true" class="btn btn-secondary">
                <i class="fa-solid fa-book"></i> Show Jurnal
            </button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="card" style="margin-bottom:20px;">
        <div class="card-header">
            <h3>Informasi Stock Adjustment</h3>
            <span class="badge badge-{{ $opname->status === 'completed' ? 'done' : 'pending' }}">
                {{ ucfirst($opname->status) }}
            </span>
        </div>
        <div class="card-body">
            <div class="form-row form-row-3">
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Gudang</div>
                    <div style="font-weight:600;">{{ $opname->warehouse->name ?? '-' }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Petugas</div>
                    <div style="font-weight:600;">{{ $opname->user->name ?? '-' }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Akun Stock Adjustment (CoA)</div>
                    <div style="font-weight:600;">
                        @if($opname->adjustmentAccount)
                            [{{ $opname->adjustmentAccount->code }}] {{ $opname->adjustmentAccount->name }}
                        @else
                            Default (5-1600 / 4-1500)
                        @endif
                    </div>
                </div>
            </div>

            @if($opname->notes)
            <div style="margin-top:16px; padding:12px; background:#f8fafc; border-radius:10px; font-size:13.5px; color:var(--text-secondary);">
                <i class="fa-solid fa-note-sticky" style="margin-right:6px;"></i> {{ $opname->notes }}
            </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3>Hasil Penyesuaian Stok</h3></div>
        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Produk</th>
                        <th style="text-align:right;">Stok Sistem</th>
                        <th style="text-align:right;">Stok Fisik</th>
                        <th style="text-align:right;">Selisih</th>
                        <th>Alasan & Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($opname->items as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>
                            <div style="font-weight:600;">{{ $item->product->name ?? '-' }}</div>
                            <div style="font-size:12px; color:var(--text-secondary);">{{ $item->product->sku ?? '-' }}</div>
                        </td>
                        <td style="text-align:right;">{{ number_format($item->system_qty) }}</td>
                        <td style="text-align:right; font-weight:600;">{{ number_format($item->physical_qty) }}</td>
                        <td style="text-align:right; font-weight:700; color:{{ $item->difference < 0 ? 'var(--danger)' : ($item->difference > 0 ? 'var(--success)' : 'var(--text-primary)') }};">
                            {{ $item->difference > 0 ? '+'.$item->difference : $item->difference }}
                        </td>
                        <td>
                            @if($item->difference !== 0)
                                <div style="font-weight:600; color:var(--primary);">
                                    <i class="fa-solid fa-tag" style="font-size:11px;"></i> {{ $item->reason_label }}
                                </div>
                                @if($item->adjustment_note)
                                    <div style="font-size:12px; color:var(--text-secondary); margin-top:2px;">
                                        {{ $item->adjustment_note }}
                                    </div>
                                @endif
                            @else
                                <span style="color:var(--text-secondary); font-size:12.5px;">- Cocok -</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if($opname->status === 'completed' && $journal)
    @php
        $totalDebit = (float) $journal->lines->sum('debit');
        $totalCredit = (float) $journal->lines->sum('credit');
        $isBalanced = abs($totalDebit - $totalCredit) < 0.01;
    @endphp
    <template x-teleport="body">
        <div x-show="showJournalModal"
             x-cloak
             @keydown.escape.window="showJournalModal = false"
             style="position: fixed; inset: 0; width: 100vw; height: 100vh; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(3px); z-index: 99999; display: flex; align-items: center; justify-content: center; padding: 20px; box-sizing: border-box;">
            <div @click.outside="showJournalModal = false"
                 style="background: #ffffff; border-radius: 14px; max-width: 820px; width: 100%; max-height: 90vh; overflow-y: auto; margin: auto; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.3); border: 1px solid #e2e8f0; position: relative;">
                <div style="display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 16px;">
                    <div>
                        <h3 style="margin: 0; font-size: 18px; font-weight: 800; color: #0f172a;">Journal Entries</h3>
                        <div style="font-size: 12.5px; color: #64748b; margin-top: 2px;">
                            No. Transaksi: {{ $opname->opname_number }} | Date: {{ $opname->opname_date ? $opname->opname_date->format('Y-m-d') : '-' }}
                        </div>
                    </div>
                    <button type="button" @click="showJournalModal = false"
                            style="width: 34px; height: 34px; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff; color: #334155; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 15px;">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div style="border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 11px; text-transform: uppercase;">
                                <th style="padding: 12px 16px; text-align: left; font-weight: 700;">COA CODE</th>
                                <th style="padding: 12px 16px; text-align: right; font-weight: 700; width: 170px;">DEBIT</th>
                                <th style="padding: 12px 16px; text-align: right; font-weight: 700; width: 170px;">CREDIT</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($journal->lines as $line)
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 12px 16px; font-family: monospace; color: #1e293b;">
                                    {{ $line->chartOfAccount?->code ?? '-' }} - {{ strtoupper($line->chartOfAccount?->name ?? '-') }}
                                </td>
                                <td style="padding: 12px 16px; text-align: right; font-weight: 600; color: #0f172a;">
                                    Rp {{ number_format((float) $line->debit, 2, ',', '.') }}
                                </td>
                                <td style="padding: 12px 16px; text-align: right; font-weight: 600; color: #0f172a;">
                                    Rp {{ number_format((float) $line->credit, 2, ',', '.') }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="background: #f8fafc; border-top: 1px solid #e2e8f0;">
                                <td style="padding: 12px 16px; text-align: right; font-weight: 700; color: #0f172a;">TOTAL</td>
                                <td style="padding: 12px 16px; text-align: right; font-weight: 700; color: #0f172a;">Rp {{ number_format($totalDebit, 2, ',', '.') }}</td>
                                <td style="padding: 12px 16px; text-align: right; font-weight: 700; color: #0f172a;">Rp {{ number_format($totalCredit, 2, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div style="margin-top: 16px; padding: 14px 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; display: flex; align-items: center; justify-content: space-between; font-size: 13px;">
                    <span style="font-weight: 700; color: #0f172a;">Balance:</span>
                    <span style="font-weight: 600; color: {{ $isBalanced ? '#16a34a' : '#dc2626' }};">{{ $isBalanced ? 'Balanced' : 'Unbalanced' }}</span>
                </div>
            </div>
        </div>
    </template>
    @endif
</div>
@endsection
