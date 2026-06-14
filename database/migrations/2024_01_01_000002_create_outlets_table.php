<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tabel: outlets
     * Deskripsi: Merepresentasikan lokasi fisik bisnis, baik berupa Gudang (warehouse) maupun
     *            Toko Retail (store). Setiap outlet terikat ke satu tenant.
     * Dependency: tenants (parent)
     */
    public function up(): void
    {
        Schema::create('outlets', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id')->comment('Foreign key ke tabel tenants, menggunakan UUID');
            $table->string('name', 150)->comment('Nama outlet, contoh: Gudang Utama Jakarta, Toko Bandung Pusat');
            $table->enum('type', ['warehouse', 'store'])->comment('Tipe outlet: warehouse=gudang penyimpanan stok, store=toko retail penjualan');
            $table->string('address', 255)->nullable()->comment('Alamat lengkap outlet');
            $table->string('city', 100)->nullable()->comment('Kota lokasi outlet');
            $table->string('province', 100)->nullable()->comment('Provinsi lokasi outlet');
            $table->string('postal_code', 10)->nullable()->comment('Kode pos outlet');
            $table->string('phone', 20)->nullable()->comment('Nomor telepon outlet');
            $table->string('email', 150)->nullable()->comment('Email penanggung jawab outlet');
            $table->boolean('is_active')->default(true)->comment('Status keaktifan outlet: true=aktif, false=non-aktif');
            $table->timestamps();
            $table->softDeletes()->comment('Soft delete untuk menjaga integritas data transaksi historis');

            // Foreign Key Constraint: outlet harus milik tenant yang valid
            $table->foreign('tenant_id')
                  ->references('id')
                  ->on('tenants')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');

            // Index untuk mempercepat query filter per tenant dan per tipe outlet
            $table->index('tenant_id');
            $table->index(['tenant_id', 'type']);
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('outlets');
    }
};
