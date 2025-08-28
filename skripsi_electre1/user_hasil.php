<?php
session_start();
include 'config.php';
include 'session_check.php';

// Ambil data hasil dari database
// PERUBAHAN 1: Mengurutkan berdasarkan skor tertinggi, bukan peringkat.
$query_hasil = "SELECT h.*, a.nama_produk, a.harga 
                FROM hasil h 
                JOIN alternatif a ON h.id_alternatif = a.id 
                ORDER BY h.skor DESC"; // Diurutkan berdasarkan skor tertinggi
$result_hasil = $conn->query($query_hasil);

if (!$result_hasil || $result_hasil->num_rows === 0) {
    $error_message = "Belum ada hasil perhitungan. Silakan lakukan perhitungan ELECTRE terlebih dahulu.";
}

// Fungsi format rupiah jika belum ada
if (!function_exists('format_rupiah')) {
    function format_rupiah($angka){
        $hasil_rupiah = "Rp " . number_format($angka, 0, ',', '.');
        return $hasil_rupiah;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Hasil Peringkat Laptop Terbaik</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Poppins', sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .main-content {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin: 40px auto;
            max-width: 1000px;
            padding: 40px;
        }
        .page-title { 
            color: #667eea; 
            font-weight: 700; 
        }
        .card { 
            border: none; 
            border-radius: 15px; 
            box-shadow: 0 4px 25px rgba(0,0,0,0.08); 
        }
        .card-header { 
            background-color: #5D3EBC; 
            color: white; 
            font-weight: 600;
            border-radius: 15px 15px 0 0;
        }
        .trophy-icon { 
            font-size: 3rem; 
            color: #ffc107; 
        }
        .rank-badge { 
            font-size: 1.2rem; 
            font-weight: 700;
            width: 50px;
            height: 50px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .table-hover tbody tr:hover {
            background-color: #f8f9fa;
        }
        .btn-primary { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            border: none; 
        }
    </style>
</head>
<body>
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="page-title mb-0"><i class="fas fa-trophy"></i> Hasil Peringkat Laptop Terbaik</h1>
            <a href="admin_dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
            </a>
        </div>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> <?= $error_message ?>
                <br><a href="process_electre_new.php" class="btn btn-primary mt-2">Lakukan Perhitungan ELECTRE</a>
            </div>
        <?php else: ?>
            
            <?php 
            $result_hasil->data_seek(0); // Reset pointer
            $laptop_terbaik = $result_hasil->fetch_assoc();
            ?>
            <div class="card text-center mb-4 bg-light border-warning">
                <div class="card-body p-4">
                    <i class="fas fa-trophy trophy-icon mb-3"></i>
                    <h3 class="card-title">🏆 Rekomendasi Utama</h3>
                    <h4 class="display-6 fw-normal text-primary"><?= htmlspecialchars($laptop_terbaik['nama_produk']) ?></h4>
                    <p class="mb-0">Peringkat #1 dengan Skor <?= $laptop_terbaik['skor'] ?></p>
                    <p class="text-muted">Harga: <?= format_rupiah($laptop_terbaik['harga']) ?></p>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="fas fa-list-ol"></i> Daftar Peringkat Lengkap</div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped">
                            <thead class="table-dark">
                                <tr>
                                    <th class="text-center">Peringkat</th>
                                    <th>Nama Laptop</th>
                                    <th class="text-center">Skor ELECTRE</th>
                                    <th class="text-end">Harga</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $result_hasil->data_seek(0); // Reset pointer
                                // PERUBAHAN 3: Buat variabel counter untuk peringkat tampilan
                                $peringkat_tampilan = 1; 
                                while ($row = $result_hasil->fetch_assoc()): 
                                    $badge_class = '';
                                    // PERUBAHAN 4: Gunakan counter untuk menentukan warna badge
                                    if ($peringkat_tampilan == 1) $badge_class = 'bg-warning text-dark';
                                    elseif ($peringkat_tampilan == 2) $badge_class = 'bg-secondary';
                                    elseif ($peringkat_tampilan == 3) $badge_class = 'bg-info';
                                    else $badge_class = 'bg-light text-dark';
                                ?>
                                <tr>
                                    <td class="text-center">
                                        <span class="badge <?= $badge_class ?> rank-badge">
                                            <?= $peringkat_tampilan ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($row['nama_produk']) ?></strong>
                                        <?php if ($peringkat_tampilan == 1): ?>
                                            <i class="fas fa-crown text-warning ms-2"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="fw-bold"><?= $row['skor'] ?></span>
                                    </td>
                                    <td class="text-end">
                                        <?= format_rupiah($row['harga']) ?>
                                    </td>
                                </tr>
                                <?php 
                                // PERUBAHAN 7: Tambah nilai counter di setiap perulangan
                                $peringkat_tampilan++; 
                                endwhile; 
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="text-center mt-4">
                <a href="process_electre_new.php" class="btn btn-primary me-2">
                    <i class="fas fa-calculator"></i> Hitung Ulang
                </a>
                <a href="daftar_alternatif.php" class="btn btn-info">
                    <i class="fas fa-table"></i> Lihat Data Alternatif
                </a>
            </div>

        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>