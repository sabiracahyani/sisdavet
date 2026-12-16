{{--
    Form cavet untuk tambah dan ubah (FR-003, FR-004). Dibagi per bagian sesuai DESIGN.md bagian 6.
    Pilihan bertanda data-cari mendapat kotak pencarian (app.js). Tanpa JavaScript, select biasa tetap dipakai.
    Isian mengikuti FV-1. FV-2 diunggah sebagai dokumen.
    Predikat adalah jenis veteran (BR-27). Golongan dihitung server dari predikat dan masa bakti (FR-024);
    pratinjaunya di form dihitung app.js dari data-ambang, hanya untuk memudahkan.
    Variabel: $cavet, $kategori, $provinsi, $jenisVeteran, $aksi, $metode, $labelSimpan, $urlBatal.
--}}
@php
    $kelasIsian = fn (string $nama) => 'block w-full px-3 rounded-md border bg-card text-sm text-foreground '
        .($errors->has($nama) ? 'border-destructive' : 'border-input');
    // aria-describedby untuk isian yang ditulis manual di slot x-field.
    $deskripsi = fn (string $nama, bool $adaBantuan = false) => trim(
        ($adaBantuan ? "{$nama}-bantuan " : '').($errors->has($nama) ? "{$nama}-galat" : '')
    );
    $kelasBagian = 'kartu p-4';
    $jenisDipilih = (string) old('jenis_veteran_id', $cavet->golongan?->jenis_veteran_id);
    $kodeDipilih = $jenisVeteran->firstWhere('id', (int) $jenisDipilih)?->kode;
    $anumertaDipilih = $kodeDipilih !== null && App\Models\JenisVeteran::kodeAnumerta($kodeDipilih);
@endphp

@if ($errors->any())
    <div role="alert" class="mb-6 rounded-(--radius-kartu) border border-destructive bg-status-tolak p-4 text-sm text-destructive">
        <p class="flex items-center gap-2 font-semibold"><x-ikon nama="galat" class="size-4" /> Data belum tersimpan.</p>
        <p class="mt-1">Periksa {{ $errors->count() === 1 ? 'isian' : $errors->count().' isian' }} yang ditandai di bawah.</p>
    </div>
@endif

<form method="post" action="{{ $aksi }}" data-kirim-sekali novalidate class="space-y-4"
      data-form-cavet data-ambang='@json(App\Support\Penggolongan::ambang())'>
    @csrf
    @if ($metode !== 'POST')
        @method($metode)
    @endif

    <section aria-labelledby="bagian-pendaftaran" class="{{ $kelasBagian }}">
        <h2 id="bagian-pendaftaran" class="text-base font-semibold">Pendaftaran</h2>
        <div class="mt-4 -mb-4 grid gap-x-4 md:grid-cols-2 [&>*]:mb-4">
            <x-field label="Tanggal pendaftaran" name="tanggal_pendaftaran" type="date" wajib
                     bantuan="Tanggal berkas diterima, sesuai FV-1. Bulan dan tahunnya masuk ke nomor pendaftaran."
                     :nilai="($cavet->tanggal_pendaftaran ?? now())->format('Y-m-d')" :max="now()->format('Y-m-d')" />
            <div class="grid grid-rows-subgrid row-span-4 content-start">
                <p class="row-start-1 text-sm font-medium">Nomor pendaftaran</p>
                <p class="row-start-2 mt-1 text-xs text-muted-foreground">Dibuat sistem dari kode wilayah, kode tempat, nomor urut, bulan, dan tahun.</p>
                <p @class(['row-start-3 mt-1 flex h-11 md:h-9 items-center', 'angka-tetap font-semibold' => $cavet->nomor_pendaftaran, 'text-sm text-muted-foreground' => ! $cavet->nomor_pendaftaran])>
                    {{ $cavet->nomor_pendaftaran ?? 'Terbit saat data disimpan' }}
                </p>
            </div>
        </div>
    </section>

    <section aria-labelledby="bagian-pribadi" class="{{ $kelasBagian }}">
        <h2 id="bagian-pribadi" class="text-base font-semibold">Data pribadi</h2>
        <div class="mt-4 -mb-4 grid gap-x-4 md:grid-cols-2 [&>*]:mb-4">
            <x-field label="NIK" name="nik" wajib bantuan="16 digit angka sesuai KTP." :nilai="$cavet->nik"
                     inputmode="numeric" maxlength="16" autocomplete="off" class="angka-tetap" />
            <x-field label="Nama lengkap" name="nama" wajib :nilai="$cavet->nama" maxlength="150" />
            <x-field label="Tempat lahir" name="tempat_lahir" wajib :nilai="$cavet->tempat_lahir" maxlength="100" />
            <x-field label="Tanggal lahir" name="tanggal_lahir" type="date" wajib
                     :nilai="$cavet->tanggal_lahir?->format('Y-m-d')" :max="now()->subDay()->format('Y-m-d')" />

            {{-- row-span-4 menyamai tinggi x-field di sebelahnya. --}}
            <fieldset class="row-span-4 space-y-1" @if ($errors->has('jenis_kelamin')) aria-describedby="jenis_kelamin-galat" @endif>
                <legend class="text-sm font-semibold">Jenis kelamin <span class="font-normal text-muted-foreground">(wajib)</span></legend>
                <div class="flex gap-4 pt-1">
                    @foreach (App\Enums\JenisKelamin::cases() as $jk)
                        <label class="inline-flex min-h-11 md:min-h-10 items-center gap-2 text-sm">
                            <input type="radio" name="jenis_kelamin" value="{{ $jk->value }}" class="size-4 accent-primary"
                                   @checked(old('jenis_kelamin', $cavet->jenis_kelamin?->value) === $jk->value)>
                            {{ $jk->label() }}
                        </label>
                    @endforeach
                </div>
                @error('jenis_kelamin')
                    <p id="jenis_kelamin-galat" class="flex items-start gap-1.5 text-sm text-destructive">
                        <x-ikon nama="galat" class="size-4 mt-0.5" /><span>{{ $message }}</span>
                    </p>
                @enderror
            </fieldset>

            <x-field label="Kategori pemohon" name="kategori_id" wajib>
                <select id="kategori_id" name="kategori_id" data-cari class="{{ $kelasIsian('kategori_id') }} h-11 md:h-9" required
                        @if ($deskripsi('kategori_id')) aria-describedby="{{ $deskripsi('kategori_id') }}" aria-invalid="true" @endif>
                    <option value="">Pilih kategori</option>
                    @foreach ($kategori as $k)
                        <option value="{{ $k->id }}" @selected((string) old('kategori_id', $cavet->kategori_id) === (string) $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </select>
            </x-field>

            <x-field label="NRP atau NIP" name="nrp_nip" :nilai="$cavet->nrp_nip" maxlength="30" />
            <x-field label="Pekerjaan" name="pekerjaan" :nilai="$cavet->pekerjaan" maxlength="100" />

            <x-field label="Status pendaftar" name="status_pendaftar">
                <select id="status_pendaftar" name="status_pendaftar" data-cari class="{{ $kelasIsian('status_pendaftar') }} h-11 md:h-9"
                        @if ($deskripsi('status_pendaftar')) aria-describedby="{{ $deskripsi('status_pendaftar') }}" aria-invalid="true" @endif>
                    <option value="">Tidak diisi</option>
                    @foreach (App\Enums\StatusPendaftar::cases() as $sp)
                        <option value="{{ $sp->value }}" @selected(old('status_pendaftar', $cavet->status_pendaftar?->value) === $sp->value)>{{ $sp->label() }}</option>
                    @endforeach
                </select>
            </x-field>

        </div>
    </section>

    <section aria-labelledby="bagian-alamat" class="{{ $kelasBagian }}">
        <h2 id="bagian-alamat" class="text-base font-semibold">Alamat dan domisili</h2>
        <div class="mt-4 -mb-4 grid gap-x-4 md:grid-cols-2 [&>*]:mb-4">
            <div class="row-span-4 grid grid-rows-subgrid md:col-span-2">
                <x-field label="Alamat" name="alamat" wajib>
                    <textarea id="alamat" name="alamat" rows="3" maxlength="1000" required class="{{ $kelasIsian('alamat') }} py-2"
                              @if ($deskripsi('alamat')) aria-describedby="{{ $deskripsi('alamat') }}" aria-invalid="true" @endif>{{ old('alamat', $cavet->alamat) }}</textarea>
                </x-field>
            </div>
            <x-field label="Provinsi domisili" name="provinsi_id" wajib bantuan="Dipakai untuk sebaran provinsi, serta kode wilayah NPV dan nomor pendaftaran kategori Umum dan PNS.">
                <select id="provinsi_id" name="provinsi_id" data-cari class="{{ $kelasIsian('provinsi_id') }} h-11 md:h-9" required
                        aria-describedby="{{ $deskripsi('provinsi_id', true) }}" @error('provinsi_id') aria-invalid="true" @enderror>
                    <option value="">Pilih provinsi</option>
                    @foreach ($provinsi as $p)
                        <option value="{{ $p->id }}" @selected((string) old('provinsi_id', $cavet->provinsi_id) === (string) $p->id)>{{ $p->nama }}</option>
                    @endforeach
                </select>
            </x-field>
        </div>
    </section>

    <section aria-labelledby="bagian-perjuangan" class="{{ $kelasBagian }}">
        <h2 id="bagian-perjuangan" class="text-base font-semibold">Riwayat perjuangan</h2>
        <div class="mt-4">
            <x-field label="Riwayat perjuangan" name="riwayat_perjuangan" bantuan="Boleh dilengkapi nanti. Diperiksa saat berkas diteruskan ke TP-I.">
                <textarea id="riwayat_perjuangan" name="riwayat_perjuangan" rows="5" maxlength="5000" class="{{ $kelasIsian('riwayat_perjuangan') }} py-2"
                          aria-describedby="{{ $deskripsi('riwayat_perjuangan', true) }}" @error('riwayat_perjuangan') aria-invalid="true" @enderror>{{ old('riwayat_perjuangan', $cavet->riwayat_perjuangan) }}</textarea>
            </x-field>
        </div>
    </section>

    <section aria-labelledby="bagian-predikat" class="{{ $kelasBagian }}">
        <h2 id="bagian-predikat" class="text-base font-semibold">Predikat dan masa bakti</h2>
        <p class="mt-1 text-sm text-muted-foreground">Golongan dihitung otomatis dari predikat dan masa bakti (Pasal 4 Permenhan 10/2016).</p>
        <div class="mt-4 -mb-4 grid gap-x-4 md:grid-cols-2 [&>*]:mb-4">
            <x-field label="Predikat" name="jenis_veteran_id" wajib bantuan="Perdamaian hanya untuk kategori AD, AL, AU, Polri, atau PNS.">
                <select id="jenis_veteran_id" name="jenis_veteran_id" data-cari data-predikat class="{{ $kelasIsian('jenis_veteran_id') }} h-11 md:h-9" required
                        aria-describedby="{{ $deskripsi('jenis_veteran_id', true) }}" @error('jenis_veteran_id') aria-invalid="true" @enderror>
                    <option value="">Pilih predikat</option>
                    @foreach ($jenisVeteran as $j)
                        <option value="{{ $j->id }}" data-kode="{{ $j->kode }}" @selected($jenisDipilih === (string) $j->id)>{{ $j->nama }}</option>
                    @endforeach
                </select>
            </x-field>

            {{-- Tahun dan bulan berdampingan. Galat keduanya tampil di bawah pasangan isian. --}}
            <fieldset class="grid grid-rows-subgrid row-span-4 content-start"
                      @if ($errors->hasAny(['masa_bakti_tahun', 'masa_bakti_bulan'])) aria-describedby="masa_bakti-galat" @endif>
                <legend class="row-start-1 text-sm font-medium">Masa bakti <span class="font-normal text-muted-foreground" data-penanda-masa-bakti>{{ $anumertaDipilih ? '(tidak wajib untuk Anumerta)' : '(wajib)' }}</span></legend>
                <p class="row-start-2 mt-1 text-xs text-muted-foreground">Sesuai FV-2 dan FV-3. Bulan bernilai 0 sampai 11.</p>
                <div class="row-start-3 mt-1 grid grid-cols-2 gap-3">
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
                    <p id="masa_bakti-galat" class="row-start-4 mt-1 flex items-start gap-1.5 text-sm text-destructive">
                        <x-ikon nama="galat" class="size-4 mt-0.5" /><span>{{ $errors->first('masa_bakti_tahun') ?: $errors->first('masa_bakti_bulan') }}</span>
                    </p>
                @endif
            </fieldset>

            <div class="md:col-span-2">
                <p class="text-sm text-muted-foreground">Golongan: <span class="font-semibold text-foreground" data-pratinjau-golongan aria-live="polite">{{ $cavet->golongan?->nama ?? 'Dihitung setelah predikat dan masa bakti diisi' }}</span></p>
            </div>

            {{-- Cavet Anumerta (FR-025). Server menyembunyikannya bila predikat tersimpan bukan Anumerta, app.js menyesuaikan saat predikat diganti. --}}
            <div data-hanya-anumerta @if (! $anumertaDipilih) hidden @endif class="md:col-span-2 grid gap-x-4 md:grid-cols-2">
                <x-field label="Tanggal meninggal pejuang" name="tanggal_meninggal" type="date"
                         bantuan="Khusus Anumerta. Boleh dilengkapi nanti, diperiksa saat berkas diteruskan."
                         :nilai="$cavet->tanggal_meninggal?->format('Y-m-d')" :max="now()->format('Y-m-d')" />
                <p class="self-center text-sm text-muted-foreground">Data ahli waris diisi pada halaman detail cavet setelah data tersimpan.</p>
            </div>
        </div>
    </section>

    @unless ($cavet->exists)
        <p class="text-sm text-muted-foreground">Dokumen scan diunggah pada tab Dokumen setelah data tersimpan.</p>
    @endunless

    {{-- Tombol simpan melekat di bawah layar agar terjangkau pada form panjang. --}}
    <div class="sticky bottom-0 -mx-4 flex flex-wrap justify-end gap-3 border-t border-border bg-card px-4 py-3 md:-mx-6 md:px-6">
        <x-button varian="sekunder" :href="$urlBatal">Batal</x-button>
        <x-button type="submit" data-teks-proses="Menyimpan">{{ $labelSimpan }}</x-button>
    </div>
</form>
