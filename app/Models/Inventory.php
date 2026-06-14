<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model Inventory — ApexPOS Engine
 *
 * Merepresentasikan kartu stok untuk satu kombinasi unik produk + outlet.
 * Setiap baris di tabel ini mencatat berapa unit sebuah produk tersedia
 * di sebuah outlet tertentu.
 *
 * Dibuat otomatis oleh event `created` di model Product setiap kali
 * produk baru ditambahkan ke sistem (stock awal = 0).
 *
 * Stok berubah melalui:
 * - StockMutation : Penyesuaian stok manual (opname, koreksi, dll)
 * - StockTransfer : Transfer stok masuk/keluar antar outlet
 * - Transaction   : Penjualan (stok berkurang otomatis)
 *
 * @property string $tenant_id     UUID Foreign Key ke tenants
 * @property int    $outlet_id     Foreign Key ke outlets
 * @property int    $product_id    Foreign Key ke products
 * @property int    $stock         Jumlah stok tersedia saat ini
 * @property int    $minimum_stock Batas minimum stok (trigger low-stock alert)
 */
class Inventory extends Model
{
    use HasFactory;
    use BelongsToTenant;
    use SoftDeletes;

    /**
     * Nama tabel yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'inventories';

    /**
     * Kolom-kolom yang diperbolehkan untuk mass assignment.
     *
     * @var array<string>
     */
    protected $fillable = [
        'tenant_id',
        'outlet_id',
        'product_id',
        'stock',
        'minimum_stock',
    ];

    /**
     * Casting tipe data untuk atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stock'         => 'integer',
            'minimum_stock' => 'integer',
        ];
    }

    // =========================================================================
    // RELASI ELOQUENT
    // =========================================================================

    /**
     * Relasi: Inventory -> Product (Many-to-One)
     *
     * Setiap kartu stok terikat ke satu produk.
     *
     * Contoh:
     *   $inventory->product->name
     *   $inventory->product->selling_price
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(
            related: Product::class,
            foreignKey: 'product_id',
            ownerKey: 'id'
        );
    }

    /**
     * Relasi: Inventory -> Outlet (Many-to-One)
     *
     * Setiap kartu stok terikat ke satu outlet.
     *
     * Contoh:
     *   $inventory->outlet->name
     *   $inventory->outlet->type
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function outlet(): BelongsTo
    {
        return $this->belongsTo(
            related: Outlet::class,
            foreignKey: 'outlet_id',
            ownerKey: 'id'
        );
    }

    /**
     * Relasi: Inventory -> Tenant (Many-to-One)
     *
     * Setiap kartu stok terikat ke satu tenant.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(
            related: Tenant::class,
            foreignKey: 'tenant_id',
            ownerKey: 'id'
        );
    }

    // =========================================================================
    // HELPER METHODS
    // =========================================================================

    /**
     * Cek apakah stok sedang di bawah atau sama dengan minimum_stock (low-stock).
     *
     * @return bool
     */
    public function isLowStock(): bool
    {
        return $this->stock <= $this->minimum_stock;
    }

    /**
     * Cek apakah stok habis (out of stock).
     *
     * @return bool
     */
    public function isOutOfStock(): bool
    {
        return $this->stock <= 0;
    }

    /**
     * Tambah stok (untuk penerimaan barang / stock transfer masuk).
     *
     * @param  int  $qty  Jumlah unit yang ditambahkan
     * @return $this
     */
    public function addStock(int $qty): static
    {
        $this->increment('stock', $qty);
        return $this;
    }

    /**
     * Kurangi stok (untuk penjualan / stock transfer keluar).
     * Melempar exception jika stok tidak mencukupi.
     *
     * @param  int  $qty  Jumlah unit yang dikurangi
     * @return $this
     * @throws \RuntimeException
     */
    public function deductStock(int $qty): static
    {
        if ($this->stock < $qty) {
            throw new \RuntimeException(
                "Stok tidak mencukupi. Stok tersedia: {$this->stock}, dibutuhkan: {$qty}."
            );
        }

        $this->decrement('stock', $qty);
        return $this;
    }

    /**
     * Scope query untuk inventory dengan stok di bawah minimum (low-stock).
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeLowStock($query)
    {
        return $query->whereColumn('stock', '<=', 'minimum_stock');
    }

    /**
     * Scope query untuk inventory dengan stok habis (out of stock).
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOutOfStock($query)
    {
        return $query->where('stock', '<=', 0);
    }

    /**
     * Scope query untuk outlet tertentu.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  int                                    $outletId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForOutlet($query, int $outletId)
    {
        return $query->where('outlet_id', $outletId);
    }
}
