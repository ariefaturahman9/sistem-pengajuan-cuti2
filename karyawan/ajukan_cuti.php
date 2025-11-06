<?php

/**
 * Form Pengajuan Cuti - Karyawan
 * Sistem Pengajuan Cuti CV. Buana Sarana Service
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// Cek login dan role
if (!isLoggedIn() || !isKaryawan()) {
    redirect('../login.php');
}

$page_title = 'Ajukan Cuti';
$current_user = getCurrentUser();

// Ambil data kuota cuti
$conn = getConnection();
$query_kuota = "SELECT kuota_cuti_tahunan, sisa_cuti FROM users WHERE id = ?";
$result_kuota = executeQuery($conn, $query_kuota, [$current_user['id']], 'i');
$kuota_data = $result_kuota ? $result_kuota->fetch_assoc() : ['kuota_cuti_tahunan' => 12, 'sisa_cuti' => 12];
closeConnection($conn);

// Proses form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
            if ($jumlah_hari > $kuota_data['sisa_cuti']) {
                $errors[] = 'Sisa kuota cuti Anda tidak mencukupi. Sisa: ' . $kuota_data['sisa_cuti'] . ' hari, dibutuhkan: ' . $jumlah_hari . ' hari';
            }
        }
    }

    // Jika tidak ada error, submit pengajuan
    if (empty($errors)) {
        $data_pengajuan = [
            'user_id' => $current_user['id'],
            'tanggal_mulai' => $tanggal_mulai,
            'tanggal_selesai' => $tanggal_selesai,
            'jenis_cuti' => $jenis_cuti,
            'alasan' => $alasan
        ];

        if (submitPengajuanCuti($data_pengajuan)) {
            setFlashMessage('success', 'Pengajuan cuti berhasil disubmit. Menunggu persetujuan admin.');
            redirect('dashboard.php');
        } else {
            setFlashMessage('error', 'Gagal mengajukan cuti. Silakan coba lagi.');
        }
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar vh-100">
            <div class="position-sticky pt-3">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="bi bi-speedometer2"></i>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="ajukan_cuti.php">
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
                        <i class="bi bi-plus-circle me-2"></i>
                        Ajukan Cuti
                    </h1>
                </div>

                <div class="row">
                    <!-- Form Pengajuan -->
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="bi bi-file-earmark-plus me-2"></i>
                                    Form Pengajuan Cuti
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($errors)): ?>
                                    <div class="alert alert-danger">
                                        <i class="bi bi-exclamation-triangle me-2"></i>
                                        <strong>Terjadi kesalahan:</strong>
                                        <ul class="mb-0 mt-2">
                                            <?php foreach ($errors as $error): ?>
                                                <li><?php echo htmlspecialchars($error); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>

                                <form method="POST" action="" onsubmit="return validateDateRange()">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="tanggal_mulai" class="form-label">
                                                <i class="bi bi-calendar-event me-1"></i>
                                                Tanggal Mulai <span class="text-danger">*</span>
                                            </label>
                                            <input type="date" class="form-control" id="tanggal_mulai" name="tanggal_mulai"
                                                value="<?php echo htmlspecialchars($_POST['tanggal_mulai'] ?? ''); ?>"
                                                min="<?php echo date('Y-m-d'); ?>" required>
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <label for="tanggal_selesai" class="form-label">
                                                <i class="bi bi-calendar-check me-1"></i>
                                                Tanggal Selesai <span class="text-danger">*</span>
                                            </label>
                                            <input type="date" class="form-control" id="tanggal_selesai" name="tanggal_selesai"
                                                value="<?php echo htmlspecialchars($_POST['tanggal_selesai'] ?? ''); ?>"
                                                min="<?php echo date('Y-m-d'); ?>" required>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="jenis_cuti" class="form-label">
                                            <i class="bi bi-tag me-1"></i>
                                            Jenis Cuti <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="jenis_cuti" name="jenis_cuti" required>
                                            <option value="">Pilih Jenis Cuti</option>
                                            <option value="cuti_tahunan" <?php echo (($_POST['jenis_cuti'] ?? '') === 'cuti_tahunan') ? 'selected' : ''; ?>>
                                                Cuti Tahunan
                                            </option>
                                            <option value="cuti_sakit" <?php echo (($_POST['jenis_cuti'] ?? '') === 'cuti_sakit') ? 'selected' : ''; ?>>
                                                Cuti Sakit
                                            </option>
                                            <option value="izin_khusus" <?php echo (($_POST['jenis_cuti'] ?? '') === 'izin_khusus') ? 'selected' : ''; ?>>
                                                Izin Khusus
                                            </option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="alasan" class="form-label">
                                            <i class="bi bi-chat-text me-1"></i>
                                            Alasan Cuti <span class="text-danger">*</span>
                                        </label>
                                        <textarea class="form-control" id="alasan" name="alasan" rows="4"
                                            placeholder="Jelaskan alasan pengajuan cuti Anda..." required><?php echo htmlspecialchars($_POST['alasan'] ?? ''); ?></textarea>
                                    </div>

                                    <div class="mb-3">
                                        <div class="alert alert-info">
                                            <i class="bi bi-info-circle me-2"></i>
                                            <strong>Informasi:</strong>
                                            <div id="working_days" class="mt-1">
                                                Pilih tanggal untuk melihat jumlah hari kerja
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                        <a href="dashboard.php" class="btn btn-secondary me-md-2">
                                            <i class="bi bi-x-circle me-1"></i>
                                            Batal
                                        </a>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-send me-1"></i>
                                            Ajukan Cuti
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Info Sidebar -->
                    <div class="col-lg-4">
                        <!-- Kuota Cuti -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0">
                                    <i class="bi bi-pie-chart me-2"></i>
                                    Kuota Cuti Anda
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-6">
                                        <div class="border-end">
                                            <h4 class="text-primary"><?php echo $kuota_data['kuota_cuti_tahunan']; ?></h4>
                                            <small class="text-muted">Total Kuota</small>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <h4 class="text-success"><?php echo $kuota_data['sisa_cuti']; ?></h4>
                                        <small class="text-muted">Sisa Kuota</small>
                                    </div>
                                </div>

                                <div class="progress mt-3">
                                    <?php
                                    $used_percentage = (($kuota_data['kuota_cuti_tahunan'] - $kuota_data['sisa_cuti']) / $kuota_data['kuota_cuti_tahunan']) * 100;
                                    ?>
                                    <div class="progress-bar" role="progressbar"
                                        style="width: <?php echo $used_percentage; ?>%"
                                        aria-valuenow="<?php echo $used_percentage; ?>"
                                        aria-valuemin="0" aria-valuemax="100">
                                        <?php echo round($used_percentage); ?>%
                                    </div>
                                </div>
                                <small class="text-muted">Kuota yang telah digunakan</small>
                            </div>
                        </div>

                        <!-- Panduan -->
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">
                                    <i class="bi bi-lightbulb me-2"></i>
                                    Panduan Pengajuan
                                </h6>
                            </div>
                            <div class="card-body">
                                <ul class="list-unstyled">
                                    <li class="mb-2">
                                        <i class="bi bi-check-circle text-success me-2"></i>
                                        Ajukan cuti minimal 3 hari sebelum tanggal cuti
                                    </li>
                                    <li class="mb-2">
                                        <i class="bi bi-check-circle text-success me-2"></i>
                                        Pastikan tidak ada jadwal penting pada tanggal cuti
                                    </li>
                                    <li class="mb-2">
                                        <i class="bi bi-check-circle text-success me-2"></i>
                                        Jelaskan alasan cuti dengan jelas
                                    </li>
                                    <li class="mb-2">
                                        <i class="bi bi-check-circle text-success me-2"></i>
                                        Cuti maksimal 30 hari berturut-turut
                                    </li>
                                    <li class="mb-0">
                                        <i class="bi bi-check-circle text-success me-2"></i>
                                        Perhitungan hari kerja tidak termasuk weekend
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
    // Override calculateWorkingDays function untuk update display
    function calculateWorkingDays() {
        const startDate = document.getElementById('tanggal_mulai');
        const endDate = document.getElementById('tanggal_selesai');
        const workingDaysDiv = document.getElementById('working_days');

        if (startDate && endDate && startDate.value && endDate.value) {
            const start = new Date(startDate.value);
            const end = new Date(endDate.value);

            if (end >= start) {
                let workingDays = 0;
                let currentDate = new Date(start);

                while (currentDate <= end) {
                    const dayOfWeek = currentDate.getDay();
                    // 0 = Sunday, 6 = Saturday
                    if (dayOfWeek !== 0 && dayOfWeek !== 6) {
                        workingDays++;
                    }
                    currentDate.setDate(currentDate.getDate() + 1);
                }

                if (workingDaysDiv) {
                    workingDaysDiv.innerHTML = `
                    <strong>Jumlah hari kerja: ${workingDays} hari</strong><br>
                    <small>Periode: ${formatDate(start)} - ${formatDate(end)}</small>
                `;
                }
            } else {
                workingDaysDiv.innerHTML = '<span class="text-danger">Tanggal selesai harus setelah tanggal mulai</span>';
            }
        } else {
            workingDaysDiv.innerHTML = 'Pilih tanggal untuk melihat jumlah hari kerja';
        }
    }

    function formatDate(date) {
        const months = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];

        return date.getDate() + ' ' + months[date.getMonth()] + ' ' + date.getFullYear();
    }
</script>

<?php include '../includes/footer.php'; ?>