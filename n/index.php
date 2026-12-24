<?php
// Fenced Personal Notes Board for a single gifted 2.8" CYD pad.
// 1FA: 6-digit rotating TOTP code displayed on the pad header -> 24h session.
require_once __DIR__ . '/totp.php';

$cfg = @include __DIR__ . '/config.php';
$pad = preg_replace('/[^a-zA-Z0-9_-]/', '', $_GET['pad'] ?? '');
if (!$cfg || !$pad || empty($cfg['pads'][$pad])) {
    http_response_code(404); exit('not found');
}
$pconf = $cfg['pads'][$pad];
$state_root = dirname(__DIR__, 2) . '/doubled_notes_state/' . $pad;
if (!is_dir($state_root)) { @mkdir($state_root, 0700, true); }

$TTL = 86400; // 24 hours
session_name('NOTES_' . strtoupper($pad));
session_set_cookie_params([
    'lifetime' => $TTL,
    'path' => '/n/' . $pad,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
ini_set('session.gc_maxlifetime', (string)$TTL);
session_start();

if (($_SESSION['auth_pad'] ?? '') === $pad && (time() - ($_SESSION['auth_at'] ?? 0)) > $TTL) {
    session_unset();
}

// Allow seamless unlock when opened from an already-unlocked Doubled Hub (hub1, hub2, ...)
// AND accept the same 4-digit Hub pairing code on the lock screen for cross-device access.
$hubSalt = 'doubled-hub-v1';
$hubUnlocked = false;
foreach ($_COOKIE as $ck => $cv) {
    if (preg_match('/^dl_hub_(hub[0-9]+)$/', $ck, $hm)) {
        if (hash_equals(hash('sha256', "{$hubSalt}:ok:{$hm[1]}"), (string)$cv)) {
            $hubUnlocked = true;
            break;
        }
    }
}
if ($hubUnlocked && ($_SESSION['auth_pad'] ?? '') !== $pad) {
    $_SESSION['auth_pad'] = $pad;
    $_SESSION['auth_at'] = time();
}

function notes_hub_code_verify(string $input, string $salt): bool {
    $clean = preg_replace('/\D+/', '', $input);
    if (strlen($clean) !== 4) return false;
    $step = intdiv(time(), 7200);
    for ($n = 1; $n <= 20; $n++) {
        $h = "hub{$n}";
        $stable = str_pad((string)(abs(crc32("{$salt}:{$h}")) % 9000 + 1000), 4, '0', STR_PAD_LEFT);
        $cur = str_pad((string)(abs(crc32("{$salt}:{$h}:{$step}")) % 9000 + 1000), 4, '0', STR_PAD_LEFT);
        $prev = str_pad((string)(abs(crc32("{$salt}:{$h}:" . ($step - 1))) % 9000 + 1000), 4, '0', STR_PAD_LEFT);
        if (hash_equals($stable, $clean) || hash_equals($cur, $clean) || hash_equals($prev, $clean)) {
            return true;
        }
    }
    return false;
}

$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rl_file = $state_root . '/rl_' . md5($ip) . '.json';
$rl = is_file($rl_file) ? (json_decode(file_get_contents($rl_file), true) ?: ['fails' => 0, 'until' => 0]) : ['fails' => 0, 'until' => 0];
$locked = time() < ($rl['until'] ?? 0);
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['code']) && !$locked) {
        if (notes_totp_verify($pconf['totp_secret'], $_POST['code']) || notes_hub_code_verify((string)$_POST['code'], $hubSalt)) {
            $_SESSION['auth_pad'] = $pad;
            $_SESSION['auth_at'] = time();
            file_put_contents($rl_file, json_encode(['fails' => 0, 'until' => 0]), LOCK_EX);
        } else {
            $rl['fails']++;
            if ($rl['fails'] >= 6) { $rl['until'] = time() + 900; $rl['fails'] = 0; }
            file_put_contents($rl_file, json_encode($rl), LOCK_EX);
            $err = 'invalid';
        }
    } elseif (isset($_POST['delete_id']) && ($_SESSION['auth_pad'] ?? '') === $pad) {
        $did = preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['delete_id']);
        $nf = $state_root . '/notes.json';
        if (is_file($nf)) {
            $notes = json_decode(file_get_contents($nf), true) ?: [];
            $kept = [];
            foreach ($notes as $n) {
                if (($n['id'] ?? '') === $did) {
                    if (!empty($n['img'])) { @unlink($state_root . '/originals/' . basename($n['img'])); }
                } else {
                    $kept[] = $n;
                }
            }
            file_put_contents($nf, json_encode($kept, JSON_PRETTY_PRINT), LOCK_EX);
        }
        header('Location: /n/' . rawurlencode($pad));
        exit;
    }
}

$authed = ($_SESSION['auth_pad'] ?? '') === $pad;
$notes = [];
if ($authed) {
    $nf = $state_root . '/notes.json';
    if (is_file($nf)) {
        $notes = json_decode(file_get_contents($nf), true) ?: [];
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="kansei-light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Notes</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
:root {
  --serif: Georgia, "Iowan Old Style", serif;
  --sans: -apple-system, BlinkMacSystemFont, "Helvetica Neue", Arial, sans-serif;
  --mono: ui-monospace, SFMono-Regular, Menlo, monospace;
}
body { min-height: 100vh; padding: 22px 18px 60px; line-height: 1.45; }
.wrap { max-width: 980px; margin: 0 auto; display: flex; flex-direction: column; gap: 22px; }
header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: 10px; padding-bottom: 12px; }
h1 { font-size: 28px; font-weight: 400; letter-spacing: 0.03em; }
.tbar { display: flex; flex-wrap: wrap; gap: 6px; }
.tbtn { padding: 5px 10px; border: 1px solid currentColor; background: transparent; color: inherit; cursor: pointer; font-size: 12px; }
.search { width: 100%; max-width: 340px; padding: 8px 11px; font: inherit; font-size: 14px; border: 1px solid currentColor; background: rgba(255,255,255,0.12); color: inherit; }
.grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 18px; }
.card { display: flex; flex-direction: column; gap: 10px; padding: 14px; }
.card img { width: 100%; height: auto; border: 1px solid rgba(0,0,0,0.18); background: #f8f6f1; }
.ctop { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; }
.ctitle { font-size: 17px; }
.cdate { font-family: var(--mono); font-size: 11px; opacity: 0.72; }
.ctext { font-family: var(--sans); font-size: 13.5px; white-space: pre-wrap; }
.del { align-self: flex-end; font-family: var(--mono); font-size: 11px; opacity: 0.6; background: none; border: none; color: inherit; cursor: pointer; }
.del:hover { opacity: 1; }
.gate { min-height: 82vh; display: grid; place-items: center; padding: 20px 14px; }
.gwrap { width: 100%; max-width: 380px; display: flex; flex-direction: column; gap: 16px; }
.gbox { width: 100%; padding: 24px 20px; display: flex; flex-direction: column; gap: 14px; }
.gbox input { width: 100%; padding: 10px; font-family: var(--mono); font-size: 22px; letter-spacing: 0.25em; text-align: center; }
.gbox button { padding: 10px; cursor: pointer; font: inherit; }
.err { font-family: var(--mono); font-size: 12px; }
.setup { width: 100%; padding: 16px 18px; font-family: var(--sans); font-size: 13px; line-height: 1.5; }
.setup h2 { font-family: var(--serif); font-size: 16px; margin-bottom: 8px; }
.setup h3 { font-size: 12px; text-transform: uppercase; letter-spacing: 0.06em; margin: 12px 0 4px; opacity: 0.85; }
.setup ol { padding-left: 18px; display: flex; flex-direction: column; gap: 4px; }
.setup code { font-family: var(--mono); font-size: 12px; padding: 1px 4px; background: rgba(0,0,0,0.14); }

html[data-theme="kansei-light"] body { background: #9788bf; color: #18111f; font-family: var(--serif); }
html[data-theme="kansei-light"] header { border-bottom: 1.5px solid #493657; }
html[data-theme="kansei-light"] .card, html[data-theme="kansei-light"] .gbox, html[data-theme="kansei-light"] .setup { background: #9aa1c1; border: 1px solid rgba(73,54,87,0.45); border-top: 2.5px solid #493657; }
html[data-theme="kansei-light"] .tbtn.active, html[data-theme="kansei-light"] .gbox button { background: #493657; color: #f6f4fa; border-color: #493657; }

html[data-theme="kansei-dark"] body { background: #493657; color: #f5f2fa; font-family: var(--serif); }
html[data-theme="kansei-dark"] header { border-bottom: 1.5px solid #9788bf; }
html[data-theme="kansei-dark"] .card, html[data-theme="kansei-dark"] .gbox { background: #503d42; border: 1px solid rgba(154,161,193,0.4); border-top: 2.5px solid #9788bf; }
html[data-theme="kansei-dark"] .tbtn.active, html[data-theme="kansei-dark"] .gbox button { background: #9788bf; color: #18111f; border-color: #9788bf; }

html[data-theme="nion"] body { background: #06060b; color: #f5f5ff; font-family: var(--sans); }
html[data-theme="nion"] header { border-bottom: 1.5px solid #ff4fd8; }
html[data-theme="nion"] .card, html[data-theme="nion"] .gbox { background: #0d0d16; border: 1.5px solid #39f0ff; box-shadow: 0 0 12px -4px #39f0ff; }
html[data-theme="nion"] .tbtn.active, html[data-theme="nion"] .gbox button { background: #ff4fd8; color: #06060b; border-color: #ff4fd8; font-weight: 700; }

html[data-theme="nion-light"] body { background: #e2e2e8; color: #09090f; font-family: var(--sans); }
html[data-theme="nion-light"] header { border-bottom: 2.5px solid #d400a6; }
html[data-theme="nion-light"] .card, html[data-theme="nion-light"] .gbox { background: #e5f3f9; border: 2.5px solid #007ca8; }
html[data-theme="nion-light"] .tbtn.active, html[data-theme="nion-light"] .gbox button { background: #09090f; color: #f2f2f7; border-color: #09090f; font-weight: 700; }
</style>
</head>
<body>
<?php if (!$authed): ?>
  <div class="gate">
    <div class="gwrap">
      <div class="gbox">
        <h1>Notes</h1>
        <?php if ($locked): ?>
          <div class="err">locked</div>
        <?php else: ?>
          <form method="post" autocomplete="off">
            <input name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" autofocus required>
            <button type="submit">Enter</button>
          </form>
        <?php endif; ?>
        <?php if ($err): ?><div class="err"><?= htmlspecialchars($err) ?></div><?php endif; ?>
      </div>
      <section class="setup">
        <h2>Wi-Fi Setup</h2>
        <p><strong>2.4 GHz Wi-Fi only</strong> (5 GHz-only networks will not appear).</p>
        <h3>Connect Pad</h3>
        <ol>
          <li>Tap <code>WIFI</code> (top right on the pad) and wait ~3s for scan.</li>
          <li>On your phone or laptop, join Wi-Fi <code>NotesPad-Setup</code> (no password).</li>
          <li>Open <code>http://192.168.4.1</code> in your browser.</li>
          <li>Tap your 2.4 GHz network, enter its password, and tap <strong>Save &amp; Reboot</strong>.</li>
          <li>Once connected, tap <code>URL/KEY</code> on the pad for your 6-digit code above.</li>
        </ol>
        <h3>iPhone Personal Hotspot</h3>
        <ol>
          <li>Open <strong>Settings &rarr; Personal Hotspot</strong> and turn <strong>Maximize Compatibility</strong> ON (enables 2.4 GHz).</li>
          <li>Keep the Personal Hotspot screen open while tapping <code>WIFI</code> on the pad and saving your credentials.</li>
        </ol>
        <p style="margin-top:12px"><a href="/n/guide">Full Setup &amp; Customization Guide &rarr;</a></p>
      </section>
    </div>
  </div>
<?php else: ?>
  <div class="wrap">
    <header>
      <h1>Notes</h1>
      <div class="tbar">
        <a class="tbtn" href="/n/guide" style="text-decoration:none">Guide</a>
        <button class="tbtn active" data-t="kansei-light">Kansei Light</button>
        <button class="tbtn" data-t="kansei-dark">Kansei Dark</button>
        <button class="tbtn" data-t="nion">Nion Dark</button>
        <button class="tbtn" data-t="nion-light">Nion Light</button>
      </div>
    </header>
    <input class="search" id="q" type="search" placeholder="Search">
    <div class="grid" id="grid">
      <?php foreach ($notes as $n): ?>
        <article class="card" data-hay="<?= htmlspecialchars(strtolower(($n['title'] ?? '') . ' ' . ($n['transcript'] ?? ''))) ?>">
          <div class="ctop">
            <div class="ctitle"><?= htmlspecialchars($n['title'] ?? 'Note') ?></div>
            <div class="cdate"><?= htmlspecialchars($n['date'] ?? '') ?></div>
          </div>
          <?php if (!empty($n['img'])): ?>
            <img src="/n/<?= rawurlencode($pad) ?>/img/<?= rawurlencode($n['img']) ?>" loading="lazy" alt="">
          <?php endif; ?>
          <div class="ctext"><?= htmlspecialchars($n['transcript'] ?? '') ?></div>
          <form method="post" style="display:flex;justify-content:flex-end">
            <input type="hidden" name="delete_id" value="<?= htmlspecialchars($n['id'] ?? '') ?>">
            <button class="del" type="submit">Delete</button>
          </form>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
  <script>
    const q = document.getElementById('q');
    q.oninput = () => {
      const v = q.value.trim().toLowerCase();
      document.querySelectorAll('#grid .card').forEach(c => {
        c.style.display = (!v || c.dataset.hay.includes(v)) ? '' : 'none';
      });
    };
    const setT = t => {
      document.documentElement.setAttribute('data-theme', t);
      document.querySelectorAll('.tbtn').forEach(b => b.classList.toggle('active', b.dataset.t === t));
      try { localStorage.setItem('notes_theme', t); } catch {}
    };
    document.querySelectorAll('.tbtn').forEach(b => b.onclick = () => setT(b.dataset.t));
    try { const s = localStorage.getItem('notes_theme'); if (s) setT(s); } catch {}
  </script>
<?php endif; ?>
</body>
</html>
