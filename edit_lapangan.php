<?php
session_start();
require_once 'includes/functions.php';

// CEK LOGIN
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit();
}

// ============================================
// PANGGIL FUNGSI DARI functions.php (BUKAN REDECLARE)
// ============================================
updateExpiredBookings();

$id = $_GET['id'] ?? 0;
$lapanganList = readCSV('lapangan.csv');
$lapangan = null;

foreach ($lapanganList as $l) {
    if (isset($l['id']) && $l['id'] == $id) {
        $lapangan = $l;
        break;
    }
}

if (!$lapangan) {
    header('Location: dashboard_admin.php');
    exit();
}

// AMBIL BOOKING UNTUK LAPANGAN INI
$bookingList = readCSV('booking.csv');
$lapanganBookings = [];
foreach ($bookingList as $b) {
    if (isset($b['lapangan_id']) && $b['lapangan_id'] == $id) {
        $lapanganBookings[] = $b;
    }
}

// JAM YANG TERSEDIA (3 JAM)
$jamTersediaList = ['09:00', '14:00', '20:00'];

// CEK JAM TERPAKAI
$jamTerpakai = [];
$jamDetail = [];
$today = date('Y-m-d');
$now = date('H:i');

foreach ($lapanganBookings as $b) {
    $isActive = in_array($b['status'], ['pending', 'dibayar', 'dikonfirmasi']);
    
    if ($isActive) {
        $jamMulai = $b['jam_mulai'] ?? '';
        $jamSelesai = $b['jam_selesai'] ?? '';
        $tanggal = $b['tanggal'] ?? '';
        
        $isStillValid = true;
        if ($tanggal < $today) {
            $isStillValid = false;
        } elseif ($tanggal == $today && $jamSelesai < $now) {
            $isStillValid = false;
        }
        
        if ($isStillValid) {
            foreach ($jamTersediaList as $jam) {
                if (strpos($jamMulai, $jam) === 0 || $jamMulai == $jam) {
                    $jamTerpakai[] = $jam;
                    $user = findOne('users.csv', 'id', $b['user_id']);
                    $jamDetail[$jam] = [
                        'user' => $user['nama_lengkap'] ?? 'User',
                        'status' => $b['status']
                    ];
                    break;
                }
            }
        }
    }
}

$jamTersedia = array_diff($jamTersediaList, $jamTerpakai);

// PROSES UPDATE
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $jenis = $_POST['jenis'] ?? 'Indoor';
    $harga = $_POST['harga'] ?? 0;
    $status = $_POST['status'] ?? 'tersedia';

    // Proses upload gambar
    $gambar = $lapangan['gambar'] ?? '';
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == UPLOAD_ERR_OK) {
        $file = $_FILES['gambar'];
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed) && $file['size'] <= 2000000) {
            // Hapus gambar lama
            if (!empty($gambar) && file_exists('images/lapangan/' . $gambar)) {
                unlink('images/lapangan/' . $gambar);
            }
            // Upload gambar baru
            $gambar = 'lapangan-' . time() . '.' . $ext;
            $upload_dir = 'images/lapangan/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            move_uploaded_file($file['tmp_name'], $upload_dir . $gambar);
        } else {
            $error = '⚠️ Format gambar tidak valid atau terlalu besar (max 2MB)';
        }
    }

    if (empty($nama) || empty($harga)) {
        $error = '⚠️ Nama dan harga wajib diisi!';
    } elseif (empty($error)) {
        foreach ($lapanganList as &$l) {
            if ($l['id'] == $id) {
                $l['nama_lapangan'] = $nama;
                $l['jenis_lapangan'] = $jenis;
                $l['harga_per_jam'] = $harga;
                $l['status'] = $status;
                $l['gambar'] = $gambar;
                break;
            }
        }
        writeCSV('lapangan.csv', $lapanganList);
        $success = '✅ Lapangan berhasil diupdate!';
        
        // Refresh data
        $lapangan = null;
        foreach ($lapanganList as $l) {
            if ($l['id'] == $id) {
                $lapangan = $l;
                break;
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
    <title>Edit Lapangan - PADEL Arena</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #F0F4FF;
            color: #1E293B;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        .card {
            background: #FFFFFF;
            border-radius: 20px;
            border: 1px solid #E2E8F0;
            padding: 32px;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        }
        .card .back-link {
            color: #2563EB;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            display: inline-block;
            margin-bottom: 16px;
        }
        .card .back-link:hover { text-decoration: underline; }
        .card h1 { font-size: 24px; font-weight: 800; color: #1E293B; }
        .card h1 i { color: #2563EB; margin-right: 10px; }
        .card .subtitle { color: #64748B; font-size: 14px; margin-bottom: 24px; }

        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-weight: 600; font-size: 14px; color: #334155; margin-bottom: 4px; }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid #E2E8F0;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            background: #F8FAFC;
            transition: all 0.3s;
        }
        .form-group input:focus, .form-group select:focus {
            border-color: #2563EB;
            outline: none;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
            background: #FFFFFF;
        }
        .form-group input[type="file"] {
            padding: 8px;
            border: 2px dashed #E2E8F0;
            cursor: pointer;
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
        .btn-danger {
            width: 100%;
            padding: 12px;
            background: #EF4444;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            font-family: 'Inter', sans-serif;
            margin-top: 10px;
        }
        .btn-danger:hover {
            background: #DC2626;
            transform: translateY(-2px);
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

        .preview-image {
            margin-top: 8px;
            max-width: 150px;
            border-radius: 8px;
            border: 1px solid #E2E8F0;
            display: none;
        }
        .current-image {
            margin-bottom: 8px;
        }
        .current-image img {
            max-width: 150px;
            border-radius: 8px;
            border: 1px solid #E2E8F0;
        }
        .current-image .label {
            font-size: 11px;
            color: #94A3B8;
        }

        /* JAM SECTION */
        .jam-section {
            background: #F8FAFC;
            border-radius: 12px;
            padding: 16px 20px;
            margin: 16px 0 20px 0;
            border: 1px solid #E2E8F0;
        }
        .jam-section h3 {
            font-size: 14px;
            font-weight: 700;
            color: #1E293B;
            margin-bottom: 10px;
        }
        .jam-section h3 i { color: #2563EB; margin-right: 8px; }
        .jam-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
        }
        .jam-item {
            padding: 12px;
            text-align: center;
            border-radius: 10px;
            font-weight: 700;
            font-size: 14px;
            border: 2px solid #E2E8F0;
            background: #FFFFFF;
            transition: all 0.3s;
        }
        .jam-item.tersedia {
            border-color: #86EFAC;
            background: #DCFCE7;
            color: #166534;
        }
        .jam-item.terpakai {
            border-color: #FCA5A5;
            background: #FEE2E2;
            color: #991B1B;
        }
        .jam-item .jam-time { font-size: 18px; font-weight: 800; }
        .jam-item .jam-status { font-size: 11px; font-weight: 600; margin-top: 4px; }
        .jam-item .jam-user { font-size: 10px; color: #64748B; margin-top: 2px; }

        .jam-note {
            font-size: 12px;
            color: #94A3B8;
            margin-top: 10px;
            text-align: center;
        }

        .footer {
            text-align: center;
            padding: 16px 0;
            margin-top: 24px;
            color: #94A3B8;
            font-size: 12px;
            border-top: 1px solid #E2E8F0;
        }
        .footer .brand { color: #2563EB; font-weight: 700; }

        @media (max-width: 500px) {
            .jam-grid { grid-template-columns: 1fr; }
            .card { padding: 20px; }
        }
    </style>
</head>
<body>

<div class="card">

    <a href="dashboard_admin.php" class="back-link"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>

    <h1><i class="fas fa-edit"></i> Edit Lapangan</h1>
    <p class="subtitle">Ubah data lapangan dan lihat status jam secara real-time</p>

    <?php if ($error): ?>
        <div class="alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div>
    <?php endif; ?>

    <!-- ============================================ -->
    <!-- REAL-TIME STATUS JAM BOOKING                 -->
    <!-- ============================================ -->
    <div class="jam-section">
        <h3><i class="fas fa-clock"></i> Status Jam Hari Ini</h3>
        <div class="jam-grid">
            <?php foreach ($jamTersediaList as $jam):
                $tersedia = in_array($jam, $jamTersedia);
                $user = isset($jamDetail[$jam]['user']) ? $jamDetail[$jam]['user'] : '';
            ?>
            <div class="jam-item <?= $tersedia ? 'tersedia' : 'terpakai' ?>">
                <div class="jam-time"><?= $jam ?></div>
                <div class="jam-status">
                    <?= $tersedia ? '✅ Tersedia' : '❌ Dibooking' ?>
                </div>
                <?php if (!$tersedia && $user): ?>
                    <div class="jam-user">oleh <?= htmlspecialchars($user) ?></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="jam-note">
            🕐 Tersedia 3 jam: <strong>09:00</strong> | <strong>14:00</strong> | <strong>20:00</strong>
        </div>
    </div>

    <!-- ============================================ -->
    <!-- FORM EDIT LAPANGAN                          -->
    <!-- ============================================ -->
    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label>Nama Lapangan</label>
            <input type="text" name="nama" value="<?= htmlspecialchars($lapangan['nama_lapangan'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label>Jenis Lapangan</label>
            <select name="jenis">
                <option value="Indoor" <?= ($lapangan['jenis_lapangan'] ?? '') == 'Indoor' ? 'selected' : '' ?>>🏠 Indoor</option>
                <option value="Outdoor" <?= ($lapangan['jenis_lapangan'] ?? '') == 'Outdoor' ? 'selected' : '' ?>>🌳 Outdoor</option>
            </select>
        </div>

        <div class="form-group">
            <label>Harga per Jam</label>
            <input type="number" name="harga" value="<?= $lapangan['harga_per_jam'] ?? 0 ?>" required>
        </div>

        <div class="form-group">
            <label>Status</label>
            <select name="status">
                <option value="tersedia" <?= ($lapangan['status'] ?? '') == 'tersedia' ? 'selected' : '' ?>>✅ Tersedia</option>
                <option value="tidak_tersedia" <?= ($lapangan['status'] ?? '') == 'tidak_tersedia' ? 'selected' : '' ?>>❌ Tidak Tersedia</option>
            </select>
        </div>

        <!-- === FOTO LAPANGAN === -->
        <div class="form-group">
            <label>Foto Lapangan</label>
            <?php if (!empty($lapangan['gambar']) && file_exists('images/lapangan/' . $lapangan['gambar'])): ?>
                <div class="current-image">
                    <img src="images/lapangan/<?= $lapangan['gambar'] ?>" alt="Foto Lapangan">
                    <div class="label">📷 Foto saat ini</div>
                </div>
            <?php endif; ?>
            <input type="file" name="gambar" accept="image/*" id="inputGambar">
            <img id="previewGambar" class="preview-image" src="#" alt="Preview">
            <div style="font-size:11px;color:#94A3B8;margin-top:4px;">📎 Format: JPG, PNG, WEBP | Max 2MB (kosongkan jika tidak ingin mengganti)</div>
        </div>

        <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Update Lapangan</button>
    </form>

    <a href="hapus_lapangan.php?id=<?= $id ?>" class="btn-danger" onclick="return confirm('Yakin ingin menghapus lapangan ini?')">
        <i class="fas fa-trash"></i> Hapus Lapangan
    </a>

    <footer class="footer">
        <p>🎾 <span class="brand">PADEL Arena</span> — Sistem Reservasi Lapangan Padel</p>
    </footer>

</div>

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
</script>

</body>
</html>