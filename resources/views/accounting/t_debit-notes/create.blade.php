@extends('layouts.app')
@section('title', 'Buat Debet Note')
@section('page-title', 'Buat Debet Note')

@section('content')
<div class="animate-in" x-data="debitNoteForm()">
    <x-page-header title="Buat Debet Note" subtitle="Catat penyesuaian potongan hutang supplier (AP) atau piutang pelanggan (AR)" :back-url="route('accounting.debit-notes.index')" />

    @if($errors->any())
    <div class="alert alert-danger" style="margin-bottom:20px;">
        <strong><i class="fa-solid fa-triangle-exclamation"></i> Terdapat kesalahan input:</strong>
        <ul style="margin:8px 0 0 16px; padding:0;">
            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
    @endif

    <form method="POST" action="{{ route('accounting.debit-notes.store') }}" id="dn-form"
          @keydown.enter="if ($event.target.tagName === 'INPUT') { $event.preventDefault(); $event.target.blur(); }"
          @submit="beforeSubmit($event)">
        @csrf

        {{-- Card Informasi Header --}}
        <div class="card" style="margin-bottom:20px;">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                <h3>Informasi Debet Note</h3>
                <span class="badge badge-secondary">Draft</span>
            </div>
            <div class="card-body">
                <div class="form-row form-row-2" style="gap:16px 24px; margin-bottom:0;">
                    {{-- Baris 1 Kiri: No. Debet Note --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">No. Debet Note</label>
                        <input type="text" class="form-control" value="{{ $nextDnNumber }}" readonly style="background:#f8fafc; font-family:monospace; font-weight:700; color:var(--primary); height:42px;">
                    </div>

                    {{-- Baris 1 Kanan: Tanggal Transaksi --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Tanggal Transaksi <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="date" name="dn_date" class="form-control @error('dn_date') is-invalid @enderror" value="{{ old('dn_date', date('Y-m-d')) }}" required style="height:42px;">
                        @error('dn_date')
                            <div style="color:#ef4444; font-size:12px; margin-top:4px; font-weight:500;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                    </div>

                    {{-- Baris 2 Kiri: Tipe Debet Note --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Tipe Debet Note <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <select name="dn_type" x-model="dnType" @change="onTypeChange()" class="form-control @error('dn_type') is-invalid @enderror" required style="font-weight:600; height:42px;">
                            <option value="AP">AP (Potong Hutang Vendor)</option>
                            <option value="AR">AR (Tambah Piutang Customer)</option>
                        </select>
                        @error('dn_type')
                            <div style="color:#ef4444; font-size:12px; margin-top:4px; font-weight:500;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                    </div>

                    {{-- Baris 2 Kanan: Supplier / Customer --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">
                            <span x-text="dnType === 'AP' ? 'Supplier' : 'Customer'">Supplier</span>
                            <span style="color:#ef4444; font-weight:700;">*</span>
                        </label>
                        
                        {{-- Supplier Selector jika AP --}}
                        <div x-show="dnType === 'AP'">
                            <select name="supplier_id" x-model="selectedSupplierId" @change="onPartnerChange()" class="form-control @error('supplier_id') is-invalid @enderror" style="height:42px;">
                                <option value="">-- Pilih Supplier --</option>
                                @foreach($suppliers as $sup)
                                    <option value="{{ $sup->id }}" {{ old('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Customer Selector jika AR --}}
                        <div x-show="dnType === 'AR'" style="display:none;">
                            <select name="customer_id" x-model="selectedCustomerId" @change="onPartnerChange()" class="form-control @error('customer_id') is-invalid @enderror" style="height:42px;">
                                <option value="">-- Pilih Customer --</option>
                                @foreach($customers as $cust)
                                    <option value="{{ $cust->id }}" {{ old('customer_id') == $cust->id ? 'selected' : '' }}>{{ $cust->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        @error('supplier_id')
                            <div x-show="dnType === 'AP'" style="color:#ef4444; font-size:12px; margin-top:4px; font-weight:500;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                        @error('customer_id')
                            <div x-show="dnType === 'AR'" style="color:#ef4444; font-size:12px; margin-top:4px; font-weight:500;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                    </div>

                    {{-- Baris 3 Kiri: Keterangan --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Keterangan</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Contoh: Potong selisih 2% biaya kirim" style="resize:vertical;">{{ old('notes') }}</textarea>
                    </div>

                    {{-- Baris 3 Kanan: Total Potongan / Penambahan (DN) --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label" x-text="dnType === 'AP' ? 'Total Potongan (DN)' : 'Total Penambahan (DN)'">Total Potongan (DN)</label>
                        <input type="text" :value="'Rp ' + formatAmount(totalAmount)" readonly tabindex="-1" class="form-control"
                               style="background:#f8fafc; font-weight:600; color:#1e293b; font-size:14px; text-align:right; height:42px; pointer-events:none; user-select:none; cursor:default;">
                        <input type="hidden" name="total_amount" :value="totalAmount">
                    </div>
                </div>
            </div>
        </div>

        {{-- Detail Debet Note (Tabel Faktur) --}}
        <div class="card" style="padding: 0 !important; overflow: hidden; margin-bottom: 24px;">
            <div class="card-header" style="padding: 14px 20px; margin: 0; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h3 style="margin: 0; font-size: 15px; font-weight: 700;">Detail Faktur</h3>
                    <div style="font-size: 12px; color: #64748b; margin-top: 2px;" x-text="dnType === 'AP' ? 'Daftar tagihan vendor yang akan dipotong oleh Debet Note' : 'Daftar piutang customer yang akan disesuaikan (bertambah)'"></div>
                </div>

                <div style="display: flex; align-items: center; gap: 12px;">
                    <span style="font-size: 12.5px; color: #64748b;">
                        Faktur Dipilih: <strong style="color: #03193c;" x-text="selectedInvoices.length"></strong>
                    </span>
                    <button type="button" class="btn btn-primary btn-sm" @click="openInvoiceModal()"
                            style="font-size: 12px; padding: 6px 14px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; border-radius: 6px;">
                        <i class="fa-solid fa-list-check" style="font-size: 11px;"></i>
                        <span>Pilih Faktur dari List</span>
                    </button>
                </div>
            </div>

            <div class="table-responsive" style="margin-bottom: 0; border: none; border-radius: 0; overflow-x: auto;">
                <table class="erp-table" style="width: 100%; min-width: 950px; margin: 0; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th style="width: 50px; text-align: center; white-space: nowrap;">No</th>
                            <th style="min-width: 150px; white-space: nowrap;">No. Invoice</th>
                            <th style="min-width: 130px; white-space: nowrap;">No. SJ / Reff</th>
                            <th style="min-width: 100px; text-align: center; white-space: nowrap;">Tanggal</th>
                            <th style="min-width: 130px; text-align: right; white-space: nowrap;">Sisa Tagihan</th>
                            <th style="min-width: 120px; text-align: right; white-space: nowrap;">Dibayar</th>
                            <th style="min-width: 170px; text-align: right; white-space: nowrap;">
                                <span x-text="dnType === 'AP' ? 'Potongan DN' : 'Penambahan DN'">Potongan DN</span>
                                <span style="color: #ef4444; font-weight:700;">*</span>
                            </th>
                            <th style="min-width: 130px; text-align: right; white-space: nowrap;">Sisa Akhir</th>
                            <th style="width: 60px; text-align: center; white-space: nowrap;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(inv, idx) in selectedInvoices" :key="inv.invoice_number">
                            <tr>
                                <td style="text-align: center; color: #64748b;" x-text="idx + 1"></td>
                                <td style="font-weight: 700; font-family: monospace; color: #03193c;">
                                    <span x-text="inv.invoice_number"></span>
                                    <input type="hidden" :name="`invoices[${idx}][invoice_id]`" :value="inv.id">
                                    <input type="hidden" :name="`invoices[${idx}][invoice_number]`" :value="inv.invoice_number">
                                    <input type="hidden" :name="`invoices[${idx}][delivery_order_number]`" :value="inv.sj_number">
                                    <input type="hidden" :name="`invoices[${idx}][invoice_date]`" :value="inv.invoice_date">
                                </td>
                                <td style="color: #64748b;" x-text="inv.sj_number || '-'"></td>
                                <td style="text-align: center;" x-text="inv.invoice_date_formatted || '-'"></td>
                                <td style="text-align: right; font-weight: 600;">
                                    Rp <span x-text="formatAmount(inv.remaining_amount)"></span>
                                    <input type="hidden" :name="`invoices[${idx}][remaining_amount]`" :value="inv.remaining_amount">
                                </td>
                                <td style="text-align: right; color: #64748b;">
                                    Rp <span x-text="formatAmount(inv.paid_amount)"></span>
                                    <input type="hidden" :name="`invoices[${idx}][paid_amount]`" :value="inv.paid_amount">
                                </td>
                                <td style="text-align: right;">
                                    <input type="hidden" :name="`invoices[${idx}][dn_amount]`" :value="inv.dn_amount">
                                    <input type="text"
                                           x-model="inv.formatted_dn_amount"
                                           @focus="$event.target.select()"
                                           @input="formatDnInput($event, inv)"
                                           @blur="onDnBlur($event, inv)"
                                           @keydown.enter.prevent="$event.target.blur()"
                                           class="form-control"
                                           placeholder="0"
                                           style="text-align: right; font-weight: 700; color: #03193c; height: 35px; border-radius: 6px;" required>
                                </td>
                                <td style="text-align: right; font-weight: 700;" :style="dnType === 'AP' ? 'color:#03193c;' : 'color:#2563eb;'">
                                    Rp <span x-text="formatAmount(inv.balance_amount)"></span>
                                    <input type="hidden" :name="`invoices[${idx}][balance_amount]`" :value="inv.balance_amount">
                                </td>
                                <td style="text-align: center;">
                                    <button type="button" class="btn btn-danger btn-sm btn-icon" @click="removeInvoice(idx)" title="Hapus">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="selectedInvoices.length === 0">
                            <td colspan="9" style="text-align: center; padding: 48px 16px; color: #64748b; background: #ffffff;">
                                <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px;">
                                    <i class="fa-regular fa-file-lines" style="font-size: 32px; color: #94a3b8;"></i>
                                    <span style="font-size: 13.5px; font-weight: 600; color: #334155;">Belum ada faktur yang dipilih</span>
                                    <span style="font-size: 12px; color: #94a3b8;">Klik tombol <strong>"Pilih Faktur dari List"</strong> di atas untuk memilih tagihan.</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            @error('invoices')
                <div style="color:#ef4444; font-size:12px; padding:8px 20px; font-weight:500; background:#fef2f2; border-top:1px solid #fee2e2;">
                    <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                </div>
            @enderror
        </div>

        <x-form-actions 
            :back-url="route('accounting.debit-notes.index')" 
            submit-label="Simpan Draft" 
        />
    </form>

    {{-- Modal List Faktur yang Belum Lunas --}}
    <div x-cloak class="modal-backdrop"
         :style="showInvoiceModal ? 'display:flex; position:fixed; inset:0; background:rgba(15,23,42,0.6); z-index:1000; align-items:center; justify-content:center;' : 'display:none;'">
        <div style="background:#fff; border-radius:10px; width:95%; max-width:900px; box-shadow:0 20px 25px -5px rgba(0,0,0,0.2); overflow:hidden;">
            <div style="padding:16px 20px; border-bottom:1px solid var(--border-color); display:flex; justify-content:space-between; align-items:center; background:#f8fafc;">
                <div>
                    <h3 style="margin:0; font-size:15px; font-weight:700;">Pilih Faktur Belum Lunas</h3>
                    <div style="font-size:12px; color:var(--text-secondary); margin-top:2px;">Centang faktur yang akan disesuaikan oleh Debet Note</div>
                </div>
                <button type="button" @click="showInvoiceModal = false" style="background:transparent; border:none; cursor:pointer; font-size:18px; color:var(--text-secondary);">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            {{-- Search bar --}}
            <div style="padding: 10px 20px; border-bottom: 1px solid #e2e8f0; background: #ffffff;">
                <div style="position: relative;">
                    <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 13px;"></i>
                    <input type="text" x-model="modalSearchQuery" @keydown.enter.prevent placeholder="Cari no. invoice atau no. SJ..."
                           class="form-control" style="padding-left: 36px !important; height: 36px; font-size: 12.5px; border-radius: 8px;">
                </div>
            </div>

            <div style="padding: 16px 20px; max-height: 400px; overflow-y: auto;">
                <div x-show="loadingInvoices" style="text-align:center; padding:30px; color:var(--text-secondary);">
                    <i class="fa-solid fa-spinner fa-spin" style="font-size:24px; margin-bottom:8px; display:block;"></i>
                    Memuat daftar faktur...
                </div>

                <div x-show="!loadingInvoices && availableInvoices.length === 0" style="text-align:center; padding:30px; color:var(--text-secondary);">
                    Tidak ada faktur dengan sisa tagihan untuk partner ini.
                </div>

                <div class="table-responsive" x-show="!loadingInvoices && availableInvoices.length > 0" style="margin-bottom: 0; border: 1px solid #e2e8f0; border-radius: 8px; overflow-x: auto;">
                    <table class="erp-table" style="width: 100%; margin: 0; border-collapse: collapse; font-size: 12.5px;">
                        <thead>
                            <tr>
                                <th style="width: 45px; text-align: center; white-space: nowrap;">Pilih</th>
                                <th style="white-space: nowrap;">No. Invoice</th>
                                <th style="white-space: nowrap;">No. SJ / Reff</th>
                                <th style="text-align: center; white-space: nowrap;">Tanggal</th>
                                <th style="text-align: right; white-space: nowrap;">Sisa Tagihan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="inv in filteredModalInvoices()" :key="inv.id">
                                <tr style="cursor: pointer;" @click="toggleInvoiceSelect(inv)">
                                    <td style="text-align: center;">
                                        <input type="checkbox" :checked="isInvoiceSelected(inv.id)" style="cursor: pointer; width: 16px; height: 16px;">
                                    </td>
                                    <td style="font-family: monospace; font-weight: 700; color: #03193c;" x-text="inv.invoice_number"></td>
                                    <td style="color: #64748b;" x-text="inv.sj_number || '-'"></td>
                                    <td style="text-align: center;" x-text="inv.invoice_date_formatted || '-'"></td>
                                    <td style="text-align: right; font-weight: 700; color: #dc2626;">
                                        Rp <span x-text="formatAmount(inv.remaining_amount)"></span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <div style="padding:12px 20px; border-top:1px solid var(--border-color); display:flex; justify-content:space-between; align-items:center; background:#f8fafc;">
                <span style="font-size:12px; color:var(--text-secondary);">
                    <strong x-text="modalSelectedIds.length"></strong> faktur dipilih
                </span>
                <div style="display:flex; gap:8px;">
                    <button type="button" class="btn btn-secondary btn-sm" @click="showInvoiceModal = false">Batal</button>
                    <button type="button" class="btn btn-primary btn-sm" @click="confirmInvoiceSelection()">Tambahkan ke List</button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function debitNoteForm() {
    return {
        dnType: 'AP',
        selectedSupplierId: '',
        selectedCustomerId: '',
        totalAmount: 0,

        selectedInvoices: [],
        modalSearchQuery: '',

        showInvoiceModal: false,
        loadingInvoices: false,
        availableInvoices: [],
        modalSelectedIds: [],

        onTypeChange() {
            this.selectedInvoices = [];
            this.recalcTotals();
        },

        onPartnerChange() {
            this.selectedInvoices = [];
            this.recalcTotals();
        },

        openInvoiceModal() {
            const partnerId = this.dnType === 'AP' ? this.selectedSupplierId : this.selectedCustomerId;
            if (!partnerId) {
                alert('Silakan pilih ' + (this.dnType === 'AP' ? 'Supplier' : 'Customer') + ' terlebih dahulu.');
                return;
            }

            this.showInvoiceModal = true;
            this.loadingInvoices = true;
            this.modalSearchQuery = '';
            this.modalSelectedIds = this.selectedInvoices.map(i => i.id);

            fetch(`{{ route('accounting.debit-notes.invoices') }}?type=${this.dnType}&partner_id=${partnerId}`)
                .then(r => r.json())
                .then(res => {
                    this.availableInvoices = res.invoices || [];
                    this.loadingInvoices = false;
                })
                .catch(err => {
                    console.error(err);
                    this.loadingInvoices = false;
                });
        },

        filteredModalInvoices() {
            const q = (this.modalSearchQuery || '').toLowerCase().trim();
            if (!q) return this.availableInvoices;
            return this.availableInvoices.filter(inv => {
                return (inv.invoice_number || '').toLowerCase().includes(q)
                    || (inv.sj_number || '').toLowerCase().includes(q);
            });
        },

        isInvoiceSelected(id) {
            return this.modalSelectedIds.includes(id);
        },

        toggleInvoiceSelect(inv) {
            const idx = this.modalSelectedIds.indexOf(inv.id);
            if (idx > -1) {
                this.modalSelectedIds.splice(idx, 1);
            } else {
                this.modalSelectedIds.push(inv.id);
            }
        },

        confirmInvoiceSelection() {
            const existingMap = new Map(this.selectedInvoices.map(i => [i.id, i]));
            const nextList = [];

            this.availableInvoices.forEach(inv => {
                if (this.modalSelectedIds.includes(inv.id)) {
                    if (existingMap.has(inv.id)) {
                        nextList.push(existingMap.get(inv.id));
                    } else {
                        const defaultDnAmt = 0;
                        const balAmt = this.dnType === 'AP' ? inv.remaining_amount : inv.remaining_amount;
                        nextList.push({
                            id: inv.id,
                            invoice_number: inv.invoice_number,
                            sj_number: inv.sj_number,
                            invoice_date: inv.invoice_date,
                            invoice_date_formatted: inv.invoice_date_formatted,
                            remaining_amount: inv.remaining_amount,
                            paid_amount: inv.paid_amount,
                            dn_amount: defaultDnAmt,
                            formatted_dn_amount: '0',
                            balance_amount: balAmt,
                        });
                    }
                }
            });

            this.selectedInvoices = nextList;
            this.showInvoiceModal = false;
            this.recalcTotals();
        },

        formatDnInput(event, inv) {
            const input = event.target;
            const originalValue = input.value || '';
            const originalCursor = input.selectionEnd || 0;
            const digitsBeforeCursor = originalValue.slice(0, originalCursor).replace(/\D/g, '').length;

            const raw = originalValue.replace(/\D/g, '');
            if (!raw) {
                inv.dn_amount = 0;
                inv.formatted_dn_amount = '';
                this.onInvoiceAmountChange(inv);
                return;
            }

            let num = parseInt(raw, 10) || 0;
            if (this.dnType === 'AP' && num > inv.remaining_amount) {
                num = inv.remaining_amount;
            }
            if (num < 0) num = 0;

            inv.dn_amount = num;
            const formatted = this.formatAmount(num);
            inv.formatted_dn_amount = formatted;
            this.onInvoiceAmountChange(inv);

            this.$nextTick(() => {
                let newCursor = 0;
                let digitsSeen = 0;
                for (let i = 0; i < formatted.length; i++) {
                    if (/\d/.test(formatted[i])) {
                        digitsSeen++;
                    }
                    if (digitsSeen >= digitsBeforeCursor) {
                        newCursor = i + 1;
                        break;
                    }
                }
                if (digitsBeforeCursor === 0) newCursor = 0;
                input.setSelectionRange(newCursor, newCursor);
            });
        },

        onDnBlur(event, inv) {
            if (!inv.formatted_dn_amount || inv.formatted_dn_amount.trim() === '') {
                inv.dn_amount = 0;
                inv.formatted_dn_amount = this.formatAmount(0);
                this.onInvoiceAmountChange(inv);
            }
        },

        onInvoiceAmountChange(inv) {
            if (this.dnType === 'AP') {
                if (inv.dn_amount > inv.remaining_amount) {
                    inv.dn_amount = inv.remaining_amount;
                    inv.formatted_dn_amount = this.formatAmount(inv.dn_amount);
                }
                if (inv.dn_amount < 0) {
                    inv.dn_amount = 0;
                    inv.formatted_dn_amount = this.formatAmount(0);
                }
                inv.balance_amount = Math.max(0, inv.remaining_amount - inv.dn_amount);
            } else {
                if (inv.dn_amount < 0) {
                    inv.dn_amount = 0;
                    inv.formatted_dn_amount = this.formatAmount(0);
                }
                inv.balance_amount = Number(inv.remaining_amount) + Number(inv.dn_amount);
            }
            this.recalcTotals();
        },

        removeInvoice(idx) {
            this.selectedInvoices.splice(idx, 1);
            this.recalcTotals();
        },

        recalcTotals() {
            this.totalAmount = this.selectedInvoices.reduce((acc, curr) => acc + (parseFloat(curr.dn_amount) || 0), 0);
        },

        formatAmount(val) {
            return new Intl.NumberFormat('id-ID').format(val || 0);
        },

        beforeSubmit(e) {
            if (this.selectedInvoices.length === 0) {
                e.preventDefault();
                alert('Harap pilih minimal 1 faktur pada tabel detail.');
                return;
            }

            const hasZeroDn = this.selectedInvoices.some(i => (parseFloat(i.dn_amount) || 0) <= 0);
            if (hasZeroDn) {
                e.preventDefault();
                const term = this.dnType === 'AP' ? 'Potongan DN' : 'Penambahan DN';
                alert('Harap masukkan nominal ' + term + ' (lebih besar dari 0) pada faktur yang dipilih.');
                return;
            }
        }
    };
}
</script>
@endpush
@endsection
