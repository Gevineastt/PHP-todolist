<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require 'koneksi.php';
$user_id  = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Tambah task
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['task'])) {
    $task = trim($_POST['task']);
    if ($task !== '') {
        $pdo->prepare("INSERT INTO todos (user_id, task) VALUES (?, ?)")
            ->execute([$user_id, $task]);
    }
    header('Location: todolist.php');
    exit;
}

// Tandai done/pending
if (isset($_GET['toggle'])) {
    $stmt = $pdo->prepare("SELECT status FROM todos WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['toggle'], $user_id]);
    $todo = $stmt->fetch();
    if ($todo) {
        $new = $todo['status'] === 'pending' ? 'done' : 'pending';
        $pdo->prepare("UPDATE todos SET status = ? WHERE id = ? AND user_id = ?")
            ->execute([$new, $_GET['toggle'], $user_id]);
    }
    header('Location: todolist.php');
    exit;
}

// Hapus task
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM todos WHERE id = ? AND user_id = ?")
        ->execute([$_GET['delete'], $user_id]);
    header('Location: todolist.php');
    exit;
}

// Ambil semua task
$todos_pending = $pdo->prepare("SELECT * FROM todos WHERE user_id = ? AND status = 'pending' ORDER BY created_at DESC");
$todos_pending->execute([$user_id]);
$pending = $todos_pending->fetchAll();

$todos_done = $pdo->prepare("SELECT * FROM todos WHERE user_id = ? AND status = 'done' ORDER BY created_at DESC");
$todos_done->execute([$user_id]);
$done = $todos_done->fetchAll();

$total   = count($pending) + count($done);
$percent = $total > 0 ? round((count($done) / $total) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>To Do List — Gerardus Malvin</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  :root {
    --bg: #0d0d0f; --card: #16161a; --border: #2a2a32;
    --accent: #7c6aff; --accent2: #ff6a9a; --text: #f0f0f5; --muted: #6b6b80;
    --done-color: #4ade80;
  }
  body {
    min-height: 100vh; background: var(--bg);
    font-family: 'DM Sans', sans-serif; color: var(--text);
    padding: 0 0 60px 0;
  }
  body::before {
    content: ''; position: fixed; width: 600px; height: 600px;
    background: var(--accent); border-radius: 50%; filter: blur(120px);
    opacity: 0.07; top: -200px; left: -200px; pointer-events: none;
  }

  /* HEADER IDENTITAS */
  .identity-header {
    background: var(--card);
    border-bottom: 1px solid var(--border);
    padding: 24px 40px;
    display: flex;
    align-items: center;
    gap: 24px;
    animation: fadeIn 0.4s ease both;
  }
  .identity-photo {
    width: 72px; height: 72px; border-radius: 50%;
    object-fit: cover; border: 2px solid var(--accent);
    flex-shrink: 0;
  }
  .identity-photo-placeholder {
    width: 72px; height: 72px; border-radius: 50%;
    border: 2px dashed var(--accent); background: var(--bg);
    flex-shrink: 0; display: flex; align-items: center;
    justify-content: center; font-size: 28px; color: var(--muted);
  }
  .identity-info { flex: 1; }
  .identity-name {
    font-family: 'Syne', sans-serif; font-weight: 800; font-size: 20px;
    letter-spacing: -0.5px;
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    -webkit-background-clip: text; -webkit-text-fill-color: transparent;
  }
  .identity-nim { font-size: 13px; color: var(--muted); margin-top: 4px; letter-spacing: 0.5px; }
  .identity-course { font-size: 12px; color: var(--muted); margin-top: 2px; }
  .logout-btn {
    font-size: 13px; color: var(--muted); text-decoration: none;
    padding: 8px 16px; border: 1px solid var(--border); border-radius: 8px;
    transition: all 0.2s; white-space: nowrap;
  }
  .logout-btn:hover { color: var(--text); border-color: var(--muted); }

  /* MAIN */
  .container { max-width: 640px; margin: 0 auto; padding: 36px 20px; position: relative; }
  .page-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 28px; letter-spacing: -1px; margin-bottom: 4px; }
  .page-title span { background: linear-gradient(135deg, var(--accent), var(--accent2)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
  .page-subtitle { color: var(--muted); font-size: 14px; margin-bottom: 28px; }

  /* Progress */
  .progress-card {
    background: var(--card); border: 1px solid var(--border);
    border-radius: 20px; padding: 24px 28px; margin-bottom: 24px;
    animation: fadeIn 0.4s 0.1s ease both;
  }
  .progress-top { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 14px; }
  .progress-label { font-size: 13px; color: var(--muted); }
  .progress-percent { font-family: 'Syne', sans-serif; font-size: 32px; font-weight: 800; }
  .progress-bar { height: 6px; background: var(--border); border-radius: 99px; overflow: hidden; }
  .progress-fill {
    height: 100%; border-radius: 99px;
    background: linear-gradient(90deg, var(--accent), var(--accent2));
    transition: width 0.8s cubic-bezier(.22,.68,0,1.2);
    width: <?= $percent ?>%;
  }
  .progress-stats { display: flex; gap: 20px; margin-top: 14px; }
  .stat { font-size: 13px; color: var(--muted); }
  .stat strong { color: var(--text); font-weight: 500; }

  /* Input */
  .input-card {
    background: var(--card); border: 1px solid var(--border);
    border-radius: 20px; padding: 20px 24px; margin-bottom: 24px;
    display: flex; gap: 12px; align-items: center;
    animation: fadeIn 0.4s 0.2s ease both;
  }
  .input-card input[type="text"] {
    flex: 1; background: transparent; border: none; outline: none;
    color: var(--text); font-family: 'DM Sans', sans-serif; font-size: 15px;
  }
  .input-card input::placeholder { color: var(--muted); }
  .input-card button {
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    border: none; border-radius: 10px; padding: 10px 20px;
    color: #fff; font-family: 'Syne', sans-serif; font-size: 13px;
    font-weight: 700; cursor: pointer; white-space: nowrap;
    transition: opacity 0.2s, transform 0.1s;
  }
  .input-card button:hover { opacity: 0.9; }
  .input-card button:active { transform: scale(0.97); }

  .section-title {
    font-size: 11px; font-weight: 600; text-transform: uppercase;
    letter-spacing: 1.2px; color: var(--muted); margin-bottom: 12px; margin-left: 4px;
  }

  /* Todo item */
  .todo-item {
    background: var(--card); border: 1px solid var(--border);
    border-radius: 14px; padding: 16px 20px;
    display: flex; align-items: center; gap: 14px;
    margin-bottom: 10px; transition: border-color 0.2s;
    animation: fadeIn 0.3s ease both;
  }
  .todo-item:hover { border-color: #3a3a45; }
  .todo-item.done { opacity: 0.55; }
  .todo-item.done .task-text { text-decoration: line-through; color: var(--muted); }

  .check-btn {
    width: 22px; height: 22px; border-radius: 50%; flex-shrink: 0;
    border: 2px solid var(--border); background: transparent;
    cursor: pointer; display: flex; align-items: center; justify-content: center;
    transition: all 0.2s; text-decoration: none;
  }
  .check-btn:hover { border-color: var(--accent); }
  .todo-item.done .check-btn { background: var(--done-color); border-color: var(--done-color); }
  .check-icon { color: #000; font-size: 12px; display: none; }
  .todo-item.done .check-icon { display: block; }

  .task-text { flex: 1; font-size: 15px; }

  .action-btns { display: flex; gap: 8px; opacity: 0; transition: opacity 0.2s; }
  .todo-item:hover .action-btns { opacity: 1; }

  .btn-selesai, .btn-hapus {
    font-size: 12px; font-weight: 500; text-decoration: none;
    padding: 5px 12px; border-radius: 8px; transition: all 0.2s; white-space: nowrap;
  }
  .btn-selesai { background: rgba(124,106,255,0.15); color: var(--accent); border: 1px solid rgba(124,106,255,0.3); }
  .btn-selesai:hover { background: rgba(124,106,255,0.3); }
  .btn-hapus { background: rgba(255,100,100,0.1); color: #ff8080; border: 1px solid rgba(255,100,100,0.2); }
  .btn-hapus:hover { background: rgba(255,100,100,0.25); }

  .empty { text-align: center; padding: 40px 20px; color: var(--muted); font-size: 14px; }

  @keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to   { opacity: 1; transform: translateY(0); }
  }
</style>
</head>
<body>

<!-- HEADER IDENTITAS -->
<div class="identity-header">
  <?php
    $foto = '';
    foreach (['foto.jpg','foto.jpeg','foto.png'] as $f) {
      if (file_exists($f)) { $foto = $f; break; }
    }
  ?>
  <?php if ($foto): ?>
    <img src="<?= $foto ?>" alt="Foto" class="identity-photo">
  <?php else: ?>
    <div class="identity-photo-placeholder">👤</div>
  <?php endif; ?>

  <div class="identity-info">
    <div class="identity-name">Gerardus Malvin Easter Saputra</div>
    <div class="identity-nim">NIM : 245314013</div>
    <div class="identity-course">Tugas 5 — PHP To Do List</div>
  </div>

  <a href="logout.php" class="logout-btn">Keluar</a>
</div>

<!-- MAIN CONTENT -->
<div class="container">

  <div class="page-title">To Do <span>List</span></div>
  <p class="page-subtitle">Halo, <?= htmlspecialchars($username) ?>! Apa yang perlu diselesaikan hari ini?</p>

  <!-- Progress -->
  <div class="progress-card">
    <div class="progress-top">
      <div class="progress-label">Progress</div>
      <div class="progress-percent"><?= $percent ?>%</div>
    </div>
    <div class="progress-bar"><div class="progress-fill"></div></div>
    <div class="progress-stats">
      <div class="stat"><strong><?= count($done) ?></strong> selesai</div>
      <div class="stat"><strong><?= count($pending) ?></strong> belum</div>
      <div class="stat"><strong><?= $total ?></strong> total</div>
    </div>
  </div>

  <!-- Input -->
  <form method="POST" class="input-card">
    <input type="text" name="task" placeholder="Tambah tugas baru..." autocomplete="off" required>
    <button type="submit">Tambah</button>
  </form>

  <!-- Pending -->
  <?php if (!empty($pending)): ?>
    <div class="section-title">Belum Selesai (<?= count($pending) ?>)</div>
    <?php foreach ($pending as $i => $todo): ?>
    <div class="todo-item" style="animation-delay:<?= $i*0.05 ?>s">
      <a href="?toggle=<?= $todo['id'] ?>" class="check-btn"><span class="check-icon">✓</span></a>
      <span class="task-text"><?= htmlspecialchars($todo['task']) ?></span>
      <div class="action-btns">
        <a href="?toggle=<?= $todo['id'] ?>" class="btn-selesai">Selesai</a>
        <a href="?delete=<?= $todo['id'] ?>" class="btn-hapus" onclick="return confirm('Hapus tugas ini?')">Hapus</a>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <!-- Done -->
  <?php if (!empty($done)): ?>
    <div class="section-title" style="margin-top:28px;">Selesai (<?= count($done) ?>)</div>
    <?php foreach ($done as $i => $todo): ?>
    <div class="todo-item done" style="animation-delay:<?= $i*0.05 ?>s">
      <a href="?toggle=<?= $todo['id'] ?>" class="check-btn"><span class="check-icon">✓</span></a>
      <span class="task-text"><?= htmlspecialchars($todo['task']) ?></span>
      <div class="action-btns">
        <a href="?toggle=<?= $todo['id'] ?>" class="btn-selesai">Batalkan</a>
        <a href="?delete=<?= $todo['id'] ?>" class="btn-hapus" onclick="return confirm('Hapus tugas ini?')">Hapus</a>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <?php if ($total === 0): ?>
    <div class="empty">Belum ada tugas. Tambahkan tugas pertamamu! ✨</div>
  <?php endif; ?>

</div>
</body>
</html>