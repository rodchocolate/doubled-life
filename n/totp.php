<?php
// Pure-PHP RFC 6238 TOTP (HMAC-SHA1, 6 digits, 300s / 5-min step).
// Matches ESP32 mbedtls_md_hmac(hex2bin(secret), big_endian_uint64(floor(time/300))).
function notes_totp_code(string $hex_secret, int $step): string {
    $key = hex2bin($hex_secret);
    $msg = pack('N2', ($step >> 32) & 0xFFFFFFFF, $step & 0xFFFFFFFF);
    $hash = hash_hmac('sha1', $msg, $key, true);
    $offset = ord($hash[19]) & 0x0F;
    $bin = ((ord($hash[$offset]) & 0x7F) << 24)
         | ((ord($hash[$offset + 1]) & 0xFF) << 16)
         | ((ord($hash[$offset + 2]) & 0xFF) << 8)
         | (ord($hash[$offset + 3]) & 0xFF);
    return str_pad((string)($bin % 1000000), 6, '0', STR_PAD_LEFT);
}

function notes_totp_verify(string $hex_secret, string $input, int $period = 300): bool {
    $clean = preg_replace('/\D+/', '', $input);
    if (strlen($clean) !== 6) return false;
    $cur = intdiv(time(), $period);
    // Accept current, previous, and next step to tolerate minor clock drift
    foreach ([$cur, $cur - 1, $cur + 1] as $s) {
        if (hash_equals(notes_totp_code($hex_secret, $s), $clean)) {
            return true;
        }
    }
    return false;
}
