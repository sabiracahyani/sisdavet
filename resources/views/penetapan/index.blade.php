<x-layouts.app judul="Penetapan">
    <x-page-header judul="Penetapan" keterangan="Berkas yang sudah diverifikasi akhir dan menunggu pencatatan hasil sidang." />

    @include('cavet._daftar-antrean', [
        'ruteIndex' => 'penetapan.index',
        'ruteAksi' => 'penetapan.show',
        'labelAksi' => 'Catat hasil',
        'kosongJudul' => 'Tidak ada berkas yang menunggu penetapan.',
        'kosongKeterangan' => 'Berkas tampil di sini setelah verifikasi akhir selesai.',
    ])
</x-layouts.app>
