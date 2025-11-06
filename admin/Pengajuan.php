    <?php
    /**
     * Halaman Kelola Pengajuan Cuti - Admin
     * Sistem Pengajuan Cuti CV. Buana Sarana Service
     */

    require_once '../config/config.php';
    require_once '../config/database.php';

    // Cek apakah user sudah login dan adalah admin
    if (!isLoggedIn() || !isAdmin()) {
        redirect('../login.php');
    }

    $conn = getConnection();
    $message = getFlashMessage();

    // Proses aksi (approve/reject/delete)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            setFlashMessage('error', 'Token keamanan tidak valid');
            redirect('pengajuan.php');
        }

        $action = $_POST['action'] ?? '';
        $pengajuan_id = (int)($_POST['pengajuan_id'] ?? 0);
        $keterangan_admin = sanitizeInput($_POST['keterangan_admin'] ?? '');

        if ($pengajuan_id > 0) {
            switch ($action) {
                case 'approve':
                    $query = "UPDATE pengajuan_cuti SET 
                         status = 'disetujui', 
                         keterangan_admin = ?, 
                         tanggal_disetujui = NOW(),
                         disetujui_oleh = ?
                         WHERE id = ?";

                    $result = executeQuery($conn, $query, [$keterangan_admin, $_SESSION['user_id']], 'sii');

                    if ($result) {
                        setFlashMessage('success', 'Pengajuan cuti berhasil disetujui');
                    } else {
                        setFlashMessage('error', 'Gagal menyetujui pengajuan cuti');
                    }
                    break;

                case 'reject':
                    if (empty($keterangan_admin)) {
                        setFlashMessage('error', 'Keterangan penolakan harus diisi');
                    } else {
                        $query = "UPDATE pengajuan_cuti SET 
                             status = 'ditolak', 
                             keterangan_admin = ?, 
                             tanggal_disetujui = NOW(),
                             disetujui_oleh = ?
                             WHERE id = ?";

                        $result = executeQuery($conn, $query, [$keterangan_admin, $_SESSION['user_id']], 'sii');

                        if ($result) {
                            setFlashMessage('success', 'Pengajuan cuti berhasil ditolak');
                        } else {
                            setFlashMessage('error', 'Gagal menolak pengajuan cuti');
                        }
                    }
                    break;

                case 'delete':
                    $query = "DELETE FROM pengajuan_cuti WHERE id = ?";
                    $result = executeQuery($conn, $query, [$pengajuan_id], 'i');

                    if ($result) {
                        setFlashMessage('success', 'Pengajuan cuti berhasil dihapus');
                    } else {
                        setFlashMessage('error', 'Gagal menghapus pengajuan cuti');
                    }
                    break;
            }
        }

        redirect('pengajuan.php');
    }

    // Filter dan pagination
    $status_filter = $_GET['status'] ?? 'all';
    $search = sanitizeInput($_GET['search'] ?? '');
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = 10;
    $offset = ($page - 1) * $limit;

    // Build query dengan filter
    $where_conditions = [];
    $params = [];
    $types = '';

    if ($status_filter !== 'all') {
        $where_conditions[] = "pc.status = ?";
        $params[] = $status_filter;
        $types .= 's';
    }

    if (!empty($search)) {
        $where_conditions[] = "(u.nama_lengkap LIKE ? OR u.nip LIKE ? OR pc.jenis_cuti LIKE ?)";
        $search_term = "%$search%";
        $params = array_merge($params, [$search_term, $search_term, $search_term]);
        $types .= 'sss';
    }

    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

    // Query untuk mendapatkan data pengajuan
    $query = "SELECT pc.*, 
                 u.nama_lengkap, u.nip, u.departemen,
                 admin.nama_lengkap as admin_name
          FROM pengajuan_cuti pc
          LEFT JOIN users u ON pc.user_id = u.id
          LEFT JOIN users admin ON pc.disetujui_oleh = admin.id
          $where_clause
          ORDER BY pc.tanggal_pengajuan DESC
          LIMIT ? OFFSET ?";

    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';

    $result = executeQuery($conn, $query, $params, $types);
    $pengajuan_list = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

    // Query untuk total data (untuk pagination)
    $count_query = "SELECT COUNT(*) as total 
                FROM pengajuan_cuti pc
                LEFT JOIN users u ON pc.user_id = u.id
                $where_clause";

    $count_params = array_slice($params, 0, -2); // Remove limit and offset
    $count_types = substr($types, 0, -2);
    $count_result = executeQuery($conn, $count_query, $count_params, $count_types);
    $total_data = $count_result ? $count_result->fetch_assoc()['total'] : 0;
    $total_pages = ceil($total_data / $limit);

    // Statistik pengajuan
    $stats_query = "SELECT 
                  COUNT(*) as total,
                  SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                  SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) as disetujui,
                  SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) as ditolak
                FROM pengajuan_cuti";
    $stats_result = executeQuery($conn, $stats_query);
    $stats = $stats_result ? $stats_result->fetch_assoc() : [];

    closeConnection($conn);
    ?>

    <!DOCTYPE html>
    <html lang="id">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Kelola Pengajuan Cuti - <?= APP_NAME ?></title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
        <style>
            .status-badge {
                font-size: 0.85em;
                padding: 0.375rem 0.75rem;
            }

            .status-pending {
                background-color: #ffc107;
                color: #000;
            }

            .status-disetujui {
                background-color: #198754;
                color: #fff;
            }

            .status-ditolak {
                background-color: #dc3545;
                color: #fff;
            }

            .action-buttons .btn {
                margin: 2px;
                padding: 0.25rem 0.5rem;
                font-size: 0.875rem;
            }

            .table-responsive {
                border-radius: 0.5rem;
                overflow: hidden;
            }

            .stats-card {
                border-left: 4px solid;
                transition: transform 0.2s;
            }

            .stats-card:hover {
                transform: translateY(-2px);
            }

            .modal-body .form-group {
                margin-bottom: 1rem;
            }
        </style>
    </head>

    <body class="bg-light">

        <!-- Navigation -->
        <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
            <div class="container">
                <a class="navbar-brand" href="dashboard.php">
                    <i class="fas fa-calendar-alt me-2"></i><?= APP_NAME ?>
                </a>
                <div class="navbar-nav ms-auto">
                    <a class="nav-link" href="dashboard.php">Dashboard</a>
                    <a class="nav-link" href="karyawan.php">Karyawan</a>
                    <a class="nav-link active" href="pengajuan.php">Pengajuan</a>
                    <a class="nav-link" href="../logout.php">Logout</a>
                </div>
            </div>
        </nav>

        <div class="container mt-4">
            <div class="row">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2><i class="fas fa-clipboard-list me-2"></i>Kelola Pengajuan Cuti</h2>
                    </div>

                    <!-- Flash Message -->
                    <?php if ($message): ?>
                        <div class="alert alert-<?= $message['type'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">
                            <?= htmlspecialchars($message['message']) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card stats-card border-primary">
                                <div class="card-body text-center">
                                    <h5 class="card-title text-primary"><?= $stats['total'] ?? 0 ?></h5>
                                    <p class="card-text">Total Pengajuan</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card stats-card border-warning">
                                <div class="card-body text-center">
                                    <h5 class="card-title text-warning"><?= $stats['pending'] ?? 0 ?></h5>
                                    <p class="card-text">Menunggu</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card stats-card border-success">
                                <div class="card-body text-center">
                                    <h5 class="card-title text-success"><?= $stats['disetujui'] ?? 0 ?></h5>
                                    <p class="card-text">Disetujui</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card stats-card border-danger">
                                <div class="card-body text-center">
                                    <h5 class="card-title text-danger"><?= $stats['ditolak'] ?? 0 ?></h5>
                                    <p class="card-text">Ditolak</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Filters -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>Semua Status</option>
                                        <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Menunggu</option>
                                        <option value="disetujui" <?= $status_filter === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                                        <option value="ditolak" <?= $status_filter === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Cari</label>
                                    <input type="text" name="search" class="form-control" placeholder="Nama, NIP, atau jenis cuti..." value="<?= htmlspecialchars($search) ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">&nbsp;</label>
                                    <button type="submit" class="btn btn-primary d-block w-100">
                                        <i class="fas fa-search"></i> Filter
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Data Table -->
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>No</th>
                                            <th>Karyawan</th>
                                            <th>Jenis Cuti</th>
                                            <th>Tanggal</th>
                                            <th>Durasi</th>
                                            <th>Status</th>
                                            <th>Tanggal Pengajuan</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($pengajuan_list)): ?>
                                            <tr>
                                                <td colspan="8" class="text-center py-4">
                                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                                    <p class="text-muted">Tidak ada data pengajuan cuti</p>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($pengajuan_list as $index => $pengajuan): ?>
                                                <tr>
                                                    <td><?= $offset + $index + 1 ?></td>
                                                    <td>
                                                        <strong><?= htmlspecialchars($pengajuan['nama_lengkap']) ?></strong><br>
                                                        <small class="text-muted">NIP: <?= htmlspecialchars($pengajuan['nip']) ?></small><br>
                                                        <small class="text-muted"><?= htmlspecialchars($pengajuan['departemen']) ?></small>
                                                    </td>
                                                    <td><?= htmlspecialchars($pengajuan['jenis_cuti']) ?></td>
                                                    <td>
                                                        <?= formatTanggal($pengajuan['tanggal_mulai']) ?><br>
                                                        <small class="text-muted">s/d <?= formatTanggal($pengajuan['tanggal_selesai']) ?></small>
                                                    </td>
                                                    <td><?= $pengajuan['jumlah_hari'] ?> hari</td>
                                                    <td>
                                                        <span class="badge status-badge status-<?= $pengajuan['status'] ?>">
                                                            <?= ucfirst($pengajuan['status']) ?>
                                                        </span>
                                                    </td>
                                                    <td><?= formatTanggal($pengajuan['tanggal_pengajuan'], true) ?></td>
                                                    <td class="action-buttons">
                                                        <button type="button" class="btn btn-info btn-sm"
                                                            onclick="showDetail(<?= htmlspecialchars(json_encode($pengajuan)) ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>

                                                        <?php if ($pengajuan['status'] === 'pending'): ?>
                                                            <button type="button" class="btn btn-success btn-sm"
                                                                onclick="showApproveModal(<?= $pengajuan['id'] ?>)">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                            <button type="button" class="btn btn-danger btn-sm"
                                                                onclick="showRejectModal(<?= $pengajuan['id'] ?>)">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        <?php endif; ?>

                                                        <button type="button" class="btn btn-outline-danger btn-sm"
                                                            onclick="confirmDelete(<?= $pengajuan['id'] ?>)">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination -->
                            <?php if ($total_pages > 1): ?>
                                <nav class="mt-4">
                                    <ul class="pagination justify-content-center">
                                        <?php if ($page > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=<?= $page - 1 ?>&status=<?= $status_filter ?>&search=<?= urlencode($search) ?>">Previous</a>
                                            </li>
                                        <?php endif; ?>

                                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                                <a class="page-link" href="?page=<?= $i ?>&status=<?= $status_filter ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                                            </li>
                                        <?php endfor; ?>

                                        <?php if ($page < $total_pages): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=<?= $page + 1 ?>&status=<?= $status_filter ?>&search=<?= urlencode($search) ?>">Next</a>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Detail Pengajuan -->
        <div class="modal fade" id="detailModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Detail Pengajuan Cuti</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body" id="detailContent">
                        <!-- Content will be loaded here -->
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Approve -->
        <div class="modal fade" id="approveModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST">
                        <div class="modal-header">
                            <h5 class="modal-title">Setujui Pengajuan</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="form-group">
                                <label class="form-label">Keterangan (Opsional)</label>
                                <textarea name="keterangan_admin" class="form-control" rows="3" placeholder="Catatan persetujuan..."></textarea>
                            </div>
                            <input type="hidden" name="action" value="approve">
                            <input type="hidden" name="pengajuan_id" id="approve_id">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-success">Setujui</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Reject -->
        <div class="modal fade" id="rejectModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST">
                        <div class="modal-header">
                            <h5 class="modal-title">Tolak Pengajuan</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="form-group">
                                <label class="form-label">Alasan Penolakan <span class="text-danger">*</span></label>
                                <textarea name="keterangan_admin" class="form-control" rows="3" placeholder="Jelaskan alasan penolakan..." required></textarea>
                            </div>
                            <input type="hidden" name="action" value="reject">
                            <input type="hidden" name="pengajuan_id" id="reject_id">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger">Tolak</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Delete Confirmation -->
        <div class="modal fade" id="deleteModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST">
                        <div class="modal-header">
                            <h5 class="modal-title">Konfirmasi Hapus</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p>Apakah Anda yakin ingin menghapus pengajuan cuti ini?</p>
                            <p class="text-danger"><strong>Perhatian:</strong> Data yang dihapus tidak dapat dikembalikan.</p>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="pengajuan_id" id="delete_id">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger">Hapus</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
        <script>
            function showDetail(data) {
                const content = `
        <div class="row">
            <div class="col-md-6">
                <h6>Informasi Karyawan</h6>
                <table class="table table-sm">
                    <tr><td><strong>Nama:</strong></td><td>${data.nama_lengkap}</td></tr>
                    <tr><td><strong>NIP:</strong></td><td>${data.nip}</td></tr>
                    <tr><td><strong>Departemen:</strong></td><td>${data.departemen}</td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <h6>Detail Cuti</h6>
                <table class="table table-sm">
                    <tr><td><strong>Jenis Cuti:</strong></td><td>${data.jenis_cuti}</td></tr>
                    <tr><td><strong>Tanggal Mulai:</strong></td><td>${formatDate(data.tanggal_mulai)}</td></tr>
                    <tr><td><strong>Tanggal Selesai:</strong></td><td>${formatDate(data.tanggal_selesai)}</td></tr>
                    <tr><td><strong>Jumlah Hari:</strong></td><td>${data.jumlah_hari} hari</td></tr>
                    <tr><td><strong>Status:</strong></td><td><span class="badge status-${data.status}">${data.status.charAt(0).toUpperCase() + data.status.slice(1)}</span></td></tr>
                </table>
            </div>
        </div>
        
        <div class="row mt-3">
            <div class="col-12">
                <h6>Alasan Cuti</h6>
                <p class="border p-3 bg-light">${data.alasan || 'Tidak ada alasan yang diberikan'}</p>
            </div>
        </div>
        
        ${data.keterangan_admin ? `
        <div class="row">
            <div class="col-12">
                <h6>Keterangan Admin</h6>
                <p class="border p-3 bg-light">${data.keterangan_admin}</p>
                ${data.admin_name ? `<small class="text-muted">Oleh: ${data.admin_name}</small>` : ''}
            </div>
        </div>
        ` : ''}
        
        <div class="row">
            <div class="col-12">
                <h6>Informasi Tambahan</h6>
                <table class="table table-sm">
                    <tr><td><strong>Tanggal Pengajuan:</strong></td><td>${formatDateTime(data.tanggal_pengajuan)}</td></tr>
                    ${data.tanggal_disetujui ? `<tr><td><strong>Tanggal Diproses:</strong></td><td>${formatDateTime(data.tanggal_disetujui)}</td></tr>` : ''}
                    ${data.file_pendukung ? `<tr><td><strong>File Pendukung:</strong></td><td><a href="../uploads/${data.file_pendukung}" target="_blank" class="btn btn-sm btn-outline-primary">Lihat File</a></td></tr>` : ''}
                </table>
            </div>
        </div>
    `;

                document.getElementById('detailContent').innerHTML = content;
                new bootstrap.Modal(document.getElementById('detailModal')).show();
            }

            function showApproveModal(id) {
                document.getElementById('approve_id').value = id;
                new bootstrap.Modal(document.getElementById('approveModal')).show();
            }

            function showRejectModal(id) {
                document.getElementById('reject_id').value = id;
                new bootstrap.Modal(document.getElementById('rejectModal')).show();
            }

            function confirmDelete(id) {
                document.getElementById('delete_id').value = id;
                new bootstrap.Modal(document.getElementById('deleteModal')).show();
            }

            function formatDate(dateString) {
                const date = new Date(dateString);
                return date.toLocaleDateString('id-ID', {
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                });
            }

            function formatDateTime(dateString) {
                const date = new Date(dateString);
                return date.toLocaleDateString('id-ID', {
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });
            }
        </script>

    </body>

    </html>