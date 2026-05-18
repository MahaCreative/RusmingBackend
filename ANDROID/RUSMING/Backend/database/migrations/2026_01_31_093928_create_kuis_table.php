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
        Schema::create('kuis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('materi_id')->constrained('materis')->onDelete('cascade');
            $table->string('judul_kuis');
            $table->text('deskripsi_kuis')->nullable();
            $table->string('tanggal_dibuat');
            $table->string('tanggal_diperbarui')->nullable();
            $table->string('status')->default('draft'); // published or draft
            $table->string('waktu_pengerjaan'); // in minutes
            $table->integer('jumlah_soal')->default(0);
            $table->integer('passing_grade')->default(0);
            $table->string('thumbnail')->nullable();
            $table->string('kode_kuis')->unique();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kuis');
    }
};
