<?php
session_start();
include 'config.php';
include 'session_check.php';

// AMBIL DATA DARI DATABASE ANDA
$kriteria_query = $conn->query("SELECT * FROM kriteria ORDER BY id ASC");
if (!$kriteria_query || $kriteria_query->num_rows === 0) {
    die("Error: Tidak ada data kriteria di database. Silakan tambahkan kriteria terlebih dahulu.");
}
$kriteria_data = $kriteria_query->fetch_all(MYSQLI_ASSOC);

$alternatif_query = $conn->query("SELECT * FROM alternatif ORDER BY id ASC");
if (!$alternatif_query || $alternatif_query->num_rows === 0) {
    die("Error: Tidak ada data alternatif di database. Silakan tambahkan alternatif terlebih dahulu.");
}
$alternatif_data = $alternatif_query->fetch_all(MYSQLI_ASSOC);

$nilai_query = $conn->query("SELECT * FROM nilai ORDER BY id_alternatif ASC");
if (!$nilai_query || $nilai_query->num_rows === 0) {
    die("Error: Data nilai belum ada. Silakan lakukan transformasi data terlebih dahulu di menu Transformasi Nilai.");
}
$nilai_data_db = $nilai_query->fetch_all(MYSQLI_ASSOC);

// Susun data untuk perhitungan
$alternatif_nama = array_column($alternatif_data, 'nama_produk');
$alternatif_ids = array_column($alternatif_data, 'id');
$bobot = array_column($kriteria_data, 'bobot_final');

$jumlah_alternatif = count($alternatif_nama);
$jumlah_kriteria = count($kriteria_data);

// Susun matriks nilai dari database
$nilai = [];
foreach ($nilai_data_db as $row) {
    $alt_index = array_search($row['id_alternatif'], $alternatif_ids);
    if ($alt_index !== false) {
        for ($j = 1; $j <= $jumlah_kriteria; $j++) {
            $col_name = 'C' . $j;
            if (isset($row[$col_name])) {
                $nilai[$alt_index][$j-1] = (float)$row[$col_name];
            } else {
                $nilai[$alt_index][$j-1] = 0;
            }
        }
    }
}

// Fungsi tampilan matriks
function tampilkan_matriks($matriks, $judul, $kriteria_data, $alternatif_nama) {
    echo "<div class='card mb-4'>";
    echo "<div class='card-header fw-bold'>" . htmlspecialchars($judul) . "</div>";
    echo "<div class='card-body table-responsive'>";
    echo "<table class='table table-bordered table-sm text-center'>";
    
    echo "<thead class='table-dark'><tr><th>Alternatif</th>";
    foreach ($kriteria_data as $kriteria) {
        $parts = explode(' - ', $kriteria['nama']);
        $kode_kriteria = count($parts) > 1 ? $parts[0] : $kriteria['nama'];
         $bobot_tampil = isset($kriteria['bobot_final']) ? number_format($kriteria['bobot_final'], 4) : 'N/A';
        echo "<th>" . htmlspecialchars($kode_kriteria) . "<br><small>(Bobot: " . $bobot_tampil . ")</small></th>";
    }
    echo "</tr></thead><tbody>";
    
    foreach ($matriks as $i => $baris) {
        echo "<tr><td><strong class='text-primary'>A" . ($i + 1) . "</strong><br><small>" . htmlspecialchars($alternatif_nama[$i]) . "</small></td>";
        foreach ($baris as $sel) {
            if (is_float($sel) && $sel != round($sel)) {
                echo "<td>" . number_format($sel, 4) . "</td>";
            } else {
                echo "<td>" . $sel . "</td>";
            }
        }
        echo "</tr>";
    }
    
    echo "</tbody></table></div></div>";
}

function tampilkan_matriks_perbandingan($matriks, $judul, $alternatif_nama) {
    $jumlah_alternatif = count($alternatif_nama);
    echo "<div class='card mb-4'>";
    echo "<div class='card-header fw-bold'>" . htmlspecialchars($judul) . "</div>";
    echo "<div class='card-body table-responsive'>";
    echo "<table class='table table-bordered table-sm text-center'>";
    echo "<thead class='table-dark'><tr><th> </th>";
    for ($i = 0; $i < $jumlah_alternatif; $i++) echo "<th>A" . ($i + 1) . "</th>";
    echo "</tr></thead><tbody>";
    for ($i = 0; $i < $jumlah_alternatif; $i++) {
        echo "<tr><td><strong class='text-primary'>A" . ($i + 1) . "</strong></td>";
        for ($k = 0; $k < $jumlah_alternatif; $k++) {
            if ($i == $k) {
                echo "<td>-</td>";
            } else {
                echo "<td>" . number_format($matriks[$i][$k], 4) . "</td>";
            }
        }
        echo "</tr>";
    }
    echo "</tbody></table></div></div>";
}

// PERHITUNGAN ELECTRE

// LANGKAH 1: Normalisasi
$akar_kuadrat = array_fill(0, $jumlah_kriteria, 0);
for ($j = 0; $j < $jumlah_kriteria; $j++) {
    $jumlah_kuadrat = 0;
    for ($i = 0; $i < $jumlah_alternatif; $i++) {
        $jumlah_kuadrat += pow($nilai[$i][$j], 2);
    }
    $akar_kuadrat[$j] = sqrt($jumlah_kuadrat);
}

$matriks_normalisasi = [];
for ($i = 0; $i < $jumlah_alternatif; $i++) {
    for ($j = 0; $j < $jumlah_kriteria; $j++) {
        $matriks_normalisasi[$i][$j] = ($akar_kuadrat[$j] != 0) ? $nilai[$i][$j] / $akar_kuadrat[$j] : 0;
    }
}

// LANGKAH 2: Pembobotan
$matriks_terbobot = [];
for ($i = 0; $i < $jumlah_alternatif; $i++) {
    for ($j = 0; $j < $jumlah_kriteria; $j++) {
        $matriks_terbobot[$i][$j] = $matriks_normalisasi[$i][$j] * $bobot[$j];
    }
}

// LANGKAH 3: Concordance dan Discordance
$concordance = array_fill(0, $jumlah_alternatif, array_fill(0, $jumlah_alternatif, 0));
$discordance = array_fill(0, $jumlah_alternatif, array_fill(0, $jumlah_alternatif, 0));

for ($i = 0; $i < $jumlah_alternatif; $i++) {
    for ($k = 0; $k < $jumlah_alternatif; $k++) {
        if ($i != $k) {
            // Concordance
            $concordance_sum = 0;
            for ($j = 0; $j < $jumlah_kriteria; $j++) {
                if ($matriks_terbobot[$i][$j] >= $matriks_terbobot[$k][$j]) {
                    $concordance_sum += $bobot[$j];
                }
            }
            $concordance[$i][$k] = $concordance_sum;
            
            // Discordance - PERBAIKAN PERHITUNGAN
            $discordance_set = [];
            $max_diff_in_discordance = 0;
            $max_diff_overall = 0;
            
            // Tentukan himpunan discordance dan cari selisih maksimum
            for ($j = 0; $j < $jumlah_kriteria; $j++) {
                $diff = abs($matriks_terbobot[$i][$j] - $matriks_terbobot[$k][$j]);
                
                // Update selisih maksimum keseluruhan
                if ($diff > $max_diff_overall) {
                    $max_diff_overall = $diff;
                }
                
                // Jika alternatif i lebih buruk dari k pada kriteria j
                if ($matriks_terbobot[$i][$j] < $matriks_terbobot[$k][$j]) {
                    $discordance_set[] = $j;
                    if ($diff > $max_diff_in_discordance) {
                        $max_diff_in_discordance = $diff;
                    }
                }
            }
            
            // Hitung nilai discordance
            if (empty($discordance_set) || $max_diff_overall == 0) {
                $discordance[$i][$k] = 0;
            } else {
                $discordance[$i][$k] = $max_diff_in_discordance / $max_diff_overall;
            }
        }
    }
}

// LANGKAH 4: Threshold
$total_concordance = 0;
$total_discordance = 0;
$total_pasangan = 0;

for ($i = 0; $i < $jumlah_alternatif; $i++) {
    for ($k = 0; $k < $jumlah_alternatif; $k++) {
        if ($i != $k) {
            $total_concordance += $concordance[$i][$k];
            $total_discordance += $discordance[$i][$k];
            $total_pasangan++;
        }
    }
}

$threshold_c = $total_concordance / $total_pasangan;
$threshold_d = $total_discordance / $total_pasangan;

// LANGKAH 5: Aggregate Dominance
$aggregate_dominance = array_fill(0, $jumlah_alternatif, array_fill(0, $jumlah_alternatif, 0));

for ($i = 0; $i < $jumlah_alternatif; $i++) {
    for ($k = 0; $k < $jumlah_alternatif; $k++) {
        if ($i != $k) {
            $dominan_c = ($concordance[$i][$k] >= $threshold_c) ? 1 : 0;
            $dominan_d = ($discordance[$i][$k] <= $threshold_d) ? 1 : 0;
            $aggregate_dominance[$i][$k] = $dominan_c * $dominan_d;
        }
    }
}

// LANGKAH 6: Hasil Akhir
$nilai_akhir = array_fill(0, $jumlah_alternatif, 0);
for ($i = 0; $i < $jumlah_alternatif; $i++) {
    $dominasi_oleh_i = array_sum($aggregate_dominance[$i]); // Jumlah alternatif yang didominasi oleh i
    $didominasi_i = 0;
    
    // Hitung jumlah alternatif yang mendominasi i
    for ($k = 0; $k < $jumlah_alternatif; $k++) {
        if ($k != $i && $aggregate_dominance[$k][$i] == 1) {
            $didominasi_i++;
        }
    }
    
    $nilai_akhir[$i] = $dominasi_oleh_i - $didominasi_i;
}

$hasil_peringkat = [];
for ($i = 0; $i < $jumlah_alternatif; $i++) {
    $hasil_peringkat[] = [
        'alternatif' => 'A' . ($i + 1),
        'nama' => $alternatif_nama[$i],
        'nilai' => $nilai_akhir[$i]
    ];
}

// Urutkan berdasarkan nilai tertinggi
usort($hasil_peringkat, function($a, $b) {
    return $b['nilai'] <=> $a['nilai'];
});

// Tentukan peringkat
$peringkat = 1;
$last_nilai = null;
for ($i = 0; $i < count($hasil_peringkat); $i++) {
    if ($hasil_peringkat[$i]['nilai'] !== $last_nilai) {
        $peringkat = $i + 1;
        $last_nilai = $hasil_peringkat[$i]['nilai'];
    }
    $hasil_peringkat[$i]['peringkat'] = $peringkat;
}

// Simpan hasil ke database
$conn->query("TRUNCATE TABLE hasil");
$stmt_insert = $conn->prepare("INSERT INTO hasil (id_alternatif, skor, peringkat) VALUES (?, ?, ?)");

foreach ($hasil_peringkat as $hasil) {
    $alternatif_index = (int)substr($hasil['alternatif'], 1) - 1; // A1 = index 0
    $alternatif_id = $alternatif_ids[$alternatif_index]; // Ambil ID asli dari database
    $stmt_insert->bind_param("idi", $alternatif_id, $hasil['nilai'], $hasil['peringkat']);
    $stmt_insert->execute();
}
$stmt_insert->close();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Perhitungan ELECTRE Sesuai Penelitian</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f7fc; }
        .container-fluid { max-width: 95%; }
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 25px rgba(0,0,0,0.08); }
        .card-header { background-color: #5D3EBC; color: white; }
    </style>
</head>
<body>
    <div class="container-fluid my-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 fw-bold">Perhitungan ELECTRE Sesuai Penelitian</h1>
            <a href="hasil_final_electre_new.php" class="btn btn-primary"><i class="fas fa-chart-bar"></i> Lihat Hasil Final</a>
        </div>
        
        <!-- LANGKAH 1: MATRIKS KEPUTUSAN -->
        <div class='card mb-4'>
            <div class='card-header fw-bold'>Langkah 1: Pembentukan Matriks Keputusan (X)</div>
            <div class='card-body'>
                <p><strong>Rumus:</strong></p>
                <p>X = [x<sub>ij</sub>]<sub>m×n</sub></p>
                <p>Dimana: x<sub>ij</sub> = nilai alternatif ke-i pada kriteria ke-j</p>
                <p>m = jumlah alternatif (<?= $jumlah_alternatif ?>), n = jumlah kriteria (<?= $jumlah_kriteria ?>)</p>
            </div>
        </div>
        <?php tampilkan_matriks($nilai, "Matriks Keputusan Awal (X)", $kriteria_data, $alternatif_nama); ?>

        <!-- LANGKAH 2: NORMALISASI -->
        <div class='card mb-4'>
            <div class='card-header fw-bold'>Langkah 2: Normalisasi Matriks Keputusan</div>
            <div class='card-body'>
                <p><strong>Rumus Normalisasi:</strong></p>
                <p>r<sub>ij</sub> = x<sub>ij</sub> / √(Σ x<sub>kj</sub>²) untuk k = 1,2,...,m</p>
                <p><strong>Penjelasan:</strong></p>
                <ul>
                    <li>r<sub>ij</sub> = elemen matriks ternormalisasi</li>
                    <li>x<sub>ij</sub> = elemen matriks keputusan</li>
                    <li>Setiap elemen dibagi dengan akar kuadrat dari jumlah kuadrat semua elemen dalam kolom yang sama</li>
                </ul>
                <p><strong>Contoh perhitungan untuk C1 (Jumlah Core):</strong></p>
                <p>√(5² + 4² + 3² + 4² + 5² + 4² + 2²) = √(25 + 16 + 9 + 16 + 25 + 16 + 4) = √111 = <?= number_format($akar_kuadrat[0], 4) ?></p>
                <p>r<sub>11</sub> = 5 / <?= number_format($akar_kuadrat[0], 4) ?> = <?= number_format($matriks_normalisasi[0][0], 4) ?></p>
            </div>
        </div>
        <?php tampilkan_matriks($matriks_normalisasi, "Matriks Ternormalisasi (R)", $kriteria_data, $alternatif_nama); ?>

        <!-- LANGKAH 3: PEMBOBOTAN -->
        <div class='card mb-4'>
            <div class='card-header fw-bold'>Langkah 3: Pembobotan Matriks Ternormalisasi</div>
            <div class='card-body'>
                <p><strong>Rumus Pembobotan:</strong></p>
                <p>v<sub>ij</sub> = w<sub>j</sub> × r<sub>ij</sub></p>
                <p><strong>Penjelasan:</strong></p>
                <ul>
                    <li>v<sub>ij</sub> = elemen matriks ternormalisasi terbobot</li>
                    <li>w<sub>j</sub> = bobot kriteria ke-j</li>
                    <li>r<sub>ij</sub> = elemen matriks ternormalisasi</li>
                </ul>
                <p><strong>Contoh perhitungan:</strong></p>
                <p>v<sub>11</sub> = <?= $bobot[0] ?> × <?= number_format($matriks_normalisasi[0][0], 4) ?> = <?= number_format($matriks_terbobot[0][0], 4) ?></p>
            </div>
        </div>
        <?php tampilkan_matriks($matriks_terbobot, "Matriks Ternormalisasi Terbobot (V)", $kriteria_data, $alternatif_nama); ?>

        <!-- LANGKAH 4: CONCORDANCE -->
        <div class='card mb-4'>
            <div class='card-header fw-bold'>Langkah 4: Menentukan Himpunan Concordance dan Discordance</div>
            <div class='card-body'>
                <p><strong>Himpunan Concordance:</strong></p>
                <p>C<sub>kl</sub> = {j | v<sub>kj</sub> ≥ v<sub>lj</sub>} untuk j = 1,2,...,n</p>
                <p><strong>Nilai Concordance:</strong></p>
                <p>c<sub>kl</sub> = Σ w<sub>j</sub> untuk j ∈ C<sub>kl</sub></p>
                <p><strong>Penjelasan:</strong></p>
                <ul>
                    <li>C<sub>kl</sub> = himpunan kriteria dimana alternatif k lebih baik dari alternatif l</li>
                    <li>c<sub>kl</sub> = jumlah bobot kriteria dalam himpunan concordance</li>
                </ul>
            </div>
        </div>
        <?php tampilkan_matriks_perbandingan($concordance, "Matriks Concordance (C)", $alternatif_nama); ?>

        <!-- LANGKAH 5: DISCORDANCE -->
        <div class='card mb-4'>
            <div class='card-header fw-bold'>Langkah 5: Matriks Discordance</div>
            <div class='card-body'>
                <p><strong>Himpunan Discordance:</strong></p>
                <p>D<sub>kl</sub> = {j | v<sub>kj</sub> < v<sub>lj</sub>} untuk j = 1,2,...,n</p>
                <p><strong>Nilai Discordance:</strong></p>
                <p>d<sub>kl</sub> = max<sub>j∈D<sub>kl</sub></sub>{|v<sub>kj</sub> - v<sub>lj</sub>|} / max<sub>j</sub>{|v<sub>kj</sub> - v<sub>lj</sub>|}</p>
                <p><strong>Penjelasan:</strong></p>
                <ul>
                    <li>D<sub>kl</sub> = himpunan kriteria dimana alternatif k lebih buruk dari alternatif l</li>
                    <li>Pembilang = selisih maksimum di dalam himpunan discordance</li>
                    <li>Penyebut = selisih maksimum dari semua kriteria</li>
                    <li>Nilai 0 jika tidak ada kriteria dalam himpunan discordance</li>
                    <li>Nilai mendekati 1 jika selisih dalam discordance sangat besar</li>
                </ul>
            </div>
        </div>
        <?php tampilkan_matriks_perbandingan($discordance, "Matriks Discordance (D)", $alternatif_nama); ?>

        <!-- LANGKAH 6: THRESHOLD -->
        <div class='card mb-4'>
            <div class='card-header fw-bold'>Langkah 6: Menghitung Threshold</div>
            <div class='card-body'>
                <p><strong>Rumus Threshold Concordance:</strong></p>
                <p>c̄ = (Σ Σ c<sub>kl</sub>) / (m × (m-1))</p>
                <p>c̄ = <?= number_format($total_concordance, 4) ?> / <?= $total_pasangan ?> = <strong><?= number_format($threshold_c, 4) ?></strong></p>
                
                <p><strong>Rumus Threshold Discordance:</strong></p>
                <p>d̄ = (Σ Σ d<sub>kl</sub>) / (m × (m-1))</p>
                <p>d̄ = <?= number_format($total_discordance, 4) ?> / <?= $total_pasangan ?> = <strong><?= number_format($threshold_d, 4) ?></strong></p>
            </div>
        </div>

        <?php
        // Hitung matriks dominan concordance dan discordance
        $dominan_concordance = array_fill(0, $jumlah_alternatif, array_fill(0, $jumlah_alternatif, 0));
        $dominan_discordance = array_fill(0, $jumlah_alternatif, array_fill(0, $jumlah_alternatif, 0));

        for ($i = 0; $i < $jumlah_alternatif; $i++) {
            for ($k = 0; $k < $jumlah_alternatif; $k++) {
                if ($i != $k) {
                    // Dominan Concordance: 1 jika c_kl >= threshold_c, 0 jika tidak
                    $dominan_concordance[$i][$k] = ($concordance[$i][$k] >= $threshold_c) ? 1 : 0;
                    
                    // Dominan Discordance: 1 jika d_kl <= threshold_d, 0 jika tidak
                    $dominan_discordance[$i][$k] = ($discordance[$i][$k] <= $threshold_d) ? 1 : 0;
                }
            }
        }
        ?>

        <!-- LANGKAH 7: MATRIKS DOMINAN CONCORDANCE -->
        <div class='card mb-4'>
            <div class='card-header fw-bold'>Langkah 7: Matriks Dominan Concordance (F)</div>
            <div class='card-body'>
                <p><strong>Rumus:</strong></p>
                <p>f<sub>kl</sub> = 1 jika c<sub>kl</sub> ≥ c̄, dan f<sub>kl</sub> = 0 jika c<sub>kl</sub> < c̄</p>
                <p><strong>Penjelasan:</strong></p>
                <ul>
                    <li>Nilai 1 = alternatif k mendominasi alternatif l berdasarkan concordance</li>
                    <li>Nilai 0 = alternatif k tidak mendominasi alternatif l berdasarkan concordance</li>
                </ul>
            </div>
        </div>
        <?php tampilkan_matriks_perbandingan($dominan_concordance, "Matriks Dominan Concordance (F)", $alternatif_nama); ?>

        <!-- LANGKAH 8: MATRIKS DOMINAN DISCORDANCE -->
        <div class='card mb-4'>
            <div class='card-header fw-bold'>Langkah 8: Matriks Dominan Discordance (G)</div>
            <div class='card-body'>
                <p><strong>Rumus:</strong></p>
                <p>g<sub>kl</sub> = 1 jika d<sub>kl</sub> ≤ d̄, dan g<sub>kl</sub> = 0 jika d<sub>kl</sub> > d̄</p>
                <p><strong>Penjelasan:</strong></p>
                <ul>
                    <li>Nilai 1 = alternatif k mendominasi alternatif l berdasarkan discordance</li>
                    <li>Nilai 0 = alternatif k tidak mendominasi alternatif l berdasarkan discordance</li>
                </ul>
            </div>
        </div>
        <?php tampilkan_matriks_perbandingan($dominan_discordance, "Matriks Dominan Discordance (G)", $alternatif_nama); ?>

        <!-- LANGKAH 9: AGGREGATE DOMINANCE -->
        <div class='card mb-4'>
            <div class='card-header fw-bold'>Langkah 9: Matriks Aggregate Dominance (E)</div>
            <div class='card-body'>
                <p><strong>Rumus:</strong></p>
                <p>e<sub>kl</sub> = f<sub>kl</sub> × g<sub>kl</sub></p>
                <p><strong>Penjelasan:</strong></p>
                <ul>
                    <li>e<sub>kl</sub> = 1 jika alternatif k mendominasi alternatif l pada kedua kondisi (concordance DAN discordance)</li>
                    <li>e<sub>kl</sub> = 0 jika alternatif k tidak mendominasi alternatif l</li>
                </ul>
            </div>
        </div>
        <?php tampilkan_matriks_perbandingan($aggregate_dominance, "Matriks Aggregate Dominance (E)", $alternatif_nama); ?>

        <div class='card mb-4'>
            <div class='card-header fw-bold'>Hasil Akhir: Peringkat Alternatif</div>
            <div class='card-body'>
                <table class='table table-bordered'>
                    <thead class='table-dark'>
                        <tr>
                            <th class='text-center'>Peringkat</th>
                            <th class='text-center'>Alternatif</th>
                            <th>Nama Laptop</th>
                            <th class='text-center'>Nilai Agregat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hasil_peringkat as $hasil): ?>
                        <tr>
                            <td class='text-center'><strong><?= $hasil['peringkat'] ?></strong></td>
                            <td class='text-center'><strong><?= $hasil['alternatif'] ?></strong></td>
                            <td><?= htmlspecialchars($hasil['nama']) ?></td>
                            <td class='text-center'><strong><?= $hasil['nilai'] ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>