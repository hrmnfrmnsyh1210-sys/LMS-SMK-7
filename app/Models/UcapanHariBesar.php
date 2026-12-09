<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** Banner atau poster ucapan hari besar untuk landing page sekolah. */
class UcapanHariBesar extends Model
{
    use HasFactory;

    protected $table = 'ucapan_hari_besar';

    protected $fillable = [
        'judul',
        'keterangan',
        'gambar',
        'tanggal_mulai',
        'tanggal_selesai',
        'aktif',
        'urutan',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'aktif' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    /** Urutkan sesuai urutan tampil terkecil lalu terbaru. */
    public function scopeTerurut(Builder $query): Builder
    {
        return $query->orderBy('urutan')->latest('id');
    }

    /** Ucapan yang aktif dan berada dalam rentang tanggal tayang. */
    public function scopeTampil(Builder $query, ?Carbon $tanggal = null): Builder
    {
        $hariIni = ($tanggal ?? now())->toDateString();

        return $query->where('aktif', true)
            ->whereDate('tanggal_mulai', '<=', $hariIni)
            ->whereDate('tanggal_selesai', '>=', $hariIni)
            ->terurut();
    }

    /** Label status penayangan untuk halaman pengelolaan operator. */
    public function statusTayang(): string
    {
        if (! $this->aktif) {
            return 'Nonaktif';
        }

        $hariIni = now()->startOfDay();

        if ($this->tanggal_mulai->gt($hariIni)) {
            return 'Terjadwal';
        }

        if ($this->tanggal_selesai->lt($hariIni)) {
            return 'Selesai';
        }

        return 'Tayang';
    }
}
