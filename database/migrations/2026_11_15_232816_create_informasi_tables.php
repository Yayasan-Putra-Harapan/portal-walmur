<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('informasi', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('judul');
            $table->text('isi');
            $table->date('tanggal')->nullable();
            $table->string('lokasi')->nullable();
            $table->string('jenjang_sasaran', 10)->index(); // PAUD | SD | SMP | SMA | SEMUA
            $table->foreignUuid('owner_admin_id')->constrained('admin_users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('berkas_informasi', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('informasi_id')->constrained('informasi')->cascadeOnDelete();
            $table->string('path');
            $table->string('nama_asli');
            $table->string('mime', 100);
            $table->unsignedInteger('ukuran');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berkas_informasi');
        Schema::dropIfExists('informasi');
    }
};