<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KeluhanController;
use App\Http\Controllers\KlbController;
use App\Http\Controllers\KolaborasiController;
use App\Http\Controllers\KonselingController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\ManajemenBotController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PemeriksaanController;
use App\Http\Controllers\RiwayatKesehatanController;
use App\Http\Controllers\TarunaController;
use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

// Halaman utama: tamu ke login, pengguna yang sudah masuk diarahkan middleware guest ke dashboard.
Route::redirect('/', '/login');

// Webhook bot Telegram (tanpa login/CSRF; dijaga header rahasia di controller)
Route::post('/telegram/webhook', TelegramWebhookController::class)->middleware('throttle:60,1')->name('telegram.webhook');

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::view('/lupa-password', 'auth.lupa-password')->name('password.request');
    Route::post('/lupa-password', [AuthController::class, 'mintaSandi'])->middleware('throttle:5,1')->name('password.store');
});

// Fitur; role asisten kesehatan & pengasuh hanya melihat Dashboard dan Laporan Kesehatan (tanpa Tambah/Edit).
// Bagian perawat (keluhan medis, pemeriksaan, KLB) dan psikolog (konseling) terpisah; admin bisa keduanya.
// auth.session: ganti kata sandi memutus sesi lain akun itu; no-store: halaman data kesehatan tidak disimpan cache peramban.
Route::middleware(['auth', 'auth.session', 'cache.headers:no_store;private'])->group(function () {
    // Hanya POST (+ token CSRF), supaya situs lain tidak bisa memaksa logout lewat tautan/gambar
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    // Dashboard & daftar Laporan Kesehatan dipakai bersama: isinya mengikuti bagian (lihat Controller::bagian)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    // Tema disimpan di browser (localStorage); kata sandi diubah lewat form di halaman yang sama
    Route::view('/pengaturan', 'pengaturan.pengaturan')->name('pengaturan');
    Route::put('/pengaturan/kata-sandi', [AuthController::class, 'ubahSandi'])->middleware('throttle:5,1')->name('pengaturan.sandi');
    Route::view('/konfirmasi-kata-sandi', 'auth.konfirmasi-sandi')->name('password.confirm');
    Route::post('/konfirmasi-kata-sandi', [AuthController::class, 'konfirmasiSandi'])->middleware('throttle:5,1')->name('password.confirm.store');
    // Pengisian bersama (kursor & isian akun lain); hak akses dibawa token terenkripsi dari halaman formulirnya
    Route::post('/kolaborasi', KolaborasiController::class)->middleware('throttle:400,1')->name('kolaborasi');
    Route::get('/laporan-kesehatan', [KeluhanController::class, 'index'])->name('laporan-kesehatan.index');
    Route::get('/laporan-kesehatan/ekspor', [KeluhanController::class, 'ekspor'])->middleware('throttle:ekspor')->name('laporan-kesehatan.ekspor');
    Route::get('/laporan-kesehatan/{keluhan}', [KeluhanController::class, 'show'])->whereNumber('keluhan')->middleware('can:lihat-keluhan')->name('laporan-kesehatan.show');
    Route::middleware('can:riwayat-kesehatan')->controller(RiwayatKesehatanController::class)->prefix('riwayat-kesehatan')->name('riwayat-kesehatan.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{taruna}', 'show')->whereNumber('taruna')->name('show');
        Route::get('/{taruna}/keluhan/{keluhan}', 'showKeluhan')->whereNumber(['taruna', 'keluhan'])->middleware('can:lihat-keluhan')->name('keluhan.show');
    });

    Route::middleware('can:bagian-psikolog')->controller(KonselingController::class)
        ->prefix('laporan-kesehatan/psikologi')->name('laporan-kesehatan.psikologi.')->group(function () {
            Route::get('/{konseling}', 'show')->whereNumber('konseling')->name('show');
            Route::middleware('can:tambah-data')->group(function () {
                Route::get('/tambah', 'create')->name('create');
                Route::post('/', 'store')->name('store');
            });
            Route::middleware('can:edit-data')->group(function () {
                Route::get('/{konseling}/perbarui', 'edit')->name('edit');
                Route::put('/{konseling}', 'update')->name('update');
            });
        });

    Route::middleware(['can:bagian-psikolog', 'throttle:ekspor'])->controller(RiwayatKesehatanController::class)
        ->prefix('riwayat-kesehatan/psikologi')->name('riwayat-kesehatan.psikologi.')->group(function () {
            Route::get('/export-pdf', 'eksporPsikologi')->name('ekspor');
            Route::get('/{taruna}/export-pdf', 'eksporPsikologiSatu')->whereNumber('taruna')->name('ekspor.satu');
        });

    // Tambah keluhan medis: siapa pun yang boleh melihat data medis dan bukan role hanya-lihat (admin, perawat, dokter)
    Route::middleware(['can:lihat-keluhan', 'can:tambah-data'])->controller(KeluhanController::class)
        ->prefix('laporan-kesehatan')->name('laporan-kesehatan.')->group(function () {
            Route::get('/tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
        });

    Route::middleware('can:bagian-perawat')->group(function () {
        Route::controller(KeluhanController::class)->prefix('laporan-kesehatan')->name('laporan-kesehatan.')->group(function () {
            Route::middleware('can:edit-data')->group(function () {
                Route::patch('/{keluhan}/toggle-sembuh', 'toggleSembuh')->name('toggle-sembuh');
                Route::post('/{keluhan}/kontrol', 'updateKontrol')->name('kontrol.update');
                Route::patch('/{keluhan}/kontrol/{kontrol}/rujukan', 'updateRujukan')->whereNumber('kontrol')->name('kontrol.rujukan');
            });
        });

        // Ekspor riwayat kesehatan
        Route::middleware('throttle:ekspor')->controller(RiwayatKesehatanController::class)->prefix('riwayat-kesehatan')->name('riwayat-kesehatan.')->group(function () {
            Route::get('/export-pdf', 'eksporSemua')->name('ekspor');
            Route::get('/{taruna}/export-pdf', 'eksporSatu')->whereNumber('taruna')->name('ekspor.satu');
        });

    });

    // Pemeriksaan kesehatan: perawat, dokter, admin melihat/mengisi hasil (pengasuh: hanya melihat rikkes aktif); hanya dokter & admin yang menambah, menyelesaikan, dan menghapus.
    Route::middleware('can:bagian-pemeriksaan')->group(function () {
        Route::controller(PemeriksaanController::class)->prefix('pemeriksaan-kesehatan')->name('pemeriksaan-kesehatan.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->middleware('can:tambah-pemeriksaan')->name('store');

            // Ekspor tidak tersedia untuk pengasuh
            Route::middleware(['can:riwayat-pemeriksaan', 'throttle:ekspor'])->group(function () {
                // Rute Ekspor Umum (Nama rute unik tanpa duplikasi)
                Route::get('/ekspor/pdf', 'eksporPdf')->name('ekspor.pdf.semua');
                Route::get('/ekspor/excel', 'eksporExcel')->name('ekspor.excel.semua');

                // Rute Ekspor Per Kegiatan / Sesi MPTB
                Route::get('/{kegiatan}/ekspor/pdf', 'eksporPdf')->whereNumber('kegiatan')->name('ekspor.pdf');
                Route::get('/{kegiatan}/ekspor/excel', 'eksporExcel')->whereNumber('kegiatan')->name('ekspor.excel');
            });

            // Akses Tambah/Edit untuk hasil per taruna dicek per baris di controller
            Route::get('/{kegiatan}', 'show')->whereNumber('kegiatan')->name('show');
            Route::post('/{kegiatan}', 'simpan')->whereNumber('kegiatan')->middleware('can:ubah-pemeriksaan')->name('simpan');
            Route::patch('/{kegiatan}/selesai', 'selesaikan')->whereNumber('kegiatan')->middleware('can:kelola-pemeriksaan')->name('selesai');
            Route::patch('/{kegiatan}/aktifkan', 'aktifkan')->whereNumber('kegiatan')->middleware('can:kelola-pemeriksaan')->name('aktifkan');
            Route::delete('/{kegiatan}', 'destroy')->whereNumber('kegiatan')->middleware('can:kelola-pemeriksaan')->name('destroy');
            Route::get('/{kegiatan}/taruna/{taruna}', 'detail')->whereNumber(['kegiatan', 'taruna'])->name('detail');
        });
    });

    // KLB tetap dapat dilihat/dikelola sesuai akses akun; hanya role Admin dan Dokter yang dapat membuat kejadian.
    Route::middleware('can:bagian-klb')->controller(KlbController::class)
        ->prefix('kejadian-luar-biasa')->name('klb.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{klb}', 'show')->name('show');
            Route::get('/{klb}/keluhan/{keluhan}', 'showKeluhan')->whereNumber('keluhan')->name('keluhan.show');
            Route::middleware(['can:buat-klb', 'can:tambah-data'])->group(function () {
                Route::post('/', 'store')->name('store');
            });
            Route::middleware('can:tambah-data')->group(function () {
                Route::get('/{klb}/keluhan/tambah', 'createKeluhan')->name('keluhan.create');
                Route::post('/{klb}/keluhan', 'storeKeluhan')->name('keluhan.store');
            });
            Route::middleware('can:edit-data')->group(function () {
                Route::patch('/{klb}/selesai', 'selesai')->name('selesai');
                Route::post('/{klb}/keluhan/{keluhan}/kontrol', 'storeKontrol')->name('keluhan.kontrol');
                Route::patch('/{klb}/keluhan/{keluhan}/kontrol/{kontrol}/rujukan', 'updateRujukan')->whereNumber('kontrol')->name('keluhan.kontrol.rujukan');
            });
        });

    // Khusus admin
    Route::middleware('can:admin')->group(function () {
        Route::controller(ManajemenBotController::class)->prefix('manajemen-bot')->name('bot.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/template', 'storeTemplate')->name('templates.store');
            Route::put('/template/{template}', 'updateTemplate')->name('templates.update');
            Route::delete('/template/{template}', 'destroyTemplate')->name('templates.destroy');
            Route::post('/pesan', 'storeMessage')->name('messages.store');
            Route::patch('/pesan/{message}', 'updateMessage')->name('messages.update');
            Route::post('/pesan/{message}/batal', 'cancelMessage')->name('messages.cancel');
            Route::post('/pesan/{message}/kirim-sekarang', 'sendMessageNow')->name('messages.send-now');
            Route::delete('/pesan/{message}', 'destroyMessage')->name('messages.destroy');
        });

        Route::controller(LogController::class)->prefix('log')->name('log.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{log}', 'show')->name('show');
        });

        Route::controller(TarunaController::class)->prefix('data-taruna')->name('taruna.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{taruna}', 'update')->name('update');
            Route::delete('/{taruna}', 'destroy')->name('destroy');
        });

        Route::controller(PegawaiController::class)->prefix('data-pegawai')->name('pegawai.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{pegawai}', 'update')->name('update');
            Route::delete('/{pegawai}', 'destroy')->name('destroy');
        });

        Route::controller(AkunController::class)->prefix('manajemen-akun')->name('akun.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{akun}', 'show')->whereNumber('akun')->name('show');
            // Aksi berisiko tinggi: admin wajib mengetik ulang kata sandinya (berlaku auth.password_timeout)
            Route::middleware('password.confirm')->group(function () {
                Route::get('/tambah', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::put('/{akun}', 'update')->name('update');
                Route::patch('/{akun}/nonaktifkan', 'nonaktifkan')->name('nonaktifkan');
                Route::patch('/{akun}/aktifkan', 'aktifkan')->name('aktifkan');
                Route::post('/{akun}/kata-sandi', 'setujuiSandi')->name('sandi.setujui');
                Route::delete('/{akun}/kata-sandi', 'tolakSandi')->name('sandi.tolak');
            });
        });
    });
});
