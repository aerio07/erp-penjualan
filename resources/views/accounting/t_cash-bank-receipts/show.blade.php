@extends('layouts.app')
@section('title', 'Detail Cash Bank Receipt - ' . $cashBankReceipt->receipt_number)
@section('page-title', 'Detail Cash Bank Receipt')

@section('content')
<div class="animate-in">
    {{-- Hidden Forms for Actions --}}
    @if(in_array($cashBankReceipt->status, ['draft', 'revised', 'rejected']))
    @can('accounting.cash-bank-receipts.post')
    <form id="form-post-receipt" method="POST" action="{{ route('accounting.cash-bank-receipts.post', $cashBankReceipt) }}" style="display:none;">
        @csrf
        @method('PATCH')
    </form>
    @endcan
    @endif

    <x-detail-header
        :title="$cashBankReceipt->receipt_number"
        :subtitle="'Cash Bank Receipt • ' . $cashBankReceipt->type . ($cashBankReceipt->voucher_number ? ' • ' . $cashBankReceipt->voucher_number : '')"
        :status="$cashBankReceipt->status"
        :back-url="route('accounting.cash-bank-receipts.index')"
    >
        <x-slot:actions>
            <x-unpost-button :document="$cashBankReceipt" />
            @if(in_array($cashBankReceipt->status, ['draft', 'revised', 'rejected']))
                @can('accounting.cash-bank-receipts.post')
                <button type="button" class="btn btn-primary"
                    data-confirm-swal="form-post-receipt"
                    data-swal-title="Ajukan Approval Cash Bank Receipt"
                    data-swal-html="Ajukan penerimaan kas/bank sebesar <strong>Rp {{ number_format($cashBankReceipt->amount, 0, ',', '.') }}</strong> ke menu Approval?<br><span style='font-size:12.5px; color:#64748b;'>Jurnal akuntansi akan tercatat setelah disetujui.</span>"
                    data-swal-icon="question"
                    data-swal-icon-color="#2563eb"
                    data-swal-btn-text="Ya, Ajukan Approval"
                    data-swal-btn-icon="fa-solid fa-paper-plane"
                    data-swal-btn-class="btn btn-primary"
                >
                    <i class="fa-solid fa-paper-plane"></i> Ajukan Approval
                </button>
                @endcan
            @elseif($cashBankReceipt->isPosted())
                @can('accounting.cash-bank-receipts.print')
                <a href="{{ route('pdf.cash-bank-receipt', $cashBankReceipt) }}" target="_blank" class="btn btn-secondary">
                    <i class="fa-solid fa-file-pdf"></i> PDF
                </a>
                @endcan
            @endif
        </x-slot:actions>
    </x-detail-header>

    @if(session('success'))
    <div class="alert alert-success" style="margin-bottom:20px; display:flex; align-items:center; gap:10px;">
        <i class="fa-solid fa-circle-check" style="font-size:18px;"></i>
        <div>{{ session('success') }}</div>
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger" style="margin-bottom:20px; display:flex; align-items:center; gap:10px;">
        <i class="fa-solid fa-triangle-exclamation" style="font-size:18px;"></i>
        <div>{{ session('error') }}</div>
    </div>
    @endif

    <div class="card" style="margin-bottom:20px;">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
            <h3>Informasi Penerimaan</h3>
            <span class="badge badge-{{ $cashBankReceipt->status === 'posted' ? 'done' : 'secondary' }}">{{ ucfirst($cashBankReceipt->status) }}</span>
        </div>
        <div class="card-body">
            <div class="form-row form-row-2" style="gap:16px 24px; margin-bottom:0;">
                {{-- Baris 1 Kiri: No. Receipt & Voucher No. --}}
                <div style="display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:12px;">
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">No. Receipt</div>
                        <div style="font-weight:700; font-family:monospace; font-size:15px; color:var(--primary);">{{ $cashBankReceipt->receipt_number }}</div>
                    </div>
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Voucher No.</div>
                        <div style="font-weight:700; font-family:monospace; font-size:14px; color:var(--text-primary);">{{ $cashBankReceipt->voucher_number ?? '-' }}</div>
                    </div>
                </div>

                {{-- Baris 1 Kanan: Tanggal Transaksi --}}
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Tanggal Transaksi (Date)</div>
                    <div style="font-weight:600; font-size:14px;">{{ $cashBankReceipt->transaction_date ? $cashBankReceipt->transaction_date->format('d F Y') : '-' }}</div>
                </div>

                {{-- Baris 2 Kiri: Type --}}
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Type</div>
                    <span class="badge badge-{{ $cashBankReceipt->type === 'KAS' ? 'confirmed' : ($cashBankReceipt->type === 'BANK' ? 'primary' : 'warning') }}" style="font-size:12px;">{{ $cashBankReceipt->type }}</span>
                </div>

                {{-- Baris 2 Kanan: Akun Kas / Bank --}}
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Akun Kas / Bank (Rekening Tujuan)</div>
                    <div style="font-weight:700; color:var(--text-primary);">[{{ $cashBankReceipt->account->code ?? '' }}] {{ $cashBankReceipt->account->name ?? '-' }}</div>
                </div>

                {{-- Baris 3 Kiri: No. Reference --}}
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">No. Reference</div>
                    <div>{{ $cashBankReceipt->reference_number ?? '-' }}</div>
                </div>

                {{-- Baris 3 Kanan: Dokumen Upload --}}
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Dokumen Upload</div>
                    @if($cashBankReceipt->document_file)
                        <a href="{{ Storage::url($cashBankReceipt->document_file) }}" target="_blank" style="color:var(--primary); font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:5px; font-size:13.5px;">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> Lihat Dokumen ({{ basename($cashBankReceipt->document_file) }})
                        </a>
                    @else
                        <div>-</div>
                    @endif
                </div>

                {{-- Baris 4 Kiri: Notes --}}
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Notes (Keterangan)</div>
                    <div style="color:var(--text-primary);">{{ $cashBankReceipt->notes ?? '-' }}</div>
                </div>

                {{-- Baris 4 Kanan: Total Penerimaan (Amount) --}}
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Total Penerimaan (Amount)</div>
                    <div style="font-size:15px; font-weight:700; color:#1e293b;">
                        IDR {{ number_format($cashBankReceipt->amount, 0, ',', '.') }}
                    </div>
                </div>
            </div>

            @if($cashBankReceipt->isPosted() && $cashBankReceipt->poster)
            <div style="margin-top:16px; padding:10px 14px; background:#ecfdf5; border-radius:8px; font-size:13px; color:#065f46; display:flex; align-items:center; justify-content:space-between; gap:8px;">
                <div>
                    <i class="fa-solid fa-circle-check" style="color:#059669;"></i>
                    <span>Diposting oleh <strong>{{ $cashBankReceipt->poster->name }}</strong> pada {{ $cashBankReceipt->posted_at?->format('d/m/Y H:i') }}</span>
                </div>
                @if($cashBankReceipt->journal_entry_id)
                @can('accounting.journals.view')
                <a href="{{ route('accounting.journals.show', $cashBankReceipt->journal_entry_id) }}" class="btn btn-sm btn-secondary" style="font-size:11.5px; text-decoration:none;">
                    <i class="fa-solid fa-book-journal-whills"></i> Lihat Jurnal ({{ $cashBankReceipt->journalEntry?->entry_number }})
                </a>
                @endcan
                @endif
            </div>
            @endif
        </div>
    </div>

    {{-- Items Table --}}
    <div class="card">
        <div class="card-header"><h3>Detail Penerimaan</h3></div>
        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th style="width:50px;">No</th>
                        <th>Kode Akun</th>
                        <th>Deskripsi</th>
                        <th style="text-align:right;">Jumlah</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cashBankReceipt->items as $i => $item)
                    <tr>
                        <td style="text-align:center; color:var(--text-secondary);">{{ $i + 1 }}</td>
                        <td>
                            @if($item->account)
                            <div style="font-weight:600; font-family:monospace;">{{ $item->account->code }}</div>
                            <div style="font-size:12px; color:var(--text-secondary);">{{ $item->account->name }}</div>
                            @else
                            <span style="color:var(--text-secondary);">-</span>
                            @endif
                        </td>
                        <td>{{ $item->description ?? '-' }}</td>
                        <td style="text-align:right; font-weight:700; color:var(--success);">Rp {{ number_format($item->amount, 0, ',', '.') }}</td>
                        <td style="color:var(--text-secondary);">{{ $item->notes ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" style="text-align:center; padding:32px; color:var(--text-secondary);">Tidak ada detail item</td>
                    </tr>
                    @endforelse
                </tbody>
                @if($cashBankReceipt->items->count() > 0)
                <tfoot>
                    <tr style="font-weight:800; background:#f0fdf4;">
                        <td colspan="3" style="text-align:right; padding:10px 14px;">TOTAL</td>
                        <td style="text-align:right; color:var(--success); font-size:15px;">Rp {{ number_format($cashBankReceipt->items->sum('amount'), 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
