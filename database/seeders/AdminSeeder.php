<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('AdminSeeder hanya untuk pengembangan.');
        }

        $sandi = config('portal.admin_seed_password');

        if (! is_string($sandi) || strlen($sandi) < 12) {
            throw new RuntimeException('Isi ADMIN_SEED_PASSWORD di .env (minimal 12 karakter).');
        }

        $akun = [
            ['admin.yayasan@example.test', 'Admin Yayasan', 'admin_yayasan', null],
            ['admin.sd@example.test', 'Admin SD', 'admin_jenjang', 'SD'],
        ];

        foreach ($akun as [$email, $nama, $peran, $jenjang]) {
            $admin = AdminUser::where('email', $email)->first() ?? new AdminUser();

            $admin->forceFill([
                'nama' => $nama,
                'email' => $email,
                'password' => $sandi, // di-hash otomatis oleh cast model
                'peran' => $peran,
                'jenjang' => $jenjang,
            ])->save();
        }
    }
}