<?php
session_start();
require_once 'includes/functions.php';

// Hanya admin yang bisa akses
if (!isLoggedIn() || !isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Ambil semua data terbaru
$payments = readCSV('pembayaran.csv');
$bookings = readCSV('booking.csv');

// ============================================
// PEMBAYARAN MENUNGGU VERIFIKASI
// ============================================
$pendingVerifikasi = array_filter($payments, function($p) {
    return $p['status'] == 'menunggu_verifikasi';
});

$paymentData = [];
foreach ($pendingVerifikasi as $p) {
    $booking = findOne('booking.csv', 'id', $p['booking_id']);
    $user = findOne('users.csv', 'id', $p['user_id']);
    $lapangan = findOne('lapangan.csv', 'id', $booking['lapangan_id']);
    
    $paymentData[] = [
        'id' => $p['id'],
        'user' => $user['nama_lengkap'] ?? 'User',
        'lapangan' => $lapangan['nama_lapangan'] ?? 'Lapangan',
        'tanggal' => $booking['tanggal'] ?? '-',
        'jam_mulai' => $booking['jam_mulai'] ?? '-',
        'total' => formatRupiah($p['jumlah'] ?? 0),
        'bukti' => $p['bukti_transfer'] ?? ''
    ];
}

// ============================================
// BOOKING PENDING (Menunggu Bayar)
// ============================================
$pendingBookings = array_filter($bookings, function($b) {
    return $b['status'] == 'pending';
});

$pendingData = [];
foreach ($pendingBookings as $b) {
    $user = findOne('users.csv', 'id', $b['user_id']);
    $lapangan = findOne('lapangan.csv', 'id', $b['lapangan_id']);
    
    $pendingData[] = [
        'user' => $user['nama_lengkap'] ?? 'User',
        'lapangan' => $lapangan['nama_lapangan'] ?? 'Lapangan',
        'tanggal' => $b['tanggal'] ?? '-',
        'jam_mulai' => $b['jam_mulai'] ?? '-',
        'total' => formatRupiah($b['total_harga'] ?? 0)
    ];
}

// ============================================
// BOOKING DIBAYAR (Menunggu Verifikasi Admin)
// ============================================
$dibayarBookings = array_filter($bookings, function($b) {
    return $b['status'] == 'dibayar';
});

$dibayarData = [];
foreach ($dibayarBookings as $b) {
    $user = findOne('users.csv', 'id', $b['user_id']);
    $lapangan = findOne('lapangan.csv', 'id', $b['lapangan_id']);
    
    $dibayarData[] = [
        'user' => $user['nama_lengkap'] ?? 'User',
        'lapangan' => $lapangan['nama_lapangan'] ?? 'Lapangan',
        'tanggal' => $b['tanggal'] ?? '-',
        'jam_mulai' => $b['jam_mulai'] ?? '-',
        'total' => formatRupiah($b['total_harga'] ?? 0)
    ];
}

// ============================================
// RETURN JSON
// ============================================
echo json_encode([
    'pendingVerifikasi' => count($paymentData),
    'payments' => $paymentData,
    'pendingBookings' => $pendingData,
    'dibayarBookings' => $dibayarData,
    'lastUpdate' => date('H:i:s')
]);
?>