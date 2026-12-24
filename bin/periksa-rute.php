#!/usr/bin/env php
<?php

declare(strict_types=1);

/*
|------------------------------------------------------------------------------
| Penjaga kecocokan: routes/api.php — spec — tabel README
|------------------------------------------------------------------------------
|
| Spec di repo ini ditulis TANGAN dari `routes/api.php`. Ia akan diam-diam
| keliru begitu ada rute berubah tanpa ada yang menyentuh berkas ini, dan
| ketahuannya dengan cara yang paling mahal: seseorang memanggil endpoint yang
| sudah tidak ada.
|
| `check-accounting-contracts` di sisi HMS sudah menjaga BENTUK RESPONS, tapi
| hanya untuk rute yang memang dipakai HMS, dan ia tidak tahu apa-apa tentang
| rute yang lahir atau hilang. Lima rute tidak dipakai siapa pun; tidak ada
| yang akan berteriak kalau mereka berubah.
|
| Yang diperiksa di sini: daftar path dan izinnya, di TIGA tempat sekaligus —
| rutenya, spec, dan tabel di README. Tiga, bukan dua, karena tabel README
| adalah yang paling mudah ditinggalkan dan yang paling sering dibaca orang.
|
| Tidak menyentuh database, tidak perlu token, tidak perlu jaringan.
|
|   php bin/periksa-rute.php [path/ke/routes/api.php]
|
| Keluar 0 kalau ketiganya sama, 1 kalau ada yang meleset, 2 kalau berkasnya
| sendiri tidak bisa dibaca.
*/

const SPEC   = __DIR__ . '/../openapi/akuntansi-rsb2.yaml';
const README = __DIR__ . '/../README.md';

/** Prefix yang dipasang Laravel sendiri untuk berkas rute api, di luar `prefix()` di dalamnya. */
const PREFIX_API = '/api';

function mati(string $pesan): never
{
    fwrite(STDERR, "periksa-rute: {$pesan}\n");
    exit(2);
}

function baca(string $path): string
{
    $isi = @file_get_contents($path);

    if ($isi === false) {
        mati("tidak bisa membaca {$path}");
    }

    return $isi;
}

/**
 * Path dan izin menurut `routes/api.php`.
 *
 * Versinya dibaca dari `prefix()`, tidak ditulis tetap di sini: menaikkan v1 ke
 * v2 adalah persis jenis perubahan yang penjaga ini ada untuk menangkap.
 *
 * @return array<string, string>
 */
function dariRute(string $isi): array
{
    if (preg_match("/->prefix\('([^']+)'\)/", $isi, $m) !== 1) {
        mati('tidak menemukan prefix() di berkas rute');
    }

    $prefix = PREFIX_API . '/' . trim($m[1], '/');

    // Rute dan middleware-nya bisa terpisah beberapa baris, dan di antaranya
    // ada komentar. Dicocokkan sebagai satu pola supaya izin milik rute lain
    // tidak ikut tertarik.
    $pola = "/Route::get\(\s*'([^']+)'.*?->middleware\('can:([^']+)'\)/s";

    if (preg_match_all($pola, $isi, $cocok, PREG_SET_ORDER) === 0) {
        mati('tidak menemukan satu pun Route::get di berkas rute');
    }

    $hasil = [];

    foreach ($cocok as $c) {
        $hasil[$prefix . '/' . ltrim($c[1], '/')] = $c[2];
    }

    return $hasil;
}

/**
 * Path dan `x-izin` menurut spec.
 *
 * Dibaca baris per baris, bukan dengan pustaka YAML: repo ini tidak punya
 * toolchain dan tidak boleh butuh satu. Supaya pembacaan yang gagal tidak
 * menyamar jadi temuan, setiap keadaan yang tidak diharapkan berhenti dengan
 * galat — path tanpa `x-izin` termasuk.
 *
 * @return array<string, string>
 */
function dariSpec(string $isi): array
{
    $baris  = preg_split('/\R/', $isi) ?: [];
    $dalam  = false;
    $path   = null;
    $hasil  = [];

    foreach ($baris as $b) {
        if (preg_match('/^paths:\s*$/', $b) === 1) {
            $dalam = true;
            continue;
        }

        if (! $dalam) {
            continue;
        }

        // Kunci tingkat atas berikutnya menutup blok paths.
        if (preg_match('/^\S/', $b) === 1) {
            break;
        }

        if (preg_match('#^  (/\S*):\s*$#', $b, $m) === 1) {
            $path          = $m[1];
            $hasil[$path]  = null;
            continue;
        }

        if ($path !== null && preg_match('/^      x-izin:\s*(\S+)\s*$/', $b, $m) === 1) {
            $hasil[$path] = $m[1];
        }
    }

    if ($hasil === []) {
        mati('tidak menemukan satu pun path di spec — pembacaannya yang rusak, bukan spec-nya');
    }

    foreach ($hasil as $p => $izin) {
        if ($izin === null) {
            mati("path {$p} di spec tidak punya x-izin");
        }
    }

    /** @var array<string, string> $hasil */
    return $hasil;
}

/**
 * Path dan izin menurut tabel di README.
 *
 * @return array<string, string>
 */
function dariReadme(string $isi): array
{
    $hasil = [];

    foreach (preg_split('/\R/', $isi) ?: [] as $b) {
        if (preg_match('/^\|\s*`GET\s+(.+?)`\s*\|\s*`([^`]+)`\s*\|/', $b, $m) !== 1) {
            continue;
        }

        foreach (preg_split('/`?\s*,\s*`?/', $m[1]) ?: [] as $p) {
            $p = trim($p, " `\t");

            if ($p !== '') {
                $hasil[$p] = $m[2];
            }
        }
    }

    if ($hasil === []) {
        mati('tidak menemukan tabel izin di README — pembacaannya yang rusak');
    }

    return $hasil;
}

/**
 * @param  array<string, string>  $kiri
 * @param  array<string, string>  $kanan
 * @return list<string>
 */
function bandingkan(array $kiri, string $namaKiri, array $kanan, string $namaKanan): array
{
    ksort($kiri);
    ksort($kanan);

    $keluhan = [];

    foreach (array_diff_key($kiri, $kanan) as $p => $_) {
        $keluhan[] = "{$p} ada di {$namaKiri}, tidak ada di {$namaKanan}";
    }

    foreach (array_diff_key($kanan, $kiri) as $p => $_) {
        $keluhan[] = "{$p} ada di {$namaKanan}, tidak ada di {$namaKiri}";
    }

    foreach (array_intersect_key($kiri, $kanan) as $p => $izin) {
        if ($izin !== $kanan[$p]) {
            $keluhan[] = "{$p} dijaga {$izin} menurut {$namaKiri}, {$kanan[$p]} menurut {$namaKanan}";
        }
    }

    return $keluhan;
}

$berkasRute = $argv[1] ?? __DIR__ . '/../../akutansi-rsb2/routes/api.php';

if (! is_file($berkasRute)) {
    mati(
        "berkas rute tidak ada: {$berkasRute}\n"
        . "           sebutkan letaknya: php bin/periksa-rute.php path/ke/routes/api.php"
    );
}

$rute   = dariRute(baca($berkasRute));
$spec   = dariSpec(baca(SPEC));
$readme = dariReadme(baca(README));

printf("rute   : %2d path  (%s)\n", count($rute), $berkasRute);
printf("spec   : %2d path\n", count($spec));
printf("README : %2d path\n\n", count($readme));

$keluhan = array_merge(
    bandingkan($rute, 'rute', $spec, 'spec'),
    bandingkan($spec, 'spec', $readme, 'README'),
);

if ($keluhan === []) {
    echo "ketiganya sama.\n";
    exit(0);
}

foreach (array_unique($keluhan) as $k) {
    echo "  {$k}\n";
}

printf("\n%d tidak cocok.\n", count(array_unique($keluhan)));
exit(1);
