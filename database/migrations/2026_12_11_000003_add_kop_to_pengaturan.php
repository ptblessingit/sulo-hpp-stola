<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan', function (Blueprint $table) {
            $table->text('alamat_perusahaan')->nullable();
            $table->string('telepon_perusahaan')->nullable();
            $table->text('rekening_bank')->nullable();
            $table->unsignedInteger('masa_berlaku_penawaran_hari')->default(14);
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan', function (Blueprint $table) {
            $table->dropColumn(['alamat_perusahaan', 'telepon_perusahaan', 'rekening_bank', 'masa_berlaku_penawaran_hari']);
        });
    }
};
