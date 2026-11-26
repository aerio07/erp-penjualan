<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

use App\Traits\HasListFilters;
use App\Traits\GeneratesDocumentNumber;

class ProductController extends Controller
{
    use HasListFilters, GeneratesDocumentNumber;

    public function index(Request $request): View
    {
        $query = Product::with('productCategory');

        $query = $this->applySearch($query, $request, ['sku', 'name', 'category', 'notes']);
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        } elseif ($request->filled('category')) {
            $query->where(function ($q) use ($request) {
                $q->where('category', $request->category)
                  ->orWhereHas('productCategory', fn($sq) => $sq->where('name', $request->category));
            });
        }
        $query = $this->applyFilter($query, $request, 'is_active');
        $query = $this->applySort($query, $request, ['sku', 'name', 'category', 'purchase_price', 'sell_price', 'min_stock', 'created_at'], 'created_at', 'desc');

        $perPage = (int) $request->get('per_page', 10);
        $products   = $query->paginate($perPage)->withQueryString();
        $categories = ProductCategory::orderBy('name')->get();

        return view('master.products.index', compact('products', 'categories'));
    }

    public function create(): View
    {
        $categories = ProductCategory::where('is_active', true)->orderBy('name')->get();
        return view('master.products.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->sanitizeNumericInputs($request);

        $sku = $request->filled('sku') 
            ? strtoupper(trim($request->sku)) 
            : $this->generateMasterCode(Product::class, 'sku', 'PRD', 4);

        $existingProduct = Product::where('sku', $sku)->first();
        $customSkuMessage = $existingProduct 
            ? "Kode SKU \"{$sku}\" sudah digunakan oleh produk \"{$existingProduct->name}\". Setiap produk wajib memiliki kode SKU yang unik."
            : 'Kode SKU ":input" sudah terdaftar pada sistem. Gunakan kode SKU yang berbeda.';

        $request->merge(['sku' => $sku]);

        $request->validate([
            'sku'            => 'required|string|max:50|unique:products,sku',
            'name'           => 'required|string|max:255',
            'category_id'    => 'required|exists:product_categories,id',
            'unit'           => 'required|string|max:20',
            'purchase_price' => 'nullable|numeric|min:0',
            'sell_price'     => 'nullable|numeric|min:0',
            'price_online'   => 'nullable|numeric|min:0',
            'price_offline'  => 'nullable|numeric|min:0',
            'length_cm'      => 'nullable|numeric|min:0',
            'width_cm'       => 'nullable|numeric|min:0',
            'height_cm'      => 'nullable|numeric|min:0',
            'weight_kg'      => 'nullable|numeric|min:0',
            'min_stock'      => 'nullable|integer|min:0',
            'image'          => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:3072',
        ], [
            'sku.required'            => 'Kode SKU produk wajib diisi.',
            'sku.unique'              => $customSkuMessage,
            'name.required'           => 'Nama produk wajib diisi.',
            'category_id.required'    => 'Kategori produk wajib dipilih.',
            'category_id.exists'      => 'Kategori produk yang dipilih tidak valid.',
            'unit.required'           => 'Satuan (unit) produk wajib diisi (contoh: pcs, box, kg).',
            'purchase_price.numeric'  => 'Harga beli harus berupa angka.',
            'purchase_price.min'      => 'Harga beli tidak boleh bernilai negatif.',
            'sell_price.numeric'      => 'Harga jual harus berupa angka.',
            'sell_price.min'          => 'Harga jual tidak boleh bernilai negatif.',
            'price_online.numeric'    => 'Harga online harus berupa angka.',
            'price_online.min'        => 'Harga online tidak boleh bernilai negatif.',
            'price_offline.numeric'   => 'Harga offline harus berupa angka.',
            'price_offline.min'       => 'Harga offline tidak boleh bernilai negatif.',
            'length_cm.numeric'       => 'Panjang harus berupa angka.',
            'width_cm.numeric'        => 'Lebar harus berupa angka.',
            'height_cm.numeric'       => 'Tinggi harus berupa angka.',
            'weight_kg.numeric'       => 'Berat harus berupa angka.',
            'min_stock.integer'       => 'Batas minimum stok harus berupa angka bulat.',
            'min_stock.min'           => 'Batas minimum stok tidak boleh bernilai negatif.',
            'image.image'             => 'File foto produk harus berupa file gambar.',
            'image.mimes'             => 'Format foto yang didukung: JPG, JPEG, PNG, WEBP, atau SVG.',
            'image.max'               => 'Ukuran foto produk maksimal 3MB.',
        ]);

        $categoryId = $request->category_id;
        $categoryName = null;
        if ($categoryId) {
            $catModel = ProductCategory::find($categoryId);
            $categoryName = $catModel?->name;
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        Product::create([
            'sku'            => trim($request->sku),
            'name'           => $request->name,
            'category_id'    => $categoryId,
            'category'       => $categoryName,
            'unit'           => $request->unit,
            'purchase_price' => $request->purchase_price ?? 0,
            'sell_price'     => $request->sell_price ?? 0,
            'price_online'   => $request->filled('price_online') ? $request->price_online : null,
            'price_offline'  => $request->filled('price_offline') ? $request->price_offline : null,
            'length_cm'      => $request->filled('length_cm') ? $request->length_cm : null,
            'width_cm'       => $request->filled('width_cm') ? $request->width_cm : null,
            'height_cm'      => $request->filled('height_cm') ? $request->height_cm : null,
            'weight_kg'      => $request->filled('weight_kg') ? $request->weight_kg : null,
            'min_stock'      => $request->min_stock ?? 0,
            'is_active'      => $request->boolean('is_active', true),
            'notes'          => $request->notes,
            'image'          => $imagePath,
        ]);

        return redirect()->route('master.products.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    public function show(Product $product): View
    {
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        $warehouseStocks = $warehouses->map(function ($wh) use ($product) {
            return [
                'warehouse'  => $wh,
                'on_hand'    => $product->onHandStock($wh->id),
                'reserved'   => $product->reservedStock($wh->id),
                'available'  => $product->availableStock($wh->id),
                'quarantine' => $product->quarantineStock($wh->id),
            ];
        });

        $totalOnHand     = $product->onHandStock();
        $totalReserved   = $product->reservedStock();
        $totalAvailable  = $product->availableStock();
        $totalIncoming   = $product->incomingStock();
        $totalQuarantine = $product->quarantineStock();
        $totalBackorder  = $product->backorderStock();

        $recentMovements = $product->stockMovements()
            ->with(['warehouse', 'user'])
            ->latest('movement_date')
            ->latest('id')
            ->limit(10)
            ->get();

        $recentSalesItems = $product->salesOrderItems()
            ->with(['salesOrder.customer'])
            ->whereHas('salesOrder')
            ->latest('id')
            ->limit(10)
            ->get();

        $recentPurchaseItems = $product->purchaseOrderItems()
            ->with(['purchaseOrder.supplier'])
            ->whereHas('purchaseOrder')
            ->latest('id')
            ->limit(10)
            ->get();

        return view('master.products.show', compact(
            'product',
            'warehouseStocks',
            'totalOnHand',
            'totalReserved',
            'totalAvailable',
            'totalIncoming',
            'totalQuarantine',
            'totalBackorder',
            'recentMovements',
            'recentSalesItems',
            'recentPurchaseItems'
        ));
    }

    public function edit(Product $product): View
    {
        $categories = ProductCategory::where('is_active', true)->orderBy('name')->get();
        return view('master.products.create', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->sanitizeNumericInputs($request);

        $request->merge(['sku' => $request->filled('sku') ? trim($request->sku) : $product->sku]);

        $existingProduct = Product::where('sku', $request->sku)->where('id', '!=', $product->id)->first();
            
        $customSkuMessage = $existingProduct 
            ? "Kode SKU \"{$request->sku}\" sudah digunakan oleh produk \"{$existingProduct->name}\". Setiap produk wajib memiliki kode SKU yang unik."
            : 'Kode SKU ":input" sudah terdaftar pada sistem. Gunakan kode SKU yang berbeda.';

        $request->validate([
            'sku'            => 'required|string|max:50|unique:products,sku,' . $product->id,
            'name'           => 'required|string|max:255',
            'category_id'    => 'required|exists:product_categories,id',
            'unit'           => 'required|string|max:20',
            'purchase_price' => 'nullable|numeric|min:0',
            'sell_price'     => 'nullable|numeric|min:0',
            'price_online'   => 'nullable|numeric|min:0',
            'price_offline'  => 'nullable|numeric|min:0',
            'length_cm'      => 'nullable|numeric|min:0',
            'width_cm'       => 'nullable|numeric|min:0',
            'height_cm'      => 'nullable|numeric|min:0',
            'weight_kg'      => 'nullable|numeric|min:0',
            'min_stock'      => 'nullable|integer|min:0',
            'image'          => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:3072',
        ], [
            'sku.required'            => 'Kode SKU produk wajib diisi.',
            'sku.unique'              => $customSkuMessage,
            'name.required'           => 'Nama produk wajib diisi.',
            'category_id.required'    => 'Kategori produk wajib dipilih.',
            'category_id.exists'      => 'Kategori produk yang dipilih tidak valid.',
            'unit.required'           => 'Satuan (unit) produk wajib diisi (contoh: pcs, box, kg).',
            'purchase_price.numeric'  => 'Harga beli harus berupa angka.',
            'purchase_price.min'      => 'Harga beli tidak boleh bernilai negatif.',
            'sell_price.numeric'      => 'Harga jual harus berupa angka.',
            'sell_price.min'          => 'Harga jual tidak boleh bernilai negatif.',
            'price_online.numeric'    => 'Harga online harus berupa angka.',
            'price_online.min'        => 'Harga online tidak boleh bernilai negatif.',
            'price_offline.numeric'   => 'Harga offline harus berupa angka.',
            'price_offline.min'       => 'Harga offline tidak boleh bernilai negatif.',
            'length_cm.numeric'       => 'Panjang harus berupa angka.',
            'width_cm.numeric'        => 'Lebar harus berupa angka.',
            'height_cm.numeric'       => 'Tinggi harus berupa angka.',
            'weight_kg.numeric'       => 'Berat harus berupa angka.',
            'min_stock.integer'       => 'Batas minimum stok harus berupa angka bulat.',
            'min_stock.min'           => 'Batas minimum stok tidak boleh bernilai negatif.',
            'image.image'             => 'File foto produk harus berupa file gambar.',
            'image.mimes'             => 'Format foto yang didukung: JPG, JPEG, PNG, WEBP, atau SVG.',
            'image.max'               => 'Ukuran foto produk maksimal 3MB.',
        ]);

        $categoryId = $request->category_id;
        $categoryName = null;
        if ($categoryId) {
            $catModel = ProductCategory::find($categoryId);
            $categoryName = $catModel?->name;
        }

        $imagePath = $product->image;
        if ($request->hasFile('image')) {
            // Hapus gambar lama jika ada
            if ($product->image && Storage::disk('public')->exists($product->image)) {
                Storage::disk('public')->delete($product->image);
            }
            $imagePath = $request->file('image')->store('products', 'public');
        } elseif ($request->boolean('remove_image')) {
            if ($product->image && Storage::disk('public')->exists($product->image)) {
                Storage::disk('public')->delete($product->image);
            }
            $imagePath = null;
        }

        $product->update([
            'sku'            => trim($request->sku),
            'name'           => $request->name,
            'category_id'    => $categoryId,
            'category'       => $categoryName,
            'unit'           => $request->unit,
            'purchase_price' => $request->purchase_price ?? 0,
            'sell_price'     => $request->sell_price ?? 0,
            'price_online'   => $request->filled('price_online') ? $request->price_online : null,
            'price_offline'  => $request->filled('price_offline') ? $request->price_offline : null,
            'length_cm'      => $request->filled('length_cm') ? $request->length_cm : null,
            'width_cm'       => $request->filled('width_cm') ? $request->width_cm : null,
            'height_cm'      => $request->filled('height_cm') ? $request->height_cm : null,
            'weight_kg'      => $request->filled('weight_kg') ? $request->weight_kg : null,
            'min_stock'      => $request->min_stock ?? 0,
            'is_active'      => $request->boolean('is_active'),
            'notes'          => $request->notes,
            'image'          => $imagePath,
        ]);

        return redirect()->route('master.products.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    public function toggleStatus(Product $product): RedirectResponse
    {
        $product->update([
            'is_active' => !$product->is_active,
        ]);

        $statusLabel = $product->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Status produk \"{$product->name}\" berhasil {$statusLabel}.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        // Cek apakah produk terkait dengan riwayat transaksi atau pergerakan stok
        $hasMovements      = $product->stockMovements()->exists();
        $hasSalesOrders    = $product->salesOrderItems()->exists();
        $hasPurchaseOrders = $product->purchaseOrderItems()->exists();
        $hasDemands        = $product->procurementDemands()->exists();

        if ($hasMovements || $hasSalesOrders || $hasPurchaseOrders || $hasDemands) {
            return back()->with('error', "Produk \"{$product->name}\" ({$product->sku}) tidak dapat dihapus karena sudah memiliki riwayat transaksi/stok. Anda dapat menonaktifkan produk ini sebagai gantinya.");
        }

        try {
            $productName = $product->name;
            if ($product->image && Storage::disk('public')->exists($product->image)) {
                Storage::disk('public')->delete($product->image);
            }
            $product->delete();
            return redirect()->route('master.products.index')
                ->with('success', "Produk \"{$productName}\" berhasil dihapus.");
        } catch (\Exception $e) {
            return back()->with('error', "Gagal menghapus produk: " . $e->getMessage());
        }
    }

    /**
     * Sanitasi format input mata uang dan desimal (titik ribuan & koma desimal Indonesia)
     * sebelum masuk ke validasi Laravel dan penyimpanan database.
     */
    private function sanitizeNumericInputs(Request $request): void
    {
        $sanitizeCurrency = function ($val) {
            if ($val === null || $val === '') return null;
            if (is_numeric($val)) return (float)$val;
            $cleaned = str_replace('.', '', (string)$val);
            $cleaned = str_replace(',', '.', $cleaned);
            return is_numeric($cleaned) ? (float)$cleaned : 0;
        };

        $sanitizeInteger = function ($val) {
            if ($val === null || $val === '') return 0;
            if (is_numeric($val)) return (int)$val;
            $cleaned = str_replace(['.', ','], '', (string)$val);
            return is_numeric($cleaned) ? (int)$cleaned : 0;
        };

        $mergeData = [];
        if ($request->has('purchase_price')) {
            $mergeData['purchase_price'] = $sanitizeCurrency($request->purchase_price) ?? 0;
        }
        if ($request->has('sell_price')) {
            $mergeData['sell_price'] = $sanitizeCurrency($request->sell_price) ?? 0;
        }
        if ($request->has('price_online')) {
            $mergeData['price_online'] = $request->filled('price_online') ? $sanitizeCurrency($request->price_online) : null;
        }
        if ($request->has('price_offline')) {
            $mergeData['price_offline'] = $request->filled('price_offline') ? $sanitizeCurrency($request->price_offline) : null;
        }
        if ($request->has('min_stock')) {
            $mergeData['min_stock'] = $sanitizeInteger($request->min_stock);
        }
        if ($request->has('length_cm')) {
            $mergeData['length_cm'] = $request->filled('length_cm') ? $sanitizeCurrency($request->length_cm) : null;
        }
        if ($request->has('width_cm')) {
            $mergeData['width_cm'] = $request->filled('width_cm') ? $sanitizeCurrency($request->width_cm) : null;
        }
        if ($request->has('height_cm')) {
            $mergeData['height_cm'] = $request->filled('height_cm') ? $sanitizeCurrency($request->height_cm) : null;
        }
        if ($request->has('weight_kg')) {
            $mergeData['weight_kg'] = $request->filled('weight_kg') ? $sanitizeCurrency($request->weight_kg) : null;
        }

        $request->merge($mergeData);
    }
}

