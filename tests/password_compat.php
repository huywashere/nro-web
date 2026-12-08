<?php
require_once __DIR__ . '/../game_password.php';

$password = 'CompatPass123!';
$legacy = 'pbkdf2$120000$ABEiM0RVZneImaq7zN3u_w$POvoZOiqdzMPmjBHX22vdQ0gzfY69SGaJ9RKqdkMmV4';
$canonical = 'pbkdf2-sha256$210000$ABEiM0RVZneImaq7zN3u/w==$zjGAU09WXLYR3UxbxmuYyu6CXuTN4Itkx9szSuSsEzs=';

foreach ([$legacy, $canonical, $password] as $stored) {
    if (!game_password_verify($password, $stored)) throw new RuntimeException('Valid password rejected');
    if (game_password_verify('wrong', $stored)) throw new RuntimeException('Wrong password accepted');
}
$newHash = game_password_hash($password);
if (!str_starts_with($newHash, 'pbkdf2-sha256$210000$')
    || !game_password_verify($password, $newHash)) throw new RuntimeException('New hash mismatch');
echo "Password compatibility OK\n";
