<?php
// ============================================
// FUNGSI CSV
// ============================================

function readCSV($filename) {
    $path = 'data/' . $filename;
    if (!file_exists($path)) return [];
    
    $data = [];
    if (($handle = fopen($path, 'r')) !== false) {
        $headers = fgetcsv($handle);
        if ($headers === false) return [];
        
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) == count($headers)) {
                $data[] = array_combine($headers, $row);
            }
        }
        fclose($handle);
    }
    return $data;
}

function writeCSV($filename, $data) {
    $path = 'data/' . $filename;
    if (!is_dir('data')) mkdir('data', 0777, true);
    if (empty($data)) { file_put_contents($path, ''); return; }
    
    $headers = array_keys($data[0]);
    $handle = fopen($path, 'w');
    fputcsv($handle, $headers);
    foreach ($data as $row) {
        fputcsv($handle, $row);
    }
    fclose($handle);
}

function findOne($filename, $key, $value) {
    $data = readCSV($filename);
    foreach ($data as $row) {
        if (isset($row[$key]) && $row[$key] == $value) {
            return $row;
        }
    }
    return null;
}

function findWhere($filename, $key, $value) {
    $data = readCSV($filename);
    $result = [];
    foreach ($data as $row) {
        if (isset($row[$key]) && $row[$key] == $value) {
            $result[] = $row;
        }
    }
    return $result;
}

function getLastId($filename) {
    $data = readCSV($filename);
    if (empty($data)) return 0;
    $max = 0;
    foreach ($data as $row) {
        if (isset($row['id']) && (int)$row['id'] > $max) {
            $max = (int)$row['id'];
        }
    }
    return $max;
}

// ============================================
// FUNGSI SESSION & AUTH
// ============================================

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

function isUser() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'user';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

// ============================================
// FUNGSI FORMAT
// ============================================

function formatRupiah($angka) {
    if (empty($angka) || !is_numeric($angka)) return 'Rp 0';
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function getStatusBadge($status) {
    $statusMap = [
        'pending' => '🟡 Pending',
        'confirmed' => '✅ Confirmed',
        'selesai' => '⚪ Selesai',
        'dibatalkan' => '❌ Dibatalkan'
    ];
    return $statusMap[$status] ?? $status;
}

function getJamTersedia($lapangan_id, $tanggal) {
    $bookings = findWhere('booking.csv', 'lapangan_id', $lapangan_id);
    $jamTerpakai = [];
    foreach ($bookings as $b) {
        if ($b['tanggal'] == $tanggal && in_array($b['status'], ['pending', 'confirmed'])) {
            $jamTerpakai[] = $b['jam_mulai'];
        }
    }
    return $jamTerpakai;
}

function generateVA($user_id, $booking_id) {
    return '881' . str_pad($user_id, 3, '0', STR_PAD_LEFT) . str_pad($booking_id, 3, '0', STR_PAD_LEFT);
}

// ============================================
// FUNGSI STATISTIK
// ============================================

function getTotalLapangan() {
    return count(readCSV('lapangan.csv'));
}

function getTotalTersedia() {
    return count(array_filter(readCSV('lapangan.csv'), function($l) {
        return $l['status'] == 'tersedia';
    }));
}

function getTotalBooking() {
    return count(readCSV('booking.csv'));
}

function getTotalUser() {
    $users = readCSV('users.csv');
    return count(array_filter($users, function($u) {
        return $u['role'] == 'user';
    }));
}

function getBookingByStatus($status) {
    $bookings = readCSV('booking.csv');
    return count(array_filter($bookings, function($b) use ($status) {
        return $b['status'] == $status;
    }));
}
?>
<?php
// ============================================
// TAMBAHKAN FUNGSI UNTUK HAPUS GAMBAR
// ============================================

function deleteLapanganImage($gambar) {
    if (empty($gambar)) {
        return true;
    }
    
    $path = 'images/lapangan/' . $gambar;
    if (file_exists($path)) {
        return unlink($path);
    }
    return true;
}

function getLapanganImageUrl($gambar) {
    if (empty($gambar)) {
        return 'images/lapangan/default.jpg';
    }
    
    $path = 'images/lapangan/' . $gambar;
    if (file_exists($path)) {
        return $path;
    }
    return 'images/lapangan/default.jpg';
}
?>
<?php
// ============================================
// FUNGSI UPDATE STATUS BOOKING OTOMATIS
// ============================================

function updateExpiredBookings() {
    $bookings = readCSV('booking.csv');
    $updated = false;
    $today = date('Y-m-d');
    $now = date('H:i');
    
    foreach ($bookings as &$b) {
        // Booking yang sudah dikonfirmasi tapi waktunya habis -> jadi selesai
        if (in_array($b['status'], ['dikonfirmasi', 'dibayar'])) {
            if ($b['tanggal'] < $today) {
                $b['status'] = 'selesai';
                $updated = true;
            } elseif ($b['tanggal'] == $today && $b['jam_selesai'] < $now) {
                $b['status'] = 'selesai';
                $updated = true;
            }
        }
        
        // Booking pending yang sudah lewat 2 hari -> dibatalkan
        if ($b['status'] == 'pending') {
            $tanggal_booking = strtotime($b['tanggal']);
            $tanggal_sekarang = strtotime($today);
            $selisih_hari = floor(($tanggal_sekarang - $tanggal_booking) / 86400);
            
            if ($selisih_hari >= 2) {
                $b['status'] = 'dibatalkan';
                $updated = true;
            }
        }
    }
    
    if ($updated) {
        writeCSV('booking.csv', $bookings);
    }
    
    return $updated;
}

// ============================================
// FUNGSI CEK APAKAH BOOKING MASIH AKTIF
// ============================================

function isBookingActive($booking) {
    if ($booking['status'] != 'dikonfirmasi') {
        return false;
    }
    
    $today = date('Y-m-d');
    $now = date('H:i');
    
    if ($booking['tanggal'] > $today) {
        return true;
    } elseif ($booking['tanggal'] == $today && $booking['jam_selesai'] > $now) {
        return true;
    }
    
    return false;
    
}
?>