<?php
session_start();
require_once 'includes/functions.php';

$lapanganList = readCSV('lapangan.csv');
$filter = $_GET['filter'] ?? 'semua';

if ($filter == 'tersedia') {
    $lapanganList = array_filter($lapanganList, function($l) {
        return $l['status'] == 'tersedia';
    });
} elseif ($filter == 'indoor') {
    $lapanganList = array_filter($lapanganList, function($l) {
        return $l['jenis_lapangan'] == 'Indoor';
    });
} elseif ($filter == 'outdoor') {
    $lapanganList = array_filter($lapanganList, function($l) {
        return $l['jenis_lapangan'] == 'Outdoor';
    });
}

$totalLapangan = count(readCSV('lapangan.csv'));
$totalTersedia = count(array_filter(readCSV('lapangan.csv'), function($l) {
    return $l['status'] == 'tersedia';
}));
$totalBooking = count(readCSV('booking.csv'));
$totalUser = count(array_filter(readCSV('users.csv'), function($u) {
    return $u['role'] == 'user';
}));

// ============================================
// FUNGSI UNTUK FOTO
// ============================================
function getLapanganImage($gambar, $id) {
    if (!empty($gambar)) {
        $path = 'images/lapangan/' . $gambar;
        if (file_exists($path)) {
            return $path;
        }
    }
    // Fallback ke gambar placeholder dari internet
    return 'https://picsum.photos/seed/' . $id . '/400/300';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PADEL Arena - Reservasi Lapangan</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #F0F4FF;
            color: #1E293B;
        }
        
        /* NAVBAR */
        .navbar {
            background: #FFFFFF;
            border-bottom: 1px solid #E2E8F0;
            padding: 14px 0;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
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
        
        /* HERO */
        .hero {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
            color: #FFFFFF;
            padding: 50px 24px;
            text-align: center;
            margin: 20px 24px 0;
            border-radius: 20px;
        }
        .hero h1 { font-size: 40px; font-weight: 900; }
        .hero h1 .highlight { color: #93C5FD; }
        .hero p { color: rgba(255,255,255,0.8); font-size: 18px; margin-top: 8px; }
        .hero .btn-hero {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 32px;
            background: #FFFFFF;
            color: #2563EB;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s;
        }
        .hero .btn-hero:hover { transform: translateY(-3px); box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
        
        /* STATS */
        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            max-width: 1200px;
            margin: 24px auto;
            padding: 0 24px;
        }
        .stat-card {
            background: #FFFFFF;
            padding: 20px 24px;
            border-radius: 16px;
            border: 1px solid #E2E8F0;
            transition: all 0.3s;
        }
        .stat-card:hover { border-color: #2563EB; transform: translateY(-4px); box-shadow: 0 8px 25px rgba(0,0,0,0.05); }
        .stat-card .number { font-size: 28px; font-weight: 800; color: #2563EB; }
        .stat-card .label { color: #64748B; font-size: 14px; font-weight: 500; margin-top: 2px; }
        .stat-card .icon { float: right; font-size: 28px; color: #2563EB; opacity: 0.2; }
        
        /* FILTER */
        .filter-section {
            max-width: 1200px;
            margin: 16px auto;
            padding: 0 24px;
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .filter-btn {
            padding: 8px 24px;
            border-radius: 30px;
            border: 2px solid #E2E8F0;
            background: #FFFFFF;
            color: #64748B;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
        }
        .filter-btn:hover { border-color: #2563EB; color: #2563EB; }
        .filter-btn.active { border-color: #2563EB; background: #2563EB; color: #FFFFFF; }
        
        /* ============================================ */
        /* LAPANGAN GRID - DENGAN FOTO                 */
        /* ============================================ */
        .lapangan-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
            max-width: 1200px;
            margin: 20px auto;
            padding: 0 24px;
        }
        .lapangan-card {
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid #E2E8F0;
            overflow: hidden;
            transition: all 0.3s;
        }
        .lapangan-card:hover {
            transform: translateY(-8px);
            border-color: #2563EB;
            box-shadow: 0 12px 40px rgba(0,0,0,0.08);
        }
        
        /* === FOTO LAPANGAN === */
        .lapangan-card .image-wrapper {
            position: relative;
            height: 200px;
            overflow: hidden;
            background: #E2E8F0;
        }
        .lapangan-card .image-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }
        .lapangan-card:hover .image-wrapper img {
            transform: scale(1.05);
        }
        
        /* BADGE DI ATAS FOTO */
        .lapangan-card .image-wrapper .badge-status {
            position: absolute;
            top: 12px;
            right: 12px;
            padding: 6px 16px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 700;
            color: #FFFFFF;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .lapangan-card .image-wrapper .badge-tersedia {
            background: #22C55E;
        }
        .lapangan-card .image-wrapper .badge-tidak {
            background: #EF4444;
        }
        
        /* LABEL JENIS LAPANGAN */
        .lapangan-card .image-wrapper .jenis-label {
            position: absolute;
            bottom: 12px;
            left: 12px;
            padding: 4px 14px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
            background: rgba(0,0,0,0.6);
            color: #FFFFFF;
            backdrop-filter: blur(4px);
        }
        
        /* NO IMAGE */
        .no-image {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            font-size: 48px;
            color: #94A3B8;
            background: linear-gradient(135deg, #E2E8F0, #F1F5F9);
        }
        
        .lapangan-card .body {
            padding: 20px;
        }
        .lapangan-card .body h3 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .lapangan-card .body .meta {
            color: #64748B;
            font-size: 14px;
        }
        .lapangan-card .body .meta i { margin-right: 6px; }
        .lapangan-card .body .price {
            font-size: 20px;
            font-weight: 700;
            color: #2563EB;
            margin-top: 8px;
        }
        .lapangan-card .body .price span {
            font-weight: 400;
            font-size: 14px;
            color: #64748B;
        }
        .btn-detail {
            display: block;
            margin-top: 14px;
            padding: 10px;
            text-align: center;
            background: #EFF6FF;
            color: #2563EB;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
        }
        .btn-detail:hover { background: #2563EB; color: #FFFFFF; }
        
        /* RESPONSIVE */
        @media (max-width: 992px) {
            .lapangan-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 768px) {
            .stats { grid-template-columns: repeat(2, 1fr); }
            .lapangan-grid { grid-template-columns: 1fr; }
            .hero h1 { font-size: 28px; }
            .navbar .container { flex-wrap: wrap; gap: 12px; }
            .navbar .nav-links { justify-content: center; }
            .lapangan-card .image-wrapper { height: 180px; }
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
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="container">
        <a href="index.php" class="logo"><i class="fas fa-table-tennis"></i> PADEL<span>Arena</span></a>
        <div class="nav-links">
            <a href="index.php" class="active"><i class="fas fa-home"></i> Home</a>
            <?php if (isLoggedIn()): ?>
                <?php if (isAdmin()): ?>
                    <a href="dashboard_admin.php"><i class="fas fa-user-cog"></i> Admin</a>
                    <a href="tambah_lapangan.php"><i class="fas fa-plus"></i> Tambah</a>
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

<!-- HERO -->
<section class="hero">
    <h1>🎾 Booking Lapangan <span class="highlight">Padel</span></h1>
    <p>Reservasi lapangan padel dengan mudah, cepat, dan praktis</p>
    <?php if (!isLoggedIn()): ?>
        <a href="register.php" class="btn-hero"><i class="fas fa-arrow-right"></i> Mulai Booking</a>
    <?php endif; ?>
</section>

<!-- STATS -->
<div class="stats">
    <div class="stat-card">
        <span class="icon"><i class="fas fa-table-tennis"></i></span>
        <p class="number"><?= $totalLapangan ?></p>
        <p class="label">Total Lapangan</p>
    </div>
    <div class="stat-card">
        <span class="icon"><i class="fas fa-check-circle"></i></span>
        <p class="number"><?= $totalTersedia ?></p>
        <p class="label">Tersedia</p>
    </div>
    <div class="stat-card">
        <span class="icon"><i class="fas fa-calendar-check"></i></span>
        <p class="number"><?= $totalBooking ?></p>
        <p class="label">Total Booking</p>
    </div>
    <div class="stat-card">
        <span class="icon"><i class="fas fa-users"></i></span>
        <p class="number"><?= $totalUser ?></p>
        <p class="label">Total User</p>
    </div>
</div>

<!-- FILTER -->
<div class="filter-section">
    <a href="?filter=semua" class="filter-btn <?= $filter == 'semua' ? 'active' : '' ?>"><i class="fas fa-list"></i> Semua</a>
    <a href="?filter=tersedia" class="filter-btn <?= $filter == 'tersedia' ? 'active' : '' ?>"><i class="fas fa-check"></i> Tersedia</a>
    <a href="?filter=indoor" class="filter-btn <?= $filter == 'indoor' ? 'active' : '' ?>"><i class="fas fa-building"></i> Indoor</a>
    <a href="?filter=outdoor" class="filter-btn <?= $filter == 'outdoor' ? 'active' : '' ?>"><i class="fas fa-tree"></i> Outdoor</a>
</div>

<!-- ============================================ -->
<!-- LAPANGAN GRID - DENGAN FOTO                  -->
<!-- ============================================ -->
<div class="lapangan-grid">
    <?php if (empty($lapanganList)): ?>
        <div style="grid-column:span 3;text-align:center;padding:40px;color:#94A3B8;">
            <p style="font-size:48px;margin-bottom:12px;">🏸</p>
            <h3>Belum ada lapangan</h3>
            <p>Silakan tambahkan lapangan terlebih dahulu</p>
        </div>
    <?php else: ?>
        <?php foreach ($lapanganList as $lapangan): 
            $imageUrl = getLapanganImage($lapangan['gambar'] ?? '', $lapangan['id']);
        ?>
        <div class="lapangan-card">
            <!-- === FOTO LAPANGAN === -->
            <div class="image-wrapper">
                <img src="<?= $imageUrl ?>" alt="<?= htmlspecialchars($lapangan['nama_lapangan']) ?>">
                
                <!-- Badge Status -->
                <span class="badge-status <?= $lapangan['status'] == 'tersedia' ? 'badge-tersedia' : 'badge-tidak' ?>">
                    <?= $lapangan['status'] == 'tersedia' ? '✅ Tersedia' : '❌ Tidak' ?>
                </span>
                
                <!-- Label Jenis -->
                <span class="jenis-label">
                    <i class="fas <?= $lapangan['jenis_lapangan'] == 'Indoor' ? 'fa-building' : 'fa-tree' ?>"></i>
                    <?= $lapangan['jenis_lapangan'] ?>
                </span>
            </div>
            
            <!-- === BODY === -->
            <div class="body">
                <h3><?= htmlspecialchars($lapangan['nama_lapangan']) ?></h3>
                <div class="meta">
                    <i class="fas fa-tag"></i> <?= $lapangan['jenis_lapangan'] ?>
                </div>
                <div class="price">
                    <?= formatRupiah($lapangan['harga_per_jam']) ?> <span>/ jam</span>
                </div>
                <a href="detail_lapangan.php?id=<?= $lapangan['id'] ?>" class="btn-detail">
                    <i class="fas fa-arrow-right"></i> Lihat Detail
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- FOOTER -->
<footer class="footer">
    <p>🎾 <span class="brand">PADEL Arena</span> — Sistem Reservasi Lapangan Padel UMSIDA</p>
    <p style="font-size:12px;color:#94A3B8;margin-top:4px;">6 Lapangan Tersedia | Made with ❤️ by Padel Team</p>
</footer>
<div class="nav-links">
    <a href="index.php" class="active"><i class="fas fa-home"></i> Home</a>
    <a href="schedule.php"><i class="fas fa-calendar-alt"></i> Schedule</a>  <!-- TAMBAHKAN INI -->
    <!-- ... -->
</div>
</body>
</html>