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
        $daftarTab = ['data' => 'Data', 'dokumen' => 'Dokumen', 'riwayat' => 'Riwayat'];
        $dokumenPerJenis = $cavet->dokumen->keyBy('jenis_dokumen_id');
        $isi = fn ($nilai) => filled($nilai) ? $nilai : null;
    @endphp

    <x-page-header :judul="$cavet->nama" :keterangan="'NIK '.$cavet->nik.', '.$cavet->satuan->nama">
        <x-slot:remah>
            <a href="{{ route('cavet.index') }}" class="text-brand-900 hover:underline">Data cavet</a>
            <span aria-hidden="true">/</span> {{ $cavet->nama }}
        </x-slot:remah>
        <x-slot:lencana><x-status-badge :status="$cavet->status->kode" /></x-slot:lencana>
        @if ($bolehUbah || $bolehHapus)
            <x-slot:aksi>
                @if ($bolehUbah)
                    <x-button varian="sekunder" :href="route('cavet.edit', $cavet)">Ubah data</x-button>
                @endif
                @if ($bolehHapus)
                    <x-button varian="bahaya" data-buka-dialog="dialog-hapus">Hapus draft</x-button>
                @endif
            </x-slot:aksi>
        @endif
    </x-page-header>

    @if ($cavet->status->kode === App\Enums\KodeStatusCavet::DITOLAK)
        <div class="mb-6 rounded-card border border-danger bg-bahaya-latar p-4 text-sm text-bahaya-teks">
            <p class="font-semibold">Berkas ini ditolak dan tidak dapat diubah atau diajukan ulang.</p>
            @if ($catatanPenolakan)
                <p class="mt-1">Catatan penolakan: {{ $catatanPenolakan }}</p>
            @endif
            {{-- TODO validasi: Q-02 (BR-11) --}}
            <p class="mt-1">Pendaftaran baru dilakukan sebagai cavet baru dengan NIK yang sama.</p>
        </div>
    @endif

    <nav aria-label="Bagian detail cavet" class="mb-6 flex gap-1 border-b border-line">
        @foreach ($daftarTab as $kunci => $label)
            <a href="{{ route('cavet.show', [$cavet, 'tab' => $kunci]) }}"
               @if ($tab === $kunci) aria-current="page" @endif
               class="-mb-px inline-flex h-11 items-center border-b-2 px-4 text-sm font-semibold
                      {{ $tab === $kunci ? 'border-brand-900 text-brand-900' : 'border-transparent text-muted hover:text-ink hover:border-line-strong' }}">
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
                'Data pribadi' => [
                    'NIK' => $cavet->nik,
                    'Nama lengkap' => $cavet->nama,
                    'Tempat dan tanggal lahir' => $cavet->tempat_lahir.', '.$cavet->tanggal_lahir->translatedFormat('j F Y'),
                    'Jenis kelamin' => $cavet->jenis_kelamin->label(),
                    'Kategori pemohon' => $cavet->kategori->nama,
                    'NRP atau NIP' => $isi($cavet->nrp_nip),
                    'Pekerjaan' => $isi($cavet->pekerjaan),
                    'Status pendaftar' => $cavet->status_pendaftar?->label(),
                    'Predikat' => $isi($cavet->predikat),
                ],
                'Alamat dan domisili' => [
                    'Alamat' => $cavet->alamat,
                    'Provinsi domisili' => $cavet->provinsi->nama,
                ],
                'Pendaftaran' => [
                    'Satuan pendaftar' => $cavet->satuan->nama,
                    'Usul golongan' => $cavet->usulGolongan
                        ? $cavet->usulGolongan->nama.' ('.$cavet->usulGolongan->jenisVeteran->kode.')'
                        : null,
                    'Riwayat perjuangan' => $isi($cavet->riwayat_perjuangan),
                ],
            ];
        @endphp

        <div class="space-y-6">
            @foreach ($bagian as $judulBagian => $baris)
                <section aria-labelledby="bagian-{{ $loop->index }}" class="rounded-card border border-line bg-surface p-4 md:p-6">
                    <h2 id="bagian-{{ $loop->index }}" class="text-xl font-semibold">{{ $judulBagian }}</h2>
                    <dl class="mt-4 grid gap-x-6 gap-y-4 md:grid-cols-2">
                        @foreach ($baris as $label => $nilai)
                            <div @class(['md:col-span-2' => in_array($label, ['Alamat', 'Riwayat perjuangan'], true)])>
                                <dt class="text-sm text-muted">{{ $label }}</dt>
                                <dd @class(['mt-0.5 whitespace-pre-line', 'angka-tetap' => $label === 'NIK', 'text-muted' => $nilai === null])>{{ $nilai ?? 'Belum diisi' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endforeach
        </div>
    @endif

    @if ($tab === 'dokumen')
        <div class="space-y-6">
            @if ($bolehUnggah)
                @php
                    $kelasIsian = fn (string $nama) => 'block w-full rounded-control border bg-surface text-base md:text-sm text-ink '
                        .($errors->has($nama) ? 'border-danger' : 'border-line-strong');
                    $maksMb = config('sisdavet.dokumen_maks_kb') / 1024;
                @endphp
                <section aria-labelledby="judul-unggah" class="rounded-card border border-line bg-surface p-4 md:p-6">
                    <h2 id="judul-unggah" class="text-xl font-semibold">Unggah dokumen scan</h2>
                    <p class="mt-1 text-sm text-muted">
                        Dokumen scan adalah arsip digital dan bahan verifikasi. Berkas fisik tetap dikirim seperti biasa.
                    </p>

                    <form method="post" action="{{ route('cavet.dokumen.store', $cavet) }}" enctype="multipart/form-data"
                          data-kirim-sekali novalidate class="mt-4 grid items-start gap-4 md:grid-cols-[1fr_1fr_auto]">
                        @csrf
                        <x-field label="Jenis dokumen" name="jenis_dokumen_id" wajib>
                            <select id="jenis_dokumen_id" name="jenis_dokumen_id" required class="{{ $kelasIsian('jenis_dokumen_id') }} h-11 md:h-10 px-3"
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
                                   class="{{ $kelasIsian('berkas') }} p-2 file:mr-3 file:rounded-control file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-900"
                                   aria-describedby="berkas-bantuan @error('berkas') berkas-galat @enderror" @error('berkas') aria-invalid="true" @enderror>
                        </x-field>
                        <div class="md:pt-6">
                            <x-button type="submit" data-teks-proses="Mengunggah">Unggah dokumen</x-button>
                        </div>
                    </form>
                </section>
            @endif

            {{-- Daftar semua jenis dokumen cavet agar terlihat dokumen wajib yang belum ada. TODO validasi: Q-13 --}}
            <x-table keterangan="Dokumen cavet {{ $cavet->nama }}">
                <thead>
                    <tr>
                        <th scope="col">Jenis dokumen</th>
                        <th scope="col">Keterangan</th>
                        <th scope="col">Nama berkas</th>
                        <th scope="col">Ukuran</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($jenisDokumen as $jenis)
                        @php $dok = $dokumenPerJenis->get($jenis->id); @endphp
                        <tr>
                            <td class="font-semibold">{{ $jenis->nama }}</td>
                            <td class="whitespace-nowrap">
                                @if ($jenis->nama === App\Models\JenisDokumen::NAMA_FV7)
                                    Diunggah TP-I
                                @else
                                    {{ $jenis->wajib ? 'Wajib' : 'Tidak wajib' }}
                                @endif
                            </td>
                            <td class="break-all">{{ $dok?->nama_file ?? '' }}@unless ($dok)<span class="text-muted">Belum diunggah</span>@endunless</td>
                            <td class="whitespace-nowrap">{{ $dok?->ukuranTampil() }}</td>
                            <td class="whitespace-nowrap">
                                @if ($dok)
                                    <x-button varian="tautan" :href="route('cavet.dokumen.unduh', [$cavet, $dok])">
                                        Unduh<span class="sr-only"> {{ $jenis->nama }}</span>
                                    </x-button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </div>
    @endif

    @if ($tab === 'riwayat')
        <section aria-labelledby="judul-riwayat" class="rounded-card border border-line bg-surface p-4 md:p-6">
            <h2 id="judul-riwayat" class="text-xl font-semibold">Riwayat status</h2>
            <p class="mt-1 text-sm text-muted">Urut dari yang terbaru. Riwayat tidak dapat diubah atau dihapus.</p>

            <ol class="mt-4 divide-y divide-line">
                @foreach ($cavet->riwayatStatus as $riwayat)
                    <li class="py-4 first:pt-0 last:pb-0">
                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            @if ($riwayat->statusAsal)
                                <x-status-badge :status="$riwayat->statusAsal->kode" />
                                <span class="text-muted">menjadi</span>
                            @else
                                <span class="text-muted">Didaftarkan sebagai</span>
                            @endif
                            <x-status-badge :status="$riwayat->statusTujuan->kode" />
                        </div>
                        <p class="mt-1 text-sm">
                            {{ $riwayat->pengguna->nama }}, {{ $riwayat->pengguna->satuan->nama }}
                            <span class="text-muted">
                                <time datetime="{{ $riwayat->created_at->toIso8601String() }}">{{ $riwayat->created_at->translatedFormat('j F Y, H.i') }}</time>
                            </span>
                        </p>
                        @if ($riwayat->catatan)
                            <p class="mt-1 text-sm whitespace-pre-line">Catatan: {{ $riwayat->catatan }}</p>
                        @endif
                        @if ($riwayat->batas_perbaikan)
                            <p class="mt-1 text-sm">Batas perbaikan: {{ $riwayat->batas_perbaikan->translatedFormat('j F Y') }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if ($bolehHapus)
        <x-dialog id="dialog-hapus" judul="Hapus draft cavet">
            <p class="text-sm">Draft cavet <strong>{{ $cavet->nama }}</strong> (NIK <span class="angka-tetap">{{ $cavet->nik }}</span>) akan dihapus.</p>
            <p class="mt-2 text-sm text-muted">Draft yang dihapus tidak tampil lagi di daftar cavet dan tidak dapat dipulihkan lewat aplikasi.</p>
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
