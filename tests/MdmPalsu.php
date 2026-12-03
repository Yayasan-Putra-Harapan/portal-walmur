<?php

namespace Tests;

/** Contoh respons AuthApi dan KaryawanApi MDM untuk Http::fake di test. */
trait MdmPalsu
{
    protected function responsLogin(array $user): array
    {
        return [
            'status' => 'success',
            'message' => 'Autentikasi berhasil.',
            'data' => [
                'token' => 'tok-uji',
                'token_type' => 'Bearer',
                'user' => $user + [
                    'username' => null, 'unit_id' => null, 'unit' => null, 'is_aktif' => true,
                    'karyawan_id' => null, 'karyawan' => null, 'siswa_id' => null, 'siswa' => null,
                    'orang_tua_id' => null, 'orang_tua' => null,
                ],
            ],
        ];
    }

    protected function loginWali(string $orangTuaId = 'G-001', string $nama = 'Budi Santoso'): array
    {
        return $this->responsLogin([
            'id' => 501, 'name' => $nama, 'email' => 'wali.satu@example.test', 'role' => 'orang_tua',
            'orang_tua_id' => $orangTuaId, 'orang_tua' => ['id' => $orangTuaId, 'nama_wali' => $nama],
        ]);
    }

    protected function loginKaryawan(int $karyawanId = 11, bool $aktif = true): array
    {
        return $this->responsLogin([
            'id' => 100 + $karyawanId, 'name' => 'Ahmad Fauzi', 'email' => 'guru.satu@example.test', 'role' => 'karyawan',
            'karyawan_id' => $karyawanId,
            'karyawan' => $this->karyawanMdm($karyawanId, $aktif),
        ]);
    }

    protected function loginSuperadmin(): array
    {
        return $this->responsLogin([
            'id' => 1, 'name' => 'Superadmin Yayasan', 'email' => 'superadmin@example.test', 'role' => 'superadmin',
        ]);
    }

    protected function karyawanMdm(int $id = 11, bool $aktif = true, string $kodeUnit = 'SD'): array
    {
        return [
            'id' => $id, 'nip' => '1987'.$id, 'nama' => 'Guru '.$id, 'email' => "guru{$id}@example.test",
            'role' => 'Guru', 'is_aktif' => $aktif,
            'unit' => ['id' => 2, 'kode_unit' => $kodeUnit, 'nama_unit' => $kodeUnit.' Putra Harapan', 'jenjang' => $kodeUnit],
        ];
    }

    /** Bentuk paginasi Laravel seperti MDM. */
    protected function halamanMdm(array $data, int $halaman = 1, int $terakhir = 1): array
    {
        return [
            'data' => $data,
            'links' => ['first' => null, 'last' => null, 'prev' => null, 'next' => $halaman < $terakhir ? 'http://x?page='.($halaman + 1) : null],
            'meta' => ['current_page' => $halaman, 'last_page' => $terakhir, 'per_page' => 100, 'total' => count($data)],
        ];
    }
}
