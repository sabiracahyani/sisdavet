{{--
    Pesan hasil sesuai DESIGN.md bagian 6: di atas konten, bertahan sampai ditutup, satu kalimat.
    Isi dari session('berhasil') atau session('gagal').
--}}
@foreach (['berhasil' => 'berhasil', 'gagal' => 'bahaya'] as $kunci => $nada)
    @if (session($kunci))
        <div role="{{ $kunci === 'gagal' ? 'alert' : 'status' }}" data-flash
             class="mb-4 flex items-start gap-3 rounded-(--radius-kartu) border px-4 py-3
                    {{ $nada === 'berhasil' ? 'border-status-ms-foreground/30 bg-status-ms text-status-ms-foreground' : 'border-destructive/30 bg-status-tolak text-destructive' }}">
            <x-ikon :nama="$nada === 'berhasil' ? 'berhasil' : 'galat'" class="mt-0.5" />
            <p class="flex-1 text-sm font-medium">{{ session($kunci) }}</p>
            <button type="button" data-tutup-flash
                    class="-my-1 inline-flex h-8 items-center gap-1 rounded-md px-2 text-sm underline-offset-4 hover:underline">
                Tutup<span class="sr-only"> pesan</span>
            </button>
        </div>
    @endif
@endforeach
