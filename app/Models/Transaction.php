<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model Transaction — ApexPOS Engine
 *
 * Merepresentasikan satu sesi transaksi kasir (Point of Sale).
 * Setiap transaksi terikat ke satu outlet, satu kasir (user),
 * dan bisa mencakup banyak item produk (lihat TransactionDetail).
 *
 * Alur transaksi:
 * 1. Kasir memindai/memilih produk → items masuk ke array
 * 2. Sistem menghitung total, diskon, pajak, grand total, dan kembalian
 * 3. Stok di outlet berkurang secara otomatis per item terjual
 * 4. Mutasi stok dicatat di stock_mutations (type: sale)
 * 5. Transaksi & detail disimpan dalam satu DB Transaction
 *
 * Kalkulasi:
 *   total_amount    = Σ (qty × selling_price) per item
 *   discount_amount = Diskon yang diberikan kasir/promo
 *   taxable_amount  = total_amount - discount_amount
 *   tax_amount      = taxable_amount × 11% (PPN)
 *   grand_total     = taxable_amount + tax_amount
 *   change_amount   = paid_amount - grand_total
 *
 * @property string  $tenant_id
 * @property int     $outlet_id
 * @property int     $user_id         Kasir yang memproses transaksi
 * @property string  $invoice_number  Nomor invoice unik (INV-YYYYMMDD-XXXX)
 * @property float   $total_amount    Total sebelum diskon dan pajak
 * @property float   $discount_amount Nominal diskon
 * @property float   $tax_amount      PPN 11%
 * @property float   $grand_total     Total akhir yang harus dibayar
 * @property string  $payment_method  cash|qris|transfer|card
 * @property float   $paid_amount     Uang yang dibayarkan pelanggan
 * @property float   $change_amount   Kembalian (paid_amount - grand_total)
 * @property string  $status          completed|cancelled|refunded
 */
class Transaction extends Model
{
    use HasFactory;
    use BelongsToTenant;
    use SoftDeletes;

    protected $table = 'transactions';

    protected $fillable = [
        'tenant_id',
        'outlet_id',
        'user_id',
        'invoice_number',
        'total_amount',
        'discount_amount',
        'tax_amount',
        'grand_total',
        'payment_method',
        'paid_amount',
        'change_amount',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'total_amount'    => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount'      => 'decimal:2',
            'grand_total'     => 'decimal:2',
            'paid_amount'     => 'decimal:2',
            'change_amount'   => 'decimal:2',
        ];
    }

    // =========================================================================
    // RELASI ELOQUENT
    // =========================================================================

    /**
     * Relasi: Transaction -> TransactionDetails (One-to-Many)
     *
     * Satu transaksi bisa memiliki banyak item produk.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function details(): HasMany
    {
        return $this->hasMany(
            related: TransactionDetail::class,
            foreignKey: 'transaction_id',
            localKey: 'id'
        );
    }

    /**
     * Relasi: Transaction -> User Kasir (Many-to-One)
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(
            related: User::class,
            foreignKey: 'user_id',
            ownerKey: 'id'
        );
    }

    /**
     * Relasi: Transaction -> Outlet (Many-to-One)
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

    // =========================================================================
    // HELPER METHODS
    // =========================================================================

    /**
     * Cek apakah transaksi selesai/lunas.
     *
     * @return bool
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Cek apakah transaksi dibatalkan.
     *
     * @return bool
     */
    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    /**
     * Format grand_total sebagai rupiah.
     *
     * @return string
     */
    public function getGrandTotalFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->grand_total, 0, ',', '.');
    }

    /**
     * Format change_amount sebagai rupiah.
     *
     * @return string
     */
    public function getChangeFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->change_amount, 0, ',', '.');
    }
}
