<?php

namespace App\Services;

use App\Models\AdminUser;
use App\Models\AuditLog;
use App\Models\Informasi;
use App\Models\PesanTiket;
use App\Models\Tiket;
use App\Models\WaliAnak;
use App\Models\WaliUser;
use App\Services\Sumber\MdmAdminClient;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Menghitung rekap pemakaian portal untuk panel admin.
 *
 * Aturan yang dijaga:
 * - hanya angka gabungan: tidak ada nama, email, id wali, atau id siswa yang keluar;
 * - admin yayasan melihat semua jenjang, admin jenjang hanya wali yang punya anak
 *   aktif di jenjangnya (data login gagal dan cakupan MDM hanya untuk admin yayasan,
 *   karena tidak bisa dipilah per jenjang).
 */
class RekapPortal
{
    /** Pilihan periode (hari). Audit log disimpan 365 hari, jadi itu batas terjauh. */
    public const PERIODE = [7 => '7 hari terakhir', 30 => '30 hari terakhir', 90 => '3 bulan terakhir', 365 => '1 tahun terakhir'];

    public const BAWAAN = 30;

    private const BATAS_DAFTAR_INFORMASI = 50;

    public function __construct(private MdmAdminClient $mdm) {}

    /** @return array<string, mixed> */
    public function hitung(AdminUser $admin, int $hari, bool $semuaInformasi = false): array
    {
        $sekarang = CarbonImmutable::now();
        $sejak = $sekarang->subDays($hari - 1)->startOfDay();

        return [
            'lingkup' => $this->jenjang($admin) ?? 'SEMUA',
            'periode' => ['hari' => $hari, 'label' => self::PERIODE[$hari] ?? "{$hari} hari", 'sejak' => $sejak->toDateString(), 'sampai' => $sekarang->toDateString()],
            'akun' => $this->akun($admin, $sejak, $sekarang, $hari),
            'keluhan' => $this->keluhan($admin, $sejak),
            'informasi' => $this->informasi($admin, $sejak, $semuaInformasi),
        ];
    }

    // ------------------------------------------------------------------ akun dan login

    private function akun(AdminUser $admin, CarbonImmutable $sejak, CarbonImmutable $sekarang, int $hari): array
    {
        $yayasan = $this->jenjang($admin) === null;
        $wali = fn () => $this->waliDalamLingkup($admin);

        $terdaftar = $wali()->count();
        $totalMdm = $yayasan ? $this->mdm->totalOrangTua() : null;

        $login = AuditLog::query()
            ->where('aktor_tipe', 'wali')
            ->where('aksi', 'masuk')
            ->where('created_at', '>=', $sejak)
            ->when(! $yayasan, fn ($q) => $q->where('hasil', 'berhasil')->whereIn('aktor_id', $this->idWaliJenjang($admin)));

        // per hari untuk periode pendek, per bulan untuk 1 tahun
        $perBulan = $hari > 90;
        $panjang = $perBulan ? 7 : 10;
        $baris = (clone $login)
            ->selectRaw("SUBSTR(created_at, 1, {$panjang}) as waktu, hasil, COUNT(*) as jumlah")
            ->groupBy('waktu', 'hasil')
            ->get();

        $deret = [];
        for ($t = $perBulan ? $sejak->startOfMonth() : $sejak; $t <= $sekarang; $t = $perBulan ? $t->addMonth() : $t->addDay()) {
            $deret[$t->format($perBulan ? 'Y-m' : 'Y-m-d')] = ['berhasil' => 0, 'gagal' => 0];
        }
        foreach ($baris as $b) {
            if (isset($deret[$b->waktu])) {
                $kunci = $b->hasil === 'berhasil' ? 'berhasil' : 'gagal';
                $deret[$b->waktu][$kunci] += (int) $b->jumlah;
            }
        }

        $baruPerBulan = [];
        $awal = $sekarang->startOfMonth()->subMonths(5);
        $hitungBaru = $wali()
            ->where('created_at', '>=', $awal)
            ->selectRaw('SUBSTR(created_at, 1, 7) as bulan, COUNT(*) as jumlah')
            ->groupBy('bulan')
            ->pluck('jumlah', 'bulan');
        for ($t = $awal; $t <= $sekarang; $t = $t->addMonth()) {
            $baruPerBulan[] = ['bulan' => $t->format('Y-m'), 'jumlah' => (int) ($hitungBaru[$t->format('Y-m')] ?? 0)];
        }

        $anak = WaliAnak::query()
            ->aktif()
            ->when(! $yayasan, fn ($q) => $q->where('jenjang', $this->jenjang($admin)))
            ->selectRaw('jenjang, COUNT(*) as jumlah, SUM(CASE WHEN status_asrama THEN 1 ELSE 0 END) as asrama')
            ->groupBy('jenjang')
            ->get()
            ->keyBy('jenjang');
        $daftarJenjang = $yayasan ? Informasi::JENJANG : [$this->jenjang($admin)];

        return [
            'terdaftar' => $terdaftar,
            'aktif' => $wali()->where('last_login_at', '>=', $sejak)->count(),
            'baru' => $wali()->where('created_at', '>=', $sejak)->count(),
            'belum_tautkan' => $yayasan
                ? WaliUser::query()->whereNotIn('id', WaliAnak::query()->aktif()->select('wali_id'))->count()
                : null,
            'cakupan' => $yayasan ? [
                'total_mdm' => $totalMdm,
                'persen' => $totalMdm ? round($terdaftar / $totalMdm * 100, 1) : null,
            ] : null,
            'login' => [
                'satuan' => $perBulan ? 'bulan' : 'hari',
                'berhasil' => array_sum(array_column($deret, 'berhasil')),
                'gagal' => $yayasan ? array_sum(array_column($deret, 'gagal')) : null,
                'wali_unik' => (clone $login)->where('hasil', 'berhasil')->distinct()->count('aktor_id'),
                'deret' => collect($deret)->map(fn ($v, $k) => ['waktu' => $k, 'berhasil' => $v['berhasil'], 'gagal' => $yayasan ? $v['gagal'] : null])->values()->all(),
            ],
            'baru_per_bulan' => $baruPerBulan,
            'anak_per_jenjang' => collect($daftarJenjang)->map(fn ($j) => [
                'jenjang' => $j,
                'anak' => (int) ($anak[$j]->jumlah ?? 0),
                'asrama' => (int) ($anak[$j]->asrama ?? 0),
            ])->all(),
        ];
    }

    // ------------------------------------------------------------------ keluhan

    private function keluhan(AdminUser $admin, CarbonImmutable $sejak): array
    {
        $jenjang = $this->jenjang($admin);

        $tiket = Tiket::query()
            ->where('created_at', '>=', $sejak)
            ->when($jenjang !== null, function (Builder $q) use ($jenjang) {
                // keluhan tentang anak di jenjang ini, atau keluhan umum dari wali jenjang ini
                $q->where(function (Builder $q) use ($jenjang) {
                    $q->whereIn('anak_link_id', WaliAnak::query()->where('jenjang', $jenjang)->select('id'))
                        ->orWhere(fn (Builder $q) => $q->whereNull('anak_link_id')
                            ->whereIn('wali_id', WaliAnak::query()->aktif()->where('jenjang', $jenjang)->select('wali_id')));
                });
            });

        $daftar = (clone $tiket)->get(['id', 'kategori', 'status', 'anak_link_id', 'created_at', 'selesai_at']);

        // tanggapan pertama Humas per tiket
        $balasan = $daftar->isEmpty() ? collect() : PesanTiket::query()
            ->whereIn('tiket_id', $daftar->pluck('id'))
            ->where('pengirim', 'humas')
            ->selectRaw('tiket_id, MIN(created_at) as pertama')
            ->groupBy('tiket_id')
            ->pluck('pertama', 'tiket_id');

        $menitTanggap = [];
        $menitSelesai = [];
        foreach ($daftar as $t) {
            if (isset($balasan[$t->id])) {
                $menitTanggap[] = max(0, $t->created_at->diffInMinutes(CarbonImmutable::parse($balasan[$t->id]), true));
            }
            if ($t->status === Tiket::SELESAI && $t->selesai_at) {
                $menitSelesai[] = max(0, $t->created_at->diffInMinutes($t->selesai_at, true));
            }
        }

        $perJenjang = null;
        if ($jenjang === null) {
            $jenjangAnak = WaliAnak::query()->whereIn('id', $daftar->pluck('anak_link_id')->filter())->pluck('jenjang', 'id');
            $hitung = $daftar->countBy(fn ($t) => $jenjangAnak[$t->anak_link_id] ?? 'UMUM');
            $perJenjang = collect([...Informasi::JENJANG, 'UMUM'])
                ->map(fn ($j) => ['jenjang' => $j, 'jumlah' => (int) ($hitung[$j] ?? 0)])
                ->all();
        }

        $status = $daftar->countBy('status');
        $kategori = $daftar->countBy('kategori');

        return [
            'total' => $daftar->count(),
            'status' => collect(Tiket::STATUS)->map(fn ($label, $k) => ['kunci' => $k, 'label' => $label, 'jumlah' => (int) ($status[$k] ?? 0)])->values()->all(),
            'kategori' => collect(Tiket::KATEGORI)->map(fn ($label, $k) => ['kunci' => $k, 'label' => $label, 'jumlah' => (int) ($kategori[$k] ?? 0)])->values()->all(),
            'tanggapan' => [
                'terjawab' => count($menitTanggap),
                'belum' => $daftar->count() - count($menitTanggap),
                'rata_menit' => $this->rata($menitTanggap),
                'median_menit' => $this->median($menitTanggap),
            ],
            'penyelesaian' => [
                'selesai' => count($menitSelesai),
                'rata_menit' => $this->rata($menitSelesai),
                'median_menit' => $this->median($menitSelesai),
            ],
            'per_jenjang' => $perJenjang,
        ];
    }

    // ------------------------------------------------------------------ informasi dibaca

    private function informasi(AdminUser $admin, CarbonImmutable $sejak, bool $semua): array
    {
        $jenjang = $this->jenjang($admin);
        $idWali = $jenjang === null ? null : $this->idWaliJenjang($admin);

        // jumlah wali sasaran: wali dengan anak aktif di jenjang itu; "semua jenjang" = seluruh wali
        $sasaranJenjang = WaliAnak::query()->aktif()
            ->selectRaw('jenjang, COUNT(DISTINCT wali_id) as jumlah')
            ->groupBy('jenjang')
            ->pluck('jumlah', 'jenjang');
        $semuaWali = WaliUser::query()->count();

        $query = Informasi::query()
            ->where('created_at', '>=', $sejak)
            ->when($jenjang !== null, fn ($q) => $q->whereIn('jenjang_sasaran', [$jenjang, Informasi::SEMUA]))
            ->withCount(['pembaca' => fn ($q) => $idWali ? $q->whereIn('wali_id', $idWali) : $q])
            ->latest('created_at')
            ->orderByDesc('id');

        $total = (clone $query)->count();
        $daftar = ($semua ? $query : $query->limit(self::BATAS_DAFTAR_INFORMASI))
            ->get(['id', 'judul', 'jenjang_sasaran', 'created_at'])
            ->map(function (Informasi $i) use ($jenjang, $sasaranJenjang, $semuaWali) {
                $sasaran = match (true) {
                    $jenjang !== null => (int) ($sasaranJenjang[$jenjang] ?? 0),
                    $i->jenjang_sasaran === Informasi::SEMUA => $semuaWali,
                    default => (int) ($sasaranJenjang[$i->jenjang_sasaran] ?? 0),
                };

                return [
                    'id' => $i->id,
                    'judul' => $i->judul,
                    'jenjang' => $i->jenjang_sasaran,
                    'dibuat' => $i->created_at?->toIso8601String(),
                    'dibaca' => (int) $i->pembaca_count,
                    'sasaran' => $sasaran,
                    'persen' => $sasaran > 0 ? round(min($i->pembaca_count, $sasaran) / $sasaran * 100, 1) : null,
                ];
            });

        $berpersen = $daftar->pluck('persen')->filter(fn ($p) => $p !== null);

        return [
            'total' => $total,
            'ditampilkan' => $daftar->count(),
            'total_dibaca' => (int) $daftar->sum('dibaca'),
            'rata_persen' => $berpersen->isEmpty() ? null : round($berpersen->avg(), 1),
            'daftar' => $daftar->values()->all(),
        ];
    }

    // ------------------------------------------------------------------ bantuan

    /** null untuk admin yayasan (semua jenjang). */
    private function jenjang(AdminUser $admin): ?string
    {
        return $admin->peran === AdminUser::JENJANG ? (string) $admin->jenjang : null;
    }

    private function waliDalamLingkup(AdminUser $admin): Builder
    {
        return WaliUser::query()->when(
            $this->jenjang($admin) !== null,
            fn ($q) => $q->whereIn('id', $this->idWaliJenjang($admin))
        );
    }

    /** Subkueri id wali yang punya anak aktif di jenjang admin. */
    private function idWaliJenjang(AdminUser $admin): Builder
    {
        return WaliAnak::query()->aktif()->where('jenjang', $this->jenjang($admin))->select('wali_id');
    }

    private function rata(array $nilai): ?int
    {
        return $nilai === [] ? null : (int) round(array_sum($nilai) / count($nilai));
    }

    private function median(array $nilai): ?int
    {
        if ($nilai === []) {
            return null;
        }
        sort($nilai);
        $n = count($nilai);
        $tengah = intdiv($n, 2);

        return (int) round($n % 2 ? $nilai[$tengah] : ($nilai[$tengah - 1] + $nilai[$tengah]) / 2);
    }
}
