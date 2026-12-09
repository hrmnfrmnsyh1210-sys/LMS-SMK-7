@php $edit = $ucapan->exists; @endphp

<x-layouts.app :title="$edit ? 'Ubah Ucapan Hari Besar' : 'Tambah Ucapan Hari Besar'">
    <x-page-header :title="$edit ? 'Ubah Ucapan Hari Besar' : 'Tambah Ucapan Hari Besar'" />

    <form method="POST" action="{{ $edit ? route('operator.ucapan.update', $ucapan) : route('operator.ucapan.store') }}"
          enctype="multipart/form-data" class="card card-body grid max-w-4xl gap-6 md:grid-cols-2">
        @csrf
        @if ($edit) @method('PUT') @endif

        @include('operator.website.partials.gambar', [
            'name' => 'gambar', 'label' => 'Banner / Poster', 'path' => $ucapan->gambar, 'tinggi' => 'h-60', 'pas' => 'object-contain',
            'help' => 'PNG/JPG/WEBP, maks. 3 MB.'.($edit ? ' Unggah gambar baru untuk mengganti.' : ''),
        ])

        <div class="space-y-4">
            <x-field.input name="judul" label="Judul Ucapan" :value="$ucapan->judul" placeholder="Selamat Hari Guru Nasional 2026" required />
            <x-field.textarea name="keterangan" label="Keterangan (opsional)" :value="$ucapan->keterangan" rows="3" placeholder="Pesan singkat yang tampil di samping atau bawah banner." />

            <div class="grid grid-cols-2 gap-3">
                <x-field.input name="tanggal_mulai" type="date" label="Tanggal Mulai" :value="old('tanggal_mulai', $ucapan->tanggal_mulai?->toDateString() ?? now()->toDateString())" required />
                <x-field.input name="tanggal_selesai" type="date" label="Tanggal Selesai" :value="old('tanggal_selesai', $ucapan->tanggal_selesai?->toDateString() ?? now()->toDateString())" required />
            </div>

            <x-field.input name="urutan" type="number" min="0" label="Urutan tampil" :value="$ucapan->urutan ?? 0" help="Urutan terkecil tampil lebih dulu." />

            <label class="flex items-center gap-2.5 pt-1 text-sm font-medium text-slate-700">
                <input type="checkbox" name="aktif" value="1" @checked(old('aktif', $ucapan->aktif ?? true)) class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                Aktifkan ucapan ini di landing page
            </label>
        </div>

        <div class="md:col-span-2">
            <x-form-actions :batal="route('operator.ucapan.index')" />
        </div>
    </form>
</x-layouts.app>
