<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/layout.php';

cek_login();

$fIp   = trim((string) ($_GET['ip'] ?? ''));
$fAksi = (string) ($_GET['aksi'] ?? '');
$fAksi = in_array($fAksi, AKSI_LIST, true) ? $fAksi : '';
$page  = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 50;

// Daftar IP yang pernah tercatat + jumlah aktivitasnya (untuk filter & ringkasan).
$ipList = $pdo->query(
    'SELECT ip_address, COUNT(*) AS n, MAX(created_at) AS terakhir
       FROM log_aktivitas GROUP BY ip_address ORDER BY terakhir DESC'
)->fetchAll();

$where  = [];
$params = [];
if ($fIp !== '') {
    $where[]  = 'l.ip_address = ?';
    $params[] = $fIp;
}
if ($fAksi !== '') {
    $where[]  = 'l.aksi = ?';
    $params[] = $fAksi;
}
$sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$st = $pdo->prepare('SELECT COUNT(*) FROM log_aktivitas l' . $sqlWhere);
$st->execute($params);
$jumlah    = (int) $st->fetchColumn();
$totalPage = max(1, (int) ceil($jumlah / $perPage));
$page      = min($page, $totalPage);
$offset    = ($page - 1) * $perPage;

$st = $pdo->prepare(
    'SELECT l.*, a.nama_lengkap
       FROM log_aktivitas l
       LEFT JOIN admin a ON a.id = l.admin_id' . $sqlWhere . '
      ORDER BY l.id DESC
      LIMIT ' . $perPage . ' OFFSET ' . $offset
);
$st->execute($params);
$logs = $st->fetchAll();

$labelAksi = [
    'LOGIN_BERHASIL' => 'Login berhasil', 'LOGIN_GAGAL' => 'Login gagal', 'LOGOUT' => 'Logout',
    'TAMBAH' => 'Tambah', 'UBAH' => 'Ubah', 'HAPUS' => 'Hapus',
];
$badgeAksi = [
    'LOGIN_BERHASIL' => 'b-green', 'LOGIN_GAGAL' => 'b-warn', 'LOGOUT' => 'b-grey',
    'TAMBAH' => 'b-green', 'UBAH' => 'b-green', 'HAPUS' => 'b-red',
];

function url_log(array $ubah): string
{
    global $fIp, $fAksi, $page;
    $p = array_merge(['ip' => $fIp, 'aksi' => $fAksi, 'page' => $page], $ubah);
    $p = array_filter($p, fn($v) => $v !== '' && $v !== null && $v !== 1);
    return 'log.php' . ($p ? '?' . http_build_query($p) : '');
}

layout_atas('Log Aktivitas', 'log', 'Log Aktivitas');
?>
      <div class="page-head">
        <div>
          <h1>Log Aktivitas</h1>
          <p>Setiap login, logout, tambah, ubah dan hapus dicatat beserta IP pelaku. Cocokkan dengan capture Wireshark.</p>
        </div>
      </div>

      <?php if ($ipList): ?>
      <div class="ip-chips">
        <?php foreach ($ipList as $ip): ?>
          <a class="ip-chip<?= $fIp === $ip['ip_address'] ? ' on' : '' ?>"
             href="<?= e(url_log(['ip' => $fIp === $ip['ip_address'] ? null : $ip['ip_address'], 'page' => null])) ?>">
            <span class="mono"><?= e($ip['ip_address']) ?></span>
            <span class="chip-n"><?= (int) $ip['n'] ?></span>
            <span class="chip-t">terakhir <?= e(jam_wib($ip['terakhir'])) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <div class="card">
        <form class="thead thead-filter" method="get" action="log.php">
          <h2>Riwayat</h2>
          <span class="badge b-grey"><?= $jumlah ?> entri</span>
          <div class="thead-tools">
            <div class="select-sm">
              <select name="ip" data-autosubmit aria-label="Filter IP">
                <option value="">Semua IP</option>
                <?php foreach ($ipList as $ip): ?>
                  <option value="<?= e($ip['ip_address']) ?>" <?= $fIp === $ip['ip_address'] ? 'selected' : '' ?>><?= e($ip['ip_address']) ?></option>
                <?php endforeach; ?>
              </select><?= icon('chevron', 16) ?>
            </div>
            <div class="select-sm">
              <select name="aksi" data-autosubmit aria-label="Filter aksi">
                <option value="">Semua aksi</option>
                <?php foreach (AKSI_LIST as $a): ?>
                  <option value="<?= e($a) ?>" <?= $fAksi === $a ? 'selected' : '' ?>><?= e($labelAksi[$a]) ?></option>
                <?php endforeach; ?>
              </select><?= icon('chevron', 16) ?>
            </div>
            <?php if ($fIp !== '' || $fAksi !== ''): ?>
              <a class="btn btn-ghost btn-sm" href="log.php">Reset</a>
            <?php endif; ?>
            <noscript><button class="btn btn-ghost btn-sm">Terapkan</button></noscript>
          </div>
        </form>

        <div class="table-wrap">
          <table class="log-table">
            <thead>
              <tr><th>Waktu</th><th>IP</th><th>Aksi</th><th>Username</th><th>Detail</th><th>User-Agent</th></tr>
            </thead>
            <tbody>
            <?php if (!$logs): ?>
              <tr class="empty"><td colspan="6">Belum ada log<?= $where ? ' yang cocok dengan filter' : '' ?>.</td></tr>
            <?php endif; ?>
            <?php foreach ($logs as $l): ?>
              <tr>
                <td class="nowrap"><span class="mono"><?= e(date('H.i.s', strtotime($l['created_at']))) ?></span><div class="sub"><?= e(tanggal($l['created_at'])) ?></div></td>
                <td class="nowrap"><a class="mono ip-link" href="<?= e(url_log(['ip' => $l['ip_address'], 'page' => null])) ?>"><?= e($l['ip_address']) ?></a></td>
                <td class="nowrap"><span class="badge <?= $badgeAksi[$l['aksi']] ?? 'b-grey' ?>"><?= e($labelAksi[$l['aksi']] ?? $l['aksi']) ?></span></td>
                <td class="nowrap"><span class="mono"><?= e($l['username_input'] ?? '-') ?></span><?php if ($l['nama_lengkap']): ?><div class="sub"><?= e($l['nama_lengkap']) ?></div><?php endif; ?></td>
                <td class="detail"><?= e($l['detail']) ?></td>
                <td class="ua" title="<?= e($l['user_agent']) ?>"><?= e($l['user_agent'] ?: '-') ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="pager">
          <span>Menampilkan <?= $jumlah ? ($offset + 1) . '–' . ($offset + count($logs)) : '0' ?> dari <?= $jumlah ?> entri</span>
          <span class="pager-nav">
            <?php if ($page > 1): ?><a class="ib" href="<?= e(url_log(['page' => $page - 1])) ?>" aria-label="Halaman sebelumnya"><?= icon('left', 16) ?></a><?php endif; ?>
            Halaman <?= $page ?> dari <?= $totalPage ?>
            <?php if ($page < $totalPage): ?><a class="ib" href="<?= e(url_log(['page' => $page + 1])) ?>" aria-label="Halaman berikutnya"><?= icon('right', 16) ?></a><?php endif; ?>
          </span>
        </div>
      </div>
<?php layout_bawah(); ?>
