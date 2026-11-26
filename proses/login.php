<?php
require_once __DIR__ . '/../config/app.php';

wajib_post('../login.php');

$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$ingat    = !empty($_POST['ingat']);

wajib_csrf('../login.php');

if ($username === '' || $password === '') {
    catat_log('LOGIN_GAGAL', 'Username atau password kosong', null, mb_substr($username, 0, 100));
    simpan_sekali('login_username', $username);
    flash('error', 'Username dan password wajib diisi.');
    redirect('../login.php');
}

$stmt = $pdo->prepare('SELECT id, username, password, nama_lengkap FROM admin WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
$admin = $stmt->fetch();

if (!$admin || !password_verify($password, $admin['password'])) {
    $alasan = $admin ? 'Password salah' : 'Username tidak terdaftar';
    catat_log('LOGIN_GAGAL', $alasan, null, mb_substr($username, 0, 100));
    simpan_sekali('login_username', $username);
    flash('error', 'Username atau password salah.');
    redirect('../login.php');
}

// Login berhasil: ganti session ID untuk mencegah session fixation.
session_regenerate_id(true);
$_SESSION['admin_id']     = (int) $admin['id'];
$_SESSION['username']     = $admin['username'];
$_SESSION['nama_lengkap'] = $admin['nama_lengkap'];
$_SESSION['login_at']     = date('Y-m-d H:i:s');

if ($ingat) {
    // "Ingat saya": cookie sesi bertahan 7 hari.
    $p = session_get_cookie_params();
    setcookie(session_name(), session_id(), [
        'expires'  => time() + 7 * 24 * 3600,
        'path'     => $p['path'],
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

catat_log('LOGIN_BERHASIL', 'Login sebagai ' . $admin['nama_lengkap'] . ($ingat ? ' (ingat saya)' : ''),
    (int) $admin['id'], $admin['username']);

flash('success', 'Selamat datang, ' . $admin['nama_lengkap'] . '.');
redirect('../dashboard.php');
