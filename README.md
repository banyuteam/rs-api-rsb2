# API RSU Banyumanik 2 — dokumentasi terpadu

Satu tempat untuk membaca seluruh REST API rumah sakit, **dipisah menurut host server
API-nya**. Situs statis: tidak ada backend, tidak ada langkah build, tidak ada
dependensi yang harus dipasang.

## Menjalankan

Halaman ini membaca `hosts.json` lewat `fetch`, dan peramban menolak itu dari
`file://`. Jadi perlu dilayani lewat HTTP — apa saja bisa:

```bash
php -S localhost:8008      # PHP sudah ada di mesin Laragon
# atau
npx serve
```

Lalu buka `http://localhost:8008`.

## Isi

| Host | Pemilik | Spec |
|---|---|---|
| Aplikasi Akuntansi RSB2 | Tim Akuntansi | `openapi/akuntansi-rsb2.yaml` |
| API Khanza | Tim Khanza | **belum ada** |

## Menambah host

Dua langkah, dan `index.html` tidak perlu disentuh:

1. Taruh berkas OpenAPI-nya di `openapi/`.
2. Tambah satu entri di `hosts.json`.

Host yang `spec`-nya `null` tetap muncul di daftar, ditandai belum tersedia. Itu
disengaja: host yang hilang dari daftar tidak bisa dibedakan dari host yang tidak ada.

## Apa yang dibutuhkan dari pemilik API lain

Supaya sebuah API bisa masuk ke sini, yang diperlukan:

- Daftar endpoint: method dan path.
- Bentuk request dan response, beserta contohnya.
- Cara autentikasinya.
- Base URL per lingkungan.

Kalau sudah ada berkas OpenAPI/Swagger-nya, itu saja sudah cukup — tinggal ditaruh.

## Dua hal yang disengaja

**"Try it out" dimatikan.** Tombol itu menembak server sungguhan dari halaman
dokumentasi, dengan token yang tertempel di halaman itu. Untuk API yang membaca data
pasien, satu klik di sini adalah satu pembacaan produksi. Menyalakannya perlu keputusan
tersendiri dan server non-produksi, bukan sekadar menghapus satu baris di
`index.html` — walaupun memang satu baris.

**Swagger UI disimpan di repo, bukan diambil dari CDN.** Jaringan rumah sakit tidak
selalu bisa keluar, dan dokumentasi yang kosong saat internet mati bukan dokumentasi.
Berkasnya di `assets/`, Swagger UI 5.36.0, lisensinya ikut di
`assets/LICENSE-swagger-ui.txt`.

## Aturan isi

**Tidak ada token sungguhan di repo ini.** Contoh autentikasi memakai placeholder.
Token akuntansi yang sedang berlaku tinggal di konfigurasi lingkungan `hms_services`,
tidak di repo mana pun.

**Contoh request dan response memakai data sintetis.** Tidak ada nomor rawat, NIK, nama
pasien atau nilai tagihan orang sungguhan — repo ini dibaca banyak orang dan riwayatnya
tidak bisa dicabut.

**Tidak ada alamat server internal dan tidak ada nominal rupiah sungguhan.** Repo ini
berstatus publik. Angka yang perlu disebut ditulis sebagai perbandingan atau proporsi
(mis. rasio 1,55), bukan nominal; alamat server ditulis sebagai placeholder dan nilai
sebenarnya tinggal di konfigurasi lingkungan pemanggilnya.

**Nama orang tidak ditulis, yang ditulis perannya.** Pemilik API disebut sebagai tim.

## Izin di API akuntansi

Tiap endpoint berdiri sendiri. Izin Neraca tidak membuka Laba Rugi.

| Endpoint | Izin |
|---|---|
| `GET /api/v1/laporan/neraca` | `View:Neraca` |
| `GET /api/v1/laporan/laba-rugi` | `View:LabaRugi` |
| `GET /api/v1/laporan/neraca-saldo` | `View:NeracaSaldo` |
| `GET /api/v1/laporan/neraca-lajur` | `View:NeracaLajur` |
| `GET /api/v1/laporan/cash-flow` | `View:CashFlow` |
| `GET /api/v1/laporan/buku-besar` | `View:BukuBesar` |
| `GET /api/v1/laporan/aging` | `View:AgingReport` |
| `GET /api/v1/akun` | `ViewAny:Account` |
| `GET /api/v1/billing`, `/billing/pilihan` | `ViewAny:BillingNota` |
| `GET /api/v1/laporan/banding-billing` | `View:BandingBilling` |

Akun layanan hanya diberi izin yang benar-benar dipakai pemanggilnya. **Jangan memakai
akun pengguna super**: ia melewati seluruh pemeriksaan izin lewat `Gate::before`,
sehingga pembatasan di tabel ini tidak berarti apa-apa.

## Menjaga spec tetap sejalan dengan kodenya

Spec ini ditulis tangan dari `routes/api.php` dan controller-nya pada 22 Desember 2026.
Supaya rute yang berubah tidak lewat tanpa ketahuan, daftar endpoint di spec dibandingkan
dengan potret rute aplikasinya:

```bash
php skrip/cek-rute.php
```

Skrip itu menyebut endpoint yang hanya ada di satu sisi. Kode keluarnya 0 kalau cocok, 1
kalau ada yang berbeda, 2 kalau tidak bisa diperiksa.

**Setiap kali `routes/api.php` berubah, perbarui potretnya.** Jalankan di folder aplikasi
akuntansi, lalu salin berkas hasilnya ke `rute/akuntansi-rsb2.json` di repo ini:

```bash
php artisan route:list --path=api --json > akuntansi-rsb2.json
```

Dua batasnya:

- **Yang dibandingkan adalah potret, bukan aplikasi yang sedang berjalan.** Kalau potretnya
  tidak diperbarui, skrip tetap melaporkan cocok.
- **Yang dibandingkan hanya method dan path.** Parameter, bentuk response dan izin yang
  berubah tidak akan ketahuan.

Host lain ikut diperiksa kalau entrinya di `hosts.json` punya `rute`. Host tanpa `rute`
dilewati, dan skrip menyebutkannya.

Kalau nanti terasa perlu, pembangkit spec dari rute Laravel bisa dipasang — tetapi
keterangan yang paling berharga di sini (null bukan nol, tarif bukan pendapatan,
subtotal campuran tidak punya angka sah) tidak bisa dibangkitkan dari kode. Itu harus
tetap ditulis orang.
