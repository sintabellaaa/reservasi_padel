<?php
session_start();
require_once 'includes/functions.php';

if (isLoggedIn()) redirect('index.php');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($nama_lengkap) || empty($email) || empty($no_hp) || empty($username) || empty($password)) {
        $error = '⚠️ Semua field wajib diisi!';
    } else {
        $users = readCSV('users.csv');
        foreach ($users as $u) {
            if ($u['username'] == $username) {
                $error = '❌ Username sudah terdaftar!';
                break;
            }
            if ($u['email'] == $email) {
                $error = '❌ Email sudah terdaftar!';
                break;
            }
        }
        
        if (empty($error)) {
            $newId = getLastId('users.csv') + 1;
            $users[] = [
                'id' => $newId,
                'username' => $username,
                'password' => $password,
                'role' => 'user',
                'nama_lengkap' => $nama_lengkap,
                'email' => $email,
                'no_hp' => $no_hp
            ];
            writeCSV('users.csv', $users);
            $success = '✅ Pendaftaran berhasil! Silakan login.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - PADEL Arena</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #F0F4FF;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .register-wrapper {
            display: flex;
            max-width: 960px;
            width: 100%;
            background: #FFFFFF;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(37,99,235,0.10);
            overflow: hidden;
        }
        .register-left {
            flex: 1;
            padding: 48px 40px;
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
            color: #FFFFFF;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .register-left .logo { font-size: 32px; font-weight: 900; }
        .register-left .logo i { margin-right: 10px; }
        .register-left h2 { font-size: 28px; font-weight: 700; margin-top: 20px; }
        .register-left p { color: rgba(255,255,255,0.8); margin-top: 8px; line-height: 1.6; }
        .register-left .features { margin-top: 24px; }
        .register-left .features li { list-style: none; padding: 8px 0; display: flex; align-items: center; gap: 12px; color: rgba(255,255,255,0.9); }
        .register-left .features li i { width: 20px; color: #93C5FD; }
        .register-right { flex: 1; padding: 48px 40px; background: #FFFFFF; }
        .register-right h3 { font-size: 24px; font-weight: 700; color: #1E293B; }
        .register-right .subtitle { color: #64748B; font-size: 14px; margin-top: 4px; }
        .form-group { margin-top: 16px; }
        .form-group label { display: block; font-weight: 600; font-size: 14px; color: #334155; margin-bottom: 6px; }
        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #E2E8F0;
            border-radius: 12px;
            font-size: 14px;
            transition: all 0.3s;
            font-family: 'Inter', sans-serif;
            background: #F8FAFC;
        }
        .form-group input:focus { border-color: #2563EB; outline: none; box-shadow: 0 0 0 3px rgba(37,99,235,0.1); background: #FFFFFF; }
        .btn-register {
            width: 100%;
            padding: 14px;
            background: #2563EB;
            color: #FFFFFF;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 20px;
            font-family: 'Inter', sans-serif;
        }
        .btn-register:hover { background: #1D4ED8; transform: translateY(-2px); box-shadow: 0 8px 25px rgba(37,99,235,0.3); }
        .error-box { background: #FEF2F2; border: 1px solid #FCA5A5; color: #991B1B; padding: 12px 16px; border-radius: 10px; font-size: 14px; margin-bottom: 16px; }
        .success-box { background: #DCFCE7; border: 1px solid #86EFAC; color: #166534; padding: 12px 16px; border-radius: 10px; font-size: 14px; margin-bottom: 16px; }
        .login-link { text-align: center; margin-top: 16px; font-size: 14px; color: #64748B; }
        .login-link a { color: #2563EB; font-weight: 600; text-decoration: none; }
        .login-link a:hover { text-decoration: underline; }
        @media (max-width: 768px) {
            .register-wrapper { flex-direction: column; }
            .register-left { padding: 32px 24px; }
            .register-right { padding: 32px 24px; }
            .register-left h2 { font-size: 22px; }
        }
    </style>
</head>
<body>
<div class="register-wrapper">
    <div class="register-left">
        <div class="logo"><i class="fas fa-table-tennis"></i> PADEL Arena</div>
        <h2>Bergabung Sekarang! 🎾</h2>
        <p>Daftar akun untuk mulai reservasi lapangan padel favoritmu.</p>
        <ul class="features">
            <li><i class="fas fa-check-circle"></i> Booking Real-time</li>
            <li><i class="fas fa-clock"></i> Jadwal Fleksibel</li>
            <li><i class="fas fa-credit-card"></i> Pembayaran Mudah</li>
        </ul>
    </div>
    <div class="register-right">
        <h3>Create Account ✨</h3>
        <p class="subtitle">Daftar untuk mulai reservasi</p>
        <?php if ($error): ?>
            <div class="error-box"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success-box"><i class="fas fa-check-circle"></i> <?= $success ?></div>
            <div style="text-align:center;margin-top:12px;"><a href="login.php" style="color:#2563EB;font-weight:600;text-decoration:none;">Login sekarang →</a></div>
        <?php else: ?>
        <form method="POST">
            <div class="form-group">
                <label><i class="fas fa-user"></i> Nama Lengkap</label>
                <input type="text" name="nama_lengkap" placeholder="Masukkan nama lengkap" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-envelope"></i> Email</label>
                <input type="email" name="email" placeholder="Masukkan email" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-phone"></i> No HP</label>
                <input type="text" name="no_hp" placeholder="Masukkan nomor HP" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-user-tag"></i> Username</label>
                <input type="text" name="username" placeholder="Buat username" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-lock"></i> Password</label>
                <input type="password" name="password" placeholder="Buat password (min 6 karakter)" required>
            </div>
            <button type="submit" class="btn-register"><i class="fas fa-user-plus"></i> Daftar Sekarang</button>
        </form>
        <div class="login-link">
            Sudah punya akun? <a href="login.php">Login</a>
        </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>