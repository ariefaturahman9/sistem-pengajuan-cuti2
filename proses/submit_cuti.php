<?php

/**
 * Proses Submit Pengajuan Cuti
 * Sistem Pengajuan Cuti CV. Buana Sarana Service
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// Cek login dan role
if (!isLoggedIn() || !isKaryawan()) {
    redirect('../login.php');
}

// Hanya terima POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../karyawan/ajukan_cuti.php');
}

$current_user = getCurrentUser();

// Ambil data dari form
$tanggal_mulai = $_POST['tanggal_mulai'] ?? '';
$tanggal_selesai = $_POST['tanggal_selesai'] ?? '';
$jenis_cuti = $_POST['jenis_cuti'] ?? '';
$alasan = sanitizeInput($_POST['alasan'] ?? '');

$errors = [];

// Validasi input
if (empty($tanggal_mulai)) {
    $errors[] = 'Tanggal mulai harus diisi';
}

if (empty($tanggal_selesai)) {
    $errors[] = 'Tanggal selesai harus diisi';
}

if (empty($jenis_cuti)) {
    $errors[] = 'Jenis cuti harus dipilih';
}

if (empty($alasan)) {
    $errors[] = 'Alasan cuti harus diisi';
}

// Validasi tanggal
if (!empty($tanggal_mulai) && !empty($tanggal_selesai)) {
    $start_date = new DateTime($tanggal_mulai);
    $end_date = new DateTime($tanggal_selesai);
    $today = new DateTime();
    $today->setTime(0, 0, 0);

    // Cek tanggal tidak boleh di masa lalu
    if ($start_date < $today) {
        $errors[] = 'Tanggal mulai tidak boleh kurang dari hari ini';
    }

    // Cek tanggal selesai tidak boleh kurang dari tanggal mulai
    if ($end_date < $start_date) {
        $errors[] = 'Tanggal selesai harus setelah atau sama dengan tanggal mulai';
    }

    // Cek maksimal 30 hari
    $diff = $start_date->diff($end_date);
    if ($diff->days > 30) {
        $errors[] = 'Pengajuan cuti maksimal 30 hari';
    }

    // Cek tanggal tumpang tindih
    if (cekTanggalTumpangTindih($current_user['id'], $tanggal_mulai, $tanggal_selesai)) {
        $errors[] = 'Tanggal yang dipilih bertabrakan dengan pengajuan cuti lain yang masih pending atau sudah disetujui';
    }

    // Cek kuota cuti jika jenis cuti tahunan
    if ($jenis_cuti === 'cuti_tahunan') {
        $jumlah_hari = hitungHariKerja($tanggal_mulai, $tanggal_selesai);
        if (!cekKuotaCuti($current_user['id'], $jumlah_hari)) {
            $errors[] = 'Sisa kuota cuti Anda tidak mencukupi untuk pengajuan ini';
        }
    }
}

// Jika ada error, redirect kembali dengan pesan error
if (!empty($errors)) {
    setFlashMessage('error', implode('<br>', $errors));
    redirect('../karyawan/ajukan_cuti.php');
}

// Jika tidak ada error, submit pengajuan
$data_pengajuan = [
    'user_id' => $current_user['id'],
    'tanggal_mulai' => $tanggal_mulai,
    'tanggal_selesai' => $tanggal_selesai,
    'jenis_cuti' => $jenis_cuti,
    'alasan' => $alasan
];

if (submitPengajuanCuti($data_pengajuan)) {
    setFlashMessage('success', 'Pengajuan cuti berhasil disubmit. Menunggu persetujuan admin.');
    redirect('../karyawan/dashboard.php');
} else {
    setFlashMessage('error', 'Gagal mengajukan cuti. Silakan coba lagi.');
    redirect('../karyawan/ajukan_cuti.php');
}
