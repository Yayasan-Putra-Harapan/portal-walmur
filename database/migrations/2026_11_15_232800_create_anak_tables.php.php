<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tautan wali dan anak. Tidak ada kolom NIK.
        Schema::create('wali_anak', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('wali_id')->constrained('wali_users')->cascadeOnDelete();
            $table->string('core_student_id', 64);
            $table->string('jenjang', 10);
            $table->boolean('status_asrama')->default(false);
            $table->string('status', 10)->default('aktif'); // aktif | dicabut
            $table->dateTime('linked_at');
            $table->dateTime('last_verified_at')->nullable();
            $table->timestamps();

            $table->unique(['wali_id', 'core_student_id']);
        });

        // Dasar pembatasan percobaan NIK. Tanpa NIK.
        Schema::create('link_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('wali_id')->constrained('wali_users')->cascadeOnDelete();
            $table->string('hasil', 20); // berhasil | gagal | dikunci
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['wali_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('link_attempts');
        Schema::dropIfExists('wali_anak');
    }
};