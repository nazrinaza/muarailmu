<?php

// Simpan emel newsletter dalam CSV di LUAR public_html, supaya tiada URL yang boleh membukanya.
declare(strict_types=1);

const HAD_SEJAM = 10;      // setiap pelawat
const HAD_JUMLAH = 20000;  // supaya bot tidak memenuhkan hosting

function balas(int $kod, bool $ok, string $mesej): never
{
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        http_response_code($kod);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['ok' => $ok, 'mesej' => $mesej], JSON_UNESCAPED_UNICODE);
    } else {
        header('Location: ./?langgan='.($ok ? 'ok' : 'ralat').'#berita', true, 303);
    }
    exit;
}

const TERIMA_KASIH = 'Terima kasih. Emel anda sudah disimpan.';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ./', true, 303);
    exit;
}
if (! in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin', ['same-origin', 'none'], true)) {
    balas(403, false, 'Sila hantar borang daripada laman Muara Ilmu.');
}
if (($_POST['laman_web'] ?? '') !== '') {
    balas(200, true, TERIMA_KASIH); // perangkap bot
}

$emel = is_string($_POST['emel'] ?? null) ? strtolower(trim($_POST['emel'])) : '';
// Mesti bermula dengan huruf atau nombor: Excel menganggap =, +, - dan @ sebagai formula.
if (strlen($emel) > 190 || ! filter_var($emel, FILTER_VALIDATE_EMAIL) || ! preg_match('/^[a-z0-9]/', $emel)) {
    balas(422, false, 'Emel ini tidak lengkap. Contoh: nama@contoh.com');
}

umask(0077);
$folder = dirname(__DIR__).'/muarailmu-data';
$gagal = 'Emel tidak dapat disimpan sekarang. Sila cuba sebentar lagi.';

if ((! is_dir($folder) && ! @mkdir($folder, 0700)) || ! ($fail = @fopen("$folder/newsletter.csv", 'c+')) || ! flock($fail, LOCK_EX)) {
    error_log('newsletter: folder data tidak boleh ditulis');
    balas(500, false, $gagal);
}

// Had kadar di bawah kunci yang sama. IP disimpan sebagai cincangan bergaram, dan dibuang setiap jam.
$jam = date('YmdH');
$had = json_decode((string) @file_get_contents("$folder/had.json"), true);
if (! is_array($had) || ($had['jam'] ?? '') !== $jam) {
    $had = ['jam' => $jam, 'garam' => bin2hex(random_bytes(16)), 'kira' => []];
}
$siapa = hash('sha256', $had['garam'].($_SERVER['REMOTE_ADDR'] ?? ''));
$had['kira'][$siapa] = ($had['kira'][$siapa] ?? 0) + 1;
file_put_contents("$folder/had.json", json_encode($had));
if ($had['kira'][$siapa] > HAD_SEJAM) {
    balas(429, false, 'Terlalu banyak cubaan. Sila cuba lagi selepas satu jam.');
}

$bilangan = 0;
while (($baris = fgetcsv($fail, null, ',', '"', '')) !== false) {
    if (($baris[0] ?? '') === $emel) {
        balas(200, true, TERIMA_KASIH); // jawapan sama, supaya tiada siapa boleh menyemak emel orang lain
    }
    $bilangan++;
}
if ($bilangan > HAD_JUMLAH) {
    error_log('newsletter: had jumlah dicapai');
    balas(500, false, $gagal);
}

$ok = $bilangan > 0 || fputcsv($fail, ['emel', 'tarikh', 'persetujuan'], ',', '"', '') !== false;
$masa = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')))->format('Y-m-d H:i:s');
$ok = $ok && fputcsv($fail, [$emel, $masa, 'Berita Muara Ilmu sahaja'], ',', '"', '') !== false && fflush($fail);

$ok ? balas(200, true, TERIMA_KASIH) : balas(500, false, $gagal);
