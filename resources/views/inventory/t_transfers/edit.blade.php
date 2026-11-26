@extends('layouts.app')
@section('title', 'Edit Transfer - ' . $transfer->transfer_number)
@section('page-title', 'Edit Draft Transfer Gudang')

@section('content')
<div class="animate-in" x-data="trfForm()">
    <x-page-header 
        :title="'Edit Draft Transfer #' . $transfer->transfer_number" 
        subtitle="Perbarui rincian pemindahan persediaan antar gudang (status masih Draft)."
        :back-url="route('inventory.transfers.index')"
    />

    @if($errors->any())
    <div class="alert alert-danger mb-4">
        <i class="fa-solid fa-circle-exclamation"></i>
        <div>
            <strong>Terjadi kesalahan input:</strong>
            <ul style="margin-top:4px; padding-left:18px;">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    <form method="POST" action="{{ route('inventory.transfers.update', $transfer) }}" x-ref="trfForm" novalidate @submit="return validateForm($event)" @change="if($event.target.name) clearError($event.target.name)" @input="if($event.target.name) clearError($event.target.name)">
        @csrf
        @method('PUT')

        <div class="card" style="margin-bottom:20px;">
            <div class="card-header">
                <h3>Lokasi & Tanggal</h3>
                <span class="badge badge-draft"><i class="fa-solid fa-pen"></i> DRAFT</span>
            </div>
            <div class="card-body">
                <div class="form-row form-row-3">
                    <div class="form-group">
                        <label class="form-label">Gudang Asal <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <x-searchable-select 
                            name="from_warehouse_id" 
                            :options="$warehouses" 
                            :value="old('from_warehouse_id', $transfer->from_warehouse_id)" 
                            placeholder="-- Pilih Gudang Asal --" 
                            search-placeholder="Cari nama atau kode gudang..." 
                            on-select="whId => { fromWhId = whId; clearError('from_warehouse_id'); clearError('to_warehouse_id'); }" 
                        />
                        <template x-if="clientErrors.from_warehouse_id">
                            <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <span x-text="clientErrors.from_warehouse_id"></span>
                            </div>
                        </template>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Gudang Tujuan <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <x-searchable-select 
                            name="to_warehouse_id" 
                            :options="$warehouses" 
                            :value="old('to_warehouse_id', $transfer->to_warehouse_id)" 
                            placeholder="-- Pilih Gudang Tujuan --" 
                            search-placeholder="Cari nama atau kode gudang..." 
                            on-select="whId => { toWhId = whId; clearError('to_warehouse_id'); }" 
                        />
                        <template x-if="clientErrors.to_warehouse_id">
                            <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <span x-text="clientErrors.to_warehouse_id"></span>
                            </div>
                        </template>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Tanggal Dokumen <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="date" name="transfer_date" value="{{ old('transfer_date', $transfer->transfer_date ? $transfer->transfer_date->format('Y-m-d') : date('Y-m-d')) }}" class="form-control" :class="{ 'is-invalid': clientErrors.transfer_date }">
                        <template x-if="clientErrors.transfer_date">
                            <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <span x-text="clientErrors.transfer_date"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Catatan</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Catatan atau alasan transfer stok...">{{ old('notes', $transfer->notes) }}</textarea>
                </div>
            </div>
        </div>

        {{-- Items --}}
        <div class="card" style="margin-bottom:20px; overflow: visible;">
            <div class="card-header">
                <div>
                    <h3 style="margin-bottom: 2px;">Daftar Barang Ditransfer</h3>
                    <p style="font-size: 12px; color: var(--text-secondary); margin: 0;">Sesuaikan item dan jumlah yang akan dipindahkan.</p>
                </div>
                <button type="button" class="btn btn-primary btn-sm" @click="addRow()">
                    <i class="fa-solid fa-plus"></i> Tambah Item
                </button>
            </div>
            <div class="table-responsive" style="width: 100%;">
                <table class="erp-table" style="min-width: 800px;">
                    <thead>
                        <tr>
                            <th style="min-width: 320px;">Produk (Kode & Nama) <span style="color:#ef4444; font-weight:700;">*</span></th>
                            <th style="width: 170px; text-align: right;">Stok Tersedia</th>
                            <th style="width: 180px;">Jumlah Transfer (Qty) <span style="color:#ef4444; font-weight:700;">*</span></th>
                            <th style="width: 50px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(row, idx) in rows" :key="idx">
                            <tr>
                                <td style="vertical-align: top !important;">
                                    <div style="position: relative; width: 100%;"
                                         x-data="{
                                             openProd: false,
                                             prodSearch: '',
                                             ddStyle: '',
                                             toggleDropdown() {
                                                 this.openProd = !this.openProd;
                                                 if (this.openProd) {
                                                     const rect = this.$refs.triggerBtn.getBoundingClientRect();
                                                     const spaceBelow = window.innerHeight - rect.bottom;
                                                     const openUp = spaceBelow < 290 && rect.top > spaceBelow;
                                                     const width = Math.max(rect.width, 360);
                                                     if (openUp) {
                                                         this.ddStyle = `position: fixed; bottom: ${window.innerHeight - rect.top + 4}px; left: ${rect.left}px; width: ${width}px; z-index: 9999;`;
                                                     } else {
                                                         this.ddStyle = `position: fixed; top: ${rect.bottom + 4}px; left: ${rect.left}px; width: ${width}px; z-index: 9999;`;
                                                     }
                                                     this.$nextTick(() => this.$refs.prodSearchInput.focus());
                                                 }
                                             }
                                         }"
                                         @click.outside="openProd = false"
                                         @keydown.escape.window="openProd = false"
                                         @resize.window="openProd = false">
                                        <input type="hidden" :name="`items[${idx}][product_id]`" :value="row.product_id">
                                        
                                        <div 
                                            x-ref="triggerBtn"
                                            @click="toggleDropdown()"
                                            class="form-control searchable-select-trigger"
                                            :style="clientErrors['row_product_' + idx] ? 'border-color: #ef4444 !important;' : ''"
                                            style="display: flex !important; flex-wrap: nowrap !important; align-items: center !important; justify-content: space-between !important; cursor: pointer; min-height: 38px !important; height: 38px !important; max-height: 38px !important; background: #fff; padding: 0 0.75rem !important; border-radius: 0.5rem; box-sizing: border-box !important;"
                                        >
                                            <span x-text="products[row.product_id] ? (products[row.product_id].name + ' (' + products[row.product_id].sku + ')') : '-- Cari / Pilih Produk --'"
                                                  :class="!row.product_id ? 'text-slate-400' : 'text-slate-900 font-semibold'"
                                                  style="white-space: nowrap !important; overflow: hidden !important; text-overflow: ellipsis !important; padding-right: 6px; flex: 1 1 auto; min-width: 0;"
                                            ></span>
                                            <i class="fa-solid fa-chevron-down text-slate-400" :style="openProd ? 'transform: rotate(180deg);' : ''" style="font-size: 11px; transition: transform 0.2s; flex-shrink: 0; margin-left: auto;"></i>
                                        </div>

                                        <template x-if="clientErrors['row_product_' + idx]">
                                            <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:5px 8px; font-size:11.5px; margin-top:4px; display:flex; align-items:center; gap:5px;">
                                                <i class="fa-solid fa-circle-exclamation"></i>
                                                <span x-text="clientErrors['row_product_' + idx]"></span>
                                            </div>
                                        </template>

                                        <div 
                                            x-show="openProd" 
                                            x-transition:enter="transition ease-out duration-150"
                                            x-transition:enter-start="opacity-0 translate-y-1"
                                            x-transition:enter-end="opacity-100 translate-y-0"
                                            x-transition:leave="transition ease-in duration-100"
                                            x-transition:leave-start="opacity-100 translate-y-0"
                                            x-transition:leave-end="opacity-0 translate-y-1"
                                            :style="ddStyle + ' background: #fff; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.15); border: 1px solid #e2e8f0; max-height: 280px; display: flex; flex-direction: column; overflow: hidden;'"
                                            x-cloak
                                        >
                                            <div style="padding: 6px 8px; border-bottom: 1px solid #f1f5f9; background: #f8fafc; position: relative;">
                                                <div style="position: relative; display: flex; align-items: center;">
                                                    <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #64748b; font-size: 12px; pointer-events: none; z-index: 2;"></i>
                                                    <input 
                                                        type="text" 
                                                        x-ref="prodSearchInput"
                                                        x-model="prodSearch" 
                                                        placeholder="Ketik Kode Item atau Nama Produk..." 
                                                        class="form-control searchable-select-search-input" 
                                                        style="width: 100% !important; padding-left: 30px !important; padding-right: 24px !important; font-size: 12.5px !important; height: 34px !important; border-radius: 6px !important;"
                                                        @click.stop
                                                    >
                                                    <template x-if="prodSearch">
                                                        <button 
                                                            type="button" 
                                                            @click="prodSearch = ''; $refs.prodSearchInput.focus()"
                                                            style="position: absolute; right: 6px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #94a3b8; cursor: pointer; padding: 2px 4px; font-size: 11px; z-index: 2;"
                                                        >
                                                            <i class="fa-solid fa-circle-xmark"></i>
                                                        </button>
                                                    </template>
                                                </div>
                                            </div>
                                            <div style="overflow-y: auto; max-height: 220px;">
                                                <template x-for="p in getFilteredProducts(prodSearch)" :key="p.id">
                                                    <div 
                                                        @click="row.product_id = p.id; clearError('row_product_' + idx); clearError('row_qty_' + idx); openProd = false; prodSearch = '';"
                                                        :class="{ 'bg-blue-50 font-semibold text-blue-700': String(row.product_id) === String(p.id) }"
                                                        style="padding: 8px 10px; cursor: pointer; font-size: 13px; border-bottom: 1px solid #f8fafc;"
                                                        onmouseover="this.style.backgroundColor='#f1f5f9'"
                                                        onmouseout="if(String(row.product_id) !== String(p.id)) this.style.backgroundColor='transparent'"
                                                    >
                                                        <span x-text="p.name + ' (' + p.sku + ')'"></span>
                                                    </div>
                                                </template>
                                                <div x-show="getFilteredProducts(prodSearch).length === 0" style="padding: 16px; text-align: center; color: #94a3b8; font-size: 12.5px;">
                                                    Tidak ada produk yang cocok
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td style="text-align: right; vertical-align: top !important;">
                                    <div style="height: 38px; display: flex; align-items: center; justify-content: flex-end;">
                                        <span style="font-weight: 600; color: var(--text-primary);" x-text="row.product_id ? (getAvailableStock(row.product_id) > 0 ? getAvailableStock(row.product_id) + ' ' + (products[row.product_id]?.unit || 'pcs') : '0') : '0'"></span>
                                    </div>
                                </td>
                                <td style="vertical-align: top !important;">
                                    <div style="position: relative;">
                                        <input 
                                            type="number" 
                                            :name="`items[${idx}][qty]`" 
                                            x-model.number="row.qty" 
                                            @input="clearError('row_qty_' + idx)"
                                            class="form-control" 
                                            :class="{ 'is-invalid': clientErrors['row_qty_' + idx] }"
                                            min="1" 
                                            :max="fromWhId && row.product_id ? getAvailableStock(row.product_id) : null"
                                            :style="fromWhId && row.product_id && row.qty > getAvailableStock(row.product_id) ? 'border-color: #ef4444; background: #fff5f5;' : ''"
                                        >
                                        <template x-if="fromWhId && row.product_id && row.qty > getAvailableStock(row.product_id)">
                                            <div style="font-size: 11px; color: #dc2626; margin-top: 3px; font-weight: 500;">
                                                <i class="fa-solid fa-triangle-exclamation"></i> Melebihi stok tersedia!
                                            </div>
                                        </template>
                                        <template x-if="clientErrors['row_qty_' + idx] && !(fromWhId && row.product_id && row.qty > getAvailableStock(row.product_id))">
                                            <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:4px 8px; font-size:11.5px; margin-top:4px; display:flex; align-items:center; gap:5px;">
                                                <i class="fa-solid fa-circle-exclamation"></i>
                                                <span x-text="clientErrors['row_qty_' + idx]"></span>
                                            </div>
                                        </template>
                                    </div>
                                </td>
                                <td style="text-align: center; vertical-align: top !important;">
                                    <div style="height: 38px; display: flex; align-items: center; justify-content: center;">
                                        <button type="button" class="btn btn-danger btn-sm btn-icon" @click="removeRow(idx)" x-show="rows.length > 1" title="Hapus Baris">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <x-form-actions 
            :back-url="route('inventory.transfers.index')" 
            submit-label="Simpan Perubahan Transfer" 
        />
    </form>
</div>
@endsection

@push('scripts')
<script>
const products = @json($products->keyBy('id'));
const stockMatrix = @json($stockMatrix ?? []);
const initialItems = @json(old('items', $transfer->items->map(function($i) {
    return [
        'product_id' => $i->product_id,
        'qty' => $i->qty
    ];
})));

function trfForm() {
    return {
        fromWhId: '{{ old('from_warehouse_id', $transfer->from_warehouse_id) }}',
        toWhId: '{{ old('to_warehouse_id', $transfer->to_warehouse_id) }}',
        rows: initialItems.length ? initialItems.map(i => ({ product_id: i.product_id || '', qty: i.qty ? Number(i.qty) : 1 })) : [{ product_id: '', qty: 1 }],
        clientErrors: {},

        clearError(key) {
            if (this.clientErrors[key]) {
                const copy = { ...this.clientErrors };
                delete copy[key];
                this.clientErrors = copy;
            }
        },

        addRow() { 
            this.rows.push({ product_id: '', qty: 1 }); 
        },
        removeRow(idx) { 
            if (this.rows.length > 1) {
                this.rows.splice(idx, 1);
                const copy = { ...this.clientErrors };
                Object.keys(copy).forEach((k) => {
                    if (k.startsWith('row_')) delete copy[k];
                });
                this.clientErrors = copy;
            }
        },
        getAvailableStock(productId) {
            if (!productId || !this.fromWhId) return 0;
            if (stockMatrix[productId] && stockMatrix[productId][this.fromWhId] !== undefined) {
                return Number(stockMatrix[productId][this.fromWhId]);
            }
            return 0;
        },
        getFilteredProducts(search) {
            const query = (search || '').toLowerCase().trim();
            const list = Object.values(products);
            if (!query) return list;
            return list.filter(p => {
                return (p.name && p.name.toLowerCase().includes(query)) || 
                       (p.sku && p.sku.toLowerCase().includes(query));
            });
        },
        validateForm(e) {
            const errors = {};
            const form = this.$refs.trfForm;
            const transferDate = form?.querySelector("[name='transfer_date']")?.value?.trim() || '';

            if (!this.fromWhId) {
                errors.from_warehouse_id = 'Gudang asal wajib dipilih.';
            }
            if (!this.toWhId) {
                errors.to_warehouse_id = 'Gudang tujuan wajib dipilih.';
            } else if (this.fromWhId && this.fromWhId === this.toWhId) {
                errors.to_warehouse_id = 'Gudang asal dan gudang tujuan tidak boleh sama.';
            }
            if (!transferDate) {
                errors.transfer_date = 'Tanggal dokumen wajib diisi.';
            }

            this.rows.forEach((r, idx) => {
                if (!r.product_id) {
                    errors['row_product_' + idx] = 'Produk wajib dipilih.';
                }
                if (!r.qty || Number(r.qty) < 1) {
                    errors['row_qty_' + idx] = 'Qty minimal 1.';
                } else if (r.product_id && this.fromWhId) {
                    const avail = this.getAvailableStock(r.product_id);
                    if (Number(r.qty) > avail) {
                        errors['row_qty_' + idx] = `Melebihi stok tersedia (${avail}).`;
                    }
                }
            });

            this.clientErrors = errors;
            if (Object.keys(errors).length > 0) {
                e.preventDefault();
                return false;
            }
            return true;
        }
    }
}
</script>
@endpush
