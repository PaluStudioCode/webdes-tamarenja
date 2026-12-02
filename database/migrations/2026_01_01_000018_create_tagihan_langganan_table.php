<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tagihan_langganan', function (Blueprint $table): void {
            $table->id();
            $table->string('nomor_invoice', 40)->unique();
            $table->unsignedSmallInteger('tahun_periode')->index();
            $table->string('judul_tagihan', 180);
            $table->date('periode_mulai');
            $table->date('periode_selesai');
            $table->date('tanggal_jatuh_tempo')->index();
            $table->unsignedBigInteger('nominal');
            $table->json('rincian_biaya')->nullable();
            $table->string('status', 30)->default('belum_dibayar')->index();

            // Informasi bukti transfer manual dari Kantor Desa
            $table->string('nama_pengirim', 150)->nullable();
            $table->string('bank_pengirim', 100)->nullable();
            $table->date('tanggal_transfer')->nullable();
            $table->unsignedBigInteger('nominal_transfer')->nullable();
            $table->text('catatan_desa')->nullable();
            $table->string('bukti_transfer_path', 255)->nullable();
            $table->string('bukti_transfer_mime', 80)->nullable();
            $table->timestamp('diunggah_pada')->nullable();

            // Informasi verifikasi 1 akun pengelola
            $table->foreignId('dikonfirmasi_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('dikonfirmasi_pada')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->text('catatan_pengelola')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tagihan_langganan');
    }
};
