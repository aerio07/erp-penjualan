@extends('layouts.app')
@section('title', 'Buat Kredit Note')
@section('page-title', 'Buat Kredit Note')

@section('content')
<div class="animate-in" x-data="creditNoteForm()">
    <x-page-header title="Buat Kredit Note" subtitle="Catat penyesuaian penambahan saldo faktur pelanggan (AR) atau supplier (AP)" :back-url="route('accounting.credit-notes.index')" />

    @if($errors->any())
    <div class="alert alert-danger" style="margin-bottom:20px;">
        <strong><i class="fa-solid fa-triangle-exclamation"></i> Terdapat kesalahan input:</strong>
        <ul style="margin:8px 0 0 16px; padding:0;">
            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
    @endif

    <form method="POST" action="{{ route('accounting.credit-notes.store') }}" id="cn-form"
          @keydown.enter="if ($event.target.tagName === 'INPUT') { $event.preventDefault(); $event.target.blur(); }"
          @submit="beforeSubmit($event)">
        @csrf

        {{-- Card Informasi Header --}}
        <div class="card" style="margin-bottom:20px;">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                <h3>Informasi Kredit Note</h3>
                <span class="badge badge-secondary">Draft</span>
            </div>
            <div class="card-body">
                <div class="form-row form-row-2" style="gap:16px 24px; margin-bottom:0;">
                    {{-- Baris 1 Kiri: No. Kredit Note --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">No. Kredit Note</label>
                        <input type="text" class="form-control" value="{{ $nextCnNumber }}" readonly style="background:#f8fafc; font-family:monospace; font-weight:700; color:var(--primary); height:42px;">
                    </div>

                    {{-- Baris 1 Kanan: Tanggal Transaksi --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">
                            Tanggal Transaksi <span style="color:#ef4444; font-weight:700;">*</span>
                        </label>
                        <input type="date" name="cn_date" class="form-control @error('cn_date') is-invalid @enderror"
                               value="{{ old('cn_date', date('Y-m-d')) }}" required style="height:42px;">
                        @error('cn_date')
                            <div style="color:#ef4444; font-size:12px; margin-top:4px; font-weight:500;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                    </div>

                    {{-- Baris 2 Kiri: Tipe Kredit Note --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">
                            Tipe Kredit Note <span style="color:#ef4444; font-weight:700;">*</span>
                        </label>
                        <select name="cn_type" x-model="cnType" @change="onTypeChange()"
                                class="form-control @error('cn_type') is-invalid @enderror" required style="font-weight:600; height:42px;">
                            <option value="AR">AR (Piutang Customer)</option>
                            <option value="AP">AP (Hutang Supplier / Vendor)</option>
                        </select>
                        @error('cn_type')
                            <div style="color:#ef4444; font-size:12px; margin-top:4px; font-weight:500;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                    </div>

                    {{-- Baris 2 Kanan: Customer / Supplier --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">
                            <span x-text="cnType === 'AR' ? 'Customer' : 'Supplier'">Customer</span>
                            <span style="color:#ef4444; font-weight:700;">*</span>
                        </label>
                        
                        {{-- Customer Selector jika AR --}}
                        <div x-show="cnType === 'AR'">
                            <select name="customer_id" x-model="selectedCustomerId" @change="onPartnerChange()"
                                    class="form-control @error('customer_id') is-invalid @enderror" style="height:42px;">
                                <option value="">-- Pilih Customer --</option>
                                @foreach($customers as $cust)
                                    <option value="{{ $cust->id }}" {{ old('customer_id') == $cust->id ? 'selected' : '' }}>{{ $cust->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Supplier Selector jika AP --}}
                        <div x-show="cnType === 'AP'" style="display:none;">
                            <select name="supplier_id" x-model="selectedSupplierId" @change="onPartnerChange()"
                                    class="form-control @error('supplier_id') is-invalid @enderror" style="height:42px;">
                                <option value="">-- Pilih Supplier --</option>
                                @foreach($suppliers as $sup)
                                    <option value="{{ $sup->id }}" {{ old('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        @error('customer_id')
                            <div x-show="cnType === 'AR'" style="color:#ef4444; font-size:12px; margin-top:4px; font-weight:500;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                        @error('supplier_id')
                            <div x-show="cnType === 'AP'" style="color:#ef4444; font-size:12px; margin-top:4px; font-weight:500;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                    </div>

                    {{-- Baris 3 Kiri: Keterangan --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Keterangan</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Contoh: Penambahan selisih harga / revisi faktur" style="resize:vertical;">{{ old('notes') }}</textarea>
                    </div>

                    {{-- Baris 3 Kanan: Total Penambahan (CN) --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Total Penambahan (CN)</label>
                        <input type="text" :value="'Rp ' + formatAmount(totalAmount)" readonly tabindex="-1" class="form-control"
                               style="background:#f8fafc; font-weight:600; color:#1e293b; font-size:14px; text-align:right; height:42px; pointer-events:none; user-select:none; cursor:default;">
                        <input type="hidden" name="total_amount" :value="totalAmount">
                    </div>
                </div>
            </div>
        </div>

        {{-- Detail Faktur --}}
        <div class="card" style="padding: 0 !important; overflow: hidden; margin-bottom: 24px;">
            <div class="card-header" style="padding: 12px 20px; margin: 0; border-bottom: 1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">
                <h3 style="font-size:15px; font-weight:700; margin:0; color:#0e1b35;">Detail Faktur</h3>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span style="font-size: 12px; color: #64748b;">
                        Faktur Dipilih: <strong style="color: #03193c;" x-text="selectedInvoices.length"></strong>
                    </span>
                    <button type="button" class="btn btn-primary btn-sm" @click="openInvoiceModal()"
                            style="font-size: 12px; padding: 6px 14px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fa-solid fa-plus" style="font-size: 11px;"></i>
                        Tambah Faktur dari List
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
                            <th style="min-width: 170px; text-align: right; white-space: nowrap;">Nilai CN <span style="color: #ef4444; font-weight:700;">*</span></th>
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
                                    <input type="hidden" :name="`invoices[${idx}][cn_amount]`" :value="inv.cn_amount">
                                    <input type="text"
                                           x-model="inv.formatted_cn_amount"
                                           @focus="$event.target.select()"
                                           @input="formatCnInput($event, inv)"
                                           @blur="onCnBlur($event, inv)"
                                           @keydown.enter.prevent="$event.target.blur()"
                                           class="form-control"
                                           placeholder="0"
                                           style="text-align: right; font-weight: 700; color: #03193c; height: 35px; border-radius: 6px;" required>
                                </td>
                                <td style="text-align: right; font-weight: 700; color: #03193c;">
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
                                    <span style="font-size: 12px; color: #94a3b8;">Klik tombol <strong>"Tambah Faktur dari List"</strong> di atas untuk memilih faktur yang akan diproses.</span>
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
            :back-url="route('accounting.credit-notes.index')" 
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
                    <div style="font-size:12px; color:var(--text-secondary); margin-top:2px;">Centang faktur yang akan ditambahkan penyesuaian Kredit Note</div>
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
                                    <td style="text-align: right; font-weight: 700; color: #03193c;">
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
function creditNoteForm() {
    return {
        cnType: 'AR',
        selectedSupplierId: '{{ old('supplier_id', '') }}',
        selectedCustomerId: '{{ old('customer_id', '') }}',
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
            const partnerId = this.cnType === 'AP' ? this.selectedSupplierId : this.selectedCustomerId;
            if (!partnerId) {
                alert('Silakan pilih ' + (this.cnType === 'AP' ? 'Supplier' : 'Customer') + ' terlebih dahulu.');
                return;
            }

            this.showInvoiceModal = true;
            this.loadingInvoices = true;
            this.modalSearchQuery = '';
            this.modalSelectedIds = this.selectedInvoices.map(i => i.id);

            fetch(`{{ route('accounting.credit-notes.invoices') }}?type=${this.cnType}&partner_id=${partnerId}`)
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
                        const defaultCnAmt = 0;
                        nextList.push({
                            id: inv.id,
                            invoice_number: inv.invoice_number,
                            sj_number: inv.sj_number,
                            invoice_date: inv.invoice_date,
                            invoice_date_formatted: inv.invoice_date_formatted,
                            remaining_amount: parseFloat(inv.remaining_amount) || 0,
                            paid_amount: parseFloat(inv.paid_amount) || 0,
                            cn_amount: defaultCnAmt,
                            formatted_cn_amount: '0',
                            balance_amount: parseFloat(inv.remaining_amount) || 0,
                        });
                    }
                }
            });

            this.selectedInvoices = nextList;
            this.showInvoiceModal = false;
            this.recalcTotals();
        },

        formatCnInput(event, inv) {
            const input = event.target;
            const originalValue = input.value || '';
            const originalCursor = input.selectionEnd || 0;
            const digitsBeforeCursor = originalValue.slice(0, originalCursor).replace(/\D/g, '').length;

            const raw = originalValue.replace(/\D/g, '');
            if (!raw) {
                inv.cn_amount = 0;
                inv.formatted_cn_amount = '';
                this.onInvoiceAmountChange(inv);
                return;
            }

            let num = parseInt(raw, 10) || 0;
            if (num < 0) num = 0;

            inv.cn_amount = num;
            const formatted = this.formatAmount(num);
            inv.formatted_cn_amount = formatted;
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

        onCnBlur(event, inv) {
            if (!inv.formatted_cn_amount || inv.formatted_cn_amount.trim() === '') {
                inv.cn_amount = 0;
                inv.formatted_cn_amount = this.formatAmount(0);
                this.onInvoiceAmountChange(inv);
            }
        },

        onInvoiceAmountChange(inv) {
            if (inv.cn_amount < 0) {
                inv.cn_amount = 0;
                inv.formatted_cn_amount = this.formatAmount(0);
            }
            // Sisa akhir bertambah sesuai permintaan user
            inv.balance_amount = (parseFloat(inv.remaining_amount) || 0) + (parseFloat(inv.cn_amount) || 0);
            this.recalcTotals();
        },

        removeInvoice(idx) {
            this.selectedInvoices.splice(idx, 1);
            this.recalcTotals();
        },

        recalcTotals() {
            this.totalAmount = this.selectedInvoices.reduce((sum, i) => sum + (parseFloat(i.cn_amount) || 0), 0);
        },

        formatAmount(val) {
            const num = parseFloat(val) || 0;
            return new Intl.NumberFormat('id-ID').format(Math.round(num));
        },

        beforeSubmit(event) {
            const partnerId = this.cnType === 'AP' ? this.selectedSupplierId : this.selectedCustomerId;
            if (!partnerId) {
                event.preventDefault();
                alert('Silakan pilih ' + (this.cnType === 'AP' ? 'Supplier' : 'Customer') + ' terlebih dahulu.');
                return;
            }

            if (this.selectedInvoices.length === 0) {
                event.preventDefault();
                alert('Silakan pilih minimal 1 faktur yang akan diproses.');
                return;
            }

            const hasZero = this.selectedInvoices.some(i => (parseFloat(i.cn_amount) || 0) <= 0);
            if (hasZero) {
                event.preventDefault();
                alert('Nilai CN untuk semua faktur yang dipilih harus lebih besar dari 0.');
                return;
            }
        }
    };
}
</script>
@endpush
@endsection
