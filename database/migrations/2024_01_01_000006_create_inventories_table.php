<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tabel: inventories
     * Deskripsi: Tabel yang merepresentasikan saldo stok aktual suatu produk di setiap outlet tertentu.
     *            Ini adalah tabel sumber kebenaran (source of truth) untuk stok.
     *            Setiap baris menjadi "kartu stok" per kombinasi outlet dan produk.
     *            Stok di tabel ini diperbarui setiap kali ada mutasi stok (penjualan, transfer, penyesuaian).
     * Dependency: tenants (parent), outlets (parent), products (parent)
     */
    public function up(): void
    {
        Schema::create('inventories', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id')->comment('Foreign key ke tabel tenants untuk logika multi-tenant');
            $table->foreignId('outlet_id')->constrained('outlets')->onDelete('cascade')->comment('Foreign key ke outlets, stok ini ada di outlet mana');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade')->comment('Foreign key ke products, stok ini untuk produk apa');
            $table->integer('stock')->default(0)->comment('Jumlah stok aktual saat ini di outlet tersebut');
            $table->integer('minimum_stock')->default(0)->comment('Batas minimum stok. Jika stock <= minimum_stock, sistem akan memberi peringatan reorder');
            $table->timestamps();

            // Foreign Key Constraint untuk tenant_id (UUID)
            $table->foreign('tenant_id')
                  ->references('id')
                  ->on('tenants')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');

            // Composite Unique Key: Satu produk hanya boleh punya SATU baris stok per outlet per tenant.
            // Ini mencegah duplikasi data stok untuk kombinasi yang sama.
            $table->unique(['outlet_id', 'product_id'], 'uq_inventories_outlet_product');

            // Index untuk performa query
            $table->index('tenant_id');
            $table->index(['tenant_id', 'outlet_id']);
            $table->index(['tenant_id', 'product_id']);
            $table->index(['outlet_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventories');
    }
};
