<?php
session_start();
include 'config.php';
// include 'session_check.php'; // Aktifkan jika ada

// Proses Hapus Satu Data menggunakan prepared statement
if (isset($_GET['hapus'])) {
    $id_hapus = intval($_GET['hapus']);
    $stmt_hapus = $conn->prepare("DELETE FROM alternatif WHERE id = ?");
    $stmt_hapus->bind_param("i", $id_hapus);

    if ($stmt_hapus->execute()) {
        header("Location: daftar_alternatif.php?success=Data berhasil dihapus");
    } else {
        header("Location: daftar_alternatif.php?error=Gagal menghapus data: " . $stmt_hapus->error);
    }
    $stmt_hapus->close();
    exit;
}

// Proses Hapus Semua Data dengan menonaktifkan foreign key check sementara
if (isset($_GET['hapus_semua'])) {
    $conn->query("SET FOREIGN_KEY_CHECKS=0");
    $conn->query("TRUNCATE TABLE hasil");
    $conn->query("TRUNCATE TABLE nilai"); 
    $conn->query("TRUNCATE TABLE alternatif");
    $conn->query("SET FOREIGN_KEY_CHECKS=1");

    if ($conn->error) {
        header("Location: daftar_alternatif.php?error=Terjadi error saat menghapus: " . $conn->error);
    } else {
        header("Location: daftar_alternatif.php?success=Semua data (alternatif, nilai, dan hasil) telah berhasil dihapus.");
    }
    exit;
}

// Proses Update Data menggunakan prepared statement
if (isset($_POST['update'])) {
    // Ambil dan bersihkan semua data dari form
    $id = $_POST['id'];
    $nama_produk = trim($_POST['nama_produk']);
    $jumlah_core = intval($_POST['jumlah_core']);
    $base_clock = floatval(str_replace(',', '.', $_POST['base_clock']));
    $max_turbo = floatval(str_replace(',', '.', $_POST['max_turbo']));
    $tipe_gpu = trim($_POST['tipe_gpu']);
    $memori_gpu = trim($_POST['memori_gpu']);
    $ukuran_ram = intval($_POST['ukuran_ram']);
    $tipe_ram = trim($_POST['tipe_ram']);
    $penyimpanan = trim($_POST['penyimpanan']);
    $ukuran_layar = floatval(str_replace(',', '.', $_POST['ukuran_layar']));
    $resolusi_layar = trim($_POST['resolusi_layar']);
    $jenis_layar = trim($_POST['jenis_layar']);
    $baterai = intval($_POST['baterai']);
    $harga = intval(filter_var($_POST['harga'], FILTER_SANITIZE_NUMBER_INT));

    $stmt_update = $conn->prepare("UPDATE alternatif SET 
        nama_produk=?, jumlah_core=?, base_clock=?, max_turbo=?, tipe_gpu=?, memori_gpu=?, 
        ukuran_ram=?, tipe_ram=?, penyimpanan=?, ukuran_layar=?, resolusi_layar=?, 
        jenis_layar=?, baterai=?, harga=? WHERE id=?");
    
    // Tipe data yang benar: s(string), i(integer), d(double)
    $tipe_data = "siddssisssdssii"; 
    $stmt_update->bind_param($tipe_data, 
        $nama_produk, $jumlah_core, $base_clock, $max_turbo, $tipe_gpu, $memori_gpu, 
        $ukuran_ram, $tipe_ram, $penyimpanan, $ukuran_layar, $resolusi_layar, 
        $jenis_layar, $baterai, $harga, $id
    );

    if ($stmt_update->execute()) {
        header("Location: daftar_alternatif.php?success=Data berhasil diperbarui");
    } else {
        header("Location: daftar_alternatif.php?error=Gagal memperbarui data: " . $stmt_update->error);
    }
    $stmt_update->close();
    exit;
}

// Ambil data untuk form edit
$editData = null;
if (isset($_GET['edit'])) {
    $id_edit = intval($_GET['edit']);
    $stmt_edit = $conn->prepare("SELECT * FROM alternatif WHERE id = ?");
    $stmt_edit->bind_param("i", $id_edit);
    $stmt_edit->execute();
    $result_edit = $stmt_edit->get_result();
    $editData = $result_edit->fetch_assoc();
    $stmt_edit->close();
}

// Ambil semua data alternatif untuk ditampilkan di tabel
$result = $conn->query("SELECT * FROM alternatif ORDER BY id ASC");
$total_data = $result ? $result->num_rows : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Alternatif Laptop</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f7fc; }
        .container-fluid { max-width: 1600px; }
        .page-title { color: #2c3e50; font-weight: 700; }
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 25px rgba(0,0,0,0.1); }
        .card-header { background-color: #5D3EBC; color: white; border-radius: 15px 15px 0 0; font-weight: 600; }
        .btn-primary { background-color: #5D3EBC; border-color: #5D3EBC; }
        .btn-success { background-color: #28a745; border-color: #28a745; }
        .btn-info { background-color: #17a2b8; border-color: #17a2b8; }
        .btn-danger-all { background-color: #dc3545; border-color: #dc3545; color: white; }
        .table thead th { vertical-align: middle; }
    </style>
</head>
<body>
<div class="container-fluid my-5">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h1 class="page-title mb-0"><i class="fas fa-list"></i> Daftar Alternatif Laptop</h1>
        <div class="d-flex gap-2 flex-wrap">
            <a href="admin_dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Dashboard</a>
            <?php if ($total_data > 0): ?>
                <?php
                // Cek apakah tabel nilai sudah terisi atau belum untuk tombol dinamis
                $check_nilai = $conn->query("SELECT COUNT(*) as total FROM nilai");
                $nilai_ada = $check_nilai->fetch_assoc()['total'] > 0;
                ?>
                <?php if (!$nilai_ada): ?>
                    <a href="transformasi.php" class="btn btn-info text-white"><i class="fas fa-cogs"></i> Transformasi Data</a>
                <?php else: ?>
                    <a href="process_electre_new.php" class="btn btn-success"><i class="fas fa-calculator"></i> Hitung ELECTRE</a>
                <?php endif; ?>
                <a href="?hapus_semua=1" class="btn btn-danger-all" onclick="return confirm('PERINGATAN! Anda akan menghapus SELURUH data alternatif, nilai, dan hasil. Aksi ini tidak dapat dibatalkan. Lanjutkan?')"><i class="fas fa-trash-alt"></i> Hapus Semua</a>
            <?php endif; ?>
             <a href="view_input_alternatif.php" class="btn btn-primary"><i class="fas fa-plus"></i> Tambah Alternatif</a>
        </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($_GET['success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($_GET['error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if ($editData): ?>
    <div class="card mb-4" id="form-edit">
        <div class="card-header"><i class="fas fa-edit"></i> Edit Data: <?= htmlspecialchars($editData['nama_produk']) ?></div>
        <div class="card-body">
            <form action="daftar_alternatif.php" method="POST">
                <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Nama Produk</label><input type="text" class="form-control" name="nama_produk" value="<?= htmlspecialchars($editData['nama_produk']) ?>" required></div>
                    <div class="col-md-3 col-lg-2"><label class="form-label">Jumlah Core</label><input type="number" class="form-control" name="jumlah_core" value="<?= $editData['jumlah_core'] ?>" required></div>
                    <div class="col-md-3 col-lg-2"><label class="form-label">Base Clock</label><input type="number" step="0.01" class="form-control" name="base_clock" value="<?= $editData['base_clock'] ?>" required></div>
                    <div class="col-md-3 col-lg-2"><label class="form-label">Max Turbo</label><input type="number" step="0.01" class="form-control" name="max_turbo" value="<?= $editData['max_turbo'] ?>" required></div>
                    <div class="col-md-3 col-lg-4"><label class="form-label">Tipe GPU</label><input type="text" class="form-control" name="tipe_gpu" value="<?= htmlspecialchars($editData['tipe_gpu']) ?>" required></div>
                    <div class="col-md-3 col-lg-2"><label class="form-label">Memori GPU</label><input type="text" class="form-control" name="memori_gpu" value="<?= htmlspecialchars($editData['memori_gpu']) ?>" required></div>
                    <div class="col-md-3 col-lg-2"><label class="form-label">Ukuran RAM</label><input type="number" class="form-control" name="ukuran_ram" value="<?= $editData['ukuran_ram'] ?>" required></div>
                    <div class="col-md-3 col-lg-4"><label class="form-label">Tipe RAM</label><input type="text" class="form-control" name="tipe_ram" value="<?= htmlspecialchars($editData['tipe_ram']) ?>"></div>
                    <div class="col-md-4"><label class="form-label">Penyimpanan</label><input type="text" class="form-control" name="penyimpanan" value="<?= htmlspecialchars($editData['penyimpanan']) ?>" required></div>
                    <div class="col-md-2"><label class="form-label">Ukuran Layar</label><input type="number" step="0.1" class="form-control" name="ukuran_layar" value="<?= $editData['ukuran_layar'] ?>" required></div>
                    <div class="col-md-3"><label class="form-label">Resolusi Layar</label><input type="text" class="form-control" name="resolusi_layar" value="<?= htmlspecialchars($editData['resolusi_layar']) ?>" required></div>
                    <div class="col-md-3"><label class="form-label">Jenis Layar</label><input type="text" class="form-control" name="jenis_layar" value="<?= htmlspecialchars($editData['jenis_layar']) ?>" required></div>
                    <div class="col-md-3 col-lg-2"><label class="form-label">Baterai (Wh)</label><input type="number" class="form-control" name="baterai" value="<?= $editData['baterai'] ?>" required></div>
                    <div class="col-md-3 col-lg-4"><label class="form-label">Harga (Rp)</label><input type="number" class="form-control" name="harga" value="<?= $editData['harga'] ?>" required></div>
                    <div class="col-12 mt-3">
                        <button type="submit" name="update" class="btn btn-success"><i class="fas fa-save"></i> Perbarui Data</button>
                        <a href="daftar_alternatif.php" class="btn btn-secondary">Batal</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header"><i class="fas fa-table"></i> Data Alternatif (Total: <?= $total_data ?>)</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-striped table-hover">
                <thead class="text-center">
                    <tr>
                        <th>No</th>
                        <th>Nama Produk</th>
                        <th>Core</th>
                        <th>Base Clock</th>
                        <th>Max Turbo</th>
                        <th>Tipe GPU</th>
                        <th>Memori GPU</th>
                        <th>RAM</th>
                        <th>Tipe RAM</th>
                        <th>Penyimpanan</th>
                        <th>Layar (")</th>
                        <th>Resolusi</th>
                        <th>Jenis Layar</th>
                        <th>Baterai</th>
                        <th>Harga</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total_data > 0): $no = 1; ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td style="min-width: 250px;"><?= htmlspecialchars($row['nama_produk']) ?></td>
                                <td class="text-center"><?= $row['jumlah_core'] ?></td>
                                <td class="text-center"><?= $row['base_clock'] ?> GHz</td>
                                <td class="text-center"><?= $row['max_turbo'] ?> GHz</td>
                                <td style="min-width: 200px;"><?= htmlspecialchars($row['tipe_gpu']) ?></td>
                                <td class="text-center"><?= htmlspecialchars($row['memori_gpu']) ?></td>
                                <td class="text-center"><?= $row['ukuran_ram'] ?> GB</td>
                                <td class="text-center"><?= htmlspecialchars($row['tipe_ram']) ?></td>
                                <td style="min-width: 150px;"><?= htmlspecialchars($row['penyimpanan']) ?></td>
                                <td class="text-center"><?= $row['ukuran_layar'] ?></td>
                                <td class="text-center"><?= htmlspecialchars($row['resolusi_layar']) ?></td>
                                <td class="text-center"><?= htmlspecialchars($row['jenis_layar']) ?></td>
                                <td class="text-center"><?= $row['baterai'] ?> Wh</td>
                                <td style="min-width: 120px;">Rp <?= number_format($row['harga'], 0, ',', '.') ?></td>
                                <td class="text-center">
                                    <a href="?edit=<?= $row['id'] ?>#form-edit" class="btn btn-warning btn-sm" title="Edit"><i class="fas fa-edit"></i></a>
                                    <a href="?hapus=<?= $row['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus data ini?')" title="Hapus"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="16" class="text-center py-4">Belum ada data alternatif. Silakan tambahkan melalui tombol "Tambah Alternatif".</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>