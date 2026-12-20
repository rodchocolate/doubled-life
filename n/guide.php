<?php
header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="en" data-theme="kansei-light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Hub &amp; Pad Guide</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
:root {
  --sans: -apple-system, BlinkMacSystemFont, "Helvetica Neue", Helvetica, Arial, sans-serif;
  --serif: Georgia, "Iowan Old Style", serif;
  --mono: ui-monospace, SFMono-Regular, Menlo, Monaco, monospace;
}
body { padding: 24px 18px 60px; line-height: 1.55; }
.wrap { max-width: 780px; margin: 0 auto; display: flex; flex-direction: column; gap: 22px; }
header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: 12px; padding-bottom: 12px; }
h1 { font-size: 28px; font-weight: 400; }
h2 { font-size: 19px; font-weight: 400; margin-bottom: 10px; }
h3 { font-family: var(--mono); font-size: 12px; text-transform: uppercase; letter-spacing: 0.08em; margin: 14px 0 6px; opacity: 0.85; }
.tbar { display: flex; flex-wrap: wrap; gap: 6px; }
.tbtn { padding: 5px 10px; border: 1px solid currentColor; background: transparent; color: inherit; cursor: pointer; font-size: 12px; }
.card { padding: 18px 20px; font-family: var(--sans); font-size: 14px; display: flex; flex-direction: column; gap: 8px; }
ul, ol { padding-left: 20px; display: flex; flex-direction: column; gap: 5px; }
code { font-family: var(--mono); font-size: 12.5px; padding: 1px 5px; background: rgba(0,0,0,0.14); }
a { color: inherit; text-decoration: underline; }

html[data-theme="kansei-light"] body { background: #9788bf; color: #18111f; font-family: var(--serif); }
html[data-theme="kansei-light"] header { border-bottom: 1.5px solid #493657; }
html[data-theme="kansei-light"] .card { background: #9aa1c1; border: 1px solid rgba(73,54,87,0.45); border-top: 2.5px solid #493657; }
html[data-theme="kansei-light"] .tbtn.active { background: #493657; color: #f6f4fa; border-color: #493657; }

html[data-theme="kansei-dark"] body { background: #493657; color: #f5f2fa; font-family: var(--serif); }
html[data-theme="kansei-dark"] header { border-bottom: 1.5px solid #9788bf; }
html[data-theme="kansei-dark"] .card { background: #503d42; border: 1px solid rgba(154,161,193,0.4); border-top: 2.5px solid #9788bf; }
html[data-theme="kansei-dark"] .tbtn.active { background: #9788bf; color: #18111f; border-color: #9788bf; }

html[data-theme="nion"] body { background: #06060b; color: #f5f5ff; font-family: var(--sans); }
html[data-theme="nion"] header { border-bottom: 1.5px solid #ff4fd8; }
html[data-theme="nion"] .card { background: #0d0d16; border: 1.5px solid #39f0ff; box-shadow: 0 0 12px -4px #39f0ff; }
html[data-theme="nion"] .tbtn.active { background: #ff4fd8; color: #06060b; border-color: #ff4fd8; font-weight: 700; }

html[data-theme="nion-light"] body { background: #e2e2e8; color: #09090f; font-family: var(--sans); }
html[data-theme="nion-light"] header { border-bottom: 2.5px solid #d400a6; }
html[data-theme="nion-light"] .card { background: #e5f3f9; border: 2.5px solid #007ca8; }
html[data-theme="nion-light"] .tbtn.active { background: #09090f; color: #f2f2f7; border-color: #09090f; font-weight: 700; }
</style>
</head>
<body>
<div class="wrap">
  <header>
    <h1>Hub &amp; Pad Guide</h1>
    <div class="tbar">
      <button class="tbtn active" data-t="kansei-light">Kansei Light</button>
      <button class="tbtn" data-t="kansei-dark">Kansei Dark</button>
      <button class="tbtn" data-t="nion">Nion Dark</button>
      <button class="tbtn" data-t="nion-light">Nion Light</button>
    </div>
  </header>

  <section class="card">
    <h2>1. Using Your Pad (ESP32)</h2>
    <h3>Notes Mode (Wi-Fi)</h3>
    <ul>
      <li>Write or sketch with a stylus/finger and tap <code>SEND</code> — uploads vector strokes, renders a clean Original PNG, and transcribes + titles it with Gemini Flash Vision.</li>
      <li>Tap <code>URL/KEY</code> in the top bar to reveal your personal Notes URL and a rotating 6-digit code (valid 5 min, auto-hides in 15s) to unlock your Notes Board on any phone or computer for 24 hours.</li>
      <li><code>CLR</code> clears the page, <code>UNDO</code> removes the last stroke, and <code>ROT</code> (5.0" Pad) rotates the screen 4 ways.</li>
    </ul>
    <h3>Pad Mode (Bluetooth HID Thumbpad)</h3>
    <ul>
      <li>Pairs as <code>Thumbpad</code> to any Mac, Windows PC, iPad, or Android device.</li>
      <li>Tap the trackpad to left-click; <code>R-CLK</code> right-clicks; drag the <code>SCRL</code> strip (or 2 fingers on 5.0" glass) to scroll.</li>
      <li><code>MODE</code> / <code>PALETTE</code> cycle 6 touch-anchored visuals and 6 color palettes.</li>
      <li><code>BT:RST</code> clears saved Bluetooth pairings to pair with a new host.</li>
      <li><strong>Windows 11:</strong> Settings &rarr; Bluetooth &amp; devices &rarr; Devices &rarr; Bluetooth devices discovery &rarr; <strong>Advanced</strong>.</li>
    </ul>
    <h3>Wi-Fi Setup (2.4 GHz Only)</h3>
    <ol>
      <li>Tap <code>WIFI</code> (top right on the Pad) and wait ~3s for the 2.4 GHz scan.</li>
      <li>Join Wi-Fi <code>NotesPad-Setup</code> (no password) on your phone or laptop.</li>
      <li>Open <code>http://192.168.4.1</code> in your browser.</li>
      <li>Tap your 2.4 GHz network, enter its password, and tap <strong>Save &amp; Reboot</strong>.</li>
    </ol>
    <h3>iPhone Personal Hotspot</h3>
    <ol>
      <li>Settings &rarr; Personal Hotspot &rarr; turn <strong>Maximize Compatibility</strong> ON (enables 2.4 GHz).</li>
      <li>Keep the Personal Hotspot screen open while tapping <code>WIFI</code> on the Pad and saving your credentials.</li>
    </ol>
  </section>

  <section class="card">
    <h2>2. Customizing the Hub (Launcher)</h2>
    <ul>
      <li>The Hub is a single self-contained HTML file (no build step) with 4 themes (Kansei Light/Dark, Nion Dark/Light).</li>
      <li>URL flags: <code>?theme=kansei-dark</code> (or <code>kansei-light</code>, <code>nion</code>, <code>nion-light</code>) and <code>?admin=0</code> (hides Personal &amp; Admin shelves).</li>
      <li>Edit the <code>SHELVES</code> array in <code>launcher.html</code> to swap your own streaming apps, websites, or tools; on Android, tiles with a <code>pkg</code> ID open native apps via <code>intent://</code> with browser fallback.</li>
      <li><strong>Dual-Screen Android (RG DS / AYN Thor / Ayaneo):</strong> Android handles native 2.4 + 5 GHz Wi-Fi automatically. Pair with <strong>iiSU</strong> (dual-screen launcher), <strong>Magni</strong> (dual-screen browser), and <strong>UMPC Keyboard</strong> (bottom-screen keyboard).</li>
    </ul>
  </section>

  <section class="card">
    <h2>3. Switching to Your Own Server &amp; AI Model</h2>
    <p>Everything runs independently with zero reliance on the giver's hardware. To move onto your own domain or AI account:</p>
    <h3>A. Free Google Gemini Key (Default)</h3>
    <ul>
      <li>Create a free API key at <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">aistudio.google.com/apikey</a>. Gemini 2.5 Flash Vision transcribes handwriting for ~$0.0001/note (well within free tier).</li>
    </ul>
    <h3>B. Self-Host the Notes Backend</h3>
    <ul>
      <li>Runs on any PHP 8+ host with <code>gd</code> and <code>curl</code> (5 files: <code>index.php</code>, <code>sketch.php</code>, <code>img.php</code>, <code>totp.php</code>, plus a private <code>config.php</code> holding your <code>GEMINI_API_KEY</code> and per-pad <code>write_token</code> + <code>totp_secret</code>).</li>
    </ul>
    <h3>C. Swap the AI Model (Optional)</h3>
    <ul>
      <li>In <code>sketch.php</code>, swap the single <code>curl</code> call to any vision model: <strong>OpenAI</strong>, <strong>Anthropic</strong>, <strong>OpenRouter</strong>, or a local <strong>Ollama / llama.cpp</strong> vision server — or omit the API call to keep pure PNG Originals.</li>
    </ul>
    <h3>D. Reflash the Pad to Your Domain</h3>
    <ul>
      <li>Install PlatformIO, update the upload URL in <code>src/main.cpp</code> to your domain, put your matching <code>write_token</code> + <code>totp_secret</code> in <code>src/pad_secrets.h</code>, plug in via a USB-A-to-C data cable, and run <code>pio run -t upload</code>.</li>
    </ul>
  </section>

  <section class="card">
    <h2>4. Hardware &amp; Power</h2>
    <ul>
      <li><strong>2.8" CYD:</strong> 2.4 GHz Wi-Fi + BLE 5; powered by USB-C/micro-USB (use USB-A-to-C data cable to flash).</li>
      <li><strong>5.0" CrowPanel Advance:</strong> 2.4 GHz Wi-Fi + BLE 5, 8 MB PSRAM, capacitive glass, microSD slot (rear <code>K1</code> DIP: <code>1 1</code> = TF Card, <code>0 0</code> = Mic &amp; Speaker), onboard USB-C charger for flat <strong>3.7V LiPo (<code>PH2.0-2P</code> — verify polarity)</strong>.</li>
      <li><strong>Future 5 GHz ESP32 builds:</strong> Look for <code>ESP32-C5</code> (dual-band 2.4 + 5 GHz Wi-Fi 6) or <code>ESP32-P4 + ESP32-C5</code> (adds native USB-OTG wired HID).</li>
    </ul>
  </section>
</div>
<script>
const setT = t => {
  document.documentElement.setAttribute('data-theme', t);
  document.querySelectorAll('.tbtn').forEach(b => b.classList.toggle('active', b.dataset.t === t));
  try { localStorage.setItem('notes_theme', t); } catch {}
};
document.querySelectorAll('.tbtn').forEach(b => b.onclick = () => setT(b.dataset.t));
try { const s = localStorage.getItem('notes_theme'); if (s) setT(s); } catch {}
</script>
</body>
</html>
