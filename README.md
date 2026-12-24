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
| `GET /api/v1/laporan/buku-pembantu`, `/laporan/buku-pembantu/pilihan` | `View:BukuPembantu` |
| `GET /api/v1/laporan/banding-billing` | `View:BandingBilling` |
| `GET /api/v1/akun` | `ViewAny:Account` |
| `GET /api/v1/billing`, `/billing/pilihan` | `ViewAny:BillingNota` |
| `GET /api/v1/piutang` | `ViewAny:Receivable` |
| `GET /api/v1/hutang` | `ViewAny:Payable` |
| `GET /api/v1/periode` | `View:ClosePeriod` |
| `GET /api/v1/pemetaan/penjamin` | `ViewAny:PenjaminAkun` |
| `GET /api/v1/pemetaan/debitur` | `ViewAny:DebiturAkun` |

Delapan belas rute, enam belas izin: dua pasang berbagi hak dengan rute pilihannya.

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

Tidak ada yang menjaganya secara otomatis. Spec ini ditulis tangan dari
`routes/api.php` dan controller-nya pada 22 Desember 2026, dan akan menyimpang begitu
rute berubah tanpa ada yang menyentuh berkas ini.

Kalau nanti terasa perlu, pembangkit spec dari rute Laravel bisa dipasang — tetapi
keterangan yang paling berharga di sini (null bukan nol, tarif bukan pendapatan,
subtotal campuran tidak punya angka sah) tidak bisa dibangkitkan dari kode. Itu harus
tetap ditulis orang.
