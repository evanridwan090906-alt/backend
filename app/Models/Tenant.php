<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model Tenant — ApexPOS Engine
 *
 * Merepresentasikan satu entitas bisnis/perusahaan yang berlangganan
 * platform ApexPOS Engine. Ini adalah tabel ROOT dalam hierarki multi-tenancy.
 *
 * PENTING: Model ini TIDAK menggunakan trait BelongsToTenant karena:
 * - Tabel tenants adalah tabel MASTER/INDUK paling atas.
 * - Tidak memiliki kolom tenant_id (tidak perlu difilter per tenant).
 * - Global Scope TenantScope TIDAK boleh diterapkan di sini.
 *
 * Menggunakan HasUuids dari Laravel untuk generate UUID v7 otomatis
 * sebagai Primary Key, sesuai desain skema database ApexPOS Engine.
 *
 * @property string      $id           UUID Primary Key
 * @property string      $company_name Nama perusahaan
 * @property string      $subdomain    Subdomain unik untuk akses tenant
 * @property string      $email        Email utama admin/pemilik
 * @property string|null $phone        Nomor telepon perusahaan
 * @property string|null $address      Alamat perusahaan
 * @property string|null $logo_path    Path logo perusahaan
 * @property string      $status       Status: active|suspended|expired
 */
class Tenant extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    /**
     * Nama tabel yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'tenants';

    /**
     * Kolom-kolom yang diperbolehkan untuk mass assignment.
     *
     * @var array<string>
     */
    protected $fillable = [
        'company_name',
        'subdomain',
        'email',
        'phone',
        'address',
        'logo_path',
        'status',
        'trial_ends_at',
        'subscription_ends_at',
    ];

    /**
     * Casting tipe data untuk atribut model.
     * HasUuids sudah menangani UUID primary key secara otomatis.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trial_ends_at'        => 'datetime',
            'subscription_ends_at' => 'datetime',
        ];
    }

    // =========================================================================
    // RELASI ELOQUENT
    // =========================================================================

    /**
     * Relasi: Tenant -> Outlets (One-to-Many)
     *
     * Satu tenant bisa memiliki banyak outlet (gudang dan toko).
     *
     * Contoh:
     *   $tenant->outlets
     *   $tenant->outlets()->where('type', 'store')->get()
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function outlets(): HasMany
    {
        return $this->hasMany(
            related: Outlet::class,
            foreignKey: 'tenant_id',
            localKey: 'id'
        );
    }

    /**
     * Relasi: Tenant -> Users (One-to-Many)
     *
     * Satu tenant bisa memiliki banyak pengguna (owner, manager, staf, dll).
     *
     * Contoh:
     *   $tenant->users
     *   $tenant->users()->where('role', 'cashier')->get()
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function users(): HasMany
    {
        return $this->hasMany(
            related: User::class,
            foreignKey: 'tenant_id',
            localKey: 'id'
        );
    }

    /**
     * Relasi: Tenant -> Products (One-to-Many)
     *
     * Satu tenant bisa memiliki banyak produk dalam katalognya.
     *
     * Contoh:
     *   $tenant->products
     *   $tenant->products()->where('is_active', true)->get()
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function products(): HasMany
    {
        return $this->hasMany(
            related: Product::class,
            foreignKey: 'tenant_id',
            localKey: 'id'
        );
    }

    // =========================================================================
    // HELPER METHODS
    // =========================================================================

    /**
     * Cek apakah tenant dalam status aktif (berlangganan aktif).
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Cek apakah tenant sedang ditangguhkan.
     *
     * @return bool
     */
    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    /**
     * Cek apakah langganan tenant sudah kadaluwarsa.
     *
     * @return bool
     */
    public function isExpired(): bool
    {
        return $this->status === 'expired';
    }

    /**
     * Scope query hanya untuk tenant dengan status aktif.
     *
     * Contoh:
     *   Tenant::active()->get()
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
