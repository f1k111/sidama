# SiDaMa — Sistem Data Mahasiswa

Aplikasi web CRUD data mahasiswa berbasis **PHP native + MySQL** untuk tugas mata kuliah
**Keamanan Data / Keamanan Jaringan**. Website sengaja berjalan di **HTTP biasa (port 80) tanpa HTTPS**
agar isi request (username, password, data form) dapat diamati dengan **Wireshark**.

## 1. Identitas

| Peran | Nama | NIM |
|---|---|---|
| Pemilik server & monitoring Wireshark | Taufiq Komara | 2430511052 |
| "Peretas" / klien | Sofi Hadi Permana | 2440511004 |

Program Studi Teknik Informatika, Universitas Muhammadiyah Sukabumi (UMMI).

### Skenario singkat

Laptop Taufiq menjalankan Laragon (Apache + MySQL) dan Wireshark. Sofi tersambung ke **hotspot
Android Infinix Hot 12 Pro** yang sama, membuka website lewat IP laptop Taufiq, login dengan akun yang
diberikan, lalu menambah, mengubah dan menghapus data. Semua request terekam di Wireshark, dan setiap aksi
juga dicatat aplikasi di tabel `log_aktivitas` beserta IP pelaku.

### Fitur

- Login/logout dengan sesi PHP (`PHPSESSID`), password di-hash bcrypt (`password_hash` / `password_verify`).
- CRUD mahasiswa (tambah, ubah, hapus) lewat **POST** dengan nama field yang jelas.
- Pencarian NIM/nama lewat **GET `?q=`**, filter prodi, paginasi.
- Log aktivitas: `LOGIN_BERHASIL`, `LOGIN_GAGAL` (username yang diketik ikut dicatat), `LOGOUT`,
  `TAMBAH`, `UBAH` (beserta field yang berubah), `HAPUS`, lengkap dengan IP, user-agent dan waktu (WIB).
- Halaman Log Aktivitas dengan filter per IP dan per aksi.
- Kode tetap aman: PDO prepared statement, escape output `htmlspecialchars`, CSRF token di semua form,
  `session_regenerate_id` saat login. Satu-satunya "kelemahan" yang disengaja adalah **tidak memakai HTTPS**.
- Tanpa resource eksternal (tanpa CDN, Google Fonts, library ikon): capture Wireshark hanya berisi
  trafik ke server.
- Tampilan responsif (bisa dibuka dari HP, lebar 390px).

### Struktur file

```
sidama/
├── index.php             redirect ke login / dashboard
├── login.php             form login
├── logout.php            catat LOGOUT, hapus sesi
├── dashboard.php         data mahasiswa + statistik + 6 log terbaru
├── log.php               log aktivitas lengkap (filter IP & aksi)
├── proses/               login.php, tambah.php, ubah.php, hapus.php (semua POST)
├── config/               database.php (PDO), app.php (sesi & helper), layout.php (sidebar/topbar)
├── assets/css/style.css
├── assets/js/app.js
├── database/db_sidama.sql
└── desain/               gambar & HTML referensi desain
```

## 2. Instalasi

1. Jalankan **Laragon** → *Start All* (Apache + MySQL).
2. Pastikan folder project ada di `C:\laragon\www\sidama`.
   Jika project disimpan di folder lain, buat *junction* (CMD):
   ```
   mklink /J C:\laragon\www\sidama "D:\lokasi\folder\sidama"
   ```
3. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`) → tab **Import** → pilih `database/db_sidama.sql`
   → **Go**. Skrip otomatis membuat database `db_sidama` beserta tabel dan data awal.
4. Buka `http://localhost/sidama`.

Koneksi database ada di `config/database.php` (host `127.0.0.1`, user `root`, password kosong).

## 3. Agar bisa diakses teman lewat hotspot Android (Infinix Hot 12 Pro)

1. **Sambungkan kedua perangkat ke hotspot yang sama.** Cek IP laptop dengan `ipconfig` (lihat adapter
   *Wireless LAN adapter Wi-Fi* → *IPv4 Address*). Hotspot Android tidak selalu memakai subnet yang sama
   (bisa `192.168.43.x`, `192.168.x.x`, dsb.), jadi **cek ulang IP setiap kali hotspot dinyalakan ulang**.
   Halaman login SiDaMa juga menampilkan IP server yang sedang dipakai.
2. **Di HP Infinix:** *Pengaturan → Hotspot pribadi* → pastikan hotspot aktif dan, bila ada, batas
   perangkat cukup. Jangan aktifkan fitur isolasi / "blokir perangkat" bila tersedia.
   Sofi boleh menyerang dari laptop/HP lain yang tersambung ke hotspot ini, **atau langsung dari HP
   Infinix itu sendiri**. Keduanya tetap tertangkap Wireshark di laptop Taufiq, karena semua request
   menuju laptop pasti lewat adapter Wi-Fi laptop.
3. **Cek koneksi dari perangkat Sofi:** `ping <IP-laptop>`. Jika ping gagal tetapi website bisa dibuka,
   itu wajar karena ICMP diblokir firewall Windows.
4. **Apache Laragon harus listen di semua interface.** Pastikan di `httpd.conf` ada `Listen 80`
   (bukan `Listen 127.0.0.1:80`) dan direktori/virtual host memakai `Require all granted`
   (default Laragon sudah begitu).
5. **Buka port 80 di Windows Firewall** (jalankan CMD sebagai Administrator):
   ```
   netsh advfirewall firewall add rule name="Laragon HTTP 80" dir=in action=allow protocol=TCP localport=80
   ```
   Profil jaringan hotspot bisa terdeteksi sebagai **Public**; aturan di atas berlaku untuk semua profil.
6. Teman membuka **`http://<IP-laptop>/sidama`** (contoh: `http://192.168.43.105/sidama`).
7. **Catatan keamanan:** phpMyAdmin sebaiknya tetap hanya bisa dibuka dari localhost. Jangan membuka akses
   phpMyAdmin ke jaringan.

## 4. Panduan Wireshark

1. Buka Wireshark → pilih interface **Wi-Fi** (adapter yang tersambung ke hotspot) → mulai capture.
2. Filter yang dipakai:

| Filter | Fungsi |
|---|---|
| `ip.addr == <IP-Sofi>` | semua trafik dari/ke perangkat Sofi |
| `http.request.method == "POST"` | semua kiriman form (login, tambah, ubah, hapus) |
| `http.request.uri contains "login"` | request login; lihat `username` & `password` di bagian *HTML Form URL Encoded* |
| `http.cookie contains "PHPSESSID"` | melihat session ID yang dipakai |
| `http.request.uri contains "q="` | request pencarian (GET `?q=`) |

3. Klik kanan paket → **Follow → HTTP Stream** untuk melihat isi request & response lengkap.

Nama field yang akan terlihat di Wireshark:

| Aksi | URL | Field |
|---|---|---|
| Login | `POST /sidama/proses/login.php` | `csrf_token`, `username`, `password`, `ingat` |
| Tambah | `POST /sidama/proses/tambah.php` | `csrf_token`, `id`, `nim`, `angkatan`, `nama`, `prodi`, `status`, `email`, `alamat` |
| Ubah | `POST /sidama/proses/ubah.php` | sama seperti tambah, `id` berisi id data |
| Hapus | `POST /sidama/proses/hapus.php` | `csrf_token`, `id`, `nim` |
| Cari | `GET /sidama/dashboard.php?q=...` | `q` |
| Logout | `GET /sidama/logout.php` | – |

> Catatan: jika website dibuka dari laptop sendiri lewat `localhost`, trafiknya lewat *loopback* dan tidak
> muncul di interface Wi-Fi. Untuk pengujian, akses dari perangkat Sofi lewat IP laptop.

## 5. Skenario uji untuk Sofi

Lakukan berurutan, catat jam tiap langkah:

1. Buka halaman login `http://<IP-laptop>/sidama`.
2. Login **salah** sekali (mis. `sofi` / `salah123`).
3. Login **benar** dengan akun `sofi`.
4. **Tambah** 1 mahasiswa.
5. **Ubah** 1 data (mis. status jadi *Cuti*).
6. **Hapus** 1 data.
7. **Cari** data lewat kotak "Cari NIM atau nama" lalu tekan Enter.
8. **Logout**.

Setelah itu Taufiq membuka menu **Log Aktivitas**, memfilter IP Sofi, lalu mencocokkan setiap baris
(IP & jam) dengan paket di Wireshark.

## 6. Akun default

| Username | Password | Nama | Keterangan |
|---|---|---|---|
| `admin` | `sidama123` | Taufiq Komara | pemilik |
| `sofi` | `sofi2026` | Sofi Hadi Permana | akun yang diberikan ke teman |

> **Peringatan:** password di atas ikut tertangkap Wireshark dan tertulis di laporan. **Ganti password
> kedua akun setelah tugas selesai**, misalnya hasilkan hash baru:
> ```
> php -r "echo password_hash('PasswordBaru', PASSWORD_BCRYPT);"
> ```
> lalu ganti kolom `password` di tabel `admin` lewat phpMyAdmin. Setelah selesai praktikum, hapus juga
> aturan firewall port 80:
> `netsh advfirewall firewall delete rule name="Laragon HTTP 80"`.
