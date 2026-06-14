<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model Product — ApexPOS Engine
 *
 * Merepresentasikan satu item produk/barang yang dijual atau dikelola
 * stoknya oleh sebuah tenant (bisnis). Setiap produk terikat ke satu tenant
 * dan memiliki kartu stok (Inventory) di setiap outlet milik tenant tersebut.
 *
 * Fitur Otomasi:
 * Saat sebuah produk baru berhasil dibuat (event `created`), sistem secara
 * otomatis membuat baris Inventory (kartu stok) dengan stock = 0 untuk
 * SETIAP outlet yang dimiliki tenant tersebut. Ini memastikan setiap produk
 * baru langsung terdaftar di semua lokasi outlet tanpa perlu setup manual.
 *
 * @property string      $tenant_id
 * @property string      $sku           Stock Keeping Unit — kode produk unik per tenant
 * @property string      $name          Nama produk
 * @property float       $base_price    Harga pokok / harga beli
 * @property float       $selling_price Harga jual ke konsumen
 * @property bool        $is_active     Status keaktifan produk
 * @property string|null $unit          Satuan produk (pcs, kg, liter, dll)
 * @property string|null $description   Deskripsi produk
 * @property string|null $image_path    Path gambar produk di storage
 * @property string|null $category      Kategori produk
 */
class Product extends Model
{
    use HasFactory;
    use BelongsToTenant;
    use SoftDeletes;

    /**
     * Nama tabel yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'products';

    /**
     * Kolom-kolom yang diperbolehkan untuk mass assignment.
     *
     * @var array<string>
     */
    protected $fillable = [
        'tenant_id',
        'sku',
        'name',
        'base_price',
        'selling_price',
        'is_active',
        'unit',
        'description',
        'image_path',
        'category',
    ];

    /**
     * Casting tipe data untuk atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'base_price'    => 'decimal:2',
            'selling_price' => 'decimal:2',
            'is_active'     => 'boolean',
        ];
    }

    // =========================================================================
    // BOOT METHOD — Otomasi Event
    // =========================================================================

    /**
     * Otomasi Pembuatan Kartu Stok (Inventory) di Semua Outlet.
     *
     * Dipanggil otomatis oleh Laravel saat model di-boot.
     * Mendaftarkan event listener `created` yang akan berjalan setiap kali
     * sebuah produk baru berhasil disimpan ke database.
     *
     * Alur otomasi:
     * 1. Produk baru berhasil di-create → event `created` dipicu
     * 2. Sistem mencari semua outlet milik tenant produk tersebut
     * 3. Untuk setiap outlet, dibuat baris Inventory baru:
     *    - stock         = 0    (stok awal kosong, akan diisi via Stock Transfer)
     *    - minimum_stock = 5    (batas minimum sebelum notifikasi low-stock)
     *
     * Manfaat: Setiap produk baru otomatis "terdaftar" di semua lokasi outlet
     * tanpa perlu setup manual satu per satu oleh admin.
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::created(function (Product $product): void {
            // Ambil semua outlet milik tenant yang sama dengan produk ini
            $outlets = Outlet::where('tenant_id', $product->tenant_id)->get();

            // Buat kartu stok (Inventory) untuk setiap outlet
            foreach ($outlets as $outlet) {
                Inventory::create([
                    'tenant_id'     => $product->tenant_id,
                    'outlet_id'     => $outlet->id,
                    'product_id'    => $product->id,
                    'stock'         => 0,
                    'minimum_stock' => 5,
                ]);
            }
        });
    }

    // =========================================================================
    // RELASI ELOQUENT
    // =========================================================================

    /**
     * Relasi: Product -> Inventories (One-to-Many)
     *
     * Satu produk memiliki banyak kartu stok — satu per outlet.
     * Melalui relasi ini bisa diketahui total stok di semua outlet
     * atau stok di outlet tertentu.
     *
     * Contoh:
     *   $product->inventories                            // semua kartu stok
     *   $product->inventories()->where('outlet_id', 1)  // stok di outlet tertentu
     *   $product->inventories->sum('stock')             // total stok seluruh outlet
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function inventories(): HasMany
    {
        return $this->hasMany(
            related: Inventory::class,
            foreignKey: 'product_id',
            localKey: 'id'
        );
    }

    // =========================================================================
    // HELPER METHODS
    // =========================================================================

    /**
     * Kalkulasi margin keuntungan dalam persen.
     *
     * @return float|null
     */
    public function getMarginPercentAttribute(): ?float
    {
        if (! $this->base_price || $this->base_price == 0) {
            return null;
        }

        return round((($this->selling_price - $this->base_price) / $this->base_price) * 100, 2);
    }

    /**
     * Kalkulasi keuntungan per unit dalam nominal.
     *
     * @return float
     */
    public function getProfitPerUnitAttribute(): float
    {
        return $this->selling_price - $this->base_price;
    }

    /**
     * Scope query hanya untuk produk yang aktif.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope query untuk produk dengan kategori tertentu.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string                                 $category
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope query untuk produk yang low-stock di outlet tertentu.
     * Produk dianggap low-stock jika ada inventory dengan stock <= minimum_stock.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  int                                    $outletId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeLowStock($query, int $outletId)
    {
        return $query->whereHas('inventories', function ($q) use ($outletId) {
            $q->where('outlet_id', $outletId)
              ->whereColumn('stock', '<=', 'minimum_stock');
        });
    }
}
