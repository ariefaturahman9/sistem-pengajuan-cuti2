<?php

/**
 * Konfigurasi Database
 * Sistem Pengajuan Cuti CV. Buana Sarana Service
 */

// Konfigurasi Database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Kosong untuk Laragon default
define('DB_NAME', 'sistem_cuti_cv_buana');

/**
 * Fungsi untuk membuat koneksi database
 * @return mysqli|false
 */
function getConnection()
{
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

        // Set charset ke UTF-8
        $conn->set_charset("utf8");

        // Cek koneksi
        if ($conn->connect_error) {
            throw new Exception("Koneksi database gagal: " . $conn->connect_error);
        }

        return $conn;
    } catch (Exception $e) {
        error_log("Database Error: " . $e->getMessage());
        die("Terjadi kesalahan koneksi database. Silakan coba lagi nanti.");
    }
}

/**
 * Fungsi untuk menutup koneksi database
 * @param mysqli $conn
 */
function closeConnection($conn)
{
    if ($conn && !$conn->connect_error) {
        $conn->close();
    }
}

/**
 * Fungsi untuk escape string (mencegah SQL injection)
 * @param mysqli $conn
 * @param string $string
 * @return string
 */
function escapeString($conn, $string)
{
    return $conn->real_escape_string(trim($string));
}

/**
 * Fungsi untuk menjalankan query dengan prepared statement
 * @param mysqli $conn
 * @param string $query
 * @param array $params
 * @param string $types
 * @return mysqli_result|bool
 */
function executeQuery($conn, $query, $params = [], $types = '')
{
    try {
        $stmt = $conn->prepare($query);

        if (!$stmt) {
            throw new Exception("Prepare statement gagal: " . $conn->error);
        }

        if (!empty($params) && !empty($types)) {
            $stmt->bind_param($types, ...$params);
        }

        $result = $stmt->execute();

        if (!$result) {
            throw new Exception("Execute query gagal: " . $stmt->error);
        }

        // Untuk SELECT query, return result set
        if (stripos($query, 'SELECT') === 0) {
            return $stmt->get_result();
        }

        // Untuk INSERT, UPDATE, DELETE return boolean
        return $result;
    } catch (Exception $e) {
        error_log("Query Error: " . $e->getMessage());
        return false;
    }
}
