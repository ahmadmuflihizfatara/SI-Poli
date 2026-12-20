<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class TutorialController extends Controller
{
    /** Pose mentor = nama file di public/images/mentor; dipilih lewat 'pose' di naskah. */
    public const POSE = ['selamat-datang', 'petunjuk', 'tips', 'berhasil', 'bantuan', 'perhatian', 'masalah', 'mencari', 'mengisi', 'terima-kasih', 'siap-mulai', 'simpan', 'keamanan', 'laporan', 'jadwal'];

    /** Langkah tiap bab (kunci bab => langkah); diambil skrip partials.tutorial saat tutorial dibuka, supaya tidak membebani setiap halaman. */
    public function __invoke(Request $request): JsonResponse
    {
        $nama = $request->user()->name;

        return response()->json(self::bab()->map(fn (array $bab) => array_map(
            fn (array $langkah) => [
                $langkah[0],
                str_replace(':nama', $nama, $langkah[1]),
                str_replace(':nama', $nama, $langkah[2]),
                $langkah[3] ?? false,
                $langkah['pose'] ?? 'petunjuk',
            ],
            $bab['langkah'],
        )));
    }

    /**
     * Bab tutorial yang halamannya boleh dibuka pengguna ini (naskah: config/tutorial.php).
     *
     * @return Collection<string, array{judul: string, route: list<string>, gate?: list<string>, ikon?: string, rincian?: bool, langkah: list<array{0: ?string, 1: string, 2: string, 3?: bool}>}>
     */
    public static function bab(): Collection
    {
        return collect(config('tutorial'))->filter(fn (array $bab) => Gate::check($bab['gate'] ?? []));
    }
}
