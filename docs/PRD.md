# PRD: Sistem Informasi Terpusat Data Veteran

| Atribut | Isi |
|---|---|
| Judul skripsi | Rancang Bangun Sistem Informasi Terpusat untuk Meningkatkan Konsistensi Data Veteran pada Kementerian Pertahanan RI |
| Penulis | Sabira Putri Cahyani (NIM 2310512048), Fakultas Ilmu Komputer, UPN "Veteran" Jakarta |
| Versi | 1.1 (draf untuk bimbingan) |
| Tanggal | 1 Desember 2026, diperbarui 5 Desember 2026 (lihat Catatan perubahan) |
| Status | Draf. Butir bertanda [Perlu Validasi Dosen] atau [Perlu Validasi Pusvet] belum diputuskan |
| Sumber kebenaran | Dokumen skenario use case (UC-01 sampai UC-15), diagram use case, ERD v3.3, hasil wawancara, proposal skripsi, catatan bimbingan, dan keterangan Pusvet serta dosen pembimbing |

Aturan dokumen ini:

1. Dokumen ini hanya memuat informasi dari sumber di atas. Tidak ada fitur atau aturan bisnis yang ditambahkan.
2. Hal yang belum diputuskan tidak diasumsikan secara diam-diam. Hal itu dicatat pada bagian Assumptions, Risks, dan Open Questions.
3. Penanda **[Perlu Validasi Dosen]** dan **[Perlu Validasi Pusvet]** menandai butir yang masih dapat berubah.
4. Istilah "cavet" berarti calon veteran. "NPV" berarti Nomor Pokok Veteran. "MS" berarti Memenuhi Syarat dan "TMS" berarti Tidak Memenuhi Syarat. "TP-II" dan "TP-I" adalah tingkat pelaksana pendaftaran di bawah Pusat. "Pusat" adalah Pusat Veteran (Pusvet) Kementerian Pertahanan.


Catatan perubahan:

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.1 | 5 Desember 2026 | Tambahan dari perbandingan dengan tampilan sistem informasi veteran Pusvet yang berjalan saat ini: filter serta ekspor CSV, Excel, dan cetak (PDF lewat browser) pada data veteran (FR-015), ringkasan jumlah pengajuan ahli waris (FR-019, FR-020), dan filter tahun penetapan pada dashboard (FR-016). Semuanya hanya membaca data. Tidak ada tabel, kolom, peran, status, atau transisi baru. **[Perlu Validasi Dosen]** |
| 1.1 | 5 Desember 2026 | Revisi tampilan atas permintaan penulis: tombol tampilkan kata sandi pada halaman masuk (FR-001), pilihan dengan pencarian pada form cavet (FR-003, FR-004), dan status hidup atau meninggal pada detail veteran ditulis sebagai rincian, bukan lencana (FR-015). Tidak mengubah aturan bisnis, data, atau alur. |
| 1.1 | 12 Desember 2026 | Hasil uji black box (BB-77): kriteria penerimaan FR-018 dilengkapi dengan aturan NIK ahli waris yang sudah ada di aplikasi, yaitu tidak boleh sama dengan NIK veteran dan tidak boleh ganda dalam satu pengajuan. Galat yang membuat aturan pertama terlewati saat menambah ahli waris sudah diperbaiki. Tidak ada tabel, kolom, status, atau alur baru. |
| 1.1 | 12 Desember 2026 | Tindak lanjut temuan uji black box T-02 dan T-03. FR-022: perbaikan setelah lewat batas ditutup, menegaskan aturan yang sudah tertulis di bagian 3.2 dan FR-019 (perbaikan dalam batas 14 hari kerja). FR-018: hasil pencarian veteran menandai veteran yang sudah memiliki pengajuan aktif atau disetujui (BR-21). Tidak ada tabel, kolom, status, atau transisi baru. |
| 1.1 | 12 Desember 2026 | Alat pengembang Theme Guide (`/theme-guide`) untuk mengubah token tampilan (warna, tipografi, jarak, sudut, bayangan) dengan pratinjau langsung, yang menulis ke `resources/css/app.css` dan `docs/DESIGN.md`. Alat ini di luar lingkup produk: bukan FR, tidak tercantum di menu, hanya terdaftar saat `APP_ENV=local` sehingga tidak ada di produksi, dan hanya untuk Admin Pusat. Tidak termasuk uji black box. Tidak ada tabel, kolom, peran, status, atau alur baru. |
| 1.1 | 14 Desember 2026 | Redesain tampilan atas permintaan penulis (rincian di DESIGN.md): font Inter, token warna bergaya shadcn, tanpa header bar (akun dan tombol Keluar pindah ke sidebar), tag status lima warna, toolbar daftar dengan jumlah baris dan chip filter di semua daftar, ringkasan dashboard satu baris yang bertaut ke data veteran tersaring. Halaman masuk mendapat kotak "Ingat saya" (FR-001) yang memakai kolom `pengguna.remember_token` yang sudah ada di Appendix B; cookie ingat tidak berlaku untuk akun nonaktif. Tidak ada tabel, kolom, peran, status, atau alur baru. |
---

# Product Overview

Sistem Informasi Terpusat Data Veteran adalah aplikasi web untuk mengelola data veteran Republik Indonesia pada satu basis data terpusat. Sistem mencatat seluruh alur dari pendaftaran calon veteran (cavet) sampai ditetapkan menjadi veteran (MS) dan menerima Nomor Pokok Veteran (NPV), serta alur pengajuan ahli waris ketika veteran meninggal dunia.

Sistem diakses tiga peran, yaitu Operator TP-II, Operator TP-I, dan Admin Pusat. Satu basis data dipakai bersama sehingga data di daerah dan di pusat selalu sama.

Ringkasan batas sistem:

| Di dalam sistem | Di luar sistem |
|---|---|
| Pendaftaran dan data cavet, unggah dokumen scan | Pemeriksaan awal (litring) oleh TP-II sebelum data diinput |
| Verifikasi berjenjang TP-II, TP-I, dan verifikasi akhir Pusat | Tanda tangan basah atasan pada berkas fisik |
| Pencatatan hasil sidang penetapan (MS atau TMS) | Pelaksanaan sidang penetapan |
| Pembuatan data veteran dan NPV otomatis | Penerbitan KEP Menhan dan distribusi |
| Pengajuan, verifikasi, dan penetapan ahli waris | Penerbitan keputusan Tundayatu dan pembayaran oleh Taspen |
| Dashboard statistik dan sebaran provinsi | Integrasi dengan sistem informasi lain |

Teknologi yang telah dipilih: Laravel (PHP) dengan basis data PostgreSQL di Neon. Aplikasi dijalankan secara lokal untuk keperluan skripsi.

# Background

Latar belakang berikut bersumber dari proposal skripsi dan hasil wawancara dengan petugas Direktorat Veteran.

1. **Kualitas dan konsistensi data.** Kualitas data menjadi fondasi layanan publik. Konsistensi adalah salah satu dimensi kritis kualitas data, yaitu nilai yang mewakili entitas yang sama harus seragam di semua sistem yang memakainya (proposal mengutip Wang dan Strong 1996).
2. **Kondisi sistem saat ini.** Menurut temuan awal penelitian, Direktorat Veteran Kementerian Pertahanan RI hanya memiliki sistem informasi di tingkat pusat. Cabang daerah belum memiliki akses ke sistem yang sama.
3. **Akar masalah.** Pembaruan data dari daerah ke pusat dilakukan secara manual lewat pengiriman surat. Perubahan data tidak segera tercermin di sistem pusat sehingga jumlah data di pusat berbeda dari data aktual di daerah.
4. **Temuan wawancara.**
   - Terdapat perbedaan jumlah dan ketidaksesuaian data antara pusat dan daerah.
   - Veteran yang meninggal sering tidak dilaporkan oleh ahli waris, sehingga data daerah tidak sama dengan pusat dan laporan ke pusat tidak akurat.
   - Pusat menerima laporan perubahan status (meninggal atau pindah domisili) dari kantor wilayah per triwulan dalam tahun anggaran. Tanpa laporan, pusat tidak dapat mengubah data.
   - Pada penyaringan administrasi calon veteran ditemukan pengajuan yang tidak sah, antara lain dari individu yang bukan veteran, pengajuan yang tidak memenuhi persyaratan, dan pemalsuan dokumen.
   - Ada kasus pengajuan yang sebelumnya sudah ditolak atau berstatus "unverified" lalu diajukan ulang.
   - Data veteran tersimpan di hardfile, Excel, dan database sehingga pencarian sulit.
   - Pekerjaan yang paling banyak menyita waktu adalah penginputan berkas calon veteran dari daerah yang lolos sidang penetapan (ditetapkan MS).
   - Perubahan data identitas veteran dilakukan oleh pejabat berwenang atas persetujuan disposisi, berdasarkan usulan dari kantor pembina veteran daerah.
5. **Dasar regulasi yang dirujuk proyek.** Undang-Undang Nomor 15 Tahun 2012 tentang Veteran RI, Peraturan Presiden Nomor 95 Tahun 2018 tentang SPBE, PP Nomor 67 Tahun 2014 (golongan veteran), dan Permenhan Nomor 10 Tahun 2016 tentang Tanda Kehormatan Veteran RI (disebut dalam wawancara).

Catatan: Bab 1 skripsi tetap menjadi acuan utama untuk teks latar belakang final. Bagian ini adalah ringkasan kebutuhan untuk pengembang.

# Problem Statement

Proses pendaftaran calon veteran dan pelaporan perubahan data veteran berjalan manual berbasis surat fisik dan berbagai media penyimpanan. Akibatnya:

- jumlah data veteran di pusat dan daerah tidak konsisten,
- riwayat verifikasi dan penolakan sulit ditelusuri sehingga pengajuan yang pernah ditolak dapat diajukan ulang tanpa terdeteksi,
- perubahan status veteran (misalnya meninggal dunia) terlambat tercatat,
- penginputan berkas calon veteran yang sudah ditetapkan MS memakan waktu petugas pusat.

Rumusan masalah penelitian (dari proposal): (1) bagaimana kondisi sistem pengelolaan data veteran yang berjalan saat ini terkait perbedaan data pusat dan daerah, dan (2) bagaimana merancang sistem informasi terpusat berbasis web untuk meningkatkan konsistensi dan akurasi data veteran antara daerah dan pusat. Catatan seminar proposal menyarankan rumusan masalah 1 dirumuskan ulang berdasarkan hasil. **[Perlu Validasi Dosen]**

# Objectives

1. Menyediakan satu basis data terpusat untuk data cavet dan data veteran yang dapat diakses TP-II, TP-I, dan Admin Pusat sesuai hak aksesnya.
2. Mendigitalkan alur pendaftaran cavet dari input oleh TP-II sampai penetapan MS atau TMS oleh Pusat, dengan verifikasi berjenjang dan riwayat status yang tercatat.
3. Menerbitkan NPV secara otomatis ketika cavet ditetapkan MS.
4. Menyediakan alur pengajuan ahli waris ketika veteran meninggal, secara berjenjang dari TP-II ke TP-I lalu ke Pusat.
5. Menyediakan dashboard statistik dan sebaran per provinsi menurut domisili veteran.
6. Menyelesaikan sistem yang dibangun dan diuji sebagai bagian dari skripsi sebelum batas pengumpulan.

# Success Criteria

| No | Kriteria | Cara pengukuran |
|---|---|---|
| SC-01 | Seluruh requirement berprioritas Must (bagian Functional Requirements) berfungsi sesuai kriteria penerimaan | Black box testing per use case, hasil didokumentasikan nyata tanpa rekayasa |
| SC-02 | Skenario ujung ke ujung cavet berjalan: input oleh TP-II, verifikasi TP-II, verifikasi TP-I, verifikasi akhir Pusat, penetapan MS, NPV terbit | Satu skenario pengujian lengkap dengan data uji |
| SC-03 | Skenario ujung ke ujung ahli waris berjalan: pengajuan TP-II, verifikasi TP-II, verifikasi TP-I, penetapan Pusat | Satu skenario pengujian lengkap |
| SC-04 | Pembatasan akses menurut peran dan hierarki satuan terbukti | Uji akses: TP-II tidak dapat melihat satuan lain, TP-I hanya satuan binaannya |
| SC-05 | Dashboard menampilkan statistik, peta sebaran provinsi, dan rincian per provinsi sesuai cakupan peran | Uji tampilan dengan data uji lintas provinsi |
| SC-06 | Seluruh perpindahan status tercatat pada riwayat (pelaku, waktu, catatan) | Pemeriksaan data riwayat setelah skenario SC-02 dan SC-03 |
| SC-07 | Sistem dan naskah Bab 1 sampai 5 selesai sebelum batas pendaftaran 14 Desember 2026, dengan naskah masuk pengecekan Turnitin lebih awal | Tonggak jadwal |
| SC-08 | Pengujian penerimaan pengguna (UAT) dilakukan sesuai kesepakatan dosen. Masukan dosen menyarankan UAT di pusat dan daerah (bila bisa di luar Jabodetabek) **[Perlu Validasi Dosen]** | Dokumen UAT |

Target kuantitatif kinerja (waktu respons, jumlah pengguna serentak) belum ditetapkan dan dicatat pada Open Questions.

# Scope

## In Scope

Seluruh fitur berikut berasal dari 15 use case yang telah disepakati sebagai model use case.

1. Autentikasi pengguna (UC-01).
2. Pengelolaan data cavet oleh TP-II: daftar, tambah, ubah, hapus (status DRAFT), dan ajukan (UC-02).
3. Unggah dokumen scan cavet (UC-03).
4. Melihat data cavet menurut hierarki satuan (UC-04).
5. Verifikasi berkas cavet berjenjang oleh TP-II dan TP-I, dengan pengembalian (UC-06) dan penolakan (UC-12) sebagai perluasan (UC-05).
6. Verifikasi akhir berkas cavet oleh Admin Pusat (UC-07).
7. Pencatatan hasil penetapan MS atau TMS, pembuatan data veteran, dan penerbitan NPV otomatis (UC-08).
8. Melihat data veteran hasil penetapan (UC-09).
9. Dashboard statistik dan sebaran provinsi (UC-10).
10. Pengelolaan akun operator oleh Admin Pusat (UC-11). Use case ini opsional **[Perlu Validasi Dosen]**.
11. Pengajuan ahli waris oleh TP-II, verifikasi berjenjang oleh TP-II dan TP-I dengan alur yang sama seperti cavet, dan penetapan oleh Admin Pusat (UC-13, UC-14, UC-15).
12. Penyimpanan dokumen scan sebagai arsip digital dan bahan verifikasi.
13. Penyimpanan riwayat status untuk setiap pendaftaran cavet dan pengajuan ahli waris.

## Out of Scope

1. Pemeriksaan awal (litring) oleh TP-II. Dilakukan di luar sistem sebelum data diinput.
2. Pelaksanaan sidang penetapan cavet dan sidang Pusat untuk ahli waris. Sistem hanya mencatat hasilnya.
3. Penerbitan KEP Menhan, distribusi, penerbitan keputusan Tundayatu, dan pembayaran tunjangan oleh Taspen.
4. Penyaluran tunjangan secara langsung (batasan masalah proposal).
5. Integrasi dengan sistem informasi lain di luar lingkungan Kementerian Pertahanan (batasan masalah proposal), termasuk penelusuran status kependudukan ke Dukcapil **[Perlu Validasi Dosen]**.
6. Pelaporan veteran pindah domisili **[Perlu Validasi Dosen]**.
7. Pendaftaran cavet oleh ahli waris untuk cavet yang meninggal sebelum terdaftar **[Perlu Validasi Dosen]**.
8. Pencabutan status veteran dan perubahan identitas veteran setelah penetapan (data veteran bersifat baca saja pada sistem ini).
9. Tanda tangan elektronik. Tanda tangan atasan tetap dilakukan basah pada berkas fisik. Sistem hanya mencatat checklist **[Perlu Validasi Pusvet]**.
10. Notifikasi (email, pesan) tidak ada dalam model use case. **[Perlu Validasi Dosen]**

# Stakeholders

| Pemangku kepentingan | Peran terhadap sistem | Kepentingan |
|---|---|---|
| Pusat Veteran (Pusvet), Kemhan | Pengguna (Admin Pusat) dan pemilik proses | Data nasional akurat dan terbaru, verifikasi akhir, penetapan, dan NPV |
| Kantor/satuan tingkat I (TP-I) | Pengguna (Operator TP-I) | Memverifikasi berkas dari TP-II dan meneruskan ke Pusat |
| Kantor/satuan tingkat II (TP-II) | Pengguna (Operator TP-II) | Menginput cavet dan ahli waris, memverifikasi awal, dan mengajukan |
| Pemohon (cavet) | Bukan pengguna sistem. Datanya diinput oleh TP-II | Pendaftaran menjadi veteran |
| Ahli waris veteran | Bukan pengguna sistem. Pengajuannya diinput oleh TP-II | Pengajuan hak ahli waris |
| Dosen pembimbing | Pemberi arahan akademik | Alur dari cavet sampai veteran dan alur ahli waris, serta mutu skripsi |
| Dosen penguji | Penilai skripsi | Kesesuaian metode, rancangan, dan pengujian |
| Pengembang (mahasiswa) | Perancang dan pembangun | Menyelesaikan sistem dan skripsi tepat waktu |

# User Roles

Sistem memiliki tiga peran. Tidak ada peran Kepala Pusat dan tidak ada sub-peran. Setiap pengguna memiliki satu peran dan terikat pada satu satuan. Akses data dibatasi menurut hierarki satuan.

## Operator TP-II

**Responsibilities**
- Menginput, mengubah, menghapus (hanya DRAFT), dan mengajukan data cavet beserta dokumen scan.
- Memverifikasi berkas cavet pada tingkatnya, lalu mengajukan ke TP-I, mengembalikan, atau menolak.
- Memperbaiki cavet yang dikembalikan dalam batas 14 hari kerja.
- Mengajukan pendaftaran ahli waris untuk veteran yang meninggal, mengunggah dokumennya, lalu memverifikasi pengajuan itu pada tingkatnya (teruskan ke TP-I, kembalikan, atau tolak).
- Melihat data cavet, data veteran, dan dashboard dalam cakupan satuannya.

**Permissions**
- UC-01, UC-02, UC-03, UC-04, UC-05 (beserta perluasan UC-06 dan UC-12), UC-09, UC-10, UC-13, UC-14.

**Limitations**
- Hanya melihat data satuannya sendiri.
- Hanya dapat mengubah cavet berstatus DRAFT atau DIKEMBALIKAN dan hanya dapat menghapus cavet berstatus DRAFT.
- Tidak dapat mengubah atau mengajukan ulang cavet berstatus DITOLAK. Pendaftaran baru dilakukan sebagai cavet baru **[Perlu Validasi Dosen]**.
- Melihat status TMS tetapi tidak melihat alasan TMS.
- Tidak dapat meneruskan ke Pusat, memverifikasi akhir, atau menetapkan hasil.

## Operator TP-I

**Responsibilities**
- Memverifikasi berkas cavet yang diajukan TP-II: meneruskan ke Pusat, mengembalikan ke TP-II dengan catatan tertulis dan batas 14 hari kerja, atau menolak.
- Mengunggah berita acara litring TP-I (FV-7) saat meneruskan berkas **[Perlu Validasi Pusvet]**.
- Memverifikasi pengajuan ahli waris dari TP-II: meneruskan ke Pusat, mengembalikan ke TP-II dengan catatan tertulis dan batas 14 hari kerja, atau menolak.
- Melihat data cavet, data veteran, dan dashboard dalam cakupan satuan binaannya.

**Permissions**
- UC-01, UC-04, UC-05 (beserta UC-06 dan UC-12), UC-09, UC-10, UC-14.

**Limitations**
- Hanya melihat data TP-II yang berada di bawahnya.
- Tidak dapat menginput atau mengubah data cavet.
- Melihat status TMS tetapi tidak melihat alasan TMS.
- Tidak dapat memverifikasi akhir, menetapkan hasil, atau menetapkan pengajuan ahli waris.

## Admin Pusat

**Responsibilities**
- Verifikasi akhir berkas cavet yang diteruskan TP-I.
- Mencatat hasil sidang penetapan (MS atau TMS) dan memilih golongan untuk cavet MS. Sistem membuat data veteran dan NPV.
- Memeriksa pengajuan ahli waris yang diteruskan TP-I dan mencatat hasil sidang Pusat (disetujui atau ditolak).
- Melihat seluruh data cavet, data veteran, dan dashboard seluruh Indonesia.
- Mengelola akun operator TP-II dan TP-I bila UC-11 dipertahankan **[Perlu Validasi Dosen]**.

**Permissions**
- UC-01, UC-04, UC-07, UC-08, UC-09, UC-10, UC-11, UC-15.

**Limitations**
- Tidak mengembalikan berkas. Berkas yang tidak memenuhi syarat diputuskan TMS pada UC-08.
- Alasan TMS hanya terlihat oleh Admin Pusat.
- Tidak menginput data cavet.

Matriks peran terhadap use case:

| Use case | TP-II | TP-I | Admin Pusat |
|---|---|---|---|
| UC-01 Login | Ya | Ya | Ya |
| UC-02 Kelola Data Cavet | Ya | - | - |
| UC-03 Upload Dokumen Cavet | Ya | - | - |
| UC-04 Lihat Data Cavet | Ya | Ya | Ya |
| UC-05 Verifikasi Berkas Cavet | Ya | Ya | - |
| UC-06 Kembalikan Berkas (extend UC-05) | Ya | Ya | - |
| UC-12 Tolak Berkas Cavet (extend UC-05) | Ya | Ya | - |
| UC-07 Verifikasi Akhir Berkas Cavet | - | - | Ya |
| UC-08 Kelola Hasil Penetapan | - | - | Ya |
| UC-09 Lihat Data Veteran Hasil Penetapan | Ya | Ya | Ya |
| UC-10 Lihat Dashboard | Ya | Ya | Ya |
| UC-11 Kelola Akun Operator | - | - | Ya |
| UC-13 Ajukan Pendaftaran Ahli Waris | Ya | - | - |
| UC-14 Verifikasi Pengajuan Ahli Waris | Ya | Ya | - |
| UC-15 Tetapkan Pengajuan Ahli Waris | - | - | Ya |

# Functional Requirements

Prioritas memakai skala MoSCoW: Must (wajib untuk skripsi), Should (penting, dikerjakan bila waktu cukup), Could (opsional). Setiap FR menyebut use case sumbernya.

### FR-001 Autentikasi pengguna
- **Sumber:** UC-01
- **Deskripsi:** Pengguna masuk memakai akun aktif, lalu diarahkan ke dashboard sesuai perannya.
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Akun aktif dengan kredensial benar berhasil masuk dan diarahkan ke dashboard sesuai peran.
  - Akun nonaktif atau kredensial salah ditolak dengan pesan yang jelas.
  - Halaman selain login tidak dapat diakses tanpa autentikasi.
  - Isian kata sandi memiliki tombol untuk menampilkan dan menyembunyikan isinya (versi 1.1).

### FR-002 Pembatasan akses menurut peran dan hierarki satuan
- **Sumber:** UC-04, UC-09, UC-10, dan kondisi awal semua use case
- **Deskripsi:** Setiap peran hanya dapat membuka fitur yang menjadi haknya. Cakupan data mengikuti hierarki satuan: TP-II melihat unitnya, TP-I melihat TP-II di bawahnya, Pusat melihat semua.
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Operator TP-II tidak dapat membuka data cavet atau veteran satuan lain.
  - Operator TP-I hanya melihat data TP-II yang berada di bawahnya. Percobaan membuka cavet di luar unit binaan ditolak (UC-05, alternatif 4.1).
  - Admin Pusat melihat data seluruh satuan.
  - Fitur di luar peran (misalnya verifikasi akhir oleh TP-I) tidak tersedia pada menu dan ditolak bila diakses langsung.

### FR-003 Pendaftaran data cavet
- **Sumber:** UC-02
- **Deskripsi:** TP-II mendaftarkan cavet melalui form berisi data pribadi, NIK, kategori pemohon (AD, AL, AU, Polri, atau Umum), alamat dan provinsi domisili, riwayat perjuangan, dan usul golongan. Usul golongan dipilih dari daftar golongan menurut jenis veteran (BR-27) dan wajib terisi sebelum Teruskan **[Perlu Validasi Pusvet]**. Isian mengikuti formulir FV-1 (termasuk NRP/NIP, pekerjaan, status pendaftar, dan predikat, semuanya boleh kosong). FV-2 diunggah sebagai dokumen dan tidak dimodelkan sebagai tabel. Arti isian predikat **[Perlu Validasi Pusvet]**.
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Penyimpanan ditolak dengan pesan isian belum lengkap bila isian wajib kosong atau format NIK salah.
  - NIK yang masih diproses atau sudah berstatus MS ditolak dengan menampilkan status pendaftaran yang sudah ada.
  - NIK yang pernah berstatus TMS dapat didaftarkan sebagai cavet baru dan riwayat TMS sebelumnya tetap tersimpan. NIK yang pernah berstatus DITOLAK juga diizinkan **[Perlu Validasi Dosen]**.
  - Data yang valid tersimpan dengan status DRAFT dan satu baris riwayat status tercatat.
  - Daftar cavet hanya menampilkan cavet milik unit aktor beserta statusnya.
  - Pilihan kategori pemohon, status pendaftar, provinsi domisili, dan usul golongan dapat dicari dengan mengetik sebagian teksnya. Nilai yang dikirim tetap id pilihan yang sama (versi 1.1).

### FR-004 Ubah data cavet
- **Sumber:** UC-02 (alternatif 5, 6, 8, 9)
- **Deskripsi:** TP-II mengubah cavet berstatus DRAFT atau DIKEMBALIKAN. Untuk cavet DIKEMBALIKAN, form menampilkan catatan pengembali dan batas waktu perbaikan 14 hari kerja.
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Form menampilkan data yang sudah ada.
  - Untuk status DIKEMBALIKAN tampil catatan dan sisa hari kerja sampai batas perbaikan.
  - Perbaikan yang diajukan mengubah status menjadi DIAJUKAN_KE_TP1 dan mencatat riwayat.
  - Cavet berstatus DITOLAK hanya tampil baca saja dengan catatan penolakan dan tidak dapat diubah atau diajukan ulang **[Perlu Validasi Dosen]**.

### FR-005 Hapus data cavet
- **Sumber:** UC-02 (alternatif 7)
- **Deskripsi:** TP-II menghapus cavet berstatus DRAFT setelah konfirmasi. **[Perlu Validasi Dosen]**
- **Prioritas:** Should
- **Kriteria penerimaan:**
  - Sistem meminta konfirmasi sebelum menghapus.
  - Cavet berstatus selain DRAFT tidak dapat dihapus.

### FR-006 Pengajuan cavet
- **Sumber:** UC-02 (alur utama 5), UC-05
- **Deskripsi:** Pengajuan ke TP-I terjadi lewat tombol Teruskan pada verifikasi TP-II (FR-009), bukan lewat tombol terpisah di form cavet. Sistem memeriksa kelengkapan isian dan dokumen wajib sebelum status berubah.
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Pengajuan ditolak dengan daftar dokumen yang belum ada bila dokumen wajib belum lengkap (daftar dokumen wajib **[Perlu Validasi Pusvet]**).
  - Pengajuan yang lengkap mengubah status menjadi DIAJUKAN_KE_TP1, mencatat riwayat, dan menampilkan pesan berhasil.

### FR-007 Unggah dokumen scan
- **Sumber:** UC-03
- **Deskripsi:** TP-II mengunggah hasil scan dokumen persyaratan cavet sebagai arsip digital dan bahan verifikasi. Dokumen scan tidak menggantikan dokumen fisik yang tetap dikirim. Berita acara litring TP-I (FV-7) juga diunggah sebagai dokumen **[Perlu Validasi Pusvet]**.
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Unggah hanya dapat dilakukan pada cavet berstatus DRAFT atau DIKEMBALIKAN.
  - Dokumen tersimpan dan tertaut pada cavet beserta jenis dokumennya.
  - Berkas hanya dapat dibuka oleh pengguna yang berhak melihat cavet tersebut.

### FR-008 Melihat data cavet
- **Sumber:** UC-04
- **Deskripsi:** Pengguna melihat daftar dan detail cavet, dokumen, dan riwayat status sesuai hak akses.
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Daftar dan detail hanya memuat cavet dalam cakupan hierarki aktor.
  - Detail menampilkan data cavet, dokumen, dan riwayat status.
  - Alasan TMS hanya tampil bagi Admin Pusat. TP-II dan TP-I hanya melihat status TMS.

### FR-009 Verifikasi berkas cavet berjenjang
- **Sumber:** UC-05
- **Deskripsi:** TP-II dan TP-I memeriksa kelengkapan dan kesesuaian administrasi berkas pada tingkatnya. Berkas fisik ditandatangani atasan pada setiap tingkat. Sistem mencatat checklist tanda tangan atasan **[Perlu Validasi Pusvet]** (bentuk bawaan berupa centang sesuai A-10, centang atau unggah scan belum diputuskan, lihat Q-15). TP-II meneruskan dengan status DIAJUKAN_KE_TP1. TP-I meneruskan dengan status DITERUSKAN_KE_PUSAT dan mengunggah FV-7 **[Perlu Validasi Pusvet]**.
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Daftar verifikasi TP-II menampilkan cavet berstatus DRAFT di bawah unitnya. Daftar TP-I menampilkan cavet berstatus DIAJUKAN_KE_TP1 di bawah unitnya.
  - Detail menampilkan data cavet dan dokumen scan.
  - Tombol Teruskan, Kembalikan, dan Tolak tersedia setelah checklist tanda tangan atasan terisi.
  - Verifikasi dicatat pada riwayat status beserta verifikator dan waktu.
  - Pesan berhasil diteruskan ditampilkan.

### FR-010 Pengembalian berkas untuk perbaikan administrasi
- **Sumber:** UC-06 (extend UC-05)
- **Deskripsi:** TP-II atau TP-I mengembalikan berkas yang kurang administrasinya. Pengembalian selalu disertai catatan tertulis dan batas perbaikan 14 hari kerja. TP-I mengembalikan ke TP-II, sedangkan TP-II mengembalikan ke pemohon **[Perlu Validasi Pusvet]**.
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Form menampilkan isian catatan dan batas waktu 14 hari kerja. Kirim ditolak bila catatan kosong.
  - Status menjadi DIKEMBALIKAN, catatan, pelaku, dan waktu tersimpan pada riwayat.
  - Cavet tampil pada daftar TP-II dengan status DIKEMBALIKAN beserta catatannya.

### FR-011 Penolakan berkas cavet
- **Sumber:** UC-12 (extend UC-05)
- **Deskripsi:** TP-II atau TP-I menolak berkas yang tetap tidak memenuhi syarat atau yang lewat batas perbaikan 14 hari kerja. Penolakan selalu disertai catatan tertulis. Apakah penolakan karena lewat batas dilakukan manual atau otomatis oleh sistem belum diputuskan **[Perlu Validasi Dosen]**.
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Form catatan penolakan wajib terisi.
  - Status menjadi DITOLAK, catatan, penolak, dan waktu tersimpan pada riwayat.
  - Cavet berstatus DITOLAK tampil pada daftar TP-II dengan catatannya dan tidak dapat diajukan ulang.
  - Cavet DIKEMBALIKAN yang lewat batas menampilkan penanda lewat batas waktu.

### FR-012 Verifikasi akhir berkas cavet
- **Sumber:** UC-07
- **Deskripsi:** Admin Pusat memeriksa berkas cavet yang diteruskan TP-I sebelum sidang penetapan. Pusat tidak mengembalikan berkas.
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Daftar menampilkan cavet berstatus DITERUSKAN_KE_PUSAT.
  - Setelah verifikasi akhir, status menjadi MENUNGGU_PENETAPAN dan riwayat tercatat.
  - Tidak ada fitur pengembalian berkas pada peran ini.

### FR-013 Pencatatan hasil penetapan
- **Sumber:** UC-08
- **Deskripsi:** Admin Pusat mencatat hasil sidang penetapan (MS atau TMS) untuk cavet berstatus MENUNGGU_PENETAPAN. Untuk MS, Admin memilih golongan sesuai jenis veteran (mengacu PP 67/2014). Untuk TMS, alasan dicatat dan hanya terlihat oleh Admin Pusat. Data sidang (tanggal, nomor berita acara), input batch, dan koreksi hasil belum diputuskan **[Perlu Validasi Dosen]**.
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Daftar menampilkan cavet berstatus MENUNGGU_PENETAPAN.
  - Pilihan hasil dan golongan divalidasi sebelum disimpan.
  - Hasil penetapan tersimpan beserta penetap dan tanggalnya.
  - Hasil MS mengubah status menjadi MS. Hasil TMS mengubah status menjadi TMS dan alasan tersimpan.
  - Setiap perubahan status tercatat pada riwayat.

### FR-014 Pembuatan data veteran dan NPV otomatis
- **Sumber:** UC-08 (langkah 4.4)
- **Deskripsi:** Saat cavet ditetapkan MS, sistem membuat data veteran dari cavet tersebut dan menerbitkan NPV otomatis. Dua digit awal NPV adalah kode kategori (AD 21, AL 22, AU 23, Polri 24) atau, untuk kategori Umum, kode wilayah dari provinsi domisili. Digit berikutnya adalah nomor urut. Golongan tidak memengaruhi NPV. Tabel kode wilayah dan aturan nomor urut menunggu validasi **[Perlu Validasi Pusvet]**.
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Setiap cavet MS memiliki tepat satu data veteran dan satu NPV.
  - NPV unik. Dua penetapan yang berjalan bersamaan tidak menghasilkan NPV ganda.
  - Awalan NPV sesuai kategori atau provinsi domisili untuk Umum.
  - NPV tidak berubah setelah terbit.

### FR-015 Melihat data veteran
- **Sumber:** UC-09
- **Deskripsi:** Pengguna melihat data veteran hasil penetapan MS dalam cakupan hierarkinya. Antarmuka bersifat baca saja. Pencarian dapat memakai NPV atau NIK (UC-13 langkah 1). Daftar dapat disaring menurut jenis veteran, provinsi domisili, dan status hidup atau meninggal, lalu diunduh sebagai berkas Excel atau CSV, atau dicetak dan disimpan sebagai PDF untuk rekap. Filter dan ekspor ditambahkan pada versi 1.1 mengikuti menu Cari Data Veteran pada sistem Pusvet yang berjalan **[Perlu Validasi Dosen]**.
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Daftar hanya memuat veteran dalam cakupan hierarki aktor.
  - Pencarian berdasarkan NPV atau NIK mengembalikan veteran yang sesuai.
  - Tidak ada fitur ubah atau hapus data veteran.
  - Detail veteran menampilkan status hidup atau meninggal sebagai rincian di bawah NPV, bersama golongan, jenis veteran, dan tanggal meninggal (versi 1.1).
  - Filter jenis veteran (diturunkan lewat golongan), provinsi domisili, dan status hidup atau meninggal dapat dipakai sendiri atau digabung dengan pencarian. Pilihan provinsi hanya memuat provinsi domisili veteran dalam cakupan aktor.
  - Unduh Excel (.xlsx), Unduh CSV, dan Cetak / PDF berisi baris yang sama dengan daftar pada filter yang aktif, tanpa batas halaman, dan tidak memuat veteran di luar cakupan aktor. NIK dan NPV tetap utuh saat dibuka di Excel.
  - PDF dibuat lewat dialog cetak browser (pilihan Simpan sebagai PDF) dari halaman cetak yang memuat cakupan, filter, waktu cetak, dan pencetak. Server tidak membuat berkas PDF sendiri.

### FR-016 Dashboard statistik dan sebaran provinsi
- **Sumber:** UC-10
- **Deskripsi:** Dashboard menampilkan ringkasan statistik cavet dan veteran. Pengelompokan menurut jenis veteran (PKRI, Trikora, Dwikora, Seroja, Perdamaian) dan sebaran provinsi dihitung dari domisili veteran saat ini, bukan lokasi pendaftaran. Veteran yang sudah meninggal tetap dihitung dan dapat difilter hidup atau meninggal. Cakupan mengikuti hierarki: Pusat melihat seluruh Indonesia, TP hanya wilayahnya. Masukan penguji menekankan dashboard dipetakan per provinsi dan tidak sekadar pajangan. Dosen pembimbing meminta peta wilayah: dashboard Pusat menampilkan peta seluruh Indonesia dengan rincian tiap provinsi, sedangkan dashboard TP-II dan TP-I menampilkan peta dan data veteran dalam cakupan satuannya saja. Peta per provinsi, tidak per kabupaten (A-03).
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Statistik dan sebaran provinsi sesuai cakupan peran.
  - Sebaran provinsi memakai domisili veteran.
  - Dashboard menampilkan peta Indonesia berwarna menurut jumlah veteran per provinsi.
  - Klik provinsi menampilkan rincian per jenis veteran dan filter hidup atau meninggal.
  - Pusat melihat seluruh provinsi. TP-II dan TP-I hanya melihat angka pada provinsi dalam cakupan satuannya.
  - Filter hidup atau meninggal tersedia dan veteran meninggal tetap tercatat dalam hitungan.
  - Angka dashboard sama dengan hasil hitung data pada basis data uji.
  - Filter tahun penetapan (versi 1.1) menyaring ubin, peta, tabel, dan rincian provinsi menurut tahun tanggal sidang penetapan MS. Pilihan tahun hanya tahun yang punya veteran dalam cakupan aktor, dan dapat digabung dengan filter hidup atau meninggal **[Perlu Validasi Dosen]**. Dasar tahun (tanggal sidang atau tanggal KEP) **[Perlu Validasi Pusvet]**.

### FR-017 Pengelolaan akun operator
- **Sumber:** UC-11
- **Deskripsi:** Admin Pusat membuat dan mengelola akun operator TP-II dan TP-I, menetapkan peran dan satuannya. **[Perlu Validasi Dosen]** (use case opsional). Bila dihapus, akun dibuat lewat seeder.
- **Prioritas:** Could
- **Kriteria penerimaan:**
  - Admin dapat membuat, mengubah, dan menonaktifkan akun, serta menetapkan peran dan satuan.
  - Akun nonaktif tidak dapat login.
  - Pengguna tidak dihapus permanen karena riwayat merujuk ke pengguna.

### FR-018 Pengajuan pendaftaran ahli waris
- **Sumber:** UC-13
- **Deskripsi:** TP-II mengajukan hak ahli waris dari veteran yang berstatus MS dan memiliki NPV. Data veteran diambil dari NPV. Form memuat data ahli waris (nama, NIK, hubungan dengan veteran) dan tanggal meninggal veteran, dengan daftar isian final **[Perlu Validasi Pusvet]**. Tanggal meninggal disimpan pada pengajuan (`pengajuan_ahli_waris.tanggal_meninggal`) dan ikut diverifikasi berjenjang. Data veteran belum berubah selama pengajuan diproses (keputusan D-5, 4 Desember 2026). Dokumen pengajuan diunggah (surat kematian, KK, KEP veteran, dokumen Tundayatu) **[Perlu Validasi Pusvet]**. Pengajuan diteruskan berjenjang dari TP-II ke TP-I lalu ke Pusat.
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Veteran dicari berdasarkan NPV atau NIK dalam cakupan satuan aktor.
  - Pada hasil pencarian, veteran yang sudah memiliki pengajuan aktif atau DISETUJUI ditandai dengan status pengajuannya dan tautan ke pengajuan itu, bukan tombol pilih. Veteran yang pengajuannya DITOLAK tetap dapat dipilih.
  - Pengajuan ditolak bila veteran sudah memiliki pengajuan ahli waris yang masih aktif.
  - Validasi isian wajib dan format NIK berjalan. Pengajuan tersimpan berstatus DRAFT dengan riwayat.
  - NIK ahli waris tidak boleh sama dengan NIK veteran, dan satu NIK hanya muncul sekali dalam satu pengajuan. Aturan ini berlaku saat pengajuan dibuat dan saat ahli waris ditambahkan pada pengajuan yang sudah ada.
  - Teruskan pada verifikasi TP-II (FR-019) memeriksa kelengkapan isian dan dokumen wajib, lalu mengubah status menjadi DIAJUKAN_KE_TP1.

### FR-019 Verifikasi pengajuan ahli waris
- **Sumber:** UC-14
- **Deskripsi:** Alur verifikasi pengajuan ahli waris sama dengan alur cavet (FR-009), hanya dokumen persyaratannya yang berbeda. TP-II dan TP-I masing-masing memeriksa pengajuan pada tingkatnya. Berkas fisik ditandatangani atasan di setiap tingkat dan sistem mencatat checklist tanda tangan atasan (bentuk bawaan centang, A-10). TP-II meneruskan ke TP-I. TP-I meneruskan ke Pusat. Keduanya dapat mengembalikan dengan catatan tertulis dan batas 14 hari kerja, atau menolak dengan catatan tertulis. Pengembalian dan penolakan berada di dalam UC-14 dan tidak dibuat sebagai use case terpisah **[Perlu Validasi Dosen]**.
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Daftar TP-II menampilkan pengajuan berstatus DRAFT di bawah unitnya. Daftar TP-I menampilkan pengajuan berstatus DIAJUKAN_KE_TP1 di bawah unitnya.
  - Tombol Teruskan, Kembalikan, dan Tolak tersedia setelah checklist tanda tangan atasan terisi.
  - Hasil TP-II berupa status DIAJUKAN_KE_TP1, DIKEMBALIKAN, atau DITOLAK. Hasil TP-I berupa DITERUSKAN_KE_PUSAT, DIKEMBALIKAN, atau DITOLAK. Pengembalian dan penolakan wajib memakai catatan.
  - Pengajuan DIKEMBALIKAN dapat diperbaiki TP-II dalam batas 14 hari kerja (FR-022) lalu diajukan kembali.
  - Setiap perubahan status dan hasil checklist tercatat pada riwayat dan data verifikasi.
  - Halaman verifikasi menampilkan ringkasan jumlah seluruh pengajuan dalam cakupan aktor: total, dalam proses, disetujui, dan ditolak (versi 1.1) **[Perlu Validasi Dosen]**.

### FR-020 Penetapan pengajuan ahli waris
- **Sumber:** UC-15
- **Deskripsi:** Admin Pusat memeriksa pengajuan yang diteruskan TP-I dan mencatat hasil sidang Pusat yang dilaksanakan di luar sistem. Pemeriksaan dan pencatatan hasil digabung dalam satu use case **[Perlu Validasi Dosen]**. Pusat tidak mengembalikan berkas.
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Daftar menampilkan pengajuan berstatus DITERUSKAN_KE_PUSAT.
  - Hasil DISETUJUI mengubah status menjadi DISETUJUI dan data ahli waris tercatat pada veteran.
  - Pada hasil DISETUJUI, sistem menyalin tanggal meninggal dari pengajuan ke `veteran.tanggal_meninggal` dan mengubah `veteran.hidup` menjadi meninggal, dalam satu transaksi bersama perubahan status dan riwayat (D-5). Hasil DITOLAK tidak mengubah data veteran. **[Perlu Validasi Pusvet]** (Q-19)
  - Hasil DITOLAK mengubah status menjadi DITOLAK.
  - Perubahan status tercatat pada riwayat.
  - Halaman penetapan menampilkan ringkasan jumlah seluruh pengajuan: total, dalam proses, disetujui, dan ditolak (versi 1.1) **[Perlu Validasi Dosen]**.

### FR-021 Riwayat status
- **Sumber:** UC-02, UC-05, UC-06, UC-12, UC-07, UC-08, UC-13, UC-14, UC-15
- **Deskripsi:** Setiap perubahan status cavet dan pengajuan ahli waris tercatat dengan status asal, status tujuan, pelaku, waktu, dan catatan bila ada.
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Setiap perpindahan status menghasilkan tepat satu baris riwayat.
  - Perubahan status dan penulisan riwayat terjadi bersamaan. Kegagalan salah satunya membatalkan keduanya.
  - Riwayat tidak dapat diubah atau dihapus melalui antarmuka.

### FR-022 Batas waktu perbaikan 14 hari kerja
- **Sumber:** UC-02 (alternatif 9), UC-05 (alternatif 3), UC-06, UC-12, UC-14
- **Deskripsi:** Setiap pengembalian cavet atau pengajuan ahli waris menetapkan batas perbaikan 14 hari kerja. Sistem menampilkan sisa hari kerja dan penanda lewat batas. Penolakan setelah lewat batas dilakukan manual oleh TP-II atau TP-I, atau otomatis oleh sistem **[Perlu Validasi Dosen]**.
- **Prioritas:** Must
- **Kriteria penerimaan:**
  - Tanggal batas tersimpan saat pengembalian.
  - Sisa hari kerja tampil pada cavet DIKEMBALIKAN.
  - Penanda lewat batas tampil setelah batas terlampaui.
  - Setelah batas terlampaui, cavet atau pengajuan DIKEMBALIKAN tidak dapat diubah, ditambah dokumennya, atau diajukan ulang oleh TP-II. Pada hari batas, perbaikan masih boleh.

### Matriks alur status

Status cavet: DRAFT, DIAJUKAN_KE_TP1, DIKEMBALIKAN, DITOLAK, DITERUSKAN_KE_PUSAT, MENUNGGU_PENETAPAN, MS, TMS.

| Dari | Ke | Oleh | Syarat | Use case |
|---|---|---|---|---|
| (baru) | DRAFT | Operator TP-II | Isian valid, NIK lolos pemeriksaan | UC-02 |
| DRAFT | DIAJUKAN_KE_TP1 | Operator TP-II | Isian dan dokumen wajib lengkap, checklist tanda tangan atasan TP-II terisi | UC-02, UC-05 |
| DRAFT | DIKEMBALIKAN | Operator TP-II | Catatan tertulis, batas 14 hari kerja **[Perlu Validasi Pusvet]** | UC-06 |
| DRAFT | DITOLAK | Operator TP-II | Catatan tertulis | UC-12 |
| DIAJUKAN_KE_TP1 | DITERUSKAN_KE_PUSAT | Operator TP-I | Checklist tanda tangan atasan TP-I terisi, FV-7 diunggah | UC-05 |
| DIAJUKAN_KE_TP1 | DIKEMBALIKAN | Operator TP-I | Catatan tertulis, batas 14 hari kerja | UC-06 |
| DIAJUKAN_KE_TP1 | DITOLAK | Operator TP-I | Catatan tertulis | UC-12 |
| DIKEMBALIKAN | DIAJUKAN_KE_TP1 | Operator TP-II | Perbaikan disimpan dalam batas waktu | UC-02 |
| DIKEMBALIKAN | DITOLAK | Operator TP-II atau TP-I | Lewat batas 14 hari kerja **[Perlu Validasi Dosen]** | UC-12 |
| DITERUSKAN_KE_PUSAT | MENUNGGU_PENETAPAN | Admin Pusat | Verifikasi akhir selesai | UC-07 |
| MENUNGGU_PENETAPAN | MS | Admin Pusat | Hasil sidang MS, golongan dipilih. Data veteran dan NPV dibuat | UC-08 |
| MENUNGGU_PENETAPAN | TMS | Admin Pusat | Hasil sidang TMS, alasan dicatat | UC-08 |

Status akhir yang tidak berubah lagi: DITOLAK, MS, TMS. Status veteran: hidup atau meninggal.

Status pengajuan ahli waris (daftar status final **[Perlu Validasi Dosen]**, alur verifikasi sama dengan cavet): DRAFT, DIAJUKAN_KE_TP1, DIKEMBALIKAN, DITERUSKAN_KE_PUSAT, DISETUJUI, DITOLAK.

| Dari | Ke | Oleh | Use case |
|---|---|---|---|
| (baru) | DRAFT | Operator TP-II | UC-13 |
| DRAFT | DIAJUKAN_KE_TP1 | Operator TP-II (checklist tanda tangan atasan TP-II terisi) | UC-14 |
| DRAFT | DIKEMBALIKAN | Operator TP-II | UC-14 |
| DRAFT | DITOLAK | Operator TP-II | UC-14 |
| DIAJUKAN_KE_TP1 | DITERUSKAN_KE_PUSAT | Operator TP-I (checklist tanda tangan atasan TP-I terisi) | UC-14 |
| DIAJUKAN_KE_TP1 | DIKEMBALIKAN | Operator TP-I | UC-14 |
| DIAJUKAN_KE_TP1 | DITOLAK | Operator TP-I | UC-14 |
| DIKEMBALIKAN | DIAJUKAN_KE_TP1 | Operator TP-II (perbaikan dalam batas 14 hari kerja) | UC-13 |
| DIKEMBALIKAN | DITOLAK | Operator TP-II atau TP-I (lewat batas 14 hari kerja **[Perlu Validasi Dosen]**) | UC-14 |
| DITERUSKAN_KE_PUSAT | DISETUJUI | Admin Pusat | UC-15 |
| DITERUSKAN_KE_PUSAT | DITOLAK | Admin Pusat | UC-15 |

# Non Functional Requirements

Target angka belum ditetapkan oleh Pusvet atau dosen. Kolom "Target" memakai penanda agar tidak dikarang.

## Security

| ID | Requirement |
|---|---|
| NFR-S1 | Seluruh akses melalui autentikasi. Kata sandi disimpan dalam bentuk hash. |
| NFR-S2 | Otorisasi berbasis peran dan hierarki satuan diterapkan di sisi server pada setiap fitur dan setiap data, bukan hanya dengan menyembunyikan menu. |
| NFR-S3 | Dokumen unggahan disimpan pada penyimpanan privat dan hanya dapat diakses lewat rute yang memeriksa hak akses pengguna. |
| NFR-S4 | Alasan TMS hanya dapat dibaca Admin Pusat pada tingkat server, bukan hanya pada tampilan. |
| NFR-S5 | Masukan pengguna divalidasi di sisi server (format NIK, jenis dan ukuran berkas, isian wajib). Perlindungan bawaan framework terhadap CSRF dan injeksi diaktifkan. |
| NFR-S6 | Akun nonaktif tidak dapat masuk. Registrasi mandiri tidak tersedia. |
| NFR-S7 | Data uji dan demo memakai data fiktif, bukan data veteran nyata. |

## Performance

| ID | Requirement |
|---|---|
| NFR-P1 | Daftar data memakai pagination. Relasi dimuat dengan eager loading untuk menghindari query berulang, karena basis data berada di layanan jarak jauh. |
| NFR-P2 | Kolom yang sering difilter (satuan, status, provinsi, NIK, NPV, kunci asing) diberi indeks. |
| NFR-P3 | Target waktu respons: [Target Perlu Disepakati]. |

## Scalability

| ID | Requirement |
|---|---|
| NFR-SC1 | Struktur data mendukung penambahan satuan, provinsi, jenis dokumen, dan golongan lewat data master tanpa mengubah kode. |
| NFR-SC2 | Tabel riwayat dirancang hanya bertambah (append-only) dan diindeks pada kunci induk dan waktu. |
| NFR-SC3 | Penyimpanan berkas dapat dialihkan ke penyimpanan lain lewat konfigurasi tanpa mengubah logika aplikasi. |
| NFR-SC4 | Target jumlah pengguna serentak dan volume data: [Target Perlu Disepakati]. |

## Availability

| ID | Requirement |
|---|---|
| NFR-A1 | Untuk keperluan skripsi, aplikasi dijalankan secara lokal dengan basis data Neon. Target ketersediaan produksi tidak ditetapkan. |
| NFR-A2 | Lingkungan hosting produksi dan strategi cadangan data: [Perlu Validasi Dosen]. |

## Accessibility

| ID | Requirement |
|---|---|
| NFR-AC1 | Antarmuka mengutamakan keterbacaan, konsistensi, dan kesederhanaan bagi operator pemerintahan. Kontras warna dan ukuran huruf memadai. |
| NFR-AC2 | Status ditampilkan dengan teks dan warna (tidak hanya warna). |
| NFR-AC3 | Pesan kesalahan jelas dan menyebut isian yang perlu diperbaiki. |
| NFR-AC4 | Dukungan perangkat (desktop saja atau juga seluler): [Perlu Validasi Dosen]. |

## Maintainability

| ID | Requirement |
|---|---|
| NFR-M1 | Mengikuti konvensi Laravel. Skema dikelola lewat migration dan data master lewat seeder. |
| NFR-M2 | Penamaan konsisten: nama tabel tunggal (snake_case), kolom dalam bahasa Indonesia, kode status memakai enum PHP. |
| NFR-M3 | Logika perpindahan status dan penerbitan NPV dikumpulkan pada satu kelas layanan per proses agar tidak tersebar di controller. |
| NFR-M4 | Dokumen PRD, skenario use case, ERD, dan panduan proyek disimpan di repositori. |

## Auditability

| ID | Requirement |
|---|---|
| NFR-AU1 | Setiap perubahan status cavet dan pengajuan ahli waris mencatat pelaku, waktu, status asal, status tujuan, dan catatan. |
| NFR-AU2 | Riwayat penolakan, pengembalian, dan TMS tetap tersimpan, termasuk bila NIK mendaftar ulang sebagai cavet baru. |
| NFR-AU3 | Pencatatan perubahan data biasa di luar status (log audit umum) belum diwajibkan. **[Perlu Validasi Dosen]** |

# Business Rules

Seluruh aturan diambil dari dokumen skenario use case dan keterangan Pusvet atau dosen. Tidak ada aturan baru.

| ID | Aturan | Sumber |
|---|---|---|
| BR-01 | Pemeriksaan awal (litring) TP-II dilakukan di luar sistem sebelum data diinput. | Pengantar, UC-02, UC-13 |
| BR-02 | TP-II dan TP-I masing-masing memverifikasi berkas cavet dan pengajuan ahli waris di sistem. Berkas fisik ditandatangani atasan di setiap tingkat. Sistem hanya mencatat checklist tanda tangan tersebut **[Perlu Validasi Pusvet]**. | Keterangan Pusvet, UC-05 |
| BR-03 | Berkas yang kurang administrasinya dikembalikan dengan catatan tertulis dan batas perbaikan 14 hari kerja. Berlaku di TP-II dan TP-I, untuk cavet maupun pengajuan ahli waris. | UC-06, UC-14 |
| BR-04 | Berkas yang tetap tidak sesuai atau melewati batas perbaikan menjadi DITOLAK. TP-II dan TP-I boleh menolak. Manual atau otomatis setelah lewat batas belum diputuskan **[Perlu Validasi Dosen]**. | UC-12 |
| BR-05 | Pusat tidak mengembalikan berkas. Berkas yang gugur di Pusat berstatus TMS. | UC-07, UC-08 |
| BR-06 | Alasan TMS hanya terlihat oleh Admin Pusat. TP-II dan TP-I melihat status TMS. | Pengantar, UC-08 |
| BR-07 | Alur cavet berakhir pada MS dan pemberian NPV otomatis. KEP Menhan, distribusi, dan pembayaran Taspen berada di luar sistem. | UC-08 |
| BR-08 | Akses data dibatasi menurut hierarki satuan: TP-II melihat unitnya, TP-I melihat TP-II di bawahnya, Pusat melihat semua. | UC-04, UC-09, UC-10 |
| BR-09 | Pendaftaran dengan NIK yang masih diproses atau sudah MS ditolak. NIK yang pernah TMS boleh mendaftar sebagai cavet baru dan riwayat TMS tetap tersimpan. NIK yang pernah DITOLAK juga diizinkan **[Perlu Validasi Dosen]**. | UC-02 |
| BR-10 | Penghapusan cavet hanya untuk status DRAFT **[Perlu Validasi Dosen]**. | UC-02 |
| BR-11 | Cavet berstatus DITOLAK tidak dapat diubah atau diajukan ulang. Pendaftaran baru dilakukan sebagai cavet baru **[Perlu Validasi Dosen]**. | UC-02 |
| BR-12 | Dokumen scan adalah arsip digital dan bahan verifikasi, tidak menggantikan dokumen fisik yang tetap dikirim. | UC-03 |
| BR-13 | Formulir pendaftaran mengikuti FV-1 dan FV-2. Berita acara litring TP-I adalah FV-7 **[Perlu Validasi Pusvet]**. | UC-02, UC-05 |
| BR-14 | Kategori pemohon: AD, AL, AU, Polri, atau Umum. | UC-02, UC-08 |
| BR-15 | NPV diterbitkan otomatis saat MS. Dua digit awal: AD 21, AL 22, AU 23, Polri 24, dan untuk Umum kode wilayah dari provinsi domisili. Lalu nomor urut. Golongan tidak memengaruhi NPV. | UC-08, keterangan Pusvet |
| BR-16 | TP-II mengusulkan golongan saat input cavet. Golongan veteran ditetapkan Admin Pusat saat penetapan MS dan boleh berbeda dari usulan. Golongan mengacu PP 67/2014. | UC-02, UC-08 |
| BR-17 | NPV adalah hasil akhir syarat lengkap yang diajukan lalu diinput sesuai ketentuan. KEP adalah pengantar pengesahan NPV yang telah ditentukan dalam aplikasi. Sidang adalah langkah memastikan syarat sesuai regulasi dan disepakati peserta sidang. | Keterangan Pusvet |
| BR-18 | Sebaran provinsi dihitung dari domisili veteran saat ini, bukan lokasi pendaftaran. Veteran meninggal tetap dihitung dengan filter hidup atau meninggal. | UC-10, keterangan Pusvet |
| BR-19 | Pengelompokan dashboard menurut jenis veteran: PKRI, Trikora, Dwikora, Seroja, Perdamaian. Jenis veteran dihitung dari golongan veteran (BR-27). | UC-10 |
| BR-27 | Jenis veteran dan golongan adalah dua hal berbeda. Menurut UU 15/2012 dan PP 67/2014, jenis veteran terdiri atas Pejuang Kemerdekaan RI (PKRI), Pembela Kemerdekaan RI (Trikora, Dwikora, Seroja, dan pembela lainnya), Perdamaian RI, dan Anumerta RI. Golongan A sampai E ditentukan menurut masa perjuangan atau masa bakti pada tiap jenis, sehingga satu golongan hanya berlaku pada satu jenis. Perdamaian dan Anumerta berada dalam satu golongan. Rincian masa per golongan tidak disimpan di sistem. | UC-02, UC-08, UC-10, UU 15/2012, PP 67/2014 |
| BR-20 | Data veteran bersifat baca saja pada sistem ini. Pencabutan status dan perubahan identitas setelah penetapan di luar scope. Satu pengecualian (D-5): status hidup dan tanggal meninggal diubah oleh sistem saat pengajuan ahli waris DISETUJUI, bukan disunting langsung oleh pengguna. | UC-09, UC-15 |
| BR-21 | Pengajuan ahli waris hanya untuk veteran berstatus MS dengan NPV. Satu veteran tidak boleh memiliki dua pengajuan aktif. | UC-13 |
| BR-22 | Pengajuan ahli waris diverifikasi berjenjang TP-II, TP-I, lalu Pusat dengan alur yang sama seperti cavet. Dokumen persyaratan yang berbeda. TP-II dan TP-I boleh mengembalikan dan menolak. Pusat tidak mengembalikan berkas. Hasil sidang Pusat dicatat sebagai DISETUJUI atau DITOLAK. | UC-13, UC-14, UC-15 |
| BR-23 | Penerbitan keputusan Tundayatu dan pembayaran oleh Taspen berada di luar sistem. Tundayatu adalah tunjangan janda, duda, atau yatim piatu, bukan dokumen. | UC-15, keterangan Pusvet |
| BR-24 | Peran hanya tiga: Operator TP-II, Operator TP-I, dan Admin Pusat. Tidak ada Kepala Pusat dan sub-peran. | Keputusan proyek |
| BR-25 | Cakupan data (scope A): data veteran yang sudah ditetapkan disimpan di sistem. | UC-09, keputusan proyek |
| BR-26 | Setiap perubahan status dicatat pada riwayat dengan pelaku dan waktu. | UC-02 dan seterusnya |

# Workflow

## W-01 Login
1. Pengguna membuka halaman login dan memasukkan kredensial.
2. Sistem memeriksa akun aktif lalu mengarahkan ke dashboard sesuai peran.

## W-02 Pendaftaran cavet sampai penetapan (alur utama)

```
[Di luar sistem] Litring TP-II
        |
        v
TP-II input cavet + unggah dokumen --> status DRAFT
        |
        v
TP-II verifikasi berkas (checklist tanda tangan atasan TP-II)
   |-- Kembalikan/Tolak (lihat W-03, W-04)
   v
Ajukan --> status DIAJUKAN_KE_TP1
        |
        v
TP-I verifikasi (checklist tanda tangan atasan TP-I, unggah FV-7)
   |-- Kembalikan/Tolak (lihat W-03, W-04)
   v
Teruskan --> status DITERUSKAN_KE_PUSAT
        |
        v
Admin Pusat verifikasi akhir --> status MENUNGGU_PENETAPAN
        |
        v
[Di luar sistem] Sidang penetapan
        |
        v
Admin Pusat catat hasil sidang
   |-- MS: pilih golongan --> data veteran dibuat, NPV terbit --> status MS
   |-- TMS: alasan dicatat (hanya terlihat Admin Pusat) --> status TMS
```

Alur cavet berakhir pada MS dan NPV, atau pada TMS. KEP Menhan, distribusi, dan Taspen berada di luar sistem.

## W-03 Pengembalian dan perbaikan
1. TP-II atau TP-I menemukan kekurangan administrasi dan menekan Kembalikan.
2. Sistem menampilkan form catatan dan batas 14 hari kerja. Verifikator mengisi catatan lalu menekan Kirim.
3. Sistem memvalidasi catatan, mengubah status menjadi DIKEMBALIKAN, dan mencatat riwayat.
4. TP-II melihat cavet DIKEMBALIKAN beserta catatan dan sisa hari kerja, memperbaiki data atau dokumen, lalu mengajukan ulang (DIAJUKAN_KE_TP1).
5. Bila batas 14 hari kerja terlampaui, sistem menampilkan penanda lewat batas dan cavet dapat ditolak (W-04).

## W-04 Penolakan
1. TP-II atau TP-I menekan Tolak karena berkas tetap tidak sesuai, atau karena lewat batas perbaikan.
2. Verifikator mengisi catatan penolakan lalu Kirim.
3. Status menjadi DITOLAK dengan catatan dan riwayat tersimpan.
4. Cavet DITOLAK tidak dapat diubah atau diajukan ulang. Pendaftaran baru dilakukan sebagai cavet baru dengan NIK yang sama **[Perlu Validasi Dosen]**.

## W-05 Pendaftaran ulang
1. NIK masih diproses atau sudah MS: pendaftaran ditolak, status yang ada ditampilkan.
2. NIK pernah TMS: boleh didaftarkan sebagai cavet baru, riwayat TMS tetap tersimpan.
3. NIK pernah DITOLAK: diizinkan sebagai cavet baru **[Perlu Validasi Dosen]**.

## W-06 Pengajuan ahli waris

```
Veteran meninggal (status MS, ber-NPV)
        |
Ahli waris datang ke TP-II membawa berkas
[Di luar sistem] Litring TP-II
        |
        v
TP-II cari veteran (NPV atau NIK) --> Ajukan Ahli Waris
TP-II isi data ahli waris + tanggal meninggal, unggah dokumen --> DRAFT
        |
        v
TP-II verifikasi (checklist tanda tangan atasan TP-II)
   |-- Kembalikan (catatan tertulis, 14 hari kerja) --> DIKEMBALIKAN
   |-- Tolak (catatan tertulis) --> DITOLAK
   v
Teruskan --> DIAJUKAN_KE_TP1
        |
        v
TP-I verifikasi (checklist tanda tangan atasan TP-I)
   |-- Kembalikan (catatan tertulis, 14 hari kerja) --> DIKEMBALIKAN
   |-- Tolak (catatan tertulis) --> DITOLAK
   v
Teruskan --> DITERUSKAN_KE_PUSAT
        |
        v
[Di luar sistem] Sidang Pusat
        |
        v
Admin Pusat catat hasil
   |-- DISETUJUI: data ahli waris tercatat pada veteran,
   |              tanggal meninggal disalin ke veteran, status veteran menjadi meninggal
   |-- DITOLAK: data veteran tidak berubah
```

Penerbitan keputusan Tundayatu dan pembayaran oleh Taspen berada di luar sistem.

## W-07 Dashboard
1. Pengguna membuka dashboard.
2. Sistem menampilkan statistik sesuai cakupan hierarki: Pusat seluruh Indonesia, TP wilayahnya.
3. Sebaran provinsi memakai domisili veteran, dengan filter hidup atau meninggal.

# Data Requirements

Detail skema ada pada Appendix B (ERD v3.3). Kebutuhan informasi per kelompok data:

| Kelompok | Informasi yang harus disimpan |
|---|---|
| Autentikasi dan otorisasi | Identitas pengguna, nama pengguna, kata sandi (hash), status aktif, satu peran, satu satuan |
| Organisasi | Satuan berhierarki (Pusat, TP-I, TP-II) dan provinsi yang dicakup |
| Cavet | Data pribadi, NIK, kategori pemohon, alamat, provinsi domisili, riwayat perjuangan, usul golongan (jenis veteran mengikuti golongan), satuan pendaftar, status saat ini |
| Dokumen | Jenis dokumen, nama dan lokasi berkas, tipe, ukuran, tautan ke cavet atau pengajuan |
| Riwayat status | Status asal dan tujuan, pelaku, waktu, catatan, batas perbaikan (untuk pengembalian) |
| Verifikasi | Tingkat verifikasi, verifikator, status checklist tanda tangan atasan, waktu. Untuk cavet dan pengajuan ahli waris |
| Penetapan | Hasil (MS atau TMS), penetap, tanggal sidang, nomor berita acara, alasan TMS |
| Veteran | Tautan ke cavet asal, NPV unik, golongan (jenis veteran mengikuti golongan), status hidup atau meninggal, tanggal meninggal |
| Penomoran NPV | Awalan dan nomor urut terakhir |
| Ahli waris | Data pengajuan, status, catatan, data ahli waris (NIK, nama, tanggal lahir, alamat), hubungan dengan veteran, dokumen, dan riwayat status |
| Data master | Peran, satuan, provinsi (kode NPV), kategori (awalan NPV), jenis veteran, golongan, jenis dokumen, hubungan keluarga, status cavet, status pengajuan |

Prinsip data:
1. Data diri hanya disimpan di cavet. Veteran tidak menyalin data diri.
2. Satu orang dapat memiliki beberapa pendaftaran cavet (karena TMS boleh daftar ulang). NIK tidak unik pada tabel cavet. Pendaftaran aktif dengan NIK yang sama dicegah oleh aturan aplikasi dan indeks khusus.
3. Cavet hanya dihapus (soft delete) pada status DRAFT. Tabel riwayat, penetapan, veteran, dan ahli waris tidak dihapus.
4. Berkas fisik disimpan di penyimpanan berkas, basis data hanya menyimpan metadata dan lokasi.

# Assumptions

Asumsi berikut dipakai untuk membangun ERD v3.2 karena jawaban resminya belum ada. Semuanya dapat berubah.

| ID | Asumsi | Status |
|---|---|---|
| A-01 | Satu orang dapat memiliki beberapa baris cavet. NIK tidak unik. | [Perlu Validasi Dosen] |
| A-02 | Isian cavet hanya data diri dasar (nama, NIK, tempat dan tanggal lahir, jenis kelamin, alamat). Daftar resmi dari FV-1 dan FV-2 dapat menambah kolom. | [Perlu Validasi Pusvet] |
| A-03 | Domisili hanya sampai tingkat provinsi untuk dashboard dan kode NPV. Alamat lengkap disimpan sebagai teks. | [Perlu Validasi Pusvet] |
| A-04 | Nomor urut NPV berjalan per awalan dua digit, bukan global. | [Perlu Validasi Pusvet] |
| A-05 | Satu sidang hanya mencatat tanggal dan nomor berita acara di data penetapan, tanpa tabel sidang terpisah. | [Perlu Validasi Dosen] |
| A-06 | Satu veteran dapat memiliki beberapa pengajuan ahli waris sepanjang tidak ada yang masih aktif. Satu pengajuan dapat memuat beberapa ahli waris. | [Perlu Validasi Pusvet] |
| A-07 | Riwayat status per proses sudah cukup sebagai audit. Tidak ada log audit umum. | [Perlu Validasi Dosen] |
| A-08 | Tidak ada notifikasi. | [Perlu Validasi Dosen] |
| A-09 | FV-7 hanya berupa berkas unggahan, tidak dibuat oleh sistem. | [Perlu Validasi Pusvet] |
| A-10 | Checklist tanda tangan atasan berupa centang. | [Perlu Validasi Pusvet] |
| A-11 | Pengembalian oleh TP-II berarti dikembalikan ke pemohon dengan status DIKEMBALIKAN dan batas 14 hari kerja. | [Perlu Validasi Pusvet] |
| A-12 | TP-I membawahi TP-II. Satu TP-II berinduk ke satu TP-I. Satuan Pusat tidak terikat satu provinsi. | [Perlu Validasi Pusvet] |
| A-13 | Akun operator dibuat Admin Pusat lewat UC-11 atau lewat seeder. Reset kata sandi mandiri tidak tersedia. | [Perlu Validasi Dosen] |
| A-14 | Berkas disimpan pada penyimpanan lokal privat. Batas ukuran dan tipe file ditetapkan pengembang: PDF, JPG, atau PNG, paling besar 4 MB per berkas (menyesuaikan batas kiriman Vercel sekitar 4,5 MB). | [Perlu Validasi Dosen] |

# Constraints

1. **Waktu.** Naskah Bab 1 sampai 5 dan sistem yang sudah dibangun dan diuji harus didaftarkan paling lambat 14 Desember 2026. Pengecekan Turnitin memakan waktu hingga 5x24 jam, sehingga naskah harus masuk Turnitin sekitar 6 sampai 7 Desember 2026.
2. **Cakupan.** Skala skripsi S1 Sistem Informasi dengan satu pengembang. Prioritas pada penyelesaian, bukan kesempurnaan.
3. **Teknologi.** Laravel (PHP) dan PostgreSQL di Neon. Untuk migrasi dipakai koneksi langsung (non-pooled) dengan `sslmode=require` dan ekstensi `pdo_pgsql`. Aplikasi berjalan lokal.
4. **Batas proposal.** Berbasis web, tidak membahas integrasi dengan sistem di luar Kementerian Pertahanan, tidak membahas penyaluran tunjangan, dashboard hanya sebagai alat bantu keputusan.
5. **Metode pengembangan.** Proposal menyebut Waterfall dan analisis PIECES, tetapi penguji menyarankan metode yang lebih fleksibel. Pengerjaan memakai pendekatan RAD **[Perlu Validasi Dosen]**.
6. **Proses di luar sistem.** Litring, sidang, KEP, distribusi, dan pembayaran tidak boleh dimodelkan sebagai fitur.
7. **Data.** Data uji bersifat fiktif.
8. **Pengujian.** Hasil pengujian harus nyata. Black box testing per use case, dan UAT terbatas sesuai kesepakatan dosen.
9. **Permintaan akhir dosen pembimbing.** Alur pendaftaran dari cavet menjadi veteran dan alur pengajuan ahli waris ketika veteran meninggal.

# Risks

| ID | Risiko | Dampak | Mitigasi |
|---|---|---|---|
| R-01 | Jadwal sangat ketat. Implementasi belum dimulai sementara batas pendaftaran 14 Desember 2026 | Sistem atau naskah tidak selesai | Bangun berurutan per sprint, potong fitur non-esensial (UC-11, FR-005), tetapkan tenggat internal untuk Turnitin |
| R-02 | Banyak butir [Perlu Validasi] belum diputuskan | Rancangan berubah di tengah pengerjaan | Kerjakan lebih dulu bagian yang pasti, beri nilai bawaan dan tandai, kumpulkan pertanyaan ke dosen dan Pusvet dalam satu sesi |
| R-03 | Usul golongan dan jenis veteran. Sudah diputuskan dan dimasukkan ke ERD v3.2 (Q-22, Q-23) | Rincian golongan Pembela lainnya dan Anumerta belum divalidasi | Seeder memuat lima jenis pada dashboard. Validasi ke Pusvet |
| R-04 | Latensi basis data jarak jauh (Neon) | Halaman lambat | Eager loading, indeks, pagination, cache dashboard bila perlu |
| R-05 | Nomor urut NPV ganda pada penetapan bersamaan | Data tidak valid | Kunci baris penomoran dalam transaksi dan unique pada NPV |
| R-06 | Konsistensi status dan riwayat terputus | Riwayat tidak sesuai kondisi | Satu transaksi untuk ubah status dan tulis riwayat |
| R-07 | Berkas unggahan terbuka bagi pengguna tak berhak | Kebocoran data sensitif | Penyimpanan privat dan pemeriksaan hak akses pada setiap unduhan |
| R-08 | Kebocoran data pribadi pada demo atau naskah | Pelanggaran privasi | Pakai data fiktif, samarkan data pada tangkapan layar |
| R-09 | Satu pengembang mengerjakan sistem dan naskah bersamaan | Kelelahan dan keterlambatan | Sprint kecil, tentukan prioritas harian, hindari memoles hal tidak penting |
| R-10 | Kritik penguji atas metode, UAT di pusat dan daerah, dan dashboard per provinsi | Revisi besar saat sidang | Dokumentasikan alasan pilihan metode, rencanakan UAT sesuai arahan, bangun dashboard dengan peta per provinsi sebagai fitur nyata dan wajib, tidak masuk daftar potong |

# Open Questions

## A. Perlu keputusan dosen

| No | Pertanyaan | Terkait |
|---|---|---|
| Q-01 | Kunci tabel cavet memakai NIK atau id sendiri? Catatan seminar menyarankan NIK sebagai primary key, sedangkan TMS boleh mendaftar ulang sehingga NIK tidak unik pada rancangan saat ini | FR-003, A-01 |
| Q-02 | Setelah DITOLAK, apakah NIK boleh mendaftar sebagai cavet baru? | BR-09, BR-11 |
| Q-03 | Penghapusan cavet DRAFT: hapus permanen atau soft delete? Apakah fitur hapus dipertahankan? | FR-005 |
| Q-04 | Penolakan setelah lewat 14 hari kerja: manual oleh TP-II atau TP-I, atau otomatis oleh sistem (penjadwal)? | FR-011, FR-022 |
| Q-05 | Apakah data sidang (tanggal, nomor berita acara), input batch, dan koreksi hasil penetapan masuk scope? Perlu tabel sidang terpisah? | FR-013, A-05 |
| Q-06 | **Sebagian diputuskan 1 Des 2026:** alur ahli waris sama seperti cavet (TP-II, TP-I, Pusat, termasuk kembalikan, tolak, dan 14 hari kerja). Sisa: daftar status final, apakah verifikasi akhir Pusat dipisah dari penetapan seperti di cavet (saat ini digabung di UC-15, tanpa status MENUNGGU_PENETAPAN), dan apakah pengembalian dan penolakan cukup berada di UC-14 | FR-018 sampai FR-020 |
| Q-07 | Batasan masalah: veteran pindah, penelusuran Dukcapil, dan cavet yang meninggal sebelum terdaftar. Disetujui sebagai di luar scope? | Scope |
| Q-08 | UC-11 Kelola Akun Operator dipertahankan atau dihapus? | FR-017 |
| Q-09 | Metode pengembangan: Waterfall (proposal) atau RAD atau lainnya? | Constraints |
| Q-10 | UAT: lokasi dan peserta (pusat dan daerah di luar Jabodetabek)? | SC-08 |
| Q-11 | Apakah notifikasi, log audit umum, dan dukungan perangkat seluler diperlukan? | NFR |
| Q-12 | Target angka kinerja dan lingkungan hosting produksi | NFR-P3, NFR-A2 |

## B. Perlu keputusan Pusvet

| No | Pertanyaan | Terkait |
|---|---|---|
| Q-13 | Sebagian terjawab dari materi Direktorat Veteran (isian FV-1 dan daftar dokumen cavet). Sisa: arti isian predikat, apakah FV-7 dan syarat tiap jenis veteran sama, dan cara menentukan kategori pemohon (AD, AL, AU, Polri, Umum) | FR-003, FR-006 |
| Q-14 | FV-7: dibuat di sistem atau diunggah? Pada tahap mana diunggah (saat teruskan atau saat tolak)? | FR-009 |
| Q-15 | Checklist tanda tangan atasan: cukup centang atau perlu unggah scan? Apakah ada pejabat penandatangan yang perlu dicatat? | FR-009, A-10 |
| Q-16 | Apakah TP-II boleh mengembalikan berkas kepada pemohon lewat sistem (status DIKEMBALIKAN) dan apakah batas 14 hari kerja berlaku sama? | FR-010, A-11 |
| Q-17 | Tabel kode wilayah NPV. Baris Papua Barat Daya (21) dan Maluku Utara (20) sudah diperiksa dan ada di CSV. Temuan: (a) satu kode dipakai bersama beberapa provinsi dalam satu Kodam (contoh 06 untuk Sumatera Selatan, Bengkulu, dan Bangka Belitung), sehingga kode wilayah tidak unik per provinsi. (b) CSV memberi TNI-AD 22, TNI-AL 23, TNI-AU 24 dan tidak memuat Polri, sedangkan keterangan Pusvet yang dipakai di PRD adalah AD 21, AL 22, AU 23, Polri 24. Kode 21 di CSV milik Papua Barat Daya. Mana yang berlaku, dan berapa kode Polri? Nomor urut berjalan per awalan atau global? Sampai ada jawaban, seeder kategori memakai nilai PRD dan diberi komentar TODO | FR-014, A-04 |
| Q-18 | **Sebagian diputuskan 1 Des 2026:** jenis veteran terpisah dari golongan (lihat Q-23), cavet mengusulkan golongan (Q-22), Admin Pusat menetapkan golongan saat MS. Sisa: apakah Pusvet menghendaki Pembela lainnya dan Anumerta ikut dikelola | FR-013, FR-016 |
| Q-19 | Ahli waris: daftar dokumen dan isian final, aturan lebih dari satu istri (keterangan Pusvet bertentangan dengan bunyi regulasi yang dibaca), kapan status veteran menjadi meninggal, siapa yang boleh melihat alasan penolakan, dan apakah Pusat boleh mengembalikan berkas | FR-018, FR-020 |
| Q-20 | Struktur satuan: berapa tingkat, apakah satu TP-II hanya berinduk ke satu TP-I, apakah satu TP-I mencakup lebih dari satu provinsi? | A-12 |
| Q-21 | Apakah data veteran yang sudah ada (Sisinfovet, Excel, hardfile) perlu dimigrasikan ke sistem ini, atau sistem hanya menerima data baru? | Scope |

## C. Celah rancangan yang ditemukan saat menyusun PRD

| No | Temuan | Tindakan |
|---|---|---|
| Q-22 | **Diputuskan 1 Des 2026.** Golongan mengikuti UU 15/2012 dan PP 67/2014. Tabel cavet mendapat `usul_golongan_id` (FK ke golongan, boleh kosong di DB, wajib saat Teruskan) | Masuk ERD v3.2 |
| Q-23 | **Diputuskan 1 Des 2026.** Jenis veteran dan golongan berbeda menurut UU 15/2012 dan PP 67/2014. Dibuat tabel master `jenis_veteran`, dan `golongan` memiliki `jenis_veteran_id` | Masuk ERD v3.2 |

# Appendix

## Appendix A. Daftar use case

| Kode | Nama | Aktor | Extend atau Include |
|---|---|---|---|
| UC-01 | Login | TP-II, TP-I, Admin Pusat | - |
| UC-02 | Kelola Data Cavet | TP-II | - |
| UC-03 | Upload Dokumen Cavet | TP-II | - |
| UC-04 | Lihat Data Cavet | TP-II, TP-I, Admin Pusat | - |
| UC-05 | Verifikasi Berkas Cavet | TP-II, TP-I | Diperluas UC-06 dan UC-12 |
| UC-06 | Kembalikan Berkas untuk Perbaikan Administrasi | TP-II, TP-I | Extend UC-05 |
| UC-07 | Verifikasi Akhir Berkas Cavet | Admin Pusat | - |
| UC-08 | Kelola Hasil Penetapan | Admin Pusat | - |
| UC-09 | Lihat Data Veteran Hasil Penetapan | TP-II, TP-I, Admin Pusat | - |
| UC-10 | Lihat Dashboard | TP-II, TP-I, Admin Pusat | - |
| UC-11 | Kelola Akun Operator | Admin Pusat | - |
| UC-12 | Tolak Berkas Cavet | TP-II, TP-I | Extend UC-05 |
| UC-13 | Ajukan Pendaftaran Ahli Waris | TP-II | - |
| UC-14 | Verifikasi Pengajuan Ahli Waris | TP-II, TP-I | - |
| UC-15 | Tetapkan Pengajuan Ahli Waris | Admin Pusat | - |

Sumber rinci langkah per use case: dokumen "Skenario Use Case Sistem Informasi Terpusat Data Veteran (Draf Bimbingan)". Diagram: `uc_col.png`.

## Appendix B. Skema basis data (ERD v3.3)

Konvensi: nama tabel tunggal, snake_case. Semua tabel memiliki `id` (bigint, primary key) dan `created_at`, `updated_at`, kecuali tabel riwayat yang hanya memiliki `created_at`. `deleted_at` hanya pada `cavet`. FK = foreign key. UQ = unique. NULL = boleh kosong.

### Data master

| Tabel | Kolom |
|---|---|
| peran | kode (UQ), nama |
| provinsi | kode_npv (char 2, tidak unik karena satu kode dipakai beberapa provinsi dalam satu Kodam), nama |
| satuan | induk_id (FK satuan, NULL), provinsi_id (FK provinsi, NULL untuk Pusat), tingkat (PUSAT, TP1, TP2), nama |
| kategori | kode (UQ), awalan_npv (char 2, NULL untuk Umum), nama |
| jenis_veteran | kode (UQ), nama |
| golongan | jenis_veteran_id (FK), kode, nama. Unik gabungan (jenis_veteran_id, kode) |
| jenis_dokumen | nama, peruntukan (CAVET atau AHLI_WARIS), wajib (boolean) |
| hubungan_keluarga | nama |
| status_cavet | kode (UQ), nama |
| status_pengajuan | kode (UQ), nama |

### Data transaksi

| Tabel | Kolom |
|---|---|
| pengguna | peran_id (FK), satuan_id (FK), nama, username (UQ), password, aktif, remember_token (NULL) |
| cavet | satuan_id (FK), kategori_id (FK), provinsi_id (FK, domisili), usul_golongan_id (FK golongan, NULL), status_cavet_id (FK), nik (char 16, tidak unik), nama, tempat_lahir, tanggal_lahir, jenis_kelamin, alamat, nrp_nip (NULL), pekerjaan (NULL), status_pendaftar (NULL, PENSIUNAN atau VETERAN_MURNI), predikat (NULL), riwayat_perjuangan (NULL), deleted_at (NULL). Wajib terisi saat Teruskan, divalidasi di aplikasi |
| dokumen_cavet | cavet_id (FK), jenis_dokumen_id (FK), nama_file, path, mime_type, ukuran |
| riwayat_status_cavet | cavet_id (FK), status_asal_id (FK, NULL), status_tujuan_id (FK), pengguna_id (FK), catatan (NULL), batas_perbaikan (NULL) |
| verifikasi_cavet | cavet_id (FK), pengguna_id (FK), tingkat (TP2 atau TP1), ttd_atasan (boolean) |
| penetapan_cavet | cavet_id (FK, UQ), pengguna_id (FK), hasil (MS atau TMS), tanggal_sidang, nomor_berita_acara, alasan_tms (NULL) |
| veteran | cavet_id (FK, UQ), golongan_id (FK), npv (UQ), hidup (boolean), tanggal_meninggal (NULL) |
| urutan_npv | awalan (UQ, char 2), nomor_terakhir |
| pengajuan_ahli_waris | veteran_id (FK), status_pengajuan_id (FK), tanggal_meninggal (NULL di DB, wajib saat Teruskan TP-II, D-5), catatan (NULL) |
| ahli_waris | nik (UQ, char 16), nama, tanggal_lahir, alamat |
| detail_pengajuan_ahli_waris | pengajuan_ahli_waris_id (FK), ahli_waris_id (FK), hubungan_keluarga_id (FK). Unik gabungan (pengajuan_ahli_waris_id, ahli_waris_id) |
| dokumen_pengajuan | pengajuan_ahli_waris_id (FK), jenis_dokumen_id (FK), nama_file, path, mime_type, ukuran |
| riwayat_status_pengajuan | pengajuan_ahli_waris_id (FK), status_asal_id (FK, NULL), status_tujuan_id (FK), pengguna_id (FK), catatan (NULL), batas_perbaikan (NULL) |
| verifikasi_pengajuan | pengajuan_ahli_waris_id (FK), pengguna_id (FK), tingkat (TP2 atau TP1), ttd_atasan (boolean) |

Catatan implementasi:
- FV-7 disimpan sebagai `dokumen_cavet` dengan jenis dokumen "FV-7" (tidak wajib).
- Kategori Umum memakai `provinsi.kode_npv` dari domisili untuk awalan NPV.
- Jenis veteran tidak disimpan di `cavet` maupun `veteran`. Jenis diturunkan lewat `golongan.jenis_veteran_id` agar tidak ada data ganda (3NF). Dashboard mengelompokkan lewat join golongan ke jenis_veteran.
- PostgreSQL tidak membuat indeks otomatis pada kolom FK. Indeks dibuat manual: cavet (satuan_id, status_cavet_id), cavet (provinsi_id), cavet (nik), riwayat (id induk, created_at), dokumen (id induk), pengajuan (veteran_id, status_pengajuan_id), satuan (induk_id), golongan (jenis_veteran_id), cavet (usul_golongan_id).
- Indeks unik parsial pada `cavet.nik` untuk pendaftaran aktif (status belum final dan belum dihapus), dibuat lewat pernyataan SQL pada migration. Daftar status final mengikuti jawaban Q-02.
- Enum disimpan sebagai string dan dipetakan ke enum PHP.
- Penerbitan NPV memakai kunci baris `urutan_npv` dalam transaksi yang sama dengan penetapan MS.
- Gambar diagram: `erd33.png`. Kode sumber: `erd33.puml`.

## Appendix C. Daftar halaman dan menu per peran

| Menu atau halaman | Use case | TP-II | TP-I | Admin Pusat |
|---|---|---|---|---|
| Login | UC-01 | Ya | Ya | Ya |
| Dashboard | UC-10 | Ya | Ya | Ya |
| Data Cavet (daftar, tambah, ubah, hapus) | UC-02, UC-03 | Ya | Lihat | Lihat |
| Data Cavet (detail, dokumen, riwayat) | UC-04 | Ya | Ya | Ya |
| Verifikasi Berkas | UC-05, UC-06, UC-12 | Ya | Ya | - |
| Verifikasi Akhir | UC-07 | - | - | Ya |
| Penetapan | UC-08 | - | - | Ya |
| Data Veteran (daftar, filter, unduh Excel dan CSV, cetak, detail) | UC-09 | Ya | Ya | Ya |
| Ajukan Ahli Waris | UC-13 | Ya | - | - |
| Verifikasi Ahli Waris | UC-14 | Ya | Ya | - |
| Penetapan Ahli Waris | UC-15 | - | - | Ya |
| Manajemen User | UC-11 | - | - | Ya |

Catatan: halaman Theme Guide (`/theme-guide`) sengaja tidak ada di tabel ini. Halaman itu alat pengembang yang hanya terdaftar di lingkungan lokal, tanpa menu, dan tidak menjadi bagian dari use case maupun uji black box (lihat riwayat perubahan 12 Desember 2026 dan DESIGN.md bagian 9).

## Appendix D. Spesifikasi data seeder

| Data | Isi | Sumber atau status |
|---|---|---|
| peran | TP-II, TP-I, Admin Pusat | Keputusan proyek |
| kategori | AD (21), AL (22), AU (23), Polri (24), Umum (tanpa awalan, memakai kode provinsi) | Keterangan Pusvet |
| provinsi | 38 provinsi beserta kode wilayah NPV, dibaca dari `data/npv_wilayah.csv` (kolom no, kodam, provinsi, kode_npv). Berkas berawalan BOM, buang BOM saat membaca. Kode disimpan sebagai teks agar angka nol di depan tidak hilang. Tiga baris "SEMUA PROVINSI" (TNI-AD, TNI-AL, TNI-AU) bukan provinsi dan tidak di-seed ke tabel provinsi | Tabel NPV Wilayah Kodam dari Pusvet. **[Perlu Validasi Pusvet]** (lihat Q-17) |
| jenis_veteran | PKRI, Pembela Trikora, Pembela Dwikora, Pembela Seroja, Perdamaian | UU 15/2012 Pasal 3 sampai 4 dan PP 67/2014. Pembela lainnya (Keputusan Presiden) dan Anumerta tidak di-seed **[Perlu Validasi Pusvet]** |
| golongan | Golongan A sampai E untuk PKRI, Trikora, Dwikora, dan Seroja (masing-masing lima). Satu golongan tunggal untuk Perdamaian | PP 67/2014 Pasal 3 sampai 8. Cek versi terbaru karena PP 67/2014 telah diubah PP 23/2016 dan PP 31/2018 **[Perlu Validasi Pusvet]** |
| jenis_dokumen | Cavet wajib: FV-1 (scan bertanda tangan dan cap jempol), FV-2, FV-3, fotokopi piagam saksi (minimal 2 orang), fotokopi surat perintah, SKCK, fotokopi KTP, fotokopi KK, pas foto 4x6 (3 lembar). Cavet tidak wajib: FV-4 (sponsorsip komandan satuan), fotokopi tanda anggota kesatuan, fotokopi piagam Tahor jenis bintang dari angkatan, fotokopi piagam Satyalencana GOM, FV-7 (diunggah TP-I). Ahli waris: surat kematian, KK, KEP veteran, dokumen Tundayatu | Materi Direktorat Veteran Kemhan (laman resmi kemhan.go.id, URL dan tanggal akses dicatat Sabira) dan Standar Pelayanan PPID Kemhan. Piagam saksi dan FV-3 tidak berlaku untuk Cavet Perdamaian, ditandai tidak wajib di basis data dan dicek TP-II di checklist. FV-7 dan dokumen ahli waris **[Perlu Validasi Pusvet]** |
| hubungan_keluarga | Suami atau istri, anak kandung, orang tua kandung | Sesuai regulasi yang dibaca. Aturan lebih dari satu istri menunggu validasi |
| status_cavet | DRAFT, DIAJUKAN_KE_TP1, DIKEMBALIKAN, DITOLAK, DITERUSKAN_KE_PUSAT, MENUNGGU_PENETAPAN, MS, TMS | UC-02 dan seterusnya |
| status_pengajuan | DRAFT, DIAJUKAN_KE_TP1, DIKEMBALIKAN, DITERUSKAN_KE_PUSAT, DISETUJUI, DITOLAK | **[Perlu Validasi Dosen]** |
| satuan | Contoh: 1 Pusat, beberapa TP-I, dan TP-II di bawahnya | Data contoh fiktif |
| pengguna | 3 akun demo (masing-masing satu peran) | Data contoh fiktif |

## Appendix E. Glosarium

| Istilah | Arti |
|---|---|
| Cavet | Calon veteran |
| Litring | Penelitian dan penyaringan administrasi berkas oleh TP-II sebelum data diinput, di luar sistem |
| TP-II, TP-I | Tingkat pelaksana pendaftaran di bawah Pusat. TP-II mengajukan ke TP-I |
| Pusat atau Pusvet | Pusat Veteran Kementerian Pertahanan |
| MS, TMS | Memenuhi Syarat, Tidak Memenuhi Syarat (hasil sidang penetapan) |
| NPV | Nomor Pokok Veteran |
| KEP Menhan | Keputusan Menteri Pertahanan, pengantar pengesahan NPV. Di luar sistem |
| Sidang penetapan | Sidang untuk memastikan syarat sesuai regulasi. Dilaksanakan di Pusat, di luar sistem |
| Tundayatu | Tunjangan janda, duda, atau yatim piatu (bukan dokumen) |
| Ahli waris | Pihak yang berhak mengajukan hak setelah veteran meninggal. Menurut regulasi yang dibaca: suami atau istri, anak kandung sah, atau orang tua kandung **[Perlu Validasi Pusvet]** |
| FV-1, FV-2 | Formulir pendaftaran cavet |
| FV-7 | Berita acara litring TP-I **[Perlu Validasi Pusvet]** |
| PKRI, Trikora, Dwikora, Seroja, Perdamaian | Jenis veteran yang dikelompokkan pada dashboard |
| Taspen | Pembayar tunjangan. Di luar sistem |

## Appendix F. Dokumen rujukan

1. Skenario Use Case Sistem Informasi Terpusat Data Veteran (Draf Bimbingan), UC-01 sampai UC-15.
2. Diagram use case (`uc_col.png`) dan ERD v3.3 (`erd33.png`, `erd33.puml`).
3. Proposal skripsi, Maret 2026.
4. Hasil wawancara dengan petugas Direktorat Veteran.
5. Catatan revisi seminar proposal dan catatan bimbingan.
6. Tampilan dashboard website Pusvet (acuan tampilan dashboard).
7. Bagan Mekanisme Pendaftaran Cavet RI dan tabel NPV Wilayah Kodam dari Pusvet.
