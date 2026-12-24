<?php
// Hosted Dual-Screen Hub PWA at doubled.life/n/hub<N>/
// Apple-TV horizontal scrollable shelves + RG DS Gamepad/Joystick nav + simple 4-digit pair lock.
$hub = isset($_GET['hub']) ? strtolower(preg_replace('/[^a-z0-9_-]/i', '', $_GET['hub'])) : 'hub1';
if ($hub === '') $hub = 'hub1';
$hubNum = preg_replace('/^hub/i', '', $hub);
$hubLabel = $hubNum !== '' ? "Hub {$hubNum}" : 'Hub';

// Deterministic 4-digit pairing code per hub (rotates every 2 hours for cross-device unlock,
// plus a stable per-hub 4-digit PIN derived from hub name so the RG DS can unlock once and stay unlocked).
$salt = 'doubled-hub-v1';
$stablePin = str_pad((string)(abs(crc32("{$salt}:{$hub}")) % 9000 + 1000), 4, '0', STR_PAD_LEFT);
$step = intdiv(time(), 7200);
$pairCode = str_pad((string)(abs(crc32("{$salt}:{$hub}:{$step}")) % 9000 + 1000), 4, '0', STR_PAD_LEFT);
$prevPairCode = str_pad((string)(abs(crc32("{$salt}:{$hub}:" . ($step - 1))) % 9000 + 1000), 4, '0', STR_PAD_LEFT);
$isPersonalHub = ($hub === 'hub1');

// Check unlock via cookie or POST
$cookieName = "dl_hub_{$hub}";
$cookieVal = hash('sha256', "{$salt}:ok:{$hub}");
$unlocked = (isset($_COOKIE[$cookieName]) && $_COOKIE[$cookieName] === $cookieVal);
$lockErr = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['code'])) {
    $entered = preg_replace('/\D+/', '', (string)$_POST['code']);
    if ($entered === $stablePin || $entered === $pairCode || $entered === $prevPairCode) {
        setcookie($cookieName, $cookieVal, [
            'expires' => time() + 86400 * 365,
            'path' => '/n/',
            'secure' => true,
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
        header("Location: /n/{$hub}/");
        exit;
    } else {
        $lockErr = 'Code did not match';
    }
}

// Allow first-time provisioning on the RG DS itself via ?setup=1 (sets cookie & redirects cleanly)
if (!$unlocked && isset($_GET['setup']) && $_GET['setup'] === '1') {
    setcookie($cookieName, $cookieVal, [
        'expires' => time() + 86400 * 365,
        'path' => '/n/',
        'secure' => true,
        'httponly' => false,
        'samesite' => 'Lax',
    ]);
    header("Location: /n/{$hub}/");
    exit;
}

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
?><!DOCTYPE html>
<html lang="en" data-theme="kansei-dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#493657">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<link rel="manifest" href="/n/<?= htmlspecialchars($hub, ENT_QUOTES) ?>/manifest.json">
<title><?= htmlspecialchars($hubLabel, ENT_QUOTES) ?></title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
:root {
  --sans: -apple-system, BlinkMacSystemFont, "Helvetica Neue", Helvetica, Arial, sans-serif;
  --serif: Georgia, "Iowan Old Style", "Palatino Linotype", "Times New Roman", serif;
  --mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  --amethyst-smoke: #9788bf;
  --lavender-grey: #9aa1c1;
  --ash-grey: #a4b6a8;
  --chocolate-plum: #503d42;
  --vintage-grape: #493657;
}
html, body { min-height: 100%; }
body {
  line-height: 1.4;
  padding: 16px 16px 44px;
  transition: background 0.2s ease, color 0.2s ease;
}
a { color: inherit; text-decoration: none; }
button { font: inherit; cursor: pointer; background: none; border: none; color: inherit; }

/* Lock Screen */
.lock-wrap {
  max-width: 380px;
  margin: 28px auto;
  padding: 24px 20px;
  border: 1.5px solid var(--amethyst-smoke);
  background: var(--chocolate-plum);
  color: #f5f2fa;
  font-family: var(--serif);
  text-align: center;
}
.lock-wrap h1 { font-size: 26px; font-weight: 400; letter-spacing: 0.04em; margin-bottom: 6px; }
.lock-wrap p { font-family: var(--sans); font-size: 13px; opacity: 0.82; margin-bottom: 16px; }
.lock-input {
  width: 100%;
  font-family: var(--mono);
  font-size: 28px;
  letter-spacing: 0.35em;
  text-align: center;
  padding: 12px;
  background: #2b2033;
  color: #fff;
  border: 1.5px solid var(--lavender-grey);
  margin-bottom: 12px;
}
.lock-btn {
  width: 100%;
  padding: 13px;
  background: var(--amethyst-smoke);
  color: #18111f;
  font-family: var(--mono);
  font-size: 14px;
  font-weight: 700;
  letter-spacing: 0.1em;
  text-transform: uppercase;
}
.lock-err { color: #ff8c8c; font-family: var(--mono); font-size: 12px; margin-bottom: 10px; }

/* Hub Shell */
.shell { max-width: 1140px; margin: 0 auto; display: flex; flex-direction: column; gap: 22px; }
header {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: baseline;
  gap: 10px;
  padding-bottom: 10px;
}
.title-wrap { display: flex; align-items: baseline; gap: 12px; }
.title-wrap h1 { font-size: 26px; letter-spacing: 0.03em; }
.pair-badge {
  font-family: var(--mono);
  font-size: 11px;
  letter-spacing: 0.12em;
  padding: 3px 8px;
  border: 1px solid currentColor;
  opacity: 0.82;
}
.theme-bar { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; font-family: var(--mono); font-size: 11px; }
.tbtn { padding: 4px 10px; border: 1px solid currentColor; opacity: 0.7; transition: all 0.15s ease; }
.tbtn:hover, .tbtn.active { opacity: 1; font-weight: 700; }

/* Apple-TV Horizontal Scrollable Shelves */
.shelf { display: flex; flex-direction: column; gap: 10px; }
.shelf + .shelf { margin-top: 18px; }
.shelf-hdr {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  font-family: var(--mono);
  font-size: 11px;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  padding-bottom: 5px;
}
.tile-grid {
  display: flex;
  flex-direction: row;
  flex-wrap: nowrap;
  gap: 13px;
  overflow-x: auto;
  overflow-y: visible;
  padding: 10px 6px 14px;
  margin: -10px -6px -14px;
  scroll-snap-type: x proximity;
  scroll-behavior: smooth;
  scrollbar-width: none;
  -webkit-overflow-scrolling: touch;
}
.tile-grid::-webkit-scrollbar { display: none; }

.tile {
  position: relative;
  flex: 0 0 162px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  min-height: 98px;
  padding: 11px 12px 10px;
  outline: none;
  scroll-snap-align: center;
  transition: transform 0.16s cubic-bezier(0.2, 0.8, 0.2, 1), box-shadow 0.16s ease, border-color 0.16s ease, background 0.16s ease;
}
.tile:hover, .tile:focus, .tile:focus-visible, .tile.tv-focus {
  transform: scale(1.06) translateY(-3px);
  z-index: 4;
  outline: 2.5px solid var(--ac, currentColor);
  outline-offset: 2px;
  box-shadow: 0 10px 24px rgba(0, 0, 0, 0.34);
}
.tile-top { display: flex; justify-content: space-between; align-items: center; gap: 6px; }
.tile-icon {
  font-family: var(--mono);
  font-weight: 700;
  font-size: 10.5px;
  letter-spacing: 0.08em;
  padding: 2px 6px;
}
.tile-pill {
  font-family: var(--mono);
  font-size: 9px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  opacity: 0.72;
}
.tile-name { font-size: 16.5px; margin-top: 12px; line-height: 1.22; }

.footer-bar {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 8px;
  padding-top: 10px;
  font-family: var(--mono);
  font-size: 10.5px;
  opacity: 0.68;
}

/* Themes */
html[data-theme="kansei-dark"] body { background: var(--vintage-grape); color: #f5f2fa; font-family: var(--serif); }
html[data-theme="kansei-dark"] header { border-bottom: 1.5px solid var(--amethyst-smoke); }
html[data-theme="kansei-dark"] .tbtn.active { background: var(--amethyst-smoke); border-color: var(--amethyst-smoke); color: #18111f; }
html[data-theme="kansei-dark"] .shelf-hdr { color: var(--ash-grey); border-bottom: 1px solid rgba(154,161,193,0.35); }
html[data-theme="kansei-dark"] .tile { background: var(--chocolate-plum); border: 1px solid rgba(154,161,193,0.35); border-top: 2.5px solid var(--amethyst-smoke); }
html[data-theme="kansei-dark"] .tile-icon { border: 1px solid var(--lavender-grey); background: rgba(73,54,87,0.7); }
html[data-theme="kansei-dark"] .tile.tv-focus, html[data-theme="kansei-dark"] .tile:hover { background: #5d474d; border-color: var(--ash-grey); }
html[data-theme="kansei-dark"] .footer-bar { border-top: 1px solid rgba(154,161,193,0.35); }

html[data-theme="kansei-light"] body { background: var(--amethyst-smoke); color: #18111f; font-family: var(--serif); }
html[data-theme="kansei-light"] header { border-bottom: 1.5px solid var(--vintage-grape); }
html[data-theme="kansei-light"] .tbtn.active { background: var(--vintage-grape); color: #f6f4fa; }
html[data-theme="kansei-light"] .shelf-hdr { color: #24182e; border-bottom: 1px solid rgba(73,54,87,0.45); font-weight: 700; }
html[data-theme="kansei-light"] .tile { background: var(--lavender-grey); border: 1px solid rgba(73,54,87,0.45); border-top: 2.5px solid var(--vintage-grape); }
html[data-theme="kansei-light"] .tile-icon { border: 1px solid var(--chocolate-plum); background: var(--ash-grey); }
html[data-theme="kansei-light"] .tile.tv-focus, html[data-theme="kansei-light"] .tile:hover { background: var(--ash-grey); border-color: var(--vintage-grape); }
html[data-theme="kansei-light"] .footer-bar { border-top: 1px solid rgba(73,54,87,0.45); }

html[data-theme="nion"] body { background: #0c0d12; color: #eef2ff; font-family: var(--sans); }
html[data-theme="nion"] header { border-bottom: 1px solid rgba(255,255,255,0.14); }
html[data-theme="nion"] .tbtn.active { background: #39f0ff; border-color: #39f0ff; color: #0c0d12; }
html[data-theme="nion"] .shelf-hdr { color: #8b95b0; border-bottom: 1px solid rgba(255,255,255,0.12); }
html[data-theme="nion"] .tile { background: #161822; border: 1px solid rgba(255,255,255,0.12); border-top: 2.5px solid var(--ac, #39f0ff); border-radius: 6px; }
html[data-theme="nion"] .tile-icon { border: 1px solid var(--ac, #39f0ff); color: var(--ac, #39f0ff); }
html[data-theme="nion"] .footer-bar { border-top: 1px solid rgba(255,255,255,0.12); }

/* Help Overlay */
.help-overlay {
  display: none;
  position: fixed;
  inset: 0;
  z-index: 50;
  background: rgba(12, 10, 18, 0.94);
  color: #f5f2fa;
  overflow-y: auto;
  padding: 20px 18px 40px;
  font-family: var(--sans);
}
.help-overlay.open { display: block; }
.help-card {
  max-width: 680px;
  margin: 0 auto;
  border: 1.5px solid var(--amethyst-smoke);
  background: #241a2c;
  padding: 20px 18px;
}
.help-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  border-bottom: 1px solid rgba(154,161,193,0.35);
  padding-bottom: 10px;
  margin-bottom: 14px;
}
.help-top h2 { font-family: var(--serif); font-size: 22px; font-weight: 400; }
.help-close {
  padding: 6px 14px;
  background: var(--amethyst-smoke);
  color: #18111f;
  font-family: var(--mono);
  font-size: 12px;
  font-weight: 700;
}
.help-sec { margin-bottom: 14px; }
.help-sec h3 {
  font-family: var(--mono);
  font-size: 11px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--ash-grey);
  margin-bottom: 5px;
}
.help-sec p, .help-sec li { font-size: 13.5px; line-height: 1.5; color: #e8e3f2; }
.help-sec ul { padding-left: 18px; display: flex; flex-direction: column; gap: 4px; }
</style>
</head>
<body>
<?php if (!$unlocked): ?>
  <div class="lock-wrap">
    <h1><?= htmlspecialchars($hubLabel, ENT_QUOTES) ?></h1>
    <p>Enter the 4-digit code shown on your dual-screen handheld.</p>
    <?php if ($lockErr): ?><div class="lock-err"><?= htmlspecialchars($lockErr, ENT_QUOTES) ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
      <input class="lock-input" name="code" type="tel" inputmode="numeric" pattern="[0-9]*" maxlength="4" placeholder="••••" autofocus required>
      <button class="lock-btn" type="submit">Unlock</button>
    </form>
  </div>
<?php else: ?>
<div class="shell">
  <header>
    <div class="title-wrap">
      <h1 id="hdrTitle"><?= htmlspecialchars($hubLabel, ENT_QUOTES) ?></h1>
      <span class="pair-badge" title="Enter this code on another device to open this Hub">CODE <?= htmlspecialchars($pairCode, ENT_QUOTES) ?></span>
    </div>
    <div class="theme-bar" id="themeBar">
      <button class="tbtn" data-theme="kansei-dark">Dark</button>
      <button class="tbtn" data-theme="kansei-light">Light</button>
      <button class="tbtn" data-theme="nion">Nion</button>
    </div>
  </header>

  <main id="shelves"></main>

  <footer class="footer-bar">
    <span>D-pad / Stick: browse &middot; A: open &middot; L1/R1: shelf</span>
    <span>doubled.life/n/<?= htmlspecialchars($hub, ENT_QUOTES) ?></span>
  </footer>
</div>

<div class="help-overlay" id="helpOverlay" role="dialog" aria-modal="true">
  <div class="help-card">
    <div class="help-top">
      <h2>Quick Guide</h2>
      <button class="help-close" id="helpClose">CLOSE (B)</button>
    </div>
    <div class="help-sec">
      <h3>Controls</h3>
      <ul>
        <li><strong>D-pad or Left Stick:</strong> Scroll shelves left/right and jump up/down.</li>
        <li><strong>A button (or tap):</strong> Open any app, game system, video, or music player.</li>
        <li><strong>L1 / R1:</strong> Quick-jump between shelves.</li>
        <li><strong>Bottom Keyboard (HeliBoard):</strong> Tap any text box to bring up the full-width bottom keyboard.</li>
      </ul>
    </div>
    <div class="help-sec">
      <h3>What's Included</h3>
      <ul>
        <li><strong>Games:</strong> Dual-screen Nintendo DS (DraStic), Classic Systems (RetroArch), PlayStation (DuckStation), N64, PSP, Dreamcast, 3DS, and web games on Doubled Life.</li>
        <li><strong>Video:</strong> Ad-free YouTube (Tubular) with background audio, plus preloaded 720p videos on microSD.</li>
        <li><strong>Music:</strong> Offline microSD music library (Auxio) + Spotify streaming.</li>
        <li><strong>Tools &amp; Notes:</strong> Dual-screen browser (Magni — page on top, controls on bottom) and stylus Notepad.</li>
      </ul>
    </div>
    <div class="help-sec">
      <h3>Storage &amp; Updates</h3>
      <ul>
        <li><strong>32 GB Internal + microSD:</strong> All apps live on internal memory; your microSD card holds offline music, videos, and game ROMs (up to 2 TB).</li>
        <li><strong>Automatic Hub Updates:</strong> New links, web apps, and layout improvements appear automatically over Wi-Fi whenever you open Doubled Hub — no cables needed.</li>
        <li><strong>Access on Another Device:</strong> Visit <code>doubled.life/n/<?= htmlspecialchars($hub, ENT_QUOTES) ?></code> on a phone or computer and enter the 4-digit <strong>CODE</strong> shown in the top bar.</li>
      </ul>
    </div>
  </div>
</div>

<script>
const IS_ANDROID = /Android/i.test(navigator.userAgent || '');
const HUB_ID = <?= json_encode($hub) ?>;
const IS_PERSONAL = <?= $isPersonalHub ? 'true' : 'false' ?>;

const SHELVES = [
  {
    name: 'Games',
    items: [
      { icon: 'NDS', name: 'Nintendo DS',  ac: '#ff8a3d', pill: 'DRASTIC',   pkg: 'com.dsemu.drastic',                    url: 'https://doubled.life/' },
      { icon: 'RET', name: 'Classic ROMs', ac: '#52eb96', pill: 'RETROARCH', pkg: 'com.retroarch.aarch64',                url: 'https://doubled.life/' },
      { icon: 'PS1', name: 'PlayStation',  ac: '#39f0ff', pill: 'DUCKSTN',   pkg: 'com.github.stenzek.duckstation',       url: 'https://doubled.life/' },
      { icon: 'N64', name: 'Nintendo 64',  ac: '#ffd23f', pill: 'M64PLUS',   pkg: 'org.mupen64plusae.v3.fzurita.pro',     url: 'https://doubled.life/' },
      { icon: 'PSP', name: 'PSP',          ac: '#c77dff', pill: 'PPSSPP',    pkg: 'org.ppsspp.ppsspp',                    url: 'https://doubled.life/' },
      { icon: 'DC',  name: 'Dreamcast',    ac: '#ff5d8f', pill: 'FLYCAST',   pkg: 'com.flycast.emulator',                 url: 'https://doubled.life/' },
      { icon: '3DS', name: 'Nintendo 3DS', ac: '#8ceeff', pill: 'LIME3DS',   pkg: 'io.github.lime3ds.android',            url: 'https://doubled.life/' },
      { icon: 'DL',  name: 'Doubled Life', ac: '#7dff6b', pill: 'WEB',       url: 'https://doubled.life/' },
    ],
  },
  {
    name: 'Video',
    items: [
      { icon: 'MOV', name: 'Local Movies', ac: '#ffd23f', pill: 'OFFLINE',   pkgs: ['org.videolan.vlc', 'com.android.gallery3d', 'com.google.android.apps.nbu.files', 'com.google.android.documentsui', 'com.android.documentsui'], url: '#' },
      { icon: 'YT',  name: 'YouTube',      ac: '#ff4f4f', pill: 'TUBULAR',   pkg: 'org.polymorphicshade.tubular',         url: 'https://m.youtube.com/' },
      ...(IS_PERSONAL ? [
        { icon: 'VID', name: 'Music Videos', ac: '#ff8a3d', pill: 'SF2',     url: 'http://jasons-mac-studio.tail95f902.ts.net:8796/sf2' },
        { icon: 'SKI', name: 'Ski Films',    ac: '#8ceeff', pill: 'NA',      url: 'http://jasons-mac-studio.tail95f902.ts.net:8796/ski' },
        { icon: 'TV',  name: 'Endless TV',   ac: '#ff4fd8', pill: 'LIVE',    url: 'https://jasons-mac-studio.tail95f902.ts.net:8443/tv?ch=5' },
      ] : []),
    ],
  },
  {
    name: 'Music',
    items: [
      { icon: 'SD',  name: 'Local Music',  ac: '#52eb96', pill: 'AUXIO',     pkg: 'org.oxycblt.auxio',                    url: 'https://melodiclabs.com/' },
      ...(IS_PERSONAL ? [
        { icon: 'MUS', name: 'Crate',        ac: '#39f0ff', pill: 'SOTN',    url: 'http://jasons-mac-studio.tail95f902.ts.net:8796/castlevania' },
        { icon: 'ND',  name: 'Navidrome',    ac: '#7dff6b', pill: 'TEMPO',   pkg: 'com.cappielloantonio.tempo',           url: 'http://jasons-mac-studio.tail95f902.ts.net:4533' },
        { icon: 'RAD', name: 'Barrington',   ac: '#ffd23f', pill: 'RADIO',   url: 'https://jasons-mac-studio.tail95f902.ts.net:8443/radio' },
      ] : []),
      { icon: 'SPT', name: 'Spotify',      ac: '#1db954', pill: 'STREAM',    pkg: 'com.spotify.music',                    url: 'https://open.spotify.com/' },
    ],
  },
  {
    name: 'Tools & Notes',
    items: [
      { icon: 'WEB', name: 'Browser',      ac: '#39f0ff', pill: 'MAGNI',     pkg: 'com.magni.browser',                    url: 'https://duckduckgo.com/' },
      { icon: 'PAD', name: 'Notepad',      ac: '#9788bf', pill: 'STYLUS',    url: IS_PERSONAL ? 'https://doubled.life/n/pad2' : `/n/${HUB_ID}/pad` },
      { icon: 'KBD', name: 'Keyboard',     ac: '#a4b6a8', pill: 'HELIBOARD', pkg: 'helium314.keyboard',                   url: 'https://f-droid.org/' },
      ...(IS_PERSONAL ? [
        { icon: 'TS',  name: 'Tailscale',  ac: '#8ceeff', pill: 'VPN',       pkg: 'com.tailscale.ipn',                    url: 'https://login.tailscale.com/' },
      ] : []),
      { icon: 'FD',  name: 'F-Droid',      ac: '#7dff6b', pill: 'APPS',      pkg: 'org.fdroid.fdroid',                    url: 'https://f-droid.org/' },
      { icon: '?',   name: 'Help & Guide', ac: '#ffd23f', pill: 'GUIDE',     action: 'help',                                 url: '#help' },
    ],
  },
];

function openHelp() {
  const ov = document.getElementById('helpOverlay');
  if (ov) ov.classList.add('open');
}
function closeHelp() {
  const ov = document.getElementById('helpOverlay');
  if (ov) ov.classList.remove('open');
}
document.getElementById('helpClose')?.addEventListener('click', closeHelp);

function launchTile(it, ev) {
  if (it.action === 'help') {
    if (ev) ev.preventDefault();
    openHelp();
    return;
  }
  if (window.DoubledHub && Array.isArray(it.pkgs)) {
    if (ev) ev.preventDefault();
    for (const p of it.pkgs) {
      if (window.DoubledHub.launch(p)) return;
    }
  }
  if (window.DoubledHub && it.pkg) {
    if (ev) ev.preventDefault();
    if (window.DoubledHub.launch(it.pkg)) return;
  }
  if (it.url && it.url !== '#') {
    if (ev) ev.preventDefault();
    window.location.href = it.url;
  }
}

function makeHref(it) {
  if (window.DoubledHub && (it.pkg || it.pkgs)) return '#';
  if (IS_ANDROID && it.pkg) {
    const fb = encodeURIComponent(it.url);
    return `intent://#Intent;action=android.intent.action.MAIN;category=android.intent.category.LAUNCHER;package=${it.pkg};S.browser_fallback_url=${fb};end`;
  }
  return it.url;
}

function render() {
  const root = document.getElementById('shelves');
  root.innerHTML = SHELVES.map((sh, si) => `
    <section class="shelf">
      <div class="shelf-hdr"><span>${sh.name}</span></div>
      <div class="tile-grid">
        ${sh.items.map((it, ci) => {
          const href = makeHref(it);
          return `
            <a class="tile" href="${href}" data-si="${si}" data-ci="${ci}" style="--ac:${it.ac}">
              <div class="tile-top">
                <span class="tile-icon">${it.icon}</span>
                <span class="tile-pill">${it.pill}</span>
              </div>
              <div class="tile-name">${it.name}</div>
            </a>
          `;
        }).join('')}
      </div>
    </section>
  `).join('');
  root.querySelectorAll('.tile').forEach(a => {
    a.addEventListener('click', ev => {
      const it = SHELVES[+a.dataset.si].items[+a.dataset.ci];
      if (it.action === 'help' || (window.DoubledHub && (it.pkg || it.pkgs))) launchTile(it, ev);
    });
  });
}

const VALID = new Set(['kansei-dark', 'kansei-light', 'nion']);
function applyTheme(t) {
  if (!VALID.has(t)) t = 'kansei-dark';
  document.documentElement.setAttribute('data-theme', t);
  document.querySelectorAll('#themeBar .tbtn').forEach(b => b.classList.toggle('active', b.dataset.theme === t));
  try { localStorage.setItem('dl_hub_theme', t); } catch {}
}
document.querySelectorAll('#themeBar .tbtn').forEach(b => b.onclick = () => applyTheme(b.dataset.theme));

// Apple-TV horizontal shelf + Gamepad API navigation
let curShelf = 0, curCol = 0, shelfCols = [];
function getShelfTiles() {
  return Array.from(document.querySelectorAll('.shelf .tile-grid')).map(g => Array.from(g.querySelectorAll('.tile')));
}
function focusTile(sIdx, cIdx, smooth = true) {
  const rows = getShelfTiles();
  if (!rows.length) return;
  curShelf = Math.max(0, Math.min(rows.length - 1, sIdx));
  const row = rows[curShelf];
  if (!row || !row.length) return;
  curCol = Math.max(0, Math.min(row.length - 1, cIdx));
  shelfCols[curShelf] = curCol;
  document.querySelectorAll('.tile.tv-focus').forEach(el => el.classList.remove('tv-focus'));
  const el = row[curCol];
  el.classList.add('tv-focus');
  el.focus({ preventScroll: true });
  el.scrollIntoView({ behavior: smooth ? 'smooth' : 'auto', block: 'center', inline: 'center' });
}
function moveNav(dx, dy) {
  const rows = getShelfTiles();
  if (!rows.length) return;
  if (dy !== 0) {
    const nextShelf = Math.max(0, Math.min(rows.length - 1, curShelf + dy));
    const targetCol = shelfCols[nextShelf] !== undefined ? shelfCols[nextShelf] : curCol;
    focusTile(nextShelf, Math.min(rows[nextShelf].length - 1, targetCol));
  } else if (dx !== 0) {
    const row = rows[curShelf] || [];
    if (!row.length) return;
    focusTile(curShelf, (curCol + dx + row.length) % row.length);
  }
}
function activateFocused() {
  const rows = getShelfTiles();
  const el = rows[curShelf] && rows[curShelf][curCol];
  if (el) el.click();
}
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') { closeHelp(); return; }
  if (e.key === 'ArrowRight') { e.preventDefault(); moveNav(1, 0); }
  else if (e.key === 'ArrowLeft') { e.preventDefault(); moveNav(-1, 0); }
  else if (e.key === 'ArrowDown') { e.preventDefault(); moveNav(0, 1); }
  else if (e.key === 'ArrowUp') { e.preventDefault(); moveNav(0, -1); }
  else if (e.key === 'Enter' || e.key === ' ') {
    if (document.activeElement && document.activeElement.classList.contains('tile')) {
      e.preventDefault(); activateFocused();
    }
  }
});
document.addEventListener('focusin', e => {
  if (!e.target || !e.target.classList || !e.target.classList.contains('tile')) return;
  const rows = getShelfTiles();
  for (let s = 0; s < rows.length; s++) {
    const c = rows[s].indexOf(e.target);
    if (c !== -1) {
      curShelf = s; curCol = c; shelfCols[s] = c;
      document.querySelectorAll('.tile.tv-focus').forEach(el => el.classList.remove('tv-focus'));
      e.target.classList.add('tv-focus');
      break;
    }
  }
});

let lastDir = '', dirRepeatAt = 0, prevA = false, prevL1 = false, prevR1 = false;
function pollGamepad() {
  const pads = navigator.getGamepads ? navigator.getGamepads() : [];
  let dir = '', aDown = false, l1Down = false, r1Down = false;
  for (const gp of pads) {
    if (!gp) continue;
    const ax0 = gp.axes[0] || 0, ax1 = gp.axes[1] || 0;
    const up = (gp.buttons[12] && gp.buttons[12].pressed) || ax1 < -0.45;
    const down = (gp.buttons[13] && gp.buttons[13].pressed) || ax1 > 0.45;
    const left = (gp.buttons[14] && gp.buttons[14].pressed) || ax0 < -0.45;
    const right = (gp.buttons[15] && gp.buttons[15].pressed) || ax0 > 0.45;
    if (left) dir = 'L'; else if (right) dir = 'R'; else if (up) dir = 'U'; else if (down) dir = 'D';
    if (gp.buttons[0] && gp.buttons[0].pressed) aDown = true;
    if (gp.buttons[1] && gp.buttons[1].pressed) closeHelp();
    if (gp.buttons[4] && gp.buttons[4].pressed) l1Down = true;
    if (gp.buttons[5] && gp.buttons[5].pressed) r1Down = true;
  }
  const now = performance.now();
  if (dir) {
    if (dir !== lastDir) {
      lastDir = dir; dirRepeatAt = now + 240;
      if (dir === 'L') moveNav(-1, 0); else if (dir === 'R') moveNav(1, 0);
      else if (dir === 'U') moveNav(0, -1); else if (dir === 'D') moveNav(0, 1);
    } else if (now >= dirRepeatAt) {
      dirRepeatAt = now + 115;
      if (dir === 'L') moveNav(-1, 0); else if (dir === 'R') moveNav(1, 0);
      else if (dir === 'U') moveNav(0, -1); else if (dir === 'D') moveNav(0, 1);
    }
  } else { lastDir = ''; }
  if (aDown && !prevA) activateFocused();
  if (l1Down && !prevL1) moveNav(0, -1);
  if (r1Down && !prevR1) moveNav(0, 1);
  prevA = aDown; prevL1 = l1Down; prevR1 = r1Down;
  requestAnimationFrame(pollGamepad);
}

render();
const initTheme = (function(){ try { return localStorage.getItem('dl_hub_theme'); } catch { return null; } })() || 'kansei-dark';
applyTheme(initTheme);
focusTile(0, 0, false);
requestAnimationFrame(pollGamepad);
</script>
<?php endif; ?>
</body>
</html>
