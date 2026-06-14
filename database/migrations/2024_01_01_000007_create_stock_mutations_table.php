<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tabel: stock_mutations
     * Deskripsi: Tabel audit trail / ledger untuk setiap pergerakan stok yang terjadi di sistem.
     *            Setiap perubahan stok (masuk/keluar) WAJIB dicatat di sini sebagai bukti historis.
     *            Tabel ini bersifat append-only (hanya tambah, tidak pernah diedit/hapus).
     *            Dari tabel ini, stok saat ini di tabel inventories dapat direkonstruksi ulang.
     * Dependency: tenants (parent), outlets (parent), products (parent), users (parent)
     */
    public function up(): void
    {
        Schema::create('stock_mutations', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id')->comment('Foreign key ke tabel tenants untuk logika multi-tenant');
            $table->foreignId('outlet_id')->constrained('outlets')->onDelete('restrict')->comment('Foreign key ke outlets, mutasi terjadi di outlet mana');
            $table->foreignId('product_id')->constrained('products')->onDelete('restrict')->comment('Foreign key ke products, produk apa yang mengalami mutasi');
            $table->foreignId('user_id')->constrained('users')->onDelete('restrict')->comment('Foreign key ke users, siapa yang melakukan/memicu mutasi stok ini');
            $table->integer('quantity')->comment('Jumlah kuantitas perubahan stok. POSITIF untuk stok masuk, NEGATIF untuk stok keluar');
            $table->integer('stock_before')->default(0)->comment('Stok sebelum mutasi terjadi, untuk keperluan audit trail yang lebih kaya');
            $table->integer('stock_after')->default(0)->comment('Stok sesudah mutasi terjadi, untuk keperluan audit trail yang lebih kaya');
            $table->enum('type', ['sale', 'transfer_in', 'transfer_out', 'adjustment', 'initial'])
                  ->comment('Tipe mutasi: sale=dari transaksi penjualan, transfer_in=penerimaan stok dari outlet lain, transfer_out=pengiriman stok ke outlet lain, adjustment=penyesuaian manual oleh manager/owner, initial=pengisian stok awal');
            $table->unsignedBigInteger('reference_id')->nullable()->comment('ID referensi ke dokumen sumber mutasi. Contoh: ID transaksi jika type=sale, ID stock_transfer jika type=transfer_in/out');
            $table->string('reference_type', 100)->nullable()->comment('Nama model referensi untuk polymorphic relation, contoh: App\\Models\\Transaction, App\\Models\\StockTransfer');
            $table->text('notes')->nullable()->comment('Catatan atau keterangan tambahan mengenai mutasi stok ini');
            $table->timestamps();

            // Foreign Key Constraint untuk tenant_id (UUID)
            $table->foreign('tenant_id')
                  ->references('id')
                  ->on('tenants')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');

            // Index untuk performa query audit trail dan pelaporan
            $table->index('tenant_id');
            $table->index(['tenant_id', 'outlet_id']);
            $table->index(['tenant_id', 'product_id']);
            $table->index(['tenant_id', 'type']);
            $table->index(['tenant_id', 'outlet_id', 'product_id']);
            $table->index(['reference_id', 'reference_type']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_mutations');
    }
};
