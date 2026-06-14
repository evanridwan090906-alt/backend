<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model TransactionDetail — ApexPOS Engine
 *
 * Merepresentasikan satu baris item dalam sebuah transaksi kasir.
 * Setiap baris mencatat: produk, jumlah, harga saat terjual, dan subtotal.
 *
 * Penting: `price_at_sale` menyimpan harga jual pada saat transaksi terjadi.
 * Ini penting karena harga produk bisa berubah di masa depan, tetapi riwayat
 * transaksi harus tetap mencerminkan harga asli saat penjualan.
 *
 * @property int   $transaction_id  FK ke transactions
 * @property int   $product_id      FK ke products
 * @property int   $quantity        Jumlah unit yang dibeli
 * @property float $price_at_sale   Harga jual saat transaksi (snapshot)
 * @property float $subtotal        quantity × price_at_sale
 */
class TransactionDetail extends Model
{
    use HasFactory;

    protected $table = 'transaction_details';

    protected $fillable = [
        'transaction_id',
        'product_id',
        'quantity',
        'price_at_sale',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'quantity'      => 'integer',
            'price_at_sale' => 'decimal:2',
            'subtotal'      => 'decimal:2',
        ];
    }

    // =========================================================================
    // RELASI ELOQUENT
    // =========================================================================

    /**
     * Relasi: TransactionDetail -> Transaction (Many-to-One)
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(
            related: Transaction::class,
            foreignKey: 'transaction_id',
            ownerKey: 'id'
        );
    }

    /**
     * Relasi: TransactionDetail -> Product (Many-to-One)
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
     * Format subtotal sebagai rupiah.
     *
     * @return string
     */
    public function getSubtotalFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->subtotal, 0, ',', '.');
    }

    /**
     * Format price_at_sale sebagai rupiah.
     *
     * @return string
     */
    public function getPriceFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->price_at_sale, 0, ',', '.');
    }
}
