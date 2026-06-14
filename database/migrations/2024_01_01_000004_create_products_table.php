<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tabel: products
     * Deskripsi: Tabel master produk/barang yang dijual atau dikelola dalam sistem ApexPOS Engine.
     *            Setiap produk terikat ke satu tenant. SKU bersifat unik dalam satu tenant.
     *            Stok aktual tidak disimpan di sini, melainkan di tabel inventories per outlet.
     * Dependency: tenants (parent)
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id')->comment('Foreign key ke tabel tenants untuk logika multi-tenant');
            $table->string('sku', 50)->comment('Stock Keeping Unit, kode unik produk dalam satu tenant');
            $table->string('name', 200)->comment('Nama lengkap produk');
            $table->string('barcode', 100)->nullable()->comment('Kode barcode produk untuk keperluan scan');
            $table->string('category', 100)->nullable()->comment('Kategori produk, contoh: Minuman, Makanan, Elektronik');
            $table->string('unit', 30)->default('pcs')->comment('Satuan produk, contoh: pcs, kg, liter, dus, karton');
            $table->decimal('base_price', 12, 2)->default(0)->comment('Harga dasar/modal produk (Harga Pokok Pembelian)');
            $table->decimal('selling_price', 12, 2)->default(0)->comment('Harga jual produk ke konsumen akhir');
            $table->text('description')->nullable()->comment('Deskripsi lengkap produk');
            $table->string('image_path', 255)->nullable()->comment('Path gambar produk yang tersimpan di storage');
            $table->boolean('is_active')->default(true)->comment('Status keaktifan produk: true=tersedia dijual, false=tidak dijual');
            $table->timestamps();
            $table->softDeletes()->comment('Soft delete untuk menjaga integritas data transaksi dan mutasi stok historis');

            // Foreign Key Constraint untuk tenant_id (UUID)
            $table->foreign('tenant_id')
                  ->references('id')
                  ->on('tenants')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');

            // Composite unique: SKU harus unik dalam satu tenant (beda tenant boleh sama)
            $table->unique(['tenant_id', 'sku'], 'uq_products_tenant_sku');

            // Index untuk performa query
            $table->index('tenant_id');
            $table->index(['tenant_id', 'is_active']);
            $table->index(['tenant_id', 'category']);
            $table->index('barcode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
