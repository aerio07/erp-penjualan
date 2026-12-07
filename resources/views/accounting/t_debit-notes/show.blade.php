@extends('layouts.app')
@section('title', 'Detail Debet Note - ' . $debitNote->dn_number)
@section('page-title', 'Detail Debet Note')

@section('content')
<div class="animate-in">
    {{-- Hidden Forms for Actions --}}
    @if(in_array($debitNote->status, ['draft', 'revised', 'rejected']))
    @can('accounting.debit-notes.post')
    <form id="form-post-dn" method="POST" action="{{ route('accounting.debit-notes.post', $debitNote) }}" style="display:none;">
        @csrf
        @method('PATCH')
    </form>
    @endcan
    @elseif($debitNote->isPosted())
    @can('accounting.debit-notes.cancel')
    <form id="form-cancel-dn" method="POST" action="{{ route('accounting.debit-notes.cancel', $debitNote) }}" style="display:none;">
        @csrf
        @method('PATCH')
    </form>
    @endcan
    @endif

    <x-detail-header
        :title="$debitNote->dn_number"
        :subtitle="'Debet Note (' . $debitNote->dn_type . ') • ' . $debitNote->partner_name"
        :status="$debitNote->status"
        :back-url="route('accounting.debit-notes.index')"
    >
        <x-slot:actions>
            <x-unpost-button :document="$debitNote" />
            @if($debitNote->isPosted())
            @can('accounting.debit-notes.print')
            <a href="{{ route('accounting.debit-notes.print', $debitNote) }}" target="_blank" class="btn btn-secondary">
                <i class="fa-solid fa-print"></i> Cetak Bukti
            </a>
            @endcan
            @endif

            @if(in_array($debitNote->status, ['draft', 'revised', 'rejected']))
            @can('accounting.debit-notes.post')
            <button type="button" class="btn btn-primary"
                data-confirm-swal="form-post-dn"
                data-swal-title="Ajukan Approval Debet Note"
                data-swal-html="Ajukan Debet Note <strong>{{ $debitNote->dn_number }}</strong> ke menu Approval?<br><span style='font-size:12.5px; color:#64748b;'>Jurnal akuntansi dan penyesuaian saldo faktur diproses setelah disetujui.</span>"
                data-swal-icon="question"
                data-swal-icon-color="#2563eb"
                data-swal-btn-text="Ya, Ajukan Approval"
                data-swal-btn-icon="fa-solid fa-paper-plane"
                data-swal-btn-class="btn btn-primary"
            >
                <i class="fa-solid fa-paper-plane"></i> Ajukan Approval
            </button>
            @endcan
            @endif

            @if($debitNote->isPosted())
            @can('accounting.debit-notes.cancel')
            <button type="button" class="btn btn-danger"
                data-confirm-swal="form-cancel-dn"
                data-swal-title="Batalkan Debet Note"
                data-swal-html="Batalkan Debet Note <strong>{{ $debitNote->dn_number }}</strong>?<br><span style='font-size:12.5px; color:#64748b;'>Jurnal akuntansi terkait akan dihapus dan saldo faktur akan dikembalikan.</span>"
                data-swal-icon="warning"
                data-swal-btn-text="Ya, Batalkan"
                data-swal-btn-icon="fa-solid fa-ban"
                data-swal-btn-class="btn btn-danger"
            >
                <i class="fa-solid fa-ban"></i> Batalkan
            </button>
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

    {{-- Ringkasan Informasi --}}
    <div class="card" style="margin-bottom:20px;">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
            <h3>Informasi Debet Note</h3>
            <span class="badge badge-{{ $debitNote->status === 'posted' ? 'done' : ($debitNote->status === 'cancelled' ? 'danger' : 'secondary') }}">
                {{ ucfirst($debitNote->status) }}
            </span>
        </div>
        <div class="card-body">
            <div class="form-row form-row-2" style="gap:16px 24px; margin-bottom:0;">
                {{-- Baris 1 Kiri: No. Debet Note --}}
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">No. Debet Note</div>
                    <div style="font-family:monospace; font-weight:700; font-size:15px; color:var(--primary);">{{ $debitNote->dn_number }}</div>
                </div>

                {{-- Baris 1 Kanan: Tanggal Transaksi --}}
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Tanggal Transaksi</div>
                    <div style="font-weight:600; font-size:14px;">{{ $debitNote->dn_date ? $debitNote->dn_date->format('d F Y') : '-' }}</div>
                </div>

                {{-- Baris 2 Kiri: Tipe Debet Note --}}
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Tipe Debet Note</div>
                    <span class="badge badge-{{ $debitNote->dn_type === 'AP' ? 'warning' : 'primary' }}" style="font-size:12px;">
                        {{ $debitNote->dn_type }} ({{ $debitNote->dn_type === 'AP' ? 'Potong Hutang Vendor' : 'Tambah Piutang Customer' }})
                    </span>
                </div>

                {{-- Baris 2 Kanan: Supplier / Customer --}}
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">{{ $debitNote->dn_type === 'AP' ? 'Supplier' : 'Customer' }}</div>
                    <div style="font-weight:700; font-size:14px; color:var(--text-primary);">{{ $debitNote->partner_name }}</div>
                </div>

                {{-- Baris 3 Kiri: No. Draft --}}
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">No. Draft</div>
                    <div style="font-family:monospace; font-weight:600;">#{{ $debitNote->draft_number ?: $debitNote->id }}</div>
                </div>

                {{-- Baris 3 Kanan: Total Potongan / Penambahan (DN) --}}
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">
                        {{ $debitNote->dn_type === 'AP' ? 'Total Potongan (DN)' : 'Total Penambahan (DN)' }}
                    </div>
                    <div style="font-size:18px; font-weight:800; color:var(--primary);">
                        Rp {{ number_format($debitNote->total_amount, 0, ',', '.') }}
                    </div>
                </div>

                {{-- Baris 4 Kiri: No. Jurnal Akuntansi (jika ada) --}}
                @if($debitNote->journalEntry)
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">No. Jurnal Akuntansi</div>
                    <div style="font-family:monospace; font-weight:700; color:#059669;">
                        <i class="fa-solid fa-book-journal-whills"></i> {{ $debitNote->journalEntry->entry_number }}
                    </div>
                </div>
                @endif

                {{-- Baris 4 Kanan (atau Span 2 jika tidak ada jurnal): Keterangan --}}
                <div style="{{ $debitNote->journalEntry ? '' : 'grid-column: span 2;' }}">
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Keterangan</div>
                    <div style="color:var(--text-primary);">{{ $debitNote->notes ?: '-' }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Detail Faktur yang Dipotong / Disesuaikan --}}
    <div class="card" style="margin-bottom:20px; padding:0; overflow:hidden;">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; background:#f8fafc; border-bottom:1px solid #e2e8f0; margin:0;">
            <h3 style="font-size:15px; font-weight:700; margin:0; color:#0e1b35;">
                {{ $debitNote->dn_type === 'AP' ? 'Faktur yang Dipotong (Invoices)' : 'Faktur yang Disesuaikan (Invoices)' }}
            </h3>
            <span style="font-size:12px; color:var(--text-secondary); font-weight:600;">Total: {{ $debitNote->invoices->count() }} Faktur</span>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-responsive" style="margin-bottom:0; border:none; border-radius:0;">
                <table class="erp-table" style="width:100%; min-width:900px; margin:0; border-collapse:collapse;">
                    <thead>
                        <tr>
                            <th style="width:50px; text-align:center; white-space:nowrap;">No</th>
                            <th style="min-width:140px; white-space:nowrap;">No. Invoice</th>
                            <th style="min-width:130px; white-space:nowrap;">No. Surat Jalan / Reff</th>
                            <th style="min-width:100px; text-align:center; white-space:nowrap;">Tanggal Inv</th>
                            <th style="min-width:130px; text-align:right; white-space:nowrap;">Sisa Tagihan Awal</th>
                            <th style="min-width:120px; text-align:right; white-space:nowrap;">Dibayar</th>
                            <th style="min-width:140px; text-align:right; font-weight:700; color:var(--primary); white-space:nowrap;">
                                {{ $debitNote->dn_type === 'AP' ? 'Potongan DN' : 'Penambahan DN' }}
                            </th>
                            <th style="min-width:130px; text-align:right; white-space:nowrap;">Sisa Tagihan Akhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($debitNote->invoices as $idx => $inv)
                        <tr>
                            <td style="text-align:center; color:var(--text-secondary);">{{ $idx + 1 }}</td>
                            <td style="font-family:monospace; font-weight:700; color:var(--primary);">{{ $inv->invoice_number }}</td>
                            <td style="color:var(--text-secondary);">{{ $inv->delivery_order_number ?: '-' }}</td>
                            <td style="text-align:center;">{{ $inv->invoice_date ? $inv->invoice_date->format('d/m/Y') : '-' }}</td>
                            <td style="text-align:right;">Rp {{ number_format($inv->remaining_amount, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:var(--text-secondary);">Rp {{ number_format($inv->paid_amount, 0, ',', '.') }}</td>
                            <td style="text-align:right; font-weight:700; color:var(--primary); background:#f8fafc;">
                                Rp {{ number_format($inv->dn_amount, 0, ',', '.') }}
                            </td>
                            <td style="text-align:right; font-weight:700;">Rp {{ number_format($inv->balance_amount, 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" style="text-align:center; padding:24px; color:var(--text-secondary);">Tidak ada detail faktur.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Jurnal Akuntansi / Alokasi Akun Otomatis --}}
    @if($debitNote->isPosted() && $debitNote->journalEntry)
    <div class="card" style="margin-bottom:20px; padding:0; overflow:hidden;">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; background:#f8fafc; border-bottom:1px solid #e2e8f0; margin:0;">
            <h3 style="font-size:15px; font-weight:700; margin:0; color:#0e1b35;">
                <i class="fa-solid fa-book-journal-whills" style="color:#059669; margin-right:6px;"></i> Jurnal Akuntansi Terbentuk (Buku Besar)
            </h3>
            <span style="font-family:monospace; font-weight:700; font-size:12px; color:#059669;">
                {{ $debitNote->journalEntry->entry_number }}
            </span>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-responsive" style="margin-bottom:0; border:none; border-radius:0;">
                <table class="erp-table" style="width:100%; min-width:800px; margin:0; border-collapse:collapse;">
                    <thead>
                        <tr>
                            <th style="width:50px; text-align:center; white-space:nowrap;">No</th>
                            <th style="min-width:130px; white-space:nowrap;">Kode Akun</th>
                            <th style="min-width:220px; white-space:nowrap;">Nama Akun</th>
                            <th style="min-width:140px; text-align:right; white-space:nowrap;">Debet</th>
                            <th style="min-width:140px; text-align:right; white-space:nowrap;">Kredit</th>
                            <th style="min-width:200px; white-space:nowrap;">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($debitNote->journalEntry->lines as $lIdx => $line)
                        <tr>
                            <td style="text-align:center; color:var(--text-secondary);">{{ $lIdx + 1 }}</td>
                            <td style="font-family:monospace; font-weight:600;">{{ $line->chartOfAccount?->code ?? '-' }}</td>
                            <td style="font-weight:600;">{{ $line->chartOfAccount?->name ?? '-' }}</td>
                            <td style="text-align:right; font-weight:{{ $line->debit > 0 ? '700' : '400' }};">
                                {{ $line->debit > 0 ? 'Rp ' . number_format($line->debit, 0, ',', '.') : '-' }}
                            </td>
                            <td style="text-align:right; font-weight:{{ $line->credit > 0 ? '700' : '400' }};">
                                {{ $line->credit > 0 ? 'Rp ' . number_format($line->credit, 0, ',', '.') : '-' }}
                            </td>
                            <td style="color:var(--text-secondary);">{{ $line->description ?: '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @elseif($debitNote->accounts->isNotEmpty())
    <div class="card" style="margin-bottom:20px; padding:0; overflow:hidden;">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; background:#f8fafc; border-bottom:1px solid #e2e8f0; margin:0;">
            <h3 style="font-size:15px; font-weight:700; margin:0; color:#0e1b35;">Alokasi Akun COA Otomatis</h3>
            <span style="font-size:12px; color:var(--text-secondary); font-weight:600;">Total: {{ $debitNote->accounts->count() }} Baris</span>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-responsive" style="margin-bottom:0; border:none; border-radius:0;">
                <table class="erp-table" style="width:100%; min-width:850px; margin:0; border-collapse:collapse;">
                    <thead>
                        <tr>
                            <th style="width:50px; text-align:center; white-space:nowrap;">No</th>
                            <th style="min-width:130px; white-space:nowrap;">No. Invoice</th>
                            <th style="min-width:200px; white-space:nowrap;">Akun Debet</th>
                            <th style="min-width:200px; white-space:nowrap;">Akun Kredit</th>
                            <th style="min-width:140px; text-align:right; font-weight:700; white-space:nowrap;">Nominal DN</th>
                            <th style="min-width:180px; white-space:nowrap;">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($debitNote->accounts as $idx => $acc)
                        <tr>
                            <td style="text-align:center; color:var(--text-secondary);">{{ $idx + 1 }}</td>
                            <td style="font-family:monospace; font-weight:600;">{{ $acc->invoice_number ?: '-' }}</td>
                            <td style="font-weight:600;">
                                [{{ $acc->debitAccount->code ?? '-' }}] {{ $acc->debitAccount->name ?? '-' }}
                            </td>
                            <td style="font-weight:600;">
                                [{{ $acc->creditAccount->code ?? '-' }}] {{ $acc->creditAccount->name ?? '-' }}
                            </td>
                            <td style="text-align:right; font-weight:700; color:var(--primary);">
                                Rp {{ number_format($acc->dn_amount, 0, ',', '.') }}
                            </td>
                            <td>{{ $acc->notes ?: '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

</div>
@endsection
