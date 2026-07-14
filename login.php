<?php
session_start();
require_once 'includes/functions.php';

if (isLoggedIn()) {
    if (isAdmin()) redirect('dashboard_admin.php');
    redirect('dashboard_user.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = '⚠️ Username dan password wajib diisi!';
    } else {
        $users = readCSV('users.csv');
        $user = null;
        foreach ($users as $u) {
            if ($u['username'] == $username && $u['password'] == $password) {
                $user = $u;
                break;
            }
        }
        if (!$user) {
            $error = '❌ Username atau password salah!';
        } else {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['email'] = $user['email'];
            if ($user['role'] == 'admin') redirect('dashboard_admin.php');
            redirect('dashboard_user.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - PADEL Arena</title>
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
        .login-wrapper {
            display: flex;
            max-width: 960px;
            width: 100%;
            background: #FFFFFF;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(37,99,235,0.10);
            overflow: hidden;
        }
        .login-left {
            flex: 1;
            padding: 48px 40px;
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
            color: #FFFFFF;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .login-left .logo { font-size: 32px; font-weight: 900; }
        .login-left .logo i { margin-right: 10px; }
        .login-left h2 { font-size: 28px; font-weight: 700; margin-top: 20px; }
        .login-left p { color: rgba(255,255,255,0.8); margin-top: 8px; line-height: 1.6; }
        .login-left .features { margin-top: 24px; }
        .login-left .features li { list-style: none; padding: 8px 0; display: flex; align-items: center; gap: 12px; color: rgba(255,255,255,0.9); }
        .login-left .features li i { width: 20px; color: #93C5FD; }
        .login-right { flex: 1; padding: 48px 40px; background: #FFFFFF; }
        .login-right h3 { font-size: 24px; font-weight: 700; color: #1E293B; }
        .login-right .subtitle { color: #64748B; font-size: 14px; margin-top: 4px; }
        .form-group { margin-top: 20px; }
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
        .btn-login {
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
            margin-top: 24px;
            font-family: 'Inter', sans-serif;
        }
        .btn-login:hover { background: #1D4ED8; transform: translateY(-2px); box-shadow: 0 8px 25px rgba(37,99,235,0.3); }
        .error-box { background: #FEF2F2; border: 1px solid #FCA5A5; color: #991B1B; padding: 12px 16px; border-radius: 10px; font-size: 14px; margin-bottom: 16px; }
        .register-link { text-align: center; margin-top: 16px; font-size: 14px; color: #64748B; }
        .register-link a { color: #2563EB; font-weight: 600; text-decoration: none; }
        .register-link a:hover { text-decoration: underline; }
        .demo-box {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #E2E8F0;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }
        .demo-btn {
            padding: 10px 12px;
            border: 2px solid #E2E8F0;
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 12px;
            background: #F8FAFC;
        }
        .demo-btn:hover { border-color: #2563EB; background: #EFF6FF; }
        .demo-btn .role { font-weight: 700; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; }
        .demo-btn .role.admin { color: #2563EB; }
        .demo-btn .role.user { color: #059669; }
        .demo-btn .username { font-weight: 600; color: #1E293B; }
        @media (max-width: 768px) {
            .login-wrapper { flex-direction: column; }
            .login-left { padding: 32px 24px; }
            .login-right { padding: 32px 24px; }
            .login-left h2 { font-size: 22px; }
        }
    </style>
</head>
<body>
<div class="login-wrapper">
    <div class="login-left">
        <div class="logo"><i class="fas fa-table-tennis"></i> PADEL Arena</div>
        <h2>Reservasi Lapangan <br>Lebih Mudah</h2>
        <p>Booking lapangan padel dengan cepat dan praktis. Tersedia berbagai pilihan lapangan indoor & outdoor.</p>
        <ul class="features">
            <li><i class="fas fa-check-circle"></i> Booking Real-time</li>
            <li><i class="fas fa-clock"></i> Jadwal Fleksibel</li>
            <li><i class="fas fa-credit-card"></i> Pembayaran Mudah</li>
        </ul>
    </div>
    <div class="login-right">
        <h3>Welcome Back! 👋</h3>
        <p class="subtitle">Login untuk melanjutkan reservasi</p>
        <?php if ($error): ?>
            <div class="error-box"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label><i class="fas fa-user"></i> Username</label>
                <input type="text" name="username" placeholder="Masukkan username" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-lock"></i> Password</label>
                <input type="password" name="password" placeholder="Masukkan password" required>
            </div>
            <button type="submit" class="btn-login"><i class="fas fa-arrow-right"></i> Login</button>
        </form>
        <div class="register-link">
            Belum punya akun? <a href="register.php">Daftar Sekarang</a>
        </div>
        <div class="demo-box">
            <div class="demo-btn" onclick="fillLogin('admin', 'admin123')" style="border-color:#2563EB;">
                <div class="role admin">👑 Admin</div>
                <div class="username">admin</div>
            </div>
            <div class="demo-btn" onclick="fillLogin('user1', 'admin123')" style="border-color:#059669;">
                <div class="role user">👤 User</div>
                <div class="username">user1</div>
            </div>
        </div>
    </div>
</div>
<script>
function fillLogin(username, password) {
    document.querySelector('input[name="username"]').value = username;
    document.querySelector('input[name="password"]').value = password;
}
</script>
</body>
</html>