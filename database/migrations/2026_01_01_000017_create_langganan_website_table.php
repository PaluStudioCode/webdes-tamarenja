<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('langganan_website', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_paket', 150)->default('Langganan Website Resmi Desa Tahunan');
            $table->unsignedBigInteger('nominal_tahunan')->default(2500000);
            $table->json('rincian_biaya_default')->nullable();
            $table->date('berlaku_mulai')->nullable();
            $table->date('berlaku_sampai')->nullable()->index();
            $table->boolean('is_ditangguhkan')->default(false);
            $table->string('nama_bank', 80)->default('BNI');
            $table->string('nomor_rekening', 80)->default('1340480774');
            $table->string('atas_nama_rekening', 150)->default('DAMSIK');
            $table->string('nama_pengelola', 150)->nullable();
            $table->string('no_wa_pengelola', 30)->nullable();
            $table->text('catatan_pembayaran')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('langganan_website');
    }
};
