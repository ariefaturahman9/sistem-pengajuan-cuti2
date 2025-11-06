<?php

/**
 * Proses Login
 * Sistem Pengajuan Cuti CV. Buana Sarana Service
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// Hanya terima POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../login.php');
}

// Validasi CSRF token jika ada
if (isset($_POST['csrf_token']) && !verifyCSRFToken($_POST['csrf_token'])) {
    setFlashMessage('error', 'Token keamanan tidak valid');
    redirect('../login.php');
}

$username = sanitizeInput($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Validasi input
if (empty($username) || empty($password)) {
    setFlashMessage('error', 'Username dan password harus diisi');
    redirect('../login.php');
}

// Proses login
if (loginUser($username, $password)) {
    // Login berhasil
    setFlashMessage('success', 'Login berhasil! Selamat datang ' . getCurrentUser()['nama_lengkap']);

    // Redirect berdasarkan role
    if (isAdmin()) {
        redirect('../admin/dashboard.php');
    } else {
        redirect('../karyawan/dashboard.php');
    }
} else {
    // Login gagal
    setFlashMessage('error', 'Username atau password salah');
    redirect('../login.php');
}
