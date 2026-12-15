<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'aksi', 'sumber_daya', 'keluhan_id', 'pemeriksaan_id', 'pesan'])]
class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';

    // Log hanya dicatat, tidak pernah diubah.
    public const UPDATED_AT = null;

    public static function catat(string $aksi, string $sumberDaya, string $pesan, ?int $keluhanId = null, ?int $pemeriksaanId = null): self
    {
        return self::create([
            'user_id' => auth()->id(),
            'aksi' => $aksi,
            'sumber_daya' => $sumberDaya,
            'keluhan_id' => $keluhanId,
            'pemeriksaan_id' => $pemeriksaanId,
            'pesan' => $pesan,
        ]);
    }

    /**
     * Catat aksi Edit berisi kolom yang berubah ("kelas dari I RKS A menjadi II RKS A"), dipanggil sebelum save().
     * Tidak mencatat apa pun bila tidak ada kolom yang berubah.
     */
    public static function catatPerubahan(string $sumberDaya, string $subjek, Model $model): void
    {
        $rincian = collect($model->getDirty())
            ->map(fn ($baru, string $kolom) => str_replace('_', ' ', $kolom).' dari '.($model->getOriginal($kolom) ?? '-').' menjadi '.($baru ?? '-'))
            ->implode(', ');

        if ($rincian !== '') {
            self::catat('Edit', $sumberDaya, "$subjek diubah: $rincian.");
        }
    }

    /** @return BelongsTo<Pemeriksaan, $this> */
    public function pemeriksaan(): BelongsTo
    {
        return $this->belongsTo(Pemeriksaan::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
