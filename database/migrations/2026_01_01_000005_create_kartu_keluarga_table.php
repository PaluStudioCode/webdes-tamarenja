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
        Schema::create('kartu_keluarga', function (Blueprint $table) {
            $table->id();
            $table->char('nomor_kk', 16)->unique();
            $table->string('dusun', 100);
            $table->string('rt', 5);
            $table->string('rw', 5);
            $table->text('alamat')->nullable();
            $table->string('status_kesejahteraan', 30)->default('non_prioritas');
            $table->string('status_kepemilikan_rumah', 50)->nullable();
            $table->string('kondisi_rumah', 50)->nullable();
            $table->string('jenis_listrik', 50)->nullable();
            $table->string('kamar_mandi', 30)->nullable();
            $table->string('penghasilan_bulanan', 100)->nullable();
            $table->string('kepemilikan_usaha', 150)->nullable();
            $table->string('kepemilikan_hewan_ternak', 150)->nullable();
            $table->string('kepemilikan_kendaraan_elektronik', 200)->nullable();
            $table->string('kepemilikan_shml', 50)->nullable();
            $table->string('kepemilikan_tanah_bidang', 50)->nullable();
            $table->string('kepemilikan_tanah_sawah', 50)->nullable();
            $table->text('tanaman')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('dusun');
            $table->index('status_kesejahteraan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kartu_keluarga');
    }
};
