<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: todolist.php');
    exit;
}

require 'koneksi.php';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $confirm  = trim($_POST['confirm']);

    if (strlen($username) < 3) {
        $error = 'Username minimal 3 karakter!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak cocok!';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = 'Username sudah dipakai!';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)")
                ->execute([$username, $hash]);
            $success = 'Akun berhasil dibuat! Silakan login.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daftar — To Do List</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  :root {
    --bg: #0d0d0f; --card: #16161a; --border: #2a2a32;
    --accent: #7c6aff; --accent2: #ff6a9a; --text: #f0f0f5; --muted: #6b6b80;
  }
  body {
    min-height: 100vh; background: var(--bg);
    display: flex; align-items: center; justify-content: center;
    font-family: 'DM Sans', sans-serif; color: var(--text); overflow: hidden;
  }
  body::before, body::after {
    content: ''; position: fixed; border-radius: 50%;
    filter: blur(80px); opacity: 0.15; pointer-events: none;
  }
  body::before { width: 500px; height: 500px; background: var(--accent); top: -100px; left: -100px; }
  body::after  { width: 400px; height: 400px; background: var(--accent2); bottom: -80px; right: -80px; }
  .card {
    background: var(--card); border: 1px solid var(--border);
    border-radius: 24px; padding: 48px 44px; width: 100%; max-width: 420px;
    animation: slideUp 0.5s cubic-bezier(.22,.68,0,1.2) both;
  }
  @keyframes slideUp {
    from { opacity: 0; transform: translateY(30px); }
    to   { opacity: 1; transform: translateY(0); }
  }
  .logo { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 28px; letter-spacing: -1px; margin-bottom: 8px; }
  .logo span { background: linear-gradient(135deg, var(--accent), var(--accent2)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
  .subtitle { color: var(--muted); font-size: 14px; margin-bottom: 36px; }
  .error-box { background: rgba(255,100,100,0.1); border: 1px solid rgba(255,100,100,0.3); color: #ff8080; border-radius: 10px; padding: 12px 16px; font-size: 13px; margin-bottom: 20px; }
  .success-box { background: rgba(100,255,150,0.1); border: 1px solid rgba(100,255,150,0.3); color: #80ffaa; border-radius: 10px; padding: 12px 16px; font-size: 13px; margin-bottom: 20px; }
  label { display: block; font-size: 12px; font-weight: 500; color: var(--muted); text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 8px; }
  input[type="text"], input[type="password"] {
    width: 100%; background: var(--bg); border: 1px solid var(--border);
    border-radius: 12px; padding: 14px 16px; color: var(--text);
    font-family: 'DM Sans', sans-serif; font-size: 15px; outline: none;
    transition: border-color 0.2s; margin-bottom: 20px;
  }
  input:focus { border-color: var(--accent); }
  button[type="submit"] {
    width: 100%; background: linear-gradient(135deg, var(--accent), var(--accent2));
    border: none; border-radius: 12px; padding: 15px; color: #fff;
    font-family: 'Syne', sans-serif; font-size: 15px; font-weight: 700;
    cursor: pointer; transition: opacity 0.2s, transform 0.1s; margin-top: 4px;
  }
  button[type="submit"]:hover { opacity: 0.9; }
  button[type="submit"]:active { transform: scale(0.98); }
  .login-link { text-align: center; margin-top: 24px; font-size: 13px; color: var(--muted); }
  .login-link a { color: var(--accent); text-decoration: none; font-weight: 500; }
  .login-link a:hover { text-decoration: underline; }
</style>
</head>
<body>
<div class="card">
  <div class="logo">Do<span>List</span></div>
  <p class="subtitle">Buat akun baru</p>

  <?php if ($error): ?>
    <div class="error-box">⚠️ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <?php if ($success): ?>
    <div class="success-box">✅ <?= htmlspecialchars($success) ?> <a href="index.php" style="color:inherit;font-weight:600;">Login sekarang</a></div>
  <?php endif; ?>

  <form method="POST">
    <label>Username</label>
    <input type="text" name="username" placeholder="Minimal 3 karakter" required>

    <label>Password</label>
    <input type="password" name="password" placeholder="Minimal 6 karakter" required>

    <label>Konfirmasi Password</label>
    <input type="password" name="confirm" placeholder="Ulangi password" required>

    <button type="submit">Daftar →</button>
  </form>

  <div class="login-link">
    Sudah punya akun? <a href="index.php">Login di sini</a>
  </div>
</div>
</body>
</html>