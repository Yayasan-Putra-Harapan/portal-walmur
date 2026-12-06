<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\AuditLog;
use App\Services\RekapPortal;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rekap pemakaian portal (login wali, keluhan, informasi dibaca).
 * Admin yayasan: semua jenjang. Admin jenjang: jenjangnya sendiri.
 * Superadmin tidak punya akses (sudah dibatasi middleware admin.aktif, diperiksa lagi di sini).
 */
class RekapController extends Controller
{
    public function __construct(private RekapPortal $rekap) {}

    public function index(Request $request): Response
    {
        $admin = $this->admin($request);
        $hari = $this->periode($request);

        return Inertia::render('Admin/Rekap/Index', [
            'rekap' => $this->rekap->hitung($admin, $hari),
            'pilihanPeriode' => collect(RekapPortal::PERIODE)->map(fn ($label, $nilai) => ['nilai' => $nilai, 'label' => $label])->values(),
        ]);
    }

    public function unduh(Request $request): StreamedResponse
    {
        $admin = $this->admin($request);
        $hari = $this->periode($request);
        $data = $this->rekap->hitung($admin, $hari, semuaInformasi: true);

        AuditLog::create([
            'aktor_tipe' => 'admin',
            'aktor_id' => $admin->id,
            'aksi' => 'unduh_rekap',
            'objek' => 'rekap:'.$data['lingkup'].':'.$hari,
            'hasil' => 'berhasil',
            'ip' => $request->ip(),
        ]);

        $nama = 'rekap-portal-'.strtolower($data['lingkup']).'-'.$data['periode']['sampai'].'.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            $tulis = fn (array $baris) => fputcsv($out, array_map(fn ($v) => $this->aman($v), $baris), ';');

            $p = $data['periode'];
            $tulis(['Rekap Portal Wali Murid']);
            $tulis(['Lingkup', $data['lingkup'] === 'SEMUA' ? 'Semua jenjang' : 'Jenjang '.$data['lingkup']]);
            $tulis(['Periode', $p['label'], $p['sejak'].' s.d. '.$p['sampai']]);
            $tulis([]);

            $a = $data['akun'];
            $tulis(['AKUN DAN LOGIN WALI']);
            $tulis(['Wali terdaftar di portal', $a['terdaftar']]);
            $tulis(['Wali aktif (login dalam periode)', $a['aktif']]);
            $tulis(['Wali baru dalam periode', $a['baru']]);
            if ($a['belum_tautkan'] !== null) {
                $tulis(['Wali belum menautkan anak', $a['belum_tautkan']]);
            }
            if ($a['cakupan'] !== null) {
                $tulis(['Total orang tua di MDM', $a['cakupan']['total_mdm'] ?? 'tidak tersedia']);
                $tulis(['Cakupan (%)', $a['cakupan']['persen'] ?? 'tidak tersedia']);
            }
            $tulis(['Login berhasil', $a['login']['berhasil']]);
            if ($a['login']['gagal'] !== null) {
                $tulis(['Login gagal', $a['login']['gagal']]);
            }
            $tulis(['Wali berbeda yang login', $a['login']['wali_unik']]);
            $tulis([]);
            $tulis([$a['login']['satuan'] === 'bulan' ? 'Bulan' : 'Tanggal', 'Login berhasil', ...($a['login']['gagal'] !== null ? ['Login gagal'] : [])]);
            foreach ($a['login']['deret'] as $d) {
                $tulis([$d['waktu'], $d['berhasil'], ...($d['gagal'] !== null ? [$d['gagal']] : [])]);
            }
            $tulis([]);
            $tulis(['Bulan', 'Wali baru']);
            foreach ($a['baru_per_bulan'] as $b) {
                $tulis([$b['bulan'], $b['jumlah']]);
            }
            $tulis([]);
            $tulis(['Jenjang', 'Anak tertaut', 'Di asrama']);
            foreach ($a['anak_per_jenjang'] as $j) {
                $tulis([$j['jenjang'], $j['anak'], $j['asrama']]);
            }
            $tulis([]);

            $k = $data['keluhan'];
            $tulis(['KELUHAN']);
            $tulis(['Total keluhan', $k['total']]);
            foreach ($k['status'] as $s) {
                $tulis(['Status: '.$s['label'], $s['jumlah']]);
            }
            foreach ($k['kategori'] as $s) {
                $tulis(['Kategori: '.$s['label'], $s['jumlah']]);
            }
            $tulis(['Sudah ditanggapi Humas', $k['tanggapan']['terjawab']]);
            $tulis(['Belum ditanggapi', $k['tanggapan']['belum']]);
            $tulis(['Rata-rata tanggapan pertama (menit)', $k['tanggapan']['rata_menit'] ?? '-']);
            $tulis(['Median tanggapan pertama (menit)', $k['tanggapan']['median_menit'] ?? '-']);
            $tulis(['Keluhan selesai', $k['penyelesaian']['selesai']]);
            $tulis(['Rata-rata waktu penyelesaian (menit)', $k['penyelesaian']['rata_menit'] ?? '-']);
            $tulis(['Median waktu penyelesaian (menit)', $k['penyelesaian']['median_menit'] ?? '-']);
            if ($k['per_jenjang'] !== null) {
                foreach ($k['per_jenjang'] as $j) {
                    $tulis(['Jenjang: '.($j['jenjang'] === 'UMUM' ? 'Tanpa anak' : $j['jenjang']), $j['jumlah']]);
                }
            }
            $tulis([]);

            $i = $data['informasi'];
            $tulis(['INFORMASI DIBACA']);
            $tulis(['Judul', 'Sasaran', 'Diterbitkan', 'Wali membaca', 'Wali sasaran', 'Persen dibaca']);
            foreach ($i['daftar'] as $baris) {
                $tulis([
                    $baris['judul'],
                    $baris['jenjang'] === 'SEMUA' ? 'Semua jenjang' : $baris['jenjang'],
                    substr((string) $baris['dibuat'], 0, 10),
                    $baris['dibaca'],
                    $baris['sasaran'],
                    $baris['persen'] ?? '-',
                ]);
            }

            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function admin(Request $request): AdminUser
    {
        $admin = $request->user('admin');

        abort_unless(in_array($admin?->peran, [AdminUser::YAYASAN, AdminUser::JENJANG], true), 403, 'Rekap hanya untuk admin yayasan dan admin jenjang.');

        return $admin;
    }

    private function periode(Request $request): int
    {
        $hari = (int) $request->query('periode', RekapPortal::BAWAAN);

        return array_key_exists($hari, RekapPortal::PERIODE) ? $hari : RekapPortal::BAWAAN;
    }

    /** Cegah formula injection saat CSV dibuka di Excel (judul informasi ditulis admin). */
    private function aman(mixed $nilai): string
    {
        $teks = (string) $nilai;

        return preg_match('/^[=+\-@\t\r]/', $teks) && ! is_numeric($teks) ? "'".$teks : $teks;
    }
}
