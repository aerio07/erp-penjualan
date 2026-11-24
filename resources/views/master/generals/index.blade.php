@extends('layouts.app')
@section('title', 'Master General')
@section('page-title', 'Master General')

@section('content')
<div class="animate-in" x-data="generalMasterData()">
    <x-page-header title="Master General" subtitle="Kelola parameter umum, grup barang, dan referensi universal sistem">
        <x-slot:actions>
            <a href="{{ route('master.generals.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus mr-1"></i> Tambah General Item
            </a>
        </x-slot:actions>
    </x-page-header>

    <!-- Filter Bar -->
    <x-list-filter-bar :action="route('master.generals.index')" placeholder="Cari Kode, Group, Value1, Key1...">
        <select name="group" class="form-control filter-select" onchange="this.form.submit()">
            <option value="">Semua Group ({{ $availableGroups->count() }})</option>
            @foreach($availableGroups as $grp)
                <option value="{{ $grp }}" {{ request('group') === $grp ? 'selected' : '' }}>{{ $grp }}</option>
            @endforeach
        </select>
        <select name="status" class="form-control filter-select" onchange="this.form.submit()">
            <option value="all">Semua Status</option>
            <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Aktif</option>
            <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Nonaktif</option>
        </select>
    </x-list-filter-bar>

    <!-- Data Table -->
    <x-data-table :paginator="$generals">
        <x-slot:head>
            <tr>
                <th style="width: 180px;">Group</th>
                <th style="width: 140px;">Kode</th>
                <th>Value1</th>
                <th style="width: 140px;">Key1</th>
                <th style="width: 180px;">Value4</th>
                <th style="text-align:center; width: 100px;">Status</th>
                <th style="text-align:center; width: 140px;">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse($generals as $item)
        <tr>
            <td>
                {{ $item->group }}
            </td>
            <td>
                <button type="button" @click="viewDetails({{ json_encode($item) }})" class="hover:underline text-left">
                    {{ $item->code }}
                </button>
            </td>
            <td>
                {{ $item->value1 ?? '-' }}
            </td>
            <td>
                {{ $item->key1 ?: '-' }}
            </td>
            <td title="{{ $item->value4 }}">
                {{ $item->value4 ? Str::limit($item->value4, 25) : '-' }}
            </td>
            <td style="text-align:center;">
                <span class="badge {{ $item->status ? 'badge-done' : 'badge-cancelled' }}">
                    <i class="fa-solid {{ $item->status ? 'fa-check' : 'fa-xmark' }}" style="font-size:10px; margin-right:3px;"></i>
                    {{ $item->status ? 'Aktif' : 'Nonaktif' }}
                </span>
            </td>
            <td class="col-actions">
                <div style="display:flex; gap:6px; justify-content:center;">
                    <button type="button" @click="viewDetails({{ json_encode($item) }})" class="btn btn-secondary btn-sm btn-icon" title="Lihat Detail (Modal)">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                    <a href="{{ route('master.generals.edit', $item) }}" class="btn btn-secondary btn-sm btn-icon" title="Edit Item">
                        <i class="fa-solid fa-pen"></i>
                    </a>
                    <form method="POST" action="{{ route('master.generals.destroy', $item) }}" style="display:inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus item [{{ $item->code }}]?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Hapus Item">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </form>
                </div>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="7" class="text-center py-8 text-gray-500">
                <i class="fa-solid fa-inbox text-3xl mb-2 text-gray-400 block"></i>
                Belum ada data General. Silakan klik <strong>Tambah General Item</strong>.
            </td>
        </tr>
        @endforelse
    </x-data-table>

    <!-- Modal: View General Item Details (Identik dengan Gambar Klien) -->
    <div x-show="openViewModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm" @click.self="openViewModal = false">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden border border-slate-200 animate-in">
            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-xl font-bold text-slate-800">View General Item Details</h3>
                    <p class="text-xs text-slate-500 mt-0.5">View general setting information in read-only mode</p>
                </div>
                <div class="flex items-center gap-2">
                    <a :href="selectedItem ? '/master/generals/' + selectedItem.id + '/edit' : '#'" class="p-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition" title="Edit General Item">
                        <i class="fa-solid fa-pen-to-square text-sm"></i>
                    </a>
                    <button type="button" @click="openViewModal = false" class="p-2 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>
            </div>

            <!-- Modal Body (2 Column Form Layout) -->
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Left: Group -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Group <span class="text-rose-500">*</span></label>
                        <input type="text" :value="selectedItem?.group || ''" readonly class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none cursor-default font-mono">
                    </div>

                    <!-- Right: Status -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Status <span class="text-rose-500">*</span></label>
                        <input type="text" :value="selectedItem?.status ? 'Aktif' : 'Nonaktif'" readonly class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none cursor-default">
                    </div>

                    <!-- Left: Kode -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Kode</label>
                        <input type="text" :value="selectedItem?.code || ''" readonly class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none cursor-default font-bold font-mono">
                    </div>

                    <!-- Right: Key1 -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Key1</label>
                        <input type="text" :value="selectedItem?.key1 || ''" placeholder="Masukkan key1" readonly class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none cursor-default placeholder:text-slate-400">
                    </div>

                    <!-- Left: Value1 -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Value1</label>
                        <input type="text" :value="selectedItem?.value1 || ''" readonly class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none cursor-default font-semibold">
                    </div>

                    <!-- Right: Value2 -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Value2</label>
                        <input type="text" :value="selectedItem?.value2 || ''" placeholder="Masukkan value2" readonly class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none cursor-default placeholder:text-slate-400">
                    </div>

                    <!-- Left: Value3 -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Value3</label>
                        <input type="text" :value="selectedItem?.value3 || ''" placeholder="Masukkan value3" readonly class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none cursor-default placeholder:text-slate-400">
                    </div>

                    <!-- Right: Value4 -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Value4</label>
                        <input type="text" :value="selectedItem?.value4 || ''" placeholder="Masukkan value4" readonly class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none cursor-default font-mono text-xs placeholder:text-slate-400">
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3">
                <a :href="selectedItem ? '/master/generals/' + selectedItem.id + '/edit' : '#'" class="px-4 py-2 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition shadow-sm">
                    Edit General Item
                </a>
            </div>
        </div>
    </div>
</div>

<script>
function generalMasterData() {
    return {
        openViewModal: false,
        selectedItem: null,
        viewDetails(item) {
            this.selectedItem = item;
            this.openViewModal = true;
        }
    }
}
</script>
@endsection
