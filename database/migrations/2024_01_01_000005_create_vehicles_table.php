<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tabel: vehicles
     * Deskripsi: Tabel master armada kendaraan internal perusahaan yang digunakan untuk
     *            kegiatan logistik pengiriman stok antar outlet (Fleet Management Internal).
     *            Setiap kendaraan terikat ke satu tenant.
     * Dependency: tenants (parent)
     */
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id')->comment('Foreign key ke tabel tenants untuk logika multi-tenant');
            $table->string('vehicle_name', 150)->comment('Nama atau identitas kendaraan, contoh: Motor Honda Vario B 1234 XYZ');
            $table->string('license_plate', 20)->nullable()->comment('Nomor plat kendaraan, contoh: B 1234 XYZ');
            $table->enum('type', ['motorcycle', 'car', 'truck'])
                  ->comment('Jenis kendaraan: motorcycle=sepeda motor, car=mobil penumpang/pickup, truck=truk pengangkut');
            $table->string('brand', 100)->nullable()->comment('Merek kendaraan, contoh: Honda, Toyota, Mitsubishi');
            $table->string('model', 100)->nullable()->comment('Model kendaraan, contoh: Vario 125, Avanza, Colt Diesel');
            $table->year('manufacture_year')->nullable()->comment('Tahun pembuatan kendaraan');
            $table->enum('status', ['available', 'in_use', 'maintenance'])
                  ->default('available')
                  ->comment('Status kendaraan: available=tersedia/siap pakai, in_use=sedang digunakan pengiriman, maintenance=dalam perbaikan/servis');
            $table->text('notes')->nullable()->comment('Catatan tambahan mengenai kendaraan');
            $table->timestamps();
            $table->softDeletes()->comment('Soft delete untuk menjaga integritas data transfer stok historis');

            // Foreign Key Constraint untuk tenant_id (UUID)
            $table->foreign('tenant_id')
                  ->references('id')
                  ->on('tenants')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');

            // Index untuk performa query
            $table->index('tenant_id');
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
