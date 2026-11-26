<?php
require_once __DIR__ . '/../config/app.php';

cek_login('../login.php');
wajib_post('../dashboard.php');
wajib_csrf('../dashboard.php');

$id  = (int) ($_POST['id'] ?? 0);
$nim = trim((string) ($_POST['nim'] ?? ''));

// id + nim harus cocok supaya yang terhapus pasti data yang tampil di konfirmasi.
$st = $pdo->prepare('SELECT * FROM mahasiswa WHERE id = ? AND nim = ?');
$st->execute([$id, $nim]);
$m = $st->fetch();

if (!$m) {
    flash('error', 'Data mahasiswa tidak ditemukan (mungkin sudah dihapus).');
    redirect('../dashboard.php');
}

$pdo->prepare('DELETE FROM mahasiswa WHERE id = ?')->execute([$id]);

catat_log('HAPUS', 'NIM ' . $m['nim'] . ' · ' . $m['nama'] . ' · ' . $m['prodi'] . ' ' . $m['angkatan']);
flash('success', 'Mahasiswa ' . $m['nama'] . ' (' . $m['nim'] . ') berhasil dihapus.');
redirect('../dashboard.php');
