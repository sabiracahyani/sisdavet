{{--
    Ahli waris Cavet Anumerta (FR-025). Tabel baca saja, ditambah form tambah dan dialog lepas
    bila $bolehUbah (TP-II pendaftar selama DRAFT, CavetPolicy::update).
    Variabel: $cavet dengan relasi ahliWaris.ahliWaris dan ahliWaris.hubunganKeluarga, $bolehUbah, $hubungan (bila $bolehUbah).
--}}
@php
    $isianAhliWarisGagal = $bolehUbah && $errors->hasAny(['nama', 'nik', 'tanggal_lahir', 'alamat', 'hubungan_keluarga_id']);
@endphp

<section aria-labelledby="judul-ahli-waris-cavet" class="space-y-4">
    <div>
        <h2 id="judul-ahli-waris-cavet" class="text-base font-semibold">Ahli waris</h2>
        <p class="mt-1 text-sm text-muted-foreground">
            Cavet Anumerta didaftarkan oleh ahli warisnya. Anumerta PKRI: suami atau istri dan anak kandung.
            Anumerta Pembela dan Perdamaian: ditambah orang tua kandung (Pasal 8 Permenhan 10/2016).
        </p>
    </div>

    @if ($cavet->ahliWaris->isEmpty())
        <div class="kartu p-4">
            <p class="font-semibold">Belum ada ahli waris.</p>
            <p class="mt-1 text-sm text-muted-foreground">Cavet Anumerta perlu sedikitnya satu ahli waris sebelum diteruskan ke TP-I.</p>
        </div>
    @else
        <x-table :aksi="$bolehUbah" keterangan="Ahli waris cavet {{ $cavet->nama }}">
            <thead>
                <tr>
                    <th scope="col">Nama</th>
                    <th scope="col">NIK</th>
                    <th scope="col">Tanggal lahir</th>
                    <th scope="col">Hubungan</th>
                    <th scope="col">Alamat</th>
                    @if ($bolehUbah)
                        <th scope="col">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach ($cavet->ahliWaris as $baris)
                    <tr>
                        <td class="font-medium">{{ $baris->ahliWaris->nama }}</td>
                        <td class="angka-tetap whitespace-nowrap">{{ $baris->ahliWaris->nik }}</td>
                        <td class="whitespace-nowrap">{{ $baris->ahliWaris->tanggal_lahir->translatedFormat('j M Y') }}</td>
                        <td>{{ $baris->hubunganKeluarga->nama }}</td>
                        <td class="min-w-48 whitespace-pre-line">{{ $baris->ahliWaris->alamat }}</td>
                        @if ($bolehUbah)
                            <td class="whitespace-nowrap">
                                <x-button varian="tautan" data-buka-dialog="dialog-lepas-{{ $baris->id }}">
                                    Lepas<span class="sr-only"> {{ $baris->ahliWaris->nama }}</span>
                                </x-button>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </x-table>
    @endif

    @if ($bolehUbah)
        <details class="kartu p-4" @if ($isianAhliWarisGagal) open @endif>
            <summary class="text-sm font-semibold text-primary">Tambah ahli waris</summary>
            <form method="post" action="{{ route('cavet.ahli-waris.store', $cavet) }}" data-kirim-sekali novalidate>
                @csrf
                @if ($isianAhliWarisGagal)
                    <p role="alert" class="mt-4 rounded-md border border-destructive bg-status-tolak p-3 text-sm text-destructive">
                        Ahli waris belum tersimpan. Periksa isian yang ditandai.
                    </p>
                @endif
                @include('ahli-waris._isian-ahli-waris')
                <div class="mt-6">
                    <x-button type="submit" varian="sekunder" data-teks-proses="Menyimpan">Tambah ahli waris</x-button>
                </div>
            </form>
        </details>

        @foreach ($cavet->ahliWaris as $baris)
            <x-dialog id="dialog-lepas-{{ $baris->id }}" judul="Lepas ahli waris">
                <form id="form-lepas-{{ $baris->id }}" method="post" action="{{ route('cavet.ahli-waris.destroy', [$cavet, $baris]) }}" data-kirim-sekali>
                    @csrf
                    @method('delete')
                    <p class="text-sm"><strong>{{ $baris->ahliWaris->nama }}</strong> akan dilepas dari cavet ini. Data orangnya tetap tersimpan.</p>
                </form>
                <x-slot:kaki>
                    <x-button varian="sekunder" data-tutup-dialog>Batal</x-button>
                    <x-button varian="bahaya" type="submit" form="form-lepas-{{ $baris->id }}" data-teks-proses="Melepas">Lepas ahli waris</x-button>
                </x-slot:kaki>
            </x-dialog>
        @endforeach
    @endif
</section>
