<?php
session_start();
include 'config.php';

$hasil = [];
$komponen = [];
$pesan_sukses = '';
$pesan_error = '';
$total_komponen = [];
$skor_antar_komponen = [];
$total_semua = 0;
$w_komponen = [];
$skor = [];
$update_log = [];

// Jika form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // DEBUG: Tampilkan data POST yang diterima
        $debug_post = [
            'skor_received' => $_POST['skor'] ?? 'TIDAK ADA',
            'komponen_received' => $_POST['komponen'] ?? 'TIDAK ADA',
            'ranking_utama' => $_POST['ranking_utama'] ?? 'TIDAK ADA'
        ];
        
        // Bagian 2: skor sub-kriteria
        $skor = $_POST['skor']; 
        $komponen = $_POST['komponen']; 

    // Step 1: hitung total skor per komponen
    $total_komponen = [];
    foreach ($skor as $sub => $nilai) {
        $k = $komponen[$sub];
        $total_komponen[$k] = ($total_komponen[$k] ?? 0) + $nilai;
    }

    // Step 2: hitung skor antar komponen dari ranking
    $skor_antar_komponen = [];
    
    // Parse ranking utama untuk mendapatkan skor antar komponen
    $ranking_utama = $_POST['ranking_utama'] ?? '';
    if (!empty($ranking_utama)) {
        // Contoh input: "CPU=1, GPU=2, RAM=3, Penyimpanan=4, Layar=5, Baterai=6, Harga=7"
        $pairs = explode(',', $ranking_utama);
        foreach ($pairs as $pair) {
            $parts = explode('=', trim($pair));
            if (count($parts) == 2) {
                $komponen_name = trim($parts[0]);
                $rank = (int)trim($parts[1]);
                // Skor = 8 - ranking (semakin tinggi ranking, semakin rendah skor)
                $skor_antar_komponen[$komponen_name] = max(1, 8 - $rank);
            }
        }
    }
    
    // Jika tidak ada ranking, gunakan total skor komponen sebagai skor antar komponen
    if (empty($skor_antar_komponen)) {
        $skor_antar_komponen = $total_komponen;
    }
    
    // Step 3: total semua skor antar komponen
    $total_semua = array_sum($skor_antar_komponen);

    // Step 4: bobot antar komponen
    $w_komponen = [];
    foreach ($skor_antar_komponen as $k => $nilai) {
        $w_komponen[$k] = $nilai / $total_semua;
    }

    // Step 5: bobot akhir tiap sub-kriteria
    foreach ($skor as $sub => $nilai) {
        $k = $komponen[$sub];
        
        // Pastikan komponen ada di w_komponen
        if (!isset($w_komponen[$k])) {
            // Jika tidak ada, cari yang mirip atau gunakan default
            $w_komponen[$k] = 0.1; // default weight
        }
        
        $bobot_akhir = ($nilai / $total_komponen[$k]) * $w_komponen[$k];
        $hasil[$sub] = $bobot_akhir;

        // Mapping nama kriteria dari form ke database (PERBAIKAN FINAL)
        $kriteria_mapping = [
            'Jumlah Core' => 'C1 - Jumlah Core',
            'Base Clock Speed' => 'C2 - Base Clock Speed', 
            'Max Turbo Speed' => 'C3 - Max Turbo Speed',
            'Tipe GPU' => 'C4 - Tipe GPU',        // Form: Tipe GPU
            'Memori GPU' => 'C5 - Memori GPU',    // Form: Memori GPU
            'Vendor GPU' => 'C4 - Tipe GPU',      // Alias untuk Vendor GPU
            'VRAM GPU' => 'C5 - Memori GPU',      // Alias untuk VRAM GPU
            'Ukuran RAM' => 'C6 - Ukuran RAM',
            'Tipe RAM' => 'C7 - Tipe RAM',
            'Penyimpanan' => 'C8 - Penyimpanan',
            'Ukuran Layar' => 'C9 - Ukuran Layar',
            'Resolusi Layar' => 'C10 - Resolusi Layar',
            'Jenis Layar' => 'C11 - Jenis Layar',
            'Baterai' => 'C12 - Baterai',
            'Harga' => 'C13 - Harga'
        ];

        $nama_kriteria_db = $kriteria_mapping[$sub] ?? $sub;

        // Debug: Simpan log update untuk troubleshooting
        $update_log[] = [
            'sub_kriteria' => $sub,
            'nama_db' => $nama_kriteria_db,
            'bobot_akhir' => $bobot_akhir
        ];

        // update ke tabel kriteria dengan nama yang benar (PERBAIKAN: kolom adalah bobot_final)
        $stmt = $conn->prepare("UPDATE kriteria SET bobot_final=? WHERE nama=?");
        if ($stmt) {
            $stmt->bind_param("ds", $bobot_akhir, $nama_kriteria_db);
            if ($stmt->execute()) {
                $affected_rows = $stmt->affected_rows;
                $update_log[count($update_log)-1]['status'] = $affected_rows > 0 ? 'SUCCESS' : 'NO_MATCH';
                $update_log[count($update_log)-1]['affected_rows'] = $affected_rows;
            } else {
                $update_log[count($update_log)-1]['status'] = 'ERROR';
                $update_log[count($update_log)-1]['error'] = $stmt->error;
            }
            $stmt->close();
        } else {
            $update_log[count($update_log)-1]['status'] = 'PREPARE_FAILED';
            $update_log[count($update_log)-1]['error'] = $conn->error;
        }
    }

    // Bagian 3: simpan ranking antar komponen & range harga (opsional)
    $ranking_utama = $_POST['ranking_utama'] ?? '';
    $ranking_cpu   = $_POST['ranking_cpu'] ?? '';
    $ranking_gpu   = $_POST['ranking_gpu'] ?? '';
    $ranking_ram   = $_POST['ranking_ram'] ?? '';
    $range_harga   = $_POST['range_harga'] ?? '';

    // Buat tabel jawaban_kuesioner jika belum ada
    $conn->query("CREATE TABLE IF NOT EXISTS jawaban_kuesioner (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        sub_kriteria VARCHAR(100),
        skor INT,
        komponen VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $stmt_insert = $conn->prepare("INSERT INTO jawaban_kuesioner 
        (user_id, sub_kriteria, skor, komponen) VALUES (?, ?, ?, ?)");

    // Simpan mentahan sub-kriteria
    if ($stmt_insert) {
        foreach ($skor as $sub => $nilai) {
            $uid = $_SESSION['user_id'] ?? 0;
            $stmt_insert->bind_param("isis", $uid, $sub, $nilai, $komponen[$sub]);
            $stmt_insert->execute();
        }
        $stmt_insert->close();
    }

        // Simpan data untuk debugging
        $_SESSION['debug_perhitungan'] = [
            'debug_post' => $debug_post,
            'total_komponen' => $total_komponen,
            'skor_antar_komponen' => $skor_antar_komponen,
            'total_semua' => $total_semua,
            'w_komponen' => $w_komponen,
            'hasil' => $hasil,
            'update_log' => $update_log
        ];

        // Bisa juga simpan ranking dan harga di tabel khusus jika mau
        $pesan_sukses = "Data kuesioner berhasil disimpan dan bobot kriteria telah diperbarui!";
    } catch (Exception $e) {
        $pesan_error = "Terjadi error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Kuesioner Laptop</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container my-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0">Kuesioner Penelitian Skripsi</h3>
    <a href="dashboard_user.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
  </div>
  
  <?php if ($pesan_sukses): ?>
    <div class="alert alert-success">
      <i class="fas fa-check-circle"></i> <?= $pesan_sukses ?>
      <div class="mt-3">
        <a href="kriteria.php" class="btn btn-info me-2">
          <i class="fas fa-list"></i> Lihat Hasil Bobot Kriteria
        </a>
        <a href="process_electre_new.php" class="btn btn-success">
          <i class="fas fa-calculator"></i> Lanjut Hitung ELECTRE
        </a>
      </div>
    </div>
  <?php endif; ?>
  <?php if ($pesan_error): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($pesan_error) ?></div>
  <?php endif; ?>
  
  <form method="POST">

    <!-- BAGIAN 1 -->
    <div class="card p-3 mb-3">
      <h5>Bagian 1: Data Diri</h5>
      <input class="form-control mb-2" type="text" name="nama" placeholder="Nama" required>
      <input class="form-control mb-2" type="text" name="npm" placeholder="NPM" required>
      <input class="form-control mb-2" type="text" name="wa" placeholder="No WhatsApp" required>
    </div>

    <!-- BAGIAN 2 -->
    <div class="card p-3 mb-3">
      <h5>Bagian 2: Penilaian Sub-Kriteria (1–10)</h5>
      <?php
      $pertanyaan = [
        "Jumlah Core" => "CPU",
        "Base Clock Speed" => "CPU", 
        "Max Turbo Speed" => "CPU",
        "Tipe GPU" => "GPU",
        "Memori GPU" => "GPU",
        "Ukuran RAM" => "RAM",
        "Tipe RAM" => "RAM",
        "Penyimpanan" => "Penyimpanan",
        "Ukuran Layar" => "Layar",
        "Resolusi Layar" => "Layar",
        "Jenis Layar" => "Layar",
        "Baterai" => "Baterai",
        "Harga" => "Harga"
      ];
      foreach ($pertanyaan as $sub => $komp) {
          echo "
          <div class='mb-2'>
            <label>$sub</label>
            <input type='number' name='skor[$sub]' min='1' max='10' class='form-control' required>
            <input type='hidden' name='komponen[$sub]' value='$komp'>
          </div>";
      }
      ?>
    </div>

    <!-- BAGIAN 3 -->
    <div class="card p-3 mb-3">
      <h5>Bagian 3: Perbandingan Antar Komponen</h5>

      <div class="mb-2">
        <label>Ranking Komponen Utama (CPU, GPU, RAM, Penyimpanan, Layar, Baterai, Harga)</label>
        <input type="text" name="ranking_utama" class="form-control" 
          placeholder="Contoh: CPU=1, GPU=2, RAM=3, ..." required>
      </div>

      <div class="mb-2">
        <label>Ranking Sub-Komponen CPU (Core, Base Clock, Turbo)</label>
        <input type="text" name="ranking_cpu" class="form-control" 
          placeholder="Contoh: Core=1, Base=2, Turbo=3" required>
      </div>

      <div class="mb-2">
        <label>Ranking Sub-Komponen GPU (Vendor, VRAM)</label>
        <input type="text" name="ranking_gpu" class="form-control" 
          placeholder="Contoh: Vendor=1, VRAM=2" required>
      </div>

      <div class="mb-2">
        <label>Ranking Sub-Komponen RAM (Ukuran, Tipe)</label>
        <input type="text" name="ranking_ram" class="form-control" 
          placeholder="Contoh: Ukuran=1, Tipe=2" required>
      </div>

      <div class="mb-2">
        <label>Range Harga Laptop</label>
        <select name="range_harga" class="form-control" required>
          <option value="">-- Pilih --</option>
          <option value="7-15jt">Rp 7.000.000 – Rp 15.000.000</option>
          <option value="10-15jt">Rp 10.000.000 – Rp 15.000.000</option>
        </select>
      </div>
    </div>

    <button type="submit" class="btn btn-primary">Simpan & Hitung</button>
  </form>

  

</div>
</body>
</html>
