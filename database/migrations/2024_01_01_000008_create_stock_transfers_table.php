<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tabel: stock_transfers
     * Deskripsi: Tabel header dokumen perpindahan stok antar outlet (misalnya dari Gudang ke Toko).
     *            Setiap transfer melibatkan outlet asal, outlet tujuan, kurir yang mengantar,
     *            dan kendaraan yang digunakan. Ini adalah inti dari fitur Fleet Management Internal.
     * Dependency: tenants, outlets (x2: from & to), users (courier), vehicles
     */
    public function up(): void
    {
        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id')->comment('Foreign key ke tabel tenants untuk logika multi-tenant');
            $table->foreignId('from_outlet_id')
                  ->constrained('outlets')
                  ->onDelete('restrict')
                  ->comment('Foreign key ke outlets, outlet ASAL pengirim stok');
            $table->foreignId('to_outlet_id')
                  ->constrained('outlets')
                  ->onDelete('restrict')
                  ->comment('Foreign key ke outlets, outlet TUJUAN penerima stok');
            $table->foreignId('requested_by')
                  ->constrained('users')
                  ->onDelete('restrict')
                  ->comment('Foreign key ke users, siapa yang membuat/mengajukan permintaan transfer stok ini');
            $table->foreignId('approved_by')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete()
                  ->comment('Foreign key ke users, siapa manager/owner yang menyetujui transfer ini. Nullable jika belum disetujui');
            $table->foreignId('courier_id')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete()
                  ->comment('Foreign key ke users dengan role courier, kurir internal yang ditugaskan mengantarkan stok');
            $table->foreignId('vehicle_id')
                  ->nullable()
                  ->constrained('vehicles')
                  ->nullOnDelete()
                  ->comment('Foreign key ke vehicles, kendaraan yang digunakan untuk pengiriman stok');
            $table->enum('status', ['pending', 'approved', 'in_transit', 'delivered', 'cancelled'])
                  ->default('pending')
                  ->comment('Status transfer: pending=menunggu persetujuan, approved=disetujui siap kirim, in_transit=sedang dalam perjalanan, delivered=sudah diterima di outlet tujuan, cancelled=dibatalkan');
            $table->string('transfer_number', 50)->nullable()->comment('Nomor dokumen transfer unik, contoh: TRF-20240101-001');
            $table->dateTime('transfer_date')->comment('Tanggal dan waktu transfer stok dibuat/diajukan');
            $table->dateTime('dispatched_at')->nullable()->comment('Tanggal dan waktu stok mulai dikirim (status berubah ke in_transit)');
            $table->dateTime('received_date')->nullable()->comment('Tanggal dan waktu stok diterima di outlet tujuan (status berubah ke delivered)');
            $table->text('notes')->nullable()->comment('Catatan atau instruksi khusus untuk transfer ini');
            $table->text('cancellation_reason')->nullable()->comment('Alasan pembatalan, diisi jika status = cancelled');
            $table->timestamps();
            $table->softDeletes()->comment('Soft delete untuk menjaga integritas data historis transfer');

            // Foreign Key Constraint untuk tenant_id (UUID)
            $table->foreign('tenant_id')
                  ->references('id')
                  ->on('tenants')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');

            // Unique constraint untuk nomor transfer dalam satu tenant
            $table->unique(['tenant_id', 'transfer_number'], 'uq_stock_transfers_tenant_number');

            // Index untuk performa query
            $table->index('tenant_id');
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'from_outlet_id']);
            $table->index(['tenant_id', 'to_outlet_id']);
            $table->index('courier_id');
            $table->index('vehicle_id');
            $table->index('transfer_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_transfers');
    }
};
