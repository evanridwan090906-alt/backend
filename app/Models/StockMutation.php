<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model StockMutation — ApexPOS Engine
 *
 * Merepresentasikan satu baris riwayat perubahan stok (audit trail).
 * Setiap kali stok berubah — baik karena transfer, penjualan, atau opname —
 * sebuah baris StockMutation harus dicatat untuk keperluan audit dan
 * rekonsiliasi stok.
 *
 * Tipe mutasi (type):
 * - transfer_out   : Stok keluar karena dikirim ke outlet lain
 * - transfer_in    : Stok masuk karena diterima dari outlet lain
 * - sale           : Stok keluar karena terjual ke konsumen
 * - purchase       : Stok masuk karena pembelian dari supplier
 * - adjustment_add : Penyesuaian stok positif (koreksi opname)
 * - adjustment_sub : Penyesuaian stok negatif (koreksi opname)
 * - initial        : Stok awal saat produk pertama kali di-setup
 *
 * @property string      $tenant_id    UUID FK ke tenants
 * @property int         $outlet_id    FK outlet yang stoknya berubah
 * @property int         $product_id   FK produk yang stoknya berubah
 * @property int         $user_id      FK user yang melakukan mutasi
 * @property int         $quantity     Jumlah perubahan (selalu positif)
 * @property string      $type         Tipe mutasi (lihat daftar di atas)
 * @property int|null    $reference_id ID referensi (misal: stock_transfer_id)
 * @property string|null $notes        Catatan tambahan
 */
class StockMutation extends Model
{
    use HasFactory;
    use BelongsToTenant;

    /**
     * Nama tabel yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'stock_mutations';

    /**
     * Kolom-kolom yang diperbolehkan untuk mass assignment.
     *
     * @var array<string>
     */
    protected $fillable = [
        'tenant_id',
        'outlet_id',
        'product_id',
        'user_id',
        'quantity',
        'type',
        'reference_id',
        'notes',
    ];

    /**
     * Casting tipe data untuk atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity'     => 'integer',
            'reference_id' => 'integer',
        ];
    }

    // =========================================================================
    // RELASI ELOQUENT
    // =========================================================================

    /**
     * Relasi: StockMutation -> Product (Many-to-One)
     *
     * Produk yang stoknya berubah dalam mutasi ini.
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
     * Relasi: StockMutation -> Outlet (Many-to-One)
     *
     * Outlet yang stoknya terpengaruh.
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
     * Relasi: StockMutation -> User (Many-to-One)
     *
     * User yang melakukan atau memicu mutasi ini.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(
            related: User::class,
            foreignKey: 'user_id',
            ownerKey: 'id'
        );
    }

    // =========================================================================
    // HELPER METHODS & SCOPES
    // =========================================================================

    /**
     * Cek apakah mutasi ini merupakan pengeluaran stok.
     *
     * @return bool
     */
    public function isOutbound(): bool
    {
        return in_array($this->type, ['transfer_out', 'sale', 'adjustment_sub'], strict: true);
    }

    /**
     * Cek apakah mutasi ini merupakan pemasukan stok.
     *
     * @return bool
     */
    public function isInbound(): bool
    {
        return in_array($this->type, ['transfer_in', 'purchase', 'adjustment_add', 'initial'], strict: true);
    }

    /**
     * Scope: hanya mutasi tipe tertentu.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string                                 $type
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope: hanya mutasi untuk outlet tertentu.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  int                                    $outletId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForOutlet($query, int $outletId)
    {
        return $query->where('outlet_id', $outletId);
    }

    /**
     * Scope: hanya mutasi untuk produk tertentu.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  int                                    $productId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForProduct($query, int $productId)
    {
        return $query->where('product_id', $productId);
    }
}
