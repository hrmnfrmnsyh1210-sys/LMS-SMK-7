<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class HapusDataDummy extends Command
{
    protected $signature = 'db:hapus-dummy';

    protected $description = 'Hapus semua data dummy kecuali data operator dan kepsek';

    public function handle(): int
    {
        $this->warn('⚠️  Perintah ini akan menghapus SEMUA data dummy dari database.');
        $this->warn('    Data operator dan kepsek akan dipertahankan.');

        if (! $this->confirm('Lanjutkan?', false)) {
            $this->info('Dibatalkan.');

            return self::SUCCESS;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        $this->info('Menghapus data transaksional...');
        DB::table('jawaban_kuis_detail')->truncate();
        DB::table('jawaban_kuis')->truncate();
        DB::table('pengumpulan_tugas')->truncate();
        DB::table('presensi')->truncate();
        DB::table('absensi_guru')->truncate();
        DB::table('surat_izin')->truncate();
        DB::table('nilai')->truncate();
        DB::table('bobot_nilai')->truncate();
        DB::table('log_aktivitas')->truncate();
        DB::table('forum_balasan')->truncate();
        DB::table('forum_topik')->truncate();
        DB::table('notifications')->truncate();
        DB::table('sessions')->truncate();
        DB::table('cache')->truncate();
        DB::table('cache_locks')->truncate();
        DB::table('jobs')->truncate();
        DB::table('job_batches')->truncate();
        DB::table('failed_jobs')->truncate();

        $this->info('Menghapus konten pembelajaran...');
        DB::table('soal')->truncate();
        DB::table('kuis')->truncate();
        DB::table('materi')->truncate();
        DB::table('tugas')->truncate();

        $this->info('Menghapus jadwal & pengampu...');
        DB::table('jadwal')->truncate();
        DB::table('pengampu')->truncate();

        $this->info('Menghapus data kelas & siswa...');
        DB::table('orang_tua_siswa')->truncate();
        DB::table('kelas_siswa')->truncate();
        DB::table('kelas')->truncate();
        DB::table('jurusan')->truncate();
        DB::table('mapel')->truncate();
        DB::table('tahun_ajaran')->truncate();

        $this->info('Menghapus data berita & galeri...');
        DB::table('berita')->truncate();
        DB::table('galeri')->truncate();
        DB::table('pengumuman')->truncate();

        $this->info('Menghapus data profil guru, siswa, orang tua...');
        DB::table('guru')->truncate();
        DB::table('siswa')->truncate();
        DB::table('orang_tua')->truncate();

        // Hapus users selain operator (id=1) dan kepsek (id=2)
        $this->info('Menghapus users dummy (kecuali operator & kepsek)...');
        $userDipertahankan = DB::table('users')->whereIn('role', ['operator', 'kepsek'])->pluck('id')->toArray();
        DB::table('users')->whereNotIn('id', $userDipertahankan)->delete();

        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        // Hapus file upload dummy dari storage
        $this->info('Membersihkan file upload...');
        $foldersToClean = ['materi', 'tugas', 'pengumpulan', 'foto_profil', 'surat_izin', 'dokumentasi'];
        foreach ($foldersToClean as $folder) {
            if (Storage::disk('public')->exists($folder)) {
                Storage::disk('public')->deleteDirectory($folder);
                $this->line("  Folder storage/$folder dihapus.");
            }
        }

        $this->newLine();
        $this->info('✅ Data dummy berhasil dihapus.');
        $this->table(
            ['Tabel', 'Status'],
            [
                ['users', 'Dipertahankan: '.implode(', ', DB::table('users')->whereIn('id', $userDipertahankan)->pluck('username')->toArray())],
                ['operator', 'Dipertahankan ('.DB::table('operator')->count().' data)'],
                ['kepsek', 'Dipertahankan ('.DB::table('kepsek')->count().' data)'],
                ['pengaturan', 'Dipertahankan ('.DB::table('pengaturan')->count().' data)'],
                ['Semua tabel lain', 'Dikosongkan'],
            ]
        );

        return self::SUCCESS;
    }
}
