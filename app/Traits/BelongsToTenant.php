<?php

namespace App\Traits;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Model;

/**
 * BelongsToTenant Trait
 *
 * Trait ini adalah pondasi sistem Multi-Tenancy ApexPOS Engine.
 * Di-use oleh SEMUA Model Eloquent yang memiliki kolom `tenant_id`.
 *
 * Fungsionalitas utama yang disediakan trait ini:
 *
 * 1. ISOLASI DATA OTOMATIS (Read):
 *    Mendaftarkan TenantScope sebagai Global Scope, sehingga setiap operasi
 *    SELECT, UPDATE, DELETE otomatis difilter berdasarkan tenant_id user yang login.
 *
 * 2. PENGISIAN TENANT_ID OTOMATIS (Write):
 *    Mendengarkan event Eloquent `creating`, sehingga setiap kali record baru
 *    dibuat, kolom `tenant_id` akan terisi secara otomatis dari sesi user
 *    yang sedang login — tanpa perlu set manual di setiap Controller.
 *
 * Contoh penggunaan di Model:
 * -------------------------
 * use App\Traits\BelongsToTenant;
 *
 * class Product extends Model
 * {
 *     use BelongsToTenant;
 *     // ... properti model lainnya
 * }
 *
 * Cara Bypass Scope (jika benar-benar diperlukan):
 * ------------------------------------------------
 * // Mengambil SEMUA data tanpa filter tenant (hanya untuk super-admin/sistem):
 * Product::withoutGlobalScope(TenantScope::class)->get();
 * // atau
 * Product::withoutGlobalScopes()->get();
 */
trait BelongsToTenant
{
    /**
     * Boot trait ini untuk setiap model yang menggunakannya.
     *
     * Laravel secara otomatis memanggil metode boot[TraitName]() ketika
     * sebuah model di-boot. Ini adalah titik entry untuk mendaftarkan
     * global scope dan event listener.
     *
     * @return void
     */
    public static function bootBelongsToTenant(): void
    {
        // =====================================================================
        // 1. DAFTARKAN GLOBAL SCOPE UNTUK ISOLASI DATA (READ/QUERY)
        // =====================================================================
        // TenantScope akan secara otomatis menambahkan klausa WHERE tenant_id
        // ke SEMUA query yang dijalankan pada model ini.
        // Berlaku untuk: get(), find(), first(), paginate(), count(), dsb.
        static::addGlobalScope(new TenantScope());

        // =====================================================================
        // 2. ISI tenant_id OTOMATIS SAAT DATA BARU DIBUAT (CREATE/INSERT)
        // =====================================================================
        // Event 'creating' dipanggil SEBELUM record disimpan ke database.
        // Ini memastikan tenant_id selalu terisi dari user yang login,
        // bahkan jika developer lupa untuk meng-assign-nya secara manual.
        static::creating(function (Model $model): void {
            // Hanya isi tenant_id jika:
            // 1. Ada user yang sedang terautentikasi
            // 2. tenant_id pada model belum di-set sebelumnya
            //    (mencegah override jika ada kasus khusus yang perlu set manual)
            if (auth()->check() && empty($model->tenant_id)) {
                $model->tenant_id = auth()->user()->tenant_id;
            }
        });
    }

    /**
     * Mendapatkan nama kolom tenant_id yang digunakan oleh model ini.
     *
     * Metode ini bisa di-override di model jika nama kolomnya berbeda
     * (meskipun konvensi ApexPOS Engine selalu menggunakan 'tenant_id').
     *
     * @return string
     */
    public function getTenantIdColumn(): string
    {
        return 'tenant_id';
    }
}
