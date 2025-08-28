<?php
session_start();
include 'config.php';
include 'session_check.php';

// =================================================================
// TAHAP 1: DEFINISI ATURAN & FUNGSI
// =================================================================

// Aturan transformasi yang hardcoded.
// Anda harus menambahkan aturan baru secara manual di sini agar tersimpan permanen.
$transformation_rules = [
    'tipe_gpu' => [
        'nvidia geforce rtx 3050' => 4, 
        'nvidia geforce mx 450' => 3, 
        'intel iris xe graphics' => 2, 
        'amd radeon graphics' => 1,
        'default' => 1
    ],
    'memori_gpu' => [
        '16' => 7, '12' => 6, '8' => 5, '6' => 4, '4' => 4, '2' => 2, 
        'integrated' => 1, 'default' => 1
    ],
    'tipe_ram' => [
        'ddr5' => 4, 'ddr4' => 1, 'LPDDR5' =>2, 'LPDDR5x' =>3, 'default' => 1 
    ],
    'penyimpanan' => [
        'ssd' => 2, 'nvme' => 3, 'hdd' => 1, 'default' => 1
    ],
    'resolusi_layar' => [
        '4k' => 4, 'qhd' => 3, '2k' => 3, 'fhd' => 2, 'hd' => 1, 'default' => 1
    ],
    'jenis_layar' => [
        'oled' => 4, 'IPS' => 3, 'IPS-Level ' => 2, 'tn' => 1, 'level' => 3, 'default' => 1
    ],
];

// Kriteria yang perlu ditransformasi dari teks ke angka
$kriteria_berbasis_teks = array_keys($transformation_rules);

// Peta untuk menghubungkan nama kriteria ke nama kolom di tabel 'alternatif'
$kriteria_to_column_map = [
    'Jumlah Core' => 'jumlah_core', 'C1 - Jumlah Core' => 'jumlah_core',
    'Base Clock Speed' => 'base_clock', 'C2 - Base Clock Speed' => 'base_clock',
    'Max Turbo Speed' => 'max_turbo', 'C3 - Max Turbo Speed' => 'max_turbo',
    'Tipe GPU' => 'tipe_gpu', 'C4 - Tipe GPU' => 'tipe_gpu',
    'Memori GPU' => 'memori_gpu', 'C5 - Memori GPU' => 'memori_gpu',
    'Ukuran RAM' => 'ukuran_ram', 'C6 - Ukuran RAM' => 'ukuran_ram',
    'Tipe RAM' => 'tipe_ram', 'C7 - Tipe RAM' => 'tipe_ram',
    'Penyimpanan' => 'penyimpanan', 'C8 - Penyimpanan' => 'penyimpanan',
    'Ukuran Layar' => 'ukuran_layar', 'C9 - Ukuran Layar' => 'ukuran_layar',
    'Resolusi Layar' => 'resolusi_layar', 'C10 - Resolusi Layar' => 'resolusi_layar',
    'Jenis Layar' => 'jenis_layar', 'C11 - Jenis Layar' => 'jenis_layar',
    'Baterai' => 'baterai', 'C12 - Baterai' => 'baterai',
    'Harga' => 'harga', 'C13 - Harga' => 'harga',
];

// Fungsi transformasi
function get_score($column_name, $raw_value, $text_based_criteria, $rules) {
    if (!in_array($column_name, $text_based_criteria)) {
        return (float)$raw_value;
    }
    $value_lower = strtolower((string)$raw_value);
    $column_rules = $rules[$column_name] ?? null;
    if ($column_rules === null) {
        // Mengembalikan nilai khusus untuk menandakan kegagalan
        return 'not_transformed';
    }
    foreach ($column_rules as $keyword => $score) {
        if ($keyword !== 'default' && str_contains($value_lower, strtolower($keyword))) {
            return (float)$score;
        }
    }
    return $column_rules['default'] ?? 'not_transformed';
}

// =================================================================
// TAHAP 2: PROSES DATA
// =================================================================

$pesan_edit = null;
$total_disimpan = 0;
$alternatif_gagal_transformasi = [];
$matriks_hasil = [];

// Proses form edit/tambah aturan
if (isset($_POST['tambah_aturan'])) {
    $kolom = $_POST['kolom'] ?? '';
    $keyword = $_POST['keyword'] ?? '';
    $nilai = $_POST['nilai'] ?? '';

    if (empty($kolom) || empty($keyword) || $nilai === '') {
        $pesan_edit = ['type' => 'danger', 'msg' => 'Semua kolom harus diisi.'];
    } elseif (!is_numeric($nilai)) {
        $pesan_edit = ['type' => 'danger', 'msg' => 'Nilai bobot harus berupa angka.'];
    } else {
        $pesan_edit = [
            'type' => 'success', 
            'msg' => 'Aturan berhasil diproses: Kolom "' . htmlspecialchars($kolom) . '", Keyword "' . htmlspecialchars($keyword) . '", Nilai "' . htmlspecialchars($nilai) . '". Perubahan ini tidak tersimpan permanen.'
        ];
    }
}

// Mengambil data dari database
$kriteria_query = $conn->query("SELECT id, nama FROM kriteria ORDER BY id ASC");
$kriteria_data = $kriteria_query->fetch_all(MYSQLI_ASSOC);

$alternatif_query = $conn->query("SELECT * FROM alternatif ORDER BY id ASC");
$alternatif_data = $alternatif_query->fetch_all(MYSQLI_ASSOC);

// Jika ada data, proses transformasi
if ($alternatif_data) {
    $conn->query("TRUNCATE TABLE nilai");

    $sql = "INSERT INTO nilai (id_alternatif, C1, C2, C3, C4, C5, C6, C7, C8, C9, C10, C11, C12, C13) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Prepare gagal: " . $conn->error);
    }

    foreach ($alternatif_data as $alternatif) {
        $id_alternatif = (int)$alternatif['id'];
        $row = array_fill_keys(['C1','C2','C3','C4','C5','C6','C7','C8','C9','C10','C11','C12','C13'], 0);
        $transformasi_sukses = true;
        $matriks_hasil_row = [];

        foreach ($kriteria_data as $kriteria) {
            $nama_kriteria_db = $kriteria['nama'];
            $parts = explode(' - ', $nama_kriteria_db);
            $kodeC = (count($parts) > 1 && preg_match('/^C\d+$/i', trim($parts[0]))) ? strtoupper(trim($parts[0])) : null;
            $core_name = trim(end($parts));
            $column_name = $kriteria_to_column_map[$nama_kriteria_db] ?? $kriteria_to_column_map[$core_name] ?? null;

            if ($kodeC && $column_name && array_key_exists($column_name, $alternatif)) {
                $raw_value = $alternatif[$column_name];
                $nilai = get_score($column_name, $raw_value, $kriteria_berbasis_teks, $transformation_rules);
                
                if ($nilai === 'not_transformed') {
                    $alternatif_gagal_transformasi[] = $alternatif['nama_produk'];
                    $transformasi_sukses = false;
                    $matriks_hasil_row[$nama_kriteria_db] = 'not_transformed';
                    $row[$kodeC] = 0; // Tetap simpan 0 di database
                } else {
                    $row[$kodeC] = $nilai;
                    $matriks_hasil_row[$nama_kriteria_db] = $nilai;
                }
            }
        }
        
        $matriks_hasil[$alternatif['nama_produk']] = $matriks_hasil_row;

        if ($transformasi_sukses) {
            $stmt->bind_param('idddiiiiiiiiii', $id_alternatif, $row['C1'], $row['C2'], $row['C3'], $row['C4'], $row['C5'], $row['C6'], $row['C7'], $row['C8'], $row['C9'], $row['C10'], $row['C11'], $row['C12'], $row['C13']);
            $stmt->execute();
            $total_disimpan++;
        }
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Transformasi & Edit Aturan</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .main-content { background: #fff; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); margin: 40px auto; max-width: 1400px; padding: 40px; }
        .page-title { color: #667eea; font-weight: 700; }
        .card { border-radius: 16px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        .card-header { border-radius: 16px 16px 0 0; font-weight: 600; background: #f8f9fa; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }
    </style>
</head>
<body>
<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="page-title mb-0"><i class="fas fa-cogs"></i> Transformasi Data & Aturan</h1>
        <a href="daftar_alternatif.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>

    <?php if ($pesan_edit): ?>
        <div class="alert alert-<?= $pesan_edit['type'] ?>">
            <?= $pesan_edit['msg'] ?>
        </div>
    <?php endif; ?>

    <?php if ($total_disimpan > 0): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> Berhasil melakukan transformasi dan menyimpan <strong><?= $total_disimpan ?> data</strong> ke dalam tabel <strong>nilai</strong>.
        </div>
    <?php endif; ?>

    <?php if (!empty($alternatif_gagal_transformasi)): ?>
        <div class="alert alert-warning">
            <h5 class="alert-heading"><i class="fas fa-exclamation-triangle"></i> Notifikasi</h5>
            <p><strong><?= count(array_unique($alternatif_gagal_transformasi)) ?> data alternatif</strong> tidak dapat ditransformasi karena data tidak cocok dengan aturan yang tersedia.</p>
            <hr>
            <p>Silakan periksa kembali data di kolom `alternatif` atau tambahkan aturan baru di form di bawah ini.</p>
        </div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header"><i class="fas fa-edit"></i> Edit/Tambah Aturan Transformasi</div>
        <div class="card-body">
            <form method="post">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Kolom Kriteria</label>
                        <select name="kolom" class="form-control" required>
                            <option value="">-- Pilih --</option>
                            <?php foreach ($kriteria_berbasis_teks as $kolom_teks): ?>
                                <option value="<?= htmlspecialchars($kolom_teks) ?>"><?= htmlspecialchars($kolom_teks) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Keyword/Nilai</label>
                        <input type="text" name="keyword" class="form-control" placeholder="Contoh: IPS atau default" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Nilai Bobot</label>
                        <input type="number" name="nilai" step="0.01" class="form-control" placeholder="Contoh: 3.0" required>
                    </div>
                </div>
                <button type="submit" name="tambah_aturan" class="btn btn-primary mt-3"><i class="fas fa-plus"></i> Tambah & Proses Ulang</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><i class="fas fa-table"></i> Konfirmasi Matriks Nilai yang Tersimpan</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-striped table-hover">
                <thead class="table-dark text-center">
                    <tr>
                        <th>Alternatif</th>
                        <?php foreach ($kriteria_data as $k): 
                            $parts = explode(' - ', $k['nama']);
                            $kode = (count($parts) > 1 && str_starts_with(strtoupper($parts[0]), 'C')) ? $parts[0] : $k['nama'];
                        ?>
                            <th><?= htmlspecialchars(strtoupper($kode)) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody class="text-center">
                    <?php foreach ($matriks_hasil as $nama_produk => $baris_nilai): ?>
                    <tr>
                        <td class="text-start"><strong><?= htmlspecialchars($nama_produk) ?></strong></td>
                        <?php foreach ($kriteria_data as $k): 
                            $nilai_tampil = $baris_nilai[$k['nama']] ?? 0;
                            
                            // Logika untuk menampilkan notifikasi atau nilai
                            if ($nilai_tampil === 'not_transformed') {
                                echo '<td><span class="badge bg-warning text-dark"><i class="fas fa-exclamation-triangle"></i> Belum Trans.</span></td>';
                            } else {
                                if (floor($nilai_tampil) == $nilai_tampil) {
                                    echo '<td>' . number_format($nilai_tampil, 0, ',', '.') . '</td>';
                                } else {
                                    echo '<td>' . number_format($nilai_tampil, 2, ',', '.') . '</td>';
                                }
                            }
                        ?>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>