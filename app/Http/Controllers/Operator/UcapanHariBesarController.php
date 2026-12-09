<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\UcapanHariBesarRequest;
use App\Models\UcapanHariBesar;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class UcapanHariBesarController extends Controller
{
    public function index(): View
    {
        $ucapan = UcapanHariBesar::terurut()->paginate(12);

        return view('operator.website.ucapan.index', compact('ucapan'));
    }

    public function create(): View
    {
        return view('operator.website.ucapan.form', ['ucapan' => new UcapanHariBesar(['aktif' => true, 'urutan' => 0])]);
    }

    public function store(UcapanHariBesarRequest $request): RedirectResponse
    {
        $ucapan = UcapanHariBesar::create([
            ...$request->safe()->only(['judul', 'keterangan', 'tanggal_mulai', 'tanggal_selesai', 'aktif']),
            'urutan' => (int) $request->validated('urutan'),
            'gambar' => $request->file('gambar')->store('ucapan', 'public'),
        ]);
        ActivityLogger::log('tambah_ucapan', "Menambah ucapan hari besar {$ucapan->judul}");

        return redirect()->route('operator.ucapan.index')->with('success', 'Ucapan hari besar berhasil ditambahkan.');
    }

    public function edit(UcapanHariBesar $ucapan): View
    {
        return view('operator.website.ucapan.form', compact('ucapan'));
    }

    public function update(UcapanHariBesarRequest $request, UcapanHariBesar $ucapan): RedirectResponse
    {
        $data = [
            ...$request->safe()->only(['judul', 'keterangan', 'tanggal_mulai', 'tanggal_selesai', 'aktif']),
            'urutan' => (int) $request->validated('urutan'),
        ];

        if ($request->hasFile('gambar')) {
            Storage::disk('public')->delete($ucapan->gambar);
            $data['gambar'] = $request->file('gambar')->store('ucapan', 'public');
        }

        $ucapan->update($data);
        ActivityLogger::log('ubah_ucapan', "Mengubah ucapan hari besar {$ucapan->judul}");

        return redirect()->route('operator.ucapan.index')->with('success', 'Ucapan hari besar berhasil diperbarui.');
    }

    public function destroy(UcapanHariBesar $ucapan): RedirectResponse
    {
        Storage::disk('public')->delete($ucapan->gambar);

        $judul = $ucapan->judul;
        $ucapan->delete();
        ActivityLogger::log('hapus_ucapan', "Menghapus ucapan hari besar {$judul}");

        return back()->with('success', 'Ucapan hari besar berhasil dihapus.');
    }
}
