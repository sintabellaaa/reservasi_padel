<?php
session_start();
require_once 'includes/functions.php';

$lapangan_id = $_GET['id'] ?? 0;
$lapangan = findOne('lapangan.csv', 'id', $lapangan_id);

if (!$lapangan) {
    redirect('index.php');
}

// Ambil booking untuk lapangan ini
$bookings = findWhere('booking.csv', 'lapangan_id', $lapangan_id);
$totalBooking = count($bookings);

// ============================================
// JAM YANG TERSEDIA (HANYA 3 JAM)
// ============================================
$jamTersediaList = ['09:00', '14:00', '20:00'];

// Cek jam terpakai
$jamTerpakai = [];
foreach ($bookings as $b) {
    if (in_array($b['status'], ['pending', 'confirmed'])) {
        $jamTerpakai[] = $b['jam_mulai'];
    }
}

// Filter jam yang tersedia (belum dipakai)
$jamTersedia = array_filter($jamTersediaList, function($jam) use ($jamTerpakai) {
    return !in_array($jam, $jamTerpakai);
});

// ============================================
// PROSES BOOKING
// ============================================
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking'])) {
    // CEK LOGIN
    if (!isLoggedIn()) {
        $error = '⚠️ Silakan login terlebih dahulu!';
    } elseif (!isUser()) {
        $error = '⚠️ Hanya user yang bisa booking!';
    } else {
        $tanggal = $_POST['tanggal'] ?? '';
        $jam_mulai = $_POST['jam_mulai'] ?? '';
        $lama_jam = (int)($_POST['lama_jam'] ?? 1);
        
        if (empty($tanggal) || empty($jam_mulai)) {
            $error = '⚠️ Pilih tanggal dan jam!';
        } else {
            // Cek duplikat booking
            $allBookings = readCSV('booking.csv');
            $duplicate = false;
            foreach ($allBookings as $b) {
                if ($b['lapangan_id'] == $lapangan_id && 
                    $b['tanggal'] == $tanggal && 
                    $b['jam_mulai'] == $jam_mulai && 
                    in_array($b['status'], ['pending', 'confirmed'])) {
                    $duplicate = true;
                    break;
                }
            }
            
            if ($duplicate) {
                $error = '⚠️ Jam sudah dibooking! Pilih jam lain.';
            } else {
                // HITUNG JAM SELESAI
                $jam_selesai = date('H:i', strtotime($jam_mulai . ' +' . $lama_jam . ' hours'));
                $total_harga = (float)$lapangan['harga_per_jam'] * $lama_jam;
                $newId = getLastId('booking.csv') + 1;
                
                // SIMPAN BOOKING
                $allBookings[] = [
                    'id' => $newId,
                    'user_id' => $_SESSION['user_id'],
                    'lapangan_id' => $lapangan_id,
                    'tanggal' => $tanggal,
                    'jam_mulai' => $jam_mulai,
                    'jam_selesai' => $jam_selesai,
                    'lama_jam' => $lama_jam,
                    'total_harga' => $total_harga,
                    'status' => 'pending',
                    'va_number' => generateVA($_SESSION['user_id'], $newId)
                ];
                writeCSV('booking.csv', $allBookings);
                $success = '✅ Booking berhasil! Tunggu konfirmasi admin.';
                
                // REFRESH DATA
                $jamTerpakai[] = $jam_mulai;
                $jamTersedia = array_filter($jamTersediaList, function($jam) use ($jamTerpakai) {
                    return !in_array($jam, $jamTerpakai);
                });
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($lapangan['nama_lapangan']) ?> - PADEL Arena</title>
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
        
        .main {
            max-width: 1200px;
            margin: 24px auto;
            padding: 0 24px;
        }
        .back-link {
            display: inline-block;
            color: #2563EB;
            text-decoration: none;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .back-link:hover { text-decoration: underline; }
        
        .detail-card {
            background: #FFFFFF;
            border-radius: 20px;
            border: 1px solid #E2E8F0;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        }
        .detail-card .header {
            background: linear-gradient(135deg, #2563EB, #1D4ED8);
            padding: 30px;
            color: #FFFFFF;
        }
        .detail-card .header h1 { font-size: 28px; font-weight: 800; }
        .detail-card .header p { color: rgba(255,255,255,0.8); margin-top: 4px; }
        .detail-card .body { padding: 30px; }
        .detail-card .body .info-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 24px;
        }
        .detail-card .body .info-item {
            background: #F8FAFC;
            padding: 16px 20px;
            border-radius: 12px;
        }
        .detail-card .body .info-item .label { font-size: 12px; color: #94A3B8; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600; }
        .detail-card .body .info-item .value { font-size: 18px; font-weight: 700; color: #1E293B; margin-top: 4px; }
        .detail-card .body .info-item .value.price { color: #2563EB; }
        .badge-status {
            padding: 4px 14px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 700;
            display: inline-block;
        }
        .badge-tersedia { background: #DCFCE7; color: #166534; }
        .badge-tidak { background: #FEE2E2; color: #991B1B; }
        
        .jam-section {
            background: #F8FAFC;
            border-radius: 16px;
            padding: 20px;
            margin-top: 20px;
        }
        .jam-section h4 {
            font-size: 16px;
            font-weight: 700;
            color: #1E293B;
            margin-bottom: 12px;
        }
        .jam-section h4 i { color: #2563EB; margin-right: 8px; }
        .jam-grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }
        .jam-item-3 {
            padding: 16px 12px;
            text-align: center;
            border-radius: 12px;
            font-weight: 700;
            font-size: 16px;
            transition: all 0.3s;
            border: 2px solid #E2E8F0;
            background: #FFFFFF;
        }
        .jam-item-3.tersedia {
            border-color: #86EFAC;
            background: #DCFCE7;
            color: #166534;
        }
        .jam-item-3.tersedia:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(34,197,94,0.2);
        }
        .jam-item-3.terpakai {
            border-color: #FCA5A5;
            background: #FEE2E2;
            color: #991B1B;
            opacity: 0.6;
            cursor: not-allowed;
        }
        .jam-item-3 .jam-time { font-size: 20px; font-weight: 800; }
        .jam-item-3 .jam-status { font-size: 12px; font-weight: 600; margin-top: 4px; }
        .jam-item-3.tersedia .jam-status { color: #166534; }
        .jam-item-3.terpakai .jam-status { color: #991B1B; }
        
        .booking-form {
            background: #F8FAFC;
            border-radius: 16px;
            padding: 24px;
            margin-top: 20px;
        }
        .booking-form h3 { font-size: 18px; font-weight: 700; color: #2563EB; margin-bottom: 16px; }
        .booking-form .form-group { margin-bottom: 14px; }
        .booking-form .form-group label { display: block; font-weight: 600; font-size: 14px; color: #334155; margin-bottom: 4px; }
        .booking-form .form-group input,
        .booking-form .form-group select {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid #E2E8F0;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            background: #FFFFFF;
            transition: all 0.3s;
        }
        .booking-form .form-group input:focus,
        .booking-form .form-group select:focus {
            border-color: #2563EB;
            outline: none;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
        }
        .booking-form .btn-book {
            padding: 12px 32px;
            background: #2563EB;
            color: #FFFFFF;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            font-family: 'Inter', sans-serif;
        }
        .booking-form .btn-book:hover { background: #1D4ED8; transform: translateY(-2px); box-shadow: 0 8px 25px rgba(37,99,235,0.3); }
        .booking-form .btn-book:disabled { opacity: 0.5; cursor: not-allowed; }
        
        .alert-success { background: #DCFCE7; border: 1px solid #86EFAC; color: #166534; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; }
        .alert-error { background: #FEF2F2; border: 1px solid #FCA5A5; color: #991B1B; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; }
        
        /* RESPONSIVE */
        @media (max-width: 768px) {
            .detail-card .body .info-grid { grid-template-columns: 1fr; }
            .jam-grid-3 { grid-template-columns: 1fr; }
            .navbar .container { flex-wrap: wrap; gap: 12px; }
            .navbar .nav-links { flex-wrap: wrap; justify-content: center; }
            .detail-card .header h1 { font-size: 22px; }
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
            <a href="index.php"><i class="fas fa-home"></i> Home</a>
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
                <a href="register.php" style="border:2px solid #2563EB;color:#2563EB;padding:6px 22px;border-radius:30px;text-decoration:none;font-weight:600;">Daftar</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="main">

    <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Kembali ke Daftar Lapangan</a>

    <div class="detail-card">
        <div class="header">
            <h1>🎾 <?= htmlspecialchars($lapangan['nama_lapangan']) ?></h1>
            <p><?= $lapangan['jenis_lapangan'] ?> · Reservasi Lapangan Padel</p>
        </div>
        <div class="body">
            <!-- INFO -->
            <div class="info-grid">
                <div class="info-item">
                    <div class="label"><i class="fas fa-tag"></i> Jenis Lapangan</div>
                    <div class="value"><?= $lapangan['jenis_lapangan'] ?></div>
                </div>
                <div class="info-item">
                    <div class="label"><i class="fas fa-money-bill"></i> Harga per Jam</div>
                    <div class="value price"><?= formatRupiah($lapangan['harga_per_jam']) ?></div>
                </div>
                <div class="info-item">
                    <div class="label"><i class="fas fa-check-circle"></i> Status</div>
                    <div class="value">
                        <span class="badge-status <?= $lapangan['status'] == 'tersedia' ? 'badge-tersedia' : 'badge-tidak' ?>">
                            <?= $lapangan['status'] == 'tersedia' ? '✅ Tersedia' : '❌ Tidak Tersedia' ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- JAM TERSEDIA -->
            <div class="jam-section">
                <h4><i class="fas fa-clock"></i> Jam Tersedia Hari Ini</h4>
                <div class="jam-grid-3">
                    <?php foreach ($jamTersediaList as $jam): 
                        $tersedia = !in_array($jam, $jamTerpakai) && $lapangan['status'] == 'tersedia';
                    ?>
                    <div class="jam-item-3 <?= $tersedia ? 'tersedia' : 'terpakai' ?>">
                        <div class="jam-time"><?= $jam ?></div>
                        <div class="jam-status">
                            <?= $tersedia ? '✅ Tersedia' : '❌ Dibooking' ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <p style="font-size:12px;color:#94A3B8;margin-top:12px;text-align:center;">
                    🕐 Tersedia 3 jam pilihan: 09:00 | 14:00 | 20:00
                </p>
            </div>

            <!-- FORM BOOKING -->
            <?php if ($lapangan['status'] == 'tersedia'): ?>
            <div class="booking-form">
                <h3>📝 Booking Lapangan</h3>
                
                <?php if (!empty($success)): ?>
                    <div class="alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div class="alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
                <?php endif; ?>

                <?php if (isLoggedIn() && isUser()): ?>
                <form method="POST">
                    <input type="hidden" name="booking" value="1">
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;">
                        <div class="form-group">
                            <label><i class="fas fa-calendar"></i> Tanggal</label>
                            <input type="date" name="tanggal" min="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-clock"></i> Jam Mulai</label>
                            <select name="jam_mulai" required>
                                <option value="">Pilih Jam</option>
                                <?php 
                                $tersediaJam = array_filter($jamTersediaList, function($jam) use ($jamTerpakai) {
                                    return !in_array($jam, $jamTerpakai);
                                });
                                foreach ($tersediaJam as $jam): 
                                ?>
                                    <option value="<?= $jam ?>"><?= $jam ?></option>
                                <?php endforeach; ?>
                                <?php if (empty($tersediaJam)): ?>
                                    <option value="" disabled>Semua jam penuh</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-hourglass"></i> Durasi</label>
                            <select name="lama_jam">
                                <option value="1">1 jam</option>
                                <option value="2">2 jam</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn-book" <?= empty($tersediaJam) ? 'disabled' : '' ?>>
                        <i class="fas fa-check"></i> Booking Sekarang
                    </button>
                    <?php if (empty($tersediaJam)): ?>
                        <p style="color:#EF4444;font-size:13px;margin-top:8px;">⚠️ Semua jam sudah dibooking untuk hari ini</p>
                    <?php endif; ?>
                </form>
                <?php elseif (!isLoggedIn()): ?>
                    <p style="color:#64748B;padding:16px;text-align:center;background:#FFFFFF;border-radius:10px;">
                        🔒 Silakan <a href="login.php" style="color:#2563EB;font-weight:600;">login</a> untuk booking
                    </p>
                <?php else: ?>
                    <p style="color:#EF4444;padding:16px;text-align:center;background:#FFFFFF;border-radius:10px;">
                        ⚠️ Hanya user yang bisa booking
                    </p>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="alert-error" style="margin-top:16px;">
                <i class="fas fa-exclamation-circle"></i> Lapangan sedang tidak tersedia untuk booking
            </div>
            <?php endif; ?>

            <!-- RIWAYAT BOOKING -->
            <div style="margin-top:24px;padding-top:20px;border-top:1px solid #E2E8F0;">
                <h4 style="font-weight:700;margin-bottom:12px;"><i class="fas fa-history" style="color:#2563EB;"></i> Riwayat Booking</h4>
                <?php if (empty($bookings)): ?>
                    <p style="color:#94A3B8;">Belum ada booking untuk lapangan ini</p>
                <?php else: ?>
                    <?php foreach (array_slice($bookings, -5) as $b): 
                        $user = findOne('users.csv', 'id', $b['user_id']);
                    ?>
                    <div style="border-bottom:1px solid #E2E8F0;padding:10px 0;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;">
                        <div>
                            <p style="font-weight:600;"><?= htmlspecialchars($user['nama_lengkap'] ?? 'User') ?></p>
                            <p style="font-size:13px;color:#64748B;"><?= $b['tanggal'] ?> | <?= $b['jam_mulai'] ?>-<?= $b['jam_selesai'] ?></p>
                        </div>
                        <span class="badge-status <?= $b['status'] == 'confirmed' ? 'badge-tersedia' : 'badge-tidak' ?>">
                            <?= $b['status'] == 'confirmed' ? '✅ Confirmed' : '🟡 Pending' ?>
                        </span>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<footer class="footer">
    <p>🎾 <span class="brand">PADEL Arena</span> — Sistem Reservasi Lapangan Padel UMSIDA</p>
</footer>

</body>
</html>