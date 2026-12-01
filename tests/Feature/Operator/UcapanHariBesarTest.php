<?php

namespace Tests\Feature\Operator;

use App\Models\UcapanHariBesar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Pengelolaan banner ucapan hari besar oleh operator dan penayangannya di landing page. */
class UcapanHariBesarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_operator_dapat_mengelola_ucapan_hari_besar(): void
    {
        $this->actingAs($this->operator());

        $this->get(route('operator.ucapan.index'))->assertOk();
        $this->get(route('operator.ucapan.create'))->assertOk();

        // Tambah ucapan baru
        $this->post(route('operator.ucapan.store'), [
            'judul' => 'Selamat Hari Guru Nasional',
            'keterangan' => 'Terima kasih bapak ibu guru.',
            'gambar' => UploadedFile::fake()->image('hari-guru.jpg', 1200, 630),
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addDays(2)->toDateString(),
            'aktif' => '1',
            'urutan' => 1,
        ])->assertRedirect(route('operator.ucapan.index'))
            ->assertSessionHasNoErrors();

        $ucapan = UcapanHariBesar::firstOrFail();
        $gambarLama = $ucapan->gambar;
        Storage::disk('public')->assertExists($gambarLama);
        $this->assertTrue($ucapan->aktif);

        // Ubah dan ganti gambar
        $this->put(route('operator.ucapan.update', $ucapan), [
            'judul' => 'Selamat Hari Guru Nasional 2026',
            'keterangan' => 'Dedikasi tanpa batas.',
            'gambar' => UploadedFile::fake()->image('hari-guru-baru.png', 1200, 630),
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addDays(3)->toDateString(),
            'urutan' => 2,
        ])->assertRedirect(route('operator.ucapan.index'))
            ->assertSessionHasNoErrors();

        $ucapan->refresh();
        $this->assertSame('Selamat Hari Guru Nasional 2026', $ucapan->judul);
        $this->assertFalse($ucapan->aktif);
        Storage::disk('public')->assertMissing($gambarLama);
        Storage::disk('public')->assertExists($ucapan->gambar);

        // Hapus
        $gambarAkhir = $ucapan->gambar;
        $this->delete(route('operator.ucapan.destroy', $ucapan))
            ->assertRedirect();

        $this->assertDatabaseMissing('ucapan_hari_besar', ['id' => $ucapan->id]);
        Storage::disk('public')->assertMissing($gambarAkhir);
    }

    public function test_validasi_tanggal_selesai_tidak_boleh_sebelum_tanggal_mulai(): void
    {
        $this->actingAs($this->operator());

        $this->post(route('operator.ucapan.store'), [
            'judul' => 'Ucapan Salah Tanggal',
            'gambar' => UploadedFile::fake()->image('banner.webp'),
            'tanggal_mulai' => now()->addDays(5)->toDateString(),
            'tanggal_selesai' => now()->toDateString(),
        ])->assertSessionHasErrors('tanggal_selesai');
    }

    public function test_pengguna_non_operator_ditolak_mengakses_ucapan(): void
    {
        $this->actingAs($this->userRole('siswa'))
            ->get(route('operator.ucapan.index'))
            ->assertForbidden();
    }

    public function test_landing_page_hanya_menampilkan_ucapan_yang_aktif_dan_sedang_tayang(): void
    {
        UcapanHariBesar::factory()->create(['judul' => 'Selamat Hari Kemerdekaan']);
        UcapanHariBesar::factory()->nonaktif()->create(['judul' => 'Ucapan Nonaktif']);
        UcapanHariBesar::factory()->terjadwal()->create(['judul' => 'Ucapan Terjadwal']);
        UcapanHariBesar::factory()->selesai()->create(['judul' => 'Ucapan Kadaluarsa']);

        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('Selamat Hari Kemerdekaan')
            ->assertDontSee('Ucapan Nonaktif')
            ->assertDontSee('Ucapan Terjadwal')
            ->assertDontSee('Ucapan Kadaluarsa');
    }
}
