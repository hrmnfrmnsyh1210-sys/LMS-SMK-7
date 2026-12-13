<?php

namespace Database\Seeders;

use App\Models\Guru;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\Kepsek;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class Smkn7Seeder extends Seeder
{
    /** @var array<string, string> */
    private const DAFTAR_JURUSAN = [
        'AKL' => 'Akuntansi dan Keuangan Lembaga',
        'DKV' => 'Desain Komunikasi Visual',
        'RPL' => 'Rekayasa Perangkat Lunak',
        'TKJ' => 'Teknik Komputer dan Jaringan',
        'T.LAS' => 'Teknik Pengelasan',
        'TSM' => 'Teknik Sepeda Motor',
    ];

    /** @var list<string> */
    private const FILE_SISWA = [
        'Akun Siswa Kelas X.xlsx',
        'Akun Siswa Kelas XI.xlsx',
        'Akun Siswa Kelas XII.xlsx',
    ];

    public function run(): void
    {
        $this->pastikanFileTersedia();
        $this->call(ProduksiSeeder::class);

        $tahunAjaran = TahunAjaran::where('status_aktif', true)->first()
            ?? TahunAjaran::firstOrCreate(
                ['nama' => '2026/2027', 'semester' => 'ganjil'],
                ['status_aktif' => true],
            );

        $jurusanMap = $this->seedJurusan();

        $this->seedGuruDanKepsek();
        $this->seedSiswa($tahunAjaran, $jurusanMap);
    }

    private function pastikanFileTersedia(): void
    {
        $daftarFile = array_merge(['Akun Guru.xlsx'], self::FILE_SISWA);

        foreach ($daftarFile as $namaFile) {
            if (! is_file(base_path($namaFile))) {
                throw new RuntimeException("File Excel tidak ditemukan: {$namaFile}");
            }
        }
    }

    /** @return array<string, Jurusan> */
    private function seedJurusan(): array
    {
        $hasil = [];

        foreach (self::DAFTAR_JURUSAN as $kode => $nama) {
            $hasil[$kode] = Jurusan::firstOrCreate(
                ['kode' => $kode],
                ['nama' => $nama],
            );
        }

        return $hasil;
    }

    private function seedGuruDanKepsek(): void
    {
        $rows = IOFactory::load(base_path('Akun Guru.xlsx'))
            ->getActiveSheet()
            ->toArray(null, true, true, true);

        $hashPassword123 = password_hash('password123', PASSWORD_BCRYPT, ['cost' => 10]);

        DB::transaction(function () use ($rows, $hashPassword123): void {
            foreach (array_slice($rows, 1) as $idx => $row) {
                $nama = trim((string) ($row['B'] ?? ''));
                if ($nama === '') {
                    continue;
                }

                $code = strtolower(trim((string) ($row['A'] ?? '')));
                $email = strtolower(trim((string) ($row['C'] ?? '')));
                $email = $email !== '' ? $email : null;
                $rawRole = trim((string) ($row['E'] ?? 'guru'));
                $nip = preg_replace('/\s+/', '', trim((string) ($row['F'] ?? '')));
                $nip = $nip !== '' ? $nip : null;
                $jk = strtoupper(substr(trim((string) ($row['I'] ?? 'L')), 0, 1));
                if (! in_array($jk, ['L', 'P'], true)) {
                    $jk = 'L';
                }

                $phone = trim((string) ($row['J'] ?? ''));
                $phone = $phone !== '' ? mb_substr($phone, 0, 20) : null;
                $alamat = trim((string) ($row['L'] ?? ''));
                $alamat = $alamat !== '' ? $alamat : null;

                $username = $nip ?? $code;
                if ($username === '') {
                    throw new RuntimeException('Baris guru ke-'.($idx + 2).' tidak memiliki NIP maupun teacher_code.');
                }

                $role = $rawRole === 'kepala_sekolah' ? 'kepsek' : 'guru';

                $user = User::firstOrCreate(
                    ['username' => $username],
                    [
                        'email' => $email,
                        'password' => $hashPassword123,
                        'role' => $role,
                        'status' => 'aktif',
                        'wajib_ganti_password' => false,
                    ],
                );

                if ($role === 'kepsek') {
                    Kepsek::firstOrCreate(
                        ['user_id' => $user->id],
                        [
                            'nip' => $nip,
                            'nama' => $nama,
                            'no_hp' => $phone,
                            'jenis_kelamin' => $jk,
                        ],
                    );
                } else {
                    Guru::firstOrCreate(
                        ['user_id' => $user->id],
                        [
                            'nip' => $nip,
                            'nama' => $nama,
                            'jenis_kelamin' => $jk,
                            'no_hp' => $phone,
                            'alamat' => $alamat,
                        ],
                    );
                }
            }
        });
    }

    /** @param array<string, Jurusan> $jurusanMap */
    private function seedSiswa(TahunAjaran $tahunAjaran, array $jurusanMap): void
    {
        $kelasMap = Kelas::where('tahun_ajaran_id', $tahunAjaran->id)
            ->get()
            ->keyBy('nama_kelas')
            ->all();

        foreach (self::FILE_SISWA as $namaFile) {
            $rows = IOFactory::load(base_path($namaFile))
                ->getActiveSheet()
                ->toArray(null, true, true, true);

            DB::transaction(function () use ($rows, $tahunAjaran, $jurusanMap, &$kelasMap): void {
                foreach (array_slice($rows, 1) as $row) {
                    $nama = trim((string) ($row['A'] ?? ''));
                    if ($nama === '') {
                        continue;
                    }

                    $namaKelas = preg_replace('/\s+/', ' ', trim((string) ($row['B'] ?? '')));
                    if ($namaKelas === '') {
                        throw new RuntimeException("Siswa {$nama} tidak memiliki kelas.");
                    }

                    if (! isset($kelasMap[$namaKelas])) {
                        $kelasMap[$namaKelas] = $this->buatAtauAmbilKelas($namaKelas, $tahunAjaran, $jurusanMap);
                    }

                    $nisn = trim((string) ($row['D'] ?? ''));
                    $nis = trim((string) ($row['E'] ?? ''));
                    if ($nis === '') {
                        $nis = $nisn;
                    }
                    if ($nis === '' || $nisn === '') {
                        throw new RuntimeException("Siswa {$nama} tidak memiliki NIS maupun NISN.");
                    }

                    $email = strtolower(trim((string) ($row['C'] ?? '')));
                    $email = $email !== '' ? $email : null;

                    $jk = strtoupper(substr(trim((string) ($row['G'] ?? '')), 0, 1));
                    if (! in_array($jk, ['L', 'P'], true)) {
                        $jk = 'L';
                    }

                    $alamat = trim((string) ($row['M'] ?? ''));
                    $alamat = $alamat !== '' ? $alamat : null;

                    $namaOrtu = trim((string) ($row['K'] ?? ''));
                    $namaOrtu = $namaOrtu !== '' ? $namaOrtu : null;

                    $user = User::where('username', $nis)->first();
                    if (! $user) {
                        $user = User::create([
                            'username' => $nis,
                            'email' => $email,
                            'password' => password_hash($nis, PASSWORD_BCRYPT, ['cost' => 10]),
                            'role' => 'siswa',
                            'status' => 'aktif',
                            'wajib_ganti_password' => true,
                        ]);
                    }

                    $siswa = Siswa::firstOrCreate(
                        ['user_id' => $user->id],
                        [
                            'nis' => $nis,
                            'nisn' => $nisn,
                            'nama' => $nama,
                            'jenis_kelamin' => $jk,
                            'tgl_lahir' => null,
                            'alamat' => $alamat,
                            'nama_ortu' => $namaOrtu,
                            'status' => 'aktif',
                        ],
                    );

                    KelasSiswa::firstOrCreate([
                        'siswa_id' => $siswa->id,
                        'kelas_id' => $kelasMap[$namaKelas]->id,
                        'tahun_ajaran_id' => $tahunAjaran->id,
                    ]);
                }
            });
        }
    }

    /** @param array<string, Jurusan> $jurusanMap */
    private function buatAtauAmbilKelas(string $namaKelas, TahunAjaran $tahunAjaran, array $jurusanMap): Kelas
    {
        $bagian = explode(' ', $namaKelas);
        $tingkat = $bagian[0] ?? '';
        $kodeJurusan = $bagian[1] ?? '';

        if (! in_array($tingkat, ['X', 'XI', 'XII'], true) || ! isset($jurusanMap[$kodeJurusan])) {
            throw new RuntimeException("Format kelas tidak dikenali: {$namaKelas}");
        }

        return Kelas::firstOrCreate(
            [
                'nama_kelas' => $namaKelas,
                'tahun_ajaran_id' => $tahunAjaran->id,
            ],
            [
                'tingkat' => $tingkat,
                'jurusan_id' => $jurusanMap[$kodeJurusan]->id,
            ],
        );
    }
}
