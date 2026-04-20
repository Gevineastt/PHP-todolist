<?php
require 'koneksi.php';
$hash = password_hash('245314013', PASSWORD_DEFAULT);
$pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'")
    ->execute([$hash]);
echo "Password berhasil diupdate!";
?>
