<?php
session_start();
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit();
}

// Ambil semua data
$users = readCSV('users.csv');
$lapanganList = readCSV('lapangan.csv');
$bookingList = readCSV('booking.csv');
$payments = readCSV('pembayaran.csv');

// Pastikan data tidak null
if (!is_array($users)) $users = [];
if (!is_array($lapanganList)) $lapanganList = [];
if (!is_array($bookingList)) $bookingList = [];
if (!is_array($payments)) $payments = [];

// Hitung statistik
$totalUser = 0;
foreach ($users as $u) {
    if (isset($u['role']) && $u['role'] == 'user') $totalUser++;
}

$totalLapangan = count($lapanganList);
$totalBooking = count($bookingList);

$pendingVerifikasi = [];
foreach ($payments as $p) {
    if (isset($p['status']) && $p['status'] == 'menunggu_verifikasi') {
        $pendingVerifikasi[] = $p;
    }
}

$pendingBooking = [];
$dibayarBooking = [];
$confirmedBooking = [];
$selesaiBooking = [];

foreach ($bookingList as $b) {
    $status = isset($b['status']) ? $b['status'] : '';
    if ($status == 'pending') $pendingBooking[] = $b;
    elseif ($status == 'dibayar') $dibayarBooking[] = $b;
    elseif ($status == 'dikonfirmasi') $confirmedBooking[] = $b;
    elseif ($status == 'selesai') $selesaiBooking[] = $b;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - PADEL Arena</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #F0F4FF;
            color: #1E293B;
            display: flex;
            min-height: 100vh;
        }

        /* ===== SIDEBAR ===== */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            height: 100vh;
            background: #FFFFFF;
            border-right: 1px solid #E2E8F0;
            padding: 20px;
            overflow-y: auto;
            z-index: 1000;
        }
        .sidebar .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 20px;
            border-bottom: 1px solid #E2E8F0;
            margin-bottom: 16px;
        }
        .sidebar .logo .icon {
            width: 40px;
            height: 40px;
            background: #2563EB;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 18px;
        }
        .sidebar .logo h1 {
            font-size: 20px;
            font-weight: 800;
            color: #2563EB;
        }
        .sidebar .logo h1 span { color: #64748B; font-weight: 300; }
        .sidebar .logo .badge {
            font-size: 9px;
            background: #DBEAFE;
            color: #2563EB;
            padding: 2px 8px;
            border-radius: 20px;
            font-weight: 700;
        }

        .sidebar .menu-label {
            font-size: 10px;
            text-transform: uppercase;
            color: #94A3B8;
            font-weight: 700;
            padding: 8px 12px;
            margin-top: 8px;
            letter-spacing: 0.5px;
        }

        .sidebar .menu-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            border-radius: 10px;
            color: #64748B;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s;
            margin-bottom: 2px;
        }
        .sidebar .menu-item:hover {
            background: #EFF6FF;
            color: #2563EB;
        }
        .sidebar .menu-item.active {
            background: #2563EB;
            color: #FFFFFF;
        }
        .sidebar .menu-item i { width: 18px; font-size: 14px; }
        .sidebar .menu-item .count {
            margin-left: auto;
            background: rgba(255,255,255,0.2);
            padding: 1px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
        }
        .sidebar .menu-item .count.warning {
            background: #FEF3C7;
            color: #92400E;
        }
        .sidebar .menu-item.active .count.warning {
            background: rgba(255,255,255,0.3);
            color: #fff;
        }

        .sidebar .sidebar-footer {
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid #E2E8F0;
        }
        .sidebar .sidebar-footer .user-card {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            border-radius: 10px;
            background: #F8FAFC;
        }
        .sidebar .sidebar-footer .user-card .avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #2563EB;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
        }
        .sidebar .sidebar-footer .user-card .info .name { font-weight: 700; font-size: 13px; }
        .sidebar .sidebar-footer .user-card .info .role { font-size: 11px; color: #64748B; }

        /* ===== MAIN ===== */
        .main-content {
            margin-left: 250px;
            flex: 1;
            padding: 20px 28px;
            min-height: 100vh;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 16px;
            border-bottom: 1px solid #E2E8F0;
            flex-wrap: wrap;
            gap: 10px;
        }
        .topbar .greeting h2 { font-size: 22px; font-weight: 800; }
        .topbar .greeting p { font-size: 13px; color: #64748B; }
        .topbar .actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .topbar .actions .btn-primary {
            background: #2563EB;
            color: #fff;
            padding: 8px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 700;
            font-size: 13px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .topbar .actions .btn-primary:hover {
            background: #1D4ED8;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(37,99,235,0.25);
        }

        /* ===== STATISTIK ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-top: 20px;
        }
        .stat-card {
            background: #FFFFFF;
            border-radius: 12px;
            padding: 16px 20px;
            border: 1px solid #E2E8F0;
            transition: all 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-4px);
            border-color: #2563EB;
            box-shadow: 0 8px 25px rgba(0,0,0,0.05);
        }
        .stat-card .stat-number { font-size: 28px; font-weight: 900; }
        .stat-card .stat-label { font-size: 13px; color: #64748B; font-weight: 500; }
        .stat-card .stat-icon { float: right; font-size: 24px; opacity: 0.15; }
        .stat-card.primary .stat-number { color: #2563EB; }
        .stat-card.success .stat-number { color: #22C55E; }
        .stat-card.warning .stat-number { color: #F59E0B; }
        .stat-card.danger .stat-number { color: #EF4444; }

        /* ===== CONTENT CARDS ===== */
        .content-card {
            background: #FFFFFF;
            border-radius: 12px;
            border: 1px solid #E2E8F0;
            overflow: hidden;
            margin-top: 20px;
        }
        .content-card .card-header {
            padding: 14px 20px;
            border-bottom: 1px solid #E2E8F0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .content-card .card-header h3 {
            font-size: 15px;
            font-weight: 700;
        }
        .content-card .card-header h3 i { color: #2563EB; margin-right: 8px; }
        .content-card .card-header .badge-count {
            background: #DBEAFE;
            color: #2563EB;
            padding: 2px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }
        .content-card .card-header .badge-count.warning {
            background: #FEF3C7;
            color: #92400E;
        }
        .content-card .card-body { padding: 16px 20px; }

        .badge-status {
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        .badge-pending { background: #FEF3C7; color: #92400E; }
        .badge-dibayar { background: #DBEAFE; color: #1E40AF; }
        .badge-dikonfirmasi { background: #DCFCE7; color: #166534; }
        .badge-dibatalkan { background: #FEE2E2; color: #991B1B; }
        .badge-selesai { background: #F1F5F9; color: #475569; }

        .list-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #E2E8F0;
            flex-wrap: wrap;
            gap: 8px;
        }
        .list-item:last-child { border-bottom: none; }
        .list-item .item-info .name { font-weight: 600; font-size: 14px; }
        .list-item .item-info .detail { font-size: 12px; color: #64748B; }
        .list-item .item-info .price { font-weight: 700; color: #2563EB; }

        .btn-verifikasi {
            background: #22C55E;
            color: #fff;
            padding: 5px 16px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s;
        }
        .btn-verifikasi:hover { background: #16A34A; }
        .btn-tolak {
            background: #EF4444;
            color: #fff;
            padding: 5px 16px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s;
        }
        .btn-tolak:hover { background: #DC2626; }

        .empty-state { text-align: center; padding: 20px; color: #94A3B8; }
        .empty-state .icon { font-size: 32px; margin-bottom: 6px; }

        .footer {
            text-align: center;
            padding: 16px 0;
            margin-top: 24px;
            color: #94A3B8;
            font-size: 12px;
            border-top: 1px solid #E2E8F0;
        }
        .footer .brand { color: #2563EB; font-weight: 700; }

        /* TABEL */
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { text-align: left; padding: 8px 10px; background: #F8FAFC; font-weight: 700; color: #64748B; border-bottom: 2px solid #E2E8F0; }
        td { padding: 8px 10px; border-bottom: 1px solid #E2E8F0; }
        tr:hover { background: #F8FAFC; }
        .btn-aksi {
            color: #2563EB;
            text-decoration: none;
            font-weight: 600;
            margin-right: 8px;
            font-size: 12px;
        }
        .btn-aksi.danger { color: #EF4444; }
        .btn-aksi:hover { text-decoration: underline; }

        @media (max-width: 768px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; padding: 16px; }
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .topbar { flex-direction: column; align-items: flex-start; }
        }
        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<!-- ===== SIDEBAR ===== -->
<aside class="sidebar">
    <div class="logo">
        <div class="icon"><i class="fas fa-table-tennis"></i></div>
        <div>
            <h1>PADEL<span>Arena</span></h1>
            <span class="badge">Admin</span>
        </div>
    </div>

    <div class="menu-label">Main Menu</div>
    <a href="dashboard_admin.php" class="menu-item active">
        <i class="fas fa-th-large"></i> Dashboard
        <span class="count"><?= $totalBooking ?></span>
    </a>
    <a href="index.php" class="menu-item">
        <i class="fas fa-home"></i> Home
    </a>
    <a href="tambah_lapangan.php" class="menu-item">
        <i class="fas fa-plus-circle"></i> Tambah Lapangan
    </a>

    <div class="menu-label">Management</div>
    <a href="#lapangan" class="menu-item">
        <i class="fas fa-table-tennis"></i> Lapangan
        <span class="count"><?= $totalLapangan ?></span>
    </a>
    <a href="daftar_user.php" class="menu-item">
        <i class="fas fa-users"></i> Users
        <span class="count"><?= $totalUser ?></span>
    </a>
    <a href="#" class="menu-item">
        <i class="fas fa-calendar-check"></i> Booking
        <span class="count warning"><?= count($pendingBooking) ?></span>
    </a>

    <div class="menu-label">Settings</div>
    <a href="#" class="menu-item"><i class="fas fa-cog"></i> Pengaturan</a>
    <a href="logout.php" class="menu-item" style="color:#EF4444;">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>

    <div class="sidebar-footer">
        <div class="user-card">
            <div class="avatar"><?= substr($_SESSION['nama_lengkap'] ?? 'A', 0, 1) ?></div>
            <div class="info">
                <div class="name"><?= $_SESSION['nama_lengkap'] ?? 'Admin' ?></div>
                <div class="role">Administrator</div>
            </div>
        </div>
    </div>
</aside>

<!-- ===== MAIN CONTENT ===== -->
<main class="main-content">

    <div class="topbar">
        <div class="greeting">
            <h2>👋 Selamat Datang, <?= $_SESSION['nama_lengkap'] ?? 'Admin' ?>!</h2>
            <p>Kelola lapangan padel dan booking dengan mudah</p>
        </div>
        <div class="actions">
            <a href="tambah_lapangan.php" class="btn-primary">
                <i class="fas fa-plus"></i> Tambah Lapangan
            </a>
        </div>
    </div>

    <!-- STATISTIK -->
    <div class="stats-grid">
        <div class="stat-card primary">
            <span class="stat-icon"><i class="fas fa-users"></i></span>
            <div class="stat-number"><?= $totalUser ?></div>
            <div class="stat-label">👥 Total User</div>
        </div>
        <div class="stat-card success">
            <span class="stat-icon"><i class="fas fa-table-tennis"></i></span>
            <div class="stat-number"><?= $totalLapangan ?></div>
            <div class="stat-label">🏸 Total Lapangan</div>
        </div>
        <div class="stat-card warning">
            <span class="stat-icon"><i class="fas fa-calendar-check"></i></span>
            <div class="stat-number"><?= $totalBooking ?></div>
            <div class="stat-label">📋 Total Booking</div>
        </div>
        <div class="stat-card danger">
            <span class="stat-icon"><i class="fas fa-credit-card"></i></span>
            <div class="stat-number"><?= count($pendingVerifikasi) ?></div>
            <div class="stat-label">💳 Verifikasi Pembayaran</div>
        </div>
    </div>

    <!-- ============================================ -->
    <!-- VERIFIKASI PEMBAYARAN                        -->
    <!-- ============================================ -->
    <div class="content-card">
        <div class="card-header">
            <h3><i class="fas fa-credit-card"></i> Verifikasi Pembayaran</h3>
            <span class="badge-count warning"><?= count($pendingVerifikasi) ?> Menunggu</span>
        </div>
        <div class="card-body">
            <?php if (empty($pendingVerifikasi)): ?>
                <div class="empty-state"><div class="icon">✅</div><p>Semua pembayaran sudah diverifikasi</p></div>
            <?php else: ?>
                <?php foreach ($pendingVerifikasi as $p): 
                    $booking = null;
                    foreach ($bookingList as $b) {
                        if (isset($b['id']) && $b['id'] == $p['booking_id']) { $booking = $b; break; }
                    }
                    $user = null;
                    foreach ($users as $u) {
                        if (isset($u['id']) && $u['id'] == $p['user_id']) { $user = $u; break; }
                    }
                    $lapangan = null;
                    if ($booking) {
                        foreach ($lapanganList as $l) {
                            if (isset($l['id']) && $l['id'] == $booking['lapangan_id']) { $lapangan = $l; break; }
                        }
                    }
                ?>
                <div class="list-item">
                    <div class="item-info">
                        <div class="name"><?= htmlspecialchars($user['nama_lengkap'] ?? 'User') ?></div>
                        <div class="detail">
                            <i class="fas fa-table-tennis"></i> <?= htmlspecialchars($lapangan['nama_lapangan'] ?? 'Lapangan') ?>
                            <span style="margin:0 6px;">|</span>
                            <i class="fas fa-calendar"></i> <?= $booking['tanggal'] ?? '-' ?> <?= $booking['jam_mulai'] ?? '' ?>
                            <span style="margin:0 6px;">|</span>
                            <span class="price"><?= formatRupiah($p['jumlah'] ?? 0) ?></span>
                        </div>
                        <?php if (!empty($p['bukti_transfer'])): ?>
                            <a href="uploads/bukti/<?= $p['bukti_transfer'] ?>" target="_blank" style="color:#2563EB;font-size:12px;text-decoration:none;">
                                <i class="fas fa-file"></i> Lihat Bukti
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="item-actions">
                        <form method="POST" action="verifikasi_pembayaran.php">
                            <input type="hidden" name="action" value="verifikasi">
                            <input type="hidden" name="payment_id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn-verifikasi">✅ Verifikasi</button>
                        </form>
                        <form method="POST" action="verifikasi_pembayaran.php" style="display:flex;gap:4px;align-items:center;">
                            <input type="hidden" name="action" value="tolak">
                            <input type="hidden" name="payment_id" value="<?= $p['id'] ?>">
                            <input type="text" name="catatan" placeholder="Alasan" style="padding:4px 8px;border:1px solid #E2E8F0;border-radius:4px;font-size:11px;width:80px;">
                            <button type="submit" class="btn-tolak">❌ Tolak</button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- ============================================ -->
    <!-- BOOKING MENUNGGU BAYAR                       -->
    <!-- ============================================ -->
    <div class="content-card">
        <div class="card-header">
            <h3><i class="fas fa-clock"></i> Booking Menunggu Bayar</h3>
            <span class="badge-count warning"><?= count($pendingBooking) ?></span>
        </div>
        <div class="card-body">
            <?php if (empty($pendingBooking)): ?>
                <div class="empty-state"><div class="icon">✅</div><p>Tidak ada booking menunggu bayar</p></div>
            <?php else: ?>
                <?php foreach ($pendingBooking as $b):
                    $user = null;
                    foreach ($users as $u) {
                        if (isset($u['id']) && $u['id'] == $b['user_id']) { $user = $u; break; }
                    }
                    $lapangan = null;
                    foreach ($lapanganList as $l) {
                        if (isset($l['id']) && $l['id'] == $b['lapangan_id']) { $lapangan = $l; break; }
                    }
                ?>
                <div class="list-item">
                    <div class="item-info">
                        <div class="name"><?= htmlspecialchars($user['nama_lengkap'] ?? 'User') ?></div>
                        <div class="detail">
                            <i class="fas fa-table-tennis"></i> <?= htmlspecialchars($lapangan['nama_lapangan'] ?? 'Lapangan') ?>
                            <span style="margin:0 6px;">|</span>
                            <i class="fas fa-calendar"></i> <?= $b['tanggal'] ?? '-' ?> <?= $b['jam_mulai'] ?? '' ?>
                            <span style="margin:0 6px;">|</span>
                            <span class="price"><?= formatRupiah($b['total_harga'] ?? 0) ?></span>
                        </div>
                    </div>
                    <span class="badge-status badge-pending">🟡 Menunggu Bayar</span>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- ============================================ -->
    <!-- BOOKING SUDAH DIBAYAR                        -->
    <!-- ============================================ -->
    <div class="content-card">
        <div class="card-header">
            <h3><i class="fas fa-money-bill"></i> Booking Sudah Dibayar</h3>
            <span class="badge-count success"><?= count($dibayarBooking) ?></span>
        </div>
        <div class="card-body">
            <?php if (empty($dibayarBooking)): ?>
                <div class="empty-state"><div class="icon">📭</div><p>Belum ada booking yang sudah dibayar</p></div>
            <?php else: ?>
                <?php foreach ($dibayarBooking as $b):
                    $user = null;
                    foreach ($users as $u) {
                        if (isset($u['id']) && $u['id'] == $b['user_id']) { $user = $u; break; }
                    }
                    $lapangan = null;
                    foreach ($lapanganList as $l) {
                        if (isset($l['id']) && $l['id'] == $b['lapangan_id']) { $lapangan = $l; break; }
                    }
                ?>
                <div class="list-item">
                    <div class="item-info">
                        <div class="name"><?= htmlspecialchars($user['nama_lengkap'] ?? 'User') ?></div>
                        <div class="detail">
                            <i class="fas fa-table-tennis"></i> <?= htmlspecialchars($lapangan['nama_lapangan'] ?? 'Lapangan') ?>
                            <span style="margin:0 6px;">|</span>
                            <i class="fas fa-calendar"></i> <?= $b['tanggal'] ?? '-' ?> <?= $b['jam_mulai'] ?? '' ?>
                            <span style="margin:0 6px;">|</span>
                            <span class="price"><?= formatRupiah($b['total_harga'] ?? 0) ?></span>
                        </div>
                    </div>
                    <span class="badge-status badge-dibayar">🔵 Menunggu Verifikasi</span>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- ============================================ -->
    <!-- DATA LAPANGAN - CRUD                        -->
    <!-- ============================================ -->
    <div class="content-card" id="lapangan">
        <div class="card-header">
            <h3><i class="fas fa-table-tennis"></i> Data Lapangan</h3>
            <div>
                <a href="tambah_lapangan.php" style="background:#2563EB;color:#fff;padding:5px 16px;border-radius:6px;text-decoration:none;font-weight:600;font-size:12px;">
                    <i class="fas fa-plus"></i> Tambah
                </a>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($lapanganList)): ?>
                <div class="empty-state"><div class="icon">🏸</div><p>Belum ada lapangan</p></div>
            <?php else: ?>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nama</th>
                                <th>Jenis</th>
                                <th>Harga</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $i = 1; foreach ($lapanganList as $l): ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td><strong><?= htmlspecialchars($l['nama_lapangan'] ?? '') ?></strong></td>
                                <td><?= $l['jenis_lapangan'] ?? '-' ?></td>
                                <td style="color:#2563EB;font-weight:700;"><?= formatRupiah($l['harga_per_jam'] ?? 0) ?></td>
                                <td>
                                    <span class="badge-status <?= ($l['status'] ?? '') == 'tersedia' ? 'badge-dikonfirmasi' : 'badge-dibatalkan' ?>">
                                        <?= ($l['status'] ?? '') == 'tersedia' ? '✅ Tersedia' : '❌ Tidak' ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="edit_lapangan.php?id=<?= $l['id'] ?? 0 ?>" class="btn-aksi">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="hapus_lapangan.php?id=<?= $l['id'] ?? 0 ?>" class="btn-aksi danger" onclick="return confirm('Yakin ingin menghapus?')">
                                        <i class="fas fa-trash"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p style="margin-top:10px;color:#94A3B8;font-size:12px;">Total: <?= count($lapanganList) ?> lapangan</p>
            <?php endif; ?>
        </div>
    </div>

    <footer class="footer">
        <p>🎾 <span class="brand">PADEL Arena</span> — Sistem Reservasi Lapangan Padel UMSIDA</p>
    </footer>

</main>
<div class="nav-links">
    <a href="index.php" class="active"><i class="fas fa-home"></i> Home</a>
    <a href="schedule.php"><i class="fas fa-calendar-alt"></i> Schedule</a>  <!-- TAMBAHKAN INI -->
    <!-- ... -->
</div>
</body>
</html>