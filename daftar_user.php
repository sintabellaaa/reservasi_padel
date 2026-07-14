<?php
session_start();
require_once 'includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('login.php');
}

$users = readCSV('users.csv');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar User - PADEL Arena</title>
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
        
        .main { max-width: 1200px; margin: 24px auto; padding: 0 24px; }
        .back-link { color: #2563EB; text-decoration: none; font-weight: 600; display: inline-block; margin-bottom: 20px; }
        .back-link:hover { text-decoration: underline; }
        
        .card {
            background: #FFFFFF;
            border-radius: 20px;
            border: 1px solid #E2E8F0;
            padding: 24px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        }
        .card .title { font-size: 20px; font-weight: 800; color: #1E293B; margin-bottom: 16px; }
        .card .title i { color: #2563EB; margin-right: 10px; }
        
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { text-align: left; padding: 12px 16px; background: #F8FAFC; font-weight: 700; color: #64748B; border-bottom: 2px solid #E2E8F0; }
        td { padding: 12px 16px; border-bottom: 1px solid #E2E8F0; }
        tr:hover { background: #F8FAFC; }
        .badge-role {
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-admin { background: #DBEAFE; color: #1E40AF; }
        .badge-user { background: #DCFCE7; color: #166534; }
        .badge-pemilik { background: #FEF3C7; color: #92400E; }
        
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
            <a href="dashboard_admin.php"><i class="fas fa-th-large"></i> Dashboard</a>
            <span style="color:#64748B;font-size:14px;">👑 <?= $_SESSION['nama_lengkap'] ?? '' ?></span>
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
</nav>

<div class="main">
    <a href="dashboard_admin.php" class="back-link"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>

    <div class="card">
        <div class="title"><i class="fas fa-users"></i> Daftar User</div>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; foreach ($users as $u): ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><strong><?= htmlspecialchars($u['nama_lengkap']) ?></strong></td>
                        <td><?= htmlspecialchars($u['username']) ?></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td>
                            <span class="badge-role <?= $u['role'] == 'admin' ? 'badge-admin' : ($u['role'] == 'pemilik' ? 'badge-pemilik' : 'badge-user') ?>">
                                <?= $u['role'] ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p style="margin-top:12px;color:#64748B;font-size:13px;">Total: <?= count($users) ?> user</p>
    </div>
</div>

<footer class="footer">
    <p>🎾 <span style="color:#2563EB;font-weight:700;">PADEL Arena</span> — Sistem Reservasi Lapangan Padel</p>
</footer>

</body>
</html>