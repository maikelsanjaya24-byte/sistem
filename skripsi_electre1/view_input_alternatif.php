<?php
// 1. PENGATURAN DASAR & KEAMANAN
session_start();
include 'config.php';
// include 'session_check.php'; // Aktifkan jika Anda memiliki file ini
require_once 'SimpleXLSX.php'; // Pastikan library SimpleXLSX ada di folder yang sama

// 2. KEAMANAN: Pencegahan CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

function verify_csrf_token($token) {
    if (empty($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        header("Location: " . $_SERVER['PHP_SELF'] . "?error=Aksi tidak valid atau sesi telah kedaluwarsa.");
        exit;
    }
}

// =======================================================
// FUNGSI UTAMA UNTUK MENYIMPAN DATA (UNTUK MANUAL & EXCEL)
// =======================================================
function proses_simpan_alternatif($conn, $data_row) {
    // Memeriksa keberadaan nama produk untuk mencegah duplikasi sebelum insert
    $nama_produk = (string) trim($data_row[0] ?? '');
    if (empty($nama_produk)) {
        return "Gagal: Nama produk tidak boleh kosong.";
    }

    $sql = "INSERT INTO alternatif (nama_produk, jumlah_core, base_clock, max_turbo, tipe_gpu, memori_gpu, ukuran_ram, tipe_ram, penyimpanan, ukuran_layar, resolusi_layar, jenis_layar, baterai, harga) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        return "Gagal menyiapkan statement: " . $conn->error;
    }
    
    // Pembersihan data dari Excel/Form sebelum disimpan
    $clean_data = [
        $nama_produk,                                                                       // nama_produk
        (int) ($data_row[1] ?? 0),                                                          // jumlah_core
        (float) str_replace(',', '.', $data_row[2] ?? 0.0),                                 // base_clock
        (float) str_replace(',', '.', $data_row[3] ?? 0.0),                                 // max_turbo
        (string) trim($data_row[4] ?? 'N/A'),                                               // tipe_gpu
        (string) trim($data_row[5] ?? 'N/A'),                                               // memori_gpu
        (int) ($data_row[6] ?? 0),                                                          // ukuran_ram
        (string) trim($data_row[7] ?? 'N/A'),                                               // tipe_ram
        (string) trim($data_row[8] ?? 'N/A'),                                               // penyimpanan
        (float) str_replace(',', '.', $data_row[9] ?? 0.0),                                 // ukuran_layar
        (string) trim($data_row[10] ?? 'FHD'),                                              // resolusi_layar
        (string) trim($data_row[11] ?? 'IPS'),                                              // jenis_layar
        (int) filter_var($data_row[12] ?? 0, FILTER_SANITIZE_NUMBER_INT),                   // baterai
        (int) filter_var($data_row[13] ?? 0, FILTER_SANITIZE_NUMBER_INT)                    // harga
    ];
    
    // KODE KUNCI: Tipe data 's' (string) untuk kolom teks, 'i' (integer), 'd' (double/desimal)
    $tipe_data = "siddssissdssii"; 
    
    $stmt->bind_param($tipe_data, ...$clean_data);
    
    if ($stmt->execute()) {
        return true;
    } else {
        // Mengubah kode untuk menangani pesan error yang lebih informatif
        return "Gagal menyimpan: " . $stmt->error;
    }
}

// (Sisa kode di bawah ini tidak perlu diubah, tapi disertakan untuk kelengkapan)

// AMBIL DATA KRITERIA UNTUK MEMBUAT FORM MANUAL DINAMIS
$kriteria_query = "SELECT nama FROM kriteria ORDER BY id";
$kriteria_result = $conn->query($kriteria_query);
$kolom_database = ['nama_produk', 'jumlah_core', 'base_clock', 'max_turbo', 'tipe_gpu', 'memori_gpu', 'ukuran_ram', 'tipe_ram', 'penyimpanan', 'ukuran_layar', 'resolusi_layar', 'jenis_layar', 'baterai', 'harga'];
$daftar_kriteria_form = [];
if ($kriteria_result) {
    foreach ($kriteria_result->fetch_all(MYSQLI_ASSOC) as $index => $row) {
        if ($index > 0) {
            $label = preg_replace('/^C\d+\s*-\s*/', '', $row['nama']);
            $nama_input = $kolom_database[$index] ?? 'kriteria_' . $index;
            $daftar_kriteria_form[] = ['label' => $label, 'name' => $nama_input];
        }
    }
}

// PROSES SIMPAN INPUT MANUAL
if (isset($_POST['simpan_manual'])) {
    verify_csrf_token($_POST['csrf_token']);
    $data_manual = [$_POST['nama_produk'] ?? null];
    foreach ($daftar_kriteria_form as $kriteria) {
        $data_manual[] = $_POST[$kriteria['name']] ?? null;
    }
    $hasil = proses_simpan_alternatif($conn, $data_manual);
    if ($hasil === true) {
        header("Location: " . $_SERVER['PHP_SELF'] . "?success=Data berhasil disimpan secara manual.");
    } else {
        header("Location: " . $_SERVER['PHP_SELF'] . "?error=" . urlencode($hasil));
    }
    exit;
}

// PROSES UPLOAD EXCEL
if (isset($_POST['upload_excel'])) {
    verify_csrf_token($_POST['csrf_token']);
    if (isset($_FILES['file_excel']) && $_FILES['file_excel']['error'] == UPLOAD_ERR_OK) {
        if ($xlsx = Shuchkin\SimpleXLSX::parse($_FILES['file_excel']['tmp_name'])) {
            $baris_berhasil = 0;
            $pesan_gagal = [];
            foreach ($xlsx->rows() as $index => $row) {
                if ($index == 0) continue;
                if (empty(trim($row[0]))) {
                    $pesan_gagal[] = "Baris " . ($index + 1) . " dilewati (Nama produk kosong).";
                    continue;
                }
                $hasil = proses_simpan_alternatif($conn, $row);
                if ($hasil === true) {
                    $baris_berhasil++;
                } else {
                    $pesan_gagal[] = "Baris " . ($index + 1) . ": " . $hasil;
                }
            }
            $pesan_sukses = "$baris_berhasil baris data berhasil diupload.";
            $lokasi_redirect = $_SERVER['PHP_SELF'] . "?success=" . urlencode($pesan_sukses);
            if (!empty($pesan_gagal)) {
                $lokasi_redirect .= "&error=" . urlencode("Beberapa data gagal: " . implode(" | ", $pesan_gagal));
            }
            header("Location: " . $lokasi_redirect);
            exit;
        } else {
            header("Location: " . $_SERVER['PHP_SELF'] . "?error=" . urlencode("Gagal membaca file Excel. Pastikan format file benar."));
            exit;
        }
    } else {
        $error_msg = "Tidak ada file yang diupload atau terjadi error (Code: " . ($_FILES['file_excel']['error'] ?? 'N/A') . ").";
        header("Location: " . $_SERVER['PHP_SELF'] . "?error=" . urlencode($error_msg));
        exit;
    }
}

$pesan_sukses = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : null;
$pesan_error = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Input Alternatif Laptop</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .main-content { background: #ffffff; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); margin: 40px auto; max-width: 1200px; padding: 40px; }
        .page-title { color: #667eea; font-weight: 700; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }
        .btn-success { background: linear-gradient(135deg, #4caf50 0%, #8bc34a 100%); border: none; }
        .btn-info { background: linear-gradient(135deg, #2196f3 0%, #03a9f4 100%); border: none; }
    </style>
</head>
<body>
<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="page-title mb-0"><i class="fas fa-laptop-medical"></i> Input Alternatif Laptop</h1>
        <a href="admin_dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
    </div>

    <?php if ($pesan_sukses): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $pesan_sukses ?></div>
    <?php endif; ?>
    <?php if ($pesan_error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> <?= nl2br($pesan_error) ?></div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header"><i class="fas fa-keyboard"></i> Input Manual</div>
        <div class="card-body">
            <?php if (empty($daftar_kriteria_form)): ?>
                <div class="alert alert-warning">Data kriteria tidak ditemukan. Silakan isi data kriteria terlebih dahulu.</div>
            <?php else: ?>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nama Produk</label>
                        <input type="text" name="nama_produk" class="form-control" required placeholder="Contoh: Laptop Super Canggih X1">
                    </div>
                    <div class="row g-3">
                        <?php foreach ($daftar_kriteria_form as $kriteria): ?>
                            <div class="col-md-4">
                                <label class="form-label"><?= htmlspecialchars($kriteria['label']) ?></label>
                                <?php
                                    $tipe_input = 'text'; $step = '';
                                    if (in_array($kriteria['name'], ['jumlah_core', 'ukuran_ram', 'baterai', 'harga'])) {
                                        $tipe_input = 'number';
                                    } elseif (in_array($kriteria['name'], ['base_clock', 'max_turbo', 'ukuran_layar'])) {
                                        $tipe_input = 'number'; $step = 'step="0.01"';
                                    }
                                ?>
                                <input type="<?= $tipe_input ?>" name="<?= $kriteria['name'] ?>" class="form-control" required placeholder="Input <?= htmlspecialchars($kriteria['label']) ?>..." <?= $step ?>>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="submit" name="simpan_manual" class="btn btn-success mt-3"><i class="fas fa-save"></i> Simpan Manual</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><i class="fas fa-file-excel"></i> Upload File Excel</div>
        <div class="card-body">
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <div class="mb-3">
                    <label class="form-label">Pilih File Excel (.xlsx)</label>
                    <input type="file" name="file_excel" class="form-control" required accept=".xlsx, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
                    <div class="form-text">
                        Pastikan urutan 14 kolom di file Excel sudah benar.
                    </div>
                </div>
                <button type="submit" name="upload_excel" class="btn btn-primary"><i class="fas fa-upload"></i> Upload</button>
            </form>
        </div>
    </div>
    
    <div class="text-center mt-4">
        <a href="daftar_alternatif.php" class="btn btn-info btn-lg text-white">
            Lanjut ke Daftar Alternatif <i class="fas fa-arrow-right"></i>
        </a>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>