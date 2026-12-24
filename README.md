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

Supaya bisa dibuka dari komputer lain di jaringan, ikat ke semua antarmuka — bukan ke
loopback saja, yang jadi bawaan `php -S localhost:8008`:

```bash
php -S 0.0.0.0:8008
```

Lalu dari mesin lain: `http://<ip-pc>:8008`. Kalau servernya jalan tapi tetap tidak
terbuka, biasanya Windows Firewall — port 8008 perlu diizinkan untuk profil jaringan
privat.

### Menautkan langsung ke satu endpoint

Host dipilih lewat query string, operation lewat hash:

```
http://<ip-pc>:8008/?host=akuntansi#/Laporan/neraca
```

Hash-nya milik Swagger UI (`#/<tag>/<operationId>`), jadi pemilih host tidak boleh ikut
memakainya. Keduanya pernah berebut alamat yang sama dan deep link-nya selalu kalah,
karena pemilih host menimpa hash satu baris sebelum Swagger UI sempat membacanya.
Bentuk lama `#akuntansi` masih dikenali supaya tautan yang terlanjur disebar tidak mati.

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
| `GET /api/v1/laporan/buku-pembantu` | `View:BukuPembantu` |
| `GET /api/v1/laporan/buku-pembantu/pilihan` | `View:BukuPembantu` |
| `GET /api/v1/laporan/banding-billing` | `View:BandingBilling` |
| `GET /api/v1/akun` | `ViewAny:Account` |
| `GET /api/v1/billing` | `ViewAny:BillingNota` |
| `GET /api/v1/billing/pilihan` | `ViewAny:BillingNota` |
| `GET /api/v1/piutang` | `ViewAny:Receivable` |
| `GET /api/v1/hutang` | `ViewAny:Payable` |
| `GET /api/v1/periode` | `View:ClosePeriod` |
| `GET /api/v1/pemetaan/penjamin` | `ViewAny:PenjaminAkun` |
| `GET /api/v1/pemetaan/debitur` | `ViewAny:DebiturAkun` |

Delapan belas rute, enam belas izin: dua pasang berbagi hak dengan rute pilihannya.

Tabel ini **diperiksa mesin**, bukan dirawat dengan ingatan — lihat `bin/periksa-rute.php`
di bawah.

Akun layanan hanya diberi izin yang benar-benar dipakai pemanggilnya. **Jangan memakai
akun pengguna super**: ia melewati seluruh pemeriksaan izin lewat `Gate::before`,
sehingga pembatasan di tabel ini tidak berarti apa-apa.

### Menerbitkan token akun layanan

Akun layanan dibuat tersendiri — bukan akun orang, dan **bukan akun pengguna super**.
Di `tinker` aplikasi akuntansi:

```php
$svc = App\Models\User::create([
    'name'     => 'HMS Service',
    'email'    => 'hms-service@rsb.local',
    'password' => bcrypt(Illuminate\Support\Str::random(40)),
]);

// Daftar PENUH keenam belas. Beri hanya yang benar-benar dipakai pemanggilnya —
// yang tidak dipakai, hapus barisnya. Menambahkan semuanya "supaya aman" justru
// kebalikannya.
$svc->givePermissionTo([
    'View:Neraca', 'View:LabaRugi', 'View:NeracaSaldo', 'View:NeracaLajur',
    'View:CashFlow', 'View:BukuBesar', 'View:AgingReport', 'View:BukuPembantu',
    'View:BandingBilling', 'View:ClosePeriod',
    'ViewAny:Account', 'ViewAny:BillingNota', 'ViewAny:Receivable',
    'ViewAny:Payable', 'ViewAny:PenjaminAkun', 'ViewAny:DebiturAkun',
]);

$svc->createToken('hms_services')->plainTextToken;
```

Sebelum tokennya dipakai, buktikan pembatasannya memang hidup:

```php
$svc->getRoleNames();       // harus kosong
$svc->can('View:Neraca');   // true
$svc->can('ViewAny:User');  // HARUS false
```

Baris terakhir itu yang menentukan. Kalau balas `true`, akunnya kena `Gate::before` dan
seluruh tabel izin di atas tidak berarti apa-apa. Itu sudah dua kali terjadi, dan
dua-duanya baru ketahuan belakangan — peringatan saja ternyata tidak cukup, jadi
tesnya ditulis di sini.

Ability Sanctum (`['read']` dan sejenisnya) **tidak** memeriksa apa-apa di sini: rutenya
memakai middleware `can:`, yang jalannya lewat Gate, bukan `ability:`.

Mengganti token: `App\Models\User::find(<id akun layanan>)->tokens()->delete()`, lalu
terbitkan yang baru. Token lama tetap berlaku sampai dihapus, jadi menerbitkan pengganti
saja tidak mencabut yang lama.

## Menjaga spec tetap sejalan dengan kodenya

Spec ini ditulis **tangan** dari `routes/api.php` dan controller-nya, dan akan
menyimpang begitu rute berubah tanpa ada yang menyentuh berkas ini. Dua penjaga
menutup dua arah yang berbeda.

### Daftar rute dan izinnya

```bash
php bin/periksa-rute.php ../akutansi-rsb2/routes/api.php
```

Mengadu daftar path dan izinnya di **tiga** tempat: `routes/api.php`, `x-izin` di spec,
dan tabel izin di README ini. Tiga, bukan dua, karena tabel itulah yang paling mudah
ditinggalkan dan yang paling sering dibaca orang.

Keluar 0 kalau ketiganya sama, 1 kalau ada yang meleset, 2 kalau berkasnya sendiri
tidak terbaca — termasuk kalau ada path di spec yang lupa diberi `x-izin`. Pembacaan
yang gagal berhenti dengan galat alih-alih menyamar jadi temuan, karena penjaga yang
sesekali berbunyi palsu akan diabaikan, dan penjaga yang diabaikan sama saja dengan
tidak ada.

Tidak menyentuh database, tidak perlu token, tidak perlu jaringan. Argumennya boleh
dikosongkan kalau `akutansi-rsb2` ada di sebelah repo ini.

Dibuktikan bisa merah pada tujuh keadaan: rute lahir, rute hilang, izin satu rute
berubah, prefix versi naik, satu baris hilang dari tabel README, `x-izin` hilang dari
spec, dan berkas rute tidak ada.

### Bentuk responsnya

Dari sisi HMS, dan dijalankan di sana:

```
hms-services -env-file .env check-accounting-contracts -account-id <id akun>
```

Mengadu setiap kontrak dengan aplikasi akuntansi yang sedang berjalan, dan melaporkan
tiga arah: medan yang dikirim tapi tidak dikenal, medan yang diharapkan tapi tidak
dikirim, dan `null` yang dijawab dengan nilai. Keluarannya jalur dan hitungan saja,
tanpa satu pun nilai, jadi aman ditempel ke mana pun.

**Cakupannya tidak penuh,** dan itu perlu diingat: ia memeriksa empat belas kontrak atas
tiga belas rute — yang dipakai HMS. Lima rute (`/piutang`, `/hutang`, `/periode`, dan
kedua `/pemetaan`) belum dipakai siapa pun, jadi tidak ada struct untuk diadu. Untuk
kelimanya, `periksa-rute.php` adalah satu-satunya yang berbunyi.

### Yang tidak bisa dijaga mesin

Keterangan yang paling berharga di repo ini — null bukan nol, tarif bukan pendapatan,
subtotal campuran tidak punya angka sah, selisih nol menurut susunan bukan menurut
pemeriksaan — tidak bisa dibangkitkan dari kode maupun diperiksa olehnya. Itu tetap
harus ditulis orang, dan tetap bagian yang paling mahal kalau hilang.
