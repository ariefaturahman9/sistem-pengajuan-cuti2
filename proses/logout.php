<?php

/**
 * Proses Logout
 * Sistem Pengajuan Cuti CV. Buana Sarana Service
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// Proses logout
logoutUser();

// Set flash message
setFlashMessage('success', 'Anda telah berhasil logout');

// Redirect ke halaman login
redirect('../login.php');
