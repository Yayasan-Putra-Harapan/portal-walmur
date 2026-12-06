<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bahan rekap portal:
 * - informasi_dibaca: satu baris per wali per informasi (kapan pertama dibuka);
 * - tiket.selesai_at: kapan keluhan berstatus selesai, untuk waktu penyelesaian.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('informasi_dibaca', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('informasi_id')->constrained('informasi')->cascadeOnDelete();
            $table->foreignUuid('wali_id')->constrained('wali_users')->cascadeOnDelete();
            $table->dateTime('dibaca_at');

            $table->unique(['informasi_id', 'wali_id']);
            $table->index('dibaca_at');
        });

        Schema::table('tiket', function (Blueprint $table) {
            $table->dateTime('selesai_at')->nullable()->after('status');
        });

        // keluhan yang sudah selesai sebelum kolom ini ada: pakai waktu perubahan terakhir
        DB::table('tiket')
            ->where('status', 'selesai')
            ->whereNull('selesai_at')
            ->update(['selesai_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('tiket', function (Blueprint $table) {
            $table->dropColumn('selesai_at');
        });

        Schema::dropIfExists('informasi_dibaca');
    }
};
