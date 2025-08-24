<?php
require_once 'config/database.php';
try {
    $db = new DatabaseConfig();
    $pdo = $db->connect();
    echo "Koneksi database berhasil!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>