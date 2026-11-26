<?php
require_once __DIR__ . '/config/app.php';

if (!empty($_SESSION['admin_id'])) {
    catat_log('LOGOUT', 'Logout dari sesi ' . session_id());
}

// Hapus seluruh data sesi beserta cookie-nya.
$_SESSION = [];
$p = session_get_cookie_params();
setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
session_destroy();

session_start();
flash('success', 'Anda sudah keluar.');
redirect('login.php');
