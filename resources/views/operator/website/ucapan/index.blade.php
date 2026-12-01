<x-layouts.app title="Ucapan Hari Besar">
    <x-page-header title="Ucapan Hari Besar" subtitle="Banner atau poster ucapan hari besar yang tampil otomatis sesuai jadwal pada landing page.">
        <a href="{{ route('operator.ucapan.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambah Ucapan</a>
    </x-page-header>

    @if ($ucapan->isEmpty())
        <div class="card card-body flex flex-col items-center py-14 text-center text-slate-500">
            <x-icon name="star" class="mb-2 h-10 w-10 text-slate-300" />
            Belum ada ucapan hari besar.
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($ucapan as $u)
                @php
                    $status = $u->statusTayang();
                    $warnaStatus = match ($status) {
                        'Tayang' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                        'Terjadwal' => 'bg-blue-50 text-blue-700 ring-blue-200',
                        'Selesai' => 'bg-slate-100 text-slate-600 ring-slate-200',
                        default => 'bg-amber-50 text-amber-700 ring-amber-200',
                    };
                @endphp
                <div class="card flex flex-col overflow-hidden">
                    <div class="relative aspect-16/9 bg-slate-100">
                        <img src="{{ file_url($u->gambar) }}" alt="{{ $u->judul }}" class="h-full w-full object-cover">
                        <span class="absolute top-2.5 right-2.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $warnaStatus }}">
                            {{ $status }}
                        </span>
                    </div>
                    <div class="flex flex-1 flex-col justify-between space-y-3 p-4">
                        <div class="space-y-1">
                            <div class="font-semibold text-slate-800">{{ $u->judul }}</div>
                            @if ($u->keterangan)
                                <p class="line-clamp-2 text-xs text-slate-500">{{ $u->keterangan }}</p>
                            @endif
                            <div class="pt-1 text-xs text-slate-500">
                                {{ $u->tanggal_mulai->translatedFormat('d M Y') }} – {{ $u->tanggal_selesai->translatedFormat('d M Y') }}
                                · Urutan {{ $u->urutan }}
                            </div>
                        </div>
                        <div class="flex gap-1.5">
                            <a href="{{ route('operator.ucapan.edit', $u) }}" class="btn-secondary btn-sm flex-1"><x-icon name="pencil" class="h-3.5 w-3.5" /> Ubah</a>
                            <x-confirm :action="route('operator.ucapan.destroy', $u)" message="Ucapan &quot;{{ $u->judul }}&quot; akan dihapus.">
                                <x-icon name="trash" class="h-3.5 w-3.5" />
                            </x-confirm>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div>{{ $ucapan->links() }}</div>
    @endif
</x-layouts.app>
