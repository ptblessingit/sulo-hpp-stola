<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelanggan', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('jenis')->default('jemaat'); // jemaat, klasis, lembaga, perorangan
            $table->string('kontak_person')->nullable();
            $table->string('telepon')->nullable();
            $table->string('email')->nullable();
            $table->text('alamat')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('pesanan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor')->unique();
            $table->foreignId('pelanggan_id')->constrained('pelanggan')->restrictOnDelete();
            $table->date('tanggal');
            $table->date('tanggal_kirim')->nullable();
            $table->string('status')->default('penawaran');
            $table->decimal('diskon', 15, 2)->default(0);
            $table->decimal('ppn_persen', 5, 2)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('total_hpp', 15, 2)->default(0);
            $table->decimal('uang_muka', 15, 2)->default(0);
            $table->decimal('dibayar', 15, 2)->default(0);
            $table->string('nomor_invoice')->nullable()->unique();
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('pesanan_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $table->foreignId('jenis_stola_id')->constrained('jenis_stola')->restrictOnDelete();
            $table->foreignId('strategi_margin_id')->nullable()->constrained('strategi_margin')->nullOnDelete();
            $table->string('keterangan')->nullable(); // warna, tulisan bordir, ukuran khusus
            $table->unsignedInteger('jumlah');
            $table->decimal('hpp_per_unit', 15, 2)->default(0);
            $table->decimal('harga_satuan', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });

        Schema::create('pesanan_status_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $table->string('status');
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['pesanan_status_log', 'pesanan_item', 'pesanan', 'pelanggan'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
