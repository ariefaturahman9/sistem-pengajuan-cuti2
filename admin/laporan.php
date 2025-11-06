<?php

/**
 * Halaman Laporan Cuti - Admin
 * Sistem Pengajuan Cuti CV. Buana Sarana Service
 */

require_once '../config/config.php';
require_once '../config/database.php';

// Cek apakah user sudah login dan adalah admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Enhanced Export Functions for PDF support
function exportToPDF($data, $filter)
{
    // Simple HTML to PDF conversion
    $filename = "laporan_cuti_" . date('Y-m-d_H-i-s') . ".html";

    $html = '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Laporan Cuti - ' . COMPANY_NAME . '</title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 12px; }
            .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 10px; }
            .company { font-size: 18px; font-weight: bold; margin-bottom: 5px; }
            .title { font-size: 16px; font-weight: bold; }
            .period { font-size: 14px; color: #666; margin-top: 10px; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; font-weight: bold; }
            .text-center { text-align: center; }
            .badge { padding: 2px 6px; border-radius: 3px; color: white; font-size: 10px; }
            .bg-success { background-color: #28a745; }
            .bg-warning { background-color: #ffc107; color: black; }
            .bg-danger { background-color: #dc3545; }
            .footer { margin-top: 30px; text-align: right; font-size: 10px; color: #666; }
        </style>
    </head>
    <body>
        <div class="header">
            <div class="company">' . COMPANY_NAME . '</div>
            <div class="title">LAPORAN CUTI KARYAWAN</div>
            <div class="period">Periode: ' . formatTanggal($filter['periode_dari']) . ' - ' . formatTanggal($filter['periode_sampai']) . '</div>
        </div>';

    $html .= '<table>';

    // Headers based on report type
    switch ($filter['jenis_laporan']) {
        case 'ringkasan':
            $html .= '<tr><th>No</th><th>Departemen</th><th>Total</th><th>Pending</th><th>Disetujui</th><th>Ditolak</th><th>Total Hari</th></tr>';
            break;
        case 'karyawan':
            $html .= '<tr><th>No</th><th>Nama</th><th>NIP</th><th>Departemen</th><th>Total</th><th>Disetujui</th><th>Hari Cuti</th><th>Sisa</th></tr>';
            break;
        case 'statistik':
            $html .= '<tr><th>No</th><th>Periode</th><th>Total</th><th>Disetujui</th><th>Ditolak</th><th>Pending</th><th>% Approval</th></tr>';
            break;
    }

    // Data rows
    $no = 1;
    foreach ($data as $row) {
        $html .= '<tr>';

        switch ($filter['jenis_laporan']) {
            case 'ringkasan':
                $html .= '<td>' . $no . '</td>';
                $html .= '<td>' . htmlspecialchars($row['departemen'] ?: 'Tidak ada') . '</td>';
                $html .= '<td class="text-center">' . $row['total_pengajuan'] . '</td>';
                $html .= '<td class="text-center">' . $row['pending'] . '</td>';
                $html .= '<td class="text-center">' . $row['disetujui'] . '</td>';
                $html .= '<td class="text-center">' . $row['ditolak'] . '</td>';
                $html .= '<td class="text-center">' . $row['total_hari_disetujui'] . '</td>';
                break;
            case 'karyawan':
                $html .= '<td>' . $no . '</td>';
                $html .= '<td>' . htmlspecialchars($row['nama_lengkap']) . '</td>';
                $html .= '<td>' . htmlspecialchars($row['nip']) . '</td>';
                $html .= '<td>' . htmlspecialchars($row['departemen']) . '</td>';
                $html .= '<td class="text-center">' . $row['total_pengajuan'] . '</td>';
                $html .= '<td class="text-center">' . $row['cuti_disetujui'] . '</td>';
                $html .= '<td class="text-center">' . $row['total_hari_cuti'] . '</td>';
                $html .= '<td class="text-center">' . max(0, $row['sisa_kuota']) . '</td>';
                break;

            case 'statistik':
                $html .= '<td>' . $no . '</td>';
                $html .= '<td>' . $row['nama_bulan'] . ' ' . $row['tahun'] . '</td>';
                $html .= '<td class="text-center">' . $row['total_pengajuan'] . '</td>';
                $html .= '<td class="text-center">' . $row['disetujui'] . '</td>';
                $html .= '<td class="text-center">' . $row['ditolak'] . '</td>';
                $html .= '<td class="text-center">' . $row['pending'] . '</td>';
                $approval_rate = $row['total_pengajuan'] > 0 ? round(($row['disetujui'] / $row['total_pengajuan']) * 100, 1) : 0;
                $html .= '<td class="text-center">' . $approval_rate . '%</td>';
                break;
        }

        $html .= '</tr>';
        $no++;
    }

    $html .= '</table>';

    $html .= '<div class="footer">
        <p>Dicetak pada: ' . formatTanggal(date('Y-m-d'), true) . '</p>
        <p>Sistem Pengajuan Cuti - ' . COMPANY_NAME . '</p>
    </div>';

    $html .= '</body></html>';

    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    echo $html;
    exit;
}

$conn = getConnection();
$message = getFlashMessage();

// Default filter values
$filter = [
    'periode_dari' => $_GET['periode_dari'] ?? date('Y-01-01'),
    'periode_sampai' => $_GET['periode_sampai'] ?? date('Y-12-31'),
    'departemen' => $_GET['departemen'] ?? 'all',
    'status' => $_GET['status'] ?? 'all',
    'jenis_laporan' => $_GET['jenis_laporan'] ?? 'ringkasan'
];

// Get departemen list untuk filter
$dept_query = "SELECT DISTINCT departemen FROM users WHERE departemen IS NOT NULL AND departemen != '' ORDER BY departemen";
$dept_result = executeQuery($conn, $dept_query);
$departemen_list = $dept_result ? $dept_result->fetch_all(MYSQLI_ASSOC) : [];

// Build query conditions
$where_conditions = ["pc.tanggal_pengajuan BETWEEN ? AND ?"];
$params = [$filter['periode_dari'], $filter['periode_sampai'] . ' 23:59:59'];
$types = 'ss';

if ($filter['departemen'] !== 'all') {
    $where_conditions[] = "u.departemen = ?";
    $params[] = $filter['departemen'];
    $types .= 's';
}

if ($filter['status'] !== 'all') {
    $where_conditions[] = "pc.status = ?";
    $params[] = $filter['status'];
    $types .= 's';
}

$where_clause = 'WHERE ' . implode(' AND ', $where_conditions);

// Generate laporan berdasarkan jenis
$laporan_data = [];
$total_stats = [];

if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET['generate'])) {

    switch ($filter['jenis_laporan']) {
        case 'ringkasan':
            // Laporan Ringkasan
            $query = "SELECT 
                        COUNT(*) as total_pengajuan,
                        SUM(CASE WHEN pc.status = 'pending' THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN pc.status = 'disetujui' THEN 1 ELSE 0 END) as disetujui,
                        SUM(CASE WHEN pc.status = 'ditolak' THEN 1 ELSE 0 END) as ditolak,
                        SUM(CASE WHEN pc.status = 'disetujui' THEN pc.jumlah_hari ELSE 0 END) as total_hari_disetujui,
                        u.departemen
                      FROM pengajuan_cuti pc
                      LEFT JOIN users u ON pc.user_id = u.id
                      $where_clause
                      GROUP BY u.departemen
                      ORDER BY u.departemen";
            break;

        case 'karyawan':
            // Laporan Per Karyawan
            $query = "SELECT 
                        u.nama_lengkap, u.nip, u.departemen,
                        COUNT(*) as total_pengajuan,
                        SUM(CASE WHEN pc.status = 'disetujui' THEN 1 ELSE 0 END) as cuti_disetujui,
                        SUM(CASE WHEN pc.status = 'disetujui' THEN pc.jumlah_hari ELSE 0 END) as total_hari_cuti,
                        (12 - SUM(CASE WHEN pc.status = 'disetujui' THEN pc.jumlah_hari ELSE 0 END)) as sisa_kuota
                      FROM users u
                      LEFT JOIN pengajuan_cuti pc ON u.id = pc.user_id 
                          AND pc.tanggal_pengajuan BETWEEN ? AND ?
                      WHERE u.role = 'karyawan'";

            if ($filter['departemen'] !== 'all') {
                $query .= " AND u.departemen = ?";
            }

            $query .= " GROUP BY u.id ORDER BY u.nama_lengkap";
            break;

        case 'statistik':
            // Laporan Statistik Bulanan
            $query = "SELECT 
                        YEAR(pc.tanggal_pengajuan) as tahun,
                        MONTH(pc.tanggal_pengajuan) as bulan,
                        MONTHNAME(pc.tanggal_pengajuan) as nama_bulan,
                        COUNT(*) as total_pengajuan,
                        SUM(CASE WHEN pc.status = 'disetujui' THEN 1 ELSE 0 END) as disetujui,
                        SUM(CASE WHEN pc.status = 'ditolak' THEN 1 ELSE 0 END) as ditolak,
                        SUM(CASE WHEN pc.status = 'pending' THEN 1 ELSE 0 END) as pending
                      FROM pengajuan_cuti pc
                      LEFT JOIN users u ON pc.user_id = u.id
                      $where_clause
                      GROUP BY YEAR(pc.tanggal_pengajuan), MONTH(pc.tanggal_pengajuan)
                      ORDER BY tahun DESC, bulan DESC";
            break;
    }

    $result = executeQuery($conn, $query, $params, $types);
    $laporan_data = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

    // Get total statistics
    $stats_query = "SELECT 
                      COUNT(*) as total_pengajuan,
                      SUM(CASE WHEN pc.status = 'pending' THEN 1 ELSE 0 END) as pending,
                      SUM(CASE WHEN pc.status = 'disetujui' THEN 1 ELSE 0 END) as disetujui,
                      SUM(CASE WHEN pc.status = 'ditolak' THEN 1 ELSE 0 END) as ditolak,
                      SUM(CASE WHEN pc.status = 'disetujui' THEN pc.jumlah_hari ELSE 0 END) as total_hari_disetujui
                    FROM pengajuan_cuti pc
                    LEFT JOIN users u ON pc.user_id = u.id
                    $where_clause";

    $stats_result = executeQuery($conn, $stats_query, $params, $types);
    $total_stats = $stats_result ? $stats_result->fetch_assoc() : [];
}

// Handle Export
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['export'])) {
    $export_type = $_POST['export_type'] ?? 'excel';
    $query = $_POST['query'] ?? null;

    if ($query) {
        $result = executeQuery($conn, $query, $params, $types);
        $export_data = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    } else {
        $export_data = [];
    }

    if ($export_type === 'excel') {
        exportToExcel($export_data, $filter);
    } else {
        exportToPDF($export_data, $filter);
    }
}


closeConnection($conn);

// Function untuk export Excel
function exportToExcel($data, $filter)
{
    $filename = "laporan_cuti_" . date('Y-m-d_H-i-s') . ".xls";
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header("Cache-Control: max-age=0");

    echo "<table border='1'>";

    // Judul laporan
    $titles = [
        'ringkasan' => 'Laporan Ringkasan Cuti',
        'karyawan'  => 'Laporan Per Karyawan',
        'statistik' => 'Laporan Statistik Cuti',
    ];

    // Header tabel
    switch ($filter['jenis_laporan']) {
        case 'ringkasan':
            $headers = ['No', 'Departemen', 'Total Pengajuan', 'Pending', 'Disetujui', 'Ditolak', 'Total Hari Disetujui'];
            break;
        case 'karyawan':
            $headers = ['No', 'Nama Karyawan', 'NIP', 'Departemen', 'Total Pengajuan', 'Cuti Disetujui', 'Total Hari Cuti', 'Sisa Kuota'];
            break;
        case 'statistik':
            $headers = ['No', 'Periode', 'Total Pengajuan', 'Disetujui', 'Ditolak', 'Pending', '% Approval'];
            break;
        default:
            $headers = [];
    }

    // Judul laporan (colspan menyesuaikan jumlah header)
    $colspan = count($headers);
    echo "<tr><th colspan='{$colspan}' style='font-size:16px;text-align:center'>"
        . ($titles[$filter['jenis_laporan']] ?? 'Laporan Cuti')
        . "</th></tr>";

    // Tampilkan header
    echo "<tr>";
    foreach ($headers as $h) {
        echo "<th style='background:#ccc;'>$h</th>";
    }
    echo "</tr>";

    // Data isi
    $no = 1;
    foreach ($data as $row) {
        echo "<tr>";
        switch ($filter['jenis_laporan']) {
            case 'ringkasan':
                echo "<td>" . $no++ . "</td>
                      <td>" . ($row['departemen'] ?: 'Tidak ada') . "</td>
                      <td>" . $row['total_pengajuan'] . "</td>
                      <td>" . $row['pending'] . "</td>
                      <td>" . $row['disetujui'] . "</td>
                      <td>" . $row['ditolak'] . "</td>
                      <td>" . $row['total_hari_disetujui'] . " hari</td>";
                break;

            case 'karyawan':
                $sisa = max(0, $row['sisa_kuota']);
                echo "<td>" . $no++ . "</td>
                      <td>" . $row['nama_lengkap'] . "</td>
                      <td>" . $row['nip'] . "</td>
                      <td>" . $row['departemen'] . "</td>
                      <td>" . $row['total_pengajuan'] . "</td>
                      <td>" . $row['cuti_disetujui'] . "</td>
                      <td>" . $row['total_hari_cuti'] . " hari</td>
                      <td>" . $sisa . " hari</td>";
                break;

            case 'statistik':
                $approval_rate = $row['total_pengajuan'] > 0
                    ? round(($row['disetujui'] / $row['total_pengajuan']) * 100, 1)
                    : 0;
                echo "<td>" . $no++ . "</td>
                      <td>" . $row['nama_bulan'] . ' ' . $row['tahun'] . "</td>
                      <td>" . $row['total_pengajuan'] . "</td>
                      <td>" . $row['disetujui'] . "</td>
                      <td>" . $row['ditolak'] . "</td>
                      <td>" . $row['pending'] . "</td>
                      <td>" . $approval_rate . "%</td>";
                break;
        }
        echo "</tr>";
    }

    echo "</table>";
    exit;
}


?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Cuti - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .filter-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .stats-card {
            border-left: 4px solid;
            transition: transform 0.2s;
        }

        .stats-card:hover {
            transform: translateY(-2px);
        }

        .report-table {
            font-size: 0.9em;
        }

        .export-section {
            background-color: #f8f9fa;
            border-radius: 0.5rem;
            padding: 1.5rem;
            margin-top: 2rem;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            .container {
                max-width: none !important;
            }
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin: 20px 0;
        }
    </style>
</head>

<body class="bg-light">

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary no-print">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-calendar-alt me-2"></i><?= APP_NAME ?>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php">Dashboard</a>
                <a class="nav-link" href="karyawan.php">Karyawan</a>
                <a class="nav-link" href="pengajuan.php">Pengajuan</a>
                <a class="nav-link active" href="laporan.php">Laporan</a>
                <a class="nav-link" href="../logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-chart-bar me-2"></i>Laporan Cuti Karyawan</h2>
                    <button class="btn btn-outline-primary no-print" onclick="window.print()">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>

                <!-- Flash Message -->
                <?php if ($message): ?>
                    <div class="alert alert-<?= $message['type'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show no-print">
                        <?= htmlspecialchars($message['message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Filter Card -->
                <div class="card filter-card mb-4 no-print">
                    <div class="card-body">
                        <h5 class="card-title mb-4"><i class="fas fa-filter me-2"></i>Filter Laporan</h5>
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Periode Dari</label>
                                <input type="date" name="periode_dari" class="form-control" value="<?= $filter['periode_dari'] ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Periode Sampai</label>
                                <input type="date" name="periode_sampai" class="form-control" value="<?= $filter['periode_sampai'] ?>" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Departemen</label>
                                <select name="departemen" class="form-select">
                                    <option value="all" <?= $filter['departemen'] === 'all' ? 'selected' : '' ?>>Semua</option>
                                    <?php foreach ($departemen_list as $dept): ?>
                                        <option value="<?= htmlspecialchars($dept['departemen']) ?>"
                                            <?= $filter['departemen'] === $dept['departemen'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($dept['departemen']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <!-- <div class="col-md-2">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <option value="all" <?= $filter['status'] === 'all' ? 'selected' : '' ?>>Semua</option>
                                    <option value="pending" <?= $filter['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="disetujui" <?= $filter['status'] === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                                    <option value="ditolak" <?= $filter['status'] === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                                </select>
                            </div> -->
                            <div class="col-md-2">
                                <label class="form-label">Jenis Laporan</label>
                                <select name="jenis_laporan" class="form-select">
                                    <option value="ringkasan" <?= $filter['jenis_laporan'] === 'ringkasan' ? 'selected' : '' ?>>Ringkasan</option>
                                    <option value="karyawan" <?= $filter['jenis_laporan'] === 'karyawan' ? 'selected' : '' ?>>Per Karyawan</option>
                                    <option value="statistik" <?= $filter['jenis_laporan'] === 'statistik' ? 'selected' : '' ?>>Statistik</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="generate" value="1" class="btn btn-light me-2">
                                    <i class="fas fa-chart-line"></i> Generate Laporan
                                </button>
                                <button type="reset" class="btn btn-outline-light">
                                    <i class="fas fa-undo"></i> Reset
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if (!empty($laporan_data)): ?>

                    <!-- Summary Statistics -->
                    <?php if (!empty($total_stats)): ?>
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <h5>Ringkasan Periode: <?= formatTanggal($filter['periode_dari']) ?> - <?= formatTanggal($filter['periode_sampai']) ?></h5>
                            </div>
                            <div class="col-md-3">
                                <div class="card stats-card border-primary">
                                    <div class="card-body text-center">
                                        <h4 class="text-primary"><?= $total_stats['total_pengajuan'] ?></h4>
                                        <p class="card-text">Total Pengajuan</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card stats-card border-warning">
                                    <div class="card-body text-center">
                                        <h4 class="text-warning"><?= $total_stats['pending'] ?></h4>
                                        <p class="card-text">Pending</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card stats-card border-success">
                                    <div class="card-body text-center">
                                        <h4 class="text-success"><?= $total_stats['disetujui'] ?></h4>
                                        <p class="card-text">Disetujui</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card stats-card border-danger">
                                    <div class="card-body text-center">
                                        <h4 class="text-danger"><?= $total_stats['ditolak'] ?></h4>
                                        <p class="card-text">Ditolak</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Report Data -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <?php
                                $report_titles = [
                                    'ringkasan' => 'Laporan Ringkasan per Departemen',
                                    'karyawan' => 'Laporan per Karyawan',
                                    'statistik' => 'Laporan Statistik Bulanan'
                                ];
                                echo $report_titles[$filter['jenis_laporan']];
                                ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped report-table">
                                    <thead class="table-dark">
                                        <tr>
                                            <?php if ($filter['jenis_laporan'] === 'ringkasan'): ?>
                                                <th>No</th>
                                                <th>Departemen</th>
                                                <th>Total Pengajuan</th>
                                                <th>Pending</th>
                                                <th>Disetujui</th>
                                                <th>Ditolak</th>
                                                <th>Total Hari Disetujui</th>
                                            <?php elseif ($filter['jenis_laporan'] === 'karyawan'): ?>
                                                <th>No</th>
                                                <th>Nama Karyawan</th>
                                                <th>NIP</th>
                                                <th>Departemen</th>
                                                <th>Total Pengajuan</th>
                                                <th>Cuti Disetujui</th>
                                                <th>Total Hari Cuti</th>
                                                <th>Sisa Kuota</th>
                                            <?php elseif ($filter['jenis_laporan'] === 'statistik'): ?>
                                                <th>No</th>
                                                <th>Periode</th>
                                                <th>Total Pengajuan</th>
                                                <th>Disetujui</th>
                                                <th>Ditolak</th>
                                                <th>Pending</th>
                                                <th>% Approval</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($laporan_data)): ?>
                                        <?php else: ?>
                                            <?php foreach ($laporan_data as $index => $row): ?>
                                                <tr>
                                                    <?php if ($filter['jenis_laporan'] === 'ringkasan'): ?>
                                                        <td><?= $index + 1 ?></td>
                                                        <td><?= htmlspecialchars($row['departemen'] ?: 'Tidak ada') ?></td>
                                                        <td><?= $row['total_pengajuan'] ?></td>
                                                        <td><span class="badge bg-warning"><?= $row['pending'] ?></span></td>
                                                        <td><span class="badge bg-success"><?= $row['disetujui'] ?></span></td>
                                                        <td><span class="badge bg-danger"><?= $row['ditolak'] ?></span></td>
                                                        <td><?= $row['total_hari_disetujui'] ?> hari</td>

                                                    <?php elseif ($filter['jenis_laporan'] === 'karyawan'): ?>
                                                        <td><?= $index + 1 ?></td>
                                                        <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                                                        <td><?= htmlspecialchars($row['nip']) ?></td>
                                                        <td><?= htmlspecialchars($row['departemen']) ?></td>
                                                        <td><?= $row['total_pengajuan'] ?></td>
                                                        <td><?= $row['cuti_disetujui'] ?></td>
                                                        <td><?= $row['total_hari_cuti'] ?> hari</td>
                                                        <td>
                                                            <?php $sisa = max(0, $row['sisa_kuota']); ?>
                                                            <span class="badge bg-<?= $sisa > 6 ? 'success' : ($sisa > 3 ? 'warning' : 'danger') ?>">
                                                                <?= $sisa ?> hari
                                                            </span>
                                                        </td>

                                                    <?php elseif ($filter['jenis_laporan'] === 'statistik'): ?>
                                                        <td><?= $index + 1 ?></td>
                                                        <td><?= $row['nama_bulan'] ?> <?= $row['tahun'] ?></td>
                                                        <td><?= $row['total_pengajuan'] ?></td>
                                                        <td><span class="badge bg-success"><?= $row['disetujui'] ?></span></td>
                                                        <td><span class="badge bg-danger"><?= $row['ditolak'] ?></span></td>
                                                        <td><span class="badge bg-warning"><?= $row['pending'] ?></span></td>
                                                        <td>
                                                            <?php $approval_rate = $row['total_pengajuan'] > 0 ? round(($row['disetujui'] / $row['total_pengajuan']) * 100, 1) : 0; ?>
                                                            <?= $approval_rate ?>%
                                                        </td>
                                                    <?php endif; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Export Section -->
                    <div class="export-section no-print">
                        <h5><i class="fas fa-download me-2"></i>Export Laporan</h5>
                        <p class="text-muted">Download laporan dalam format Excel (CSV) untuk analisis lebih lanjut.</p>

                        <form method="POST" class="d-inline">
                            <?php foreach ($_GET as $key => $value): ?>
                                <input type="hidden" name="<?= htmlspecialchars($key) ?>" value="<?= htmlspecialchars($value) ?>">
                            <?php endforeach; ?>
                            <input type="hidden" name="query" value="<?= htmlspecialchars($query) ?>">
                            <input type="hidden" name="export_type" value="excel">
                            <button type="submit" name="export" class="btn btn-success me-2">
                                <i class="fas fa-file-excel"></i> Export Excel
                            </button>
                        </form>


                        <small class="text-muted">
                            File akan didownload dalam format CSV yang dapat dibuka dengan Excel atau aplikasi spreadsheet lainnya.
                        </small>
                    </div>

                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto submit form when filter changes (optional)
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form[method="GET"]');
            const selects = form.querySelectorAll('select');

            // Uncomment to enable auto-submit on filter change
            // selects.forEach(select => {
            //     select.addEventListener('change', function() {
            //         form.submit();
            //     });
            // });

            // Set minimum date for periode
            const periodeFrom = document.querySelector('input[name="periode_dari"]');
            const periodeTo = document.querySelector('input[name="periode_sampai"]');

            if (periodeFrom && periodeTo) {
                periodeFrom.addEventListener('change', function() {
                    periodeTo.min = this.value;
                });

                periodeTo.addEventListener('change', function() {
                    periodeFrom.max = this.value;
                });
            }

            // Initialize tooltips (if using Bootstrap tooltips)
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });

        // Function to format numbers
        function formatNumber(num) {
            return new Intl.NumberFormat('id-ID').format(num);
        }

        // Print functionality
        function printReport() {
            window.print();
        }

        // Reset form
        function resetForm() {
            if (confirm('Reset semua filter ke default?')) {
                window.location.href = 'laporan.php';
            }
        }