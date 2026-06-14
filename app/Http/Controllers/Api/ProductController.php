<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * ProductController — ApexPOS Engine
 *
 * Menangani operasi CRUD untuk Master Produk.
 * Semua query otomatis terfilter per tenant berkat BelongsToTenant trait
 * yang terpasang di model Product — tidak ada risiko data bocor antar tenant.
 *
 * Endpoints:
 * - GET  /api/products        → index()  : Daftar semua produk tenant
 * - POST /api/products        → store()  : Tambah produk baru (auto-create inventory)
 * - GET  /api/products/{id}   → show()   : Detail produk + inventori semua outlet
 * - PUT  /api/products/{id}   → update() : Update data produk
 * - DEL  /api/products/{id}   → destroy(): Soft-delete produk
 */
class ProductController extends Controller
{
    /**
     * Daftar Semua Produk Tenant
     *
     * Mengembalikan seluruh produk milik tenant yang sedang login.
     * TenantScope aktif secara otomatis — data tenant lain tidak akan muncul.
     *
     * Mendukung filter via query string:
     * - ?category=minuman         → filter berdasarkan kategori
     * - ?active=1                 → hanya produk aktif
     * - ?search=kopi              → pencarian nama/sku
     * - ?with_stock=1             → sertakan data stok per outlet
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $query = Product::query();

        // Filter kategori
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // Filter status aktif
        if ($request->filled('active')) {
            $query->where('is_active', (bool) $request->active);
        }

        // Pencarian nama atau SKU
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // Sertakan data stok per outlet jika diminta
        if ($request->boolean('with_stock')) {
            $query->with(['inventories.outlet:id,name,type']);
        }

        $products = $query->latest()->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar produk berhasil diambil.',
            'meta'    => [
                'total'     => $products->count(),
                'tenant_id' => auth()->user()->tenant_id,
            ],
            'data'    => $products->map(function (Product $product) use ($request) {
                $result = [
                    'id'            => $product->id,
                    'sku'           => $product->sku,
                    'name'          => $product->name,
                    'category'      => $product->category,
                    'unit'          => $product->unit,
                    'base_price'    => (float) $product->base_price,
                    'selling_price' => (float) $product->selling_price,
                    'profit'        => (float) $product->profit_per_unit,
                    'margin'        => $product->margin_percent,
                    'is_active'     => $product->is_active,
                    'description'   => $product->description,
                    'image_url'     => $product->image_path
                        ? asset('storage/' . $product->image_path)
                        : null,
                    'created_at'    => $product->created_at?->format('Y-m-d H:i:s'),
                ];

                if ($request->boolean('with_stock')) {
                    $result['stock_per_outlet'] = $product->inventories->map(fn ($inv) => [
                        'outlet_id'     => $inv->outlet_id,
                        'outlet_name'   => $inv->outlet->name ?? null,
                        'outlet_type'   => $inv->outlet->type ?? null,
                        'stock'         => $inv->stock,
                        'minimum_stock' => $inv->minimum_stock,
                        'is_low_stock'  => $inv->isLowStock(),
                    ]);
                }

                return $result;
            }),
        ], 200);
    }

    /**
     * Tambah Produk Baru
     *
     * Menyimpan produk baru milik tenant yang sedang login.
     * Setelah produk berhasil disimpan, event `created` di model Product
     * akan otomatis membuatkan baris Inventory (stock = 0) di SETIAP outlet
     * milik tenant tersebut — tanpa perlu kode tambahan di sini.
     *
     * Logika otomasi stok sepenuhnya berada di model Product::booted().
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        // =====================================================================
        // VALIDASI INPUT
        // =====================================================================
        $validated = $request->validate([
            'sku'           => [
                'required',
                'string',
                'max:100',
                // SKU harus unik per tenant (bukan global) — cek di scope tenant
                'unique:products,sku',
            ],
            'name'          => [
                'required',
                'string',
                'min:2',
                'max:200',
            ],
            'base_price'    => [
                'required',
                'numeric',
                'min:0',
            ],
            'selling_price' => [
                'required',
                'numeric',
                'min:0',
                // Harga jual harus lebih besar atau sama dengan harga pokok
                'gte:base_price',
            ],
            'category'      => [
                'nullable',
                'string',
                'max:100',
            ],
            'unit'          => [
                'nullable',
                'string',
                'max:50',
            ],
            'description'   => [
                'nullable',
                'string',
                'max:1000',
            ],
            'is_active'     => [
                'nullable',
                'boolean',
            ],
        ], [
            'sku.required'              => 'SKU produk wajib diisi.',
            'sku.unique'                => 'SKU ini sudah digunakan. Gunakan SKU lain.',
            'name.required'             => 'Nama produk wajib diisi.',
            'name.min'                  => 'Nama produk minimal 2 karakter.',
            'base_price.required'       => 'Harga pokok wajib diisi.',
            'base_price.min'            => 'Harga pokok tidak boleh negatif.',
            'selling_price.required'    => 'Harga jual wajib diisi.',
            'selling_price.min'         => 'Harga jual tidak boleh negatif.',
            'selling_price.gte'         => 'Harga jual tidak boleh lebih kecil dari harga pokok.',
        ]);

        // =====================================================================
        // SIMPAN PRODUK
        // tenant_id otomatis dari BelongsToTenant trait (auto-fill via event creating)
        // Setelah create() selesai, event `created` di Product::booted() akan
        // otomatis membuat Inventory di semua outlet tenant ini.
        // =====================================================================
        $product = Product::create([
            'sku'           => strtoupper($validated['sku']),
            'name'          => $validated['name'],
            'base_price'    => $validated['base_price'],
            'selling_price' => $validated['selling_price'],
            'category'      => $validated['category'] ?? null,
            'unit'          => $validated['unit'] ?? 'pcs',
            'description'   => $validated['description'] ?? null,
            'is_active'     => $validated['is_active'] ?? true,
        ]);

        // Load inventori yang baru saja dibuat otomatis
        $product->load(['inventories.outlet:id,name,type']);

        Log::info('Produk baru ditambahkan.', [
            'product_id' => $product->id,
            'sku'        => $product->sku,
            'name'       => $product->name,
            'tenant_id'  => $product->tenant_id,
            'inventories_created' => $product->inventories->count(),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Produk \"{$product->name}\" berhasil ditambahkan. Inventori otomatis dibuat di {$product->inventories->count()} outlet.",
            'data'    => [
                'product'    => [
                    'id'            => $product->id,
                    'sku'           => $product->sku,
                    'name'          => $product->name,
                    'category'      => $product->category,
                    'unit'          => $product->unit,
                    'base_price'    => (float) $product->base_price,
                    'selling_price' => (float) $product->selling_price,
                    'profit'        => (float) $product->profit_per_unit,
                    'margin'        => $product->margin_percent,
                    'is_active'     => $product->is_active,
                    'description'   => $product->description,
                    'tenant_id'     => $product->tenant_id,
                    'created_at'    => $product->created_at?->format('Y-m-d H:i:s'),
                ],
                'inventories' => $product->inventories->map(fn ($inv) => [
                    'id'            => $inv->id,
                    'outlet_id'     => $inv->outlet_id,
                    'outlet_name'   => $inv->outlet->name ?? null,
                    'outlet_type'   => $inv->outlet->type ?? null,
                    'stock'         => $inv->stock,
                    'minimum_stock' => $inv->minimum_stock,
                    'is_low_stock'  => $inv->isLowStock(),
                    'is_out'        => $inv->isOutOfStock(),
                ]),
            ],
        ], 201);
    }

    /**
     * Detail Produk + Stok Semua Outlet
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $product = Product::with(['inventories.outlet:id,name,type'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Detail produk berhasil diambil.',
            'data'    => [
                'product'    => [
                    'id'            => $product->id,
                    'sku'           => $product->sku,
                    'name'          => $product->name,
                    'category'      => $product->category,
                    'unit'          => $product->unit,
                    'base_price'    => (float) $product->base_price,
                    'selling_price' => (float) $product->selling_price,
                    'profit'        => (float) $product->profit_per_unit,
                    'margin'        => $product->margin_percent,
                    'is_active'     => $product->is_active,
                    'description'   => $product->description,
                    'total_stock'   => $product->inventories->sum('stock'),
                    'created_at'    => $product->created_at?->format('Y-m-d H:i:s'),
                ],
                'inventories' => $product->inventories->map(fn ($inv) => [
                    'id'            => $inv->id,
                    'outlet_id'     => $inv->outlet_id,
                    'outlet_name'   => $inv->outlet->name ?? null,
                    'outlet_type'   => $inv->outlet->type ?? null,
                    'stock'         => $inv->stock,
                    'minimum_stock' => $inv->minimum_stock,
                    'is_low_stock'  => $inv->isLowStock(),
                    'is_out'        => $inv->isOutOfStock(),
                ]),
            ],
        ], 200);
    }

    /**
     * Update Data Produk
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int                       $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'sku'           => ['sometimes', 'string', 'max:100', 'unique:products,sku,' . $id],
            'name'          => ['sometimes', 'string', 'min:2', 'max:200'],
            'base_price'    => ['sometimes', 'numeric', 'min:0'],
            'selling_price' => ['sometimes', 'numeric', 'min:0'],
            'category'      => ['nullable', 'string', 'max:100'],
            'unit'          => ['nullable', 'string', 'max:50'],
            'description'   => ['nullable', 'string', 'max:1000'],
            'is_active'     => ['nullable', 'boolean'],
        ]);

        if (isset($validated['sku'])) {
            $validated['sku'] = strtoupper($validated['sku']);
        }

        $product->update($validated);

        return response()->json([
            'success' => true,
            'message' => "Produk \"{$product->name}\" berhasil diperbarui.",
            'data'    => [
                'id'            => $product->id,
                'sku'           => $product->sku,
                'name'          => $product->name,
                'base_price'    => (float) $product->base_price,
                'selling_price' => (float) $product->selling_price,
                'is_active'     => $product->is_active,
                'updated_at'    => $product->updated_at?->format('Y-m-d H:i:s'),
            ],
        ], 200);
    }

    /**
     * Hapus Produk (Soft Delete)
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        $product = Product::findOrFail($id);
        $name    = $product->name;

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => "Produk \"{$name}\" berhasil dihapus.",
            'data'    => null,
        ], 200);
    }
}
