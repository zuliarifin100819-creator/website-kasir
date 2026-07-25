<?php
/**
 * Konfigurasi koneksi database
 * Sesuaikan DB_HOST, DB_NAME, DB_USER, DB_PASS dengan pengaturan XAMPP Anda.
 * Default XAMPP: host=localhost, user=root, password=kosong
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'pos_warkop');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die("Koneksi database gagal. Pastikan MySQL di XAMPP sudah aktif dan database 'pos_warkop' sudah diimport.<br>Detail: " . htmlspecialchars($e->getMessage()));
}

/**
 * Auto-seed akun default (hanya berjalan sekali, saat tabel users masih kosong).
 * Dibutuhkan karena hash bcrypt harus dibuat oleh PHP yang benar-benar menjalankan
 * aplikasi ini (bukan hash statis di file .sql).
 *
 * Akun yang dibuat:
 *   admin  / password123  (role: admin / pemilik)
 *   kasir1 / password123  (role: kasir)
 */
$cek = $pdo->query("SELECT COUNT(*) AS jumlah FROM users")->fetch();
if ($cek && $cek['jumlah'] == 0) {
    $hash = password_hash('password123', PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("INSERT INTO users (username, password, nama, role) VALUES (?, ?, ?, ?)");
    $stmt->execute(['admin', $hash, 'Pemilik Warung Kopi', 'admin']);
    $stmt->execute(['kasir1', $hash, 'Kasir Satu', 'kasir']);
}
