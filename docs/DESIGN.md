# DESIGN.md

Arah visual dan aturan antarmuka untuk Sistem Informasi Terpusat Data Veteran. Dibaca bersama `PRD.md` (isi dan alur) dan skill anti-slop (filter pola generik). Dokumen ini menentukan arah, anti-slop menyaringnya. Bila ada bentrok soal warna, font, atau tata letak, dokumen ini yang berlaku. Bila soal pola generik atau aksesibilitas, anti-slop yang berlaku.

Pengguna: operator kantor veteran daerah dan staf Direktorat Veteran. Mereka memakai sistem berulang kali untuk memasukkan, memeriksa, dan menetapkan data. Karakter yang dituju: tenang, rapat, mudah dipindai, resmi tanpa kaku. Ini alat kerja, bukan situs promosi.

## 1. Prinsip

1. Keterbacaan data di atas dekorasi. Tabel dan form adalah layar utama.
2. Status selalu terlihat dan selalu berupa teks. Warna hanya penguat.
3. Aksi yang mengubah status harus jelas akibatnya dan meminta konfirmasi.
4. Satu pola untuk satu hal. Daftar, form, detail, dan verifikasi memakai kerangka yang sama di semua modul.
5. Tidak ada elemen yang tidak punya fungsi. Tanpa hero, ilustrasi, gradien, kaca buram, emoji, atau angka karangan.

## 2. Warna

Identitas merah marun dari tema Pusvet, dipakai untuk kerangka dan aksi utama saja. Latar konten netral hangat.

| Token | Nilai | Pemakaian |
|---|---|---|
| `--brand-900` | `#660B05` | Header, tombol utama, tautan penting |
| `--brand-700` | `#8C1A10` | Hover tombol utama |
| `--brand-100` | `#F7E4E1` | Garis pilihan aktif, sorotan lembut |
| `--brand-50` | `#FCF3F1` | Latar menu aktif, baris terpilih |
| `--ink` | `#1E1A19` | Teks utama |
| `--muted` | `#5C5350` | Teks pendukung, label sekunder |
| `--line` | `#DDD5D2` | Garis tabel dan pemisah |
| `--line-strong` | `#8C817D` | Batas input dan kontrol |
| `--bg` | `#F7F4F3` | Latar halaman |
| `--surface` | `#FFFFFF` | Kartu, tabel, form |

Rasio kontras sudah dihitung (WCAG, teks normal butuh 4,5 atau lebih, batas kontrol butuh 3 atau lebih):

- `--ink` di atas surface 17,3. `--muted` di atas surface 7,5 dan di atas bg 6,8.
- Teks putih di atas `--brand-900` 13,0. Di atas `--brand-700` 9,2.
- `--brand-900` di atas `--brand-50` 11,9.
- `--line-strong` di atas surface 3,8.

Warna status, selalu teks dan latar sepasang:

| Makna | Teks | Latar | Kontras |
|---|---|---|---|
| Netral | `#413A38` | `#ECE8E6` | 9,1 |
| Informasi | `#1D4E89` | `#E6EEF7` | 7,2 |
| Peringatan | `#7A4A00` | `#FFF1D6` | 6,7 |
| Berhasil | `#1B6B3A` | `#E3F3E8` | 5,7 |
| Bahaya | `#A8231A` | `#FCE8E6` | 6,1 |
| Indigo | `#3B3A8F` | `#ECECFA` | 8,2 |
| Teal | `#0F5F63` | `#DFF2F2` | 6,4 |
| Slate | `#3F4A55` | `#E8ECEF` | 7,6 |

Tombol bahaya: latar `#B3261E`, teks putih (kontras 6,5).

Aturan: merah marun bukan warna bahaya. Bahaya memakai merah yang lebih terang dan selalu disertai kata atau ikon. Maksimal satu tombol utama per layar.

### Lencana status

Setiap status memakai lencana berisi teks kapital kecil seperti di basis data, diterjemahkan ke label manusia. Jangan mengganti pasangan warna tanpa alasan.

| Status | Label | Warna |
|---|---|---|
| DRAFT | Draft | Netral |
| DIAJUKAN_KE_TP1 | Diajukan ke TP-I | Informasi |
| DIKEMBALIKAN | Dikembalikan | Peringatan |
| DITOLAK | Ditolak | Bahaya |
| DITERUSKAN_KE_PUSAT | Diteruskan ke Pusat | Indigo |
| MENUNGGU_PENETAPAN | Menunggu penetapan | Teal |
| MS | Memenuhi syarat | Berhasil |
| TMS | Tidak memenuhi syarat | Slate |
| DISETUJUI (ahli waris) | Disetujui | Berhasil |
| Veteran hidup, meninggal | Hidup, Meninggal | Berhasil, Netral |

## 3. Tipografi

- Keluarga: Public Sans (variabel, open source). Pasang lewat paket npm `@fontsource-variable/public-sans` supaya berjalan lokal tanpa CDN. Cadangan: `system-ui, sans-serif`.
- NIK, NPV, nomor berita acara: font monospasi sistem dengan `font-variant-numeric: tabular-nums` agar digit rata.
- Skala: 12 (keterangan), 14 (tabel, form padat), 16 (isi), 20 (judul kartu), 24 (judul halaman), 30 (angka ringkasan dashboard).
- Bobot: 400 isi, 600 judul dan label. Tidak lebih dari dua bobot.
- Tinggi baris 1,5 untuk isi, 1,3 untuk judul. Panjang baris teks bebas maksimal 70 karakter.
- Judul dan label memakai huruf kapital di awal kalimat saja. Tidak ada judul semua kapital.

## 4. Jarak, bentuk, bayangan

- Satuan dasar 4 px. Skala jarak: 4, 8, 12, 16, 24, 32, 48.
- Sudut membulat 6 px untuk kontrol dan 8 px untuk kartu. Tidak ada sudut yang lebih besar.
- Kartu: latar putih, garis 1 px `--line`, tanpa bayangan. Bayangan hanya untuk lapisan di atas halaman, yaitu dialog dan daftar melayang. Jangan menaruh kartu di dalam kartu.
- Bayangan: dialog memakai `--shadow-dialog` tingkat tebal, daftar melayang memakai `--shadow-menu` tingkat sedang.
- Tanpa gradien dan tanpa efek kaca. Header berupa warna datar `--brand-900`.

## 5. Tata letak

- Header 56 px, warna `--brand-900`. Kiri: nama sistem. Kanan: nama pengguna, peran, satuan, tombol Keluar.
- Sidebar 248 px, latar surface, garis kanan `--line`. Menu mengikuti Appendix C PRD dan berbeda per peran. Item aktif: latar `--brand-50`, teks `--brand-900`, garis kiri 3 px. Setiap item punya ikon dan label teks.
- Konten: latar `--bg`, lebar maksimal 1280 px, padding 24 px. Judul halaman 24 px di kiri atas, penelusuran (breadcrumb) di atasnya bila halaman bertingkat.
- Di bawah 1024 px sidebar menjadi laci yang dibuka tombol menu. Tabel dibungkus area gulir horizontal. Sasaran sentuh minimal 44 px di bawah 768 px. Layar ponsel dapat dipakai tetapi bukan prioritas.

## 6. Komponen

### Tombol
- Utama: latar `--brand-900`, teks putih. Sekunder: garis `--brand-900`, teks `--brand-900`, latar putih. Bahaya: latar `#B3261E`. Tautan: teks `--brand-900`, bergaris bawah saat hover.
- Tinggi 40 px, padding horizontal 16 px. Label berupa kata kerja dan objek: "Simpan sebagai draft", "Teruskan ke TP-I", "Kembalikan ke TP-II", "Tolak berkas", "Tetapkan hasil".
- Tombol nonaktif tetap terbaca dan disertai alasan di teks bantu bila tidak jelas.
- Tombol berikon saja tidak dipakai. Ikon selalu menyertai label.

### Form
- Label di atas input, bukan di kiri. Teks bantu di bawah label. Pesan galat di bawah input, berwarna bahaya, diawali ikon dan menyebut apa yang salah.
- Penanda wajib berupa kata "(wajib)" pada label, bukan hanya tanda bintang.
- NIK: `inputmode="numeric"`, monospasi, dan dibatasi 16 karakter (`maxlength="16"`) di semua form yang memuat NIK, yaitu form cavet dan form ahli waris (buat pengajuan dan Tambah ahli waris), agar ketikan berhenti di angka ke-16. Server tetap memeriksa 16 digit angka. Kolom pencarian NPV atau NIK tidak ikut dibatasi karena NPV boleh diketik dengan titik. Tanggal memakai input tanggal bawaan peramban.
- Pilihan golongan dikelompokkan per jenis veteran (`optgroup`), misalnya kelompok "PKRI" berisi Golongan A sampai E. Label opsi memuat jenis, contoh "Golongan A (PKRI)".
- Pilihan pada form cavet (kategori pemohon, status pendaftar, provinsi domisili, usul golongan) memakai pilihan dengan pencarian: tandai `select` dengan `data-cari`, lalu `app.js` memasang isian teks berpola combobox ARIA di atasnya.
  - Mengetik menyaring daftar tanpa membedakan huruf besar dan kecil. Bila tidak ada yang cocok, daftar menulis "Tidak ada pilihan yang cocok."
  - Panah atas dan bawah menyorot pilihan dengan latar `--brand-100`, Enter memilih tanpa mengirim form, Escape menutup daftar. Pilihan terpilih bercetak tebal.
  - Judul kelompok (`optgroup`) tetap tampil di daftar. Teks petunjuk memakai `--muted`.
  - Daftar melayang dengan garis `--line-strong` dan bayangan `--shadow-menu`, tinggi maksimum 256 px, dan terbuka ke atas bila ruang di bawah isian kurang dari 280 px agar tidak menutupi tombol simpan.
  - Select asli tetap ada dan tersembunyi, sehingga nilai yang dikirim dan validasi server tidak berubah. Tanpa JavaScript, select biasa yang tampil.
- Isian kata sandi memakai tombol ikon mata di ujung kanan isian, berlabel "Tampilkan kata sandi" atau "Sembunyikan kata sandi" dengan `aria-pressed`. Ikon berganti menjadi mata dicoret saat kata sandi terlihat. Kata sandi disembunyikan lagi saat form dikirim. Tombol baru muncul bila JavaScript aktif.
- Form panjang dibagi menjadi bagian berjudul: Data pribadi, Alamat dan domisili, Riwayat perjuangan, Usul golongan, Dokumen. Tombol simpan melekat di bawah.
- Isian form cavet mengikuti Q-13 (FV-1 dan FV-2), bukan tampilan sistem referensi.

### Tabel dan daftar
- Kerangka: judul halaman, tombol aksi utama di kanan atas, bilah filter dan pencarian, tabel, penomoran halaman.
- Baris 44 px, header 40 px dengan latar `--bg`, teks `--muted` ukuran 12 bobot 600 (bukan kapital). Garis antar baris `--line`. Tidak ada zebra. Hover latar `--brand-50`.
- Kolom tetap: Nama, NIK atau NPV, Satuan, Status (lencana), Aksi. Kolom Aksi berisi tautan teks ("Lihat", "Ubah", "Verifikasi"), bukan ikon saja.
- Penomoran di server, 15 baris per halaman, pilihan 15, 30, 50. Tampilkan "Menampilkan 1 sampai 15 dari N data".
- Keadaan kosong menyebut penyebab dan langkah berikutnya, misalnya "Belum ada cavet di satuan ini. Pilih Tambah cavet untuk memulai." Hasil pencarian kosong menyebut kata kunci dan menawarkan Reset.

### Layar detail cavet dan pengajuan
- Tiga tab: Data, Dokumen, Riwayat. Lencana status di samping judul.

### Layar detail veteran
- Judul berisi nama veteran tanpa lencana. Status hidup atau meninggal ditulis sebagai rincian "Status" di kartu NPV, sejajar dengan Golongan, Jenis veteran, dan Tanggal meninggal (empat kolom di layar lebar, dua kolom di layar sempit).
- Pada daftar veteran, status hidup atau meninggal tetap berupa lencana di kolom Status.
- Riwayat berupa daftar vertikal: status asal ke tujuan, pelaku, waktu, catatan. Urut terbaru di atas. Baris pertama ditulis "Dibuat sebagai Draft", sama untuk cavet dan pengajuan ahli waris.
- Dokumen berupa tabel: jenis, nama berkas, ukuran, tombol "Unduh". Unduhan lewat rute berotorisasi.

### Layar verifikasi (TP-II, TP-I, juga ahli waris)
- Atas: ringkasan data dan daftar dokumen (baca saja). Bawah: panel keputusan.
- Panel keputusan memuat kotak centang "Tanda tangan atasan pada berkas fisik sudah ada" (checklist, bentuk bawaan centang sesuai A-10). Tombol Teruskan, Kembalikan, dan Tolak nonaktif sebelum kotak dicentang.
- Kembalikan dan Tolak membuka dialog dengan isian Catatan (wajib). Dialog Kembalikan menampilkan batas perbaikan 14 hari kerja beserta tanggalnya. Aturan hari kerja tunduk pada validasi Pusvet.
- Penanda sisa waktu pada berkas DIKEMBALIKAN: "Sisa N hari kerja" (netral bila 6 atau lebih, peringatan bila 1 sampai 5, bahaya "Lewat batas" bila terlampaui). Ambang ini usulan dan bisa diubah.
- Setelah lewat batas, tombol Ubah data, Ajukan ulang, dan formulir unggah dokumen tidak tampil bagi TP-II. Kotak pengembalian menulis "Batas sudah terlampaui. Berkas tidak dapat diubah atau diajukan ulang, dan dapat ditolak oleh TP-II atau TP-I." (pada ahli waris: "Pengajuan tidak dapat ..."). Hanya Tolak yang tersisa.
- FV-7 diunggah TP-I pada panel yang sama sebelum Teruskan **[Perlu Validasi Pusvet]**.

### Layar ajukan ahli waris
- Langkah 1 mencari veteran dengan NPV atau NIK. Hasilnya berupa tabel Nama, NPV, NIK, Jenis veteran, Aksi.
- Kolom Aksi berisi tautan "Pilih". Untuk veteran yang sudah memiliki pengajuan aktif atau disetujui, kolom itu berisi teks "Sudah diajukan", lencana status pengajuannya, dan tautan "Lihat pengajuan", agar operator tidak memilih veteran yang pasti ditolak.

### Layar penetapan (Admin Pusat)
- Pilihan hasil: MS atau TMS (radio). Untuk MS: pilih golongan, terisi awal dengan usulan TP-II dan menampilkan teks "Usulan TP-II: ...". Untuk TMS: kolom alasan, dengan keterangan bahwa alasan hanya terlihat oleh Admin Pusat.
- Dialog konfirmasi merangkum hasil dan menyebut bahwa hasil tidak dapat diubah. NPV tampil pada pesan berhasil setelah MS tersimpan.

### Dashboard
- Baris ringkasan: total veteran dan lima jenis veteran (PKRI, Trikora, Dwikora, Seroja, Perdamaian). Setiap ubin berisi angka ukuran `text-3xl` (30 px) dan label. Angka hanya berasal dari basis data, tanpa pembulatan hias.
- Peta sebaran provinsi berwarna bertingkat dari satu warna (`--brand-100` ke `--brand-900`), dengan legenda. Peta selalu disandingkan dengan tabel peringkat provinsi yang memuat angka sama, sebagai alternatif yang dapat dibaca dan karena peta tidak boleh sekadar pajangan.
- Filter: hidup atau meninggal, dan menurut FR-016. Pusat melihat semua provinsi, TP hanya wilayahnya.
- Sumber data peta (GeoJSON provinsi) dipilih saat Sprint 5. Periksa lisensinya sebelum dipakai.

### Layar Theme Guide (alat pengembang, lokal saja)
- Bukan bagian PRD dan tidak tertaut di menu. Dibuka langsung di `/theme-guide` oleh Admin Pusat saat `APP_ENV=local`.
- Kiri: isian token per grup dalam kartu (Warna utama, Warna lencana status, Tipografi, Jarak, Sudut membulat, Bayangan). Setiap baris berisi label, kegunaan, nama variabel monospasi, penanda "Diubah dari bawaan", dan isian di kanan. Warna memakai pemilih warna dan kode hex, ukuran memakai angka px dengan rentang yang tertulis, font dan bayangan memakai pilihan.
- Kanan (melekat saat digulir di layar lebar): Pemeriksaan kontras berisi semua pasangan di bagian 2 dengan rasio dan lencana Lolos atau Kurang, lalu Pratinjau komponen yang memakai komponen asli (tombol, isian, lencana, tabel, pesan hasil, dialog, skala jarak, sudut, bayangan). Di bawah 1024 px kedua kolom bertumpuk.
- Perubahan dipasang langsung ke halaman, lalu disimpan otomatis 0,7 detik setelah ketikan terakhir. Status simpanan ditulis di samping tombol "Simpan sekarang" (`aria-live`). Isian tidak sah diberi garis bahaya dan tidak dikirim.
- "Kembalikan ke bawaan" memakai dialog konfirmasi karena menimpa `app.css` dan berkas ini.

### Umpan balik
- Pesan hasil (flash) di atas konten, bertahan sampai ditutup, tidak hilang sendiri. Satu kalimat, menyebut apa yang terjadi. Contoh: "Cavet berhasil diteruskan ke TP-I." dan "Berkas dikembalikan ke TP-II. Batas perbaikan 22 Desember 2026."
- Keadaan memuat: penanda pada tombol yang sedang diproses dan tombol dinonaktifkan agar tidak terkirim dua kali.
- Kesalahan server memakai halaman sederhana yang menyebut apa yang bisa dilakukan, tanpa istilah teknis.

## 7. Teks antarmuka

- Bahasa Indonesia baku yang ringan. Kalimat pendek, kata kerja aktif, istilah konsisten: cavet, veteran, NPV, TP-I, TP-II, Admin Pusat, ahli waris.
- Tanpa tanda seru, emoji, atau gaya promosi. Tidak ada klaim, testimoni, atau statistik yang tidak berasal dari data sistem.
- Galat memberi tahu penyebab dan perbaikan. Contoh: "NIK harus 16 digit angka." bukan "Input tidak valid."
- Galat aturan yang diperiksa server tampil di bawah kolom yang bersangkutan, sama seperti galat format, dan isian lain tetap terisi. Contoh pada kolom NIK form ahli waris: "NIK ahli waris tidak boleh sama dengan NIK veteran."
- Data contoh seeder berupa data fiktif yang jelas fiktif. Jangan memakai nama atau NIK nyata.

## 8. Aksesibilitas

- Kontras mengikuti angka di bagian 2. Cincin fokus 2 px `--brand-900` dengan jarak 2 px, selalu terlihat.
- Semua fungsi dapat dijalankan dengan papan ketik. Urutan tab mengikuti urutan visual. Dialog memerangkap fokus dan mengembalikannya saat ditutup.
- Status tidak pernah hanya berupa warna. Galat form diumumkan lewat `aria-describedby`. Tabel memakai `th` dengan `scope`.
- Hormati `prefers-reduced-motion`. Gerak hanya transisi 150 ms untuk fokus, hover, dan dialog.

## 9. Token untuk Tailwind

Tailwind v4 (bawaan Laravel baru) menaruh token di CSS. Bila memakai v3, pindahkan ke `tailwind.config.js`.

Token dapat diubah lewat halaman Theme Guide di `/theme-guide`. Halaman ini alat pengembang di luar PRD: hanya terdaftar saat `APP_ENV=local`, hanya untuk Admin Pusat, dan tidak ada tautannya di menu. Setiap simpanan menulis nilai baru ke `resources/css/app.css` dan memperbarui angka di berkas ini (tabel warna, rasio kontras, skala huruf, jarak, sudut, bayangan, dan blok di bawah). Jangan mengubah isi di antara penanda `tema:mulai` dan `tema:selesai` dengan tangan karena akan ditimpa. Setelah mengubah token, jalankan `npm run build` sebelum deploy.

<!-- tema:mulai -->
```css
/* resources/css/app.css */
@import "tailwindcss";

@theme {
  --color-brand-900: #660B05;
  --color-brand-700: #8C1A10;
  --color-brand-100: #F7E4E1;
  --color-brand-50: #FCF3F1;
  --color-ink: #1E1A19;
  --color-muted: #5C5350;
  --color-line: #DDD5D2;
  --color-line-strong: #8C817D;
  --color-bg: #F7F4F3;
  --color-surface: #FFFFFF;
  --color-danger: #B3261E;

  --color-netral-teks: #413A38;
  --color-netral-latar: #ECE8E6;
  --color-info-teks: #1D4E89;
  --color-info-latar: #E6EEF7;
  --color-peringatan-teks: #7A4A00;
  --color-peringatan-latar: #FFF1D6;
  --color-berhasil-teks: #1B6B3A;
  --color-berhasil-latar: #E3F3E8;
  --color-bahaya-teks: #A8231A;
  --color-bahaya-latar: #FCE8E6;
  --color-indigo-teks: #3B3A8F;
  --color-indigo-latar: #ECECFA;
  --color-teal-teks: #0F5F63;
  --color-teal-latar: #DFF2F2;
  --color-slate-teks: #3F4A55;
  --color-slate-latar: #E8ECEF;

  --font-sans: 'Public Sans Variable', system-ui, sans-serif;
  --text-xs: 0.75rem;
  --text-sm: 0.875rem;
  --text-base: 1rem;
  --text-xl: 1.25rem;
  --text-2xl: 1.5rem;
  --text-3xl: 1.875rem;

  --spacing: 0.25rem;

  --radius-control: 6px;
  --radius-card: 8px;

  --shadow-dialog: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
  --shadow-menu: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
}
```
<!-- tema:selesai -->

Buat komponen Blade yang dipakai ulang: `x-status-badge`, `x-button`, `x-field`, `x-table`, `x-dialog`, `x-flash`, `x-page-header`. Jangan menulis kelas warna mentah di halaman. Pakai token.

## 10. Yang diambil dan yang ditinggalkan dari tampilan Pusvet

Diambil: identitas merah, sidebar menu per modul, ubin ringkasan per jenis veteran, bilah filter dan pencarian di atas tabel, peta sebaran provinsi. Sejak PRD versi 1.1 juga: filter pada data veteran, tombol Unduh Excel, Unduh CSV, dan Cetak / PDF pada data veteran (tombol sekunder di kanan atas), ubin ringkasan jumlah pengajuan di halaman ahli waris, dan filter tahun penetapan di dashboard.

Ditinggalkan: header bergradien merah terang, label form di kiri, menu tanpa label, tombol ekspor Copy dan Word. Excel memakai pustaka OpenSpout, PDF lewat halaman cetak dan dialog cetak browser, dan isian form yang tidak ada di PRD.

## 11. Dilarang

Hero atau banner promosi, gradien, kaca buram, emoji pada antarmuka, ilustrasi dekoratif, kartu bersarang, lencana "baru" atau "beta", angka dan testimoni karangan, animasi masuk berlebihan, ikon tanpa label, judul semua kapital, teks abu-abu di bawah rasio kontras 4,5.

## 12. Cek sebelum menyatakan layar selesai

1. Memakai kerangka dan komponen yang sama dengan layar sejenis.
2. Semua status alur (cavet dan pengajuan) tampil sebagai lencana bertulisan. Pengecualian: status hidup atau meninggal di detail veteran ditulis sebagai rincian (lihat Layar detail veteran).
3. Keadaan kosong, memuat, galat, dan nonaktif sudah ditangani.
4. Dapat dioperasikan dengan papan ketik, fokus terlihat.
5. Tidak ada warna atau ukuran mentah di luar token.
6. Teks tanpa emoji, tanda seru, atau angka karangan.
7. Laporan anti-slop (PASS atau FAIL) disertakan di ringkasan sprint.
