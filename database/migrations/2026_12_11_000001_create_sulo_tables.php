<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bahan_baku', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->string('kategori'); // kain, benang_jahit, benang_bordir, pelapis_bordir, listrik, aksesoris, lainnya
            $table->string('satuan');
            $table->decimal('harga_per_satuan', 15, 2);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('riwayat_harga_bahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bahan_baku_id')->constrained('bahan_baku')->cascadeOnDelete();
            $table->decimal('harga_lama', 15, 2);
            $table->decimal('harga_baru', 15, 2);
            $table->date('berlaku_mulai');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('mesin', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->decimal('harga_beli', 15, 2);
            $table->date('tanggal_beli')->nullable();
            $table->unsignedInteger('umur_ekonomis_bulan');
            $table->decimal('nilai_sisa', 15, 2)->default(0);
            $table->decimal('daya_kw', 8, 3)->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('jenis_stola', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->string('ukuran')->nullable();
            $table->string('warna')->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('foto')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('komposisi_bahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_stola_id')->constrained('jenis_stola')->cascadeOnDelete();
            $table->foreignId('bahan_baku_id')->constrained('bahan_baku')->restrictOnDelete();
            $table->decimal('jumlah', 12, 4);
            $table->decimal('persen_susut', 5, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('proses_produksi', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->decimal('tarif_per_jam', 15, 2);
            $table->foreignId('mesin_id')->nullable()->constrained('mesin')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('proses_stola', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_stola_id')->constrained('jenis_stola')->cascadeOnDelete();
            $table->foreignId('proses_produksi_id')->constrained('proses_produksi')->restrictOnDelete();
            $table->unsignedInteger('menit')->default(0);
            $table->decimal('upah_borongan', 15, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('biaya_overhead', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('kategori')->nullable();
            $table->decimal('nominal_per_bulan', 15, 2);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('strategi_margin', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('tipe'); // markup, margin, nominal
            $table->decimal('nilai', 15, 2);
            $table->unsignedInteger('pembulatan')->default(1000);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_perusahaan')->default('PT SULO');
            $table->string('logo')->nullable();
            $table->unsignedInteger('kapasitas_produksi_per_bulan')->default(200);
            $table->string('metode_alokasi_overhead')->default('per_unit'); // per_unit, per_menit
            $table->unsignedInteger('total_menit_produksi_per_bulan')->default(24000);
            $table->decimal('ppn_persen', 5, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('perhitungan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor')->unique();
            $table->foreignId('jenis_stola_id')->constrained('jenis_stola')->restrictOnDelete();
            $table->foreignId('strategi_margin_id')->nullable()->constrained('strategi_margin')->nullOnDelete();
            $table->unsignedInteger('jumlah');
            $table->decimal('biaya_bahan', 15, 2);
            $table->decimal('biaya_upah', 15, 2);
            $table->decimal('biaya_overhead', 15, 2);
            $table->decimal('hpp_per_unit', 15, 2);
            $table->decimal('harga_jual_per_unit', 15, 2);
            $table->decimal('laba_per_unit', 15, 2);
            $table->decimal('total_penjualan', 15, 2);
            $table->decimal('total_laba', 15, 2);
            $table->json('detail')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['perhitungan', 'pengaturan', 'strategi_margin', 'biaya_overhead', 'proses_stola', 'proses_produksi', 'komposisi_bahan', 'jenis_stola', 'mesin', 'riwayat_harga_bahan', 'bahan_baku'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
