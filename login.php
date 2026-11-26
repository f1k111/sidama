<?php
require_once __DIR__ . '/config/app.php';

if (!empty($_SESSION['admin_id'])) {
    redirect('dashboard.php');
}

$flash    = ambil_flash();
$oldUser  = ambil_sekali('login_username', '');
$serverIp = ip_server();
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk · SiDaMa</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
<div class="wrapL">
  <section class="left">
    <div class="brand brand-light"><div class="mark">S</div><div><b>SiDaMa</b><small>Sistem Data Mahasiswa</small></div></div>

    <form class="formbox" method="post" action="proses/login.php" autocomplete="off">
      <?= csrf_field() ?>
      <div class="formhead">
        <span class="badge b-green"><?= icon('lock', 14) ?>Panel Admin</span>
        <h1>Masuk untuk mengelola data mahasiswa</h1>
        <p class="sub">Gunakan akun yang diberikan oleh pengelola sistem.</p>
      </div>

      <?php if ($flash): ?>
        <div class="flash flash-<?= $flash['type'] === 'success' ? 'ok' : 'err' ?>" role="alert">
          <?= icon($flash['type'] === 'success' ? 'check' : 'x') ?><span><?= e($flash['message']) ?></span>
        </div>
      <?php endif; ?>

      <div class="field">
        <label for="username">Username</label>
        <div class="input">
          <?= icon('user', 18, 'muted') ?>
          <input id="username" name="username" type="text" value="<?= e($oldUser) ?>" placeholder="Masukkan username" required autofocus>
        </div>
      </div>

      <div class="field">
        <label for="password">Password</label>
        <div class="input">
          <?= icon('lock', 18, 'muted') ?>
          <input id="password" name="password" type="password" placeholder="Masukkan password" required>
          <button type="button" class="eye" data-toggle-password="password" aria-label="Tampilkan password">
            <span class="eye-on"><?= icon('eye') ?></span><span class="eye-off"><?= icon('eye-off') ?></span>
          </button>
        </div>
      </div>

      <label class="check"><input type="checkbox" name="ingat" value="1"><span class="box"><?= icon('check', 12) ?></span>Ingat saya</label>

      <button type="submit" class="btn btn-primary btn-lg">Masuk ke Dashboard</button>

      <div class="note-warn">
        <?= icon('warn') ?>
        <span>Koneksi memakai <b>HTTP</b> tanpa enkripsi. Username dan password terkirim sebagai teks biasa di jaringan.</span>
      </div>
    </form>

    <div class="foot-note">Teknik Informatika · Universitas Muhammadiyah Sukabumi</div>
  </section>

  <section class="right" aria-label="Informasi server">
    <div class="grid-bg"></div>
    <span class="badge live"><span class="live-dot"></span>Server lokal aktif</span>
    <div class="big">Data mahasiswa,<br>satu tempat,<br><span>terpantau.</span></div>
    <div class="net">
      <div class="node"><b>Server Laragon</b><span>Apache · MySQL</span><span class="mono ip"><?= e($serverIp) ?></span></div>
      <div class="wire"></div>
      <div class="node node-mid"><b>Hotspot</b><span>Infinix Hot 12 Pro</span><span class="mono ip"><?= e(ip_gateway($serverIp)) ?></span></div>
      <div class="wire"></div>
      <div class="node"><b>Perangkat klien</b><span>Browser</span><span class="mono ip"><?= e(ip_subnet_klien($serverIp)) ?></span></div>
    </div>
    <div class="infos">
      <div class="info">Alamat akses<b class="mono">/sidama</b></div>
      <div class="info">Protokol<b>HTTP · port 80</b></div>
      <div class="info">Database<b class="mono">db_sidama</b></div>
    </div>
  </section>
</div>
<script src="assets/js/app.js"></script>
</body>
</html>
