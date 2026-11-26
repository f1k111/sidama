<?php
require_once __DIR__ . '/../config/app.php';

cek_login('../login.php');
wajib_post('../dashboard.php');
wajib_csrf('../dashboard.php');

$id = (int) ($_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM mahasiswa WHERE id = ?');
$st->execute([$id]);
$lama = $st->fetch();

if (!$lama) {
    flash('error', 'Data mahasiswa tidak ditemukan (mungkin sudah dihapus).');
    redirect('../dashboard.php');
}

[$d, $err] = validasi_mahasiswa($_POST, $id);

if ($err) {
    simpan_sekali('form_errors', $err);
    simpan_sekali('form_old', $d + ['id' => $id]);
    simpan_sekali('form_mode', 'ubah');
    flash('error', 'Perubahan belum tersimpan. Periksa isian yang ditandai.');
    redirect('../dashboard.php');
}

// Catat field apa saja yang berubah (masuk ke detail log).
$beda = [];
foreach (['nim', 'nama', 'prodi', 'angkatan', 'status', 'email', 'alamat'] as $k) {
    $a = (string) ($lama[$k] ?? '');
    $b = (string) $d[$k];
    if ($a !== $b) {
        $beda[] = $k === 'alamat'
            ? 'alamat'
            : $k . ' (' . ($a === '' ? '-' : $a) . ' → ' . ($b === '' ? '-' : $b) . ')';
    }
}

if (!$beda) {
    flash('success', 'Tidak ada perubahan pada data ' . $d['nama'] . '.');
    redirect('../dashboard.php');
}

try {
    $st = $pdo->prepare(
        'UPDATE mahasiswa SET nim = ?, nama = ?, prodi = ?, angkatan = ?, email = ?, alamat = ?, status = ?
          WHERE id = ?'
    );
    $st->execute([$d['nim'], $d['nama'], $d['prodi'], (int) $d['angkatan'],
        $d['email'] ?: null, $d['alamat'] ?: null, $d['status'], $id]);
} catch (PDOException $ex) {
    flash('error', 'Gagal menyimpan perubahan: NIM mungkin sudah terdaftar.');
    redirect('../dashboard.php');
}

catat_log('UBAH', 'NIM ' . $d['nim'] . ' · ' . $d['nama'] . ' · diubah: ' . implode(', ', $beda));
flash('success', 'Data ' . $d['nama'] . ' (' . $d['nim'] . ') berhasil diubah.');
redirect('../dashboard.php');
