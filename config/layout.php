<?php
/**
 * Kerangka halaman admin (sidebar + topbar) dipakai dashboard.php & log.php.
 */

function layout_atas(string $judul, string $aktif, string $crumb, string $q = ''): void
{
    global $pdo;
    $jmlMhs = (int) $pdo->query('SELECT COUNT(*) FROM mahasiswa')->fetchColumn();
    $jmlLog = (int) $pdo->query('SELECT COUNT(*) FROM log_aktivitas')->fetchColumn();
    $user   = $_SESSION['username'] ?? '';
    $nama   = $_SESSION['nama_lengkap'] ?? '';
    $flash  = ambil_flash();
    ?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> · SiDaMa</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app">
  <aside class="side" id="sidebar">
    <div class="brand"><div class="mark">S</div><div><b>SiDaMa</b><small>Sistem Data Mahasiswa</small></div>
      <button type="button" class="side-close" data-close-sidebar aria-label="Tutup menu"><?= icon('x') ?></button></div>
    <nav class="nav">
      <div class="lbl">Menu</div>
      <a href="dashboard.php" class="<?= $aktif === 'dashboard' ? 'on' : '' ?>"><?= icon('grid') ?>Dashboard</a>
      <a href="dashboard.php#daftar" class="<?= $aktif === 'mahasiswa' ? 'on' : '' ?>"><?= icon('users') ?>Data Mahasiswa<span class="count"><?= $jmlMhs ?></span></a>
      <a href="log.php" class="<?= $aktif === 'log' ? 'on' : '' ?>"><?= icon('list') ?>Log Aktivitas<span class="count"><?= $jmlLog ?></span></a>
    </nav>
    <nav class="nav">
      <div class="lbl">Akun</div>
      <a href="logout.php"><?= icon('logout') ?>Keluar</a>
    </nav>
    <div class="side-foot">
      <div class="row"><span>Server</span><span class="mono"><?= e(ip_server()) ?></span></div>
      <div class="row"><span>Protokol</span><span>HTTP :80</span></div>
      <div class="row"><span>Sesi</span><span class="sesi-on">Aktif</span></div>
    </div>
  </aside>
  <div class="side-backdrop" data-close-sidebar></div>

  <div class="main">
    <header class="top">
      <button type="button" class="ib menu-btn" data-open-sidebar aria-label="Buka menu"><?= icon('menu') ?></button>
      <div class="crumb">Admin / <b><?= e($crumb) ?></b></div>
      <form class="input search" method="get" action="dashboard.php" role="search">
        <?= icon('search', 18, 'muted') ?>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari NIM atau nama mahasiswa" autocomplete="off" data-table-search>
      </form>
      <div class="user" title="<?= e($nama) ?>">
        <div class="avatar"><?= e(strtoupper(mb_substr($user, 0, 1))) ?></div>
        <div class="user-txt"><b><?= e($user) ?></b><div>Administrator</div></div>
      </div>
    </header>
    <main class="content">
    <?php if ($flash): ?>
      <div class="flash flash-<?= $flash['type'] === 'success' ? 'ok' : 'err' ?>" role="status">
        <?= icon($flash['type'] === 'success' ? 'check' : 'warn') ?>
        <span><?= e($flash['message']) ?></span>
        <button type="button" class="flash-x" data-dismiss aria-label="Tutup"><?= icon('x', 16) ?></button>
      </div>
    <?php endif;
}

function layout_bawah(): void
{
    ?>
    </main>
  </div>
</div>
<script src="assets/js/app.js"></script>
</body>
</html>
<?php
}
