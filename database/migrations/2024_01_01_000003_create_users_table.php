<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tabel: users
     * Deskripsi: Tabel pengguna sistem ApexPOS Engine dengan sistem role-based access control (RBAC).
     *            Setiap user terikat ke satu tenant dan opsional ke satu outlet tertentu.
     *            User dengan role 'owner' dan 'manager' dapat mengakses semua outlet dalam tenant.
     *            User dengan role spesifik (cashier, warehouse_staff, courier) terikat ke outlet tertentu.
     * Dependency: tenants (parent), outlets (parent, nullable)
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id')->comment('Foreign key ke tabel tenants, logika multi-tenant');
            $table->foreignId('outlet_id')->nullable()->constrained('outlets')->nullOnDelete()->comment('Foreign key ke outlets, nullable untuk owner/manager yang mengelola semua outlet');
            $table->string('name', 150)->comment('Nama lengkap pengguna');
            $table->string('email', 150)->unique()->comment('Email unik pengguna, digunakan sebagai username login');
            $table->string('password')->comment('Password yang sudah di-hash menggunakan bcrypt');
            $table->enum('role', ['owner', 'manager', 'warehouse_staff', 'cashier', 'courier'])
                  ->default('cashier')
                  ->comment('Peran pengguna: owner=pemilik bisnis, manager=manajer operasional, warehouse_staff=staf gudang, cashier=kasir toko, courier=kurir internal');
            $table->enum('status', ['active', 'inactive'])
                  ->default('active')
                  ->comment('Status akun pengguna: active=dapat login, inactive=dinonaktifkan');
            $table->string('phone', 20)->nullable()->comment('Nomor telepon pengguna');
            $table->string('avatar_path', 255)->nullable()->comment('Path foto profil pengguna');
            $table->timestamp('email_verified_at')->nullable()->comment('Waktu verifikasi email');
            $table->rememberToken()->comment('Token untuk fitur remember me pada login');
            $table->timestamps();
            $table->softDeletes()->comment('Soft delete untuk menjaga integritas data audit historis');

            // Foreign Key Constraint untuk tenant_id (UUID)
            $table->foreign('tenant_id')
                  ->references('id')
                  ->on('tenants')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');

            // Index untuk performa query
            $table->index('tenant_id');
            $table->index(['tenant_id', 'role']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'outlet_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
