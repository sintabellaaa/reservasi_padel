<?php
session_start();
require_once 'includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('login.php');
}

$action = $_POST['action'] ?? '';
$payment_id = $_POST['payment_id'] ?? 0;

if (empty($action) || empty($payment_id)) {
    redirect('dashboard_admin.php');
}

$payments = readCSV('pembayaran.csv');
$payment = null;
$index = -1;

foreach ($payments as $i => $p) {
    if ($p['id'] == $payment_id) {
        $payment = $p;
        $index = $i;
        break;
    }
}

if (!$payment) {
    redirect('dashboard_admin.php');
}

$allBookings = readCSV('booking.csv');

if ($action == 'verifikasi') {
    // UPDATE STATUS PEMBAYARAN
    $payments[$index]['status'] = 'diverifikasi';
    writeCSV('pembayaran.csv', $payments);
    
    // UPDATE STATUS BOOKING JADI 'dikonfirmasi'
    foreach ($allBookings as &$b) {
        if ($b['id'] == $payment['booking_id']) {
            $b['status'] = 'dikonfirmasi'; // ✅ Booking dikonfirmasi!
            break;
        }
    }
    writeCSV('booking.csv', $allBookings);
    
    $_SESSION['message'] = '✅ Pembayaran berhasil diverifikasi! Booking dikonfirmasi.';
    
} elseif ($action == 'tolak') {
    $catatan = $_POST['catatan'] ?? 'Ditolak oleh admin';
    
    // UPDATE STATUS PEMBAYARAN
    $payments[$index]['status'] = 'ditolak';
    $payments[$index]['catatan_admin'] = $catatan;
    writeCSV('pembayaran.csv', $payments);
    
    // UPDATE STATUS BOOKING JADI 'dibatalkan'
    foreach ($allBookings as &$b) {
        if ($b['id'] == $payment['booking_id']) {
            $b['status'] = 'dibatalkan'; // ❌ Booking dibatalkan
            break;
        }
    }
    writeCSV('booking.csv', $allBookings);
    
    $_SESSION['message'] = '❌ Pembayaran ditolak! Booking dibatalkan.';
}

header('Location: dashboard_admin.php');
exit();
?>