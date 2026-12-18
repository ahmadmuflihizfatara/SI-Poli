<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fitur lupa kata sandi dihapus: kata sandi yang terlupa diatur ulang admin lewat Manajemen Akun. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['sandi_baru', 'sandi_diminta_at']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('sandi_baru')->nullable();
            $table->timestamp('sandi_diminta_at')->nullable();
        });
    }
};
