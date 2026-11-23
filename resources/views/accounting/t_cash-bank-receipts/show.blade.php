@extends('layouts.app')
@section('title', 'Detail Cash Bank Receipt - ' . $cashBankReceipt->receipt_number)
@section('page-title', 'Detail Cash Bank Receipt')

@section('content')
<div class="animate-in">
    {{-- Hidden Forms for Actions --}}
    @if($cashBankReceipt->isDraft())
    <form id="form-post-receipt" method="POST" action="{{ route('accounting.cash-bank-receipts.post', $cashBankReceipt) }}" style="display:none;">
        @csrf
        @method('PATCH')
    </form>
    @elseif($cashBankReceipt->isPosted())
    <form id="form-cancel-receipt" method="POST" action="{{ route('accounting.cash-bank-receipts.cancel', $cashBankReceipt) }}" style="display:none;">
        @csrf
        @method('PATCH')
    </form>
    @endif

    <x-detail-header
        :title="$cashBankReceipt->receipt_number"
        :subtitle="'Cash Bank Receipt • ' . $cashBankReceipt->type . ($cashBankReceipt->voucher_number ? ' • ' . $cashBankReceipt->voucher_number : '')"
        :status="$cashBankReceipt->status"
        :back-url="route('accounting.cash-bank-receipts.index')"
    >
        <x-slot:actions>
            @if($cashBankReceipt->isDraft())
                <button type="button" class="btn btn-primary"
                    data-confirm-swal="form-post-receipt"
                    data-swal-title="Posting Cash Bank Receipt"
                    data-swal-html="Posting penerimaan kas/bank sebesar <strong>Rp {{ number_format($cashBankReceipt->amount, 0, ',', '.') }}</strong> sekarang?<br><span style='font-size:12.5px; color:#64748b;'>Jurnal akuntansi otomatis terbentuk di Buku Besar.</span>"
                    data-swal-icon="question"
                    data-swal-icon-color="#2563eb"
                    data-swal-btn-text="Ya, Posting Sekarang"
                    data-swal-btn-icon="fa-solid fa-check"
                    data-swal-btn-class="btn btn-primary"
                >
                    <i class="fa-solid fa-paper-plane"></i> Posting Penerimaan
                </button>
            @elseif($cashBankReceipt->isPosted())
                <button type="button" class="btn btn-danger"
                    data-confirm-swal="form-cancel-receipt"
                    data-swal-title="Batalkan Penerimaan Kas/Bank"
                    data-swal-html="Batalkan penerimaan kas/bank <strong>{{ $cashBankReceipt->receipt_number }}</strong>?<br><span style='font-size:12.5px; color:#64748b;'>Jurnal yang terbentuk akan dihapus dari Buku Besar.</span>"
                    data-swal-icon="warning"
                    data-swal-btn-text="Ya, Batalkan"
                    data-swal-btn-icon="fa-solid fa-ban"
                    data-swal-btn-class="btn btn-danger"
                >
                    <i class="fa-solid fa-ban"></i> Batalkan Penerimaan
                </button>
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

    <div class="grid grid-3" style="margin-bottom:20px;">
        <div class="card" style="grid-column:span 2;">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                <h3>Informasi Penerimaan</h3>
                <span class="badge badge-{{ $cashBankReceipt->status === 'posted' ? 'done' : 'secondary' }}">{{ ucfirst($cashBankReceipt->status) }}</span>
            </div>
            <div class="card-body">
                <div class="form-row form-row-2" style="gap:16px 24px; margin-bottom:0;">
                    {{-- Baris 1 Kiri: No. Receipt --}}
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">No. Receipt</div>
                        <div style="font-weight:700; font-family:monospace; font-size:15px; color:var(--primary);">{{ $cashBankReceipt->receipt_number }}</div>
                    </div>

                    {{-- Baris 1 Kanan: Tanggal Transaksi --}}
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Tanggal Transaksi</div>
                        <div style="font-weight:600; font-size:14px;">{{ $cashBankReceipt->transaction_date ? $cashBankReceipt->transaction_date->format('d F Y') : '-' }}</div>
                    </div>

                    {{-- Baris 2 Kiri: Type --}}
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Tipe Kas / Bank</div>
                        <span class="badge badge-{{ $cashBankReceipt->type === 'KAS' ? 'confirmed' : ($cashBankReceipt->type === 'BANK' ? 'primary' : 'warning') }}" style="font-size:12px;">{{ $cashBankReceipt->type }}</span>
                    </div>

                    {{-- Baris 2 Kanan: Akun Kas / Bank --}}
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Akun Kas / Bank (Rekening Tujuan)</div>
                        <div style="font-weight:700; color:var(--text-primary);">[{{ $cashBankReceipt->account->code ?? '' }}] {{ $cashBankReceipt->account->name ?? '-' }}</div>
                    </div>

                    {{-- Baris 3 Kiri: No. Kas/Bank/Giro --}}
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">No. Kas/Bank/Giro</div>
                        <div style="font-family:monospace; font-weight:600;">{{ $cashBankReceipt->voucher_number ?? '-' }}</div>
                    </div>

                    {{-- Baris 3 Kanan: No. Reference --}}
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">No. Reference</div>
                        <div>{{ $cashBankReceipt->reference_number ?? '-' }}</div>
                    </div>

                    {{-- Baris 4 Kiri: Kategori --}}
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Kategori / Group</div>
                        <div style="font-weight:600;">{{ $cashBankReceipt->group_label }}</div>
                    </div>

                    {{-- Baris 4 Kanan: Dibuat Oleh --}}
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Dibuat Oleh</div>
                        <div>{{ $cashBankReceipt->creator->name ?? '-' }}</div>
                    </div>

                    {{-- Baris 5: Keterangan (Span 2) --}}
                    <div style="grid-column: span 2;">
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Keterangan / Notes</div>
                        <div style="color:var(--text-primary);">{{ $cashBankReceipt->notes ?? '-' }}</div>
                    </div>
                </div>
                @if($cashBankReceipt->document_file)
                <div style="margin-top:16px; padding:10px 14px; background:#eff6ff; border-radius:8px; font-size:13px;">
                    <i class="fa-solid fa-file" style="color:var(--primary);"></i>
                    <a href="{{ Storage::url($cashBankReceipt->document_file) }}" target="_blank" style="color:var(--primary); font-weight:600; text-decoration:none;">Lihat Dokumen Upload</a>
                </div>
                @endif
                @if($cashBankReceipt->isPosted() && $cashBankReceipt->poster)
                <div style="margin-top:16px; padding:10px 14px; background:#ecfdf5; border-radius:8px; font-size:13px; color:#065f46; display:flex; align-items:center; justify-content:space-between; gap:8px;">
                    <div>
                        <i class="fa-solid fa-circle-check" style="color:#059669;"></i>
                        <span>Diposting oleh <strong>{{ $cashBankReceipt->poster->name }}</strong> pada {{ $cashBankReceipt->posted_at?->format('d/m/Y H:i') }}</span>
                    </div>
                    @if($cashBankReceipt->journal_entry_id)
                    <a href="{{ route('accounting.journals.show', $cashBankReceipt->journal_entry_id) }}" class="btn btn-sm btn-secondary" style="font-size:11.5px; text-decoration:none;">
                        <i class="fa-solid fa-book-journal-whills"></i> Lihat Jurnal ({{ $cashBankReceipt->journalEntry?->entry_number }})
                    </a>
                    @endif
                </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3>Ringkasan</h3></div>
            <div class="card-body">
                <div style="display:flex; flex-direction:column; gap:16px;">
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary);">Total Penerimaan</div>
                        <div style="font-size:26px; font-weight:800; color:var(--success);">
                            Rp {{ number_format($cashBankReceipt->amount, 0, ',', '.') }}
                        </div>
                    </div>
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary);">Jumlah Item</div>
                        <div style="font-size:18px; font-weight:700;">{{ $cashBankReceipt->items->count() }} baris</div>
                    </div>
                </div>
            </div>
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
