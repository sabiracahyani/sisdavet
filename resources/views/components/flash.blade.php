{{--
    Pesan hasil sesuai DESIGN.md bagian 6: di atas konten, bertahan sampai ditutup, satu kalimat.
    Isi dari session('berhasil') atau session('gagal').
--}}
@foreach (['berhasil' => 'berhasil', 'gagal' => 'bahaya'] as $kunci => $nada)
    @if (session($kunci))
        <div role="{{ $kunci === 'gagal' ? 'alert' : 'status' }}" data-flash
             class="mb-6 flex items-start gap-3 rounded-card border px-4 py-3
                    {{ $nada === 'berhasil' ? 'border-berhasil-teks/30 bg-berhasil-latar text-berhasil-teks' : 'border-bahaya-teks/30 bg-bahaya-latar text-bahaya-teks' }}">
            <x-ikon :nama="$nada === 'berhasil' ? 'berhasil' : 'galat'" class="mt-0.5" />
            <p class="flex-1 text-sm font-semibold">{{ session($kunci) }}</p>
            <button type="button" data-tutup-flash
                    class="-my-1 inline-flex h-8 items-center gap-1 rounded-control px-2 text-sm underline-offset-4 hover:underline">
                Tutup<span class="sr-only"> pesan</span>
            </button>
        </div>
    @endif
@endforeach
