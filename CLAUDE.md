# CLAUDE.md

Situs statis dokumentasi REST API RSU Banyumanik 2, dipisah menurut host server API,
untuk pengembang internal. Tanpa backend, tanpa langkah build. Diminta Mas Erfan
(pemilik proyek HMS) pada 22 Desember 2026, tetapi **bukan bagian dari proyek HMS**.

Jawab dan tulis dalam bahasa Indonesia, termasuk pesan commit.

Isi berkas, cara menambah host, dan tabel izin ada di `README.md`. Berkas ini memuat
keputusan yang mudah dibalik tanpa sengaja, beserta sebabnya.

## Keputusan yang sudah diambil

Jangan dibalik tanpa membahasnya dulu dengan pemilik repo.

### 1. "Try it out" dimatikan

`supportedSubmitMethods: []` di `index.html`. Kendali yang jadi mati karenanya (isian
parameter, tombol Authorize, tombol Execute) disembunyikan lewat CSS di berkas yang sama.

- **Sebabnya:** tombol itu menembak server sungguhan dari halaman dokumentasi, dengan
  token yang tertempel di halaman itu. Untuk API Khanza nanti, satu klik berarti satu
  pembacaan data pasien produksi.
- **Kenapa disembunyikan:** kendali yang tidak bisa dipakai lebih membingungkan daripada
  tidak ada kendali. Isian yang hilang itu bukan bug.
- Menyalakannya perlu keputusan tersendiri dan server non-produksi.

### 2. Swagger UI disimpan di repo, bukan dari CDN

Jaringan rumah sakit tidak selalu bisa keluar, dan dokumentasi yang kosong saat internet
mati bukan dokumentasi. Jadi jangan menambah skrip, gaya, atau font dari luar. Berkasnya
di `assets/`, versi 5.36.0, dan tidak disunting tangan.

### 3. Tidak ada token dan tidak ada data pasien sungguhan

Contoh memakai placeholder dan data sintetis: tidak ada nomor rawat, NIK, nama pasien,
atau nilai tagihan orang sungguhan. Repo ini dibaca banyak orang dan riwayatnya tidak
bisa dicabut, jadi menghapusnya di commit berikutnya tidak menolong.

### 4. Spec ditulis tangan, bukan dibangkitkan dari rute Laravel

Keterangan paling berharga di `openapi/` tidak bisa dibangkitkan dari kode. Kalau spec
diubah atau dirapikan, keterangan ini harus tetap ada:

- **`null` bukan nol.** Pada nilai klaim, `null` berarti klaimnya belum kembali. Mencetak
  0 memberi tahu pembaca bahwa BPJS tidak membayar apa pun.
- **`subtotal_campuran: true` berarti barisnya tidak punya angka sah.** Saldonya `null`
  dan dicetak sebagai tanda pisah.
- **Saldo tidak boleh dijumlahkan lintas arah.** Tiap saldo adalah besaran pada arah
  normal akunnya, sehingga akumulasi penyusutan akan *menambah* total aset.
- **Tarif bukan pendapatan,** dan selisihnya bukan kekurangan bayar. Untuk pasien BPJS,
  itu beda tarif rumah sakit dengan paket INA-CBG.

## Menjaga spec sejalan dengan rute

Spec bisa menyimpang diam-diam begitu rute di aplikasi akuntansi berubah. Yang boleh
diperiksa mesin adalah **daftar path-nya**; keterangannya tetap ditulis orang.

Repo ini tidak membaca repo lain. Bahan pembandingnya adalah keluaran
`php artisan route:list --path=api --json` yang disimpan sebagai berkas di sini dan
diperbarui saat rute berubah. Keadaan terkini penjaganya ada di `README.md`.

## Yang menunggu

Spec API Khanza dari Mas Wiwid. Entrinya sudah ada di `hosts.json` dengan `spec: null`,
dan sengaja tetap tampil sebagai belum tersedia: host yang hilang dari daftar tidak bisa
dibedakan dari host yang tidak ada. Begitu berkasnya datang, taruh di `openapi/` dan isi
`spec`-nya. `index.html` tidak perlu disentuh.

## Cara kerja

- Claude membuat cabang dan push ke `origin` (`banyuteam/rs-api-rsb2`). **Jangan push ke
  `main` langsung.**
- Pemilik repo yang merge, menjalankan, lalu push ke dua remote: `origin` (banyuteam) dan
  `team` (`khoirul-muallif/rs-api-rsb2`).
- Di sesi Claude, pasang hanya `banyuteam/rs-api-rsb2`. Salinan `khoirul-muallif` bernama
  folder sama, dan memasang keduanya membuat push gagal.
- Halaman diperiksa oleh orang: `php -S localhost:8008` di folder repo, lalu buka
  `http://localhost:8008`. Kalau tampilannya belum dilihat siapa pun, katakan terus
  terang bahwa itu belum terbukti dan minta diperiksa.
- Keputusan baru dicatat di berkas ini **beserta sebabnya**. Pengetahuan yang cuma hidup
  di percakapan akan hilang, dan sesi berikutnya bisa membalikkannya tanpa tahu.
