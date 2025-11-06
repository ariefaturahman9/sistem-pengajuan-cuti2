<?php

/**
 * Dashboard Karyawan
 * Sistem Pengajuan Cuti CV. Buana Sarana Service
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// Cek login dan role
if (!isLoggedIn() || !isKaryawan()) {
    redirect('../login.php');
}

$page_title = 'Dashboard Karyawan';
$current_user = getCurrentUser();

// Ambil data statistik
$conn = getConnection();

// Total pengajuan
$query_total = "SELECT COUNT(*) as total FROM pengajuan_cuti WHERE user_id = ?";
$result_total = executeQuery($conn, $query_total, [$current_user['id']], 'i');
$total_pengajuan = $result_total ? $result_total->fetch_assoc()['total'] : 0;

// Pengajuan pending
$query_pending = "SELECT COUNT(*) as total FROM pengajuan_cuti WHERE user_id = ? AND status = 'pending'";
$result_pending = executeQuery($conn, $query_pending, [$current_user['id']], 'i');
$pending_pengajuan = $result_pending ? $result_pending->fetch_assoc()['total'] : 0;

// Pengajuan disetujui
$query_approved = "SELECT COUNT(*) as total FROM pengajuan_cuti WHERE user_id = ? AND status = 'disetujui'";
$result_approved = executeQuery($conn, $query_approved, [$current_user['id']], 'i');
$approved_pengajuan = $result_approved ? $result_approved->fetch_assoc()['total'] : 0;

// Sisa kuota cuti
$query_kuota = "SELECT sisa_cuti FROM users WHERE id = ?";
$result_kuota = executeQuery($conn, $query_kuota, [$current_user['id']], 'i');
$sisa_cuti = $result_kuota ? $result_kuota->fetch_assoc()['sisa_cuti'] : 0;

// Pengajuan terbaru
$pengajuan_terbaru = getPengajuanCuti($current_user['id']);
$pengajuan_terbaru = array_slice($pengajuan_terbaru, 0, 5); // Ambil 5 terbaru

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
                        <a class="nav-link" href="ajukan_cuti.php">
                            <i class="bi bi-plus-circle"></i>
                            Ajukan Cuti
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="riwayat.php">
                            <i class="bi bi-clock-history"></i>
                            Riwayat Pengajuan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" onclick="alert('Fitur dalam pengembangan')">
                            <i class="bi bi-person"></i>
                            Profil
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
                        Dashboard Karyawan
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <a href="ajukan_cuti.php" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-1"></i>
                                Ajukan Cuti
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Welcome Message -->
                <div class="alert alert-info" role="alert">
                    <i class="bi bi-person-check me-2"></i>
                    Selamat datang, <strong><?php echo htmlspecialchars($current_user['nama_lengkap']); ?></strong>!
                    <br><small>NIP: <?php echo htmlspecialchars($current_user['nip']); ?> | Departemen: <?php echo htmlspecialchars($current_user['departemen']); ?></small>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stats-card">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-uppercase mb-1">
                                            Total Pengajuan
                                        </div>
                                        <div class="stats-number"><?php echo $total_pengajuan; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-file-text fs-2"></i>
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
                                            Disetujui
                                        </div>
                                        <div class="stats-number"><?php echo $approved_pengajuan; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-check-circle fs-2"></i>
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
                                            Sisa Kuota Cuti
                                        </div>
                                        <div class="stats-number"><?php echo $sisa_cuti; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-calendar-check fs-2"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Applications -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-clock-history me-2"></i>
                            Pengajuan Terbaru
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($pengajuan_terbaru)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-inbox fs-1 text-muted"></i>
                                <p class="text-muted mt-2">Belum ada pengajuan cuti</p>
                                <a href="ajukan_cuti.php" class="btn btn-primary">
                                    <i class="bi bi-plus-circle me-1"></i>
                                    Ajukan Cuti Sekarang
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Tanggal Pengajuan</th>
                                            <th>Periode Cuti</th>
                                            <th>Jenis</th>
                                            <th>Hari Kerja</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pengajuan_terbaru as $pengajuan): ?>
                                            <tr>
                                                <td><?php echo formatTanggal($pengajuan['tanggal_pengajuan']); ?></td>
                                                <td>
                                                    <?php echo formatTanggal($pengajuan['tanggal_mulai']); ?> -
                                                    <?php echo formatTanggal($pengajuan['tanggal_selesai']); ?>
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
                                                <td>
                                                    <?php
                                                    $status_class = '';
                                                    $status_text = '';
                                                    switch ($pengajuan['status']) {
                                                        case 'pending':
                                                            $status_class = 'bg-warning';
                                                            $status_text = 'Menunggu';
                                                            break;
                                                        case 'disetujui':
                                                            $status_class = 'bg-success';
                                                            $status_text = 'Disetujui';
                                                            break;
                                                        case 'ditolak':
                                                            $status_class = 'bg-danger';
                                                            $status_text = 'Ditolak';
                                                            break;
                                                    }
                                                    ?>
                                                    <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#detailModal<?php echo $pengajuan['id']; ?>">
                                                        <i class="bi bi-eye"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="text-center mt-3">
                                <a href="riwayat.php" class="btn btn-outline-primary">
                                    <i class="bi bi-arrow-right me-1"></i>
                                    Lihat Semua Riwayat
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Detail Modals -->
<?php foreach ($pengajuan_terbaru as $pengajuan): ?>
    <div class="modal fade" id="detailModal<?php echo $pengajuan['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Pengajuan Cuti</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <table class="table table-borderless">
                        <tr>
                            <td><strong>Tanggal Pengajuan:</strong></td>
                            <td><?php echo formatTanggal($pengajuan['tanggal_pengajuan'], true); ?></td>
                        </tr>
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
                            <td><strong>Alasan:</strong></td>
                            <td><?php echo nl2br(htmlspecialchars($pengajuan['alasan'])); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Status:</strong></td>
                            <td>
                                <?php
                                $status_class = '';
                                $status_text = '';
                                switch ($pengajuan['status']) {
                                    case 'pending':
                                        $status_class = 'bg-warning';
                                        $status_text = 'Menunggu Persetujuan';
                                        break;
                                    case 'disetujui':
                                        $status_class = 'bg-success';
                                        $status_text = 'Disetujui';
                                        break;
                                    case 'ditolak':
                                        $status_class = 'bg-danger';
                                        $status_text = 'Ditolak';
                                        break;
                                }
                                ?>
                                <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                            </td>
                        </tr>
                        <?php if ($pengajuan['status'] !== 'pending'): ?>
                            <tr>
                                <td><strong>Diproses oleh:</strong></td>
                                <td><?php echo htmlspecialchars($pengajuan['approved_by_name'] ?? '-'); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Tanggal Diproses:</strong></td>
                                <td><?php echo formatTanggal($pengajuan['tanggal_diproses'], true); ?></td>
                            </tr>
                            <?php if (!empty($pengajuan['alasan_admin'])): ?>
                                <tr>
                                    <td><strong>Catatan Admin:</strong></td>
                                    <td><?php echo nl2br(htmlspecialchars($pengajuan['alasan_admin'])); ?></td>
                                </tr>
                            <?php endif; ?>
                        <?php endif; ?>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php include '../includes/footer.php'; ?>