<?php
session_start();
include 'config.php';
include 'session_check.php';

// Redirect berdasarkan status login
if (is_logged_in()) {
    if (is_admin()) {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: dashboard_user.php");
    }
    exit;
} else {
    header("Location: login.php");
    exit;
}

// Jika sampai sini, ambil data laptop untuk ditampilkan
$result = $conn->query("SELECT * FROM alternatif ORDER BY id DESC LIMIT 10");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>SPK Pemilihan Laptop Mid-Range</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet" />
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f9f9f9;
            margin: 0; padding: 0;
        }
        header {
            background: #34495E;
            color: white;
            padding: 20px;
            text-align: center;
        }
        .header-menu {
            text-align: right;
            margin: 10px 20px;
        }
        .header-menu a {
            color: white;
            text-decoration: none;
            background: #E67E22;
            padding: 10px 15px;
            border-radius: 5px;
            margin-left: 10px;
            font-weight: 600;
        }
        .header-menu a:hover {
            background: #D35400;
        }
        .container {
            width: 90%;
            margin: 20px auto;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 20px;
        }
        .card {
            background: white;
            width: 280px;
            padding: 15px;
            border-radius: 10px;
            box-shadow: 0 6px 15px rgba(0,0,0,0.1);
            text-align: center;
        }
        .card img {
            max-width: 100%;
            border-radius: 8px;
            height: 150px;
            object-fit: contain;
        }
        .card h3 {
            margin: 15px 0 5px;
        }
        .card p {
            margin: 5px 0;
            color: #E67E22;
            font-weight: 700;
            font-size: 18px;
        }
        .btn {
            display: inline-block;
            background: #34495E;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 10px;
            font-weight: 600;
        }
        .btn:hover {
            background: #2C3E50;
        }
    </style>
</head>
<body>
<header>
    <h1>Sistem Pendukung Keputusan Pemilihan Laptop Mid-Range</h1>
    <div class="header-menu">
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="dashboard_user.php">Dashboard</a>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Daftar</a>
        <?php endif; ?>
    </div>
</header>

<div class="container">
    <?php if ($result && $result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="card">
                <img src="assets/laptop-icon.png" alt="Laptop" style="width: 100px; height: 100px;" />
                <h3><?php echo htmlspecialchars($row['nama_produk']); ?></h3>
                <p>Harga: <?php echo format_rupiah($row['harga']); ?></p>
                <p>RAM: <?php echo htmlspecialchars($row['ukuran_ram']); ?> GB</p>
                <p>Core: <?php echo htmlspecialchars($row['jumlah_core']); ?> Core</p>
                <p>GPU: <?php echo htmlspecialchars($row['tipe_gpu']); ?></p>
                <p>Layar: <?php echo htmlspecialchars($row['ukuran_layar']); ?>" <?php echo htmlspecialchars($row['resolusi_layar']); ?></p>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="card">
            <h3>Belum Ada Data Laptop</h3>
            <p>Silakan login sebagai admin untuk menambahkan data laptop.</p>
            <a href="login.php" class="btn">Login</a>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
