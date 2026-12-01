<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tiket', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('humas_ticket_id', 64)->nullable()->unique();
            $table->foreignUuid('wali_id')->constrained('wali_users')->cascadeOnDelete();
            $table->foreignUuid('anak_link_id')->nullable()->constrained('wali_anak')->nullOnDelete(); // opsional, lihat D3
            $table->string('kategori', 50);
            $table->string('judul');
            $table->string('status', 20)->default('baru'); // baru ... selesai
            $table->timestamps();

            $table->index(['wali_id', 'status']);
        });

        Schema::create('pesan_tiket', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tiket_id')->constrained('tiket')->cascadeOnDelete();
            $table->uuid('client_msg_id')->unique();
            $table->string('humas_msg_id', 64)->nullable()->unique();
            $table->string('pengirim', 10);                    // wali | humas
            $table->text('isi');
            $table->string('status_kirim', 10)->default('menunggu'); // menunggu | terkirim | gagal
            $table->timestamps();
        });

        Schema::create('lampiran', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('pesan_tiket_id')->constrained('pesan_tiket')->cascadeOnDelete();
            $table->string('path');
            $table->string('nama_asli');
            $table->string('mime', 100);
            $table->unsignedInteger('ukuran');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lampiran');
        Schema::dropIfExists('pesan_tiket');
        Schema::dropIfExists('tiket');
    }
};