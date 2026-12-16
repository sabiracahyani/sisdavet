{{--
    Detail cavet (FR-008): tab Data, Dokumen, Riwayat sesuai DESIGN.md layar detail.
    Tab berupa tautan ?tab= agar berjalan tanpa JavaScript dan bisa dibuka langsung dari alamat.
    Alasan TMS hanya untuk Admin Pusat, ditambahkan di Sprint 4 bersama penetapan.
--}}
<x-layouts.app :judul="$cavet->nama">
    @php
        $bolehUbah = auth()->user()->can('update', $cavet);
        $bolehHapus = auth()->user()->can('delete', $cavet);
        $bolehUnggah = auth()->user()->can('unggahDokumen', $cavet);
        $bolehVerifikasi = auth()->user()->can('verifikasi', $cavet);
        $daftarTab = ['data' => 'Data', 'dokumen' => 'Dokumen', 'riwayat' => 'Riwayat'];
        $dokumenPerJenis = $cavet->dokumen->keyBy('jenis_dokumen_id');
        $isi = fn ($nilai) => filled($nilai) ? $nilai : null;
    @endphp

    <x-page-header :judul="$cavet->nama" :keterangan="($cavet->nomor_pendaftaran ? 'Nomor '.$cavet->nomor_pendaftaran.', ' : '').'NIK '.$cavet->nik.', '.$cavet->satuan->nama">
        <x-slot:remah>
            <a href="{{ route('cavet.index') }}" class="text-primary hover:underline">Data cavet</a>
            <span aria-hidden="true">/</span> {{ $cavet->nama }}
        </x-slot:remah>
        <x-slot:lencana><x-status-tag :status="$cavet->status->kode" /></x-slot:lencana>
        @if ($bolehVerifikasi || $bolehUbah || $bolehHapus || auth()->user()->can('verifikasiAkhir', $cavet) || auth()->user()->can('tetapkan', $cavet))
            <x-slot:aksi>
                @if ($bolehVerifikasi)
                    <x-button :href="route('verifikasi.show', $cavet)">Buka verifikasi</x-button>
                @endif
                @can('verifikasiAkhir', $cavet)
                    <x-button :href="route('verifikasi-akhir.show', $cavet)">Buka verifikasi akhir</x-button>
                @endcan
                @can('tetapkan', $cavet)
                    <x-button :href="route('penetapan.show', $cavet)">Catat hasil sidang</x-button>
                @endcan
                @if ($bolehUbah)
                    <x-button varian="sekunder" :href="route('cavet.edit', $cavet)">Ubah data</x-button>
                @endif
                @if ($bolehHapus)
                    <x-button varian="bahaya" data-buka-dialog="dialog-hapus">Hapus draft</x-button>
                @endif
            </x-slot:aksi>
        @endif
    </x-page-header>

    @include('cavet._penolakan')
    @include('cavet._peringatan-nik')

    <nav aria-label="Bagian detail cavet" class="mb-6 flex gap-1 border-b border-border">
        @foreach ($daftarTab as $kunci => $label)
            <a href="{{ route('cavet.show', [$cavet, 'tab' => $kunci]) }}"
               @if ($tab === $kunci) aria-current="page" @endif
               class="-mb-px inline-flex h-11 items-center border-b-2 px-4 text-sm font-semibold
                      {{ $tab === $kunci ? 'border-primary text-primary' : 'border-transparent text-muted-foreground hover:text-foreground hover:border-input' }}">
                {{ $label }}
                @if ($kunci === 'dokumen')
                    <span class="ml-1.5 font-normal">({{ $cavet->dokumen->count() }})</span>
                @endif
            </a>
        @endforeach
    </nav>

    @if ($tab === 'data')
        @php
            $bagian = [
                'Pendaftaran' => [
                    'Nomor pendaftaran' => $cavet->nomor_pendaftaran,
                    'Tanggal pendaftaran' => $cavet->tanggal_pendaftaran?->translatedFormat('j F Y'),
                    'Satuan pendaftar' => $cavet->satuan->nama,
                ],
                'Data pribadi' => [
                    'NIK' => $cavet->nik,
                    'Nama lengkap' => $cavet->nama,
                    'Tempat dan tanggal lahir' => $cavet->tempat_lahir.', '.$cavet->tanggal_lahir->translatedFormat('j F Y'),
                    'Jenis kelamin' => $cavet->jenis_kelamin->label(),
                    'Kategori pemohon' => $cavet->kategori->nama,
                    'NRP atau NIP' => $isi($cavet->nrp_nip),
                    'Pekerjaan' => $isi($cavet->pekerjaan),
                    'Status pendaftar' => $cavet->status_pendaftar?->label(),
                ],
                'Alamat dan domisili' => [
                    'Alamat' => $cavet->alamat,
                    'Provinsi domisili' => $cavet->provinsi->nama,
                ],
                'Predikat dan perjuangan' => [
                    'Predikat' => $cavet->golongan?->jenisVeteran->nama,
                    'Masa bakti' => $cavet->masaBaktiTampil(),
                    'Golongan' => $cavet->golongan?->nama,
                    ...($cavet->anumerta() ? ['Tanggal meninggal pejuang' => $cavet->tanggal_meninggal?->translatedFormat('j F Y')] : []),
                    'Riwayat perjuangan' => $isi($cavet->riwayat_perjuangan),
                ],
            ];
        @endphp

        <div class="space-y-4">
            @foreach ($bagian as $judulBagian => $baris)
                <section aria-labelledby="bagian-{{ $loop->index }}" class="kartu p-4">
                    <h2 id="bagian-{{ $loop->index }}" class="text-base font-semibold">{{ $judulBagian }}</h2>
                    <dl class="mt-4 grid gap-x-6 gap-y-4 md:grid-cols-2">
                        @foreach ($baris as $label => $nilai)
                            <div @class(['md:col-span-2' => in_array($label, ['Alamat', 'Riwayat perjuangan'], true)])>
                                <dt class="text-sm text-muted-foreground">{{ $label }}</dt>
                                <dd @class(['mt-0.5 whitespace-pre-line', 'angka-tetap' => in_array($label, ['NIK', 'Nomor pendaftaran'], true), 'text-muted-foreground' => $nilai === null])>{{ $nilai ?? 'Belum diisi' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endforeach

            @if ($cavet->anumerta())
                @include('cavet._ahli-waris', ['bolehUbah' => $bolehUbah])
            @endif

            {{-- Hasil penetapan (FR-013). Alasan TMS hanya dimuat untuk Admin Pusat di CavetController. --}}
            @if ($cavet->penetapan)
                @php $penetapan = $cavet->penetapan; @endphp
                <section aria-labelledby="bagian-penetapan" class="kartu p-4">
                    <h2 id="bagian-penetapan" class="text-base font-semibold">Hasil penetapan</h2>
                    <dl class="mt-4 grid gap-x-6 gap-y-4 md:grid-cols-2">
                        <div>
                            <dt class="text-sm text-muted-foreground">Hasil</dt>
                            <dd class="mt-1"><x-status-tag :status="$cavet->status->kode" /></dd>
                        </div>
                        @if ($cavet->veteran)
                            <div>
                                <dt class="text-sm text-muted-foreground">NPV</dt>
                                <dd class="mt-0.5">
                                    <a href="{{ route('veteran.show', $cavet->veteran) }}" class="angka-tetap font-semibold text-primary hover:underline">{{ $cavet->veteran->npv_tampil }}</a>
                                </dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-sm text-muted-foreground">Tanggal sidang</dt>
                            <dd class="mt-0.5">{{ $penetapan->tanggal_sidang->translatedFormat('j F Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-muted-foreground">Nomor berita acara</dt>
                            <dd class="mt-0.5">{{ $penetapan->nomor_berita_acara }}</dd>
                        </div>
                        @can('lihatAlasanTms', App\Models\Cavet::class)
                            @if ($penetapan->hasil === App\Enums\HasilPenetapan::TMS)
                                <div class="md:col-span-2">
                                    <dt class="text-sm text-muted-foreground">Alasan TMS <span class="text-xs">(hanya terlihat oleh Admin Pusat)</span></dt>
                                    <dd class="mt-0.5 whitespace-pre-line">{{ $penetapan->alasan_tms }}</dd>
                                </div>
                            @endif
                        @endcan
                    </dl>
                </section>
            @endif
        </div>
    @endif

    @if ($tab === 'dokumen')
        <div class="space-y-4">
            @if ($bolehUnggah)
                @php
                    $kelasIsian = fn (string $nama) => 'block w-full rounded-md border bg-card text-sm text-foreground '
                        .($errors->has($nama) ? 'border-destructive' : 'border-input');
                    $maksMb = config('sisdavet.dokumen_maks_kb') / 1024;
                @endphp
                <section aria-labelledby="judul-unggah" class="kartu p-4">
                    <h2 id="judul-unggah" class="text-base font-semibold">Unggah dokumen scan</h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Dokumen scan adalah arsip digital dan bahan verifikasi. Berkas fisik tetap dikirim seperti biasa.
                    </p>

                    <form method="post" action="{{ route('cavet.dokumen.store', $cavet) }}" enctype="multipart/form-data"
                          data-kirim-sekali novalidate class="mt-4 grid gap-x-4 md:grid-cols-[1fr_1fr_auto] max-md:[&>*]:mb-4">
                        @csrf
                        <x-field label="Jenis dokumen" name="jenis_dokumen_id" wajib>
                            <select id="jenis_dokumen_id" name="jenis_dokumen_id" required class="{{ $kelasIsian('jenis_dokumen_id') }} h-11 md:h-9 px-3"
                                    @error('jenis_dokumen_id') aria-describedby="jenis_dokumen_id-galat" aria-invalid="true" @enderror>
                                <option value="">Pilih jenis dokumen</option>
                                @foreach ($jenisDokumen->where('nama', '!=', App\Models\JenisDokumen::NAMA_FV7) as $jenis)
                                    <option value="{{ $jenis->id }}" @selected((string) old('jenis_dokumen_id') === (string) $jenis->id)>
                                        {{ $jenis->nama }}{{ $jenis->wajib ? ' (wajib)' : '' }}{{ $dokumenPerJenis->has($jenis->id) ? ', sudah diunggah' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </x-field>
                        <x-field label="Berkas" name="berkas" wajib
                                 bantuan="PDF, JPG, atau PNG. Paling besar {{ $maksMb }} MB. Unggah ulang jenis yang sama menggantikan berkas sebelumnya.">
                            <input id="berkas" name="berkas" type="file" required
                                   accept="{{ collect(config('sisdavet.dokumen_tipe'))->map(fn ($t) => '.'.$t)->implode(',') }}"
                                   class="{{ $kelasIsian('berkas') }} p-2 file:mr-3 file:rounded-md file:border-0 file:bg-accent file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-primary"
                                   aria-describedby="berkas-bantuan @error('berkas') berkas-galat @enderror" @error('berkas') aria-invalid="true" @enderror>
                        </x-field>
                        {{-- Baris ketiga subgrid x-field adalah baris kotak isian. Kolom ditulis eksplisit karena item
                             dengan baris tetap ditempatkan lebih dulu dan akan mengambil kolom pertama. --}}
                        <div class="md:col-start-3 md:row-start-3 md:mt-1">
                            <x-button type="submit" data-teks-proses="Mengunggah">Unggah dokumen</x-button>
                        </div>
                    </form>
                </section>
            @endif

            @include('cavet._tabel-dokumen')
        </div>
    @endif

    @if ($tab === 'riwayat')
        <section aria-labelledby="judul-riwayat" class="kartu p-4">
            <h2 id="judul-riwayat" class="text-base font-semibold">Riwayat status</h2>
            <p class="mt-1 text-sm text-muted-foreground">Urut dari yang terbaru. Riwayat tidak dapat diubah atau dihapus.</p>

            <ol class="mt-4 divide-y divide-border">
                @foreach ($cavet->riwayatStatus as $riwayat)
                    <li class="py-4 first:pt-0 last:pb-0">
                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            @if ($riwayat->statusAsal)
                                <x-status-tag :status="$riwayat->statusAsal->kode" />
                                <span class="text-muted-foreground">menjadi</span>
                            @else
                                <span class="text-muted-foreground">Dibuat sebagai</span>
                            @endif
                            <x-status-tag :status="$riwayat->statusTujuan->kode" />
                        </div>
                        <p class="mt-1 text-sm">
                            {{ $riwayat->pengguna->nama }}, {{ $riwayat->pengguna->satuan->nama }}
                            <span class="text-muted-foreground">
                                <time datetime="{{ $riwayat->created_at->toIso8601String() }}">{{ $riwayat->created_at->translatedFormat('j F Y, H.i') }}</time>
                            </span>
                        </p>
                        @if ($riwayat->catatan)
                            <p class="mt-1 text-sm whitespace-pre-line">Catatan: {{ $riwayat->catatan }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if ($bolehHapus)
        <x-dialog id="dialog-hapus" judul="Hapus draft cavet">
            <p class="text-sm">Draft cavet <strong>{{ $cavet->nama }}</strong> (NIK <span class="angka-tetap">{{ $cavet->nik }}</span>) akan dihapus.</p>
            <p class="mt-2 text-sm text-muted-foreground">Draft yang dihapus tidak tampil lagi di daftar cavet dan tidak dapat dipulihkan lewat aplikasi.</p>
            <x-slot:kaki>
                <x-button varian="sekunder" data-tutup-dialog>Batal</x-button>
                <form method="post" action="{{ route('cavet.destroy', $cavet) }}" data-kirim-sekali>
                    @csrf
                    @method('DELETE')
                    <x-button varian="bahaya" type="submit" data-teks-proses="Menghapus">Hapus draft</x-button>
                </form>
            </x-slot:kaki>
        </x-dialog>
    @endif
</x-layouts.app>
