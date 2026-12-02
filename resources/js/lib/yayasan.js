// Teks dan foto identitas yayasan untuk halaman depan dan tata letak.
// Ganti isinya dengan data resmi yayasan; komponen tidak perlu diubah.
// Foto diletakkan di folder public/images (lihat nama berkas di bawah).

export const YAYASAN = {
    nama: 'Yayasan Putra Harapan',
    namaPendek: 'Putra Harapan',

    judul: ['Kabar Sekolah Anak,', 'Dalam Satu Portal'],
    skrip: 'Tumbuh Bersama',
    deskripsi:
        'Pantau nilai, presensi, dan SPP anak, baca pengumuman sekolah, dan sampaikan keluhan ke Humas dari PAUD sampai SMA.',
    logo: '/images/logo.png',
    logoPutih: '/images/logoputih.png',
    fotoHero: '/images/landing.jpg',
    fotoAjakan: '/images/landing.jpg',

    sorotan: [
        { ikon: 'toga', judul: 'Empat jenjang', isi: 'PAUD sampai SMA' },
        { ikon: 'perisai', judul: 'Data resmi', isi: 'Langsung dari sekolah' },
        { ikon: 'bantuan', judul: 'Humas', isi: 'Siap membantu' },
    ],

    keunggulan: [
        { ikon: 'buku', judul: 'Nilai dan presensi', isi: 'Nilai UTS dan UAS, kehadiran, kedisiplinan, dan rapor anak dari SIA.' },
        { ikon: 'dompet', judul: 'Tagihan SPP', isi: 'Bulan yang sudah lunas dan yang masih perlu dibayar, langsung dari bagian keuangan.' },
        { ikon: 'pengumuman', judul: 'Pengumuman sekolah', isi: 'Kegiatan dan informasi sesuai jenjang anak, lengkap dengan berkasnya.' },
        { ikon: 'pesan', judul: 'Keluhan ke Humas', isi: 'Sampaikan masalah dan terima balasan Humas di halaman yang sama.' },
    ],

    jenjang: [
        { nama: 'PAUD', label: 'Usia dini', foto: '/images/paud.jpg', isi: 'Capaian perkembangan anak dan jadwal kegiatan mingguan.' },
        { nama: 'SD', label: 'Sekolah dasar', foto: '/images/logosd.jpg', isi: 'Nilai UTS dan UAS, presensi, kedisiplinan, dan rapor.' },
        { nama: 'SMP', label: 'Asrama tersedia', foto: '/images/logosmp.jpg', isi: 'Akademik, SPP, dan kegiatan asrama bagi siswa berasrama.' },
        { nama: 'SMA', label: 'Asrama tersedia', foto: '/images/logosma.jpg', isi: 'Akademik, SPP, dan kegiatan asrama bagi siswa berasrama.' },
    ],

    // urutan sungguhan, jadi diberi nomor
    langkah: [
        { judul: 'Siapkan akun wali', isi: 'Email dan kata sandi wali diberikan oleh sekolah. Akun yang sama dipakai di portal ini.' },
        { judul: 'Masuk ke portal', isi: 'Klik Masuk, pilih Wali murid, lalu isi email dan kata sandi.' },
        { judul: 'Tautkan anak', isi: 'Masukkan NIK anak di menu Data Anak. Ulangi untuk setiap anak.' },
    ],

    // TODO: isi dengan data resmi yayasan
    alamat: 'Alamat yayasan (isi di resources/js/lib/yayasan.js)',
    telepon: '(0281) 000-000',
    email: 'humas@yayasan.example',
    jamLayanan: 'Senin sampai Jumat, 07.00 sampai 15.00',
}