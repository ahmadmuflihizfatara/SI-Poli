<?php

/*
 * Naskah tutorial: mentor (burung hantu) menunjuk fitur di layar satu per satu. Ditampilkan partials/tutorial lewat tombol Tutorial di sidebar.
 * Urutan bab = urutan tur lengkap.
 *
 * 'route'   = nama route halaman bab ini; yang pertama dipakai sebagai alamatnya, sisanya halaman lain dengan tampilan yang sama.
 *             ['*'] = bisa dijelaskan dari halaman mana pun.
 * 'ikon'    = (opsional) atribut "d" ikon daftar isi; bab yang punya menu otomatis memakai ikon menunya di sidebar.
 * 'gate'    = (opsional) semua Gate yang wajib dimiliki pengguna, samakan dengan middleware route-nya.
 * 'rincian' = (opsional) true = halaman butuh data tertentu (mis. satu keluhan), jadi hanya ditawarkan saat halamannya sedang dibuka.
 * 'langkah' = [selektor CSS yang ditunjuk (null = mentor bicara di tengah layar), judul, penjelasan, intip].
 *             Langkah yang sasarannya tidak ada di layar (tombol di luar hak akses, data masih kosong) dilewati otomatis.
 *             intip = true: sasaran yang masih tersembunyi (bagian formulir berjenjang) dibuka sementara selama ditunjuk.
 *             :nama diganti nama pengguna.
 *             'pose' => '...' (opsional): gambar mentor untuk langkah itu, pilihannya di TutorialController::POSE. Bawaannya 'petunjuk' (menunjuk ke fitur).
 */

return [

    'menu' => [
        'judul' => 'Kenalan dengan menu',
        'ikon' => 'M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5',
        'route' => ['*'],
        'langkah' => [
            [null, 'Halo, :nama!', 'Saya Burung Hantu, mentor Anda di SI-Poli. Saya akan menunjuk fungsi aplikasi ini satu per satu dan menjelaskan kegunaannya. Tenang saja, selama tutorial tidak ada data yang berubah.', 'pose' => 'selamat-datang'],
            ['#sidebar-gagang', 'Pintu masuk menu', 'Lihat gagang hijau yang saya tunjuk ini? Arahkan kursor ke tepi kiri layar atau klik gagangnya, menu utama akan terbuka.'],
            ['#sidebar [data-tip="Dashboard"]', 'Dashboard', 'Mulai hari Anda dari sini. Dashboard merangkum keadaan kesehatan taruna dalam satu layar.'],
            ['#sidebar [data-tip="Laporan Kesehatan"]', 'Laporan Kesehatan', 'Ini yang paling sering dipakai. Semua keluhan taruna, terapinya, dan jadwal kontrolnya ada di menu ini.'],
            ['#sidebar [data-tip="Riwayat Kesehatan"]', 'Riwayat Kesehatan', 'Ingin tahu seorang taruna pernah sakit apa saja? Buka menu ini, riwayatnya tersusun per taruna.'],
            ['#sidebar [data-tip="Pemeriksaan Kesehatan"]', 'Pemeriksaan Kesehatan', 'Untuk pemeriksaan banyak taruna sekaligus, misalnya MPTB atau Samapta.'],
            ['#sidebar [data-tip="Kejadian Luar Biasa"]', 'Kejadian Luar Biasa', 'Kalau ada wabah atau banyak taruna sakit bersamaan, catat di sini supaya datanya terpisah dari keluhan harian.'],
            ['#sidebar [data-tip="Data Taruna"]', 'Data Taruna', 'Khusus admin: daftar taruna yang bisa dipilih saat mencatat keluhan.'],
            ['#sidebar [data-tip="Data Pegawai"]', 'Data Pegawai', 'Daftar dokter, perawat, dan psikolog yang bisa dipilih sebagai pemeriksa.'],
            ['#sidebar [data-tip="Manajemen Akun"]', 'Manajemen Akun', 'Di sini admin membuat akun, mengatur role, dan menonaktifkan akun yang tidak dipakai lagi.'],
            ['#sidebar [data-tip="Log Sistem"]', 'Log Sistem', 'Setiap perubahan data tercatat di sini: siapa yang mengubah, kapan, dan apa isinya.'],
            ['#tombol-tutorial', 'Panggil saya kapan saja', 'Lupa caranya? Klik tombol Tutorial ini dari halaman mana pun, saya siap menjelaskan lagi.', 'pose' => 'bantuan'],
            ['#sidebar .pl-side__user', 'Pengaturan akun', 'Klik nama Anda untuk membuka Pengaturan dan mengganti kata sandi.'],
            ['#sidebar .pl-side__foot form button', 'Keluar', 'Selesai bekerja? Selalu klik Keluar, apalagi di komputer yang dipakai bersama. Data kesehatan itu rahasia.', 'pose' => 'keamanan'],
        ],
    ],

    'dashboard' => [
        'judul' => 'Dashboard',
        'route' => ['dashboard'],
        'langkah' => [
            ['main:not(.pl-skel) [aria-label="Pilih tampilan bagian"]', 'Dua sudut pandang', 'Sebagai admin Anda bisa berpindah antara data Kesehatan dan Psikologi dari tombol ini.'],
            ['main:not(.pl-skel) [aria-label="Pilih periode"]', 'Pilih periode', 'Atur rentang waktunya di sini, mulai dari hari ini sampai bulan ini.'],
            ['main:not(.pl-skel) .pilih-rentang .pl-date', 'Rentang tanggal sendiri', 'Butuh tanggal tertentu? Klik tanggal ini, kalender akan terbuka, lalu pilih tanggal awal dan akhirnya.', 'pose' => 'jadwal'],
            ['main:not(.pl-skel) .pl-stats', 'Ringkasan angka', 'Perhatikan kartu-kartu ini dulu setiap pagi. Angka besarnya mengikuti periode yang dipilih, dan panah di bawahnya menunjukkan naik atau turun dibanding periode sebelumnya.'],
            ['main:not(.pl-skel) .grup-tip', 'Sebaran per tingkat', 'Grafik ini membandingkan keadaan tiap tingkat. Arahkan kursor ke batangnya untuk melihat jumlah dan persentasenya.', 'pose' => 'laporan'],
            ['[data-tutorial="keluhan-baru"]', 'Keluhan baru hari ini', 'Keluhan yang dicatat hari ini langsung muncul di sini. Klik nama tarunanya untuk membuka rinciannya.'],
            ['[data-tutorial="perbandingan"]', 'Perbandingan keseluruhan', 'Diagram ini memperlihatkan gambaran besarnya. Arahkan kursor ke tiap irisan untuk melihat rinciannya.', 'pose' => 'laporan'],
        ],
    ],

    'laporan' => [
        'judul' => 'Laporan Kesehatan',
        'route' => ['laporan-kesehatan.index'],
        'langkah' => [
            ['main .pl-search', 'Cari taruna', 'Mulai dari sini kalau mencari satu orang. Ketik nama atau NPM, tabel langsung menyaring sendiri.', 'pose' => 'mencari'],
            ['main .pl-saring', 'Saring data', 'Tombol seperti ini adalah filter. Anda boleh mencentang beberapa pilihan sekaligus dan menggabungkannya dengan filter di sebelahnya.'],
            ['#reset-saring', 'Kembalikan filter', 'Datanya terasa hilang? Biasanya karena filter masih aktif. Klik Reset filter untuk menampilkan semuanya lagi.', 'pose' => 'tips'],
            ['main .pl-table thead', 'Urutkan kolom', 'Klik judul kolom untuk mengurutkan: sekali untuk naik, sekali lagi untuk turun. Beberapa kolom bisa diurutkan bersamaan.'],
            ['#isi-tabel tr[data-href]', 'Baca satu baris', 'Diamkan kursor di sebuah baris untuk melihat ringkasannya. Klik barisnya untuk membuka rincian lengkap.'],
            ['#isi-tabel .lk-warna', 'Arti warna', 'Warna di tepi kanan ini penanda cepat tingkat sakit: hijau ringan, kuning sedang, jingga berat.'],
            ['main [aria-label="Ekspor laporan kesehatan"]', 'Unduh laporan', 'Perlu laporan untuk dicetak atau dikirim? Tombol ini mengunduhnya sebagai PDF.', 'pose' => 'simpan'],
            ['main .pl-toolbar__end .pl-btn-primary', 'Tambah keluhan', 'Ada taruna yang datang dengan keluhan baru? Klik di sini. Formulirnya saya jelaskan di bab berikutnya.'],
        ],
    ],

    'tambah-keluhan' => [
        'judul' => 'Mencatat keluhan baru',
        'ikon' => 'm16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10',
        'route' => ['laporan-kesehatan.create', 'klb.keluhan.create'],
        'gate' => ['lihat-keluhan', 'tambah-data'],
        'langkah' => [
            ['main .pl-page-head', 'Formulir bertahap', 'Formulir ini terbuka sedikit demi sedikit supaya tidak membingungkan. Selesaikan satu bagian, bagian berikutnya muncul sendiri.'],
            ['#cari-taruna', 'Pilih tarunanya', 'Ketik nama atau NPM lalu pilih dari daftar. Kelas, tingkat, dan kamarnya terisi otomatis, jadi Anda tidak perlu mengetik ulang.', 'pose' => 'mencari'],
            ['.kb-waktu', 'Waktu laporan', 'Sudah terisi waktu sekarang. Ubah hanya kalau keluhannya dilaporkan lebih awal.', 'pose' => 'jadwal'],
            ['#cari-pemeriksa', 'Pegawai pemeriksa', 'Pilih dokter atau perawat yang benar-benar memeriksa, bukan sekadar yang mengetik.'],
            ['#bagian-kondisi', 'Kondisi kesehatan', 'Catat tanda vitalnya di sini. Di bawah setiap kolom ada angka normal sebagai pembanding.', true, 'pose' => 'mengisi'],
            ['#bagian-kondisi .pl-lanjutan', 'Data lanjutan', 'Saturasi oksigen, pernapasan, dan skala nyeri tersimpan di balik tombol ini. Buka hanya kalau memang diperiksa.', true, 'pose' => 'tips'],
            ['#keluhan', 'Tulis keluhannya', 'Tulis yang dirasakan taruna dengan singkat dan jelas, supaya rekan lain langsung paham saat membacanya.', true, 'pose' => 'mengisi'],
            ['#daftar-obat', 'Terapi dan obat', 'Satu baris untuk satu obat. Saat kolomnya diklik, obat dan aturan pakai yang sering dipakai muncul sebagai saran.', true, 'pose' => 'mengisi'],
            ['#bagian-lanjut .pl-options', 'Tingkat keparahan', 'Pilih ringan, sedang, atau berat. Tanggal kontrolnya ikut terisi otomatis, dan tetap boleh Anda ubah.', true],
            ['#keterangan_kontrol', 'Tanggal belum pasti?', 'Tulis keterangannya di sini, misalnya "Belum ditentukan". Ingat, tanpa tanggal taruna tidak masuk daftar kontrol harian Telegram.', true, 'pose' => 'tips'],
            ['#form-keluhan [type="submit"]', 'Simpan', 'Kalau semua sudah benar, klik tombol ini. Saat muncul pesan berhasil, keluhannya sudah tersimpan.', true, 'pose' => 'simpan'],
        ],
    ],

    'tambah-konseling' => [
        'judul' => 'Mencatat keluhan psikologi',
        'ikon' => 'M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z',
        'route' => ['laporan-kesehatan.psikologi.create'],
        'gate' => ['bagian-psikolog', 'tambah-data'],
        'langkah' => [
            ['main .pl-page-head', 'Formulir bertahap', 'Formulir konseling juga terbuka bertahap. Selesaikan satu bagian, bagian berikutnya muncul sendiri.'],
            ['#cari-taruna', 'Pilih tarunanya', 'Ketik nama atau NPM lalu pilih dari daftar. Data dirinya terisi otomatis.', 'pose' => 'mencari'],
            ['#cari-pemeriksa', 'Psikolog pemeriksa', 'Pilih psikolog yang menangani konseling ini.'],
            ['#keluhan', 'Keluhan', 'Tulis keluhan yang disampaikan taruna. Isinya hanya bisa dibuka psikolog dan admin.', true, 'pose' => 'mengisi'],
            ['#terapi', 'Terapi psikologi', 'Tulis satu terapi per baris supaya nanti tampil rapi sebagai daftar.', true, 'pose' => 'mengisi'],
            ['#bagian-lanjut .pl-options', 'Lanjut konseling?', 'Kalau masih lanjut, tanggal konseling berikutnya terisi otomatis satu minggu lagi dan boleh Anda ubah.', true, 'pose' => 'jadwal'],
            ['#form-keluhan [type="submit"]', 'Simpan', 'Klik tombol ini setelah semuanya terisi. Keluhannya langsung masuk Laporan Kesehatan bagian psikologi.', true, 'pose' => 'simpan'],
        ],
    ],

    'riwayat' => [
        'judul' => 'Riwayat Kesehatan',
        'route' => ['riwayat-kesehatan.index'],
        'gate' => ['riwayat-kesehatan'],
        'langkah' => [
            ['main [aria-label="Pilih tampilan bagian"]', 'Kesehatan atau psikologi', 'Pindahkan tampilannya dari sini sesuai riwayat yang ingin Anda lihat.'],
            ['#periodeSegmen', 'Pilih periode dulu', 'Awalnya halaman ini hanya menampilkan hari ini. Kalau tabelnya kosong, coba pilih Semua.', 'pose' => 'tips'],
            ['#calendarBtn', 'Rentang tanggal sendiri', 'Untuk laporan bulanan atau semester, tentukan tanggal awal dan akhirnya lewat kalender ini.', 'pose' => 'jadwal'],
            ['#healthSummary', 'Jumlah kejadian', 'Tiga kartu ini menghitung riwayat ringan, sedang, dan berat pada periode yang Anda pilih.', 'pose' => 'laporan'],
            ['#healthCharts', 'Tren', 'Grafik ini memperlihatkan naik turunnya dari hari ke hari. Berguna untuk melihat apakah keadaan membaik.', 'pose' => 'laporan'],
            ['main .pl-search', 'Cari taruna', 'Ketik nama atau NPM untuk langsung menuju satu orang.', 'pose' => 'mencari'],
            ['#tableBody tr', 'Buka riwayat taruna', 'Satu baris mewakili satu taruna. Klik barisnya untuk membaca seluruh riwayatnya dari awal.'],
            ['main [data-ekspor] button', 'Ekspor PDF', 'Hasil yang sedang tampil, lengkap dengan filternya, bisa diunduh sebagai PDF dari sini.', 'pose' => 'simpan'],
        ],
    ],

    'pemeriksaan' => [
        'judul' => 'Pemeriksaan Kesehatan',
        'route' => ['pemeriksaan-kesehatan.index'],
        'gate' => ['bagian-pemeriksaan'],
        'langkah' => [
            ['main .pl-page-head', 'Pemeriksaan massal', 'Menu ini untuk memeriksa banyak taruna dalam satu kegiatan, bukan untuk keluhan perorangan.'],
            ['main [data-tambah]', 'Mulai pemeriksaan', 'Pilih jenis pemeriksaannya dari kartu-kartu ini, beri nama, lalu tabel pengisiannya langsung siap.', 'pose' => 'siap-mulai'],
            ['section[aria-labelledby="judul-riwayat"] .grid > *', 'Kegiatan yang tercatat', 'Setiap kegiatan yang dibuat tampil di sini sebagai kartu. Klik kartunya untuk mengisi atau melihat hasilnya. Di dalamnya, klik Tutorial lagi dan saya jelaskan cara mengisinya.'],
        ],
    ],

    'klb' => [
        'judul' => 'Kejadian Luar Biasa',
        'route' => ['klb.index'],
        'gate' => ['bagian-klb'],
        'langkah' => [
            ['main .pl-page-head', 'Saat banyak yang sakit', 'Gunakan menu ini kalau ada wabah atau keracunan. Keluhannya dikumpulkan dalam satu kejadian supaya mudah dipantau.', 'pose' => 'perhatian'],
            ['[data-buka-tambah]', 'Laporkan kejadian', 'Klik di sini untuk membuat kejadian baru. Cukup isi nama dan deskripsi singkatnya.'],
            ['#daftar-klb > *', 'Daftar kejadian', 'Kejadian yang pernah dilaporkan tampil di sini beserta status dan jumlah keluhannya. Klik kartunya untuk menambahkan keluhan taruna.'],
        ],
    ],

    'taruna' => [
        'judul' => 'Data Taruna',
        'route' => ['taruna.index'],
        'gate' => ['admin'],
        'langkah' => [
            ['main .pl-search', 'Cari taruna', 'Ketik nama atau NPM lalu tekan Enter.', 'pose' => 'mencari'],
            ['main [data-tambah]', 'Tambah taruna', 'Ada taruna baru? Tambahkan di sini dulu. Taruna yang belum terdaftar tidak bisa dipilih di formulir keluhan.'],
            ['main [data-ubah]', 'Ubah data', 'Naik tingkat atau pindah kamar? Perbarui lewat tombol pensil ini.'],
            ['main [data-hapus]', 'Hapus data', 'Hati-hati dengan tombol ini. Taruna yang sudah punya riwayat kesehatan tidak bisa dihapus, jadi riwayatnya tetap aman.', 'pose' => 'perhatian'],
        ],
    ],

    'pegawai' => [
        'judul' => 'Data Pegawai',
        'route' => ['pegawai.index'],
        'gate' => ['admin'],
        'langkah' => [
            ['main .pl-page-head', 'Daftar pemeriksa', 'Nama-nama di halaman ini muncul sebagai pilihan pemeriksa saat keluhan dicatat.'],
            ['main [data-tambah]', 'Tambah pegawai', 'Isi nama dan jabatannya. Jabatan menentukan di formulir mana namanya muncul.'],
            ['main [data-ubah]', 'Ubah data', 'Perbaiki nama atau jabatan lewat tombol pensil ini.'],
            ['main [data-hapus]', 'Hapus data', 'Pegawai yang sudah pernah tercatat sebagai pemeriksa tidak bisa dihapus, supaya catatan lama tetap lengkap.', 'pose' => 'perhatian'],
        ],
    ],

    'akun' => [
        'judul' => 'Manajemen Akun',
        'route' => ['akun.index'],
        'gate' => ['admin'],
        'langkah' => [
            ['main .pl-search', 'Cari akun', 'Ketik nama pengguna lalu tekan Enter untuk menemukan akunnya.', 'pose' => 'mencari'],
            ['main .pl-saring', 'Saring menurut role', 'Role menentukan menu yang bisa dibuka. Saring dari sini untuk melihat siapa saja yang memegang role tertentu.'],
            ['main .pl-toolbar__end .pl-btn-primary', 'Tambah akun', 'Buat akun baru di sini. Anda akan diminta memasukkan kata sandi sendiri dulu, demi keamanan.', 'pose' => 'keamanan'],
            ['main [title="Detail akun"]', 'Atur akun', 'Buka tombol ini untuk mengubah role, menetapkan kata sandi baru, atau menonaktifkan akun.'],
        ],
    ],

    'log' => [
        'judul' => 'Log Sistem',
        'route' => ['log.index'],
        'gate' => ['admin'],
        'langkah' => [
            ['main .lg-grafik', 'Aktivitas seminggu', 'Grafik ini menunjukkan seberapa ramai perubahan data selama tujuh hari terakhir.', 'pose' => 'laporan'],
            ['main .pl-toolbar', 'Telusuri kejadian', 'Cari nama taruna atau akun, lalu persempit menurut waktu, aksi, menu, atau penggunanya.', 'pose' => 'mencari'],
            ['main [title="Detail log"]', 'Lihat rincian', 'Klik ikon ini untuk membaca isi lengkap satu catatan. Catatan di sini hanya bisa dibaca, tidak bisa diubah.'],
        ],
    ],

    'pengaturan' => [
        'judul' => 'Pengaturan',
        'ikon' => 'M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z',
        'route' => ['pengaturan'],
        'langkah' => [
            ['#form-sandi', 'Ganti kata sandi', 'Masukkan kata sandi sekarang, lalu kata sandi baru dua kali. Perangkat lain yang masih masuk akan dikeluarkan.', 'pose' => 'keamanan'],
            ['#password-cek', 'Syaratnya', 'Setiap syarat tercentang sendiri saat Anda mengetik. Pastikan semuanya tercentang sebelum menyimpan.', 'pose' => 'tips'],
            [null, 'Anda siap!', 'Itu semua yang perlu Anda ketahui, :nama. Silakan mulai bekerja. Kalau ragu, panggil saya lewat tombol Tutorial di menu.', 'pose' => 'terima-kasih'],
        ],
    ],

    // ---------- Halaman rincian: ditawarkan saat halamannya sedang dibuka ----------

    'rincian-keluhan' => [
        'judul' => 'Rincian keluhan',
        'route' => ['laporan-kesehatan.show', 'klb.keluhan.show', 'riwayat-kesehatan.keluhan.show'],
        'rincian' => true,
        'langkah' => [
            ['[aria-labelledby="judul-identitas"]', 'Pastikan orangnya', 'Biasakan mencocokkan nama dan NPM di sini sebelum melakukan apa pun.', 'pose' => 'perhatian'],
            ['[aria-labelledby="judul-klinis"]', 'Data klinis', 'Waktu lapor, tingkat keparahan, dan jadwal kontrol berikutnya terangkum di panel ini.'],
            ['[aria-labelledby="judul-terapi"]', 'Terapi terakhir', 'Ini obat dan aturan pakai yang sedang berlaku untuk taruna ini.'],
            ['[data-buka-kontrol]', 'Catat kontrol', 'Taruna datang kontrol? Klik di sini dan isi hasilnya. Obat terakhir sudah terisi, Anda tinggal menyesuaikan.', 'pose' => 'mengisi'],
            ['.ik-baris__buka', 'Riwayat kontrol', 'Setiap kontrol tersimpan sebagai satu baris. Klik tanggalnya untuk membaca hasil lengkapnya.'],
            ['[data-ubah-rujukan]', 'Tempat rujukan', 'Tempat rujukan belum pasti saat dicatat? Isi atau perbaiki nanti lewat tombol ini.'],
            ['[data-ubah-keparahan]', 'Ubah tingkat keparahan', 'Kondisinya membaik atau memburuk? Ganti tingkatnya lewat tombol ini, misalnya dari berat ke sedang. Warnanya di tabel laporan ikut berubah.'],
            ['.ik-sembuh', 'Nyatakan sembuh', 'Klik ini hanya kalau taruna benar-benar pulih. Status sembuh tidak bisa dikembalikan.', 'pose' => 'perhatian'],
        ],
    ],

    'rincian-konseling' => [
        'judul' => 'Rincian konseling',
        'route' => ['laporan-kesehatan.psikologi.show'],
        'rincian' => true,
        'langkah' => [
            ['[aria-labelledby="judul-identitas"]', 'Pastikan orangnya', 'Cocokkan nama dan NPM di sini sebelum melanjutkan.', 'pose' => 'perhatian'],
            ['[aria-labelledby="judul-klinis"]', 'Status konseling', 'Panel ini menunjukkan apakah konseling masih berlanjut dan kapan jadwal berikutnya.', 'pose' => 'jadwal'],
            ['[aria-labelledby="judul-riwayat"]', 'Riwayat konseling', 'Hasil setiap sesi tersusun di tabel ini, jadi perkembangannya mudah diikuti.'],
            ['main .pl-page-actions .pl-btn-primary', 'Perbarui keluhan', 'Selesai sesi konseling? Klik di sini untuk mencatat hasil dan jadwal berikutnya.', 'pose' => 'mengisi'],
        ],
    ],

    'rincian-klb' => [
        'judul' => 'Rincian kejadian luar biasa',
        'route' => ['klb.show'],
        'rincian' => true,
        'langkah' => [
            ['main .pl-page-head', 'Keadaan kejadian', 'Nama, status, dan penjelasan kejadiannya ada di bagian atas ini.'],
            ['main .pl-toolbar__end .pl-btn-primary', 'Tambah keluhan', 'Catat setiap taruna yang terdampak lewat tombol ini. Formulirnya sama dengan keluhan biasa.'],
            ['#isi-tabel tr[data-href]', 'Daftar taruna', 'Diamkan kursor di baris untuk ringkasannya, klik untuk membuka rincian dan mencatat kontrol.'],
            ['[data-konfirmasi="konfirmasi-selesai"]', 'Akhiri kejadian', 'Kalau keadaan sudah terkendali, nyatakan selesai dari sini. Setelah itu keluhan baru tidak bisa ditambahkan.', 'pose' => 'berhasil'],
        ],
    ],

    'isi-pemeriksaan' => [
        'judul' => 'Mengisi hasil pemeriksaan',
        'route' => ['pemeriksaan-kesehatan.show'],
        'rincian' => true,
        'langkah' => [
            ['main .pk-info', 'Cek kegiatannya', 'Pastikan hari, tanggal, dan periodenya sudah sesuai sebelum mengisi.'],
            ['.pilih-tanggal .pl-date', 'Pilih tanggal', 'Hasil disimpan per tanggal. Klik di sini untuk melihat atau mengisi hari lain.', 'pose' => 'jadwal'],
            ['[aria-label="Pilih sesi"]', 'Pilih sesi', 'Pemeriksaan pagi dan malam disimpan terpisah, jadi periksa dulu sesi yang aktif.'],
            ['#smt-tingkat', 'Pilih tingkat', 'Taruna ditampilkan per tingkat. Berpindah tingkat tidak menghapus isian yang belum disimpan.'],
            ['#mptb-filter, #smt-filter', 'Siapa yang belum?', 'Pilih Belum diperiksa untuk melihat taruna yang masih tersisa.', 'pose' => 'mencari'],
            ['#mptb-isi input:enabled:not([type="hidden"]), #smt-isi input:enabled:not([type="hidden"])', 'Isi langsung di tabel', 'Klik kotaknya lalu ketik hasilnya, satu baris untuk satu taruna. Beberapa petugas bisa mengisi bersamaan.', 'pose' => 'mengisi'],
            ['button[form="form-mptb"], button[form="form-smt"]', 'Simpan perubahan', 'Jangan lupa klik ini sesekali. Isian belum tersimpan sebelum tombol ini ditekan.', 'pose' => 'simpan'],
            ['[data-konfirmasi="konfirmasi-selesai"]', 'Selesaikan', 'Klik ini hanya kalau semua taruna sudah diperiksa, karena hasilnya lalu terkunci.', 'pose' => 'perhatian'],
            ['main [data-ekspor]', 'Unduh hasil', 'Hasilnya bisa diunduh sebagai PDF atau Excel dari sini.', 'pose' => 'simpan'],
        ],
    ],

    'riwayat-taruna' => [
        'judul' => 'Riwayat satu taruna',
        'route' => ['riwayat-kesehatan.show'],
        'rincian' => true,
        'langkah' => [
            ['[aria-labelledby="judul-identitas"], main .pl-profile', 'Identitas', 'Pastikan ini taruna yang Anda cari.'],
            ['[aria-labelledby="judul-ringkasan"]', 'Ringkasan', 'Berapa kali sakit dan berapa yang belum sembuh, semuanya dihitung di sini.', 'pose' => 'laporan'],
            ['[aria-labelledby="judul-daftar"], [aria-labelledby="episode-0"]', 'Daftar riwayat', 'Riwayatnya tersusun dari yang terbaru, lengkap dengan keluhan dan hasil kontrolnya.'],
            ['main .pl-page-actions .pl-btn-primary', 'Unduh riwayat', 'Perlu dibawa ke rumah sakit rujukan? Unduh seluruh riwayatnya sebagai PDF dari sini.', 'pose' => 'simpan'],
        ],
    ],

    'rincian-akun' => [
        'judul' => 'Rincian akun',
        'route' => ['akun.show'],
        'rincian' => true,
        'langkah' => [
            ['main .pl-profile', 'Ringkasan akun', 'Nama, role, dan kapan akun ini terakhir aktif ada di sini.'],
            ['[aria-labelledby="judul-info"]', 'Role dan kata sandi', 'Ubah role atau tetapkan kata sandi baru dari panel ini, misalnya saat pengguna lupa kata sandinya.', 'pose' => 'keamanan'],
            ['[aria-labelledby="judul-status"]', 'Status akun', 'Pegawai pindah tugas? Nonaktifkan akunnya di sini. Akun tidak dihapus, jadi namanya tetap ada di catatan lama.'],
        ],
    ],

];
