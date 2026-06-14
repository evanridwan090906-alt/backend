<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model StockTransferDetail — ApexPOS Engine
 *
 * Merepresentasikan satu baris item dalam sebuah StockTransfer.
 * Setiap baris mencatat satu produk: berapa yang diminta dan berapa yang
 * benar-benar dikirimkan (bisa berbeda karena stok tidak mencukupi).
 *
 * Model ini TIDAK menggunakan BelongsToTenant karena:
 * - Sudah terisolasi via relasi ke StockTransfer yang punya tenant_id
 * - Query biasanya dilakukan melalui StockTransfer, bukan langsung
 *
 * @property int $stock_transfer_id  FK ke stock_transfers
 * @property int $product_id         FK ke products
 * @property int $quantity_requested Jumlah yang diminta outlet tujuan
 * @property int $quantity_sent      Jumlah aktual yang dikirimkan
 */
class StockTransferDetail extends Model
{
    use HasFactory;

    /**
     * Nama tabel yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'stock_transfer_details';

    /**
     * Kolom-kolom yang diperbolehkan untuk mass assignment.
     *
     * @var array<string>
     */
    protected $fillable = [
        'stock_transfer_id',
        'product_id',
        'quantity_requested',
        'quantity_sent',
    ];

    /**
     * Casting tipe data untuk atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity_requested' => 'integer',
            'quantity_sent'      => 'integer',
        ];
    }

    // =========================================================================
    // RELASI ELOQUENT
    // =========================================================================

    /**
     * Relasi: StockTransferDetail -> StockTransfer (Many-to-One)
     *
     * Detail ini milik satu transfer.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function stockTransfer(): BelongsTo
    {
        return $this->belongsTo(
            related: StockTransfer::class,
            foreignKey: 'stock_transfer_id',
            ownerKey: 'id'
        );
    }

    /**
     * Relasi: StockTransferDetail -> Product (Many-to-One)
     *
     * Produk yang dipindahkan dalam baris ini.
     *
     * Contoh:
     *   $detail->product->name
     *   $detail->product->sku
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

    // =========================================================================
    // HELPER METHODS
    // =========================================================================

    /**
     * Cek apakah jumlah yang dikirim kurang dari yang diminta (partial).
     *
     * @return bool
     */
    public function isPartial(): bool
    {
        return $this->quantity_sent < $this->quantity_requested;
    }

    /**
     * Hitung selisih antara yang diminta vs yang dikirim.
     *
     * @return int
     */
    public function getShortfallAttribute(): int
    {
        return max(0, $this->quantity_requested - $this->quantity_sent);
    }
}
