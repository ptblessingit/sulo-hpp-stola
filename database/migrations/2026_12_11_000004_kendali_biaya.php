<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Produk selain stola: tabel jenis_stola dipakai sebagai tabel produk.
        Schema::table('jenis_stola', function (Blueprint $table) {
            $table->string('kategori')->default('stola')->after('nama');
            $table->string('satuan')->default('pcs')->after('kategori');
        });

        // Stok bahan.
        Schema::table('bahan_baku', function (Blueprint $table) {
            $table->boolean('lacak_stok')->default(true);
            $table->decimal('stok', 14, 4)->default(0);
            $table->decimal('stok_minimum', 14, 4)->default(0);
        });
        DB::table('bahan_baku')->where('kategori', 'listrik')->update(['lacak_stok' => false]);

        Schema::create('mutasi_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bahan_baku_id')->constrained('bahan_baku')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('tipe'); // masuk, keluar, penyesuaian
            $table->decimal('jumlah', 14, 4); // positif menambah, negatif mengurangi stok
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->foreignId('pesanan_id')->nullable()->constrained('pesanan')->nullOnDelete();
            $table->string('keterangan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        // Rincian HPP per item agar bisa dibandingkan dengan biaya aktual.
        Schema::table('pesanan_item', function (Blueprint $table) {
            $table->decimal('bahan_per_unit', 15, 2)->default(0);
            $table->decimal('upah_per_unit', 15, 2)->default(0);
            $table->decimal('overhead_per_unit', 15, 2)->default(0);
        });

        Schema::table('pesanan', function (Blueprint $table) {
            $table->boolean('stok_dipotong')->default(false);
            $table->decimal('upah_aktual', 15, 2)->nullable();
            $table->decimal('biaya_lain_aktual', 15, 2)->default(0);
            $table->string('catatan_biaya')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', fn (Blueprint $t) => $t->dropColumn(['stok_dipotong', 'upah_aktual', 'biaya_lain_aktual', 'catatan_biaya']));
        Schema::table('pesanan_item', fn (Blueprint $t) => $t->dropColumn(['bahan_per_unit', 'upah_per_unit', 'overhead_per_unit']));
        Schema::dropIfExists('mutasi_stok');
        Schema::table('bahan_baku', fn (Blueprint $t) => $t->dropColumn(['lacak_stok', 'stok', 'stok_minimum']));
        Schema::table('jenis_stola', fn (Blueprint $t) => $t->dropColumn(['kategori', 'satuan']));
    }
};
