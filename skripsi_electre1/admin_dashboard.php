<?php
session_start();

// 1. KONFIGURASI & KEAMANAN
// =================================================================
include 'config.php';
include 'session_check.php'; // Pastikan file ini berisi fungsi get_message_from_url() atau pindahkan fungsinya ke sini

// Pastikan hanya user dengan role 'admin' yang bisa mengakses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}


// 2. PENGAMBILAN DATA DARI DATABASE
// =================================================================

// Ambil semua statistik dalam satu query untuk efisiensi
// **PERBAIKAN 1: Mengganti 'nilai_transformasi' menjadi 'nilai' dan menggunakan COUNT DISTINCT**
$query_stats = "SELECT
    (SELECT COUNT(*) FROM kriteria) as total_kriteria,
    (SELECT COUNT(*) FROM alternatif) as total_alternatif,
    (SELECT COUNT(DISTINCT id_alternatif) FROM nilai) as total_nilai,
    (SELECT COUNT(*) FROM hasil) as total_hasil";

$stats_result = $conn->query($query_stats);
// Tambahkan pengecekan untuk memastikan query berhasil sebelum fetch
if ($stats_result === false) {
    die("Error pada query statistik: " . $conn->error);
}
$stats = $stats_result->fetch_assoc();


// Ambil data terbaru untuk ditampilkan di dashboard
$kriteria_terbaru = $conn->query("SELECT * FROM kriteria ORDER BY id DESC LIMIT 3");
$alternatif_terbaru = $conn->query("SELECT * FROM alternatif ORDER BY id DESC LIMIT 3");
// **PERBAIKAN 2: Mengganti a.nama menjadi a.nama_produk**
$hasil_terbaru = $conn->query("
    SELECT h.peringkat, a.nama_produk as nama_alternatif
    FROM hasil h
    JOIN alternatif a ON h.id_alternatif = a.id
    ORDER BY h.peringkat ASC
    LIMIT 3
");

// Ambil username dengan logika yang lebih rapi
if (isset($_SESSION['username'])) {
    $username = $_SESSION['username'];
} else {
    // Jika username tidak ada di session, coba ambil dari database
    $stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $username = $result->fetch_assoc()['name'];
        $_SESSION['username'] = $username; // Simpan ke session agar tidak query lagi
    } else {
        $username = 'Admin'; // Fallback jika user tidak ditemukan
    }
    $stmt->close();
}


// 3. PENGELOLAAN PESAN (ALERT)
// =================================================================
// Diasumsikan fungsi ini ada di session_check.php
// Jika tidak ada, ganti dengan baris di bawahnya
// $messages = get_message_from_url();
// $success = $messages['success'];
// $error = $messages['error'];
$success = $_GET['success'] ?? null;
$error = $_GET['error'] ?? null;

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistem ELECTRE</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --light-bg: #f8f9fa;
            --white-color: #fff;
            --dark-text: #333;
            --light-text: #666;
            --shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light-bg);
            margin: 0;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* --- Sidebar --- */
        .sidebar {
            width: 280px;
            background: var(--white-color);
            box-shadow: var(--shadow);
            position: fixed;
            height: 100%;
            overflow-y: auto;
            z-index: 1000;
        }

        .sidebar-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: var(--white-color);
            padding: 30px 20px;
            text-align: center;
        }
        .sidebar-title { font-size: 1.5rem; font-weight: 700; margin-bottom: 5px; }
        .sidebar-subtitle { font-size: 0.9rem; opacity: 0.9; }

        .sidebar-menu { padding: 20px 0; }
        .menu-section { margin-bottom: 20px; }
        .menu-section-title {
            color: var(--primary-color);
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            padding: 0 20px 10px;
        }
        .menu-item {
            display: block;
            padding: 12px 20px;
            color: var(--dark-text);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        .menu-item:hover, .menu-item.active {
            background: var(--light-bg);
            color: var(--primary-color);
            border-left-color: var(--primary-color);
        }
        .menu-item i { width: 20px; margin-right: 10px; text-align: center; }

        /* --- Main Content --- */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
        }

        .content-header {
            background: var(--white-color);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }
        .welcome-text { color: var(--primary-color); font-size: 1.8rem; font-weight: 700; margin-bottom: 5px; }
        .user-info { color: var(--light-text); font-size: 1rem; }
        
        /* --- Cards --- */
        .stats-grid, .recent-data {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card, .recent-card {
            background: var(--white-color);
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--shadow);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }

        .stat-icon { font-size: 2.5rem; margin-bottom: 15px; text-align: center; }
        .stat-number { font-size: 2.2rem; font-weight: 700; color: var(--primary-color); text-align: center; }
        .stat-label { color: var(--light-text); font-weight: 600; text-align: center; }
        
        .recent-title { color: var(--primary-color); font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; }
        .recent-title i { margin-right: 10px; }
        .recent-item { background: var(--light-bg); border-radius: 10px; padding: 15px; margin-bottom: 10px; }
        .recent-item:last-child { margin-bottom: 0; }

        /* --- Responsive --- */
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); transition: transform 0.3s ease; }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; }
        }
        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); }
        }
    </style>
</head>
<body>

<div class="dashboard-container">
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-subtitle">Sistem Pendukung Keputusan</div>
             <div class="sidebar-title"><i class="fas fa-sitemap"></i> LAPTOP</div>
        </div>
        
        <nav class="sidebar-menu">
            <div class="menu-section">
                <div class="menu-section-title">Manajemen Data</div>
                <a href="kriteria.php" class="menu-item"><i class="fas fa-list-check"></i> Kriteria</a>
                <a href="view_input_alternatif.php" class="menu-item"><i class="fas fa-laptop"></i> Alternatif Laptop</a>
                <a href="daftar_alternatif.php" class="menu-item"><i class="fas fa-table"></i> Daftar Alternatif</a>
                <a href="transformasi.php" class="menu-item"><i class="fas fa-exchange-alt"></i> Transformasi Nilai</a>
            </div>
            
            <div class="menu-section">
                <div class="menu-section-title">Perhitungan</div>
                <a href="process_electre_new.php" class="menu-item"><i class="fas fa-calculator"></i> Proses ELECTRE</a>
                <a href="hasil_final_electre_new.php" class="menu-item"><i class="fas fa-trophy"></i> Hasil Akhir</a>
            </div>
            
            <div class="menu-section">
                <div class="menu-section-title">Sistem</div>
                <a href="tambah_admin.php" class="menu-item"><i class="fas fa-user-plus"></i> Tambah User</a>
                <a href="logout.php" class="menu-item"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </nav>
    </aside>

    <main class="main-content">
        <header class="content-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="welcome-text">Dashboard Admin</h1>
                    <p class="user-info mb-0">Selamat datang kembali, <strong><?= htmlspecialchars($username) ?></strong>!</p>
                </div>
                <div>
                    <span class="text-muted fw-bold"><?= date('d F Y') ?></span>
                </div>
            </div>
        </header>

        <?php if ($success): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon text-primary"><i class="fas fa-list-check"></i></div>
                <div class="stat-number"><?= $stats['total_kriteria'] ?></div>
                <div class="stat-label">Total Kriteria</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon text-success"><i class="fas fa-laptop"></i></div>
                <div class="stat-number"><?= $stats['total_alternatif'] ?></div>
                <div class="stat-label">Total Laptop</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon text-warning"><i class="fas fa-table"></i></div>
                <div class="stat-number"><?= $stats['total_nilai'] ?></div>
                <div class="stat-label">Nilai Ditransformasi</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon text-info"><i class="fas fa-trophy"></i></div>
                <div class="stat-number"><?= $stats['total_hasil'] ?></div>
                <div class="stat-label">Hasil Ranking</div>
            </div>
        </section>
        
        <section class="recent-data">
            <div class="recent-card">
                 <h5 class="recent-title"><i class="fas fa-list-check"></i> Kriteria Terbaru</h5>
                 <?php if($kriteria_terbaru && $kriteria_terbaru->num_rows > 0) while($row = $kriteria_terbaru->fetch_assoc()): ?>
                    <div class="recent-item"><strong><?= htmlspecialchars($row['nama']) ?></strong> (Bobot: <?= $row['bobot_final'] ?>)</div>
                 <?php endwhile; ?>
            </div>
            <div class="recent-card">
                 <h5 class="recent-title"><i class="fas fa-laptop"></i> Laptop Terbaru</h5>
                 <?php if($alternatif_terbaru && $alternatif_terbaru->num_rows > 0) while($row = $alternatif_terbaru->fetch_assoc()): ?>
                    <div class="recent-item"><strong><?= htmlspecialchars($row['nama_produk']) ?></strong></div>
                 <?php endwhile; ?>
            </div>
            <div class="recent-card">
                 <h5 class="recent-title"><i class="fas fa-trophy"></i> Peringkat Teratas</h5>
                 <?php if($hasil_terbaru && $hasil_terbaru->num_rows > 0) while($row = $hasil_terbaru->fetch_assoc()): ?>
                    <div class="recent-item"><strong>#<?= $row['peringkat'] ?></strong> - <?= htmlspecialchars($row['nama_alternatif']) ?></div>
                 <?php endwhile; ?>
            </div>
        </section>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
