<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tabel: stock_transfer_details
     * Deskripsi: Tabel detail item (line item) dari setiap dokumen transfer stok.
     *            Setiap baris merepresentasikan satu jenis produk yang ikut dalam transfer.
     *            Menggunakan kolom quantity_requested (diminta) dan quantity_sent (dikirim aktual)
     *            untuk mengakomodasi skenario pengiriman parsial.
     * Dependency: stock_transfers (parent), products (parent)
     */
    public function up(): void
    {
        Schema::create('stock_transfer_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_transfer_id')
                  ->constrained('stock_transfers')
                  ->onDelete('cascade')
                  ->comment('Foreign key ke stock_transfers. Jika header transfer dihapus, detail ikut terhapus (CASCADE)');
            $table->foreignId('product_id')
                  ->constrained('products')
                  ->onDelete('restrict')
                  ->comment('Foreign key ke products, produk apa yang ditransfer pada baris ini');
            $table->integer('quantity_requested')
                  ->comment('Jumlah kuantitas yang diminta/diajukan oleh outlet tujuan atau pembuat transfer');
            $table->integer('quantity_sent')
                  ->default(0)
                  ->comment('Jumlah kuantitas yang benar-benar dikirim/disiapkan oleh outlet asal. Bisa berbeda dengan quantity_requested jika stok tidak mencukupi (pengiriman parsial)');
            $table->integer('quantity_received')
                  ->nullable()
                  ->comment('Jumlah kuantitas yang benar-benar diterima oleh outlet tujuan setelah pengecekan fisik. Nullable jika belum diterima');
            $table->decimal('unit_cost', 12, 2)
                  ->default(0)
                  ->comment('Harga pokok/modal produk per unit pada saat transfer, untuk keperluan pencatatan nilai inventaris');
            $table->text('notes')
                  ->nullable()
                  ->comment('Catatan khusus untuk item produk ini dalam transfer, contoh: kondisi barang, alasan pengurangan kuantitas');
            $table->timestamps();

            // Composite Unique: Satu produk hanya boleh muncul SATU KALI dalam satu dokumen transfer
            $table->unique(['stock_transfer_id', 'product_id'], 'uq_std_transfer_product');

            // Index untuk performa query
            $table->index('stock_transfer_id');
            $table->index('product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_transfer_details');
    }
};
