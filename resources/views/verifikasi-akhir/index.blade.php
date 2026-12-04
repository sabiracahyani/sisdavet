<x-layouts.app judul="Verifikasi akhir">
    <x-page-header judul="Verifikasi akhir" keterangan="Berkas yang diteruskan TP-I, diperiksa sebelum sidang penetapan." />

    @include('cavet._daftar-antrean', [
        'ruteIndex' => 'verifikasi-akhir.index',
        'ruteAksi' => 'verifikasi-akhir.show',
        'labelAksi' => 'Periksa',
        'kosongJudul' => 'Tidak ada berkas yang menunggu verifikasi akhir.',
        'kosongKeterangan' => 'Berkas tampil di sini setelah TP-I meneruskannya ke Pusat.',
    ])
</x-layouts.app>
