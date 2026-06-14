<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tabel: transaction_details
     * Deskripsi: Tabel detail item (line item) dari setiap transaksi penjualan.
     *            Setiap baris merepresentasikan satu jenis produk yang terjual dalam satu transaksi.
     *            Harga jual dan subtotal DISALIN dari tabel products pada saat transaksi terjadi
     *            (price_at_sale) untuk menjaga integritas data historis, sehingga perubahan
     *            harga produk di masa depan tidak mempengaruhi catatan transaksi lama.
     * Dependency: transactions (parent), products (parent)
     */
    public function up(): void
    {
        Schema::create('transaction_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')
                  ->constrained('transactions')
                  ->onDelete('cascade')
                  ->comment('Foreign key ke transactions. Jika header transaksi dihapus (soft delete tidak berlaku di sini), detail ikut terhapus (CASCADE)');
            $table->foreignId('product_id')
                  ->constrained('products')
                  ->onDelete('restrict')
                  ->comment('Foreign key ke products, produk apa yang terjual pada baris ini');
            $table->integer('quantity')
                  ->comment('Jumlah unit produk yang terjual dalam transaksi ini');
            $table->decimal('price_at_sale', 12, 2)
                  ->comment('Harga jual per unit pada SAAT TRANSAKSI TERJADI. Nilai ini disalin dari products.selling_price dan TIDAK AKAN BERUBAH meskipun harga produk diperbarui di kemudian hari');
            $table->decimal('discount_per_item', 12, 2)
                  ->default(0)
                  ->comment('Diskon yang diberikan khusus untuk item/produk ini per unit');
            $table->decimal('subtotal', 12, 2)
                  ->comment('Total harga untuk baris ini: (price_at_sale - discount_per_item) * quantity');
            $table->timestamps();

            // Composite Unique: Satu produk hanya boleh muncul SATU KALI dalam satu transaksi.
            // Jika kasir scan produk yang sama, quantity-nya yang ditambah, bukan membuat baris baru.
            $table->unique(['transaction_id', 'product_id'], 'uq_td_transaction_product');

            // Index untuk performa query dan pelaporan penjualan per produk
            $table->index('transaction_id');
            $table->index('product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaction_details');
    }
};
