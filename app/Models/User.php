<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Model User — ApexPOS Engine
 *
 * Merepresentasikan pengguna sistem yang dapat login dan berinteraksi
 * dengan API. Setiap user terikat ke satu tenant (multi-tenancy) dan
 * opsional ke satu outlet spesifik.
 *
 * Role yang tersedia:
 * - owner         : Pemilik bisnis, akses penuh ke seluruh data tenant
 * - manager       : Manajer operasional, akses ke laporan dan manajemen stok
 * - warehouse_staff : Staf gudang, akses ke manajemen stok dan transfer
 * - cashier       : Kasir toko, akses ke transaksi POS
 * - courier       : Kurir internal, akses ke tugas pengiriman stok
 *
 * Traits yang digunakan:
 * - HasApiTokens    : Dari Laravel Sanctum, untuk otentikasi berbasis token API
 * - HasFactory      : Untuk database seeding dan testing
 * - Notifiable      : Untuk pengiriman notifikasi (email, push, dll)
 * - BelongsToTenant : Custom trait untuk isolasi data multi-tenant otomatis
 * - SoftDeletes     : Untuk penghapusan lunak (data tidak benar-benar terhapus)
 *
 * @property string      $tenant_id
 * @property int|null    $outlet_id
 * @property string      $name
 * @property string      $email
 * @property string      $password
 * @property string      $role
 * @property string      $status
 * @property string|null $phone
 * @property string|null $avatar_path
 */
class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use BelongsToTenant;
    use SoftDeletes;

    /**
     * Nama tabel yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'users';

    /**
     * Kolom-kolom yang diperbolehkan untuk mass assignment.
     *
     * Daftar ini sesuai dengan kolom yang ada di migration tabel users,
     * memastikan semua field yang relevan dapat diisi melalui create() atau fill().
     *
     * @var array<string>
     */
    protected $fillable = [
        'tenant_id',
        'outlet_id',
        'name',
        'email',
        'password',
        'role',
        'status',
        'phone',
        'avatar_path',
    ];

    /**
     * Kolom-kolom yang harus disembunyikan dari serialisasi (JSON response / array).
     *
     * Penting: 'password' dan 'remember_token' TIDAK BOLEH dikembalikan
     * dalam response API untuk alasan keamanan.
     *
     * @var array<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Casting tipe data untuk atribut-atribut model.
     *
     * Mendefinisikan bagaimana Laravel otomatis mengkonversi nilai kolom
     * saat dibaca dari database ke tipe PHP yang sesuai.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            // CATATAN: 'password' => 'hashed' DIHAPUS karena AuthController
            // sudah menggunakan Hash::make() secara eksplisit.
            // Menyertakan keduanya akan menyebabkan double-hashing.
        ];
    }

    // =========================================================================
    // RELASI ELOQUENT (Eloquent Relationships)
    // =========================================================================

    /**
     * Relasi: User -> Tenant (Many-to-One)
     *
     * Setiap user pasti terikat ke satu tenant/bisnis.
     * Menggunakan 'tenant_id' sebagai foreign key yang mereferensikan
     * kolom 'id' (UUID) di tabel 'tenants'.
     *
     * Contoh penggunaan:
     *   $user->tenant->company_name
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
     * Relasi: User -> Outlet (Many-to-One, Nullable)
     *
     * User dengan role 'owner' atau 'manager' mungkin tidak terikat ke
     * satu outlet spesifik (outlet_id = null), karena mereka mengakses
     * semua outlet dalam tenant mereka.
     *
     * User dengan role 'cashier', 'warehouse_staff', 'courier' biasanya
     * terikat ke satu outlet tertentu.
     *
     * Contoh penggunaan:
     *   $user->outlet->name
     *   $user->outlet?->address // Null-safe operator untuk nullable relation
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
    // HELPER METHODS (Method Pembantu)
    // =========================================================================

    /**
     * Cek apakah user memiliki role tertentu.
     *
     * Contoh penggunaan:
     *   $user->hasRole('owner')
     *   $user->hasRole(['owner', 'manager'])
     *
     * @param  string|array<string>  $roles  Role atau array of role yang dicek.
     * @return bool
     */
    public function hasRole(string|array $roles): bool
    {
        if (is_string($roles)) {
            return $this->role === $roles;
        }

        return in_array($this->role, $roles, strict: true);
    }

    /**
     * Cek apakah user adalah pemilik (owner) tenant.
     *
     * @return bool
     */
    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    /**
     * Cek apakah user adalah manager.
     *
     * @return bool
     */
    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    /**
     * Cek apakah user memiliki akses level manajemen (owner atau manager).
     * User dengan level ini biasanya bisa mengakses semua outlet dalam tenant.
     *
     * @return bool
     */
    public function isManagementLevel(): bool
    {
        return in_array($this->role, ['owner', 'manager'], strict: true);
    }

    /**
     * Cek apakah akun user sedang aktif.
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Scope query hanya untuk user dengan status aktif.
     *
     * Contoh penggunaan:
     *   User::active()->get()
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope query hanya untuk user dengan role tertentu.
     *
     * Contoh penggunaan:
     *   User::role('cashier')->get()
     *   User::role(['cashier', 'warehouse_staff'])->get()
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string|array<string>                   $roles
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeRole($query, string|array $roles)
    {
        if (is_array($roles)) {
            return $query->whereIn('role', $roles);
        }

        return $query->where('role', $roles);
    }

    /**
     * Override bootBelongsToTenant untuk User model secara khusus.
     *
     * User model adalah special case: ketika user pertama kali membuat akun
     * (register), belum ada user yang login sehingga auth()->check() = false.
     * Dalam kasus ini, tenant_id harus di-set secara manual di proses registrasi.
     *
     * Global Scope (TenantScope) tetap aktif untuk query,
     * hanya auto-fill pada event 'creating' yang perlu diperhatikan konteksnya.
     *
     * @return void
     */
    public static function bootBelongsToTenant(): void
    {
        // Daftarkan TenantScope sebagai Global Scope untuk semua query
        static::addGlobalScope(new TenantScope());

        // Auto-fill tenant_id saat membuat user baru,
        // HANYA jika ada user yang sudah login (misalnya: owner/manager membuat akun baru untuk stafnya)
        // Jika tidak ada user yang login (proses registrasi tenant baru),
        // tenant_id harus di-set secara eksplisit di controller/service registrasi.
        static::creating(function (User $model): void {
            if (auth()->check() && empty($model->tenant_id)) {
                $model->tenant_id = auth()->user()->tenant_id;
            }
        });
    }
}
