<?php
// ============================================================
// config/database.php
// Konfigurasi koneksi database menggunakan PDO
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'finance_tracker');
define('DB_USER', 'root');        // Ganti sesuai konfigurasi kamu
define('DB_PASS', '');            // Ganti sesuai konfigurasi kamu
define('DB_CHARSET', 'utf8mb4');

/**
 * Membuat koneksi PDO ke database MySQL.
 * Menggunakan Singleton pattern agar koneksi hanya dibuat sekali.
 *
 * @return PDO Instance koneksi database
 * @throws PDOException Jika koneksi gagal
 */
function getDB(): PDO
{
    static $pdo = null; // Singleton: simpan koneksi yang sudah dibuat

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // Lempar exception saat error
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // Hasil sebagai array asosiatif
            PDO::ATTR_EMULATE_PREPARES   => false,                     // Gunakan prepared statement asli
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Di production, jangan tampilkan error detail ke user
            error_log('Database connection failed: ' . $e->getMessage());
            throw new RuntimeException('Gagal terhubung ke database. Silakan coba lagi.');
        }
    }

    return $pdo;
}
