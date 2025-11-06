<?php

/**
 * Proses Approve/Reject Pengajuan Cuti
 * Sistem Pengajuan Cuti CV. Buana Sarana Service
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// Cek login dan role
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Hanya terima POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../admin/dashboard.php');
}

$current_user = getCurrentUser();

// Ambil data dari form
$pengajuan_id = (int)($_POST['pengajuan_id'] ?? 0);
$action = $_POST['action'] ?? '';
$alasan_admin = sanitizeInput($_POST['alasan_admin'] ?? '');

// Validasi input
if (empty($pengajuan_id) || $pengajuan_id <= 0) {
    setFlashMessage('error', 'ID pengajuan tidak valid');
    redirect('../admin/dashboard.php');
}

if (!in_array($action, ['approve', 'reject'])) {
    setFlashMessage('error', 'Aksi tidak valid');
    redirect('../admin/dashboard.php');
}

// Untuk reject, alasan admin wajib diisi
if ($action === 'reject' && empty($alasan_admin)) {
    setFlashMessage('error', 'Alasan penolakan harus diisi');
    redirect('../admin/dashboard.php');
}

// Tentukan status berdasarkan action
$status = ($action === 'approve') ? 'disetujui' : 'ditolak';

// Proses persetujuan/penolakan
if (prosesPersetujuanCuti($pengajuan_id, $status, $alasan_admin, $current_user['id'])) {
    $message = ($action === 'approve') ? 'Pengajuan cuti berhasil disetujui' : 'Pengajuan cuti berhasil ditolak';
    setFlashMessage('success', $message);
} else {
    setFlashMessage('error', 'Gagal memproses pengajuan cuti. Silakan coba lagi.');
}

// Redirect kembali
$redirect_url = $_POST['redirect'] ?? '../admin/dashboard.php';
redirect($redirect_url);
