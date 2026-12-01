<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('password');                 // berisi hash
            $table->string('peran', 20);                // admin_yayasan | admin_jenjang
            $table->string('jenjang', 10)->nullable();  // PAUD | SD | SMP | SMA, kosong untuk admin yayasan
            $table->boolean('aktif')->default(true);
            $table->dateTime('last_login_at')->nullable();
            $table->timestamps();
        });

        Schema::create('wali_users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('core_guardian_id', 64)->unique();
            $table->dateTime('last_login_at')->nullable();
            $table->timestamps();
        });

        Schema::create('login_codes', function (Blueprint $table) {
            $table->id();
            $table->string('core_guardian_id', 64)->index();
            $table->string('code_hash');
            $table->dateTime('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_codes');
        Schema::dropIfExists('wali_users');
        Schema::dropIfExists('admin_users');
    }
};