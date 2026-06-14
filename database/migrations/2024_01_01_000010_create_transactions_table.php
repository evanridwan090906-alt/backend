<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tabel: transactions
     * Deskripsi: Tabel header dokumen transaksi penjualan (Point of Sale).
     *            Setiap baris adalah satu sesi belanja/struk yang dilakukan oleh kasir di suatu outlet.
     *            Menyimpan semua informasi ringkasan finansial transaksi termasuk
     *            diskon, pajak, metode pembayaran, dan kembalian.
     * Dependency: tenants, outlets, users
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id')->comment('Foreign key ke tabel tenants untuk logika multi-tenant');
            $table->foreignId('outlet_id')
                  ->constrained('outlets')
                  ->onDelete('restrict')
                  ->comment('Foreign key ke outlets, transaksi terjadi di outlet mana');
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->onDelete('restrict')
                  ->comment('Foreign key ke users (kasir), siapa yang memproses transaksi ini');
            $table->string('invoice_number', 50)
                  ->unique()
                  ->comment('Nomor invoice/struk unik secara global, contoh: INV-TKB-20240101-00001. UNIQUE di seluruh sistem');
            $table->decimal('total_amount', 12, 2)
                  ->default(0)
                  ->comment('Total harga seluruh item sebelum diskon dan pajak (subtotal kotor)');
            $table->decimal('discount_amount', 12, 2)
                  ->default(0)
                  ->comment('Total nilai diskon yang diberikan untuk transaksi ini');
            $table->decimal('tax_amount', 12, 2)
                  ->default(0)
                  ->comment('Total nilai pajak (PPN atau pajak lainnya) yang dikenakan pada transaksi ini');
            $table->decimal('grand_total', 12, 2)
                  ->default(0)
                  ->comment('Jumlah akhir yang harus dibayarkan: total_amount - discount_amount + tax_amount');
            $table->enum('payment_method', ['cash', 'qris', 'transfer'])
                  ->comment('Metode pembayaran yang digunakan: cash=tunai, qris=scan QRIS, transfer=transfer bank');
            $table->decimal('paid_amount', 12, 2)
                  ->default(0)
                  ->comment('Jumlah uang yang dibayarkan oleh pelanggan (selalu >= grand_total untuk pembayaran tunai)');
            $table->decimal('change_amount', 12, 2)
                  ->default(0)
                  ->comment('Jumlah kembalian yang diberikan ke pelanggan: paid_amount - grand_total (0 untuk QRIS/transfer)');
            $table->string('customer_name', 150)
                  ->nullable()
                  ->comment('Nama pelanggan, opsional untuk transaksi walk-in tanpa data pelanggan');
            $table->string('customer_phone', 20)
                  ->nullable()
                  ->comment('Nomor telepon pelanggan, opsional untuk program loyalitas');
            $table->text('notes')
                  ->nullable()
                  ->comment('Catatan tambahan untuk transaksi ini');
            $table->timestamps();
            $table->softDeletes()
                  ->comment('Soft delete untuk menjaga integritas data. Transaksi tidak boleh dihapus permanen');

            // Foreign Key Constraint untuk tenant_id (UUID)
            $table->foreign('tenant_id')
                  ->references('id')
                  ->on('tenants')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');

            // Index untuk performa query dan pelaporan
            $table->index('tenant_id');
            $table->index(['tenant_id', 'outlet_id']);
            $table->index(['tenant_id', 'user_id']);
            $table->index(['tenant_id', 'payment_method']);
            $table->index('invoice_number');
            $table->index('created_at');
            $table->index(['tenant_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
