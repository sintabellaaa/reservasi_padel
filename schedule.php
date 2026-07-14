<?php
session_start();
require_once 'includes/functions.php';

// CEK LOGIN ADMIN
$isAdmin = isset($_SESSION['user_id']) && $_SESSION['role'] == 'admin';

// ============================================
// PROSES KONFIRMASI SELESAI
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdmin) {
    // Konfirmasi Selesai Booking
    if (isset($_POST['konfirmasi_selesai'])) {
        $booking_id = $_POST['booking_id'] ?? 0;
        if ($booking_id) {
            $bookingList = readCSV('booking.csv');
            foreach ($bookingList as &$b) {
                if ($b['id'] == $booking_id) {
                    $b['status'] = 'selesai';
                    break;
                }
            }
            writeCSV('booking.csv', $bookingList);
            $message = '✅ Booking berhasil diselesaikan! Lapangan kembali tersedia.';
            $messageType = 'success';
        }
    }
    
    // Update Status Lapangan (Tersedia / Tidak Tersedia)
    if (isset($_POST['update_status_lapangan'])) {
        $lapangan_id = $_POST['lapangan_id'] ?? 0;
        $status_baru = $_POST['status_baru'] ?? 'tersedia';
        if ($lapangan_id) {
            $lapanganList = readCSV('lapangan.csv');
            foreach ($lapanganList as &$l) {
                if ($l['id'] == $lapangan_id) {
                    $l['status'] = $status_baru;
                    break;
                }
            }
            writeCSV('lapangan.csv', $lapanganList);
            $message = '✅ Status lapangan berhasil diupdate!';
            $messageType = 'success';
        }
    }
}

// ============================================
// PANGGIL FUNGSI DARI functions.php (BUKAN REDECLARE)
// ============================================
updateExpiredBookings();

// Ambil semua data
$lapanganList = readCSV('lapangan.csv');
$bookingList = readCSV('booking.csv');

// Siapkan data jadwal per lapangan
$scheduleData = [];
foreach ($lapanganList as $lapangan) {
    $lapanganId = $lapangan['id'];
    $scheduleData[$lapanganId] = [
        'id' => $lapanganId,
        'nama' => $lapangan['nama_lapangan'],
        'status' => $lapangan['status'],
        'bookings' => []
    ];
    
    foreach ($bookingList as $booking) {
        if ($booking['lapangan_id'] == $lapanganId) {
            if (in_array($booking['status'], ['pending', 'dibayar', 'dikonfirmasi'])) {
                $user = findOne('users.csv', 'id', $booking['user_id']);
                $scheduleData[$lapanganId]['bookings'][] = [
                    'id' => $booking['id'],
                    'tanggal' => $booking['tanggal'] ?? '-',
                    'jam_mulai' => $booking['jam_mulai'] ?? '',
                    'jam_selesai' => $booking['jam_selesai'] ?? '',
                    'jam' => ($booking['jam_mulai'] ?? '') . '-' . ($booking['jam_selesai'] ?? ''),
                    'user' => $user['nama_lengkap'] ?? 'User',
                    'status' => $booking['status'],
                    'harga' => $booking['total_harga'] ?? 0
                ];
            }
        }
    }
}

// Semua booking untuk daftar
$allBookings = [];
foreach ($bookingList as $b) {
    if (in_array($b['status'], ['pending', 'dibayar', 'dikonfirmasi', 'selesai'])) {
        $lapangan = findOne('lapangan.csv', 'id', $b['lapangan_id']);
        $user = findOne('users.csv', 'id', $b['user_id']);
        $allBookings[] = [
            'id' => $b['id'],
            'lapangan' => $lapangan['nama_lapangan'] ?? 'Lapangan',
            'user' => $user['nama_lengkap'] ?? 'User',
            'tanggal' => $b['tanggal'] ?? '-',
            'jam_mulai' => $b['jam_mulai'] ?? '',
            'jam_selesai' => $b['jam_selesai'] ?? '',
            'jam' => ($b['jam_mulai'] ?? '') . '-' . ($b['jam_selesai'] ?? ''),
            'harga' => $b['total_harga'] ?? 0,
            'status' => $b['status']
        ];
    }
}

// Urutkan berdasarkan tanggal
usort($allBookings, function($a, $b) {
    return strtotime($a['tanggal']) - strtotime($b['tanggal']);
});

// Status map
$statusMap = [
    'pending' => '🟡 Menunggu Bayar',
    'dibayar' => '🔵 Menunggu Verifikasi',
    'dikonfirmasi' => '✅ Booking Aktif',
    'dibatalkan' => '❌ Dibatalkan',
    'selesai' => '⚪ Selesai'
];

// Badge class
$statusClass = [
    'pending' => 'badge-pending',
    'dibayar' => 'badge-dibayar',
    'dikonfirmasi' => 'badge-dikonfirmasi',
    'dibatalkan' => 'badge-dibatalkan',
    'selesai' => 'badge-selesai'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule - PADEL Arena</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #F0F4FF;
            color: #1E293B;
        }
        
        .navbar {
            background: #FFFFFF;
            border-bottom: 1px solid #E2E8F0;
            padding: 14px 0;
            position: sticky;
            top: 0;
            z-index: 100;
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
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .navbar .logo i { font-size: 28px; }
        .navbar .logo span { color: #1E293B; font-weight: 300; }
        .navbar .nav-links { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .navbar .nav-links a {
            color: #64748B;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            padding: 8px 16px;
            border-radius: 10px;
            transition: all 0.3s;
        }
        .navbar .nav-links a:hover { background: #EFF6FF; color: #2563EB; }
        .navbar .nav-links a.active { color: #2563EB; background: #EFF6FF; }
        .btn-logout {
            background: #FEF2F2;
            color: #EF4444;
            padding: 8px 20px;
            border-radius: 10px;
            border: 1px solid #FECACA;
            font-weight: 600;
            font-size: 13px;
            text-decoration: none;
            transition: all 0.3s;
        }
        .btn-logout:hover { background: #FEE2E2; }
        .btn-login {
            background: #2563EB;
            color: #FFFFFF !important;
            padding: 8px 24px !important;
            border-radius: 30px !important;
        }
        .btn-login:hover { background: #1D4ED8 !important; }
        .btn-outline {
            border: 2px solid #2563EB;
            color: #2563EB !important;
            padding: 6px 22px !important;
            border-radius: 30px !important;
        }
        .btn-outline:hover { background: #2563EB; color: #FFFFFF !important; }
        
        .main {
            max-width: 1200px;
            margin: 24px auto;
            padding: 0 24px;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 24px;
        }
        .page-header h1 {
            font-size: 28px;
            font-weight: 800;
            color: #1E293B;
        }
        .page-header h1 i { color: #2563EB; margin-right: 12px; }
        
        .card {
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid #E2E8F0;
            overflow: hidden;
            margin-bottom: 24px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        }
        .card .card-header {
            padding: 16px 20px;
            background: #F8FAFC;
            border-bottom: 1px solid #E2E8F0;
            font-weight: 700;
            font-size: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .card .card-header i { color: #2563EB; margin-right: 8px; }
        .card .card-body { padding: 16px 20px; }
        
        .schedule-item {
            border-bottom: 1px solid #E2E8F0;
            padding: 14px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .schedule-item:last-child { border-bottom: none; }
        .schedule-item .lapangan { font-weight: 700; font-size: 15px; }
        .schedule-item .detail { font-size: 13px; color: #64748B; }
        .schedule-item .detail i { margin-right: 4px; }
        .schedule-item .actions {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .badge {
            font-size: 11px;
            font-weight: 700;
            padding: 4px 14px;
            border-radius: 30px;
            display: inline-block;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .badge-pending { background: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; }
        .badge-dibayar { background: #DBEAFE; color: #1E40AF; border: 1px solid #93C5FD; }
        .badge-dikonfirmasi { background: #DCFCE7; color: #166534; border: 1px solid #86EFAC; }
        .badge-dibatalkan { background: #FEE2E2; color: #991B1B; border: 1px solid #FCA5A5; }
        .badge-selesai { background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1; }
        .badge-tersedia { background: #DCFCE7; color: #166534; border: 1px solid #86EFAC; }
        .badge-tidak { background: #FEE2E2; color: #991B1B; border: 1px solid #FCA5A5; }
        
        .booking-chip {
            background: #DBEAFE;
            padding: 6px 14px;
            border-radius: 8px;
            display: inline-block;
            margin: 4px 4px 0 0;
            font-size: 13px;
        }
        .booking-chip .jam { color: #64748B; }
        .booking-chip .user { font-weight: 600; }
        .booking-chip.pending { background: #FEF3C7; }
        .booking-chip.dibayar { background: #DBEAFE; }
        .booking-chip.dikonfirmasi { background: #DCFCE7; }
        
        .empty-text { color: #94A3B8; text-align: center; padding: 20px; }
        
        .btn-selesai {
            background: #8B5CF6;
            color: #fff;
            padding: 5px 14px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            font-size: 11px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .btn-selesai:hover {
            background: #7C3AED;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(139,92,246,0.3);
        }
        
        .btn-status {
            padding: 5px 14px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            font-size: 11px;
            transition: all 0.3s;
        }
        .btn-status-tersedia {
            background: #22C55E;
            color: #fff;
        }
        .btn-status-tersedia:hover {
            background: #16A34A;
            transform: translateY(-2px);
        }
        .btn-status-tidak {
            background: #EF4444;
            color: #fff;
        }
        .btn-status-tidak:hover {
            background: #DC2626;
            transform: translateY(-2px);
        }
        
        .alert {
            padding: 12px 18px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-weight: 600;
        }
        .alert-success {
            background: #DCFCE7;
            border: 1px solid #86EFAC;
            color: #166534;
        }
        .alert-error {
            background: #FEF2F2;
            border: 1px solid #FCA5A5;
            color: #991B1B;
        }
        
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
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
        .footer .brand { color: #2563EB; font-weight: 700; }
        
        .admin-badge {
            background: #2563EB;
            color: #fff;
            font-size: 9px;
            padding: 2px 10px;
            border-radius: 30px;
            margin-left: 6px;
        }
        
        @media (max-width: 768px) {
            .grid-2 { grid-template-columns: 1fr; }
            .page-header { flex-direction: column; align-items: flex-start; }
            .schedule-item { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="container">
        <a href="index.php" class="logo"><i class="fas fa-table-tennis"></i> PADEL<span>Arena</span></a>
        <div class="nav-links">
            <a href="index.php"><i class="fas fa-home"></i> Home</a>
            <a href="schedule.php" class="active"><i class="fas fa-calendar-alt"></i> Schedule</a>
            <?php if (isLoggedIn()): ?>
                <?php if (isAdmin()): ?>
                    <a href="dashboard_admin.php"><i class="fas fa-user-cog"></i> Admin</a>
                <?php else: ?>
                    <a href="dashboard_user.php"><i class="fas fa-th-large"></i> Dashboard</a>
                    <a href="my_booking.php"><i class="fas fa-calendar-check"></i> Booking</a>
                <?php endif; ?>
                <span style="color:#64748B;font-size:14px;">👋 <?= $_SESSION['nama_lengkap'] ?? '' ?></span>
                <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
            <?php else: ?>
                <a href="login.php" class="btn-login"><i class="fas fa-sign-in-alt"></i> Login</a>
                <a href="register.php" class="btn-outline"><i class="fas fa-user-plus"></i> Daftar</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- MAIN CONTENT -->
<div class="main">

    <div class="page-header">
        <h1><i class="fas fa-calendar-alt"></i> Manajemen Booking</h1>
        <span style="color:#64748B;font-size:14px;"><?= date('d F Y') ?></span>
    </div>

    <!-- ALERT -->
    <?php if (isset($message)): ?>
        <div class="alert alert-<?= $messageType ?>">
            <?= $message ?>
        </div>
    <?php endif; ?>

    <!-- ============================================ -->
    <!-- DAFTAR LAPANGAN & BOOKING                    -->
    <!-- ============================================ -->
    <div class="grid-2">
        <?php foreach ($scheduleData as $id => $data): ?>
        <div class="card">
            <div class="card-header">
                <div>
                    <i class="fas fa-table-tennis"></i> <?= htmlspecialchars($data['nama']) ?>
                    <span class="badge <?= $data['status'] == 'tersedia' ? 'badge-tersedia' : 'badge-tidak' ?>">
                        <?= $data['status'] == 'tersedia' ? '✅ Tersedia' : '❌ Tidak Tersedia' ?>
                    </span>
                </div>
                <?php if ($isAdmin): ?>
                <div style="display:flex;gap:4px;">
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="update_status_lapangan" value="1">
                        <input type="hidden" name="lapangan_id" value="<?= $data['id'] ?>">
                        <input type="hidden" name="status_baru" value="tersedia">
                        <button type="submit" class="btn-status btn-status-tersedia" title="Set Tersedia">
                            <i class="fas fa-check-circle"></i> Tersedia
                        </button>
                    </form>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="update_status_lapangan" value="1">
                        <input type="hidden" name="lapangan_id" value="<?= $data['id'] ?>">
                        <input type="hidden" name="status_baru" value="tidak_tersedia">
                        <button type="submit" class="btn-status btn-status-tidak" title="Set Tidak Tersedia">
                            <i class="fas fa-times-circle"></i> Tidak
                        </button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (empty($data['bookings'])): ?>
                    <div class="empty-text">Belum ada booking</div>
                <?php else: ?>
                    <?php foreach ($data['bookings'] as $b): ?>
                    <div class="schedule-item">
                        <div>
                            <span class="booking-chip <?= $b['status'] ?>">
                                <span class="jam"><?= $b['jam'] ?></span>
                                <span class="user"><?= htmlspecialchars($b['user']) ?></span>
                                <span style="font-size:11px;color:#64748B;"><?= $b['tanggal'] ?></span>
                            </span>
                            <span class="badge <?= $statusClass[$b['status']] ?? '' ?>">
                                <?= $statusMap[$b['status']] ?? $b['status'] ?>
                            </span>
                        </div>
                        <div class="actions">
                            <?php if ($isAdmin && $b['status'] == 'dikonfirmasi'): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="konfirmasi_selesai" value="1">
                                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                    <button type="submit" class="btn-selesai" onclick="return confirm('Yakin booking ini sudah selesai? Lapangan akan kembali tersedia.')">
                                        <i class="fas fa-check-circle"></i> Selesai
                                    </button>
                                </form>
                            <?php endif; ?>
                            <?php if ($b['status'] == 'selesai'): ?>
                                <span style="font-size:10px;color:#475569;">✅ Selesai</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- ============================================ -->
    <!-- SEMUA BOOKING - LENGKAP                     -->
    <!-- ============================================ -->
    <div class="card">
        <div class="card-header">
            <div>
                <i class="fas fa-list"></i> Semua Booking
                <?php if ($isAdmin): ?>
                    <span class="admin-badge">🔧 Admin - Kelola Booking</span>
                <?php endif; ?>
            </div>
            <span style="font-size:12px;color:#94A3B8;">Total: <?= count($allBookings) ?> booking</span>
        </div>
        <div class="card-body">
            <?php if (empty($allBookings)): ?>
                <div class="empty-text">Belum ada booking</div>
            <?php else: ?>
                <?php foreach ($allBookings as $b): ?>
                <div class="schedule-item">
                    <div>
                        <div class="lapangan"><?= htmlspecialchars($b['lapangan']) ?></div>
                        <div class="detail">
                            <i class="fas fa-user"></i> <?= htmlspecialchars($b['user']) ?>
                            <span style="margin:0 6px;">|</span>
                            <i class="fas fa-calendar"></i> <?= $b['tanggal'] ?>
                            <span style="margin:0 6px;">|</span>
                            <i class="fas fa-clock"></i> <?= $b['jam'] ?>
                            <span style="margin:0 6px;">|</span>
                            <i class="fas fa-money-bill"></i> <?= formatRupiah($b['harga']) ?>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <span class="badge <?= $statusClass[$b['status']] ?? '' ?>">
                            <?= $statusMap[$b['status']] ?? $b['status'] ?>
                        </span>
                        <?php if ($isAdmin && $b['status'] == 'dikonfirmasi'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="konfirmasi_selesai" value="1">
                                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                <button type="submit" class="btn-selesai" onclick="return confirm('Yakin booking ini sudah selesai? Lapangan akan kembali tersedia.')">
                                    <i class="fas fa-check-circle"></i> Selesai
                                </button>
                            </form>
                        <?php endif; ?>
                        <?php if ($b['status'] == 'selesai'): ?>
                            <span style="font-size:10px;color:#475569;">✅ Sudah Selesai</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- FOOTER -->
<footer class="footer">
    <p>🎾 <span class="brand">PADEL Arena</span> — Sistem Reservasi Lapangan Padel UMSIDA</p>
    <p style="font-size:12px;color:#94A3B8;margin-top:4px;">Manajemen booking semua lapangan</p>
</footer>

</body>
</html>