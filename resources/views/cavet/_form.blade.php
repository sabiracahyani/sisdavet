{{--
    Form cavet untuk tambah dan ubah (FR-003, FR-004). Dibagi per bagian sesuai DESIGN.md bagian 6.
    Pilihan bertanda data-cari mendapat kotak pencarian (app.js). Tanpa JavaScript, select biasa tetap dipakai.
    Isian mengikuti A-02 dan FV-1. FV-2 diunggah sebagai dokumen. TODO validasi: Q-13
    Variabel: $cavet, $kategori, $provinsi, $golonganPerJenis, $aksi, $metode, $labelSimpan, $urlBatal.
--}}
@php
    $kelasIsian = fn (string $nama) => 'block w-full px-3 rounded-control border bg-surface text-base md:text-sm text-ink '
        .($errors->has($nama) ? 'border-danger' : 'border-line-strong');
    // aria-describedby untuk isian yang ditulis manual di slot x-field.
    $deskripsi = fn (string $nama, bool $adaBantuan = false) => trim(
        ($adaBantuan ? "{$nama}-bantuan " : '').($errors->has($nama) ? "{$nama}-galat" : '')
    );
    $kelasBagian = 'rounded-card border border-line bg-surface p-4 md:p-6';
@endphp

@if ($errors->any())
    <div role="alert" class="mb-6 rounded-card border border-danger bg-bahaya-latar p-4 text-sm text-bahaya-teks">
        <p class="flex items-center gap-2 font-semibold"><x-ikon nama="galat" class="size-4" /> Data belum tersimpan.</p>
        <p class="mt-1">Periksa {{ $errors->count() === 1 ? 'isian' : $errors->count().' isian' }} yang ditandai di bawah.</p>
    </div>
@endif

<form method="post" action="{{ $aksi }}" data-kirim-sekali novalidate class="space-y-6">
    @csrf
    @if ($metode !== 'POST')
        @method($metode)
    @endif

    <section aria-labelledby="bagian-pribadi" class="{{ $kelasBagian }}">
        <h2 id="bagian-pribadi" class="text-xl font-semibold">Data pribadi</h2>
        <div class="mt-4 -mb-4 grid gap-x-4 md:grid-cols-2 [&>*]:mb-4">
            <x-field label="NIK" name="nik" wajib bantuan="16 digit angka sesuai KTP." :nilai="$cavet->nik"
                     inputmode="numeric" maxlength="16" autocomplete="off" class="angka-tetap" />
            <x-field label="Nama lengkap" name="nama" wajib :nilai="$cavet->nama" maxlength="150" />
            <x-field label="Tempat lahir" name="tempat_lahir" wajib :nilai="$cavet->tempat_lahir" maxlength="100" />
            <x-field label="Tanggal lahir" name="tanggal_lahir" type="date" wajib
                     :nilai="$cavet->tanggal_lahir?->format('Y-m-d')" :max="now()->subDay()->format('Y-m-d')" />

            {{-- row-span-4 menyamai tinggi x-field di sebelahnya. --}}
            <fieldset class="row-span-4 space-y-1" @if ($errors->has('jenis_kelamin')) aria-describedby="jenis_kelamin-galat" @endif>
                <legend class="text-sm font-semibold">Jenis kelamin <span class="font-normal text-muted">(wajib)</span></legend>
                <div class="flex gap-6 pt-1">
                    @foreach (App\Enums\JenisKelamin::cases() as $jk)
                        <label class="inline-flex min-h-11 md:min-h-10 items-center gap-2 text-sm">
                            <input type="radio" name="jenis_kelamin" value="{{ $jk->value }}" class="size-4 accent-brand-900"
                                   @checked(old('jenis_kelamin', $cavet->jenis_kelamin?->value) === $jk->value)>
                            {{ $jk->label() }}
                        </label>
                    @endforeach
                </div>
                @error('jenis_kelamin')
                    <p id="jenis_kelamin-galat" class="flex items-start gap-1.5 text-sm text-bahaya-teks">
                        <x-ikon nama="galat" class="size-4 mt-0.5" /><span>{{ $message }}</span>
                    </p>
                @enderror
            </fieldset>

            <x-field label="Kategori pemohon" name="kategori_id" wajib>
                <select id="kategori_id" name="kategori_id" data-cari class="{{ $kelasIsian('kategori_id') }} h-11 md:h-10" required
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
                <select id="status_pendaftar" name="status_pendaftar" data-cari class="{{ $kelasIsian('status_pendaftar') }} h-11 md:h-10"
                        @if ($deskripsi('status_pendaftar')) aria-describedby="{{ $deskripsi('status_pendaftar') }}" aria-invalid="true" @endif>
                    <option value="">Tidak diisi</option>
                    @foreach (App\Enums\StatusPendaftar::cases() as $sp)
                        <option value="{{ $sp->value }}" @selected(old('status_pendaftar', $cavet->status_pendaftar?->value) === $sp->value)>{{ $sp->label() }}</option>
                    @endforeach
                </select>
            </x-field>

            {{-- Arti isian predikat belum pasti. TODO validasi: Q-13 --}}
            <x-field label="Predikat" name="predikat" :nilai="$cavet->predikat" maxlength="100" />
        </div>
    </section>

    <section aria-labelledby="bagian-alamat" class="{{ $kelasBagian }}">
        <h2 id="bagian-alamat" class="text-xl font-semibold">Alamat dan domisili</h2>
        <div class="mt-4 -mb-4 grid gap-x-4 md:grid-cols-2 [&>*]:mb-4">
            <div class="row-span-4 grid grid-rows-subgrid md:col-span-2">
                <x-field label="Alamat" name="alamat" wajib>
                    <textarea id="alamat" name="alamat" rows="3" maxlength="1000" required class="{{ $kelasIsian('alamat') }} py-2"
                              @if ($deskripsi('alamat')) aria-describedby="{{ $deskripsi('alamat') }}" aria-invalid="true" @endif>{{ old('alamat', $cavet->alamat) }}</textarea>
                </x-field>
            </div>
            <x-field label="Provinsi domisili" name="provinsi_id" wajib bantuan="Dipakai untuk sebaran provinsi dan awalan NPV kategori Umum.">
                <select id="provinsi_id" name="provinsi_id" data-cari class="{{ $kelasIsian('provinsi_id') }} h-11 md:h-10" required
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
        <h2 id="bagian-perjuangan" class="text-xl font-semibold">Riwayat perjuangan</h2>
        <div class="mt-4">
            <x-field label="Riwayat perjuangan" name="riwayat_perjuangan" bantuan="Boleh dilengkapi nanti. Diperiksa saat berkas diteruskan ke TP-I.">
                <textarea id="riwayat_perjuangan" name="riwayat_perjuangan" rows="5" maxlength="5000" class="{{ $kelasIsian('riwayat_perjuangan') }} py-2"
                          aria-describedby="{{ $deskripsi('riwayat_perjuangan', true) }}" @error('riwayat_perjuangan') aria-invalid="true" @enderror>{{ old('riwayat_perjuangan', $cavet->riwayat_perjuangan) }}</textarea>
            </x-field>
        </div>
    </section>

    <section aria-labelledby="bagian-golongan" class="{{ $kelasBagian }}">
        <h2 id="bagian-golongan" class="text-xl font-semibold">Usul golongan</h2>
        <div class="mt-4 md:w-1/2">
            {{-- Wajib sebelum Teruskan, boleh kosong saat draft. TODO validasi: Q-13 (FR-003) --}}
            <x-field label="Usul golongan" name="usul_golongan_id"
                     bantuan="Golongan akhir ditetapkan Admin Pusat dan boleh berbeda dari usulan. Wajib diisi sebelum berkas diteruskan.">
                <select id="usul_golongan_id" name="usul_golongan_id" data-cari class="{{ $kelasIsian('usul_golongan_id') }} h-11 md:h-10"
                        aria-describedby="{{ $deskripsi('usul_golongan_id', true) }}" @error('usul_golongan_id') aria-invalid="true" @enderror>
                    <option value="">Belum dipilih</option>
                    @foreach ($golonganPerJenis as $kodeJenis => $daftarGolongan)
                        <optgroup label="{{ $kodeJenis }}">
                            @foreach ($daftarGolongan as $g)
                                <option value="{{ $g->id }}" @selected((string) old('usul_golongan_id', $cavet->usul_golongan_id) === (string) $g->id)>{{ $g->nama }} ({{ $kodeJenis }})</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </x-field>
        </div>
    </section>

    @unless ($cavet->exists)
        <p class="text-sm text-muted">Dokumen scan diunggah pada tab Dokumen setelah data tersimpan.</p>
    @endunless

    {{-- Tombol simpan melekat di bawah layar agar terjangkau pada form panjang. --}}
    <div class="sticky bottom-0 -mx-4 flex flex-wrap justify-end gap-3 border-t border-line bg-surface px-4 py-3 md:-mx-6 md:px-6">
        <x-button varian="sekunder" :href="$urlBatal">Batal</x-button>
        <x-button type="submit" data-teks-proses="Menyimpan">{{ $labelSimpan }}</x-button>
    </div>
</form>
