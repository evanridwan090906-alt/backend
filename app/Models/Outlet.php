<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model Outlet — ApexPOS Engine
 *
 * Merepresentasikan lokasi fisik bisnis, baik berupa Gudang (warehouse)
 * maupun Toko Retail (store). Setiap outlet terikat ke satu tenant.
 *
 * Menggunakan trait BelongsToTenant untuk:
 * - Auto-filter query berdasarkan tenant_id user yang login
 * - Auto-fill tenant_id saat membuat outlet baru
 *
 * @property int         $id
 * @property string      $tenant_id   UUID Foreign Key ke tenants
 * @property string      $name        Nama outlet
 * @property string      $type        Tipe: warehouse|store
 * @property string|null $address     Alamat lengkap
 * @property string|null $city        Kota
 * @property string|null $province    Provinsi
 * @property string|null $postal_code Kode pos
 * @property string|null $phone       Nomor telepon
 * @property string|null $email       Email penanggung jawab
 * @property bool        $is_active   Status keaktifan outlet
 */
class Outlet extends Model
{
    use HasFactory;
    use BelongsToTenant;
    use SoftDeletes;

    /**
     * Nama tabel yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'outlets';

    /**
     * Kolom-kolom yang diperbolehkan untuk mass assignment.
     *
     * @var array<string>
     */
    protected $fillable = [
        'tenant_id',
        'name',
        'type',
        'address',
        'city',
        'province',
        'postal_code',
        'phone',
        'email',
        'is_active',
    ];

    /**
     * Casting tipe data untuk atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    // =========================================================================
    // RELASI ELOQUENT
    // =========================================================================

    /**
     * Relasi: Outlet -> Tenant (Many-to-One)
     *
     * Setiap outlet pasti terikat ke satu tenant.
     *
     * Contoh:
     *   $outlet->tenant->company_name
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

    /**
     * Relasi: Outlet -> Users (One-to-Many)
     *
     * Satu outlet bisa memiliki banyak user yang ditugaskan di sana.
     *
     * Contoh:
     *   $outlet->users
     *   $outlet->users()->where('role', 'cashier')->get()
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function users(): HasMany
    {
        return $this->hasMany(
            related: User::class,
            foreignKey: 'outlet_id',
            localKey: 'id'
        );
    }

    /**
     * Relasi: Outlet -> Inventories (One-to-Many)
     *
     * Satu outlet memiliki banyak kartu stok (inventory) untuk berbagai produk.
     *
     * Contoh:
     *   $outlet->inventories
     *   $outlet->inventories()->where('stock', '>', 0)->get()
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function inventories(): HasMany
    {
        return $this->hasMany(
            related: Inventory::class,
            foreignKey: 'outlet_id',
            localKey: 'id'
        );
    }

    // =========================================================================
    // HELPER METHODS
    // =========================================================================

    /**
     * Cek apakah outlet ini adalah gudang (warehouse).
     *
     * @return bool
     */
    public function isWarehouse(): bool
    {
        return $this->type === 'warehouse';
    }

    /**
     * Cek apakah outlet ini adalah toko retail (store).
     *
     * @return bool
     */
    public function isStore(): bool
    {
        return $this->type === 'store';
    }

    /**
     * Scope query hanya untuk outlet tipe gudang.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeWarehouse($query)
    {
        return $query->where('type', 'warehouse');
    }

    /**
     * Scope query hanya untuk outlet tipe toko.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeStore($query)
    {
        return $query->where('type', 'store');
    }

    /**
     * Scope query hanya untuk outlet yang aktif.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
