{{--
    Antrean verifikasi berkas (FR-009). TP-II: DRAFT di satuannya. TP-I: DIAJUKAN_KE_TP1 dari TP-II di bawahnya.
--}}
<x-layouts.app judul="Penelitian dan penyaringan (litring)">
    @php
        $tp1 = auth()->user()->punyaPeran(App\Enums\KodePeran::TP1);
    @endphp

    <x-page-header judul="Penelitian dan penyaringan (litring)"
                   :keterangan="$tp1
                       ? 'Cavet yang diajukan TP-II di bawah satuan Anda.'
                       : 'Cavet draft yang siap diperiksa.'" />

    @php
        $chip = $cari !== '' ? [['label' => 'Kata kunci: '.$cari, 'hapus' => request()->fullUrlWithoutQuery(['cari', 'page'])]] : [];
    @endphp
    <x-toolbar :action="route('verifikasi.index')" :cari="$cari" label-cari="Cari nama atau NIK" :chip="$chip" />

    @if ($cavet->isEmpty())
        <div class="kartu p-4">
            @if ($cari !== '')
                <p class="font-semibold">Tidak ada berkas di antrean yang cocok dengan "{{ $cari }}".</p>
                <p class="mt-1 text-sm text-muted-foreground">Periksa ejaan atau pilih Atur ulang untuk menampilkan seluruh antrean.</p>
            @elseif ($tp1)
                <p class="font-semibold">Tidak ada berkas yang menunggu verifikasi TP-I.</p>
                <p class="mt-1 text-sm text-muted-foreground">Berkas tampil di sini setelah TP-II di bawah satuan Anda meneruskannya.</p>
            @else
                <p class="font-semibold">Tidak ada berkas yang menunggu verifikasi.</p>
                <p class="mt-1 text-sm text-muted-foreground">Cavet berstatus draft di satuan Anda akan tampil di sini.</p>
            @endif
        </div>
    @else
        <x-table keterangan="Antrean verifikasi berkas, urut dari yang paling lama menunggu">
            <thead>
                <tr>
                    <th scope="col">Nama</th>
                    <th scope="col">NIK</th>
                    <th scope="col">Satuan</th>
                    <th scope="col">Status</th>
                    <th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($cavet as $baris)
                    <tr>
                        <td class="font-medium">{{ $baris->nama }}</td>
                        <td class="angka-tetap whitespace-nowrap">{{ $baris->nik }}</td>
                        <td>{{ $baris->satuan->nama }}</td>
                        <td><x-status-tag :status="$baris->status->kode" /></td>
                        <td class="whitespace-nowrap">
                            <x-button varian="tautan" :href="route('verifikasi.show', $baris)">
                                Verifikasi<span class="sr-only"> {{ $baris->nama }}</span>
                            </x-button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>

        {{ $cavet->links('pagination.sisdavet') }}
    @endif
</x-layouts.app>
