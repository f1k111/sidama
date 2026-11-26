<?php
/**
 * Bootstrap aplikasi SiDaMa: error reporting, zona waktu, sesi, koneksi DB
 * dan fungsi bantu yang dipakai semua halaman.
 */

// Mode development: tampilkan semua error PHP.
error_reporting(E_ALL);
ini_set('display_errors', '1');

date_default_timezone_set('Asia/Jakarta');

// Sesi: cookie PHPSESSID, HttpOnly, SameSite=Lax. Sengaja tanpa flag Secure
// karena website berjalan di HTTP biasa (port 80) untuk keperluan praktikum.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/database.php';

const PRODI_LIST  = ['Teknik Informatika', 'Sistem Informasi'];
const STATUS_LIST = ['Aktif', 'Cuti', 'Lulus', 'Nonaktif'];
const AKSI_LIST   = ['LOGIN_BERHASIL', 'LOGIN_GAGAL', 'LOGOUT', 'TAMBAH', 'UBAH', 'HAPUS'];

/* ------------------------------------------------------------------ */
/* Keluaran & navigasi                                                 */
/* ------------------------------------------------------------------ */

/** Escape untuk HTML (wajib dipakai untuk semua data dinamis). */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Redirect lalu hentikan skrip. Path relatif terhadap skrip yang memanggil. */
function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

/** Wajib login. $loginPath relatif dari skrip pemanggil. */
function cek_login(string $loginPath = 'login.php'): void
{
    if (empty($_SESSION['admin_id'])) {
        flash('error', 'Silakan login terlebih dahulu.');
        redirect($loginPath);
    }
}

/** Hanya izinkan method POST untuk skrip proses. */
function wajib_post(string $fallback): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        redirect($fallback);
    }
}

/* ------------------------------------------------------------------ */
/* Flash message & data sekali pakai (pola PRG)                        */
/* ------------------------------------------------------------------ */

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function ambil_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** Simpan data sementara di sesi (mis. error validasi + input lama). */
function simpan_sekali(string $key, $value): void
{
    $_SESSION['_once'][$key] = $value;
}

function ambil_sekali(string $key, $default = null)
{
    $v = $_SESSION['_once'][$key] ?? $default;
    unset($_SESSION['_once'][$key]);
    return $v;
}

/* ------------------------------------------------------------------ */
/* CSRF token (field "csrf_token" di setiap form POST)                 */
/* ------------------------------------------------------------------ */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function cek_csrf(): bool
{
    $t = $_POST['csrf_token'] ?? '';
    return is_string($t) && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $t);
}

/* ------------------------------------------------------------------ */
/* Jaringan                                                            */
/* ------------------------------------------------------------------ */

/** IP pelaku request (tanpa percaya header X-Forwarded-For). */
function ip_klien(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if (str_starts_with($ip, '::ffff:')) {
        $ip = substr($ip, 7);
    }
    return $ip;
}

/**
 * IP server. Jika dibuka lewat localhost, SERVER_ADDR berisi 127.0.0.1/::1,
 * jadi dicari IPv4 LAN milik laptop sebagai gantinya.
 */
function ip_server(): string
{
    $ip = $_SERVER['SERVER_ADDR'] ?? '';
    if (str_starts_with($ip, '::ffff:')) {
        $ip = substr($ip, 7);
    }
    if ($ip !== '' && $ip !== '127.0.0.1' && $ip !== '::1') {
        return $ip;
    }
    $kandidat = @gethostbynamel(gethostname()) ?: [];
    foreach ($kandidat as $c) {
        // Lewati loopback dan alamat link-local (APIPA).
        if (!str_starts_with($c, '127.') && !str_starts_with($c, '169.254.')) {
            return $c;
        }
    }
    return $ip !== '' ? $ip : '127.0.0.1';
}

/** "192.168.43.105" -> "192.168.43" (null jika bukan IPv4). */
function prefix_ipv4(string $ip): ?string
{
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return null;
    }
    return implode('.', array_slice(explode('.', $ip), 0, 3));
}

function ip_gateway(string $serverIp): string
{
    $p = prefix_ipv4($serverIp);
    return $p ? $p . '.1' : '-';
}

function ip_subnet_klien(string $serverIp): string
{
    $p = prefix_ipv4($serverIp);
    return $p ? $p . '.x' : '-';
}

/* ------------------------------------------------------------------ */
/* Log aktivitas                                                       */
/* ------------------------------------------------------------------ */

function catat_log(string $aksi, string $detail = '', ?int $adminId = null, ?string $usernameInput = null): void
{
    global $pdo;
    $stmt = $pdo->prepare(
        'INSERT INTO log_aktivitas (admin_id, username_input, aksi, detail, ip_address, user_agent)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $adminId ?? ($_SESSION['admin_id'] ?? null),
        $usernameInput ?? ($_SESSION['username'] ?? null),
        $aksi,
        $detail,
        ip_klien(),
        mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
    ]);
}

/** Label singkat untuk satu baris log, mis. "Tambah data · 2430511033". */
function label_log(array $log): string
{
    $nim = '';
    if (preg_match('/\b(\d{10})\b/', (string) $log['detail'], $m)) {
        $nim = $m[1];
    }
    $user = $log['username_input'] !== null && $log['username_input'] !== '' ? $log['username_input'] : '(kosong)';
    switch ($log['aksi']) {
        case 'LOGIN_BERHASIL': return 'Login berhasil · ' . $user;
        case 'LOGIN_GAGAL':    return 'Login gagal · ' . $user;
        case 'LOGOUT':         return 'Logout · ' . $user;
        case 'TAMBAH':         return 'Tambah data' . ($nim ? ' · ' . $nim : '');
        case 'UBAH':           return 'Ubah data' . ($nim ? ' · ' . $nim : '');
        case 'HAPUS':          return 'Hapus data' . ($nim ? ' · ' . $nim : '');
    }
    return $log['aksi'];
}

/** [ikon, kelas warna] untuk tiap aksi log. */
function gaya_log(string $aksi): array
{
    return match ($aksi) {
        'LOGIN_BERHASIL' => ['check', 'tone-green'],
        'LOGIN_GAGAL'    => ['x', 'tone-warn'],
        'LOGOUT'         => ['logout', 'tone-grey'],
        'TAMBAH'         => ['plus', 'tone-green'],
        'UBAH'           => ['edit', 'tone-green'],
        'HAPUS'          => ['trash', 'tone-red'],
        default          => ['list', 'tone-grey'],
    };
}

/* ------------------------------------------------------------------ */
/* Format waktu                                                        */
/* ------------------------------------------------------------------ */

/** "2026-11-26 14:16:05" -> "14.16" */
function jam(?string $ts): string
{
    return $ts ? date('H.i', strtotime($ts)) : '-';
}

/** "2026-11-26 14:16:05" -> "14.16 WIB" */
function jam_wib(?string $ts): string
{
    return $ts ? jam($ts) . ' WIB' : '-';
}

function tanggal(?string $ts): string
{
    if (!$ts) {
        return '-';
    }
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($ts);
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}

/* ------------------------------------------------------------------ */
/* Validasi data mahasiswa (proses/tambah.php & proses/ubah.php)        */
/* ------------------------------------------------------------------ */

/** @return array{0: array, 1: array} [data bersih, error per field] */
function validasi_mahasiswa(array $in, ?int $kecualiId = null): array
{
    global $pdo;
    $d = [
        'nim'      => trim((string) ($in['nim'] ?? '')),
        'nama'     => trim((string) ($in['nama'] ?? '')),
        'prodi'    => (string) ($in['prodi'] ?? ''),
        'angkatan' => trim((string) ($in['angkatan'] ?? '')),
        'status'   => (string) ($in['status'] ?? ''),
        'email'    => trim((string) ($in['email'] ?? '')),
        'alamat'   => trim((string) ($in['alamat'] ?? '')),
    ];
    $err = [];

    if (!preg_match('/^\d{10}$/', $d['nim'])) {
        $err['nim'] = 'NIM wajib 10 digit angka.';
    } else {
        $sql = 'SELECT COUNT(*) FROM mahasiswa WHERE nim = ?' . ($kecualiId ? ' AND id <> ?' : '');
        $st = $pdo->prepare($sql);
        $st->execute($kecualiId ? [$d['nim'], $kecualiId] : [$d['nim']]);
        if ((int) $st->fetchColumn() > 0) {
            $err['nim'] = 'NIM sudah terdaftar.';
        }
    }
    if ($d['nama'] === '') {
        $err['nama'] = 'Nama lengkap wajib diisi.';
    } elseif (mb_strlen($d['nama']) > 100) {
        $err['nama'] = 'Nama maksimal 100 karakter.';
    }
    if (!in_array($d['prodi'], PRODI_LIST, true)) {
        $err['prodi'] = 'Pilih program studi yang tersedia.';
    }
    $tahunMaks = (int) date('Y') + 1;
    if (!preg_match('/^\d{4}$/', $d['angkatan']) || (int) $d['angkatan'] < 2000 || (int) $d['angkatan'] > $tahunMaks) {
        $err['angkatan'] = 'Angkatan tidak valid.';
    }
    if (!in_array($d['status'], STATUS_LIST, true)) {
        $err['status'] = 'Pilih status yang tersedia.';
    }
    if ($d['email'] !== '' && (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 100)) {
        $err['email'] = 'Format email tidak valid.';
    }
    if (mb_strlen($d['alamat']) > 1000) {
        $err['alamat'] = 'Alamat maksimal 1000 karakter.';
    }
    return [$d, $err];
}

/** Tolak request tanpa CSRF token valid. */
function wajib_csrf(string $fallback): void
{
    if (!cek_csrf()) {
        flash('error', 'Sesi formulir kedaluwarsa. Silakan muat ulang halaman dan coba lagi.');
        redirect($fallback);
    }
}

/* ------------------------------------------------------------------ */
/* Ikon SVG garis (inline, tanpa library eksternal)                    */
/* ------------------------------------------------------------------ */

function icon(string $name, int $size = 18, string $extra = ''): string
{
    $p = [
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'person'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6.5 6.5 0 0 1 3.5 6"/>',
        'lock'     => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'eye'      => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off'  => '<path d="M3 3l18 18"/><path d="M10.6 5.1A10.4 10.4 0 0 1 12 5c6 0 10 7 10 7a17 17 0 0 1-3.2 3.9M6.6 6.6C3.8 8.4 2 12 2 12s4 7 10 7c1.8 0 3.4-.6 4.8-1.4"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
        'warn'     => '<path d="M12 3 2 20h20L12 3z"/><path d="M12 10v4M12 17h.01"/>',
        'grid'     => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'list'     => '<path d="M4 6h16M4 12h16M4 18h10"/>',
        'logout'   => '<path d="M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4"/><path d="M10 17l-5-5 5-5M5 12h11"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'trash'    => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
        'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16v4z"/>',
        'check'    => '<path d="M20 6 9 17l-5-5"/>',
        'x'        => '<path d="M18 6 6 18M6 6l12 12"/>',
        'chevron'  => '<path d="m6 9 6 6 6-6"/>',
        'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'filter'   => '<path d="M4 5h16l-6 8v5l-4 2v-7L4 5z"/>',
        'left'     => '<path d="m15 18-6-6 6-6"/>',
        'right'    => '<path d="m9 18 6-6-6-6"/>',
    ];
    $style = $size !== 18 ? ' style="width:' . $size . 'px;height:' . $size . 'px"' : '';
    return '<svg class="i' . ($extra ? ' ' . $extra : '') . '" viewBox="0 0 24 24"' . $style . ' aria-hidden="true">'
        . ($p[$name] ?? '') . '</svg>';
}
