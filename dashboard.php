<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/layout.php';

cek_login();

/* ---------------- Parameter GET (pencarian, filter, halaman) ---------------- */
$q      = trim((string) ($_GET['q'] ?? ''));
$prodi  = (string) ($_GET['prodi'] ?? '');
$prodi  = in_array($prodi, PRODI_LIST, true) ? $prodi : '';
$page   = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

/* ---------------- Statistik ---------------- */
$totalMhs = (int) $pdo->query('SELECT COUNT(*) FROM mahasiswa')->fetchColumn();

$hariIni = [];
$rows = $pdo->query(
    'SELECT aksi, COUNT(*) AS n, MAX(created_at) AS terakhir
       FROM log_aktivitas
      WHERE created_at >= CURDATE()
      GROUP BY aksi'
)->fetchAll();
foreach ($rows as $r) {
    $hariIni[$r['aksi']] = $r;
}
$nTambah  = (int) ($hariIni['TAMBAH']['n'] ?? 0);
$nHapus   = (int) ($hariIni['HAPUS']['n'] ?? 0);
$nLoginOk = (int) ($hariIni['LOGIN_BERHASIL']['n'] ?? 0);
$nLoginNo = (int) ($hariIni['LOGIN_GAGAL']['n'] ?? 0);

/* ---------------- Daftar mahasiswa ---------------- */
$where  = [];
$params = [];
if ($q !== '') {
    $where[]  = '(nim LIKE ? OR nama LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($prodi !== '') {
    $where[]  = 'prodi = ?';
    $params[] = $prodi;
}
$sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare('SELECT COUNT(*) FROM mahasiswa' . $sqlWhere);
$stmt->execute($params);
$jumlah     = (int) $stmt->fetchColumn();
$totalPage  = max(1, (int) ceil($jumlah / $perPage));
$page       = min($page, $totalPage);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    'SELECT id, nim, nama, prodi, angkatan, email, alamat, status, created_at
       FROM mahasiswa' . $sqlWhere . '
      ORDER BY id ASC
      LIMIT ' . $perPage . ' OFFSET ' . $offset
);
$stmt->execute($params);
$mahasiswa = $stmt->fetchAll();

/* ---------------- Log terbaru ---------------- */
$logs = $pdo->query(
    'SELECT aksi, username_input, detail, ip_address, created_at
       FROM log_aktivitas ORDER BY id DESC LIMIT 6'
)->fetchAll();

/* ---------------- Status form setelah validasi gagal (PRG) ---------------- */
$formErr  = ambil_sekali('form_errors', []);
$formOld  = ambil_sekali('form_old', []);
$formMode = ambil_sekali('form_mode', '');

$tahunIni = (int) date('Y');
$hariIniTgl = date('Y-m-d');

function url_daftar(array $ubah): string
{
    global $q, $prodi, $page;
    $p = array_merge(['q' => $q, 'prodi' => $prodi, 'page' => $page], $ubah);
    $p = array_filter($p, fn($v) => $v !== '' && $v !== null && $v !== 1);
    return 'dashboard.php' . ($p ? '?' . http_build_query($p) : '') . '#daftar';
}

function badge_status(string $s): string
{
    $cls = ['Aktif' => 'b-green', 'Cuti' => 'b-warn', 'Lulus' => 'b-grey', 'Nonaktif' => 'b-red'][$s] ?? 'b-grey';
    return '<span class="badge ' . $cls . '">' . e($s) . '</span>';
}

function err_field(array $err, string $f): string
{
    return isset($err[$f]) ? '<div class="err">' . e($err[$f]) . '</div>' : '';
}

layout_atas('Data Mahasiswa', 'mahasiswa', 'Data Mahasiswa', $q);
?>
      <div class="page-head">
        <div>
          <h1>Data Mahasiswa</h1>
          <p>Tambah, ubah dan hapus data mahasiswa yang tersimpan di database.</p>
        </div>
        <button type="button" class="btn btn-primary" data-open-tambah><?= icon('plus') ?>Tambah Mahasiswa</button>
      </div>

      <div class="stats">
        <div class="card stat">
          <div class="k"><?= icon('person') ?>Total mahasiswa</div>
          <div class="v"><?= $totalMhs ?></div>
          <div class="s">Tersimpan di tabel mahasiswa</div>
        </div>
        <div class="card stat">
          <div class="k c-accent"><?= icon('plus') ?>Ditambah hari ini</div>
          <div class="v"><?= $nTambah ?></div>
          <div class="s"><?= $nTambah ? 'Terakhir ' . e(jam_wib($hariIni['TAMBAH']['terakhir'])) : 'Belum ada hari ini' ?></div>
        </div>
        <div class="card stat">
          <div class="k c-danger"><?= icon('trash') ?>Dihapus hari ini</div>
          <div class="v"><?= $nHapus ?></div>
          <div class="s"><?= $nHapus ? 'Terakhir ' . e(jam_wib($hariIni['HAPUS']['terakhir'])) : 'Belum ada hari ini' ?></div>
        </div>
        <div class="card stat">
          <div class="k c-warn"><?= icon('lock') ?>Login hari ini</div>
          <div class="v"><?= $nLoginOk + $nLoginNo ?></div>
          <div class="s"><?= $nLoginNo ?> gagal · <?= $nLoginOk ?> berhasil</div>
        </div>
      </div>

      <div class="split">
        <div class="card" id="daftar">
          <div class="thead">
            <h2>Daftar mahasiswa</h2>
            <span class="badge b-grey"><?= $jumlah ?> data</span>
            <form method="get" action="dashboard.php" class="thead-tools">
              <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
              <div class="select-sm">
                <select name="prodi" data-autosubmit aria-label="Filter prodi">
                  <option value="">Semua prodi</option>
                  <?php foreach (PRODI_LIST as $p): ?>
                    <option value="<?= e($p) ?>" <?= $p === $prodi ? 'selected' : '' ?>><?= e($p) ?></option>
                  <?php endforeach; ?>
                </select>
                <?= icon('chevron', 16) ?>
              </div>
              <noscript><button class="btn btn-ghost btn-sm">Terapkan</button></noscript>
            </form>
          </div>

          <?php if ($q !== ''): ?>
            <div class="search-note">
              Hasil pencarian untuk <b>"<?= e($q) ?>"</b>
              <a href="<?= e(url_daftar(['q' => null, 'page' => null])) ?>">Hapus pencarian</a>
            </div>
          <?php endif; ?>

          <div class="table-wrap">
            <table id="tabelMhs">
              <thead>
                <tr><th class="w-no">No</th><th>NIM</th><th>Nama</th><th>Prodi</th><th>Angkatan</th><th>Status</th><th class="w-aksi">Aksi</th></tr>
              </thead>
              <tbody>
              <?php if (!$mahasiswa): ?>
                <tr class="empty"><td colspan="7">Tidak ada data mahasiswa<?= $q !== '' || $prodi !== '' ? ' yang cocok dengan filter' : '' ?>.</td></tr>
              <?php endif; ?>
              <?php foreach ($mahasiswa as $i => $m):
                  $baru = substr($m['created_at'], 0, 10) === $hariIniTgl;
                  $dataMhs = [
                      'id' => (int) $m['id'], 'nim' => $m['nim'], 'nama' => $m['nama'], 'prodi' => $m['prodi'],
                      'angkatan' => (string) $m['angkatan'], 'email' => $m['email'] ?? '', 'alamat' => $m['alamat'] ?? '',
                      'status' => $m['status'],
                  ];
              ?>
                <tr class="<?= $baru ? 'row-new' : '' ?>" data-search="<?= e(strtolower($m['nim'] . ' ' . $m['nama'])) ?>">
                  <td><?= $offset + $i + 1 ?></td>
                  <td class="mono"><?= e($m['nim']) ?></td>
                  <td class="name"><b><?= e($m['nama']) ?></b><span><?= e($m['email'] ?: '-') ?></span></td>
                  <td class="nowrap"><?= e($m['prodi']) ?></td>
                  <td><?= e($m['angkatan']) ?></td>
                  <td><div class="badges"><?= $baru ? '<span class="badge b-green" title="Ditambahkan hari ini">Baru</span>' : '' ?><?= !$baru || $m['status'] !== 'Aktif' ? badge_status($m['status']) : '' ?></div></td>
                  <td>
                    <div class="act">
                      <button type="button" class="ib" title="Ubah" aria-label="Ubah <?= e($m['nama']) ?>"
                              data-edit='<?= e(json_encode($dataMhs, JSON_UNESCAPED_UNICODE)) ?>'><?= icon('edit', 16) ?></button>
                      <button type="button" class="ib del" title="Hapus" aria-label="Hapus <?= e($m['nama']) ?>"
                              data-hapus='<?= e(json_encode($dataMhs, JSON_UNESCAPED_UNICODE)) ?>'><?= icon('trash', 16) ?></button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
                <tr class="empty" id="emptyLive" hidden><td colspan="7">Tidak ada baris yang cocok. Tekan Enter untuk mencari di seluruh database.</td></tr>
              </tbody>
            </table>
          </div>

          <div class="pager">
            <span>Menampilkan <?= $jumlah ? ($offset + 1) . '–' . ($offset + count($mahasiswa)) : '0' ?> dari <?= $jumlah ?> data</span>
            <span class="pager-nav">
              <?php if ($page > 1): ?><a class="ib" href="<?= e(url_daftar(['page' => $page - 1])) ?>" aria-label="Halaman sebelumnya"><?= icon('left', 16) ?></a><?php endif; ?>
              Halaman <?= $page ?> dari <?= $totalPage ?>
              <?php if ($page < $totalPage): ?><a class="ib" href="<?= e(url_daftar(['page' => $page + 1])) ?>" aria-label="Halaman berikutnya"><?= icon('right', 16) ?></a><?php endif; ?>
            </span>
          </div>
        </div>

        <div class="card log">
          <div class="h"><h2>Log aktivitas</h2><span class="badge b-grey">IP tercatat</span></div>
          <?php if (!$logs): ?>
            <div class="ev-empty">Belum ada aktivitas tercatat.</div>
          <?php endif; ?>
          <?php foreach ($logs as $l): [$ic, $tone] = gaya_log($l['aksi']); ?>
            <div class="ev" title="<?= e($l['detail']) ?>">
              <div class="dot <?= $tone ?>"><?= icon($ic, 16) ?></div>
              <div class="t"><b><?= e(label_log($l)) ?></b><span class="mono"><?= e($l['ip_address']) ?> · <?= e(jam($l['created_at'])) ?></span></div>
            </div>
          <?php endforeach; ?>
          <a class="log-more" href="log.php">Lihat semua log <?= icon('right', 14) ?></a>
        </div>
      </div>

<?php
/* ======================= Modal tambah / ubah ======================= */
$isUbah  = $formMode === 'ubah';
$open    = $formMode !== '';
$o = fn(string $k, string $d = '') => (string) ($formOld[$k] ?? $d);
?>
<div class="overlay" id="modalForm" <?= $open ? '' : 'hidden' ?> data-modal>
  <form class="card modal modal-form" method="post" id="formMhs"
        action="<?= $isUbah ? 'proses/ubah.php' : 'proses/tambah.php' ?>" novalidate
        role="dialog" aria-modal="true" aria-labelledby="formTitle">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($o('id')) ?>">
    <div class="modal-head">
      <div>
        <h2 id="formTitle"><?= $isUbah ? 'Ubah mahasiswa' : 'Tambah mahasiswa' ?></h2>
        <div class="modal-sub">Data tersimpan ke tabel <span class="mono">mahasiswa</span>.</div>
      </div>
      <button type="button" class="ib" data-close aria-label="Tutup"><?= icon('x', 16) ?></button>
    </div>
    <div class="modal-body form-grid">
      <div class="field<?= isset($formErr['nim']) ? ' has-err' : '' ?>">
        <label for="f_nim">NIM</label>
        <input class="input mono" id="f_nim" name="nim" value="<?= e($o('nim')) ?>" inputmode="numeric" maxlength="10" placeholder="10 digit angka" required>
        <?= err_field($formErr, 'nim') ?>
      </div>
      <div class="field<?= isset($formErr['angkatan']) ? ' has-err' : '' ?>">
        <label for="f_angkatan">Angkatan</label>
        <div class="select">
          <select class="input" id="f_angkatan" name="angkatan">
            <?php $angk = $o('angkatan', (string) $tahunIni);
            for ($y = $tahunIni + 1; $y >= 2015; $y--): ?>
              <option value="<?= $y ?>" <?= (string) $y === $angk ? 'selected' : '' ?>><?= $y ?></option>
            <?php endfor; ?>
          </select><?= icon('chevron') ?>
        </div>
        <?= err_field($formErr, 'angkatan') ?>
      </div>
      <div class="field span2<?= isset($formErr['nama']) ? ' has-err' : '' ?>">
        <label for="f_nama">Nama lengkap</label>
        <input class="input" id="f_nama" name="nama" value="<?= e($o('nama')) ?>" maxlength="100" placeholder="Masukkan nama lengkap" required>
        <?= err_field($formErr, 'nama') ?>
      </div>
      <div class="field<?= isset($formErr['prodi']) ? ' has-err' : '' ?>">
        <label for="f_prodi">Program studi</label>
        <div class="select">
          <select class="input" id="f_prodi" name="prodi">
            <?php foreach (PRODI_LIST as $p): ?>
              <option value="<?= e($p) ?>" <?= $p === $o('prodi', PRODI_LIST[0]) ? 'selected' : '' ?>><?= e($p) ?></option>
            <?php endforeach; ?>
          </select><?= icon('chevron') ?>
        </div>
        <?= err_field($formErr, 'prodi') ?>
      </div>
      <div class="field<?= isset($formErr['status']) ? ' has-err' : '' ?>">
        <label for="f_status">Status</label>
        <div class="select">
          <select class="input" id="f_status" name="status">
            <?php foreach (STATUS_LIST as $s): ?>
              <option value="<?= e($s) ?>" <?= $s === $o('status', 'Aktif') ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
          </select><?= icon('chevron') ?>
        </div>
        <?= err_field($formErr, 'status') ?>
      </div>
      <div class="field span2<?= isset($formErr['email']) ? ' has-err' : '' ?>">
        <label for="f_email">Email</label>
        <input class="input" id="f_email" name="email" type="email" value="<?= e($o('email')) ?>" maxlength="100" placeholder="nama@mhs.example">
        <?= err_field($formErr, 'email') ?>
      </div>
      <div class="field span2<?= isset($formErr['alamat']) ? ' has-err' : '' ?>">
        <label for="f_alamat">Alamat</label>
        <textarea class="input textarea" id="f_alamat" name="alamat" rows="3" placeholder="Kecamatan, kota"><?= e($o('alamat')) ?></textarea>
        <?= err_field($formErr, 'alamat') ?>
      </div>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn btn-ghost" data-close>Batal</button>
      <button type="submit" class="btn btn-primary" id="formSubmit"><?= $isUbah ? 'Simpan Perubahan' : 'Simpan Data' ?></button>
    </div>
  </form>
</div>

<!-- ======================= Modal hapus ======================= -->
<div class="overlay" id="modalHapus" hidden data-modal>
  <form class="card modal modal-hapus" method="post" action="proses/hapus.php"
        role="alertdialog" aria-modal="true" aria-labelledby="hapusTitle">
    <?= csrf_field() ?>
    <input type="hidden" name="id" id="h_id">
    <input type="hidden" name="nim" id="h_nim">
    <div class="dot-lg tone-red"><?= icon('trash', 24) ?></div>
    <div>
      <h2 id="hapusTitle">Hapus data mahasiswa?</h2>
      <p class="modal-sub">Data berikut akan dihapus permanen dari database.</p>
    </div>
    <div class="target">
      <div><b id="h_nama">-</b><div class="target-sub" id="h_info">-</div></div>
      <span class="mono" id="h_nimtxt">-</span>
    </div>
    <div class="modal-actions">
      <button type="button" class="btn btn-ghost" data-close>Batal</button>
      <button type="submit" class="btn btn-danger">Ya, Hapus Data</button>
    </div>
  </form>
</div>
<?php layout_bawah(); ?>
