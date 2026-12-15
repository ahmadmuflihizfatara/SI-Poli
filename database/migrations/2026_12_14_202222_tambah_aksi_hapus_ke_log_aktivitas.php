<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Penghapusan data (taruna, pegawai, kegiatan pemeriksaan) dicatat sebagai aksi tersendiri. */
    public function up(): void
    {
        Schema::table('log_aktivitas', function (Blueprint $table) {
            $table->enum('aksi', ['Tambah', 'Edit', 'Hapus'])->change();
        });
    }

    /** Log "Hapus" dicatat sebagai "Edit" seperti sebelum aksi ini ada. */
    public function down(): void
    {
        DB::table('log_aktivitas')->where('aksi', 'Hapus')->update(['aksi' => 'Edit']);
        Schema::table('log_aktivitas', function (Blueprint $table) {
            $table->enum('aksi', ['Tambah', 'Edit'])->change();
        });
    }
};
