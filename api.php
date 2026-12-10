<?php
// API sederhana: menyimpan catatan keuangan ke data/keuangan.json (PHP 7.4+)
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

const DATA_FILE = __DIR__ . '/data/keuangan.json';
const CATS = ['Makan', 'Main', 'Nonton', 'Jajan', 'Ke pasar', 'Lainnya'];

function out($d, $code = 200) {
    http_response_code($code);
    echo json_encode($d, JSON_UNESCAPED_UNICODE);
    exit;
}

// Buka file dengan kunci agar dua permintaan tidak saling menimpa.
function open_locked($mode) {
    $fp = @fopen(DATA_FILE, 'c+');
    if (!$fp || !flock($fp, $mode)) out(['error' => 'Folder data tidak bisa diakses. Cek izin tulis.'], 500);
    return $fp;
}

function read_db($fp) {
    rewind($fp);
    $j = json_decode((string) stream_get_contents($fp), true);
    $entries = is_array($j['entries'] ?? null) ? $j['entries'] : [];
    $budget = (int) ($j['settings']['budget'] ?? 0);
    return ['entries' => $entries, 'settings' => ['budget' => max(0, $budget)]];
}

function with_object($db) {
    if (!$db['entries']) $db['entries'] = new stdClass(); // {} bukan []
    return $db;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $fp = open_locked(LOCK_SH);
    $db = read_db($fp);
    flock($fp, LOCK_UN); fclose($fp);
    out(with_object($db));
}

if ($method !== 'POST') out(['error' => 'Metode tidak didukung.'], 405);
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') === false) out(['error' => 'Content-Type harus application/json.'], 415);

$raw = file_get_contents('php://input', false, null, 0, 200001);
if ($raw === false || strlen($raw) > 200000) out(['error' => 'Data terlalu besar.'], 413);
$in = json_decode($raw, true);
if (!is_array($in)) out(['error' => 'JSON tidak valid.'], 400);

$action = $in['action'] ?? '';
$fp = open_locked(LOCK_EX);
$db = read_db($fp);

if ($action === 'save') {
    $date = (string) ($in['date'] ?? '');
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        out(['error' => 'Tanggal tidak valid.'], 400);
    }
    $items = $in['items'] ?? [];
    if (!is_array($items) || count($items) > 200) out(['error' => 'Terlalu banyak item.'], 400);
    $clean = [];
    foreach ($items as $it) {
        $cat = $it['cat'] ?? '';
        $amt = $it['amount'] ?? 0;
        if (!in_array($cat, CATS, true) || !is_numeric($amt) || $amt < 1 || $amt > 10000000000) {
            out(['error' => 'Jenis atau jumlah tidak valid.'], 400);
        }
        $note = preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string) ($it['note'] ?? ''));
        $clean[] = ['cat' => $cat, 'amount' => (int) $amt, 'note' => mb_substr(trim((string) $note), 0, 200)];
    }
    if ($clean) $db['entries'][$date] = $clean; else unset($db['entries'][$date]);
    ksort($db['entries']);
} elseif ($action === 'settings') {
    $b = $in['budget'] ?? 0;
    if (!is_numeric($b) || $b < 0 || $b > 1000000000000) out(['error' => 'Batas tidak valid.'], 400);
    $db['settings']['budget'] = (int) $b;
} else {
    out(['error' => 'Aksi tidak dikenal.'], 400);
}

ftruncate($fp, 0);
rewind($fp);
fwrite($fp, json_encode(with_object($db), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
fflush($fp);
flock($fp, LOCK_UN); fclose($fp);
out(['ok' => true]);
