@extends('layouts.app')
@section('title', 'Detail Asset Disposal - ' . $assetDisposal->disposal_number)
@section('page-title', 'Detail Asset Disposal')

@section('content')
<div class="animate-in" x-data="{ showJournalModal: false }">
    <x-detail-header
        :title="$assetDisposal->disposal_number"
        :subtitle="'Asset Disposal • ' . ($assetDisposal->disposal_date ? $assetDisposal->disposal_date->format('d/m/Y') : '-')"
        :badge-text="$assetDisposal->status_label"
        :badge-class="$assetDisposal->status_badge_class"
        :back-url="route('accounting.asset-disposals.index')"
    >
        @if($assetDisposal->isDraft())
        <x-slot:actions>
            @can('accounting.asset-disposals.post')
            <form id="form-post-disposal" method="POST" action="{{ route('accounting.asset-disposals.post', $assetDisposal) }}">
                @csrf
                @method('PATCH')
                @can('accounting.asset-disposals.post')
                <button type="button" class="btn btn-primary"
                    data-confirm-swal="form-post-disposal"
                    data-swal-title="Posting Asset Disposal"
                    data-swal-html="Posting <strong>{{ $assetDisposal->disposal_number }}</strong>?<br><span style='font-size:12.5px; color:#64748b;'>Jurnal pelepasan asset akan terbentuk, status Master Asset akan berubah, dan sisa jadwal penyusutan akan dihentikan.</span>"
                    data-swal-icon="question"
                    data-swal-icon-color="#2563eb"
                    data-swal-btn-text="Ya, Posting Disposal"
                    data-swal-btn-icon="fa-solid fa-check"
                    data-swal-btn-class="btn btn-primary"
                >
                    <i class="fa-solid fa-check"></i> Posting Disposal
                </button>
                @endcan
            </form>
            @endcan
        </x-slot:actions>
        @elseif($assetDisposal->isPosted() && $assetDisposal->journalEntry)
        <x-slot:actions>
            <button type="button" @click="showJournalModal = true" class="btn btn-secondary">
                <i class="fa-solid fa-book"></i> Show Jurnal
            </button>
        </x-slot:actions>
        @endif
    </x-detail-header>

    <div class="card">
        <div class="card-header">
            <h3>Informasi Asset Disposal</h3>
        </div>
        <div class="card-body">
            <div class="form-row form-row-2" style="gap: 16px 24px;">
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Master Asset</div>
                    <div style="font-weight:700; font-size:15px;">
                        @can('accounting.fixed-assets.view')
                        <a href="{{ route('accounting.fixed-assets.show', $assetDisposal->fixedAsset) }}" style="color:var(--primary); text-decoration:none;">
                            [{{ $assetDisposal->fixedAsset->asset_code ?? '-' }}] {{ $assetDisposal->fixedAsset->name ?? '-' }}
                        </a>
                        @endcan
                    </div>
                    <div style="font-size:12px; color:var(--text-secondary);">
                        Tipe Asset: {{ $assetDisposal->fixedAsset?->category?->name ?? '-' }}
                    </div>
                </div>

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Tipe Disposal</div>
                    <div style="font-weight:600;">{{ $assetDisposal->disposal_type_label }}</div>
                </div>

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Tanggal Disposal</div>
                    <div style="font-weight:600;">{{ $assetDisposal->disposal_date ? $assetDisposal->disposal_date->format('d/m/Y') : '-' }}</div>
                </div>

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Harga Perolehan</div>
                    <div style="font-weight:600; font-family:monospace;">Rp {{ number_format((float) $assetDisposal->acquisition_cost, 0, ',', '.') }}</div>
                </div>

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Akumulasi Penyusutan</div>
                    <div style="font-weight:600; font-family:monospace;">Rp {{ number_format((float) $assetDisposal->accumulated_depreciation, 0, ',', '.') }}</div>
                </div>

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Nilai Buku Saat Disposal</div>
                    <div style="font-weight:700; font-family:monospace; color:var(--primary);">Rp {{ number_format((float) $assetDisposal->book_value, 0, ',', '.') }}</div>
                </div>

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Nilai Jual (DPP)</div>
                    <div style="font-weight:600; font-family:monospace;">Rp {{ number_format((float) $assetDisposal->disposal_amount, 0, ',', '.') }}</div>
                </div>

                @if($assetDisposal->disposal_type === 'sold')
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">PPN ({{ rtrim(rtrim(number_format((float) $assetDisposal->tax_rate, 2, '.', ''), '0'), '.') ?: '0' }}%)</div>
                    <div style="font-weight:600; font-family:monospace;">Rp {{ number_format((float) $assetDisposal->tax_amount, 0, ',', '.') }}</div>
                </div>

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Total Setelah PPN</div>
                    <div style="font-weight:700; font-family:monospace; color:var(--primary);">Rp {{ number_format((float) ($assetDisposal->total_amount ?: ($assetDisposal->disposal_amount + $assetDisposal->tax_amount)), 0, ',', '.') }}</div>
                </div>
                @endif

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Laba / (Rugi) Pelepasan</div>
                    <div style="font-weight:700; font-family:monospace; color:{{ (float) $assetDisposal->gain_loss < 0 ? 'var(--danger)' : ((float) $assetDisposal->gain_loss > 0 ? 'var(--success)' : 'var(--text-secondary)') }};">
                        {{ (float) $assetDisposal->gain_loss > 0 ? '+' : '' }}Rp {{ number_format((float) $assetDisposal->gain_loss, 0, ',', '.') }}
                    </div>
                </div>

                @if($assetDisposal->paymentAccount)
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Akun Penerimaan</div>
                    <div style="font-weight:600;">[{{ $assetDisposal->paymentAccount->code }}] {{ $assetDisposal->paymentAccount->name }}</div>
                </div>
                @endif

                @if($assetDisposal->gainLossAccount)
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Akun CoA Disposal</div>
                    <div style="font-weight:600;">[{{ $assetDisposal->gainLossAccount->code }}] {{ $assetDisposal->gainLossAccount->name }}</div>
                </div>
                @endif

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Alasan Disposal</div>
                    <div>{{ $assetDisposal->reason ?: '-' }}</div>
                </div>

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Dibuat Oleh</div>
                    <div style="font-weight:600;">{{ $assetDisposal->creator->name ?? '-' }}</div>
                </div>

                @if($assetDisposal->isPosted())
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Diposting Oleh</div>
                    <div style="font-weight:600;">
                        {{ $assetDisposal->poster->name ?? '-' }}
                        @if($assetDisposal->posted_at)
                            ({{ $assetDisposal->posted_at->format('d/m/Y H:i') }})
                        @endif
                    </div>
                </div>
                @endif

                <div style="grid-column: 1 / -1;">
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Catatan</div>
                    <div style="white-space: pre-line;">{{ $assetDisposal->notes ?: '-' }}</div>
                </div>
            </div>
        </div>
    </div>

    @if($assetDisposal->isPosted() && $assetDisposal->journalEntry)
    @php
        $je = $assetDisposal->journalEntry;
        $totalDebit = (float) $je->lines->sum('debit');
        $totalCredit = (float) $je->lines->sum('credit');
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
                            No. Transaksi: {{ $assetDisposal->disposal_number }} | Date: {{ $assetDisposal->disposal_date ? $assetDisposal->disposal_date->format('Y-m-d') : '-' }}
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
                            @foreach($je->lines as $line)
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
                                <td style="padding: 12px 16px; text-align: right; font-weight: 700; color: #334155;">TOTAL</td>
                                <td style="padding: 12px 16px; text-align: right; font-weight: 700; color: #0f172a;">
                                    Rp {{ number_format($totalDebit, 2, ',', '.') }}
                                </td>
                                <td style="padding: 12px 16px; text-align: right; font-weight: 700; color: #0f172a;">
                                    Rp {{ number_format($totalCredit, 2, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div style="margin-top: 14px; padding: 12px 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; display: flex; justify-content: space-between; align-items: center; font-size: 13px;">
                    <span style="font-weight: 700; color: #0f172a;">Balance:</span>
                    <span style="font-weight: 700; color: {{ $isBalanced ? '#16a34a' : '#dc2626' }};">
                        {{ $isBalanced ? 'Balanced' : 'Unbalanced' }}
                    </span>
                </div>
            </div>
        </div>
    </template>
    @endif
</div>
@endsection
