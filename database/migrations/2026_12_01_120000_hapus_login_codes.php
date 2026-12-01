<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Masuk wali kini memakai kata sandi yang diperiksa Core Platform, jadi kode masuk lewat email tidak dipakai lagi.
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('login_codes');
    }

    public function down(): void
    {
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
};
