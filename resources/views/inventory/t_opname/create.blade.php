@extends('layouts.app')
@section('title', 'Mulai Stock Opname')
@section('page-title', 'Mulai Stock Opname')

@section('content')
<div class="animate-in">
    <x-page-header 
        title="Mulai Stock Opname" 
        subtitle="Input fisik persediaan produk per gudang" 
        :back-url="route('inventory.opname.index')"
    />

    <div class="card" style="margin-bottom:20px;">
        <div class="card-header"><h3>Pilih Gudang</h3></div>
        <div class="card-body">
            @can('inventory.opname.create')
            <form method="GET" action="{{ route('inventory.opname.create') }}" style="display:flex; gap:12px; align-items:flex-end;">
                <div style="flex:1; max-width:320px;">
                    <label class="form-label">Gudang yang Di-opname <span style="color:#ef4444; font-weight:700;">*</span></label>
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
    <form method="POST" action="{{ route('inventory.opname.store') }}" id="opnameForm" novalidate>
        @csrf
        <input type="hidden" name="warehouse_id" value="{{ $selectedWarehouseId }}">

        <div class="card" style="margin-bottom:20px;">
            <div class="card-header"><h3>Informasi Opname</h3></div>
            <div class="card-body">
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label class="form-label">Tanggal Opname <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="date" name="opname_date" id="opname_date" value="{{ old('opname_date', date('Y-m-d')) }}" class="form-control">
                        <div class="inline-err-msg" id="err-opname-date" style="display:none; color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; align-items:center; gap:6px;">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <span>Tanggal opname wajib diisi.</span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Catatan</label>
                        <input type="text" name="notes" class="form-control" placeholder="Keterangan opname (misal: Opname Bulanan Q1)..." value="{{ old('notes') }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom:20px;">
            <div class="card-header"><h3>Perhitungan Fisik Produk</h3></div>
            <div class="table-responsive">
                <table class="erp-table">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Nama Produk</th>
                            <th style="text-align:right; width:120px;">Stok Sistem</th>
                            <th style="width:130px;">Stok Fisik <span style="color:#ef4444; font-weight:700;">*</span></th>
                            <th style="text-align:right; width:150px;">Selisih</th>
                            <th style="width:220px;">Alasan Selisih</th>
                            <th>Catatan Penyesuaian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($products as $idx => $p)
                        @php
                            $initPhysical = old("items.{$idx}.physical_qty", $p->system_qty);
                            $initDiff = $initPhysical - $p->system_qty;
                            $initReason = old("items.{$idx}.adjustment_reason");
                        @endphp
                        <tr class="opname-row">
                            <td style="vertical-align: top !important; font-weight:600; color:var(--primary);">{{ $p->sku }}</td>
                            <td style="vertical-align: top !important;">
                                {{ $p->name }}
                                <input type="hidden" name="items[{{ $idx }}][product_id]" value="{{ $p->id }}">
                                <input type="hidden" class="system-qty-input" name="items[{{ $idx }}][system_qty]" value="{{ $p->system_qty }}">
                            </td>
                            <td style="vertical-align: top !important; text-align:right; font-weight:600;">
                                {{ number_format($p->system_qty) }} {{ $p->unit }}
                            </td>
                            <td style="vertical-align: top !important;">
                                <input type="number" name="items[{{ $idx }}][physical_qty]" value="{{ $initPhysical }}" class="form-control physical-qty-input" min="0">
                                <div class="phys-err-msg" style="display:none; color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:4px 8px; font-size:11.5px; margin-top:4px; align-items:center; gap:5px;">
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                    <span>Stok fisik wajib diisi (min. 0).</span>
                                </div>
                            </td>
                            <td style="vertical-align: top !important; text-align:right; font-weight:700;" class="diff-cell">
                                @if($initDiff > 0)
                                    <span style="color:var(--success);"><i class="fa-solid fa-arrow-trend-up"></i> +{{ number_format($initDiff) }} (Surplus)</span>
                                @elseif($initDiff < 0)
                                    <span style="color:var(--danger);"><i class="fa-solid fa-arrow-trend-down"></i> {{ number_format($initDiff) }} (Defisit)</span>
                                @else
                                    <span style="color:var(--text-secondary);">0 (Sesuai)</span>
                                @endif
                            </td>
                            <td style="vertical-align: top !important;">
                                <select name="items[{{ $idx }}][adjustment_reason]" class="form-control reason-select" style="{{ $initDiff == 0 ? 'display:none;' : '' }}">
                                    <option value="">-- Pilih Alasan --</option>
                                    <optgroup label="Defisit (Kekurangan Stok)">
                                        <option value="lost" {{ $initReason === 'lost' ? 'selected' : '' }}>Barang Hilang</option>
                                        <option value="damaged_unrecorded" {{ $initReason === 'damaged_unrecorded' ? 'selected' : '' }}>Rusak Belum Tercatat</option>
                                    </optgroup>
                                    <optgroup label="Surplus (Kelebihan Stok)">
                                        <option value="found_extra" {{ $initReason === 'found_extra' ? 'selected' : '' }}>Ditemukan Lebih</option>
                                    </optgroup>
                                    <optgroup label="Umum">
                                        <option value="counting_error" {{ $initReason === 'counting_error' ? 'selected' : '' }}>Salah Hitung</option>
                                        <option value="other" {{ $initReason === 'other' ? 'selected' : '' }}>Lainnya</option>
                                    </optgroup>
                                </select>
                                <span class="no-reason-text" style="{{ $initDiff != 0 ? 'display:none;' : '' }} color:var(--text-secondary); font-size:12.5px;">- Sesuai -</span>
                                <div class="reason-err-msg" style="display:none; color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:4px 8px; font-size:11.5px; margin-top:4px; align-items:center; gap:5px;">
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                    <span>Alasan selisih wajib dipilih.</span>
                                </div>
                                @error("items.{$idx}.adjustment_reason")
                                    <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:4px 8px; font-size:11.5px; margin-top:4px;">{{ $message }}</div>
                                @enderror
                            </td>
                            <td style="vertical-align: top !important;">
                                <input type="text" name="items[{{ $idx }}][adjustment_note]" value="{{ old("items.{$idx}.adjustment_note") }}" class="form-control note-input" placeholder="Keterangan tambahan..." style="{{ $initDiff == 0 ? 'display:none;' : '' }}">
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <x-form-actions 
            :back-url="route('inventory.opname.index')" 
            submit-label="Simpan Draft Opname" 
        />
    </form>
    @endcan
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('opnameForm');
    const dateInput = document.getElementById('opname_date');
    const errDate = document.getElementById('err-opname-date');

    if (dateInput) {
        dateInput.addEventListener('change', function() {
            dateInput.classList.remove('is-invalid');
            if (errDate) errDate.style.display = 'none';
        });
    }

    const rows = document.querySelectorAll('.opname-row');
    rows.forEach(function(row) {
        const sysInput = row.querySelector('.system-qty-input');
        const physInput = row.querySelector('.physical-qty-input');
        const physErr = row.querySelector('.phys-err-msg');
        const diffCell = row.querySelector('.diff-cell');
        const reasonSelect = row.querySelector('.reason-select');
        const reasonErr = row.querySelector('.reason-err-msg');
        const noReasonText = row.querySelector('.no-reason-text');
        const noteInput = row.querySelector('.note-input');
        
        if (!sysInput || !physInput || !diffCell) return;

        function updateDiff() {
            const sys = parseInt(sysInput.value) || 0;
            const phys = parseInt(physInput.value) || 0;
            const diff = phys - sys;

            physInput.classList.remove('is-invalid');
            if (physErr) physErr.style.display = 'none';
            
            if (diff > 0) {
                diffCell.innerHTML = `<span style="color:var(--success);"><i class="fa-solid fa-arrow-trend-up"></i> +${diff} (Surplus)</span>`;
                if (reasonSelect) reasonSelect.style.display = 'block';
                if (noReasonText) noReasonText.style.display = 'none';
                if (noteInput) noteInput.style.display = 'block';
            } else if (diff < 0) {
                diffCell.innerHTML = `<span style="color:var(--danger);"><i class="fa-solid fa-arrow-trend-down"></i> ${diff} (Defisit)</span>`;
                if (reasonSelect) reasonSelect.style.display = 'block';
                if (noReasonText) noReasonText.style.display = 'none';
                if (noteInput) noteInput.style.display = 'block';
            } else {
                diffCell.innerHTML = `<span style="color:var(--text-secondary);">0 (Sesuai)</span>`;
                if (reasonSelect) {
                    reasonSelect.style.display = 'none';
                    reasonSelect.classList.remove('is-invalid');
                    reasonSelect.value = '';
                }
                if (reasonErr) reasonErr.style.display = 'none';
                if (noReasonText) noReasonText.style.display = 'inline';
                if (noteInput) {
                    noteInput.style.display = 'none';
                    noteInput.value = '';
                }
            }
        }

        physInput.addEventListener('input', updateDiff);
        if (reasonSelect) {
            reasonSelect.addEventListener('change', function() {
                reasonSelect.classList.remove('is-invalid');
                if (reasonErr) reasonErr.style.display = 'none';
            });
        }
    });

    if (form) {
        form.addEventListener('submit', function(e) {
            let hasError = false;

            const dateVal = (dateInput?.value || '').trim();
            if (!dateVal) {
                hasError = true;
                dateInput?.classList.add('is-invalid');
                if (errDate) errDate.style.display = 'flex';
            }

            rows.forEach(function(row) {
                const sysInput = row.querySelector('.system-qty-input');
                const physInput = row.querySelector('.physical-qty-input');
                const physErr = row.querySelector('.phys-err-msg');
                const reasonSelect = row.querySelector('.reason-select');
                const reasonErr = row.querySelector('.reason-err-msg');

                const rawPhys = (physInput?.value || '').trim();
                const physNum = Number(rawPhys);
                if (rawPhys === '' || isNaN(physNum) || physNum < 0) {
                    hasError = true;
                    physInput?.classList.add('is-invalid');
                    if (physErr) physErr.style.display = 'flex';
                } else {
                    const sysNum = parseInt(sysInput?.value) || 0;
                    if (physNum !== sysNum && reasonSelect && !reasonSelect.value) {
                        hasError = true;
                        reasonSelect.classList.add('is-invalid');
                        if (reasonErr) reasonErr.style.display = 'flex';
                    }
                }
            });

            if (hasError) {
                e.preventDefault();
            }
        });
    }
});
</script>
@endsection
