<?php
/**
 * logout.php
 * Menghapus session melalui logout_pengguna() di backend.php, lalu kembali ke login.
 */
require_once __DIR__ . '/backend.php';

logout_pengguna();
redirect('login.php');
