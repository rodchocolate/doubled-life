<?php
// Private per-hub Stylus & Text Notepad at doubled.life/n/hub<N>/pad
// Isolated per hub (starts blank for every gift unit), auto-unlocks via dl_hub_<hub> cookie.
$hub = isset($_GET['hub']) ? strtolower(preg_replace('/[^a-z0-9_-]/i', '', $_GET['hub'])) : 'hub2';
if ($hub === '') $hub = 'hub2';
$hubNum = preg_replace('/^hub/i', '', $hub);
$hubLabel = $hubNum !== '' ? "Hub {$hubNum} Notepad" : 'Notepad';

$salt = 'doubled-hub-v1';
$cookieName = "dl_hub_{$hub}";
$cookieVal = hash('sha256', "{$salt}:ok:{$hub}");
$unlocked = (isset($_COOKIE[$cookieName]) && hash_equals($cookieVal, (string)$_COOKIE[$cookieName]));

if (!$unlocked) {
    header("Location: /n/{$hub}/");
    exit;
}

$state_root = dirname(__DIR__, 2) . '/doubled_notes_state/' . $hub;
if (!is_dir($state_root)) { @mkdir($state_root, 0700, true); }
$notes_file = $state_root . '/notes.json';
$img_dir = $state_root . '/imgs';
if (!is_dir($img_dir)) { @mkdir($img_dir, 0700, true); }

// Serve saved sketch image
if (isset($_GET['img'])) {
    $fn = basename(preg_replace('/[^a-zA-Z0-9_.-]/', '', (string)$_GET['img']));
    $fp = $img_dir . '/' . $fn;
    if ($fn !== '' && is_file($fp)) {
        header('Content-Type: image/png');
        header('Cache-Control: private, max-age=86400');
        readfile($fp);
        exit;
    }
    http_response_code(404);
    exit;
}

$notes = is_file($notes_file) ? (json_decode(file_get_contents($notes_file), true) ?: []) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id'])) {
        $did = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$_POST['delete_id']);
        $kept = [];
        foreach ($notes as $n) {
            if (($n['id'] ?? '') === $did) {
                if (!empty($n['img'])) { @unlink($img_dir . '/' . basename($n['img'])); }
            } else {
                $kept[] = $n;
            }
        }
        file_put_contents($notes_file, json_encode($kept, JSON_PRETTY_PRINT), LOCK_EX);
        header("Location: /n/{$hub}/pad");
        exit;
    }

    $text = trim((string)($_POST['text'] ?? ''));
    $pngData = (string)($_POST['sketch_png'] ?? '');
    $imgName = '';
    if (strpos($pngData, 'data:image/png;base64,') === 0) {
        $raw = base64_decode(substr($pngData, 22), true);
        if ($raw !== false && strlen($raw) > 200 && strlen($raw) < 2000000) {
            $imgName = 's_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.png';
            file_put_contents($img_dir . '/' . $imgName, $raw, LOCK_EX);
        }
    }
    if ($text !== '' || $imgName !== '') {
        array_unshift($notes, [
            'id' => 'n_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)),
            'ts' => gmdate('Y-m-d H:i') . ' UTC',
            'text' => $text,
            'img' => $imgName,
        ]);
        $notes = array_slice($notes, 0, 100);
        file_put_contents($notes_file, json_encode($notes, JSON_PRETTY_PRINT), LOCK_EX);
    }
    header("Location: /n/{$hub}/pad");
    exit;
}

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= htmlspecialchars($hubLabel, ENT_QUOTES) ?></title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
  background: #493657;
  color: #f5f2fa;
  font-family: -apple-system, BlinkMacSystemFont, "Helvetica Neue", Arial, sans-serif;
  padding: 14px 14px 40px;
}
.wrap { max-width: 720px; margin: 0 auto; display: flex; flex-direction: column; gap: 14px; }
header {
  display: flex; justify-content: space-between; align-items: center;
  border-bottom: 1.5px solid #9788bf; padding-bottom: 8px;
}
header h1 { font-family: Georgia, serif; font-weight: 400; font-size: 22px; }
.back {
  padding: 6px 12px; border: 1px solid #9aa1c1; color: #f5f2fa; text-decoration: none;
  font-family: ui-monospace, monospace; font-size: 12px;
}
.pad-box {
  background: #503d42; border: 1px solid rgba(154,161,193,0.4); padding: 12px;
  display: flex; flex-direction: column; gap: 10px;
}
canvas {
  width: 100%; height: 220px; background: #faf8ff; border: 1.5px solid #9788bf;
  touch-action: none; display: block; cursor: crosshair;
}
textarea {
  width: 100%; min-height: 62px; padding: 10px; font-size: 15px;
  background: #2b2033; color: #fff; border: 1px solid #9aa1c1; resize: vertical;
}
.row { display: flex; gap: 10px; }
.btn {
  flex: 1; padding: 11px; font-family: ui-monospace, monospace; font-size: 13px;
  font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; border: none; cursor: pointer;
}
.btn-save { background: #9788bf; color: #18111f; }
.btn-clr { background: #2b2033; color: #f5f2fa; border: 1px solid #9aa1c1; flex: 0 0 100px; }
.note {
  background: #3a2b44; border: 1px solid rgba(154,161,193,0.35); padding: 12px;
  display: flex; flex-direction: column; gap: 8px;
}
.note-meta {
  display: flex; justify-content: space-between; align-items: center;
  font-family: ui-monospace, monospace; font-size: 11px; opacity: 0.72;
}
.note img { max-width: 100%; background: #faf8ff; border: 1px solid #9788bf; }
.note-txt { white-space: pre-wrap; font-size: 15px; line-height: 1.45; }
.del { background: none; border: 1px solid #ff8c8c; color: #ff8c8c; padding: 2px 8px; font-size: 11px; cursor: pointer; }
.empty { text-align: center; opacity: 0.7; padding: 18px; font-size: 14px; }
</style>
</head>
<body>
<div class="wrap">
  <header>
    <h1><?= htmlspecialchars($hubLabel, ENT_QUOTES) ?></h1>
    <a class="back" href="/n/<?= htmlspecialchars($hub, ENT_QUOTES) ?>/">← HUB</a>
  </header>

  <form class="pad-box" method="post" id="padForm">
    <canvas id="cv"></canvas>
    <input type="hidden" name="sketch_png" id="sketchPng">
    <textarea name="text" placeholder="Type a note (optional) or draw above with stylus/finger..."></textarea>
    <div class="row">
      <button type="button" class="btn btn-clr" id="clrBtn">Clear</button>
      <button type="submit" class="btn btn-save">Save Note</button>
    </div>
  </form>

  <?php if (empty($notes)): ?>
    <div class="empty">No notes yet — draw or type above and tap Save Note.</div>
  <?php else: ?>
    <?php foreach ($notes as $n): ?>
      <article class="note">
        <div class="note-meta">
          <span><?= htmlspecialchars($n['ts'] ?? '', ENT_QUOTES) ?></span>
          <form method="post" style="display:inline">
            <input type="hidden" name="delete_id" value="<?= htmlspecialchars($n['id'] ?? '', ENT_QUOTES) ?>">
            <button class="del" type="submit">Delete</button>
          </form>
        </div>
        <?php if (!empty($n['img'])): ?>
          <img src="/n/<?= htmlspecialchars($hub, ENT_QUOTES) ?>/pad?img=<?= urlencode($n['img']) ?>" alt="sketch">
        <?php endif; ?>
        <?php if (!empty($n['text'])): ?>
          <div class="note-txt"><?= htmlspecialchars($n['text'], ENT_QUOTES) ?></div>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<script>
const cv = document.getElementById('cv');
const ctx = cv.getContext('2d');
let drawing = false, dirty = false;

function resizeCanvas() {
  const r = cv.getBoundingClientRect();
  const dpr = Math.min(window.devicePixelRatio || 1, 2);
  cv.width = Math.max(300, Math.floor(r.width * dpr));
  cv.height = Math.max(180, Math.floor(r.height * dpr));
  ctx.scale(dpr, dpr);
  ctx.lineWidth = 3;
  ctx.lineCap = 'round';
  ctx.lineJoin = 'round';
  ctx.strokeStyle = '#18111f';
}
resizeCanvas();

function pt(e) {
  const r = cv.getBoundingClientRect();
  return { x: e.clientX - r.left, y: e.clientY - r.top };
}
cv.addEventListener('pointerdown', e => {
  drawing = true; dirty = true;
  cv.setPointerCapture(e.pointerId);
  const p = pt(e);
  ctx.beginPath(); ctx.moveTo(p.x, p.y);
});
cv.addEventListener('pointermove', e => {
  if (!drawing) return;
  const p = pt(e);
  ctx.lineTo(p.x, p.y); ctx.stroke();
});
cv.addEventListener('pointerup', () => { drawing = false; });
cv.addEventListener('pointercancel', () => { drawing = false; });

document.getElementById('clrBtn').onclick = () => {
  ctx.clearRect(0, 0, cv.width, cv.height);
  dirty = false;
};
document.getElementById('padForm').addEventListener('submit', () => {
  if (dirty) document.getElementById('sketchPng').value = cv.toDataURL('image/png');
});
</script>
</body>
</html>
