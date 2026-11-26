<?php
require_once __DIR__ . '/../config/app.php';

cek_login('../login.php');
wajib_post('../dashboard.php');
wajib_csrf('../dashboard.php');

[$d, $err] = validasi_mahasiswa($_POST);

if ($err) {
    simpan_sekali('form_errors', $err);
    simpan_sekali('form_old', $d);
    simpan_sekali('form_mode', 'tambah');
    flash('error', 'Data belum tersimpan. Periksa isian yang ditandai.');
    redirect('../dashboard.php');
}

try {
    $st = $pdo->prepare(
        'INSERT INTO mahasiswa (nim, nama, prodi, angkatan, email, alamat, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $st->execute([$d['nim'], $d['nama'], $d['prodi'], (int) $d['angkatan'],
        $d['email'] ?: null, $d['alamat'] ?: null, $d['status']]);
} catch (PDOException $ex) {
    // Antisipasi NIM kembar yang lolos karena dua request bersamaan.
    flash('error', 'Gagal menyimpan data: NIM mungkin sudah terdaftar.');
    redirect('../dashboard.php');
}

catat_log('TAMBAH', 'NIM ' . $d['nim'] . ' · ' . $d['nama'] . ' · ' . $d['prodi'] . ' ' . $d['angkatan'] . ' · ' . $d['status']);
flash('success', 'Mahasiswa ' . $d['nama'] . ' (' . $d['nim'] . ') berhasil ditambahkan.');
redirect('../dashboard.php');
