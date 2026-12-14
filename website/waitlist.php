<?php

declare(strict_types=1);

/*
 * Pingfox Cloud waitlist.
 *
 * Saves e-mails to data/waitlist.csv (one row per address, duplicates ignored).
 * The data/ folder is blocked from the web by data/.htaccess; download the
 * file from your hosting file manager and open it in Excel.
 *
 * Answers JSON to fetch() requests and redirects normal form posts back to
 * the page with ?joined=1.
 */

const DATA_DIR = __DIR__.'/data';
const CSV_FILE = DATA_DIR.'/waitlist.csv';
const RATE_FILE = DATA_DIR.'/rate.json';
const MAX_PER_IP_PER_HOUR = 5;

$wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function respond(bool $ok, string $message, int $status = 200): never
{
    global $wantsJson;

    if (! $wantsJson) {
        header('Location: ./'.($ok ? '?joined=1' : '').'#waitlist', true, 303);
        exit;
    }

    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => $ok, 'message' => $message]);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: ./#waitlist', true, 303);
    exit;
}

// Bots fill the hidden "website" field; pretend it worked.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    respond(true, 'Thanks!');
}

$email = strtolower(trim((string) ($_POST['email'] ?? '')));

if ($email === '' || strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    respond(false, 'Please enter a valid e-mail address.', 422);
}

if (! is_dir(DATA_DIR) && ! mkdir(DATA_DIR, 0750, true)) {
    respond(false, 'The waitlist is not available right now.', 500);
}

// Simple per-IP limit, stored as hashed IPs so no raw addresses are kept.
$ip = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
$now = time();
$rate = is_file(RATE_FILE) ? (json_decode((string) file_get_contents(RATE_FILE), true) ?: []) : [];
$rate = array_filter($rate, fn ($hits) => is_array($hits) && max($hits) > $now - 3600);
$hits = array_values(array_filter($rate[$ip] ?? [], fn ($t) => $t > $now - 3600));

if (count($hits) >= MAX_PER_IP_PER_HOUR) {
    respond(false, 'Too many tries. Please wait a bit and try again.', 429);
}

$hits[] = $now;
$rate[$ip] = $hits;
file_put_contents(RATE_FILE, json_encode($rate), LOCK_EX);

$handle = fopen(CSV_FILE, 'c+');

if ($handle === false) {
    respond(false, 'The waitlist is not available right now.', 500);
}

flock($handle, LOCK_EX);

$exists = false;
$isEmpty = fstat($handle)['size'] === 0;

while (($row = fgetcsv($handle, escape: '')) !== false) {
    if (($row[0] ?? null) === $email) {
        $exists = true;
        break;
    }
}

if (! $exists) {
    fseek($handle, 0, SEEK_END);

    if ($isEmpty) {
        fputcsv($handle, ['email', 'joined_at'], escape: '');
    }

    fputcsv($handle, [$email, gmdate('Y-m-d H:i:s').' UTC'], escape: '');
}

flock($handle, LOCK_UN);
fclose($handle);

respond(true, 'You’re on the list.');
