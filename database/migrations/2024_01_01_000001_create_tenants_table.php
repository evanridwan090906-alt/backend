<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tabel: tenants
     * Deskripsi: Tabel master untuk setiap tenant (bisnis/perusahaan) yang menggunakan platform ApexPOS Engine.
     *            Menggunakan UUID sebagai Primary Key untuk keamanan dan skalabilitas multi-tenant.
     */
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('company_name', 150);
            $table->string('subdomain', 100)->unique()->comment('Subdomain unik untuk akses tenant, contoh: tokobudi.apexpos.id');
            $table->string('email', 150)->nullable()->unique()->comment('Email utama pemilik/admin tenant');
            $table->string('phone', 20)->nullable()->comment('Nomor telepon perusahaan');
            $table->string('address', 255)->nullable()->comment('Alamat lengkap perusahaan');
            $table->string('logo_path', 255)->nullable()->comment('Path logo perusahaan yang tersimpan di storage');
            $table->enum('status', ['active', 'suspended', 'expired'])->default('active')->comment('Status langganan tenant: active=aktif, suspended=ditangguhkan, expired=kadaluwarsa');
            $table->timestamp('trial_ends_at')->nullable()->comment('Waktu berakhirnya masa percobaan gratis');
            $table->timestamp('subscription_ends_at')->nullable()->comment('Waktu berakhirnya masa berlangganan berbayar');
            $table->timestamps();
            $table->softDeletes()->comment('Soft delete untuk menjaga integritas data historis');

            // Index untuk mempercepat query pencarian berdasarkan status dan subdomain
            $table->index('status');
            $table->index('subdomain');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
