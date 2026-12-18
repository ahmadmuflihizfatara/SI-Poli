<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Jadwal kontrol selanjutnya boleh tanpa tanggal; keterangan_kontrol menampung teks seperti "Belum ditentukan" atau "3 bulan dari sekarang". */
return new class extends Migration
{
    private const TABEL = ['keluhan', 'riwayat_kontrol', 'keluhan_klb', 'kontrol_klb'];

    public function up(): void
    {
        foreach (self::TABEL as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->string('keterangan_kontrol', 150)->nullable()->after('tanggal_kontrol_selanjutnya');
            });
        }

        Schema::table('keluhan_klb', function (Blueprint $table) {
            $table->date('tanggal_kontrol_selanjutnya')->nullable()->change();
        });
    }

    public function down(): void
    {
        // kolom tanggal KLB kembali wajib: yang kosong diisi tanggal keluhannya dicatat
        DB::table('keluhan_klb')->whereNull('tanggal_kontrol_selanjutnya')->update(['tanggal_kontrol_selanjutnya' => DB::raw('date(created_at)')]);
        Schema::table('keluhan_klb', function (Blueprint $table) {
            $table->date('tanggal_kontrol_selanjutnya')->nullable(false)->change();
        });

        foreach (self::TABEL as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->dropColumn('keterangan_kontrol');
            });
        }
    }
};
