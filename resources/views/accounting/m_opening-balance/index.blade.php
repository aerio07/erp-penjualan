@extends('layouts.app')
@section('title', 'Saldo Awal Neraca')
@section('page-title', 'Saldo Awal Neraca')

@section('content')
<div class="animate-in" x-data="openingBalanceForm()">
    <x-page-header
        title="Saldo Awal Neraca"
        subtitle="Konfigurasi cut-off saldo akun Aset, Kewajiban, dan Ekuitas"
    >
        <x-slot:actions>
            @if($existingEntry)
                <span class="badge badge-done" style="padding: 6px 12px; font-size: 12px;">
                    <i class="fa-solid fa-circle-check" style="margin-right:4px;"></i>
                    Terposting: #{{ $existingEntry->entry_number }} ({{ $existingEntry->entry_date->format('d/m/Y') }})
                </span>
            @else
                <span class="badge badge-pending" style="padding: 6px 12px; font-size: 12px;">
                    <i class="fa-solid fa-clock" style="margin-right:4px;"></i>
                    Belum ada jurnal saldo awal
                </span>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if(session('success'))
    <div class="alert alert-success" style="margin-bottom: 16px; display: flex; align-items: center; gap: 10px;">
        <i class="fa-solid fa-circle-check" style="font-size: 18px;"></i>
        <div>{{ session('success') }}</div>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger" style="margin-bottom: 16px; display: flex; align-items: center; gap: 10px;">
        <i class="fa-solid fa-circle-exclamation" style="font-size: 18px;"></i>
        <div>{{ session('error') }}</div>
    </div>
    @endif

    <form method="POST" action="{{ route('accounting.opening-balance.store') }}" @submit="validateForm($event)">
        @csrf

        {{-- Parameter & Filter Card --}}
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-body">
                <div class="form-row form-row-3" style="margin-bottom: 14px;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Tanggal Cut-Off <span style="color:var(--danger);">*</span></label>
                        <input type="date" name="cut_off_date" x-model="cutOffDate" class="form-control" style="height:40px;" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Keterangan Jurnal</label>
                        <input type="text" name="notes" x-model="notes" placeholder="Saldo Awal Neraca..." class="form-control" style="height:40px;">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Cari Akun</label>
                        <input type="text" x-model="searchQuery" placeholder="Ketik kode / nama akun..." class="form-control" style="height:40px;">
                    </div>
                </div>

                <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; padding-top:12px; border-top:1px solid var(--border);">
                    <div style="display:flex; flex-wrap:wrap; gap:6px;">
                        <button type="button" @click="selectedCategory = 'all'"
                                class="btn btn-sm"
                                :class="selectedCategory === 'all' ? 'btn-primary' : 'btn-secondary'">
                            Semua ({{ $accounts->count() }})
                        </button>
                        <button type="button" @click="selectedCategory = 'asset'"
                                class="btn btn-sm"
                                :class="selectedCategory === 'asset' ? 'btn-primary' : 'btn-secondary'">
                            Aset ({{ $accounts->where('type', 'asset')->count() }})
                        </button>
                        <button type="button" @click="selectedCategory = 'liability'"
                                class="btn btn-sm"
                                :class="selectedCategory === 'liability' ? 'btn-primary' : 'btn-secondary'">
                            Kewajiban ({{ $accounts->where('type', 'liability')->count() }})
                        </button>
                        <button type="button" @click="selectedCategory = 'equity'"
                                class="btn btn-sm"
                                :class="selectedCategory === 'equity' ? 'btn-primary' : 'btn-secondary'">
                            Ekuitas ({{ $accounts->where('type', 'equity')->count() }})
                        </button>
                    </div>
                    <span style="font-size:12px; color:var(--text-secondary);">
                        Normal: <strong>Debit</strong> (Aset) · <strong>Kredit</strong> (Kewajiban & Ekuitas)
                    </span>
                </div>
            </div>
        </div>

        {{-- Tabel Input Akun --}}
        <div class="card">
            <div class="table-responsive">
                <table class="erp-table">
                    <thead>
                        <tr>
                            <th style="width: 130px;">Kode</th>
                            <th>Nama Akun</th>
                            <th style="width: 120px; text-align:center;">Normal</th>
                            <th style="width: 220px; text-align:right;">Debit (Rp)</th>
                            <th style="width: 220px; text-align:right;">Kredit (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $currentGroup = ''; @endphp
                        @foreach($accounts as $acc)
                            @php
                                $groupTitle = match($acc->type) {
                                    'asset' => 'ASET',
                                    'liability' => 'KEWAJIBAN',
                                    'equity' => 'EKUITAS & MODAL',
                                    default => strtoupper($acc->type)
                                };

                                $lineDebit = (float) old("lines.{$loop->index}.debit", $existingLines[$acc->id]['debit'] ?? 0);
                                $lineCredit = (float) old("lines.{$loop->index}.credit", $existingLines[$acc->id]['credit'] ?? 0);
                                $fmtDebit = $lineDebit > 0 ? number_format($lineDebit, 0, ',', '.') : '';
                                $fmtCredit = $lineCredit > 0 ? number_format($lineCredit, 0, ',', '.') : '';
                                $isOwnerCapital = ($acc->code === '3-1100');
                            @endphp

                            @if($currentGroup !== $groupTitle)
                                @php $currentGroup = $groupTitle; @endphp
                                <tr style="background:#f8fafc;"
                                    x-show="(selectedCategory === 'all' || selectedCategory === '{{ $acc->type }}') && !searchQuery">
                                    <td colspan="5" style="font-weight:700; font-size:11.5px; color:var(--text-secondary); letter-spacing:0.04em;">
                                        {{ $groupTitle }}
                                    </td>
                                </tr>
                            @endif

                            <tr id="account-row-{{ $acc->code }}"
                                x-show="(selectedCategory === 'all' || selectedCategory === '{{ $acc->type }}') && ('{{ strtolower($acc->code . ' ' . $acc->name) }}'.includes(searchQuery.toLowerCase()))">
                                <td style="font-family:monospace; font-weight:600; color:var(--primary);">
                                    {{ $acc->code }}
                                    <input type="hidden" name="lines[{{ $loop->index }}][account_id]" value="{{ $acc->id }}">
                                </td>
                                <td>
                                    <span style="font-weight:600; color:var(--text-primary);">{{ $acc->name }}</span>
                                    @if($isOwnerCapital)
                                        <span class="badge badge-done" style="font-size:10px; margin-left:6px;">Penyeimbang</span>
                                    @endif
                                </td>
                                <td style="text-align:center;">
                                    <span class="badge {{ $acc->normal_balance === 'debit' ? 'badge-confirmed' : 'badge-pending' }}">
                                        {{ strtoupper($acc->normal_balance) }}
                                    </span>
                                </td>
                                <td style="text-align:right;">
                                    <input type="text"
                                           inputmode="numeric"
                                           name="lines[{{ $loop->index }}][debit]"
                                           value="{{ $fmtDebit }}"
                                           @input="formatInput($event); calculateTotals()"
                                           placeholder="0"
                                           class="form-control form-control-sm text-right input-debit {{ $isOwnerCapital ? 'input-modal-debit' : '' }}"
                                           style="font-family:monospace; font-weight:600; height:36px;">
                                </td>
                                <td style="text-align:right;">
                                    <input type="text"
                                           inputmode="numeric"
                                           name="lines[{{ $loop->index }}][credit]"
                                           value="{{ $fmtCredit }}"
                                           @input="formatInput($event); calculateTotals()"
                                           placeholder="0"
                                           class="form-control form-control-sm text-right input-credit {{ $isOwnerCapital ? 'input-modal-credit' : '' }}"
                                           style="font-family:monospace; font-weight:600; height:36px;">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Footer Summary & Action Buttons (Tunggal di Bawah) --}}
            <div style="padding:16px 20px; background:#f8fafc; border-top:1px solid var(--border); display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:14px;">
                <div style="display:flex; flex-wrap:wrap; align-items:center; gap:16px; font-size:13.5px;">
                    <div>
                        <span style="color:var(--text-secondary);">Total Debit:</span>
                        <strong style="font-family:monospace; margin-left:4px;" x-text="formatRupiah(totalDebit)"></strong>
                    </div>
                    <div>
                        <span style="color:var(--text-secondary);">Total Kredit:</span>
                        <strong style="font-family:monospace; margin-left:4px;" x-text="formatRupiah(totalCredit)"></strong>
                    </div>
                    <div>
                        <template x-if="isBalanced">
                            <span class="badge badge-done"><i class="fa-solid fa-circle-check" style="margin-right:4px;"></i> SEIMBANG</span>
                        </template>
                        <template x-if="!isBalanced">
                            <span class="badge badge-cancelled">SELISIH: <span x-text="formatRupiah(diff)"></span></span>
                        </template>
                    </div>
                </div>

                <div style="display:flex; align-items:center; gap:8px;">
                    <button type="button" @click="autoBalanceToModal()" class="btn btn-secondary">
                        <i class="fa-solid fa-wand-magic-sparkles"></i> Auto-Balance ke Modal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan & Posting Saldo Awal
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function openingBalanceForm() {
    return {
        cutOffDate: '{{ $cutOffDate }}',
        notes: @json($notes ?? ''),
        searchQuery: '',
        selectedCategory: 'all',
        totalDebit: 0,
        totalCredit: 0,

        get diff() {
            return Math.abs(this.totalDebit - this.totalCredit);
        },

        get isBalanced() {
            return this.diff < 0.01 && (this.totalDebit > 0 || this.totalCredit > 0);
        },

        parseNominal(val) {
            if (val === null || val === undefined || val === '') return 0;
            const digits = String(val).replace(/[^0-9]/g, '');
            return digits ? parseInt(digits, 10) : 0;
        },

        formatThousands(num) {
            if (!num || num <= 0) return '';
            return new Intl.NumberFormat('id-ID').format(Math.round(num));
        },

        formatInput(e) {
            const num = this.parseNominal(e.target.value);
            e.target.value = num > 0 ? this.formatThousands(num) : '';
        },

        formatRupiah(num) {
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(num || 0);
        },

        calculateTotals() {
            let debits = 0;
            let credits = 0;
            document.querySelectorAll('.input-debit').forEach(input => {
                debits += this.parseNominal(input.value);
            });
            document.querySelectorAll('.input-credit').forEach(input => {
                credits += this.parseNominal(input.value);
            });
            this.totalDebit = debits;
            this.totalCredit = credits;
        },

        autoBalanceToModal() {
            let modalCreditInput = document.querySelector('.input-modal-credit');
            let modalDebitInput = document.querySelector('.input-modal-debit');
            if (!modalCreditInput || !modalDebitInput) return;

            modalCreditInput.value = '';
            modalDebitInput.value = '';
            this.calculateTotals();

            if (this.totalDebit > this.totalCredit) {
                let needed = this.totalDebit - this.totalCredit;
                modalCreditInput.value = this.formatThousands(needed);
            } else if (this.totalCredit > this.totalDebit) {
                let needed = this.totalCredit - this.totalDebit;
                modalDebitInput.value = this.formatThousands(needed);
            }
            this.calculateTotals();

            let modalRow = document.getElementById('account-row-3-1100');
            if (modalRow) {
                modalRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        },

        validateForm(e) {
            if (this.totalDebit <= 0 && this.totalCredit <= 0) {
                alert('Saldo awal belum diisi atau total debit dan kredit masih 0.');
                e.preventDefault();
                return false;
            }
            if (!this.isBalanced) {
                alert('Saldo awal tidak balance! Selisih: ' + this.formatRupiah(this.diff) + '. Pastikan Total Debit sama dengan Total Kredit.');
                e.preventDefault();
                return false;
            }
            return true;
        },

        init() {
            this.calculateTotals();
        }
    };
}
</script>
@endpush
