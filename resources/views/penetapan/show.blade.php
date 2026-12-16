{{--
    Pencatatan hasil sidang (DESIGN.md, layar penetapan; FR-013, FR-014).
    MS: masa bakti terisi awal dari isian TP-II dan boleh dikoreksi; golongan dihitung ulang (FR-013, FR-024).
    TMS: alasan, hanya terlihat Admin Pusat.
    Dialog konfirmasi merangkum hasil dan menyebut bahwa hasil tidak dapat diubah.
--}}
<x-layouts.app :judul="'Penetapan '.$cavet->nama">
    @php
        $hasilLama = old('hasil');
        $kelasIsian = fn (string $nama) => 'block w-full rounded-md border bg-card px-3 text-sm text-foreground '
            .($errors->has($nama) ? 'border-destructive' : 'border-input');
        $jenis = $cavet->golongan?->jenisVeteran;
    @endphp

    <x-page-header :judul="$cavet->nama" :keterangan="'NIK '.$cavet->nik.', '.$cavet->satuan->nama">
        <x-slot:remah>
            <a href="{{ route('penetapan.index') }}" class="text-primary hover:underline">Penetapan</a>
            <span aria-hidden="true">/</span> {{ $cavet->nama }}
        </x-slot:remah>
        <x-slot:lencana><x-status-tag :status="$cavet->status->kode" /></x-slot:lencana>
        <x-slot:aksi>
            <x-button varian="sekunder" :href="route('cavet.show', [$cavet, 'tab' => 'riwayat'])">Lihat riwayat</x-button>
        </x-slot:aksi>
    </x-page-header>

    <div class="grid gap-4 xl:grid-cols-[1fr_420px]">
        @include('cavet._ringkasan')

        <section aria-labelledby="judul-hasil" class="h-fit kartu p-4">
            <h2 id="judul-hasil" class="text-base font-semibold">Hasil sidang</h2>

            @if ($errors->any())
                <div role="alert" class="mt-4 rounded-md border border-destructive bg-status-tolak p-3 text-sm text-destructive">
                    <p class="flex items-center gap-2 font-semibold"><x-ikon nama="galat" class="size-4" /> Hasil belum tersimpan.</p>
                    <p class="mt-1">Periksa isian yang ditandai di bawah.</p>
                    @error('status')<p class="mt-1">{{ $message }}</p>@enderror
                </div>
            @endif

            {{-- Data sidang disimpan di penetapan_cavet, tanpa tabel sidang. TODO validasi: Q-05 --}}
            <form id="form-penetapan" method="post" action="{{ route('penetapan.store', $cavet) }}" data-kirim-sekali novalidate
                  class="mt-4 space-y-4" data-form-penetapan
                  data-ambang='@json(App\Support\Penggolongan::ambang())' data-kode-predikat="{{ $jenis?->kode }}">
                @csrf
                <x-field label="Tanggal sidang" name="tanggal_sidang" type="date" wajib
                         :max="now()->format('Y-m-d')" />
                <x-field label="Nomor berita acara" name="nomor_berita_acara" wajib maxlength="100" />

                <fieldset @error('hasil') aria-describedby="hasil-galat" @enderror>
                    <legend class="text-sm font-semibold">Hasil <span class="font-normal text-muted-foreground">(wajib)</span></legend>
                    <div class="mt-1 flex flex-col gap-1">
                        @foreach (App\Enums\HasilPenetapan::cases() as $hasil)
                            <label class="inline-flex min-h-11 md:min-h-10 items-center gap-2 text-sm">
                                <input type="radio" name="hasil" value="{{ $hasil->value }}" class="size-4 accent-primary"
                                       data-pilih-hasil @checked($hasilLama === $hasil->value)>
                                {{ $hasil === App\Enums\HasilPenetapan::MS ? 'Memenuhi syarat (MS)' : 'Tidak memenuhi syarat (TMS)' }}
                            </label>
                        @endforeach
                    </div>
                    @error('hasil')
                        <p id="hasil-galat" class="flex items-start gap-1.5 text-sm text-destructive">
                            <x-ikon nama="galat" class="size-4 mt-0.5" /><span>{{ $message }}</span>
                        </p>
                    @enderror
                </fieldset>

                {{-- Ditampilkan sesuai pilihan hasil oleh resources/js/app.js. Tanpa JavaScript keduanya terlihat. --}}
                <div data-untuk-hasil="MS" class="space-y-2">
                    <fieldset @if ($errors->hasAny(['masa_bakti_tahun', 'masa_bakti_bulan'])) aria-describedby="masa_bakti-galat" @endif>
                        <legend class="text-sm font-medium">
                            Masa bakti
                            <span class="font-normal text-muted-foreground">{{ $jenis?->anumerta() ? '(tidak wajib untuk Anumerta)' : '(wajib)' }}</span>
                        </legend>
                        <p class="mt-1 text-xs text-muted-foreground">Isian TP-II. Koreksi bila hasil sidang menetapkan masa bakti berbeda.</p>
                        <div class="mt-1 grid grid-cols-2 gap-3">
                            @foreach (['masa_bakti_tahun' => 'tahun', 'masa_bakti_bulan' => 'bulan'] as $nama => $satuanWaktu)
                                <label class="flex items-center gap-2 text-sm">
                                    <input type="number" id="{{ $nama }}" name="{{ $nama }}" min="0" max="{{ $nama === 'masa_bakti_bulan' ? 11 : 99 }}" inputmode="numeric"
                                           value="{{ old($nama, $cavet->{$nama}) }}" data-masa-bakti
                                           class="{{ $kelasIsian($nama) }} h-11 md:h-9" @error($nama) aria-invalid="true" @enderror>
                                    {{ $satuanWaktu }}
                                </label>
                            @endforeach
                        </div>
                        @if ($errors->hasAny(['masa_bakti_tahun', 'masa_bakti_bulan']))
                            <p id="masa_bakti-galat" class="mt-1 flex items-start gap-1.5 text-sm text-destructive">
                                <x-ikon nama="galat" class="size-4 mt-0.5" /><span>{{ $errors->first('masa_bakti_tahun') ?: $errors->first('masa_bakti_bulan') }}</span>
                            </p>
                        @endif
                    </fieldset>
                    <p class="text-sm text-muted-foreground">
                        Predikat {{ $jenis?->nama ?? 'belum tercatat' }}, golongan:
                        <span class="font-semibold text-foreground" data-pratinjau-golongan aria-live="polite">{{ $cavet->golongan?->nama ?? 'Belum dapat dihitung' }}</span>
                    </p>
                </div>

                <div data-untuk-hasil="TMS">
                    <x-field label="Alasan TMS" name="alasan_tms" wajib bantuan="Hanya terlihat oleh Admin Pusat. TP-II dan TP-I hanya melihat status TMS.">
                        <textarea id="alasan_tms" name="alasan_tms" rows="4" maxlength="2000" class="{{ $kelasIsian('alasan_tms') }} py-2"
                                  aria-describedby="alasan_tms-bantuan @error('alasan_tms') alasan_tms-galat @enderror"
                                  @error('alasan_tms') aria-invalid="true" @enderror>{{ old('alasan_tms') }}</textarea>
                    </x-field>
                </div>

                <div>
                    <x-button data-buka-dialog="dialog-penetapan">Tetapkan hasil</x-button>
                </div>
            </form>
        </section>
    </div>

    <x-dialog id="dialog-penetapan" judul="Tetapkan hasil sidang">
        {{-- Isi ringkasan diisi dari form oleh resources/js/app.js saat dialog dibuka. --}}
        <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
            <dt class="text-muted-foreground">Cavet</dt><dd class="font-semibold">{{ $cavet->nama }}</dd>
            <dt class="text-muted-foreground">Hasil</dt><dd data-ringkasan="hasil">Belum dipilih</dd>
            <dt class="text-muted-foreground" data-ringkasan-baris="MS">Golongan</dt><dd data-ringkasan="golongan" data-ringkasan-baris="MS"></dd>
            <dt class="text-muted-foreground">Tanggal sidang</dt><dd data-ringkasan="tanggal_sidang"></dd>
            <dt class="text-muted-foreground">Berita acara</dt><dd data-ringkasan="nomor_berita_acara"></dd>
        </dl>
        <p class="mt-4 rounded-md bg-status-peringatan p-3 text-sm text-status-peringatan-foreground">
            Hasil penetapan tidak dapat diubah setelah disimpan. Untuk MS, data veteran dan NPV langsung terbit.{{ $jenis?->anumerta() ? ' Karena predikatnya Anumerta, veteran langsung tercatat meninggal beserta ahli warisnya.' : '' }}
        </p>
        <x-slot:kaki>
            <x-button varian="sekunder" data-tutup-dialog>Periksa lagi</x-button>
            <x-button type="submit" form="form-penetapan" data-teks-proses="Menyimpan">Tetapkan hasil</x-button>
        </x-slot:kaki>
    </x-dialog>
</x-layouts.app>
