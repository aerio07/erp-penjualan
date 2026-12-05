@extends('layouts.app')
@section('title', 'Daftar Stock Opname')
@section('page-title', 'Daftar Stock Opname')

@section('content')
<div class="animate-in">
    <x-page-header
        title="Daftar Stock Opname"
        subtitle="Pengadaan / pendaftaran jumlah stok barang yang ada di gudang"
        :back-url="route('inventory.stock-opnames.index')"
    />

    <div class="card" style="margin-bottom:20px;">
        <div class="card-header"><h3>Pilih Gudang</h3></div>
        <div class="card-body">
            @if($warehouses->isEmpty())
                <div style="color:#b45309; background:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:12px 14px; font-size:13px; display:flex; align-items:center; gap:8px;">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>Belum ada gudang aktif yang tersedia.</span>
                </div>
            @else
            <form method="GET" action="{{ route('inventory.stock-opnames.create') }}" style="display:flex; gap:12px; align-items:flex-end;">
                <div style="flex:1; max-width:340px;">
                    <label class="form-label">Gudang <span style="color:#ef4444; font-weight:700;">*</span></label>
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
            @endif
        </div>
    </div>

    @if($selectedWarehouseId)
    @php
        $productOptions = $products->map(fn ($p) => [
            'id' => $p->id,
            'sku' => $p->sku,
            'name' => $p->name,
            'unit' => $p->unit ?? '-',
            'system_qty' => (int) ($p->system_qty ?? 0),
        ])->values();

        $oldItems = old('items', []);
    @endphp

    <form method="POST" action="{{ route('inventory.stock-opnames.store') }}" id="stockOpnameCountForm" x-data="stockOpnameDetailForm()" novalidate>
        @csrf
        <input type="hidden" name="warehouse_id" value="{{ $selectedWarehouseId }}">

        <div class="card" style="margin-bottom:20px;">
            <div class="card-header"><h3>Informasi Stock Opname</h3></div>
            <div class="card-body">
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label class="form-label">Tanggal Opname <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="date" name="opname_date" id="opname_date" value="{{ old('opname_date', date('Y-m-d')) }}" class="form-control">
                        @error('opname_date')
                            <div style="color:#b91c1c; font-size:12px; margin-top:4px;">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Catatan</label>
                        <input type="text" name="notes" class="form-control" placeholder="Keterangan pencatatan stok (misal: Opname Bulanan)..." value="{{ old('notes') }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom:20px;">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                <h3>Detail Produk Stock Opname</h3>
                @if($products->isNotEmpty())
                <button type="button" @click="openProductModal()" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-plus"></i> Add Detail
                </button>
                @endif
            </div>
            <div class="table-responsive">
                <table class="erp-table">
                    <thead>
                        <tr>
                            <th style="width:50px; text-align:center;">#</th>
                            <th style="width:140px;">SKU</th>
                            <th>Nama Produk</th>
                            <th style="width:100px; text-align:center;">Satuan</th>
                            <th style="width:120px; text-align:right;">Stok Sistem</th>
                            <th style="width:150px;">Stok Fisik <span style="color:#ef4444; font-weight:700;">*</span></th>
                            <th style="width:120px; text-align:right;">Selisih</th>
                            <th>Catatan</th>
                            <th style="width:70px; text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($products->isEmpty())
                        <tr>
                            <td colspan="9" style="text-align:center; padding:32px; color:var(--text-secondary);">
                                Belum ada produk yang pernah masuk / dibeli di gudang ini.
                            </td>
                        </tr>
                        @else
                        <template x-if="rows.length === 0">
                            <tr>
                                <td colspan="9" style="text-align:center; padding:32px; color:var(--text-secondary);">
                                    Belum ada produk dipilih. Klik tombol <strong>+ Add Detail</strong> untuk memilih produk.
                                </td>
                            </tr>
                        </template>
                        <template x-for="(row, index) in rows" :key="row.key">
                            <tr>
                                <td style="text-align:center; font-weight:600;" x-text="index + 1"></td>
                                <td style="font-weight:600; color:var(--primary);" x-text="row.sku"></td>
                                <td>
                                    <span style="font-weight:600;" x-text="row.name"></span>
                                    <input type="hidden" :name="`items[${index}][product_id]`" :value="row.product_id">
                                </td>
                                <td style="text-align:center; color:var(--text-secondary);" x-text="row.unit"></td>
                                <td style="text-align:right; font-weight:600;" x-text="Number(row.system_qty || 0).toLocaleString('id-ID')"></td>
                                <td>
                                    <input type="number" :name="`items[${index}][physical_qty]`" x-model="row.physical_qty" class="form-control" min="0" placeholder="0" required>
                                </td>
                                <td style="text-align:right; font-weight:700;"
                                    :style="getDiff(row) === null ? 'color:var(--text-secondary);' : (getDiff(row) > 0 ? 'color:var(--success);' : (getDiff(row) < 0 ? 'color:var(--danger);' : 'color:var(--text-secondary);'))"
                                    x-text="formatDiff(row)"></td>
                                <td>
                                    <input type="text" :name="`items[${index}][notes]`" x-model="row.notes" class="form-control" placeholder="Catatan kondisi...">
                                </td>
                                <td style="text-align:center;">
                                    <button type="button" @click="removeRow(index)" class="btn btn-danger btn-sm btn-icon" title="Hapus Baris">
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

        <div style="display:flex; justify-content:flex-end; gap:12px;">
            <a href="{{ route('inventory.stock-opnames.index') }}" class="btn btn-secondary">Batal</a>
            @if($products->isNotEmpty())
            <button type="submit" class="btn btn-primary" :disabled="rows.length === 0">
                <i class="fa-solid fa-save"></i> Simpan Draft Stock Opname
            </button>
            @endif
        </div>

        {{-- POPUP MODAL PILIH PRODUK --}}
        <template x-teleport="body">
            <div x-show="showProductModal"
                 x-cloak
                 @keydown.escape.window="showProductModal = false"
                 style="position: fixed; inset: 0; width: 100vw; height: 100vh; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(3px); z-index: 99999; padding: 20px; box-sizing: border-box;">
                <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;">
                <div @click.outside="showProductModal = false"
                     style="background: #ffffff; border-radius: 14px; max-width: 720px; width: 100%; max-height: 85vh; margin: auto; position: relative; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.3); border: 1px solid #e2e8f0;">
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 18px 22px; border-bottom: 1px solid #e2e8f0;">
                        <div>
                            <h3 style="margin: 0; font-size: 17px; font-weight: 800; color: #0f172a;">Pilih Produk</h3>
                            <div style="font-size: 12.5px; color: #64748b; margin-top: 2px;">Daftar produk aktif yang akan didaftarkan stoknya ke gudang</div>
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
                                    <th style="padding: 10px 16px; text-align: left; width: 130px;">SKU</th>
                                    <th style="padding: 10px 16px; text-align: left;">Nama Produk</th>
                                    <th style="padding: 10px 16px; text-align: center; width: 90px;">Satuan</th>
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
                                        <td style="padding: 10px 16px; text-align: center; color: #64748b;" x-text="p.unit"></td>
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
        function stockOpnameDetailForm() {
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
                        system_qty: found ? Number(found.system_qty || 0) : 0,
                        physical_qty: item.physical_qty ?? '',
                        notes: item.notes || ''
                    };
                });
            }

            return {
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
                                physical_qty: '',
                                notes: ''
                            });
                        }
                    });
                    this.selectedIds = [];
                    this.showProductModal = false;
                },
                getDiff(row) {
                    const raw = String(row.physical_qty ?? '').trim();
                    if (raw === '' || isNaN(Number(raw))) return null;
                    return Number(raw) - Number(row.system_qty || 0);
                },
                formatDiff(row) {
                    const diff = this.getDiff(row);
                    if (diff === null) return '-';
                    return diff > 0 ? `+${diff.toLocaleString('id-ID')}` : diff.toLocaleString('id-ID');
                },
                removeRow(idx) {
                    this.rows.splice(idx, 1);
                }
            };
        }
    </script>
    @endif
</div>
@endsection
