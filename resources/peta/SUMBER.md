# Sumber peta provinsi

Berkas `provinsi-38.json` berisi batas 38 provinsi Indonesia dalam bentuk path SVG untuk peta dashboard (FR-016).

## Atribusi

- Data asal: "Indonesia GeoJSON & TopoJSON Maps (38 Provinces)" oleh Deny Herianto,
  https://github.com/denyherianto/indonesia-geojson-topojson-maps-with-38-provinces
  (berkas `GeoJSON/indonesia-38-provinces.geojson`, diunduh 4 Desember 2026).
- Lisensi data: Creative Commons Attribution 4.0 International (CC BY 4.0),
  https://creativecommons.org/licenses/by/4.0/
- Catatan dari sumber: batas wilayah mungkin diturunkan dari sumber pihak ketiga. Peta ini hanya ilustrasi sebaran, bukan batas wilayah resmi.

## Perubahan yang dilakukan

1. Koordinat lintang dan bujur diproyeksikan ke bidang datar (equirectangular) dengan lebar 1000 satuan.
2. Garis disederhanakan dengan algoritma Douglas-Peucker (toleransi 0,45 satuan) dan pulau yang sangat kecil dibuang.
3. Koordinat dibulatkan satu angka di belakang koma.
4. Kunci tiap provinsi diganti menjadi nama provinsi sesuai tabel `provinsi` (dari `data/npv_wilayah.csv`).
   Tiga nama dipetakan manual: `D.I. YOGYAKARTA` ke Daerah Istimewa Yogyakarta, `NTT` ke Nusa Tenggara Timur, `NTB` ke Nusa Tenggara Barat.
   Properti kode provinsi dari sumber tidak dipakai. Pencocokan memakai nama, bukan `kode_npv`.
