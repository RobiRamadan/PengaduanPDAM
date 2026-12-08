<?php
/**
 * koneksi.php
 * ============================================================
 * Konfigurasi dan koneksi ke database MySQL (PDO).
 * Sesuaikan DB_USER dan DB_PASS dengan server MySQL Anda.
 * ============================================================
 */

const DB_HOST    = 'localhost';
const DB_NAME    = 'tirta_musi';
const DB_USER    = 'root';
const DB_PASS    = '';
const DB_CHARSET = 'utf8mb4';

/**
 * Mengembalikan satu koneksi PDO yang dipakai ulang di seluruh request.
 */
function koneksi(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    return $pdo;
}
