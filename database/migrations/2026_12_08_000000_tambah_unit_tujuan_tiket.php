<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Unit tujuan keluhan (PG, TK, SD, SMP, SMA, BOARDING_SMP, BOARDING_SMA, UMUM),
 * supaya tiket langsung masuk ke akun Humas unit masing-masing.
 * Keluhan lama dibiarkan kosong (null).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tiket', function (Blueprint $table) {
            $table->string('unit_tujuan', 20)->nullable()->after('kategori');
            $table->index('unit_tujuan');
        });
    }

    public function down(): void
    {
        Schema::table('tiket', function (Blueprint $table) {
            $table->dropIndex(['unit_tujuan']);
            $table->dropColumn('unit_tujuan');
        });
    }
};
