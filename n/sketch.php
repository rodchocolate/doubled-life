<?php
// Receive <32 KB vector stroke JSON from a 2.8" CYD pad, render anti-aliased
// PNG Original via PHP GD, run Gemini Flash Vision OCR for Transcript, and
// save isolated per-pad under ../../doubled_notes_state/<pad>/.
header('Content-Type: application/json');

$cfg = @include __DIR__ . '/config.php';
$pad = preg_replace('/[^a-zA-Z0-9_-]/', '', $_GET['pad'] ?? '');
if (!$cfg || !$pad || empty($cfg['pads'][$pad])) {
    http_response_code(404); echo json_encode(['ok' => false, 'error' => 'unknown pad']); exit;
}
$pconf = $cfg['pads'][$pad];
$tok = $_SERVER['HTTP_X_PAD_TOKEN'] ?? ($_GET['token'] ?? '');
if (!hash_equals($pconf['write_token'] ?? '', $tok)) {
    http_response_code(403); echo json_encode(['ok' => false, 'error' => 'forbidden']); exit;
}

$state_root = dirname(__DIR__, 2) . '/doubled_notes_state/' . $pad;
$notes_file = $state_root . '/notes.json';

if (($_SERVER['REQUEST_METHOD'] ?? 'POST') === 'GET') {
    $limit = max(1, min(30, intval($_GET['limit'] ?? 15)));
    $notes = is_file($notes_file) ? (json_decode(file_get_contents($notes_file), true) ?: []) : [];
    $out = [];
    foreach (array_slice($notes, 0, $limit) as $n) {
        $out[] = [
            'id' => strval($n['id'] ?? ''),
            'date' => strval($n['date'] ?? ''),
            'title' => strval($n['title'] ?? ''),
            'transcript' => strval($n['transcript'] ?? ''),
        ];
    }
    echo json_encode(['ok' => true, 'notes' => $out]);
    exit;
}

$raw = file_get_contents('php://input');
if (!$raw || strlen($raw) > 65536) {
    http_response_code(400); echo json_encode(['ok' => false, 'error' => 'bad payload']); exit;
}
$data = json_decode($raw, true);
if (!is_array($data) || empty($data['strokes']) || !is_array($data['strokes'])) {
    http_response_code(400); echo json_encode(['ok' => false, 'error' => 'no strokes']); exit;
}

$sw = max(64, min(800, intval($data['w'] ?? 240)));
$sh = max(64, min(800, intval($data['h'] ?? 240)));
$scale = 2;
$W = $sw * $scale;
$H = $sh * $scale;

$im = imagecreatetruecolor($W, $H);
imagesavealpha($im, false);
$bg = imagecolorallocate($im, 248, 246, 241);
$ink = imagecolorallocate($im, 22, 16, 30);
$grid = imagecolorallocate($im, 234, 229, 218);
imagefilledrectangle($im, 0, 0, $W, $H, $bg);
for ($gy = 48; $gy < $H; $gy += 48) {
    imageline($im, 0, $gy, $W, $gy, $grid);
}
imagesetthickness($im, 4);

foreach ($data['strokes'] as $stroke) {
    if (!is_array($stroke) || count($stroke) < 1) continue;
    $prev = null;
    foreach ($stroke as $pt) {
        if (!is_array($pt) || count($pt) < 2) continue;
        $x = intval($pt[0]) * $scale;
        $y = intval($pt[1]) * $scale;
        if ($prev !== null) {
            imageline($im, $prev[0], $prev[1], $x, $y, $ink);
        }
        imagefilledellipse($im, $x, $y, 5, 5, $ink);
        $prev = [$x, $y];
    }
}

$state_root = dirname(__DIR__, 2) . '/doubled_notes_state/' . $pad;
$orig_dir = $state_root . '/originals';
if (!is_dir($orig_dir)) { @mkdir($orig_dir, 0700, true); }

$id = date('Ymd_His') . '_' . bin2hex(random_bytes(3));
$png_name = $id . '.png';
$png_path = $orig_dir . '/' . $png_name;
imagepng($im, $png_path, 6);
imagedestroy($im);

// Gemini Flash Vision OCR for Transcript
$transcript = '';
$title = 'Note ' . date('M j H:i');
$api_key = $cfg['gemini_api_key'] ?? '';
if ($api_key && is_file($png_path)) {
    $b64 = base64_encode(file_get_contents($png_path));
    $payload = [
        'contents' => [[
            'parts' => [
                ['text' => 'Transcribe any handwritten text or briefly describe this stylus sketch. Return strict JSON: {"title": "short 2-5 word title", "transcript": "exact transcribed text or concise sketch description"}.'],
                ['inline_data' => ['mime_type' => 'image/png', 'data' => $b64]],
            ],
        ]],
        'generationConfig' => ['responseMimeType' => 'application/json', 'temperature' => 0.1],
    ];
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . urlencode($api_key);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 20,
    ]);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code === 200 && $resp) {
        $jr = json_decode($resp, true);
        $txt = $jr['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $parsed = json_decode($txt, true);
        if (is_array($parsed)) {
            $title = trim(strval($parsed['title'] ?? $title)) ?: $title;
            $transcript = trim(strval($parsed['transcript'] ?? ''));
        } elseif ($txt) {
            $transcript = trim($txt);
        }
    }
}

$notes_file = $state_root . '/notes.json';
$notes = is_file($notes_file) ? (json_decode(file_get_contents($notes_file), true) ?: []) : [];
array_unshift($notes, [
    'id' => $id,
    'ts' => time(),
    'date' => date('Y-m-d H:i'),
    'title' => $title,
    'transcript' => $transcript ?: '(sketch)',
    'img' => $png_name,
]);
$notes = array_slice($notes, 0, 200);
file_put_contents($notes_file, json_encode($notes, JSON_PRETTY_PRINT), LOCK_EX);

echo json_encode(['ok' => true, 'id' => $id, 'title' => $title, 'transcript' => $transcript]);
