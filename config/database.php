<?php
/**
 * Koneksi database (PDO) untuk SiDaMa.
 * Default Laragon: user root, password kosong.
 */

const DB_HOST = '127.0.0.1';
const DB_NAME = 'db_sidama';
const DB_USER = 'root';
const DB_PASS = '';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    // Samakan zona waktu MySQL dengan PHP (WIB) supaya CURDATE()/created_at cocok.
    $pdo->exec("SET time_zone = '+07:00'");
} catch (PDOException $ex) {
    http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><title>Database belum siap</title>'
       . '<div style="font-family:system-ui,sans-serif;max-width:560px;margin:60px auto;padding:0 20px">'
       . '<h2>Koneksi database gagal</h2>'
       . '<p>Pastikan MySQL di Laragon sudah berjalan dan file <code>database/db_sidama.sql</code> '
       . 'sudah di-import lewat phpMyAdmin.</p>'
       . '<pre style="white-space:pre-wrap;background:#f4f5f2;padding:12px;border-radius:8px">'
       . htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre></div>';
    exit;
}
