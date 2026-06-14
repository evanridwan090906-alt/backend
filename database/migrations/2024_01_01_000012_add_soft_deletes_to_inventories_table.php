<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Add SoftDeletes to inventories table
 *
 * Menyuntikkan kolom `deleted_at` (TIMESTAMP NULL) ke tabel `inventories`
 * agar model Inventory dapat menggunakan trait SoftDeletes dari Laravel Eloquent.
 *
 * Alasan teknis:
 * Model Inventory menggunakan trait `Illuminate\Database\Eloquent\SoftDeletes`
 * yang membutuhkan kolom `deleted_at` pada tabel database. Tanpa kolom ini,
 * setiap query Eloquent terhadap model Inventory akan memunculkan error fatal:
 * "SQLSTATE[42S22]: Column not found: 1054 Unknown column 'inventories.deleted_at'"
 *
 * Dengan SoftDeletes aktif, baris inventori yang "dihapus" tidak benar-benar
 * dihapus dari database, melainkan hanya di-flag dengan timestamp pada kolom
 * `deleted_at`. Ini menjaga integritas audit trail dan memungkinkan restore data.
 *
 * Urutan kolom: `deleted_at` disisipkan tepat setelah kolom `minimum_stock`
 * menggunakan modifier `->after('minimum_stock')` agar skema tabel tetap rapi
 * dan mudah dibaca.
 *
 * Rollback (down):
 * Menggunakan `$table->dropSoftDeletes()` yang merupakan alias dari
 * `$table->dropColumn('deleted_at')` — menghapus kolom dan semua data di dalamnya.
 *
 * PENTING: Jalankan `php artisan migrate` setelah file ini ditempatkan di folder
 * database/migrations untuk mengaplikasikan perubahan ke database.
 */
return new class extends Migration
{
    /**
     * Jalankan migrasi — tambah kolom `deleted_at` ke tabel inventories.
     *
     * Efek pada database:
     * ALTER TABLE `inventories`
     *   ADD COLUMN `deleted_at` TIMESTAMP NULL DEFAULT NULL
     *   AFTER `minimum_stock`;
     */
    public function up(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
            $table->softDeletes()->after('minimum_stock');
        });
    }

    /**
     * Batalkan migrasi — hapus kolom `deleted_at` dari tabel inventories.
     *
     * Efek pada database:
     * ALTER TABLE `inventories` DROP COLUMN `deleted_at`;
     *
     * PERINGATAN: Semua data soft-deleted (baris dengan nilai deleted_at != NULL)
     * akan hilang permanen setelah rollback ini dieksekusi.
     */
    public function down(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
