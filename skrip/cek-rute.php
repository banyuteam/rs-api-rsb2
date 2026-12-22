<?php

/**
 * Membandingkan path di spec OpenAPI dengan potret rute Laravel yang disimpan di repo ini.
 *
 *     php skrip/cek-rute.php
 *
 * Yang diperiksa: setiap host di hosts.json yang punya `spec` dan `rute`.
 * Potret rute dibuat di repo aplikasinya: php artisan route:list --path=api --json
 *
 * Kode keluar: 0 cocok, 1 ada yang berbeda, 2 tidak bisa diperiksa.
 */

// `php -S` melayani seluruh folder repo; skrip ini bukan halaman.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

const METODE = ['get', 'post', 'put', 'patch', 'delete', 'options', 'head', 'trace'];

// Laravel menambahkan HEAD ke setiap GET, dan OPTIONS bukan sesuatu yang didokumentasikan.
const METODE_DIABAIKAN = ['HEAD', 'OPTIONS'];

function baca(string $relatif): string
{
    $berkas = dirname(__DIR__) . '/' . $relatif;
    if (!is_file($berkas)) {
        throw new RuntimeException("$relatif tidak ada.");
    }
    $isi = file_get_contents($berkas);

    // `>` di Windows PowerShell 5 menulis UTF-16.
    if (str_starts_with($isi, "\xFF\xFE")) {
        $isi = iconv('UTF-16LE', 'UTF-8', substr($isi, 2));
    }

    return preg_replace('/^\xEF\xBB\xBF/', '', $isi);
}

function bacaJson(string $relatif): array
{
    $data = json_decode(baca($relatif), true);
    if (!is_array($data)) {
        throw new RuntimeException("$relatif bukan JSON yang sah.");
    }

    return $data;
}

/** Nama parameter tidak dibandingkan: {id} dan {akun?} menunjuk tempat yang sama. */
function kunci(string $metode, string $path): string
{
    return strtoupper($metode) . ' ' . preg_replace('/\{[^}]*\}/', '{}', '/' . trim($path, '/'));
}

/**
 * Hanya membaca bagian `paths:` dari YAML, dengan indentasi dua spasi seperti spec di
 * repo ini, supaya tidak perlu ekstensi atau pustaka YAML. Baris yang tidak dikenali
 * menghentikan pemeriksaan: melewatinya diam-diam berarti melaporkan cocok yang palsu.
 *
 * @return array<string, string> kunci => "GET /api/..."
 */
function dariSpec(string $relatif): array
{
    $hasil = [];
    $diPaths = false;
    $path = null;

    foreach (preg_split('/\R/', baca($relatif)) as $i => $baris) {
        if (trim($baris) === '' || ltrim($baris)[0] === '#') {
            continue;
        }
        if ($baris[0] !== ' ') {
            $diPaths = preg_match('/^paths:\s*(#.*)?$/', $baris) === 1;
            continue;
        }
        if (!$diPaths) {
            continue;
        }

        $indentasi = strspn($baris, ' ');
        if ($indentasi > 4) {
            continue;
        }
        if ($indentasi === 2 && preg_match('~^  ([\'"]?)(/[^\'"\s]*)\1:\s*(#.*)?$~', $baris, $cocok)) {
            $path = $cocok[2];
            continue;
        }
        if ($indentasi === 4 && $path !== null && preg_match('/^    ([a-z]+):/', $baris, $cocok)) {
            if (in_array($cocok[1], METODE, true)) {
                $hasil[kunci($cocok[1], $path)] = strtoupper($cocok[1]) . ' ' . $path;
                continue;
            }
            if (in_array($cocok[1], ['parameters', 'summary', 'description', 'servers'], true)) {
                continue;
            }
        }

        throw new RuntimeException("$relatif baris " . ($i + 1) . ' tidak dikenali: ' . trim($baris));
    }

    if ($hasil === []) {
        throw new RuntimeException("$relatif tidak memuat satu pun endpoint.");
    }

    return $hasil;
}

/** @return array<string, string> kunci => "GET /api/..." */
function dariRute(string $relatif): array
{
    $hasil = [];

    foreach (bacaJson($relatif) as $rute) {
        if (!is_string($rute['uri'] ?? null) || !is_string($rute['method'] ?? null)) {
            throw new RuntimeException("$relatif bukan keluaran `php artisan route:list --json`.");
        }
        // --path=api mencocokkan "api" di mana saja, jadi rute seperti docs/api ikut terbawa.
        if (!str_starts_with(ltrim($rute['uri'], '/'), 'api/')) {
            continue;
        }
        foreach (array_diff(explode('|', $rute['method']), METODE_DIABAIKAN) as $metode) {
            $hasil[kunci($metode, $rute['uri'])] = $metode . ' /' . ltrim($rute['uri'], '/');
        }
    }

    if ($hasil === []) {
        throw new RuntimeException("$relatif tidak memuat satu pun rute api/.");
    }

    return $hasil;
}

function cetak(string $judul, array $daftar): void
{
    if ($daftar === []) {
        return;
    }
    sort($daftar);
    echo "  $judul\n";
    foreach ($daftar as $satu) {
        echo "    $satu\n";
    }
}

$keluar = 0;
$diperiksa = 0;

try {
    $hosts = bacaJson('hosts.json')['hosts'] ?? [];
} catch (RuntimeException $e) {
    echo $e->getMessage(), "\n";
    exit(2);
}

foreach ($hosts as $host) {
    echo $host['nama'], "\n";

    if (empty($host['spec']) || empty($host['rute'])) {
        echo '  Dilewati: ', empty($host['spec']) ? '`spec`' : '`rute`', " belum diisi di hosts.json.\n\n";
        continue;
    }

    $diperiksa++;

    try {
        $spec = dariSpec($host['spec']);
        $rute = dariRute($host['rute']);
    } catch (RuntimeException $e) {
        echo '  TIDAK BISA DIPERIKSA: ', $e->getMessage(), "\n\n";
        $keluar = 2;
        continue;
    }

    $hanyaRute = array_diff_key($rute, $spec);
    $hanyaSpec = array_diff_key($spec, $rute);

    if ($hanyaRute === [] && $hanyaSpec === []) {
        echo '  Cocok: ', count($spec), " endpoint, dibandingkan dengan potret {$host['rute']}.\n\n";
        continue;
    }

    cetak('Hanya ada di rute, belum ditulis di spec:', $hanyaRute);
    cetak('Hanya ada di spec, rutenya tidak ada:', $hanyaSpec);
    echo "\n";
    $keluar = max($keluar, 1);
}

if ($diperiksa === 0) {
    echo "Tidak ada host yang diperiksa.\n";
    $keluar = 2;
}

exit($keluar);
