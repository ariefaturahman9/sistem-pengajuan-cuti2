<?php

/**
 * Riwayat Pengajuan Cuti Karyawan
 * Sistem Pengajuan Cuti CV. Buana Sarana Service
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// Cek login dan role
if (!isLoggedIn() || !isKaryawan()) {
    redirect('../login.php');
}

$page_title = 'Riwayat Pengajuan Cuti';
$current_user = getCurrentUser();

// Ambil semua data pengajuan cuti untuk user yang sedang login
$conn = getConnection();
$all_pengajuan = getPengajuanCuti($current_user['id']); // Fungsi ini diasumsikan mengambil semua pengajuan jika tidak ada batasan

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
                        <a class="nav-link" href="dashboard.php">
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
                        <a class="nav-link active" href="riwayat.php">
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
                        <i class="bi bi-clock-history me-2"></i>
                        Riwayat Pengajuan Cuti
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

                <!-- All Applications Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-list-ul me-2"></i>
                            Daftar Semua Pengajuan Cuti
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($all_pengajuan)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-inbox fs-1 text-muted"></i>
                                <p class="text-muted mt-2">Belum ada riwayat pengajuan cuti.</p>
                                <a href="ajukan_cuti.php" class="btn btn-primary">
                                    <i class="bi bi-plus-circle me-1"></i>
                                    Ajukan Cuti Sekarang
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-striped">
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
                                        <?php foreach ($all_pengajuan as $pengajuan): ?>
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
                                                    <button class="btn btn-sm btn-outline-info"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#detailModal<?php echo $pengajuan['id']; ?>">
                                                        <i class="bi bi-eye"></i> Detail
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Detail Modals -->
<?php foreach ($all_pengajuan as $pengajuan): ?>
    <div class="modal fade" id="detailModal<?php echo $pengajuan['id']; ?>" tabindex="-1" aria-labelledby="detailModalLabel<?php echo $pengajuan['id']; ?>" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="detailModalLabel<?php echo $pengajuan['id']; ?>">Detail Pengajuan Cuti</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <table class="table table-borderless table-sm">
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