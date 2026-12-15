<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Satu kegiatan MPTB/Samapta/Lainnya (nama, tanggal mulai, selesai lewat tombol); hasil per taruna ada di Pemeriksaan.
 * Lainnya: data yang diambil dipilih saat dibuat (isian = {standar: kolom Pemeriksaan::HASIL, tambahan: label isian buatan sendiri}).
 */
#[Fillable(['jenis', 'nama', 'keterangan', 'isian', 'tanggal_mulai', 'tanggal_selesai', 'created_by'])]
class KegiatanPemeriksaan extends Model
{
    protected $table = 'kegiatan_pemeriksaan';

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'isian' => 'array',
        ];
    }

    /**
     * Kolom hasil bawaan yang diisi; MPTB & Samapta selalu semuanya.
     *
     * @return list<string>
     */
    public function kolomHasil(): array
    {
        return $this->jenis === 'Lainnya'
            ? array_values(array_intersect(Pemeriksaan::HASIL, $this->isian['standar'] ?? []))
            : Pemeriksaan::HASIL;
    }

    /**
     * Label isian tambahan buatan pembuat kegiatan (khusus Lainnya).
     *
     * @return list<string>
     */
    public function isianTambahan(): array
    {
        return $this->isian['tambahan'] ?? [];
    }

    /**
     * Isian yang harus terisi agar taruna dianggap sudah diperiksa; 'tambahan.N' = isian tambahan ke-N.
     * Lainnya: semua data yang dipilih kecuali terapi (kecuali hanya terapi yang dipilih).
     *
     * @return list<string>
     */
    public function isianWajib(): array
    {
        if ($this->jenis !== 'Lainnya') {
            return Pemeriksaan::WAJIB;
        }
        $wajib = [...array_diff($this->kolomHasil(), ['terapi']), ...array_map(fn ($i) => "tambahan.$i", array_keys($this->isianTambahan()))];

        return $wajib ?: $this->kolomHasil();
    }

    public function sudahDiperiksa(Pemeriksaan $hasil): bool
    {
        return collect($this->isianWajib())->every(fn (string $k) => (str_starts_with($k, 'tambahan.')
            ? $hasil->tambahan[$this->isianTambahan()[(int) substr($k, 9)]] ?? null
            : $hasil->$k) !== null);
    }

    /** Selesai = sudah dinyatakan selesai lewat tombol; sebelumnya tanggal_selesai kosong. */
    public function selesai(): bool
    {
        return $this->tanggal_selesai !== null;
    }

    /** Akhir rentang yang sudah berjalan: tanggal selesai, atau hari ini bila masih berjalan. */
    public function tanggalAkhir(): Carbon
    {
        return $this->tanggal_selesai ?? max(today(), $this->tanggal_mulai);
    }

    /** '1 – 14 Oktober 2026', atau '1 Oktober 2026 – sekarang' selama masih berjalan */
    public function labelRentang(): string
    {
        $fmt = fn (Carbon $d, string $pola) => $d->locale('id')->translatedFormat($pola);
        if (! $this->selesai()) {
            return $fmt($this->tanggal_mulai, 'j F Y').' – sekarang';
        }
        $pola = match (true) {
            $this->tanggal_mulai->isSameMonth($this->tanggal_selesai) => 'j',
            $this->tanggal_mulai->isSameYear($this->tanggal_selesai) => 'j F',
            default => 'j F Y',
        };

        return $this->tanggal_mulai->isSameDay($this->tanggal_selesai)
            ? $fmt($this->tanggal_selesai, 'j F Y')
            : $fmt($this->tanggal_mulai, $pola).' – '.$fmt($this->tanggal_selesai, 'j F Y');
    }

    /**
     * Tanggal yang bisa dipilih di tabel MPTB (Y-m-d).
     *
     * @return Collection<int, string>
     */
    public function daftarTanggal(): Collection
    {
        return collect($this->tanggal_mulai->daysUntil($this->tanggalAkhir()))->map->toDateString();
    }

    /** @return HasMany<Pemeriksaan, $this> */
    public function pemeriksaan(): HasMany
    {
        return $this->hasMany(Pemeriksaan::class);
    }
}
