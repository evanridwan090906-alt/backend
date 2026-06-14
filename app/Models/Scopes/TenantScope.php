<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * TenantScope
 *
 * Global Scope yang secara otomatis menambahkan klausa WHERE tenant_id
 * ke setiap query Eloquent pada model yang menggunakan trait BelongsToTenant.
 *
 * Prinsip Kerja (Multi-Tenancy Logical Separation):
 * - Setiap kali sebuah Model di-query (select, update, delete), scope ini
 *   akan otomatis menyuntikkan kondisi: WHERE `table`.`tenant_id` = [id_tenant_yg_login]
 * - Hal ini memastikan seorang pengguna dari Tenant A TIDAK PERNAH bisa
 *   melihat atau memodifikasi data milik Tenant B, meskipun data berada
 *   dalam tabel yang sama (Single Database Architecture).
 * - Scope ini bersifat "opt-out", artinya harus secara eksplisit di-bypass
 *   menggunakan ->withoutGlobalScope(TenantScope::class) jika diperlukan
 *   (misal: untuk kebutuhan proses sistem/admin super).
 */
class TenantScope implements Scope
{
    /**
     * Terapkan scope ke query Eloquent Builder yang diberikan.
     *
     * Fungsi ini dipanggil secara otomatis oleh Eloquent setiap kali
     * sebuah query dibangun pada model yang memiliki scope ini terdaftar.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $builder  Instance query builder Eloquent.
     * @param  \Illuminate\Database\Eloquent\Model    $model    Instance model yang sedang di-query.
     * @return void
     */
    public function apply(Builder $builder, Model $model): void
    {
        // Hanya terapkan filter jika ada pengguna yang sedang terautentikasi.
        // Jika tidak ada user yang login (misalnya: artisan commands, job queue
        // yang tidak memiliki konteks user), scope ini tidak akan aktif
        // untuk menghindari error dan memungkinkan proses sistem berjalan normal.
        if (auth()->check()) {
            // Gunakan nama tabel dari model ($model->getTable()) untuk menghindari
            // ambiguitas kolom (SQL error: "Column 'tenant_id' in where clause is ambiguous")
            // yang dapat terjadi saat melakukan JOIN antar tabel yang sama-sama punya kolom tenant_id.
            $builder->where($model->getTable() . '.tenant_id', auth()->user()->tenant_id);
        }
    }
}
