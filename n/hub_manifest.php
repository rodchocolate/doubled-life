<?php
$hub = isset($_GET['hub']) ? preg_replace('/[^a-z0-9_-]/i', '', $_GET['hub']) : 'hub1';
if ($hub === '') $hub = 'hub1';
$num = preg_replace('/^hub/i', '', $hub);
$label = $num !== '' ? "Hub {$num}" : "Hub";

header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: no-cache');

$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 192 192">'
     . '<rect width="192" height="192" rx="32" fill="#493657"/>'
     . '<rect x="14" y="14" width="164" height="164" rx="22" fill="none" stroke="#9788bf" stroke-width="6"/>'
     . '<text x="96" y="114" text-anchor="middle" font-family="Georgia,serif" font-size="68" fill="#f6f4fa">H' . htmlspecialchars($num ?: '1', ENT_QUOTES) . '</text>'
     . '</svg>';
$icon = 'data:image/svg+xml;base64,' . base64_encode($svg);

echo json_encode([
    'name' => "Doubled {$label}",
    'short_name' => $label,
    'start_url' => "/n/{$hub}/",
    'scope' => "/n/{$hub}/",
    'display' => 'standalone',
    'orientation' => 'any',
    'background_color' => '#493657',
    'theme_color' => '#493657',
    'icons' => [
        ['src' => $icon, 'sizes' => '192x192', 'type' => 'image/svg+xml', 'purpose' => 'any maskable'],
    ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
