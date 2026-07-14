<?php
session_start();
require_once 'includes/functions.php';

if (!isLoggedIn() || !isUser()) redirect('login.php');

$user_id = $_SESSION['user_id'];
$bookings = readCSV('booking.csv');
$myBookings = array_filter($bookings, function($b) use ($user_id) {
    return $b['user_id'] == $user_id;
});

$totalBooking = count($myBookings);
$pendingCount = count(array_filter($myBookings, function($b) { return $b['status'] == 'pending'; }));
$confirmedCount = count(array_filter($myBookings, function($b) { return $b['status'] == 'confirmed'; }));

$rekomendasi = array_filter(readCSV('lapangan.csv'), function($l) {
    return $l['status'] == 'tersedia';
});
$rekomendasi = array_slice($rekomendasi, 0, 3);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard User - PADEL Arena</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #F0F4FF; color: #1E293B; }
        
        .sidebar {
            position: fixed; top: 0; left: 0; width: 240px; height: 100vh;
            background: #FFFFFF; border-right: 1px solid #E2E8F0; padding: 24px 20px; overflow-y: auto; z-index: 100;
        }
        .sidebar .logo { font-size: 22px; font-weight: 900; color: #2563EB; display: flex; align-items: center; gap: 10px; padding-bottom: 20px; border-bottom: 1px solid #E2E8F0; }
        .sidebar .nav-item {
            display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-radius: 12px;
            color: #64748B; text-decoration: none; font-weight: 600; font-size: 14px; transition: all 0.3s; margin-top: 4px;
        }
        .sidebar .nav-item:hover { background: #EFF6FF; color: #2563EB; }
        .sidebar .nav-item.active { background: #2563EB; color: #FFFFFF; }
        .sidebar .nav-item i { width: 20px; }
        .sidebar .help-box { margin-top: 40px; padding: 20px; background: #EFF6FF; border-radius: 16px; text-align: center; }
        .sidebar .help-box h4 { font-size: 14px; }
        .sidebar .help-box p { font-size: 12px; color: #64748B; margin-top: 4px; }
        .sidebar .help-box .btn-help { display: inline-block; margin-top: 12px; padding: 8px 20px; background: #2563EB; color: #fff; border-radius: 30px; text-decoration: none; font-weight: 600; font-size: 12px; }
        
        .main-content { margin-left: 240px; padding: 24px 32px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; padding-bottom: 20px; border-bottom: 1px solid #E2E8F0; }
        .topbar h2 { font-size: 22px; font-weight: 700; }
        .topbar .avatar { width: 40px; height: 40px; border-radius: 50%; background: #2563EB; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; }
        
        .welcome { background: linear-gradient(135deg, #2563EB, #1D4ED8); color: #fff; padding: 24px 32px; border-radius: 16px; margin-top: 24px; display: flex; justify-content: space-between; align-items: center; }
        .welcome h3 { font-size: 20px; font-weight: 700; }
        .welcome p { color: rgba(255,255,255,0.8); }
        .welcome .btn-buy { padding: 10px 24px; background: #fff; color: #2563EB; border-radius: 30px; text-decoration: none; font-weight: 700; }
        
        .stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 24px; }
        .stat-card { background: #FFFFFF; padding: 20px; border-radius: 16px; border: 1px solid #E2E8F0; }
        .stat-card .number { font-size: 28px; font-weight: 800; color: #2563EB; }
        .stat-card .label { color: #64748B; font-size: 14px; }
        
        .card { background: #FFFFFF; border-radius: 16px; border: 1px solid #E2E8F0; padding: 24px; margin-top: 24px; }
        .card h3 { font-size: 18px; font-weight: 700; color: #2563EB; margin-bottom: 16px; }
        .card .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
        .card .grid-item { border: 1px solid #E2E8F0; border-radius: 12px; padding: 16px; transition: all 0.3s; }
        .card .grid-item:hover { border-color: #2563EB; }
        .card .grid-item h4 { font-weight: 700; }
        .card .grid-item p { color: #64748B; font-size: 14px; }
        .card .grid-item .btn-detail { display: block; margin-top: 12px; padding: 8px; text-align: center; background: #EFF6FF; color: #2563EB; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 13px; }
        .card .grid-item .btn-detail:hover { background: #2563EB; color: #fff; }
        
        .badge-pending { background: #FEF3C7; color: #92400E; padding: 4px 14px; border-radius: 30px; font-size: 12px; font-weight: 600; }
        .badge-confirmed { background: #DCFCE7; color: #166534; padding: 4px 14px; border-radius: 30px; font-size: 12px; font-weight: 600; }
        
        @media (max-width: 768px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; padding: 16px; }
            .stats { grid-template-columns: repeat(2, 1fr); }
            .card .grid { grid-template-columns: 1fr; }
            .welcome { flex-direction: column; text-align: center; gap: 16px; }
        }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="logo"><i class="fas fa-table-tennis"></i> PADEL</div>
    <nav>
        <a href="dashboard_user.php" class="nav-item active"><i class="fas fa-th-large"></i> Dashboard</a>
        <a href="index.php" class="nav-item"><i class="fas fa-home"></i> Home</a>
        <a href="my_booking.php" class="nav-item"><i class="fas fa-calendar-check"></i> My Booking</a>
        <a href="#" class="nav-item"><i class="fas fa-clock"></i> Schedule</a>
        <a href="#" class="nav-item"><i class="fas fa-cog"></i> Settings</a>
        <a href="logout.php" class="nav-item" style="color:#EF4444;"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
    <div class="help-box">
        <h4>❓ Need Help?</h4>
        <p>Do you have any problem?</p>
        <a href="#" class="btn-help">Contact Support</a>
    </div>
</aside>

<!-- MAIN -->
<main class="main-content">
    <div class="topbar">
        <div>
            <h2>Welcome back, <?= $_SESSION['nama_lengkap'] ?>! 👋</h2>
            <p style="color:#64748B;font-size:14px;">Ready to play padel today?</p>
        </div>
        <div class="avatar"><?= substr($_SESSION['nama_lengkap'], 0, 1) ?></div>
    </div>

    <div class="welcome">
        <div>
            <h3>🎾 New Padel Tournament!</h3>
            <p>Join our weekly padel tournament every Saturday. Register now!</p>
        </div>
        <a href="#" class="btn-buy">Learn More →</a>
    </div>

    <div class="stats">
        <div class="stat-card"><p class="number"><?= $totalBooking ?></p><p class="label">Total Booking</p></div>
        <div class="stat-card"><p class="number"><?= $pendingCount ?></p><p class="label">🟡 Pending</p></div>
        <div class="stat-card"><p class="number"><?= $confirmedCount ?></p><p class="label">✅ Confirmed</p></div>
    </div>

    <!-- REKOMENDASI -->
    <div class="card">
        <h3>🏆 Recommended Lapangan</h3>
        <div class="grid">
            <?php foreach ($rekomendasi as $l): ?>
            <div class="grid-item">
                <h4><?= htmlspecialchars($l['nama_lapangan']) ?></h4>
                <p><?= $l['jenis_lapangan'] ?> | <?= formatRupiah($l['harga_per_jam']) ?>/jam</p>
                <a href="detail_lapangan.php?id=<?= $l['id'] ?>" class="btn-detail">Booking Now →</a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- BOOKING TERBARU -->
    <?php if (!empty($myBookings)): ?>
    <div class="card">
        <h3>📋 Recent Bookings</h3>
        <?php foreach (array_slice($myBookings, 0, 3) as $b): 
            $lapangan = findOne('lapangan.csv', 'id', $b['lapangan_id']);
        ?>
        <div style="border-bottom:1px solid #E2E8F0;padding:12px 0;display:flex;justify-content:space-between;align-items:center;">
            <div>
                <p style="font-weight:600;"><?= htmlspecialchars($lapangan['nama_lapangan'] ?? 'Lapangan') ?></p>
                <p style="font-size:14px;color:#64748B;"><?= $b['tanggal'] ?> | <?= $b['jam_mulai'] ?>-<?= $b['jam_selesai'] ?></p>
            </div>
            <span class="<?= $b['status'] == 'pending' ? 'badge-pending' : 'badge-confirmed' ?>">
                <?= $b['status'] == 'pending' ? '🟡 Pending' : '✅ Confirmed' ?>
            </span>
        </div>
        <?php endforeach; ?>
        <a href="my_booking.php" style="color:#2563EB;font-weight:600;text-decoration:none;display:inline-block;margin-top:12px;">View All →</a>
    </div>
    <?php endif; ?>
</main>
<div class="nav-links">
    <a href="index.php" class="active"><i class="fas fa-home"></i> Home</a>
    <a href="schedule.php"><i class="fas fa-calendar-alt"></i> Schedule</a>  <!-- TAMBAHKAN INI -->
    <!-- ... -->
</div>
</body>
</html>