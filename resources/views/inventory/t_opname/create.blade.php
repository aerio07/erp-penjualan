@extends('layouts.app')
@section('title', 'Buat Stock Adjustment')
@section('page-title', 'Buat Stock Adjustment')

@section('content')
<div class="animate-in">
    <x-page-header
        title="Buat Stock Adjustment"
        subtitle="Penyesuaian selisih fisik persediaan produk per gudang & jurnal ke Akun Stock Adjustment"
        :back-url="route('inventory.opname.index')"
    />

    <div class="card" style="margin-bottom:20px;">
        <div class="card-header"><h3>Pilih Gudang</h3></div>
        <div class="card-body">
            @can('inventory.opname.create')
            <form method="GET" action="{{ route('inventory.opname.create') }}" style="display:flex; gap:12px; align-items:flex-end;">
                <div style="flex:1; max-width:340px;">
                    <label class="form-label">Gudang yang Di-adjust <span style="color:#ef4444; font-weight:700;">*</span></label>
                    <x-searchable-select
                        name="warehouse_id"
                        :options="$warehouses"
                        :value="$selectedWarehouseId"
                        placeholder="-- Pilih Gudang --"
                        search-placeholder="Cari nama atau kode gudang..."
                        on-select="whId => { if(whId) { $refs.hiddenInput.closest('form').submit(); } }"
                    />
                </div>
            </form>
            @endcan
        </div>
    </div>

    @if($selectedWarehouseId)
    @can('inventory.opname.create')
    @php
        $productOptions = $products->map(fn ($p) => [
            'id' => $p->id,
            'sku' => $p->sku,
            'name' => $p->name,
            'unit' => $p->unit ?? '-',
            'system_qty' => (int) $p->system_qty,
        ])->values();

        $oldItems = old('items', []);
    @endphp

    <form method="POST" action="{{ route('inventory.opname.store') }}" id="opnameForm" x-data="stockAdjustmentForm()" @submit="handleSubmit($event)" novalidate>
        @csrf
        <input type="hidden" name="warehouse_id" value="{{ $selectedWarehouseId }}">

        <div class="card" style="margin-bottom:20px;">
            <div class="card-header"><h3>Informasi Stock Adjustment</h3></div>
            <div class="card-body">
                <div class="form-row form-row-3">
                    <div class="form-group">
                        <label class="form-label">Tanggal Adjustment <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="date" name="opname_date" id="opname_date" x-model="opnameDate" class="form-control">
                        <div x-show="dateError" x-cloak style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <span>Tanggal adjustment wajib diisi.</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Akun Stock Adjustment (CoA) <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <select name="adjustment_account_id" id="adjustment_account_id" x-model="adjustmentAccountId" class="form-control" required>
                            <option value="">-- Pilih Akun Stock Adjustment --</option>
                            @foreach($adjustmentAccounts as $coa)
                                <option value="{{ $coa->id }}">
                                    [{{ $coa->code }}] {{ $coa->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('adjustment_account_id')
                            <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:4px 8px; font-size:11.5px; margin-top:4px;">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">Catatan</label>
                        <input type="text" name="notes" class="form-control" placeholder="Keterangan adjustment..." value="{{ old('notes') }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom:20px;">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                <h3>Perhitungan & Penyesuaian Stok Produk</h3>
                @if($products->isNotEmpty())
                <button type="button" @click="openProductModal()" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-plus"></i> Add Product
                </button>
                @endif
            </div>
            <div class="table-responsive">
                <table class="erp-table">
                    <thead>
                        <tr>
                            <th style="width:110px;">SKU</th>
                            <th>Nama Produk</th>
                            <th style="text-align:right; width:120px;">Stok Sistem</th>
                            <th style="width:130px;">Stok Fisik <span style="color:#ef4444; font-weight:700;">*</span></th>
                            <th style="text-align:right; width:150px;">Selisih</th>
                            <th style="width:210px;">Alasan Selisih</th>
                            <th>Catatan Penyesuaian</th>
                            <th style="width:65px; text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($products->isEmpty())
                        <tr>
                            <td colspan="8" style="text-align:center; padding:32px; color:var(--text-secondary);">
                                Belum ada produk aktif di Master Produk.
                            </td>
                        </tr>
                        @else
                        <template x-if="rows.length === 0">
                            <tr>
                                <td colspan="8" style="text-align:center; padding:32px; color:var(--text-secondary);">
                                    Belum ada produk dipilih. Klik tombol <strong>+ Add Product</strong> untuk memilih produk dari Master Produk.
                                </td>
                            </tr>
                        </template>
                        <template x-for="(row, idx) in rows" :key="row.key">
                            <tr>
                                <td style="vertical-align: top !important; font-weight:600; color:var(--primary);" x-text="row.sku"></td>
                                <td style="vertical-align: top !important;">
                                    <span style="font-weight:600;" x-text="row.name"></span>
                                    <input type="hidden" :name="`items[${idx}][product_id]`" :value="row.product_id">
                                    <input type="hidden" :name="`items[${idx}][system_qty]`" :value="row.system_qty">
                                </td>
                                <td style="vertical-align: top !important; text-align:right; font-weight:600;" x-text="`${Number(row.system_qty).toLocaleString('id-ID')} ${row.unit}`"></td>
                                <td style="vertical-align: top !important;">
                                    <input type="number" :name="`items[${idx}][physical_qty]`" x-model="row.physical_qty" class="form-control" :class="{ 'is-invalid': row.physError }" min="0" @input="row.physError = false">
                                    <div x-show="row.physError" x-cloak style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:4px 8px; font-size:11.5px; margin-top:4px; display:flex; align-items:center; gap:5px;">
                                        <i class="fa-solid fa-circle-exclamation"></i>
                                        <span>Stok fisik wajib diisi (min. 0).</span>
                                    </div>
                                </td>
                                <td style="vertical-align: top !important; text-align:right; font-weight:700;">
                                    <template x-if="getDiff(row) > 0">
                                        <span style="color:var(--success);"><i class="fa-solid fa-arrow-trend-up"></i> <span x-text="`+${getDiff(row)} (Surplus)`"></span></span>
                                    </template>
                                    <template x-if="getDiff(row) < 0">
                                        <span style="color:var(--danger);"><i class="fa-solid fa-arrow-trend-down"></i> <span x-text="`${getDiff(row)} (Defisit)`"></span></span>
                                    </template>
                                    <template x-if="getDiff(row) === 0">
                                        <span style="color:var(--text-secondary);">0 (Sesuai)</span>
                                    </template>
                                </td>
                                <td style="vertical-align: top !important;">
                                    <template x-if="getDiff(row) !== 0">
                                        <div>
                                            <select :name="`items[${idx}][adjustment_reason]`" x-model="row.adjustment_reason" class="form-control" :class="{ 'is-invalid': row.reasonError }" @change="row.reasonError = false">
                                                <option value="">-- Pilih Alasan --</option>
                                                <optgroup label="Defisit (Kekurangan Stok)">
                                                    <option value="lost">Barang Hilang</option>
                                                    <option value="damaged_unrecorded">Rusak Belum Tercatat</option>
                                                </optgroup>
                                                <optgroup label="Surplus (Kelebihan Stok)">
                                                    <option value="found_extra">Ditemukan Lebih</option>
                                                </optgroup>
                                                <optgroup label="Umum">
                                                    <option value="counting_error">Salah Hitung</option>
                                                    <option value="other">Lainnya</option>
                                                </optgroup>
                                            </select>
                                            <div x-show="row.reasonError" x-cloak style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:4px 8px; font-size:11.5px; margin-top:4px; display:flex; align-items:center; gap:5px;">
                                                <i class="fa-solid fa-circle-exclamation"></i>
                                                <span>Alasan selisih wajib dipilih.</span>
                                            </div>
                                        </div>
                                    </template>
                                    <template x-if="getDiff(row) === 0">
                                        <span style="color:var(--text-secondary); font-size:12.5px;">- Sesuai -</span>
                                    </template>
                                </td>
                                <td style="vertical-align: top !important;">
                                    <input x-show="getDiff(row) !== 0" type="text" :name="`items[${idx}][adjustment_note]`" x-model="row.adjustment_note" class="form-control" placeholder="Keterangan tambahan...">
                                </td>
                                <td style="vertical-align: top !important; text-align:center;">
                                    <button type="button" @click="removeRow(idx)" class="btn btn-danger btn-sm btn-icon" title="Hapus Baris">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        </template>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        @if($errors->any())
        <div class="alert alert-danger" style="margin-bottom:16px;">
            <ul style="margin:0; padding-left:18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <x-form-actions
            :back-url="route('inventory.opname.index')"
            submit-label="Simpan Draft Stock Adjustment"
        />

        {{-- POPUP MODAL PILIH PRODUK (MASTER PRODUK) --}}
        <template x-teleport="body">
            <div x-show="showProductModal"
                 x-cloak
                 @keydown.escape.window="showProductModal = false"
                 style="position: fixed; inset: 0; width: 100vw; height: 100vh; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(3px); z-index: 99999; padding: 20px; box-sizing: border-box;">
                <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;">
                <div @click.outside="showProductModal = false"
                     style="background: #ffffff; border-radius: 14px; max-width: 780px; width: 100%; max-height: 85vh; margin: auto; position: relative; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.3); border: 1px solid #e2e8f0;">
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 18px 22px; border-bottom: 1px solid #e2e8f0;">
                        <div>
                            <h3 style="margin: 0; font-size: 17px; font-weight: 800; color: #0f172a;">Pilih Produk (Master Produk)</h3>
                            <div style="font-size: 12.5px; color: #64748b; margin-top: 2px;">Pilih produk dari Master Produk yang akan di-adjust pada gudang ini</div>
                        </div>
                        <button type="button" @click="showProductModal = false"
                                style="width: 34px; height: 34px; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff; color: #334155; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 15px;">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <div style="padding: 14px 22px; border-bottom: 1px solid #f1f5f9; background: #f8fafc;">
                        <input type="text" x-model="searchQuery" class="form-control" placeholder="Cari SKU atau nama produk...">
                    </div>

                    <div style="overflow-y: auto; flex: 1; padding: 0;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                            <thead>
                                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 11px; text-transform: uppercase;">
                                    <th style="padding: 10px 16px; width: 46px; text-align: center;">
                                        <input type="checkbox"
                                               :checked="isAllSelected"
                                               :disabled="selectableFilteredProducts.length === 0"
                                               @change="toggleSelectAll()"
                                               title="Pilih Semua"
                                               style="cursor:pointer;">
                                    </th>
                                    <th style="padding: 10px 16px; text-align: left; width: 120px;">SKU</th>
                                    <th style="padding: 10px 16px; text-align: left;">Nama Produk</th>
                                    <th style="padding: 10px 16px; text-align: right; width: 110px;">Stok Sistem</th>
                                    <th style="padding: 10px 16px; text-align: center; width: 110px;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="p in filteredProducts" :key="p.id">
                                    <tr @click="if (!isAlreadyAdded(p.id)) toggleSelect(p.id)"
                                        :style="isAlreadyAdded(p.id) ? 'background:#f8fafc; opacity:0.65;' : 'cursor:pointer;'"
                                        style="border-bottom: 1px solid #f1f5f9;">
                                        <td style="padding: 10px 16px; text-align: center;">
                                            <input type="checkbox"
                                                   :checked="isAlreadyAdded(p.id) || selectedIds.includes(p.id)"
                                                   :disabled="isAlreadyAdded(p.id)"
                                                   @click.stop="toggleSelect(p.id)">
                                        </td>
                                        <td style="padding: 10px 16px; font-weight: 700; color: #2563eb;" x-text="p.sku"></td>
                                        <td style="padding: 10px 16px; font-weight: 600; color: #0f172a;" x-text="p.name"></td>
                                        <td style="padding: 10px 16px; text-align: right; font-weight: 600; color: #334155;" x-text="`${Number(p.system_qty).toLocaleString('id-ID')} ${p.unit}`"></td>
                                        <td style="padding: 10px 16px; text-align: center;">
                                            <template x-if="isAlreadyAdded(p.id)">
                                                <span class="badge badge-done">Ditambahkan</span>
                                            </template>
                                            <template x-if="!isAlreadyAdded(p.id)">
                                                <span style="font-size: 12px; color: #64748b;">Tersedia</span>
                                            </template>
                                        </td>
                                    </tr>
                                </template>
                                <template x-if="filteredProducts.length === 0">
                                    <tr>
                                        <td colspan="5" style="padding: 28px; text-align: center; color: #64748b;">
                                            Produk tidak ditemukan.
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div style="padding: 14px 22px; border-top: 1px solid #e2e8f0; background: #f8fafc; display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 12.5px; color: #64748b;">
                            <strong x-text="selectedIds.length"></strong> produk dipilih
                        </span>
                        <div style="display: flex; gap: 8px;">
                            <button type="button" @click="showProductModal = false" class="btn btn-secondary btn-sm">Tutup</button>
                            <button type="button" @click="confirmAddProducts()" class="btn btn-primary btn-sm" :disabled="selectedIds.length === 0">
                                <i class="fa-solid fa-check"></i> Tambahkan Terpilih
                            </button>
                        </div>
                    </div>
                </div>
                </div>
            </div>
        </template>
    </form>

    <script>
        function stockAdjustmentForm() {
            const availableProducts = @json($productOptions);
            const initialOld = @json($oldItems);

            let initialRows = [];
            if (Array.isArray(initialOld) && initialOld.length > 0) {
                initialRows = initialOld.map((item, i) => {
                    const found = availableProducts.find(p => String(p.id) === String(item.product_id));
                    return {
                        key: Date.now() + i,
                        product_id: item.product_id || '',
                        sku: found ? found.sku : '-',
                        name: found ? found.name : '-',
                        unit: found ? found.unit : '-',
                        system_qty: Number(item.system_qty ?? (found ? found.system_qty : 0)),
                        physical_qty: item.physical_qty ?? '',
                        adjustment_reason: item.adjustment_reason || '',
                        adjustment_note: item.adjustment_note || '',
                        physError: false,
                        reasonError: false
                    };
                });
            }

            return {
                opnameDate: @json(old('opname_date', date('Y-m-d'))),
                adjustmentAccountId: @json(old('adjustment_account_id', $adjustmentAccounts->count() === 1 ? $adjustmentAccounts->first()->id : '')),
                dateError: false,
                products: availableProducts,
                rows: initialRows,
                showProductModal: false,
                searchQuery: '',
                selectedIds: [],
                get filteredProducts() {
                    const q = (this.searchQuery || '').trim().toLowerCase();
                    if (!q) return this.products;
                    return this.products.filter(p =>
                        (p.sku || '').toLowerCase().includes(q) ||
                        (p.name || '').toLowerCase().includes(q)
                    );
                },
                get selectableFilteredProducts() {
                    return this.filteredProducts.filter(p => !this.isAlreadyAdded(p.id));
                },
                get isAllSelected() {
                    const selectable = this.selectableFilteredProducts;
                    return selectable.length > 0 && selectable.every(p => this.selectedIds.includes(p.id));
                },
                toggleSelectAll() {
                    const selectable = this.selectableFilteredProducts;
                    if (this.isAllSelected) {
                        const removeSet = new Set(selectable.map(p => p.id));
                        this.selectedIds = this.selectedIds.filter(id => !removeSet.has(id));
                    } else {
                        selectable.forEach(p => {
                            if (!this.selectedIds.includes(p.id)) {
                                this.selectedIds.push(p.id);
                            }
                        });
                    }
                },
                openProductModal() {
                    this.searchQuery = '';
                    this.selectedIds = [];
                    this.showProductModal = true;
                },
                isAlreadyAdded(productId) {
                    return this.rows.some(r => String(r.product_id) === String(productId));
                },
                toggleSelect(productId) {
                    if (this.isAlreadyAdded(productId)) return;
                    const idx = this.selectedIds.indexOf(productId);
                    if (idx === -1) {
                        this.selectedIds.push(productId);
                    } else {
                        this.selectedIds.splice(idx, 1);
                    }
                },
                confirmAddProducts() {
                    this.selectedIds.forEach(id => {
                        if (this.isAlreadyAdded(id)) return;
                        const found = this.products.find(p => String(p.id) === String(id));
                        if (found) {
                            this.rows.push({
                                key: Date.now() + Math.random(),
                                product_id: found.id,
                                sku: found.sku,
                                name: found.name,
                                unit: found.unit,
                                system_qty: Number(found.system_qty || 0),
                                physical_qty: Number(found.system_qty || 0),
                                adjustment_reason: '',
                                adjustment_note: '',
                                physError: false,
                                reasonError: false
                            });
                        }
                    });
                    this.selectedIds = [];
                    this.showProductModal = false;
                },
                removeRow(idx) {
                    this.rows.splice(idx, 1);
                },
                getDiff(row) {
                    const sys = Number(row.system_qty || 0);
                    const phys = Number(row.physical_qty || 0);
                    return phys - sys;
                },
                handleSubmit(e) {
                    let hasError = false;
                    let hasDeficit = false;
                    let hasSurplus = false;

                    this.dateError = !(this.opnameDate || '').trim();
                    if (this.dateError) hasError = true;

                    if (this.rows.length === 0) {
                        hasError = true;
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Produk Belum Dipilih',
                                text: 'Minimal harus ada 1 produk untuk di-adjust. Silakan klik + Add Product.',
                                confirmButtonColor: '#03193c'
                            });
                        }
                        e.preventDefault();
                        return;
                    }

                    this.rows.forEach(row => {
                        const rawPhys = String(row.physical_qty ?? '').trim();
                        const physNum = Number(rawPhys);
                        if (rawPhys === '' || isNaN(physNum) || physNum < 0) {
                            row.physError = true;
                            hasError = true;
                        } else {
                            row.physError = false;
                            const diff = physNum - Number(row.system_qty || 0);
                            if (diff < 0) hasDeficit = true;
                            else if (diff > 0) hasSurplus = true;

                            if (diff !== 0 && !row.adjustment_reason) {
                                row.reasonError = true;
                                hasError = true;
                            } else {
                                row.reasonError = false;
                            }
                        }
                    });

                    if (hasDeficit && hasSurplus) {
                        e.preventDefault();
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Tidak Bisa Menggabungkan 2 Tipe Selisih',
                                html: 'Dalam satu dokumen Stock Adjustment tidak boleh ada barang yang <b>Minus (Defisit)</b> dan <b>Plus (Surplus)</b> secara bersamaan.<br><br>Silakan buat <b>2 dokumen terpisah</b>:<br>1 dokumen khusus untuk selisih <b>Minus</b>, dan 1 dokumen khusus untuk selisih <b>Plus</b>.',
                                confirmButtonColor: '#03193c',
                                confirmButtonText: 'Mengerti'
                            });
                        } else {
                            alert('Tidak dapat menggabungkan selisih Minus dan Plus dalam satu dokumen. Silakan buat 2 dokumen terpisah.');
                        }
                        return;
                    }

                    if (hasError) {
                        e.preventDefault();
                    }
                }
            };
        }
    </script>
    @endcan
    @endif
</div>

@if(count($missingInterfaces ?? []) > 0)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const missingList = @json($missingInterfaces).join(', ');
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'warning',
            title: 'Interface Akuntansi Belum Diatur',
            html: 'Variabel Interface berikut belum di-setting atau belum aktif:<br><strong style="color:#b91c1c;">' + missingList + '</strong><br><br>Silakan atur terlebih dahulu pada menu <b>Interface Akuntansi</b>.',
            confirmButtonColor: '#03193c',
            confirmButtonText: 'Oke',
            allowOutsideClick: false,
            allowEscapeKey: false
        }).then(() => {
            window.location.href = "{{ route('inventory.opname.index') }}";
        });
    } else {
        alert('Interface Akuntansi belum diatur (' + missingList + '). Silakan atur terlebih dahulu di menu Interface Akuntansi.');
        window.location.href = "{{ route('inventory.opname.index') }}";
    }
});
</script>
@endif
@endsection
