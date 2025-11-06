<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Test Koneksi Database</h2>";

$user = 'root';
$pass = '';
$db = 'sistem_cuti_cv_buana';

// Test berbagai port yang umum digunakan Laragon
$ports = [3306, 3307, 3308];

foreach ($ports as $port) {
    echo "<h3>Testing Port $port:</h3>";
    $host = "localhost:$port";

    $conn = @new mysqli($host, $user, $pass, $db);

    if ($conn->connect_error) {
        echo "✗ Port $port - Gagal: " . $conn->connect_error . "<br><br>";
    } else {
        echo "✓ Port $port - Berhasil!<br>";
        echo "Host yang benar: <strong>$host</strong><br><br>";
        $conn->close();
        break;
    }
}
