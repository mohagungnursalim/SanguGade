<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tagihan_pedagangs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedagang_id')->constrained('pedagangs')->cascadeOnDelete();
            $table->foreignId('pasar_id')->constrained('pasars')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->decimal('nominal_tagihan', 15, 2)->default(0);
            $table->decimal('nominal_dibayar', 15, 2)->default(0);
            $table->enum('status', ['belum_bayar', 'sebagian', 'lunas'])->default('belum_bayar');
            $table->date('tanggal_bayar')->nullable();
            $table->string('metode_pembayaran', 50)->nullable();
            $table->string('nomor_kuitansi', 60)->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['pedagang_id', 'tahun', 'bulan'], 'tagihan_pedagang_periode_unique');
            $table->index(['pasar_id', 'tahun', 'bulan', 'status'], 'tagihan_pasar_periode_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tagihan_pedagangs');
    }
};

