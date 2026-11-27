<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\FixedAsset;
use App\Models\FixedAssetCategory;
use App\Traits\HasListFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class FixedAssetController extends Controller
{
    use HasListFilters;

    public function index(Request $request): View
    {
        $types = FixedAssetCategory::where('is_active', true)->orderBy('name')->get();

        $query = FixedAsset::with(['category.account', 'creator']);

        $query = $this->applySearch($query, $request, ['asset_code', 'name', 'notes']);
        $query = $this->applyFilter($query, $request, 'category_id');
        $query = $this->applyFilter($query, $request, 'status');
        $query = $this->applySort($query, $request, ['asset_code', 'name', 'status', 'created_at'], 'id', 'desc');

        $perPage = (int) $request->get('per_page', 10);
        $assets = $query->paginate($perPage)->withQueryString();

        return view('fixed-asset.fixed-assets.index', compact('assets', 'types'));
    }

    public function create(): View
    {
        $types = FixedAssetCategory::where('is_active', true)->with('account')->orderBy('name')->get();

        return view('fixed-asset.fixed-assets.create', compact('types'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:fixed_asset_categories,id',
            'name'        => 'required|string|max:255',
            'status'      => 'required|in:active,inactive',
            'photo'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
            'notes'       => 'nullable|string',
        ], [
            'category_id.required' => 'Tipe Asset wajib dipilih.',
            'name.required'        => 'Nama Asset wajib diisi.',
            'status.required'      => 'Status Asset wajib dipilih.',
            'photo.image'          => 'File foto harus berupa gambar (JPG, PNG, WEBP).',
            'photo.max'            => 'Ukuran foto maksimal 3MB.',
        ]);

        $type = FixedAssetCategory::findOrFail($validated['category_id']);
        $assetCode = $this->generateAssetCode($type->code);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('fixed-assets', 'public');
        }

        $asset = FixedAsset::create([
            'category_id'   => $type->id,
            'asset_code'    => $assetCode,
            'name'          => $validated['name'],
            'photo_path'    => $photoPath,
            'status'        => $validated['status'],
            'notes'         => $validated['notes'] ?? null,
            'purchase_date' => null,
            'purchase_cost' => 0,
            'created_by'    => Auth::id() ?? 1,
        ]);

        return redirect()->route('accounting.fixed-assets.index')
            ->with('success', "Master Asset {$asset->asset_code} - {$asset->name} berhasil ditambahkan.");
    }

    public function show(FixedAsset $fixedAsset): View
    {
        $fixedAsset->load(['category.account', 'creator']);
        return view('fixed-asset.fixed-assets.show', compact('fixedAsset'));
    }

    public function edit(FixedAsset $fixedAsset): View
    {
        $types = FixedAssetCategory::where('is_active', true)->with('account')->orderBy('name')->get();
        if ($fixedAsset->category && !$types->contains('id', $fixedAsset->category->id)) {
            $types->prepend($fixedAsset->category);
        }

        return view('fixed-asset.fixed-assets.edit', compact('fixedAsset', 'types'));
    }

    public function update(Request $request, FixedAsset $fixedAsset): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:fixed_asset_categories,id',
            'name'        => 'required|string|max:255',
            'status'      => 'required|in:active,inactive',
            'photo'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
            'notes'       => 'nullable|string',
        ], [
            'category_id.required' => 'Tipe Asset wajib dipilih.',
            'name.required'        => 'Nama Asset wajib diisi.',
            'status.required'      => 'Status Asset wajib dipilih.',
            'photo.image'          => 'File foto harus berupa gambar (JPG, PNG, WEBP).',
            'photo.max'            => 'Ukuran foto maksimal 3MB.',
        ]);

        $photoPath = $fixedAsset->photo_path;
        if ($request->hasFile('photo')) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $request->file('photo')->store('fixed-assets', 'public');
        }

        $fixedAsset->update([
            'category_id' => $validated['category_id'],
            'name'        => $validated['name'],
            'status'      => $validated['status'],
            'photo_path'  => $photoPath,
            'notes'       => $validated['notes'] ?? null,
        ]);

        return redirect()->route('accounting.fixed-assets.index')
            ->with('success', "Master Asset {$fixedAsset->asset_code} - {$fixedAsset->name} berhasil diperbarui.");
    }

    public function destroy(FixedAsset $fixedAsset): RedirectResponse
    {
        if ($fixedAsset->photo_path) {
            Storage::disk('public')->delete($fixedAsset->photo_path);
        }
        $fixedAsset->delete();

        return redirect()->route('accounting.fixed-assets.index')
            ->with('success', 'Master Asset berhasil dihapus.');
    }

    protected function generateAssetCode(string $typeCode): string
    {
        $prefix = strtoupper(trim($typeCode)) . '-';
        $last = FixedAsset::where('asset_code', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('asset_code');

        $seq = 1;
        if ($last) {
            $suffix = substr($last, strlen($prefix));
            if (is_numeric($suffix)) {
                $seq = (int) $suffix + 1;
            } else {
                $seq = FixedAsset::where('asset_code', 'like', $prefix . '%')->count() + 1;
            }
        }

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
