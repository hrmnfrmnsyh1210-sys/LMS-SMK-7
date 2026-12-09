<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\JadwalFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jadwal extends Model
{
    /** @use HasFactory<JadwalFactory> */
    use HasFactory;

    protected $table = 'jadwal';

    protected $fillable = [
        'pengampu_id', 'kelas_id', 'guru_id', 'kegiatan',
        'hari', 'jam_mulai', 'jam_selesai', 'slot_mulai', 'slot_selesai', 'ruang',
    ];

    public const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    /** Nama hari jadwal untuk sebuah tanggal (null untuk hari Minggu). */
    public static function hariDari(CarbonInterface $tanggal): ?string
    {
        return self::HARI[$tanggal->dayOfWeekIso - 1] ?? null;
    }

    public function pengampu(): BelongsTo
    {
        return $this->belongsTo(Pengampu::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function absensiGuru(): HasMany
    {
        return $this->hasMany(AbsensiGuru::class);
    }

    public function scopeUntukKelas(Builder $query, ?int $kelasId): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->whereHas('pengampu', fn (Builder $p) => $p->tahunAktif()->where('kelas_id', $kelasId))
            ->orWhere(fn (Builder $k) => $k->whereNull('pengampu_id')
                ->where('kelas_id', $kelasId)
                ->whereHas('kelas', fn (Builder $c) => $c->tahunAktif())));
    }

    public function scopeUntukGuru(Builder $query, ?int $guruId): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->whereHas('pengampu', fn (Builder $p) => $p->tahunAktif()->where('guru_id', $guruId))
            ->orWhere(fn (Builder $k) => $k->whereNull('pengampu_id')
                ->where('guru_id', $guruId)
                ->whereHas('kelas', fn (Builder $c) => $c->tahunAktif())));
    }

    public function scopeUrutWaktu(Builder $query): Builder
    {
        return $query->orderByRaw('jam_mulai IS NULL, jam_mulai ASC')->orderBy('slot_mulai');
    }

    public function getNamaKegiatanAttribute(): string
    {
        return $this->pengampu?->mapel?->nama_mapel ?? $this->kegiatan ?? '-';
    }

    public function getNamaGuruAttribute(): string
    {
        return $this->pengampu?->guru?->nama ?? $this->guru?->nama ?? '-';
    }

    public function getNamaKelasAttribute(): string
    {
        return $this->pengampu?->kelas?->nama_kelas ?? $this->kelas?->nama_kelas ?? '-';
    }

    public function getJamAttribute(): string
    {
        if ($this->jam_mulai && $this->jam_selesai) {
            return substr($this->jam_mulai, 0, 5).'–'.substr($this->jam_selesai, 0, 5);
        }

        if ($this->slot_mulai) {
            return $this->slot_selesai && $this->slot_selesai !== $this->slot_mulai
                ? "JP {$this->slot_mulai}–{$this->slot_selesai}"
                : "JP {$this->slot_mulai}";
        }

        return '-';
    }

    public function getJamSingkatMulaiAttribute(): string
    {
        if ($this->jam_mulai) {
            return substr($this->jam_mulai, 0, 5);
        }

        return $this->slot_mulai ? "JP {$this->slot_mulai}" : '-';
    }

    public function getJamSingkatSelesaiAttribute(): string
    {
        if ($this->jam_selesai) {
            return substr($this->jam_selesai, 0, 5);
        }

        if ($this->slot_mulai) {
            return $this->slot_selesai && $this->slot_selesai !== $this->slot_mulai
                ? "s.d. {$this->slot_selesai}"
                : 'Slot';
        }

        return '';
    }
}
