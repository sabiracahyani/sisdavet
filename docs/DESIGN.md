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

Identitas merah marun Pusvet (`--primary`) dipakai untuk aksi utama, tautan, item menu aktif, dan logo saja. Latar halaman abu sangat muda, kartu putih, garis abu tipis.

Token ditulis di `resources/css/app.css` sebagai variabel `:root` dengan nama bergaya shadcn: setiap warna latar punya pasangan `-foreground` untuk teks di atasnya. Halaman memakai kelas Tailwind dari token (`bg-primary`, `text-muted-foreground`, `border-border`), tidak pernah hex atau warna bawaan Tailwind.

Aturan:
- Merah marun bukan warna bahaya. Bahaya memakai `--destructive` dan selalu disertai kata.
- Tombol bahaya (Tolak) berupa garis merah, bukan isi, agar tidak bentrok dengan tombol utama marun.
- Maksimal satu tombol utama per layar.
- Status tidak pernah hanya warna. Tag status selalu bertulisan.

<!-- tema:mulai -->
<!-- Bagian ini ditulis ulang oleh Theme Guide (/theme-guide). Ubah nilainya lewat halaman itu atau app.css, bukan di sini. -->

| Token | Nilai | Pemakaian |
|---|---|---|
| `--background` | `#F7F7F8` | Latar halaman |
| `--foreground` | `#1F2937` | Teks utama |
| `--card` | `#FFFFFF` | Latar kartu, tabel, form |
| `--card-foreground` | `#1F2937` | Teks di kartu |
| `--popover` | `#FFFFFF` | Latar daftar melayang |
| `--popover-foreground` | `#1F2937` | Teks daftar melayang |
| `--primary` | `#660B05` | Tombol utama, tautan, logo |
| `--primary-foreground` | `#FFFFFF` | Teks di atas primary |
| `--secondary` | `#F3F4F6` | Hover tombol sekunder |
| `--secondary-foreground` | `#1F2937` | Teks di atas secondary |
| `--muted` | `#F3F4F6` | Hover baris tabel dan menu |
| `--muted-foreground` | `#6B7280` | Teks pendukung, header tabel |
| `--accent` | `#F7ECEB` | Tint marun, sorotan pilihan |
| `--accent-foreground` | `#660B05` | Teks di atas accent |
| `--destructive` | `#A2191F` | Tombol tolak (garis), pesan galat |
| `--border` | `#E5E7EB` | Garis kartu, tabel, pemisah |
| `--input` | `#D1D5DB` | Batas isian dan tombol sekunder |
| `--ring` | `#660B05` | Cincin fokus |
| `--sidebar` | `#FFFFFF` | Latar sidebar |
| `--sidebar-foreground` | `#1F2937` | Teks menu |
| `--sidebar-primary` | `#660B05` | Cadangan, belum dipakai |
| `--sidebar-primary-foreground` | `#FFFFFF` | Cadangan, belum dipakai |
| `--sidebar-accent` | `#F7ECEB` | Latar menu aktif |
| `--sidebar-accent-foreground` | `#660B05` | Teks menu aktif |
| `--sidebar-border` | `#E5E7EB` | Garis sidebar |
| `--sidebar-ring` | `#660B05` | Cadangan, belum dipakai |

Warna tag status. Latar tint, teks gelap, sudut 2 px, selalu bertulisan.

| Status | Token | Latar | Teks | Kontras |
|---|---|---|---|---|
| Draft | `--status-draft` | `#E5E7EB` | `#374151` | 8,3 |
| Diajukan ke TP-I, Diteruskan ke Pusat, Menunggu penetapan | `--status-proses` | `#D0E2FF` | `#0043CE` | 5,9 |
| Peringatan (bukan status) | `--status-peringatan` | `#FCF4D6` | `#5C4300` | 8,4 |
| Ditolak, Tidak memenuhi syarat | `--status-tolak` | `#FFD7D9` | `#A2191F` | 5,9 |
| Memenuhi syarat, Disetujui | `--status-ms` | `#DEFBE6` | `#0E6027` | 7,0 |

Kontras (WCAG: teks butuh 4,5 atau lebih, batas kontrol 3 atau lebih):

| Pasangan | Rasio | Batas | Hasil |
|---|---|---|---|
| Foreground di atas background | 13,7 | 4,5 | Lolos |
| Foreground di atas card | 14,7 | 4,5 | Lolos |
| Muted foreground di atas card | 4,8 | 4,5 | Lolos |
| Muted foreground di atas background | 4,5 | 4,5 | Lolos |
| Primary foreground di atas primary (tombol utama) | 13,0 | 4,5 | Lolos |
| Primary di atas card (tautan) | 13,0 | 4,5 | Lolos |
| Accent foreground di atas accent (menu aktif) | 11,2 | 4,5 | Lolos |
| Destructive di atas card (tombol tolak, galat) | 7,8 | 4,5 | Lolos |
| Input di atas card (batas isian) | 1,5 | 3,0 | Kurang |
| Tag Draft | 8,3 | 4,5 | Lolos |
| Tag Diajukan ke TP-I | 5,9 | 4,5 | Lolos |
| Tag Peringatan (bukan status) | 8,4 | 4,5 | Lolos |
| Tag Ditolak | 5,9 | 4,5 | Lolos |
| Tag Memenuhi syarat | 7,0 | 4,5 | Lolos |

- Keluarga huruf: Inter (bawaan) (`'Inter', system-ui, sans-serif`).
- Skala huruf: 12 (info kecil), 14 (isi dan tabel), 16 (judul seksi), 24 (judul halaman), 30 (angka ringkasan).
- Satuan dasar jarak 4 px.
- `--radius` 4 px untuk input dan tombol. `--radius-kartu` 8 px untuk kartu, tabel, dialog, dan pesan hasil. Tag status 2 px.
- Bayangan: dialog memakai `--shadow-dialog` tingkat minimal, daftar melayang memakai `--shadow-menu` tingkat minimal, kartu dan tabel memakai `--shadow-kartu` tingkat minimal.
<!-- tema:selesai -->

### Tag status

Setiap status tampil sebagai komponen `x-status-tag` berisi label manusia dari enum. Empat nada status, ditambah satu nada peringatan:

| Status | Nada (`nada`) |
|---|---|
| DRAFT, dan veteran Meninggal | `draft` |
| DIAJUKAN_KE_TP1, DITERUSKAN_KE_PUSAT, MENUNGGU_PENETAPAN, dan veteran Menunggu KEP (bukan status, FR-026) | `proses` |
| Bukan status. Kotak kekurangan berkas, peringatan NIK tidak cocok (FR-027), dan peringatan pada dialog konfirmasi | `peringatan` |
| DITOLAK, TMS | `tolak` |
| MS, DISETUJUI (ahli waris), juga veteran Hidup | `ms` |

## 3. Tipografi

- Keluarga: Inter, dipasang lewat paket npm `@fontsource/inter` supaya berjalan lokal tanpa CDN. Hanya tiga bobot: 400 (isi), 500 (label, menu, tag), 600 (judul). Cadangan: `system-ui, sans-serif`.
- Skala: judul halaman 24 px (`text-2xl`), judul seksi 16 px (`text-base`), isi dan tabel 14 px (`text-sm`, ukuran dasar `body`), info kecil 12 px (`text-xs`). Tidak ada teks di bawah 12 px. Angka di kartu ringkasan memakai 30 px (`text-3xl`).
- NIK, NPV, nomor pendaftaran, nomor berita acara: font monospasi sistem dengan `font-variant-numeric: tabular-nums` (kelas `angka-tetap`).
- Tinggi baris 1,5 untuk isi, 1,3 untuk judul. Panjang baris teks bebas maksimal 70 karakter.
- Judul dan label memakai huruf kapital di awal kalimat saja. Tidak ada judul semua kapital.

## 4. Jarak, bentuk, bayangan

- Jarak kelipatan 4 px. Padding konten 24 px, gap antarkartu 16 px, padding kartu 16 px.
- Tinggi: input dan tombol 36 px (login 40 px), baris tabel 44 px, header tabel 40 px. Di bawah 768 px input, tombol, dan menu 44 px sebagai sasaran sentuh.
- Sudut: `--radius` 4 px untuk input dan tombol (kelas `rounded-md`). `--radius-kartu` 8 px untuk kartu, tabel, dialog, dan pesan hasil di atas halaman. Tag status 2 px (`rounded-sm`). Pemberitahuan kecil di dalam kartu (misalnya kotak catatan pengembalian di panel keputusan) memakai `--radius` 4 px.
- Kartu memakai satu kelas, `kartu` (utilitas di `app.css`): sudut `--radius-kartu`, garis 1 px `--border`, latar `--card`, bayangan minimal `--shadow-kartu`. Dipakai untuk kartu ringkasan, bagian detail, bagian form, keadaan kosong, tabel, dan kartu login. Jangan menaruh kartu di dalam kartu, dan jangan menulis sudut atau bayangan kartu dengan tangan.
- Kartu terpisah dengan bayangan diputuskan penulis pada 14 Desember 2026 dari referensi kartu KPI, lalu diterapkan ke semua kartu agar konsisten. Ikon dan latar berwarna dari referensi itu tidak diambil. Pada 15 Desember 2026 penulis menilai hasilnya terlalu bulat, sehingga semua sudut diturunkan (input dan tombol 6 ke 4 px, kartu 12 ke 8 px, tag 4 ke 2 px) dan semua bayangan diturunkan ke tingkat paling kecil (`0 1px rgb(0 0 0 / 0.05)`, setara `shadow-2xs` Tailwind).
- Dialog (`--shadow-dialog`) dan daftar melayang (`--shadow-menu`) memakai bayangan minimal yang sama. Pemisahnya dari halaman adalah garis tepi dan latar redup di belakang dialog.
- Tanpa gradasi, tanpa efek kaca, tanpa emoji, tanpa banner sapaan, tanpa ikon dekoratif.

## 5. Tata letak

- Tanpa header bar. Sidebar putih 240 px menempel di kiri (tidak melayang), setinggi layar, garis kanan `--sidebar-border`. Isinya dari atas: logo dan nama sistem, menu bergrup sesuai peran (Appendix C PRD), lalu nama pengguna, peran, satuan, dan tombol Keluar di bawah.
- Item menu: ikon garis dan label teks. Item aktif berlatar `--sidebar-accent` (tint marun) dengan teks `--sidebar-accent-foreground` (marun). Hover `--muted`.
- Konten: latar `--background`, lebar maksimal 1280 px, padding 24 px.
- Header halaman berisi judul (24 px) dan satu kalimat sub-judul, aksi utama di kanan. Penelusuran (breadcrumb) di atas judul bila halaman bertingkat.
- Di bawah 1024 px sidebar menjadi laci. Satu bilah tipis putih di atas berisi tombol Menu dan nama sistem; hanya ini satu-satunya bilah di atas konten. Tabel dibungkus area gulir horizontal. Layar ponsel dapat dipakai tetapi bukan prioritas.
- Logo: lambang Kementerian Pertahanan Republik Indonesia (`x-logo`, berkas `public/images/logo-kemhan.webp` 128 px), 36 px di sidebar dan 56 px di halaman login, ditetapkan penulis 15 Desember 2026. Lambang yang sama menjadi favicon (`public/favicon.ico` 16, 32, 48 px) dan ikon layar utama (`public/apple-touch-icon.png` 180 px). Teks alternatif "Logo Kementerian Pertahanan Republik Indonesia". Pemakaian lambang instansi pada aplikasi yang dideploy ke alamat publik perlu dikonfirmasi ke pembimbing atau Pusvet.

## 6. Komponen

### Tombol
- Utama: latar `--primary`, teks `--primary-foreground`. Sekunder: garis `--input`, teks `--foreground`, latar putih, hover `--secondary`. Bahaya: garis dan teks `--destructive`, latar putih, hover tint merah. Tautan: teks `--primary`, bergaris bawah saat hover.
- Tinggi 36 px (tombol Masuk 40 px), padding horizontal 16 px, bobot 500. Label berupa kata kerja dan objek: "Simpan sebagai draft", "Teruskan ke TP-I", "Tolak berkas", "Tetapkan hasil".
- Tombol nonaktif tetap terbaca dan disertai alasan di teks bantu bila tidak jelas.
- Tombol berikon saja tidak dipakai. Ikon selalu menyertai label.

### Form
- Label di atas input, bukan di kiri. Teks bantu di bawah label. Pesan galat di bawah input, berwarna bahaya, diawali ikon dan menyebut apa yang salah.
- Penanda wajib berupa kata "(wajib)" pada label, bukan hanya tanda bintang.
- NIK: `inputmode="numeric"`, monospasi, dan dibatasi 16 karakter (`maxlength="16"`) di semua form yang memuat NIK, yaitu form cavet dan form ahli waris (buat pengajuan dan Tambah ahli waris), agar ketikan berhenti di angka ke-16. Server tetap memeriksa 16 digit angka. Kolom pencarian NPV atau NIK tidak ikut dibatasi karena NPV boleh diketik dengan titik. Tanggal memakai input tanggal bawaan peramban.
- Pilihan golongan dikelompokkan per jenis veteran (`optgroup`), misalnya kelompok "PKRI" berisi Golongan A sampai E. Label opsi memuat jenis, contoh "Golongan A (PKRI)".
- Pilihan pada form cavet (kategori pemohon, status pendaftar, provinsi domisili, predikat) memakai pilihan dengan pencarian: tandai `select` dengan `data-cari`, lalu `app.js` memasang isian teks berpola combobox ARIA di atasnya.
  - Mengetik menyaring daftar tanpa membedakan huruf besar dan kecil. Bila tidak ada yang cocok, daftar menulis "Tidak ada pilihan yang cocok."
  - Panah atas dan bawah menyorot pilihan dengan latar `--accent`, Enter memilih tanpa mengirim form, Escape menutup daftar. Pilihan terpilih bercetak tebal.
  - Judul kelompok (`optgroup`) tetap tampil di daftar. Teks petunjuk memakai `--muted-foreground`.
  - Daftar melayang dengan garis `--input` dan bayangan `--shadow-menu`, tinggi maksimum 256 px, dan terbuka ke atas bila ruang di bawah isian kurang dari 280 px agar tidak menutupi tombol simpan.
  - Select asli tetap ada dan tersembunyi, sehingga nilai yang dikirim dan validasi server tidak berubah. Tanpa JavaScript, select biasa yang tampil.
- Isian kata sandi memakai tombol ikon mata di ujung kanan isian, berlabel "Tampilkan kata sandi" atau "Sembunyikan kata sandi" dengan `aria-pressed`. Ikon berganti menjadi mata dicoret saat kata sandi terlihat. Kata sandi disembunyikan lagi saat form dikirim. Tombol baru muncul bila JavaScript aktif.
- Form panjang dibagi menjadi bagian berjudul: Pendaftaran, Data pribadi, Alamat dan domisili, Predikat dan masa bakti (golongan tampil sebagai pratinjau, dihitung ulang server), Riwayat perjuangan, Dokumen. Tombol simpan melekat di bawah.
- Isian form cavet mengikuti Q-13 (FV-1 dan FV-2), bukan tampilan sistem referensi.

### Tabel dan daftar
- Pola tetap: header halaman, toolbar, tabel, footer. Komponen `x-toolbar`, `x-table`, dan penomoran `pagination.sisdavet`.
- Toolbar satu baris tanpa kartu: kotak cari (label tersembunyi, teks petunjuk di dalam kotak), filter tambahan berupa select yang pilihan pertamanya menjelaskan diri ("Semua status"), jumlah baris (15, 30, 50 baris), tombol Terapkan, tombol "Atur ulang".
- Chip filter tampil di bawah toolbar hanya bila filter aktif (kata kunci, status, jenis, provinsi). Setiap chip menulis nama dan nilai filter ("Status: Draft") dan berupa tautan yang menghapus filter itu.
- Header 40 px berlatar `--background`, teks `--muted-foreground` 12 px bobot 500 (bukan kapital). Baris 44 px, garis antarbaris `--border`, tanpa zebra, hover `--muted`.
- Kolom Aksi di paling kanan, menempel saat tabel digulir mendatar sehingga tidak pernah terpotong. Isinya tautan berlabel ("Lihat", "Ubah", "Verifikasi"), bukan ikon saja. Tabel tanpa kolom Aksi memakai `:aksi="false"`.
- Tidak ada kolom "dibuat pada". Tanggal hanya tampil bila bermakna bagi alur (tanggal pengajuan, menunggu sejak).
- Aksi hapus atau tolak tidak pernah berupa tautan di baris tabel. Aksi itu hanya ada di layar detail, di balik dialog konfirmasi.
- Footer: "Menampilkan 1 sampai 15 dari N data" dan tautan Sebelumnya dan Berikutnya. Penomoran di server.
- Keadaan kosong menyebut penyebab dan langkah berikutnya, misalnya "Belum ada cavet di satuan ini. Pilih Tambah cavet untuk memulai." Hasil pencarian kosong menyebut kata kunci dan menawarkan Atur ulang.

### Layar detail cavet dan pengajuan
- Tiga tab: Data, Dokumen, Riwayat. Tag status di samping judul.

### Layar detail veteran
- Judul berisi nama veteran tanpa tag status. Status hidup atau meninggal ditulis sebagai rincian "Status" di kartu NPV, sejajar dengan Golongan, Jenis veteran, dan Tanggal meninggal (empat kolom di layar lebar, dua kolom di layar sempit).
- Pada daftar veteran, status hidup atau meninggal tetap berupa tag di kolom Status.
- Riwayat berupa daftar vertikal: status asal ke tujuan, pelaku, waktu, catatan. Urut terbaru di atas. Baris pertama ditulis "Dibuat sebagai Draft", sama untuk cavet dan pengajuan ahli waris.
- Dokumen berupa tabel: jenis, nama berkas, ukuran, tombol "Unduh". Unduhan lewat rute berotorisasi.

### Layar verifikasi (TP-II, TP-I, juga ahli waris)
- Atas: ringkasan data dan daftar dokumen (baca saja). Bawah: panel keputusan.
- Panel keputusan berisi tombol Teruskan dan Tolak, tanpa kotak centang tanda tangan atasan (A-10, revisi PRD 1.4). Teruskan nonaktif selama masih ada kekurangan, dan daftar kekurangannya tampil di atas tombol. Tidak ada tombol Kembalikan: berkas yang salah ditolak, lalu diajukan kembali sebagai berkas baru (BR-03, revisi PRD 1.2).
- Tolak membuka dialog dengan isian Catatan penolakan (wajib). Dialog menjelaskan bahwa berkas yang ditolak tidak dapat diubah, dan TP-II mengajukannya kembali sebagai cavet baru dengan NIK yang sama (pada ahli waris: sebagai pengajuan baru).
- Berkas DITOLAK menampilkan kotak merah berisi catatan penolakan dan tautan "Daftarkan cavet baru" (pada ahli waris: "Buat pengajuan baru" yang langsung memilih veteran yang sama). Tautan hanya tampil bagi TP-II.
- FV-7 diunggah TP-I pada panel yang sama sebelum Teruskan **[Perlu Validasi Pusvet]**.

### Layar ajukan ahli waris
- Langkah 1 mencari veteran dengan NPV atau NIK. Hasilnya berupa tabel Nama, NPV, NIK, Jenis veteran, Aksi.
- Kolom Aksi berisi tautan "Pilih". Untuk veteran yang sudah memiliki pengajuan aktif atau disetujui, kolom itu berisi teks "Sudah diajukan", tag status pengajuannya, dan tautan "Lihat pengajuan", agar operator tidak memilih veteran yang pasti ditolak.

### Layar penetapan (Admin Pusat)
- Pilihan hasil: MS atau TMS (radio). Untuk MS: pilih golongan, terisi awal dengan usulan TP-II dan menampilkan teks "Usulan TP-II: ...". Untuk TMS: kolom alasan, dengan keterangan bahwa alasan hanya terlihat oleh Admin Pusat.
- Dialog konfirmasi merangkum hasil dan menyebut bahwa hasil tidak dapat diubah. NPV tampil pada pesan berhasil setelah MS tersimpan.

### Dashboard
- Baris ringkasan (`x-ringkasan`): enam kartu putih terpisah, yaitu total veteran dan lima jenis veteran (PKRI, Trikora, Dwikora, Seroja, Perdamaian). Setiap kartu berisi label 14 px, angka 30 px, dan keterangan 12 px di bawah angka (nama lengkap jenis veteran). Gaya kartu sama dengan kartu lain. Tanpa ikon, bukan kartu berwarna-warni. Angka hanya berasal dari basis data, tanpa pembulatan hias.
- Setiap angka ringkasan adalah tautan ke Data veteran yang sudah tersaring menurut jenis dan status hidup yang sama. Saat filter tahun penetapan aktif, angka tidak bertaut karena Data veteran tidak punya filter tahun dan jumlahnya akan berbeda.
- Pola ringkasan yang sama dipakai di antrean ahli waris (total, dalam proses, disetujui, ditolak), tanpa tautan.
- Kartu bertaut berganti garis saat hover; fokus papan ketik ditandai cincin pada seluruh kartu. Satu baris di layar lebar, dua atau tiga kolom di layar sedang.
- Peta sebaran provinsi berwarna bertingkat dari satu warna (`--accent` ke `--primary`), dengan legenda. Peta selalu disandingkan dengan tabel peringkat provinsi yang memuat angka sama, sebagai alternatif yang dapat dibaca dan karena peta tidak boleh sekadar pajangan.
- Filter: hidup atau meninggal, dan menurut FR-016. Pusat melihat semua provinsi, TP hanya wilayahnya.

### Halaman login
- Kartu putih di tengah layar selebar 400 px. Isi: logo dan nama sistem, judul "Masuk", Username, Kata sandi, kotak centang "Ingat saya", tombol Masuk (40 px, selebar kartu), lalu satu kalimat bahwa akun dibuat Admin Pusat.
- Tanpa gambar, tanpa header bar, tanpa akun demo.
- "Ingat saya" memakai kolom `pengguna.remember_token`. Cookie ingat milik akun yang sudah dinonaktifkan tidak berlaku (`PenggunaAktifProvider`).

### Layar Theme Guide (alat pengembang, lokal saja)
- Bukan bagian PRD dan tidak tertaut di menu. Dibuka langsung di `/theme-guide` oleh Admin Pusat saat `APP_ENV=local`.
- Kiri: isian token per grup dalam kartu (Warna utama, Warna sidebar, Warna tag status, Tipografi, Jarak, Sudut membulat, Bayangan). Setiap baris berisi label, kegunaan, nama variabel monospasi, penanda "Diubah dari bawaan", dan isian di kanan. Warna memakai pemilih warna dan kode hex, ukuran memakai angka px dengan rentang yang tertulis, font dan bayangan memakai pilihan.
- Kanan (melekat saat digulir di layar lebar): Pemeriksaan kontras berisi semua pasangan di bagian 2 dengan rasio dan tanda Lolos atau Kurang, lalu Pratinjau komponen yang memakai komponen asli (tombol, isian, tag status, tabel, pesan hasil, dialog, skala jarak, sudut, bayangan). Di bawah 1024 px kedua kolom bertumpuk.
- Perubahan dipasang langsung ke halaman, lalu disimpan otomatis 0,7 detik setelah ketikan terakhir. Status simpanan ditulis di samping tombol "Simpan sekarang" (`aria-live`). Isian tidak sah diberi garis bahaya dan tidak dikirim.
- "Kembalikan ke bawaan" memakai dialog konfirmasi karena menimpa `app.css` dan berkas ini.
- Warna peta dashboard (`App\Support\PetaProvinsi`) ditulis sebagai hex karena atribut `fill` SVG tidak membaca variabel CSS. Samakan dengan tangan bila `--accent` atau `--primary` diubah.

### Umpan balik
- Pesan hasil (flash) di atas konten, latar tint hijau untuk berhasil dan tint merah untuk gagal, bertahan sampai ditutup, tidak hilang sendiri. Satu kalimat, menyebut apa yang terjadi. Contoh: "Cavet berhasil diteruskan ke TP-I." dan "Berkas Budi Santoso ditolak. TP-II dapat mengajukannya kembali sebagai cavet baru."
- Keadaan memuat: penanda pada tombol yang sedang diproses dan tombol dinonaktifkan agar tidak terkirim dua kali.
- Kesalahan server memakai halaman sederhana yang menyebut apa yang bisa dilakukan, tanpa istilah teknis.

## 7. Teks antarmuka

- Bahasa Indonesia baku yang ringan. Kalimat pendek, kata kerja aktif, istilah konsisten: cavet, veteran, NPV, TP-I, TP-II, Admin Pusat, ahli waris.
- Tanpa tanda seru, emoji, atau gaya promosi. Tidak ada klaim, testimoni, atau statistik yang tidak berasal dari data sistem.
- Galat memberi tahu penyebab dan perbaikan. Contoh: "NIK harus 16 digit angka." bukan "Input tidak valid."
- Galat aturan yang diperiksa server tampil di bawah kolom yang bersangkutan, sama seperti galat format, dan isian lain tetap terisi. Contoh pada kolom NIK form ahli waris: "NIK ahli waris tidak boleh sama dengan NIK veteran."
- Data contoh seeder berupa data fiktif yang jelas fiktif. Jangan memakai nama atau NIK nyata.

## 8. Aksesibilitas

- Kontras mengikuti tabel di bagian 2. Cincin fokus 2 px `--ring` dengan jarak 2 px, selalu terlihat.
- `--input` (`#D1D5DB`) di atas putih berkontras di bawah 3:1. Isian tetap dikenali lewat label di atasnya dan latar putih di atas latar halaman, tetapi catatan ini perlu diingat bila Pusvet meminta audit WCAG 1.4.11.
- Semua fungsi dapat dijalankan dengan papan ketik. Urutan tab mengikuti urutan visual. Dialog memerangkap fokus dan mengembalikannya saat ditutup.
- Status tidak pernah hanya berupa warna. Galat form diumumkan lewat `aria-describedby`. Tabel memakai `th` dengan `scope`.
- Hormati `prefers-reduced-motion`. Gerak hanya transisi 150 ms untuk fokus, hover, dan dialog.

## 9. Token untuk Tailwind

Tailwind v4 membaca token dari CSS. `resources/css/app.css` berisi:

1. Blok `:root` pertama: token warna bergaya shadcn (`--background`, `--primary`, `--muted-foreground`, `--sidebar-*`, dan seterusnya) serta `--radius`.
2. Blok `:root` kedua: warna tag status (`--status-draft` sampai `--status-ms`, masing-masing dengan `-foreground`), sudut dan bayangan kartu (`--radius-kartu`, `--shadow-kartu`), dan bayangan lapisan.
5. Utilitas `@utility kartu`: satu kelas untuk semua kartu.
3. Blok `@theme`: keluarga huruf, skala huruf, satuan jarak.
4. Blok `@theme inline`: jembatan ke kelas Tailwind (`--color-primary: var(--primary)`, `--radius-md: var(--radius)`, `--radius-sm: 2px`). Karena `inline`, kelas memakai `var()` langsung sehingga perubahan token berlaku tanpa mengubah kelas.

Token dapat diubah lewat halaman Theme Guide di `/theme-guide`. Halaman ini alat pengembang di luar PRD: hanya terdaftar saat `APP_ENV=local`, hanya untuk Admin Pusat, dan tidak ada tautannya di menu. Setiap simpanan menulis nilai baru ke `app.css` dan menulis ulang bagian di antara penanda `tema:mulai` dan `tema:selesai` di bagian 2 berkas ini. Jangan mengubah isi di antara penanda itu dengan tangan karena akan ditimpa. Setelah mengubah token, jalankan `npm run build` sebelum deploy.

Komponen Blade yang dipakai ulang: `x-status-tag`, `x-button`, `x-field`, `x-table`, `x-toolbar`, `x-ringkasan`, `x-dialog`, `x-flash`, `x-page-header`, `x-logo`. Jangan menulis kelas warna mentah di halaman. Pakai token.

## 10. Yang diambil dan yang ditinggalkan dari tampilan Pusvet

Diambil: identitas merah, sidebar menu per modul, ringkasan per jenis veteran, bilah filter dan pencarian di atas tabel, peta sebaran provinsi. Sejak PRD versi 1.1 juga: filter pada data veteran, tombol Unduh Excel, Unduh CSV, dan Cetak / PDF pada data veteran (tombol sekunder di kanan atas), ubin ringkasan jumlah pengajuan di halaman ahli waris, dan filter tahun penetapan di dashboard.

Ditinggalkan: header bergradien merah terang (dan sejak redesain Desember 2026, header bar apa pun), label form di kiri, menu tanpa label, tombol ekspor Copy dan Word. Excel memakai pustaka OpenSpout, PDF lewat halaman cetak dan dialog cetak browser, dan isian form yang tidak ada di PRD.

## 11. Dilarang

Hero atau banner promosi, gradien, kaca buram, emoji pada antarmuka, ilustrasi dekoratif, kartu bersarang, lencana "baru" atau "beta", angka dan testimoni karangan, animasi masuk berlebihan, ikon tanpa label, judul semua kapital, teks abu-abu di bawah rasio kontras 4,5.

## 12. Cek sebelum menyatakan layar selesai

1. Memakai kerangka dan komponen yang sama dengan layar sejenis.
2. Semua status alur (cavet dan pengajuan) tampil sebagai tag status bertulisan. Pengecualian: status hidup atau meninggal di detail veteran ditulis sebagai rincian (lihat Layar detail veteran).
3. Keadaan kosong, memuat, galat, dan nonaktif sudah ditangani. Halaman daftar mengikuti pola header, toolbar, tabel, footer, dan kolom Aksi tidak terpotong.
4. Dapat dioperasikan dengan papan ketik, fokus terlihat.
5. Tidak ada warna atau ukuran mentah di luar token.
6. Teks tanpa emoji, tanda seru, atau angka karangan.
7. Laporan anti-slop (PASS atau FAIL) disertakan di ringkasan sprint.
