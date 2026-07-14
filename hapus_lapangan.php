<?php
session_start();
require_once 'includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('login.php');
}

$lapangan_id = $_GET['id'] ?? 0;
$lapangan = findOne('lapangan.csv', 'id', $lapangan_id);

if (!$lapangan) {
    redirect('dashboard_admin.php');
}

// Hapus lapangan
$lapanganList = readCSV('lapangan.csv');
$newList = [];
foreach ($lapanganList as $l) {
    if ($l['id'] != $lapangan_id) {
        $newList[] = $l;
    }
}
writeCSV('lapangan.csv', $newList);

// Hapus gambar jika ada
if (!empty($lapangan['gambar'])) {
    $imagePath = 'images/lapangan/' . $lapangan['gambar'];
    if (file_exists($imagePath)) {
        unlink($imagePath);
    }
}

$_SESSION['message'] = '✅ Lapangan berhasil dihapus!';
header('Location: dashboard_admin.php');
exit();
?>