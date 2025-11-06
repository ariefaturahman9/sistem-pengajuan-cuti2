<?php

/**
 * Fungsi-fungsi Utility
 * Sistem Pengajuan Cuti CV. Buana Sarana Service
 */

require_once(__DIR__ . '/../config/database.php');
require_once(__DIR__ . '/../config/config.php');

/**
 * Fungsi untuk login user
 * @param string $username
 * @param string $password
 * @return bool
 */
function loginUser($username, $password)
{
    $conn = getConnection();

    $query = "SELECT id, username, password, nama_lengkap, email, role, nip, departemen, status 
              FROM users WHERE username = ? AND status = 'aktif'";

    $result = executeQuery($conn, $query, [$username], 's');

    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // Verify password
        if (password_verify($password, $user['password'])) {
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['nip'] = $user['nip'];
            $_SESSION['departemen'] = $user['departemen'];

            // Log audit
            logAudit($user['id'], 'LOGIN', 'users', $user['id'], null, null);

            closeConnection($conn);
            return true;
        }
    }

    closeConnection($conn);
    return false;
}

/**
 * Fungsi untuk logout user
 */
function logoutUser()
{
    if (isLoggedIn()) {
        $user_id = $_SESSION['user_id'];

        // Log audit
        logAudit($user_id, 'LOGOUT', 'users', $user_id, null, null);

        // Destroy session
        session_destroy();
    }
}

/**
 * Fungsi untuk mendapatkan data pengajuan cuti
 * @param int $user_id (optional, untuk filter berdasarkan user)
 * @param string $status (optional, untuk filter berdasarkan status)
 * @return array
 */
function getPengajuanCuti($user_id = null, $status = null)
{
    $conn = getConnection();

    $query = "SELECT p.*, u.nama_lengkap, u.nip, u.departemen, 
                     admin.nama_lengkap as approved_by_name
              FROM pengajuan_cuti p
              JOIN users u ON p.user_id = u.id
              LEFT JOIN users admin ON p.approved_by = admin.id
              WHERE 1=1";

    $params = [];
    $types = '';

    if ($user_id) {
        $query .= " AND p.user_id = ?";
        $params[] = $user_id;
        $types .= 'i';
    }

    if ($status) {
        $query .= " AND p.status = ?";
        $params[] = $status;
        $types .= 's';
    }

    $query .= " ORDER BY p.created_at DESC";

    $result = executeQuery($conn, $query, $params, $types);

    $data = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }

    closeConnection($conn);
    return $data;
}

/**
 * Fungsi untuk submit pengajuan cuti
 * @param array $data
 * @return bool
 */
function submitPengajuanCuti($data)
{
    $conn = getConnection();

    // Validasi tanggal tidak tumpang tindih
    if (cekTanggalTumpangTindih($data['user_id'], $data['tanggal_mulai'], $data['tanggal_selesai'])) {
        closeConnection($conn);
        return false;
    }

    // Hitung jumlah hari kerja
    $jumlah_hari = hitungHariKerja($data['tanggal_mulai'], $data['tanggal_selesai']);

    // Cek kuota cuti jika jenis cuti tahunan
    if ($data['jenis_cuti'] === 'cuti_tahunan') {
        if (!cekKuotaCuti($data['user_id'], $jumlah_hari)) {
            closeConnection($conn);
            return false;
        }
    }

    $query = "INSERT INTO pengajuan_cuti (user_id, tanggal_mulai, tanggal_selesai, jumlah_hari, jenis_cuti, alasan) 
              VALUES (?, ?, ?, ?, ?, ?)";

    $params = [
        $data['user_id'],
        $data['tanggal_mulai'],
        $data['tanggal_selesai'],
        $jumlah_hari,
        $data['jenis_cuti'],
        $data['alasan']
    ];

    $result = executeQuery($conn, $query, $params, 'isssss');

    if ($result) {
        $pengajuan_id = $conn->insert_id;

        // Log audit
        logAudit($data['user_id'], 'CREATE', 'pengajuan_cuti', $pengajuan_id, null, $data);

        // Kirim notifikasi ke admin
        kirimNotifikasiKeAdmin($pengajuan_id, 'Pengajuan cuti baru dari ' . getCurrentUser()['nama_lengkap']);

        closeConnection($conn);
        return true;
    }

    closeConnection($conn);
    return false;
}

/**
 * Fungsi untuk approve/reject pengajuan cuti
 * @param int $pengajuan_id
 * @param string $status (disetujui/ditolak)
 * @param string $alasan_admin
 * @param int $admin_id
 * @return bool
 */
function prosesPersetujuanCuti($pengajuan_id, $status, $alasan_admin, $admin_id)
{
    $conn = getConnection();

    // Get data pengajuan sebelumnya
    $query_old = "SELECT * FROM pengajuan_cuti WHERE id = ?";
    $result_old = executeQuery($conn, $query_old, [$pengajuan_id], 'i');
    $old_data = $result_old ? $result_old->fetch_assoc() : null;

    $query = "UPDATE pengajuan_cuti 
              SET status = ?, alasan_admin = ?, approved_by = ?, tanggal_diproses = NOW() 
              WHERE id = ?";

    $result = executeQuery($conn, $query, [$status, $alasan_admin, $admin_id, $pengajuan_id], 'ssii');

    if ($result) {
        // Update kuota cuti jika disetujui dan jenis cuti tahunan
        if ($status === 'disetujui' && $old_data['jenis_cuti'] === 'cuti_tahunan') {
            updateKuotaCuti($old_data['user_id'], $old_data['jumlah_hari']);
        }

        // Log audit
        $new_data = ['status' => $status, 'alasan_admin' => $alasan_admin, 'approved_by' => $admin_id];
        logAudit($admin_id, 'UPDATE', 'pengajuan_cuti', $pengajuan_id, $old_data, $new_data);

        // Kirim notifikasi ke karyawan
        $pesan = $status === 'disetujui' ? 'Pengajuan cuti Anda telah disetujui' : 'Pengajuan cuti Anda ditolak';
        kirimNotifikasi($old_data['user_id'], $pesan, $pengajuan_id);

        closeConnection($conn);
        return true;
    }

    closeConnection($conn);
    return false;
}

/**
 * Fungsi untuk cek tanggal tumpang tindih
 * @param int $user_id
 * @param string $tanggal_mulai
 * @param string $tanggal_selesai
 * @return bool
 */
function cekTanggalTumpangTindih($user_id, $tanggal_mulai, $tanggal_selesai)
{
    $conn = getConnection();

    $query = "SELECT COUNT(*) as count FROM pengajuan_cuti 
              WHERE user_id = ? AND status IN ('pending', 'disetujui')
              AND (
                  (tanggal_mulai <= ? AND tanggal_selesai >= ?) OR
                  (tanggal_mulai <= ? AND tanggal_selesai >= ?) OR
                  (tanggal_mulai >= ? AND tanggal_selesai <= ?)
              )";

    $params = [$user_id, $tanggal_mulai, $tanggal_mulai, $tanggal_selesai, $tanggal_selesai, $tanggal_mulai, $tanggal_selesai];
    $result = executeQuery($conn, $query, $params, 'issssss');

    $count = 0;
    if ($result) {
        $row = $result->fetch_assoc();
        $count = $row['count'];
    }

    closeConnection($conn);
    return $count > 0;
}

/**
 * Fungsi untuk cek kuota cuti
 * @param int $user_id
 * @param int $jumlah_hari
 * @return bool
 */
function cekKuotaCuti($user_id, $jumlah_hari)
{
    $conn = getConnection();

    $query = "SELECT sisa_cuti FROM users WHERE id = ?";
    $result = executeQuery($conn, $query, [$user_id], 'i');

    if ($result) {
        $user = $result->fetch_assoc();
        closeConnection($conn);
        return $user['sisa_cuti'] >= $jumlah_hari;
    }

    closeConnection($conn);
    return false;
}

/**
 * Fungsi untuk update kuota cuti
 * @param int $user_id
 * @param int $jumlah_hari
 */
function updateKuotaCuti($user_id, $jumlah_hari)
{
    $conn = getConnection();

    $query = "UPDATE users SET sisa_cuti = sisa_cuti - ? WHERE id = ?";
    executeQuery($conn, $query, [$jumlah_hari, $user_id], 'ii');

    closeConnection($conn);
}

/**
 * Fungsi untuk kirim notifikasi
 * @param int $user_id
 * @param string $pesan
 * @param int $pengajuan_id
 */
function kirimNotifikasi($user_id, $pesan, $pengajuan_id = null)
{
    $conn = getConnection();

    $query = "INSERT INTO notifikasi (user_id, judul, pesan, pengajuan_id) VALUES (?, ?, ?, ?)";
    $judul = 'Update Status Cuti';

    executeQuery($conn, $query, [$user_id, $judul, $pesan, $pengajuan_id], 'issi');

    closeConnection($conn);
}

/**
 * Fungsi untuk kirim notifikasi ke semua admin
 * @param int $pengajuan_id
 * @param string $pesan
 */
function kirimNotifikasiKeAdmin($pengajuan_id, $pesan)
{
    $conn = getConnection();

    // Get semua admin
    $query_admin = "SELECT id FROM users WHERE role = 'admin' AND status = 'aktif'";
    $result = executeQuery($conn, $query_admin);

    if ($result) {
        while ($admin = $result->fetch_assoc()) {
            kirimNotifikasi($admin['id'], $pesan, $pengajuan_id);
        }
    }

    closeConnection($conn);
}

/**
 * Fungsi untuk log audit
 * @param int $user_id
 * @param string $action
 * @param string $table_name
 * @param int $record_id
 * @param array $old_values
 * @param array $new_values
 */
function logAudit($user_id, $action, $table_name, $record_id, $old_values = null, $new_values = null)
{
    $conn = getConnection();

    $query = "INSERT INTO audit_log (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $params = [
        $user_id,
        $action,
        $table_name,
        $record_id,
        $old_values ? json_encode($old_values) : null,
        $new_values ? json_encode($new_values) : null,
        $_SERVER['REMOTE_ADDR'] ?? '',
        $_SERVER['HTTP_USER_AGENT'] ?? ''
    ];

    executeQuery($conn, $query, $params, 'ississss');

    closeConnection($conn);
}

/**
 * Fungsi untuk get notifikasi user
 * @param int $user_id
 * @param bool $unread_only
 * @return array
 */
function getNotifikasi($user_id, $unread_only = false)
{
    $conn = getConnection();

    $query = "SELECT * FROM notifikasi WHERE user_id = ?";
    $params = [$user_id];
    $types = 'i';

    if ($unread_only) {
        $query .= " AND is_read = 0";
    }

    $query .= " ORDER BY created_at DESC LIMIT 10";

    $result = executeQuery($conn, $query, $params, $types);

    $data = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }

    closeConnection($conn);
    return $data;
}

/**
 * Fungsi untuk mark notifikasi as read
 * @param int $notifikasi_id
 */
function markNotifikasiAsRead($notifikasi_id)
{
    $conn = getConnection();

    $query = "UPDATE notifikasi SET is_read = 1 WHERE id = ?";
    executeQuery($conn, $query, [$notifikasi_id], 'i');

    closeConnection($conn);
}
