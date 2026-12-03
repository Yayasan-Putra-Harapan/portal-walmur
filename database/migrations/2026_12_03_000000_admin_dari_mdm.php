<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Akun admin kini berasal dari MDM (Core Platform). Tabel admin_users menjadi
 * tabel plotting: guru/karyawan MDM yang ditetapkan superadmin sebagai admin portal.
 * Kata sandi tidak lagi disimpan portal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
            $table->string('core_user_id', 64)->nullable()->unique()->after('id');      // users.id di MDM
            $table->string('core_karyawan_id', 64)->nullable()->unique()->after('core_user_id'); // karyawan.id di MDM
            $table->string('nip', 50)->nullable()->after('email');
            $table->string('unit_mdm', 100)->nullable()->after('nip');                // nama unit di MDM, untuk tampilan
            $table->uuid('ditetapkan_oleh')->nullable()->after('aktif');               // admin_users.id superadmin
        });
    }

    public function down(): void
    {
        Schema::table('admin_users', function (Blueprint $table) {
            $table->dropUnique(['core_user_id']);
            $table->dropUnique(['core_karyawan_id']);
            $table->dropColumn(['core_user_id', 'core_karyawan_id', 'nip', 'unit_mdm', 'ditetapkan_oleh']);
        });
    }
};
