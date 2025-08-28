<?php
session_start();
include 'config.php';

// Pastikan user login dengan role 'user'
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit;
}
$username = $_SESSION['username'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard User - Sistem ELECTRE</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  <style>
    :root {
      --primary: #667eea;
      --secondary: #764ba2;
      --light-bg: #f8f9fa;
      --dark-text: #333;
    }
    body { font-family: Poppins, sans-serif; background: var(--light-bg); }
    .sidebar {
      width: 260px; height: 100vh; position: fixed; top:0; left:0;
      background: #fff; box-shadow: 0 4px 10px rgba(0,0,0,.1);
    }
    .sidebar-header { padding: 25px; text-align:center; background: linear-gradient(135deg,var(--primary),var(--secondary)); color:white; }
    .sidebar-header h4 { margin:0; font-weight:700; }
    .menu a { display:block; padding:12px 20px; color:var(--dark-text); text-decoration:none; }
    .menu a:hover, .menu a.active { background: var(--light-bg); color:var(--primary); font-weight:600; }
    .main { margin-left:260px; padding:25px; }
    .card { border:none; border-radius:15px; box-shadow: 0 4px 10px rgba(0,0,0,.08); }
  </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
  <div class="sidebar-header">
    <h4><i class="fas fa-user-graduate"></i> User Panel</h4>
    <small>Sistem ELECTRE</small>
  </div>
  <div class="menu">
    <a href="user_dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a>
    <a href="user_kuesioner.php"><i class="fas fa-clipboard-list"></i> Isi Kuesioner</a>
    <a href="user_hasil.php"><i class="fas fa-laptop"></i> Hasil Laptop</a>
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
</div>

<!-- Main Content -->
<div class="main">
  <div class="card p-4 mb-4">
    <h3>Selamat Datang, <?= htmlspecialchars($username) ?> 👋</h3>
    <p class="text-muted">Gunakan menu di sebelah kiri untuk mengisi kuesioner atau melihat hasil rekomendasi laptop.</p>
  </div>

  <div class="row">
    <div class="col-md-6">
      <div class="card p-4">
        <h5><i class="fas fa-clipboard-list text-primary"></i> Isi Kuesioner</h5>
        <p>Isi pertanyaan tentang preferensi laptop kamu, lalu sistem akan menghitung bobot otomatis.</p>
        <a href="user_kuesioner.php" class="btn btn-primary">Mulai Isi</a>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card p-4">
        <h5><i class="fas fa-laptop text-success"></i> Hasil Rekomendasi</h5>
        <p>Lihat laptop terbaik sesuai kriteria & bobot hasil perhitungan ELECTRE.</p>
        <a href="user_hasil.php" class="btn btn-success">Lihat Hasil</a>
      </div>
    </div>
  </div>
</div>

</body>
</html>
