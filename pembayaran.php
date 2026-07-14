<?php
session_start();
require_once 'includes/functions.php';

if (!isLoggedIn() || !isUser()) {
    redirect('login.php');
}

$booking_id = $_GET['id'] ?? 0;

// AMBIL DATA BOOKING
$allBookings = readCSV('booking.csv');
$booking = null;
foreach ($allBookings as $b) {
    if ($b['id'] == $booking_id && $b['user_id'] == $_SESSION['user_id']) {
        $booking = $b;
        break;
    }
}

if (!$booking) {
    redirect('my_booking.php');
}

// AMBIL DATA LAPANGAN
$lapangan = findOne('lapangan.csv', 'id', $booking['lapangan_id']);
$user = findOne('users.csv', 'id', $_SESSION['user_id']);

// CEK APAKAH SUDAH ADA PEMBAYARAN
$payments = readCSV('pembayaran.csv');
$existingPayment = null;
foreach ($payments as $p) {
    if ($p['booking_id'] == $booking_id) {
        $existingPayment = $p;
        break;
    }
}

$message = '';
$messageType = '';

// PROSES UPLOAD BUKTI PEMBAYARAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['bukti'])) {
    $file = $_FILES['bukti'];
    
    $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
    $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9.]/', '_', $file['name']);
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    if (!in_array($ext, $allowed)) {
        $message = '❌ Format file tidak didukung. Gunakan JPG, PNG, atau PDF.';
        $messageType = 'error';
    } elseif ($file['size'] > 2000000) {
        $message = '❌ Ukuran file terlalu besar. Maksimal 2MB.';
        $messageType = 'error';
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $message = '❌ Gagal upload file.';
        $messageType = 'error';
    } else {
        $upload_dir = 'uploads/bukti/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
            // UPDATE STATUS BOOKING JADI 'dibayar'
            $allBookings = readCSV('booking.csv');
            foreach ($allBookings as &$b) {
                if ($b['id'] == $booking_id) {
                    $b['status'] = 'dibayar'; // sudah bayar, menunggu konfirmasi admin
                    break;
                }
            }
            writeCSV('booking.csv', $allBookings);
            
            // SIMPAN DATA PEMBAYARAN
            $payments = readCSV('pembayaran.csv');
            $newId = getLastId('pembayaran.csv') + 1;
            $payments[] = [
                'id' => $newId,
                'booking_id' => $booking_id,
                'user_id' => $_SESSION['user_id'],
                'jumlah' => $booking['total_harga'],
                'bukti_transfer' => $filename,
                'tanggal_pembayaran' => date('Y-m-d H:i:s'),
                'status' => 'menunggu_verifikasi', // menunggu admin verifikasi
                'catatan_admin' => ''
            ];
            writeCSV('pembayaran.csv', $payments);
            
            $message = '✅ Bukti pembayaran berhasil diupload! Menunggu verifikasi admin.';
            $messageType = 'success';
            
            // Refresh data
            $booking['status'] = 'dibayar';
            $existingPayment = end($payments);
            
        } else {
            $message = '❌ Gagal mengupload file.';
            $messageType = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - PADEL Arena</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #F0F4FF; color: #1E293B; }
        
        .navbar {
            background: #FFFFFF;
            border-bottom: 1px solid #E2E8F0;
            padding: 14px 0;
        }
        .navbar .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .navbar .logo {
            font-size: 24px;
            font-weight: 900;
            color: #2563EB;
            text-decoration: none;
        }
        .navbar .logo span { color: #1E293B; font-weight: 300; }
        .navbar .nav-links a {
            color: #64748B;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            padding: 8px 16px;
            border-radius: 10px;
        }
        .navbar .nav-links a:hover { background: #EFF6FF; color: #2563EB; }
        .btn-logout {
            background: #FEF2F2;
            color: #EF4444;
            padding: 8px 20px;
            border-radius: 10px;
            border: 1px solid #FECACA;
            font-weight: 600;
            font-size: 13px;
            text-decoration: none;
        }
        .btn-logout:hover { background: #FEE2E2; }
        
        .main { max-width: 700px; margin: 30px auto; padding: 0 24px; }
        .back-link { color: #2563EB; text-decoration: none; font-weight: 600; display: inline-block; margin-bottom: 20px; }
        .back-link:hover { text-decoration: underline; }
        
        .payment-card {
            background: #FFFFFF;
            border-radius: 20px;
            border: 1px solid #E2E8F0;
            padding: 32px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        }
        .payment-card .title { font-size: 24px; font-weight: 800; color: #1E293B; margin-bottom: 8px; }
        .payment-card .title i { color: #2563EB; margin-right: 10px; }
        .payment-card .subtitle { color: #64748B; font-size: 14px; margin-bottom: 24px; }
        
        .detail-box {
            background: #F8FAFC;
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 20px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px 20px;
        }
        .detail-box .label { color: #94A3B8; font-size: 12px; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px; }
        .detail-box .value { font-weight: 700; font-size: 15px; }
        .detail-box .value.price { color: #2563EB; font-size: 20px; }
        
        .va-box {
            background: linear-gradient(135deg, #EFF6FF, #DBEAFE);
            border: 2px dashed #2563EB;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            margin-bottom: 20px;
        }
        .va-box .va-number {
            font-size: 32px;
            font-weight: 900;
            color: #2563EB;
            font-family: 'Courier New', monospace;
            letter-spacing: 4px;
        }
        
        .badge-status {
            padding: 6px 18px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 700;
            display: inline-block;
        }
        .badge-pending { background: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; }
        .badge-dibayar { background: #DBEAFE; color: #1E40AF; border: 1px solid #93C5FD; }
        .badge-menunggu_verifikasi { background: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; }
        .badge-dikonfirmasi { background: #DCFCE7; color: #166534; border: 1px solid #86EFAC; }
        .badge-ditolak { background: #FEE2E2; color: #991B1B; border: 1px solid #FCA5A5; }
        
        .btn-upload {
            padding: 12px 32px;
            background: #2563EB;
            color: #FFFFFF;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
        }
        .btn-upload:hover { background: #1D4ED8; transform: translateY(-2px); box-shadow: 0 8px 25px rgba(37,99,235,0.3); }
        
        .alert-success { background: #DCFCE7; border: 1px solid #86EFAC; color: #166534; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; }
        .alert-error { background: #FEF2F2; border: 1px solid #FCA5A5; color: #991B1B; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; }
        .alert-info { background: #DBEAFE; border: 1px solid #93C5FD; color: #1E40AF; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; }
        
        @media (max-width: 600px) {
            .detail-box { grid-template-columns: 1fr; }
            .payment-card { padding: 20px; }
            .va-box .va-number { font-size: 24px; }
        }
        
        .footer {
            background: #FFFFFF;
            border-top: 1px solid #E2E8F0;
            padding: 20px 0;
            margin-top: 40px;
            text-align: center;
            color: #64748B;
            font-size: 13px;
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="container">
        <a href="index.php" class="logo">🎾 PADEL<span>Arena</span></a>
        <div class="nav-links">
            <a href="dashboard_user.php"><i class="fas fa-th-large"></i> Dashboard</a>
            <a href="my_booking.php"><i class="fas fa-calendar-check"></i> My Booking</a>
            <span style="color:#64748B;font-size:14px;">👋 <?= $_SESSION['nama_lengkap'] ?? '' ?></span>
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
</nav>

<div class="main">
    <a href="my_booking.php" class="back-link"><i class="fas fa-arrow-left"></i> Kembali ke Booking Saya</a>

    <div class="payment-card">
        <div class="title"><i class="fas fa-credit-card"></i> Pembayaran</div>
        <p class="subtitle">Lakukan pembayaran untuk konfirmasi booking Anda</p>

        <?php if ($message): ?>
            <div class="<?= $messageType == 'success' ? 'alert-success' : 'alert-error' ?>"><?= $message ?></div>
        <?php endif; ?>

        <!-- DETAIL BOOKING -->
        <div class="detail-box">
            <div>
                <div class="label">Lapangan</div>
                <div class="value"><?= htmlspecialchars($lapangan['nama_lapangan'] ?? 'Lapangan') ?></div>
            </div>
            <div>
                <div class="label">Tanggal</div>
                <div class="value"><?= $booking['tanggal'] ?></div>
            </div>
            <div>
                <div class="label">Jam</div>
                <div class="value"><?= $booking['jam_mulai'] ?> - <?= $booking['jam_selesai'] ?></div>
            </div>
            <div>
                <div class="label">Durasi</div>
                <div class="value"><?= $booking['lama_jam'] ?> jam</div>
            </div>
            <div style="grid-column: span 2;">
                <div class="label">Total Tagihan</div>
                <div class="value price"><?= formatRupiah($booking['total_harga']) ?></div>
            </div>
        </div>

        <!-- STATUS -->
        <div style="margin-bottom:16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
            <span style="font-weight:600;">Status:</span>
            <span class="badge-status badge-<?= $booking['status'] ?>">
                <?php 
                    $statusMap = [
                        'pending' => '🟡 Menunggu Bayar',
                        'dibayar' => '🔵 Menunggu Verifikasi Admin',
                        'dikonfirmasi' => '✅ Booking Dikonfirmasi',
                        'dibatalkan' => '❌ Dibatalkan'
                    ];
                    echo $statusMap[$booking['status']] ?? $booking['status'];
                ?>
            </span>
        </div>

        <!-- VA NUMBER -->
        <?php if (!empty($booking['va_number'])): ?>
        <div class="va-box">
            <div style="font-size:12px;color:#64748B;font-weight:600;">Virtual Account</div>
            <div class="va-number"><?= $booking['va_number'] ?></div>
        </div>
        <?php endif; ?>

        <!-- INFORMASI PEMBAYARAN -->
        <?php if ($booking['status'] == 'pending'): ?>
        <div class="alert-info">
            <i class="fas fa-info-circle"></i> 
            <strong>Cara Pembayaran:</strong>
            <ol style="margin-top:6px;padding-left:20px;font-size:14px;color:#1E3A5F;">
                <li>Transfer ke Virtual Account di atas</li>
                <li>Nominal: <strong><?= formatRupiah($booking['total_harga']) ?></strong></li>
                <li>Upload bukti transfer di bawah</li>
            </ol>
        </div>

        <!-- FORM UPLOAD BUKTI -->
        <form method="POST" enctype="multipart/form-data">
            <div style="margin-bottom:14px;">
                <label style="display:block;font-weight:600;font-size:14px;color:#334155;margin-bottom:4px;">
                    <i class="fas fa-file-upload"></i> Upload Bukti Transfer
                </label>
                <input type="file" name="bukti" accept="image/*,.pdf" required
                       style="width:100%;padding:12px;border:2px dashed #E2E8F0;border-radius:12px;background:#F8FAFC;cursor:pointer;">
                <div style="font-size:12px;color:#94A3B8;margin-top:4px;">📎 Format: JPG, PNG, PDF | Max 2MB</div>
            </div>
            <button type="submit" class="btn-upload">
                <i class="fas fa-upload"></i> Kirim Bukti Pembayaran
            </button>
        </form>
        <?php elseif ($booking['status'] == 'dibayar'): ?>
            <div style="text-align:center;padding:30px;background:#F8FAFC;border-radius:12px;">
                <p style="font-size:48px;margin-bottom:8px;">⏳</p>
                <p style="font-weight:700;font-size:18px;color:#1E293B;">Menunggu Verifikasi Admin</p>
                <p style="font-size:14px;color:#64748B;">Admin akan memverifikasi pembayaran Anda</p>
            </div>
        <?php elseif ($booking['status'] == 'dikonfirmasi'): ?>
            <div style="text-align:center;padding:30px;background:#DCFCE7;border-radius:12px;border:1px solid #86EFAC;">
                <p style="font-size:48px;margin-bottom:8px;">✅</p>
                <p style="font-weight:700;font-size:20px;color:#166534;">Pembayaran Dikonfirmasi!</p>
                <p style="font-size:14px;color:#166534;">Booking Anda sudah aktif</p>
                <a href="my_booking.php" style="display:inline-block;margin-top:12px;padding:10px 32px;background:#22C55E;color:#fff;border-radius:12px;text-decoration:none;font-weight:700;">
                    <i class="fas fa-arrow-right"></i> Lihat Booking Saya
                </a>
            </div>
        <?php elseif ($booking['status'] == 'dibatalkan'): ?>
            <div style="text-align:center;padding:30px;background:#FEE2E2;border-radius:12px;border:1px solid #FCA5A5;">
                <p style="font-size:48px;margin-bottom:8px;">❌</p>
                <p style="font-weight:700;font-size:20px;color:#991B1B;">Booking Dibatalkan</p>
                <p style="font-size:14px;color:#991B1B;">Silakan booking ulang</p>
                <a href="index.php" style="display:inline-block;margin-top:12px;padding:10px 32px;background:#2563EB;color:#fff;border-radius:12px;text-decoration:none;font-weight:700;">
                    <i class="fas fa-search"></i> Cari Lapangan
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<footer class="footer">
    <p>🎾 <span style="color:#2563EB;font-weight:700;">PADEL Arena</span> — Sistem Reservasi Lapangan Padel</p>
</footer>
</body>
</html>