<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pemeriksaan "Lainnya": pembuat kegiatan memilih data yang diambil (isian), termasuk isian tambahan buatan sendiri
     * yang nilainya per taruna disimpan di pemeriksaan.tambahan (label => nilai).
     */
    public function up(): void
    {
        Schema::table('kegiatan_pemeriksaan', function (Blueprint $table) {
            $table->enum('jenis', ['MPTB', 'Samapta', 'Lainnya'])->change();
            $table->json('isian')->nullable()->after('keterangan');
        });
        Schema::table('pemeriksaan', function (Blueprint $table) {
            $table->enum('jenis', ['MPTB', 'Samapta', 'Lainnya'])->change();
            $table->json('tambahan')->nullable()->after('terapi');
        });
    }

    /** Kegiatan Lainnya beserta hasilnya dihapus (cascade) supaya kolom jenis bisa dipersempit lagi. */
    public function down(): void
    {
        DB::table('kegiatan_pemeriksaan')->where('jenis', 'Lainnya')->delete();
        Schema::table('pemeriksaan', function (Blueprint $table) {
            $table->dropColumn('tambahan');
            $table->enum('jenis', ['MPTB', 'Samapta'])->change();
        });
        Schema::table('kegiatan_pemeriksaan', function (Blueprint $table) {
            $table->dropColumn('isian');
            $table->enum('jenis', ['MPTB', 'Samapta'])->change();
        });
    }
};
