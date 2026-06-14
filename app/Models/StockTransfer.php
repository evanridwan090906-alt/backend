<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model StockTransfer — ApexPOS Engine
 *
 * Merepresentasikan satu sesi pengiriman/transfer stok antar-outlet.
 * Setiap transfer memiliki outlet asal (from) dan tujuan (to), dan bisa
 * membawa banyak jenis produk sekaligus (lihat StockTransferDetail).
 *
 * Alur status transfer:
 *   pending → in_transit → received | cancelled
 *
 * @property string      $tenant_id
 * @property int         $from_outlet_id  ID outlet asal/pengirim
 * @property int         $to_outlet_id    ID outlet tujuan/penerima
 * @property int|null    $courier_id      ID user kurir yang mengirimkan
 * @property int|null    $vehicle_id      ID kendaraan yang digunakan
 * @property string      $status          pending|in_transit|received|cancelled
 * @property string|null $transfer_date   Tanggal transfer dikirimkan
 * @property string|null $received_date   Tanggal transfer diterima
 * @property string|null $notes           Catatan tambahan
 */
class StockTransfer extends Model
{
    use HasFactory;
    use BelongsToTenant;
    use SoftDeletes;

    /**
     * Nama tabel yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'stock_transfers';

    /**
     * Kolom-kolom yang diperbolehkan untuk mass assignment.
     *
     * @var array<string>
     */
    protected $fillable = [
        'tenant_id',
        'from_outlet_id',
        'to_outlet_id',
        'courier_id',
        'vehicle_id',
        'status',
        'transfer_date',
        'received_date',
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
            'transfer_date' => 'date',
            'received_date' => 'date',
        ];
    }

    // =========================================================================
    // RELASI ELOQUENT
    // =========================================================================

    /**
     * Relasi: StockTransfer -> StockTransferDetails (One-to-Many)
     *
     * Satu transfer bisa membawa banyak jenis produk.
     *
     * Contoh:
     *   $transfer->details
     *   $transfer->details()->with('product')->get()
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function details(): HasMany
    {
        return $this->hasMany(
            related: StockTransferDetail::class,
            foreignKey: 'stock_transfer_id',
            localKey: 'id'
        );
    }

    /**
     * Relasi: StockTransfer -> Outlet Asal (Many-to-One)
     *
     * Outlet yang mengirimkan stok.
     *
     * Contoh:
     *   $transfer->fromOutlet->name
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function fromOutlet(): BelongsTo
    {
        return $this->belongsTo(
            related: Outlet::class,
            foreignKey: 'from_outlet_id',
            ownerKey: 'id'
        );
    }

    /**
     * Relasi: StockTransfer -> Outlet Tujuan (Many-to-One)
     *
     * Outlet yang menerima stok.
     *
     * Contoh:
     *   $transfer->toOutlet->name
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function toOutlet(): BelongsTo
    {
        return $this->belongsTo(
            related: Outlet::class,
            foreignKey: 'to_outlet_id',
            ownerKey: 'id'
        );
    }

    /**
     * Relasi: StockTransfer -> User Kurir (Many-to-One, Nullable)
     *
     * User yang bertanggung jawab mengantarkan transfer ini.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function courier(): BelongsTo
    {
        return $this->belongsTo(
            related: User::class,
            foreignKey: 'courier_id',
            ownerKey: 'id'
        );
    }

    // =========================================================================
    // HELPER METHODS
    // =========================================================================

    /**
     * Cek apakah transfer masih dalam status pending.
     *
     * @return bool
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Cek apakah transfer sedang dalam perjalanan.
     *
     * @return bool
     */
    public function isInTransit(): bool
    {
        return $this->status === 'in_transit';
    }

    /**
     * Cek apakah transfer sudah diterima oleh outlet tujuan.
     *
     * @return bool
     */
    public function isReceived(): bool
    {
        return $this->status === 'received';
    }

    /**
     * Cek apakah transfer dibatalkan.
     *
     * @return bool
     */
    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }
}
