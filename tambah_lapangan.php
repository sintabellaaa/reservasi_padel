<?php
session_start();
require_once 'includes/functions.php';

// CEK LOGIN - HARUS ADMIN
if (!isLoggedIn() || !isAdmin()) {
    redirect('login.php');
}

$error = '';
$success = '';

// ============================================
// PROSES TAMBAH LAPANGAN
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lapangan = trim($_POST['nama_lapangan'] ?? '');
    $jenis_lapangan = $_POST['jenis_lapangan'] ?? 'Indoor';
    $harga_per_jam = $_POST['harga_per_jam'] ?? 0;
    $status = $_POST['status'] ?? 'tersedia';
    
    // Validasi
    if (empty($nama_lapangan) || empty($harga_per_jam)) {
        $error = '⚠️ Nama lapangan dan harga wajib diisi!';
    } else {
        // Proses upload gambar
        $gambar = '';
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == UPLOAD_ERR_OK) {
            $file = $_FILES['gambar'];
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (!in_array($ext, $allowed)) {
                $error = '❌ Format gambar tidak didukung. Gunakan JPG, PNG, atau WEBP.';
            } elseif ($file['size'] > 2000000) {
                $error = '❌ Ukuran gambar terlalu besar. Maksimal 2MB.';
            } else {
                // Buat nama file unik
                $gambar = 'lapangan-' . time() . '.' . $ext;
                $upload_dir = 'images/lapangan/';
                
                // Buat folder jika belum ada
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                // Pindahkan file
                if (move_uploaded_file($file['tmp_name'], $upload_dir . $gambar)) {
                    // Upload berhasil
                } else {
                    $error = '❌ Gagal mengupload gambar.';
                }
            }
        }
        
        // Jika tidak ada error, simpan data
        if (empty($error)) {
            $lapanganList = readCSV('lapangan.csv');
            $newId = getLastId('lapangan.csv') + 1;
            
            $lapanganList[] = [
                'id' => $newId,
                'nama_lapangan' => $nama_lapangan,
                'jenis_lapangan' => $jenis_lapangan,
                'harga_per_jam' => $harga_per_jam,
                'status' => $status,
                'gambar' => $gambar
            ];
            writeCSV('lapangan.csv', $lapanganList);
            $success = '✅ Lapangan berhasil ditambahkan!';
            
            // Reset form
            $nama_lapangan = '';
            $jenis_lapangan = 'Indoor';
            $harga_per_jam = '';
            $status = 'tersedia';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Lapangan - PADEL Arena</title>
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
        
        /* MAIN */
        .main {
            max-width: 700px;
            margin: 30px auto;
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
        
        /* CARD */
        .card {
            background: #FFFFFF;
            border-radius: 20px;
            border: 1px solid #E2E8F0;
            padding: 32px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        }
        .card .title {
            font-size: 24px;
            font-weight: 800;
            color: #1E293B;
            margin-bottom: 8px;
        }
        .card .title i { color: #2563EB; margin-right: 10px; }
        .card .subtitle {
            color: #64748B;
            font-size: 14px;
            margin-bottom: 24px;
        }
        
        /* FORM */
        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 14px;
            color: #334155;
            margin-bottom: 4px;
        }
        .form-group label .required {
            color: #EF4444;
        }
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid #E2E8F0;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            background: #F8FAFC;
            transition: all 0.3s;
        }
        .form-group input:focus,
        .form-group select:focus {
            border-color: #2563EB;
            outline: none;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
            background: #FFFFFF;
        }
        .form-group input[type="file"] {
            padding: 12px;
            border: 2px dashed #E2E8F0;
            background: #F8FAFC;
            cursor: pointer;
        }
        .form-group input[type="file"]:hover {
            border-color: #2563EB;
            background: #EFF6FF;
        }
        .form-group .help {
            font-size: 12px;
            color: #94A3B8;
            margin-top: 4px;
        }
        .form-group .preview-image {
            margin-top: 10px;
            max-width: 200px;
            border-radius: 10px;
            border: 1px solid #E2E8F0;
            display: none;
        }
        
        .btn-submit {
            width: 100%;
            padding: 12px;
            background: #2563EB;
            color: #FFFFFF;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            font-family: 'Inter', sans-serif;
        }
        .btn-submit:hover {
            background: #1D4ED8;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(37,99,235,0.3);
        }
        
        .btn-submit:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .alert-success {
            background: #DCFCE7;
            border: 1px solid #86EFAC;
            color: #166534;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 16px;
        }
        .alert-error {
            background: #FEF2F2;
            border: 1px solid #FCA5A5;
            color: #991B1B;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 16px;
        }
        
        .btn-back-dash {
            display: inline-block;
            margin-top: 12px;
            color: #2563EB;
            text-decoration: none;
            font-weight: 600;
        }
        .btn-back-dash:hover { text-decoration: underline; }
        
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
        
        /* Responsive */
        @media (max-width: 600px) {
            .card { padding: 20px; }
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="container">
        <a href="index.php" class="logo"><i class="fas fa-table-tennis"></i> PADEL<span>Arena</span></a>
        <div class="nav-links">
            <a href="dashboard_admin.php"><i class="fas fa-th-large"></i> Dashboard</a>
            <a href="index.php"><i class="fas fa-home"></i> Home</a>
            <span style="color:#64748B;font-size:14px;">👑 <?= $_SESSION['nama_lengkap'] ?? '' ?></span>
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
</nav>

<!-- MAIN -->
<div class="main">

    <a href="dashboard_admin.php" class="back-link"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>

    <div class="card">
        <div class="title"><i class="fas fa-plus-circle"></i> Tambah Lapangan Baru</div>
        <p class="subtitle">Tambahkan lapangan padel baru ke sistem dengan foto</p>

        <!-- ALERT -->
        <?php if ($error): ?>
            <div class="alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div>
            <div style="text-align:center;margin-top:12px;">
                <a href="tambah_lapangan.php" class="btn-back-dash"><i class="fas fa-plus"></i> Tambah Lagi</a>
                <span style="color:#94A3B8;margin:0 12px;">|</span>
                <a href="dashboard_admin.php" class="btn-back-dash"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
            </div>
        <?php else: ?>
        
        <!-- FORM -->
        <form method="POST" enctype="multipart/form-data" id="formLapangan">
            <!-- Nama Lapangan -->
            <div class="form-group">
                <label>Nama Lapangan <span class="required">*</span></label>
                <input type="text" name="nama_lapangan" placeholder="Contoh: Lapangan Padel A" required>
            </div>

            <!-- Jenis Lapangan -->
            <div class="form-group">
                <label>Jenis Lapangan <span class="required">*</span></label>
                <select name="jenis_lapangan" required>
                    <option value="Indoor">🏠 Indoor</option>
                    <option value="Outdoor">🌳 Outdoor</option>
                </select>
            </div>

            <!-- Harga -->
            <div class="form-group">
                <label>Harga per Jam <span class="required">*</span></label>
                <input type="number" name="harga_per_jam" placeholder="Contoh: 150000" required>
                <div class="help">Masukkan harga dalam Rupiah (tanpa titik atau koma)</div>
            </div>

            <!-- Status -->
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="tersedia">✅ Tersedia</option>
                    <option value="tidak_tersedia">❌ Tidak Tersedia</option>
                </select>
            </div>

            <!-- Upload Gambar -->
            <div class="form-group">
                <label><i class="fas fa-image"></i> Foto Lapangan</label>
                <input type="file" name="gambar" accept="image/*" id="inputGambar">
                <div class="help">📎 Format: JPG, PNG, WEBP | Max 2MB</div>
                <img id="previewGambar" class="preview-image" src="#" alt="Preview">
            </div>

            <!-- Submit -->
            <button type="submit" class="btn-submit" id="btnSubmit">
                <i class="fas fa-save"></i> Simpan Lapangan
            </button>
        </form>

        <a href="dashboard_admin.php" class="btn-back-dash" style="display:block;text-align:center;margin-top:16px;">
            <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
        </a>

        <?php endif; ?>
    </div>
</div>

<!-- ============================================ -->
<!-- PREVIEW GAMBAR SEBELUM UPLOAD               -->
<!-- ============================================ -->
<script>
document.getElementById('inputGambar').addEventListener('change', function(e) {
    const preview = document.getElementById('previewGambar');
    const file = this.files[0];
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(event) {
            preview.src = event.target.result;
            preview.style.display = 'block';
        }
        reader.readAsDataURL(file);
    } else {
        preview.style.display = 'none';
    }
});

// Validasi file size
document.getElementById('formLapangan').addEventListener('submit', function(e) {
    const fileInput = document.getElementById('inputGambar');
    const file = fileInput.files[0];
    
    if (file && file.size > 2000000) {
        e.preventDefault();
        alert('❌ Ukuran gambar terlalu besar! Maksimal 2MB.');
        return false;
    }
});
</script>

<footer class="footer">
    <p>🎾 <span class="brand">PADEL Arena</span> — Sistem Reservasi Lapangan Padel UMSIDA</p>
</footer>

</body>
</html>