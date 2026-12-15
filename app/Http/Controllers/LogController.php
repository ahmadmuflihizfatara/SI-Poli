<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogController extends Controller
{
    public const WAKTU = ['hari-ini' => 'Hari ini', '7-hari' => '7 hari terakhir', 'bulan-ini' => 'Bulan ini'];

    /** Aksi log => warnanya (badge, legenda, dan batang grafik sebaran). */
    public const AKSI = ['Tambah' => 'var(--primary-700)', 'Edit' => 'var(--tertiary-500)', 'Hapus' => 'var(--danger)'];

    public const PENGGUNA = [
        'admin' => 'Admin', 'perawat' => 'Perawat', 'dokter' => 'Dokter', 'psikolog' => 'Psikolog',
        'asisten_kesehatan' => 'Asisten Kesehatan', 'pengasuh' => 'Pengasuh',
    ];

    /**
     * Sumber daya log ditampilkan sebagai menu aplikasi + bagiannya, mis. "Pemeriksaan MPTB" → ["Pemeriksaan Kesehatan", "MPTB"].
     * Nilai tersimpan tidak diubah (log adalah jejak audit).
     *
     * @return array{0: string, 1: ?string}
     */
    public static function formatSumber(string $sumber): array
    {
        return match (true) {
            str_starts_with($sumber, 'Pemeriksaan ') => ['Pemeriksaan Kesehatan', substr($sumber, strlen('Pemeriksaan '))],
            $sumber === 'Laporan Kesehatan' => ['Laporan Kesehatan', 'Medis'],
            $sumber === 'Laporan Psikologi' => ['Laporan Kesehatan', 'Psikologi'],
            default => [$sumber, null],
        };
    }

    public function index(Request $request): View
    {
        // Filter pilihan ganda (partials.saring): dalam satu filter cukup salah satu nilai cocok
        $f = $request->validate([
            'q' => 'nullable|string|max:100',
            'waktu' => 'nullable|string',
            'aksi' => 'nullable|array',
            'aksi.*' => 'string',
            'sumber' => 'nullable|array',
            'sumber.*' => 'string|max:100',
            'pengguna' => 'nullable|array',
            'pengguna.*' => 'string',
        ]);

        $log = LogAktivitas::with('user')
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where('pesan', 'like', '%'.$v.'%'))
            ->when(self::WAKTU[$f['waktu'] ?? ''] ?? null, fn ($q) => $q->whereDate('created_at', '>=', match ($f['waktu']) {
                '7-hari' => today()->subDays(6),
                'bulan-ini' => today()->startOfMonth(),
                default => today(),
            }))
            ->when($f['aksi'] ?? null, fn ($q, $v) => $q->whereIn('aksi', $v))
            ->when($f['sumber'] ?? null, fn ($q, $v) => $q->whereIn('sumber_daya', $v))
            ->when($f['pengguna'] ?? null, fn ($q, $v) => $q->whereHas('user', fn ($u) => $u->whereIn('role', $v)))
            ->latest('created_at')->latest('id')
            ->paginate(15)
            ->withQueryString();

        // Sebaran 7 hari terakhir: [tanggal => [aksi => jumlah]]
        $hari = collect(range(6, 0))->map(fn ($n) => today()->subDays($n));
        $jumlah = LogAktivitas::selectRaw('DATE(created_at) as tgl, aksi, COUNT(*) as n')
            ->whereDate('created_at', '>=', $hari->first())
            ->groupBy('tgl', 'aksi')
            ->get()
            ->groupBy('tgl');
        $sebaran = [];
        foreach (array_keys(self::AKSI) as $aksi) {
            $sebaran[$aksi] = $hari->map(fn ($d) => (int) ($jumlah->get($d->toDateString())?->firstWhere('aksi', $aksi)->n ?? 0))->all();
        }

        return view('log-sistem.log-sistem', [
            'log' => $log,
            'filter' => $f,
            'total' => LogAktivitas::count(),
            'hariIni' => LogAktivitas::whereDate('created_at', today())->count(),
            'hari' => $hari,
            'sebaran' => $sebaran,
            'sumberDaya' => LogAktivitas::distinct()->orderBy('sumber_daya')->pluck('sumber_daya'),
        ]);
    }

    public function show(LogAktivitas $log): View
    {
        return view('log-sistem.detail-log', ['log' => $log->load(['user', 'pemeriksaan'])]);
    }
}
