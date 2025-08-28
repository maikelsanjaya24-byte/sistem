<?php
session_start();
include 'config.php';

// Pastikan user admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// =================================================================
// SEMUA PROSES LOGIKA
// =================================================================

// [MODIFIKASI] Proses Update Bobot dari Kuesioner dengan Normalisasi
if (isset($_GET['update_dari_kuesioner'])) {
    try {
        // Langkah 1: Ambil total skor untuk setiap sub-kriteria dan simpan di array sementara
        $sql_jawaban = "SELECT sub_kriteria, SUM(skor) as total_skor FROM jawaban_kuesioner GROUP BY sub_kriteria";
        $result_jawaban = $conn->query($sql_jawaban);

        if ($result_jawaban->num_rows > 0) {
            $skor_kriteria = [];
            $grand_total_semua_skor = 0;

            while ($row = $result_jawaban->fetch_assoc()) {
                $skor_kriteria[$row['sub_kriteria']] = $row['total_skor'];
                // Langkah 2: Hitung total keseluruhan skor untuk normalisasi
                $grand_total_semua_skor += $row['total_skor'];
            }

            if ($grand_total_semua_skor == 0) {
                throw new Exception("Total skor dari semua kuesioner adalah nol, normalisasi tidak dapat dilakukan.");
            }

            $kriteria_mapping = [
                'Jumlah Core' => 'C1 - Jumlah Core', 'Base Clock Speed' => 'C2 - Base Clock Speed',
                'Max Turbo Speed' => 'C3 - Max Turbo Speed', 'Tipe GPU' => 'C4 - Tipe GPU',
                'Memori GPU' => 'C5 - Memori GPU', 'Vendor GPU' => 'C4 - Tipe GPU', 'VRAM GPU' => 'C5 - Memori GPU',
                'Ukuran RAM' => 'C6 - Ukuran RAM', 'Tipe RAM' => 'C7 - Tipe RAM',
                'Penyimpanan' => 'C8 - Penyimpanan', 'Ukuran Layar' => 'C9 - Ukuran Layar',
                'Resolusi Layar' => 'C10 - Resolusi Layar', 'Jenis Layar' => 'C11 - Jenis Layar',
                'Baterai' => 'C12 - Baterai', 'Harga' => 'C13 - Harga'
            ];

            $conn->query("UPDATE kriteria SET bobot_final = 0");

            // Langkah 3: Hitung bobot normalisasi dan update database
            $stmt_update = $conn->prepare("UPDATE kriteria SET bobot_final = ? WHERE nama = ?");
            foreach ($skor_kriteria as $sub_kriteria => $total_skor) {
                $bobot_normalisasi = $total_skor / $grand_total_semua_skor;
                
                if (isset($kriteria_mapping[$sub_kriteria])) {
                    $nama_kriteria_db = $kriteria_mapping[$sub_kriteria];
                    $stmt_update->bind_param("ds", $bobot_normalisasi, $nama_kriteria_db);
                    $stmt_update->execute();
                }
            }
            $stmt_update->close();
            header("Location: kriteria.php?success=Bobot berhasil dinormalisasi dari hasil kuesioner!");

        } else {
            header("Location: kriteria.php?error=Tidak ada data di kuesioner untuk dihitung.");
        }
    } catch (Exception $e) {
        header("Location: kriteria.php?error=Terjadi error: " . urlencode($e->getMessage()));
    }
    exit;
}

// Proses Tambah & Update Data manual
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ... (kode ini tidak diubah) ...
    $nama = $_POST['nama'];
    $bobot = $_POST['bobot'];
    if (isset($_POST['id']) && !empty($_POST['id'])) {
        $id = $_POST['id'];
        $stmt = $conn->prepare("UPDATE kriteria SET nama = ?, bobot_final = ? WHERE id = ?");
        $stmt->bind_param("sdi", $nama, $bobot, $id);
        $pesan = "Data berhasil diperbarui";
    } else {
        $stmt = $conn->prepare("INSERT INTO kriteria (nama, bobot_final) VALUES (?, ?)");
        $stmt->bind_param("sd", $nama, $bobot);
        $pesan = "Data berhasil disimpan";
    }
    if ($stmt->execute()) {
        header("Location: kriteria.php?success=" . urlencode($pesan));
    } else {
        header("Location: kriteria.php?error=" . urlencode("Gagal memproses data: " . $stmt->error));
    }
    $stmt->close();
    exit;
}

// Proses Hapus Satu Data
if (isset($_GET['hapus'])) {
    // ... (kode ini tidak diubah) ...
    $id_hapus = intval($_GET['hapus']);
    $stmt = $conn->prepare("DELETE FROM kriteria WHERE id = ?");
    $stmt->bind_param("i", $id_hapus);
    if ($stmt->execute()) { header("Location: kriteria.php?success=Data berhasil dihapus"); }
    else { header("Location: kriteria.php?error=Gagal menghapus data: " . $stmt->error); }
    $stmt->close();
    exit;
}

// Proses Hapus Semua Data
if (isset($_GET['hapus_semua'])) {
    // ... (kode ini tidak diubah) ...
    $conn->query("SET FOREIGN_KEY_CHECKS=0");
    $conn->query("TRUNCATE TABLE nilai_transformasi");
    $conn->query("TRUNCATE TABLE kriteria");
    $conn->query("SET FOREIGN_KEY_CHECKS=1");
    if ($conn->error) { header("Location: kriteria.php?error=Gagal menghapus semua data: " . $conn->error); }
    else { header("Location: kriteria.php?success=Semua kriteria berhasil dihapus"); }
    exit;
}

// Ambil semua kriteria untuk ditampilkan di tabel
$kriteria = $conn->query("SELECT * FROM kriteria ORDER BY id ASC");
$total_data = $kriteria->num_rows;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Kriteria - Sistem ELECTRE</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .main-content { background: #fff; border-radius: 20px; box-shadow: 0 10px 30px rgba(102,126,234,0.10); margin: 40px auto 0 auto; max-width: 1200px; padding: 40px 30px 30px 30px; }
        .page-title { color: #667eea; font-weight: 700; margin-bottom: 30px; }
        .card { border-radius: 16px; box-shadow: 0 2px 8px rgba(102,126,234,0.08); margin-bottom: 25px; }
        .card-header { border-radius: 16px 16px 0 0; font-weight: 600; background: #f8f9fa; }
        .btn { font-weight: 600; border-radius: 8px; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }
        .btn-success { background: linear-gradient(135deg, #4caf50 0%, #8bc34a 100%); border: none; }
        .btn-danger { background: linear-gradient(135deg, #f44336 0%, #e91e63 100%); border: none; }
        .table th { background: #f8f9fa; font-weight: 700; }
    </style>
</head>
<body>
<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="page-title mb-0"><i class="fas fa-list-check"></i> Manajemen Kriteria</h1>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_GET['success']) ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header"><h5 class="mb-0"><i class="fas fa-plus"></i> Tambah / Edit Kriteria Manual</h5></div>
        <div class="card-body">
            <form action="kriteria.php" method="POST">
                <div class="row align-items-end">
                    <div class="col-md-6">
                        <label for="nama" class="form-label">Nama Kriteria <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nama" name="nama" required placeholder="Contoh: C1 - Core">
                    </div>
                    <div class="col-md-4">
                        <label for="bobot" class="form-label">Bobot <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="bobot" name="bobot" step="any" required placeholder="Masukkan nilai bobot">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save"></i> Simpan</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-table"></i> Daftar Kriteria</h5>
            <div>
                <a href="kriteria.php?update_dari_kuesioner=1" class="btn btn-success btn-sm" onclick="return confirm('Ini akan menghitung ulang SEMUA bobot berdasarkan data kuesioner. Bobot yang ada akan diganti. Lanjutkan?')">
                    <i class="fas fa-sync-alt"></i> Update Bobot dari Kuesioner
                </a>
                <?php if ($total_data > 0): ?>
                <a href="kriteria.php?hapus_semua=1" class="btn btn-danger btn-sm" onclick="return confirm('PERINGATAN! Ini akan menghapus SEMUA kriteria. Lanjutkan?')">
                    <i class="fas fa-trash"></i> Hapus Semua
                </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode</th>
                        <th>Nama Kriteria</th>
                        <th>Bobot (Normalisasi)</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total_data > 0): $no = 1; ?>
                        <?php while ($row = $kriteria->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no ?></td>
                            <td><strong>C<?= $no++ ?></strong></td>
                            <td><strong><?= htmlspecialchars($row['nama']) ?></strong></td>
                            <td><span class="badge bg-primary fs-6"><?= number_format($row['bobot_final'], 2) ?></span></td>
                            <td>
                                <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>"><i class="fas fa-edit"></i></button>
                                <a href="kriteria.php?hapus=<?= $row['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin hapus kriteria ini?')"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center">Belum ada data kriteria.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex justify-content-between mt-4">
        <a href="admin_dashboard.php" class="btn btn-secondary btn-lg"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
        <a href="view_input_alternatif.php" class="btn btn-success btn-lg">Lanjut ke Alternatif <i class="fas fa-arrow-right"></i></a>
    </div>
</div>

<?php 
if ($total_data > 0) {
    $kriteria->data_seek(0);
    while ($row = $kriteria->fetch_assoc()): 
?>
<div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Kriteria: <?= htmlspecialchars($row['nama']) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="kriteria.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    <div class="mb-3">
                        <label class="form-label">Nama Kriteria</label>
                        <input type="text" class="form-control" name="nama" value="<?= htmlspecialchars($row['nama']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Bobot</label>
                        <input type="number" class="form-control" name="bobot" step="any" value="<?= $row['bobot_final'] ?>" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endwhile; } ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>