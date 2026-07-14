<?php
session_start();
require_once 'includes/functions.php';

if (!isLoggedIn() || !isUser()) {
    redirect('login.php');
}

$lapangan_id = $_POST['lapangan_id'] ?? 0;
$tanggal = $_POST['tanggal'] ?? '';
$jam_mulai = $_POST['jam_mulai'] ?? '';
$lama_jam = (int)($_POST['lama_jam'] ?? 1);

if (empty($lapangan_id) || empty($tanggal) || empty($jam_mulai)) {
    redirect('index.php');
}

$lapangan = findOne('lapangan.csv', 'id', $lapangan_id);
if (!$lapangan || $lapangan['status'] != 'tersedia') {
    redirect('index.php');
}

$jam_selesai = date('H:i', strtotime($jam_mulai . ' +' . $lama_jam . ' hours'));
$total_harga = (float)$lapangan['harga_per_jam'] * $lama_jam;

// Cek duplikat booking
$allBookings = readCSV('booking.csv');
foreach ($allBookings as $b) {
    if ($b['lapangan_id'] == $lapangan_id && 
        $b['tanggal'] == $tanggal && 
        $b['jam_mulai'] == $jam_mulai && 
        in_array($b['status'], ['pending', 'dibayar', 'dikonfirmasi'])) {
        header('Location: detail_lapangan.php?id=' . $lapangan_id . '&error=duplicate');
        exit();
    }
}

// Simpan booking dengan status PENDING
$newId = getLastId('booking.csv') + 1;
$allBookings[] = [
    'id' => $newId,
    'user_id' => $_SESSION['user_id'],
    'lapangan_id' => $lapangan_id,
    'tanggal' => $tanggal,
    'jam_mulai' => $jam_mulai,
    'jam_selesai' => $jam_selesai,
    'lama_jam' => $lama_jam,
    'total_harga' => $total_harga,
    'status' => 'pending', // pending = belum bayar
    'va_number' => generateVA($_SESSION['user_id'], $newId)
];
writeCSV('booking.csv', $allBookings);

// LANGSUNG ARAHKAN KE HALAMAN PEMBAYARAN
header('Location: pembayaran.php?id=' . $newId . '&success=booking_berhasil');
exit();
?>