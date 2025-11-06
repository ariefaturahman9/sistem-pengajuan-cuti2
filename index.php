<?php

/**
 * Halaman Utama - Redirect ke Dashboard
 * Sistem Pengajuan Cuti CV. Buana Sarana Service
 */

require_once 'config/config.php';
require_once 'includes/functions.php';

// Cek apakah user sudah login
if (isLoggedIn()) {
    // Redirect berdasarkan role
    if (isAdmin()) {
        redirect('admin/dashboard.php');
    } else {
        redirect('karyawan/dashboard.php');
    }
} else {
    // Redirect ke halaman login
    redirect('login.php');
}
