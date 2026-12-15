<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tingkat "Purna" menandai taruna yang sudah lulus. Keluhan KLB menyalin tingkat taruna, jadi kolom salinannya ikut.
     */
    public function up(): void
    {
        foreach (['taruna', 'keluhan_klb'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->enum('tingkat', ['I', 'II', 'III', 'IV', 'Purna'])->nullable()->change();
            });
        }
    }

    /** Taruna purna kembali ke tingkat IV (tingkat terakhir sebelum lulus) supaya kolom bisa dipersempit. */
    public function down(): void
    {
        foreach (['taruna', 'keluhan_klb'] as $tabel) {
            DB::table($tabel)->where('tingkat', 'Purna')->update(['tingkat' => 'IV']);
            Schema::table($tabel, function (Blueprint $table) {
                $table->enum('tingkat', ['I', 'II', 'III', 'IV'])->nullable()->change();
            });
        }
    }
};
