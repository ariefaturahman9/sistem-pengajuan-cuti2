<?php

/**
 * Dashboard Admin
 * Sistem Pengajuan Cuti CV. Buana Sarana Service
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// Cek login dan role
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$page_title = 'Dashboard Admin';
$current_user = getCurrentUser();

// Ambil data statistik
$conn = getConnection();

// Total karyawan
$query_karyawan = "SELECT COUNT(*) as total FROM users WHERE role = 'karyawan' AND status = 'aktif'";
$result_karyawan = executeQuery($conn, $query_karyawan);
$total_karyawan = $result_karyawan ? $result_karyawan->fetch_assoc()['total'] : 0;

// Total pengajuan
$query_total = "SELECT COUNT(*) as total FROM pengajuan_cuti";
$result_total = executeQuery($conn, $query_total);
$total_pengajuan = $result_total ? $result_total->fetch_assoc()['total'] : 0;

// Pengajuan pending
$query_pending = "SELECT COUNT(*) as total FROM pengajuan_cuti WHERE status = 'pending'";
$result_pending = executeQuery($conn, $query_pending);
$pending_pengajuan = $result_pending ? $result_pending->fetch_assoc()['total'] : 0;

// Pengajuan disetujui bulan ini
$query_approved = "SELECT COUNT(*) as total FROM pengajuan_cuti 
                   WHERE status = 'disetujui' AND MONTH(tanggal_diproses) = MONTH(CURRENT_DATE()) 
                   AND YEAR(tanggal_diproses) = YEAR(CURRENT_DATE())";
$result_approved = executeQuery($conn, $query_approved);
$approved_bulan_ini = $result_approved ? $result_approved->fetch_assoc()['total'] : 0;

// Pengajuan terbaru (pending)
$pengajuan_pending = getPengajuanCuti(null, 'pending');
$pengajuan_pending = array_slice($pengajuan_pending, 0, 5); // Ambil 5 terbaru

// Statistik per bulan (untuk chart)
$query_stats = "SELECT 
                    MONTH(tanggal_pengajuan) as bulan,
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) as disetujui,
                    SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) as ditolak,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
                FROM pengajuan_cuti 
                WHERE YEAR(tanggal_pengajuan) = YEAR(CURRENT_DATE())
                GROUP BY MONTH(tanggal_pengajuan)
                ORDER BY bulan";
$result_stats = executeQuery($conn, $query_stats);
$monthly_stats = [];
if ($result_stats) {
    while ($row = $result_stats->fetch_assoc()) {
        $monthly_stats[] = $row;
    }
}

closeConnection($conn);

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
            <div class="position-sticky pt-3">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="bi bi-speedometer2"></i>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="pengajuan.php">
                            <i class="bi bi-file-earmark-text"></i>
                            Kelola Pengajuan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="laporan.php">
                            <i class="bi bi-graph-up"></i>
                            Laporan
                        </a>
                    </li>
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- Main content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="main-content">
                <!-- Header -->
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="bi bi-speedometer2 me-2"></i>
                        Dashboard Admin
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <a href="pengajuan.php" class="btn btn-primary">
                                <i class="bi bi-file-earmark-text me-1"></i>
                                Kelola Pengajuan
                            </a>
                            <a href="laporan.php" class="btn btn-outline-primary">
                                <i class="bi bi-download me-1"></i>
                                Export Laporan
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Welcome Message -->
                <div class="alert alert-primary" role="alert">
                    <i class="bi bi-person-badge me-2"></i>
                    Selamat datang, <strong><?php echo htmlspecialchars($current_user['nama_lengkap']); ?></strong>!
                    <br><small>Anda login sebagai Administrator sistem pengajuan cuti.</small>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stats-card">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-uppercase mb-1">
                                            Total Karyawan
                                        </div>
                                        <div class="stats-number"><?php echo $total_karyawan; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-people fs-2"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stats-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-uppercase mb-1">
                                            Menunggu Persetujuan
                                        </div>
                                        <div class="stats-number"><?php echo $pending_pengajuan; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-clock fs-2"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stats-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-uppercase mb-1">
                                            Total Pengajuan
                                        </div>
                                        <div class="stats-number"><?php echo $total_pengajuan; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-file-earmark-text fs-2"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stats-card" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-uppercase mb-1">
                                            Disetujui Bulan Ini
                                        </div>
                                        <div class="stats-number"><?php echo $approved_bulan_ini; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-check-circle fs-2"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Pengajuan Pending -->
                    <div class="col-lg-8 mb-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="bi bi-clock-history me-2"></i>
                                    Pengajuan Menunggu Persetujuan
                                </h5>
                                <?php if ($pending_pengajuan > 0): ?>
                                    <span class="badge bg-warning"><?php echo $pending_pengajuan; ?> pending</span>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <?php if (empty($pengajuan_pending)): ?>
                                    <div class="text-center py-4">
                                        <i class="bi bi-check-circle fs-1 text-success"></i>
                                        <p class="text-muted mt-2">Tidak ada pengajuan yang menunggu persetujuan</p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Karyawan</th>
                                                    <th>Periode Cuti</th>
                                                    <th>Jenis</th>
                                                    <th>Hari</th>
                                                    <th>Tanggal Pengajuan</th>
                                                    <th>Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($pengajuan_pending as $pengajuan): ?>
                                                    <tr>
                                                        <td>
                                                            <div>
                                                                <strong><?php echo htmlspecialchars($pengajuan['nama_lengkap']); ?></strong>
                                                                <br><small class="text-muted"><?php echo htmlspecialchars($pengajuan['nip']); ?></small>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <?php echo formatTanggal($pengajuan['tanggal_mulai']); ?><br>
                                                            <small class="text-muted">s/d <?php echo formatTanggal($pengajuan['tanggal_selesai']); ?></small>
                                                        </td>
                                                        <td>
                                                            <?php
                                                            $jenis_labels = [
                                                                'cuti_tahunan' => 'Cuti Tahunan',
                                                                'cuti_sakit' => 'Cuti Sakit',
                                                                'izin_khusus' => 'Izin Khusus'
                                                            ];
                                                            echo $jenis_labels[$pengajuan['jenis_cuti']] ?? $pengajuan['jenis_cuti'];
                                                            ?>
                                                        </td>
                                                        <td><?php echo $pengajuan['jumlah_hari']; ?> hari</td>
                                                        <td><?php echo formatTanggal($pengajuan['tanggal_pengajuan']); ?></td>
                                                        <td>
                                                            <div class="btn-group btn-group-sm">
                                                                <button class="btn btn-outline-primary"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#detailModal<?php echo $pengajuan['id']; ?>">
                                                                    <i class="bi bi-eye"></i>
                                                                </button>
                                                                <button class="btn btn-success"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#approveModal<?php echo $pengajuan['id']; ?>">
                                                                    <i class="bi bi-check"></i>
                                                                </button>
                                                                <button class="btn btn-danger"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#rejectModal<?php echo $pengajuan['id']; ?>">
                                                                    <i class="bi bi-x"></i>
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="text-center mt-3">
                                        <a href="pengajuan.php" class="btn btn-outline-primary">
                                            <i class="bi bi-arrow-right me-1"></i>
                                            Lihat Semua Pengajuan
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Stats -->
                    <div class="col-lg-4 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">
                                    <i class="bi bi-graph-up me-2"></i>
                                    Statistik Cepat
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between">
                                        <span>Pengajuan Hari Ini</span>
                                        <strong>
                                            <?php
                                            $conn = getConnection();
                                            $query_today = "SELECT COUNT(*) as total FROM pengajuan_cuti WHERE DATE(tanggal_pengajuan) = CURDATE()";
                                            $result_today = executeQuery($conn, $query_today);
                                            $today_count = $result_today ? $result_today->fetch_assoc()['total'] : 0;
                                            echo $today_count;
                                            closeConnection($conn);
                                            ?>
                                        </strong>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <div class="d-flex justify-content-between">
                                        <span>Pengajuan Minggu Ini</span>
                                        <strong>
                                            <?php
                                            $conn = getConnection();
                                            $query_week = "SELECT COUNT(*) as total FROM pengajuan_cuti WHERE YEARWEEK(tanggal_pengajuan) = YEARWEEK(CURDATE())";
                                            $result_week = executeQuery($conn, $query_week);
                                            $week_count = $result_week ? $result_week->fetch_assoc()['total'] : 0;
                                            echo $week_count;
                                            closeConnection($conn);
                                            ?>
                                        </strong>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <div class="d-flex justify-content-between">
                                        <span>Rata-rata Approval</span>
                                        <strong>
                                            <?php
                                            $conn = getConnection();
                                            $query_avg = "SELECT AVG(DATEDIFF(tanggal_diproses, tanggal_pengajuan)) as avg_days 
                                                         FROM pengajuan_cuti WHERE status IN ('disetujui', 'ditolak') AND tanggal_diproses IS NOT NULL";
                                            $result_avg = executeQuery($conn, $query_avg);
                                            if ($result_avg) {
                                                $avg_result = $result_avg->fetch_assoc()['avg_days'];
                                                $avg_days = $avg_result !== null ? round($avg_result, 1) : 0;
                                            } else {
                                                $avg_days = 0;
                                            }
                                            echo $avg_days . ' hari';
                                            closeConnection($conn);
                                            ?>
                                        </strong>
                                    </div>
                                </div>

                                <hr>

                                <div class="text-center">
                                    <a href="laporan.php" class="btn btn-primary btn-sm">
                                        <i class="bi bi-download me-1"></i>
                                        Export Laporan
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Modals untuk setiap pengajuan pending -->
<?php foreach ($pengajuan_pending as $pengajuan): ?>
    <!-- Detail Modal -->
    <div class="modal fade" id="detailModal<?php echo $pengajuan['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Pengajuan Cuti</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Nama Karyawan:</strong></td>
                                    <td><?php echo htmlspecialchars($pengajuan['nama_lengkap']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>NIP:</strong></td>
                                    <td><?php echo htmlspecialchars($pengajuan['nip']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Departemen:</strong></td>
                                    <td><?php echo htmlspecialchars($pengajuan['departemen']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Tanggal Pengajuan:</strong></td>
                                    <td><?php echo formatTanggal($pengajuan['tanggal_pengajuan'], true); ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Periode Cuti:</strong></td>
                                    <td>
                                        <?php echo formatTanggal($pengajuan['tanggal_mulai']); ?> -
                                        <?php echo formatTanggal($pengajuan['tanggal_selesai']); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Jenis Cuti:</strong></td>
                                    <td>
                                        <?php
                                        $jenis_labels = [
                                            'cuti_tahunan' => 'Cuti Tahunan',
                                            'cuti_sakit' => 'Cuti Sakit',
                                            'izin_khusus' => 'Izin Khusus'
                                        ];
                                        echo $jenis_labels[$pengajuan['jenis_cuti']] ?? $pengajuan['jenis_cuti'];
                                        ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Jumlah Hari:</strong></td>
                                    <td><?php echo $pengajuan['jumlah_hari']; ?> hari kerja</td>
                                </tr>
                                <tr>
                                    <td><strong>Status:</strong></td>
                                    <td><span class="badge bg-warning">Menunggu Persetujuan</span></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <strong>Alasan Cuti:</strong>
                            <div class="border rounded p-3 mt-2 bg-light">
                                <?php echo nl2br(htmlspecialchars($pengajuan['alasan'])); ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#approveModal<?php echo $pengajuan['id']; ?>" data-bs-dismiss="modal">
                        <i class="bi bi-check me-1"></i>Setujui
                    </button>
                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal<?php echo $pengajuan['id']; ?>" data-bs-dismiss="modal">
                        <i class="bi bi-x me-1"></i>Tolak
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Approve Modal -->
    <div class="modal fade" id="approveModal<?php echo $pengajuan['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-check-circle me-2"></i>
                        Setujui Pengajuan Cuti
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="../proses/approve_cuti.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="pengajuan_id" value="<?php echo $pengajuan['id']; ?>">
                        <input type="hidden" name="action" value="approve">

                        <div class="alert alert-info">
                            <strong>Karyawan:</strong> <?php echo htmlspecialchars($pengajuan['nama_lengkap']); ?><br>
                            <strong>Periode:</strong> <?php echo formatTanggal($pengajuan['tanggal_mulai']); ?> - <?php echo formatTanggal($pengajuan['tanggal_selesai']); ?><br>
                            <strong>Jumlah Hari:</strong> <?php echo $pengajuan['jumlah_hari']; ?> hari kerja
                        </div>

                        <div class="mb-3">
                            <label for="alasan_admin_approve_<?php echo $pengajuan['id']; ?>" class="form-label">
                                Catatan Persetujuan (Opsional)
                            </label>
                            <textarea class="form-control" id="alasan_admin_approve_<?php echo $pengajuan['id']; ?>"
                                name="alasan_admin" rows="3"
                                placeholder="Tambahkan catatan jika diperlukan..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check me-1"></i>
                            Setujui Pengajuan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Reject Modal -->
    <div class="modal fade" id="rejectModal<?php echo $pengajuan['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-x-circle me-2"></i>
                        Tolak Pengajuan Cuti
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="../proses/approve_cuti.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="pengajuan_id" value="<?php echo $pengajuan['id']; ?>">
                        <input type="hidden" name="action" value="reject">

                        <div class="alert alert-warning">
                            <strong>Karyawan:</strong> <?php echo htmlspecialchars($pengajuan['nama_lengkap']); ?><br>
                            <strong>Periode:</strong> <?php echo formatTanggal($pengajuan['tanggal_mulai']); ?> - <?php echo formatTanggal($pengajuan['tanggal_selesai']); ?>
                        </div>

                        <div class="mb-3">
                            <label for="alasan_admin_reject_<?php echo $pengajuan['id']; ?>" class="form-label">
                                Alasan Penolakan <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control" id="alasan_admin_reject_<?php echo $pengajuan['id']; ?>"
                                name="alasan_admin" rows="3" required
                                placeholder="Jelaskan alasan penolakan pengajuan cuti ini..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-x me-1"></i>
                            Tolak Pengajuan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php include '../includes/footer.php'; ?>