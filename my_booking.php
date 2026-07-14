<?php
session_start();
require_once 'includes/functions.php';

if (!isLoggedIn() || !isUser()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$allBookings = readCSV('booking.csv');
$myBookings = [];

foreach ($allBookings as $b) {
    if ($b['user_id'] == $user_id) {
        $lapangan = findOne('lapangan.csv', 'id', $b['lapangan_id']);
        $b['nama_lapangan'] = $lapangan['nama_lapangan'] ?? 'Lapangan';
        $myBookings[] = $b;
    }
}

usort($myBookings, function($a, $b) {
    return strtotime($b['tanggal']) - strtotime($a['tanggal']);
});
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Booking - PADEL Arena</title>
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
        
        .main { max-width: 900px; margin: 24px auto; padding: 0 24px; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .page-header h1 { font-size: 28px; font-weight: 800; color: #1E293B; }
        .page-header h1 i { color: #2563EB; margin-right: 12px; }
        
        .booking-card {
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid #E2E8F0;
            padding: 20px 24px;
            margin-bottom: 16px;
            transition: all 0.3s;
        }
        .booking-card:hover { border-color: #2563EB; }
        .booking-card .top { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; }
        .booking-card .top .info h3 { font-size: 18px; font-weight: 700; }
        .booking-card .top .info .meta { color: #64748B; font-size: 14px; }
        .booking-card .top .info .price { color: #2563EB; font-weight: 700; font-size: 18px; margin-top: 6px; }
        
        .badge {
            padding: 6px 16px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 700;
            display: inline-block;
        }
        .badge-pending { background: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; }
        .badge-dibayar { background: #DBEAFE; color: #1E40AF; border: 1px solid #93C5FD; }
        .badge-dikonfirmasi { background: #DCFCE7; color: #166534; border: 1px solid #86EFAC; }
        .badge-dibatalkan { background: #FEE2E2; color: #991B1B; border: 1px solid #FCA5A5; }
        
        .btn-bayar {
            background: #2563EB;
            color: #fff;
            padding: 8px 24px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn-bayar:hover { background: #1D4ED8; transform: translateY(-2px); box-shadow: 0 8px 25px rgba(37,99,235,0.3); }
        
        .empty-state { text-align: center; padding: 60px 20px; background: #FFFFFF; border-radius: 16px; border: 1px solid #E2E8F0; }
        .empty-state .icon { font-size: 56px; }
        .empty-state h3 { font-size: 20px; }
        .empty-state p { color: #94A3B8; }
        .empty-state .btn-cari { display: inline-block; margin-top: 12px; padding: 10px 32px; background: #2563EB; color: #fff; border-radius: 30px; text-decoration: none; font-weight: 700; }
        
        @media (max-width: 600px) {
            .booking-card .top { flex-direction: column; gap: 12px; }
            .page-header { flex-direction: column; align-items: flex-start; gap: 8px; }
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
            <a href="my_booking.php" style="color:#2563EB;font-weight:700;"><i class="fas fa-calendar-check"></i> My Booking</a>
            <span style="color:#64748B;font-size:14px;">👋 <?= $_SESSION['nama_lengkap'] ?? '' ?></span>
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
</nav>

<div class="main">
    <div class="page-header">
        <h1><i class="fas fa-calendar-check"></i> My Booking</h1>
        <span style="color:#64748B;font-size:14px;">Total: <?= count($myBookings) ?> booking</span>
    </div>

    <?php if (empty($myBookings)): ?>
        <div class="empty-state">
            <div class="icon">🎾</div>
            <h3>Belum ada booking</h3>
            <p>Yuk booking lapangan padel sekarang!</p>
            <a href="index.php" class="btn-cari"><i class="fas fa-search"></i> Cari Lapangan</a>
        </div>
    <?php else: ?>
        <?php foreach ($myBookings as $b): ?>
        <div class="booking-card">
            <div class="top">
                <div class="info">
                    <h3><?= htmlspecialchars($b['nama_lapangan']) ?></h3>
                    <div class="meta">
                        <i class="fas fa-calendar"></i> <?= $b['tanggal'] ?>
                        <span style="margin:0 8px;">|</span>
                        <i class="fas fa-clock"></i> <?= $b['jam_mulai'] ?> - <?= $b['jam_selesai'] ?>
                        <span style="margin:0 8px;">|</span>
                        <i class="fas fa-hourglass"></i> <?= $b['lama_jam'] ?> jam
                    </div>
                    <div class="price"><?= formatRupiah($b['total_harga']) ?></div>
                </div>
                <div style="text-align:right;">
                    <span class="badge badge-<?= $b['status'] ?>">
                        <?php 
                            $statusMap = [
                                'pending' => '🟡 Menunggu Bayar',
                                'dibayar' => '🔵 Menunggu Verifikasi',
                                'dikonfirmasi' => '✅ Dikonfirmasi',
                                'dibatalkan' => '❌ Dibatalkan'
                            ];
                            echo $statusMap[$b['status']] ?? $b['status'];
                        ?>
                    </span>
                    <?php if ($b['status'] == 'pending'): ?>
                        <div style="margin-top:8px;">
                            <a href="pembayaran.php?id=<?= $b['id'] ?>" class="btn-bayar">
                                <i class="fas fa-credit-card"></i> Bayar Sekarang
                            </a>
                        </div>
                    <?php elseif ($b['status'] == 'dibayar'): ?>
                        <p style="font-size:12px;color:#64748B;margin-top:4px;">⏳ Menunggu verifikasi admin</p>
                    <?php elseif ($b['status'] == 'dikonfirmasi'): ?>
                        <p style="font-size:12px;color:#166534;margin-top:4px;">✅ Booking sudah dikonfirmasi!</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php if (!empty($b['va_number'])): ?>
            <div style="margin-top:12px;padding-top:12px;border-top:1px solid #E2E8F0;font-size:13px;color:#64748B;">
                <i class="fas fa-credit-card"></i> VA: <span style="color:#2563EB;font-weight:700;font-family:monospace;"><?= $b['va_number'] ?></span>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<footer class="footer">
    <p>🎾 <span style="color:#2563EB;font-weight:700;">PADEL Arena</span> — Sistem Reservasi Lapangan Padel</p>
</footer>
</body>
</html>