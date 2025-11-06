<?php
// Cek apakah session sudah aktif, jika ya maka destroy dulu
if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}

// Pastikan tidak ada session yang aktif
if (session_status() === PHP_SESSION_NONE) {
    // Set konfigurasi session sebelum memulai session
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Set ke 1 jika menggunakan HTTPS

    // Baru start session setelah konfigurasi
    session_start();
}

// Konfigurasi Aplikasi
define('APP_NAME', 'Sistem Pengajuan Cuti');
define('COMPANY_NAME', 'CV. Buana Sarana Service');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/sistem-cuti');

// Konfigurasi Path
define('BASE_PATH', dirname(dirname(__FILE__)));
define('ASSETS_PATH', BASE_PATH . '/assets');
define('UPLOAD_PATH', BASE_PATH . '/uploads');

// Konfigurasi Timezone
date_default_timezone_set('Asia/Jakarta');

// Konfigurasi Error Reporting (untuk development)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Konfigurasi Cuti
define('DEFAULT_KUOTA_CUTI', 12); // 12 hari per tahun
define('MAX_CUTI_BERTURUT', 7);   // Maksimal 7 hari berturut-turut

// Konfigurasi Upload
define('MAX_FILE_SIZE', 2 * 1024 * 1024); // 2MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx']);

/**
 * Fungsi untuk redirect
 * @param string $url
 */
function redirect($url)
{
    header("Location: " . $url);
    exit();
}

/**
 * Fungsi untuk cek apakah user sudah login
 * @return bool
 */
function isLoggedIn()
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Fungsi untuk cek role user
 * @param string $role
 * @return bool
 */
function hasRole($role)
{
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * Fungsi untuk cek apakah user adalah admin
 * @return bool
 */
function isAdmin()
{
    return hasRole('admin');
}

/**
 * Fungsi untuk cek apakah user adalah karyawan
 * @return bool
 */
function isKaryawan()
{
    return hasRole('karyawan');
}

/**
 * Fungsi untuk mendapatkan data user yang sedang login
 * @return array|null
 */
function getCurrentUser()
{
    if (!isLoggedIn()) {
        return null;
    }

    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'nama_lengkap' => $_SESSION['nama_lengkap'],
        'email' => $_SESSION['email'],
        'role' => $_SESSION['role'],
        'nip' => $_SESSION['nip'] ?? '',
        'departemen' => $_SESSION['departemen'] ?? ''
    ];
}

/**
 * Fungsi untuk format tanggal Indonesia
 * @param string $date
 * @param bool $include_time
 * @return string
 */
function formatTanggal($date, $include_time = false)
{
    if (empty($date)) return '-';

    $bulan = [
        1 => 'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember'
    ];

    $timestamp = strtotime($date);
    $hari = date('d', $timestamp);
    $bulan_num = date('n', $timestamp);
    $tahun = date('Y', $timestamp);

    $result = $hari . ' ' . $bulan[$bulan_num] . ' ' . $tahun;

    if ($include_time) {
        $result .= ' ' . date('H:i', $timestamp);
    }

    return $result;
}

/**
 * Fungsi untuk menghitung hari kerja (exclude weekend)
 * @param string $start_date
 * @param string $end_date
 * @return int
 */
function hitungHariKerja($start_date, $end_date)
{
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $end->modify('+1 day'); // Include end date

    $interval = new DateInterval('P1D');
    $period = new DatePeriod($start, $interval, $end);

    $hari_kerja = 0;
    foreach ($period as $date) {
        // 1 = Monday, 7 = Sunday
        $day_of_week = $date->format('N');
        if ($day_of_week < 6) { // Monday to Friday
            $hari_kerja++;
        }
    }

    return $hari_kerja;
}

/**
 * Fungsi untuk sanitize input
 * @param string $input
 * @return string
 */
function sanitizeInput($input)
{
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Fungsi untuk generate CSRF token
 * @return string
 */
function generateCSRFToken()
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Fungsi untuk verify CSRF token
 * @param string $token
 * @return bool
 */
function verifyCSRFToken($token)
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Fungsi untuk set flash message
 * @param string $type (success, error, warning, info)
 * @param string $message
 */
function setFlashMessage($type, $message)
{
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Fungsi untuk get dan hapus flash message
 * @return array|null
 */
function getFlashMessage()
{
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}
