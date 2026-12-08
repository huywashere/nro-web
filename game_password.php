<?php
function game_password_hash(string $password): string {
    $salt = random_bytes(16);
    return 'pbkdf2-sha256$210000$' . base64_encode($salt) . '$' . base64_encode(hash_pbkdf2('sha256', $password, $salt, 210000, 32, true));
}

function game_password_verify(string $password, string $stored): bool {
    $canonical = str_starts_with($stored, 'pbkdf2-sha256$');
    $legacyWeb = str_starts_with($stored, 'pbkdf2$');
    if ($canonical || $legacyWeb) {
        $parts = explode('$', $stored);
        if (count($parts) !== 4 || !ctype_digit($parts[1])) return false;
        $iterations = (int)$parts[1];
        if (($canonical && $iterations !== 210000)
            || ($legacyWeb && ($iterations < 120000 || $iterations > 1000000))) return false;
        $decode = static fn(string $value) => base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4), true);
        $salt = $decode($parts[2]);
        $expected = $decode($parts[3]);
        if ($salt === false || strlen($salt) !== 16 || $expected === false || strlen($expected) !== 32) return false;
        return hash_equals($expected, hash_pbkdf2('sha256', $password, $salt, $iterations, 32, true));
    }
    if (password_get_info($stored)['algo'] !== null) return password_verify($password, $stored);
    return hash_equals($stored, $password);
}
