<?php
// Serve rendered Original PNG ONLY to an authenticated session for this pad.
$cfg = @include __DIR__ . '/config.php';
$pad = preg_replace('/[^a-zA-Z0-9_-]/', '', $_GET['pad'] ?? '');
$f   = basename($_GET['f'] ?? '');
if (!$cfg || !$pad || !$f || empty($cfg['pads'][$pad])) {
    http_response_code(404); exit;
}

$TTL = 86400;
session_name('NOTES_' . strtoupper($pad));
session_set_cookie_params([
    'lifetime' => $TTL,
    'path' => '/n/' . $pad,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
if (($_SESSION['auth_pad'] ?? '') !== $pad || (time() - ($_SESSION['auth_at'] ?? 0)) > $TTL) {
    http_response_code(403); exit;
}

$path = dirname(__DIR__, 2) . '/doubled_notes_state/' . $pad . '/originals/' . $f;
if (!is_file($path)) { http_response_code(404); exit; }
header('Content-Type: image/png');
header('Cache-Control: private, max-age=3600');
readfile($path);
