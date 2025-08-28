<?php
// Konfigurasi koneksi database
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'spk_laptop';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die('Koneksi database gagal: ' . $conn->connect_error);
}

// Set timezone
date_default_timezone_set('Asia/Jakarta');

// Set charset
$conn->set_charset("utf8");

// Fungsi untuk redirect dengan pesan
function redirect_with_message($url, $message, $type = 'success') {
    header("Location: $url?message=" . urlencode($message) . "&type=" . $type);
    exit;
}

// Fungsi untuk redirect tanpa pesan
function redirect($url) {
    header("Location: $url");
    exit;
}

// Fungsi untuk format rupiah
function format_rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Fungsi untuk format angka
function format_angka($angka, $desimal = 0) {
    return number_format($angka, $desimal, ',', '.');
}

// Fungsi untuk mendapatkan nama hari dalam bahasa Indonesia
function get_nama_hari($hari) {
    $nama_hari = [
        'Sunday' => 'Minggu',
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    ];
    return $nama_hari[$hari] ?? $hari;
}

// Fungsi untuk mendapatkan nama bulan dalam bahasa Indonesia
function get_nama_bulan($bulan) {
    $nama_bulan = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'
    ];
    return $nama_bulan[$bulan] ?? $bulan;
}

// Fungsi untuk format tanggal Indonesia
function format_tanggal_indonesia($tanggal) {
    $timestamp = strtotime($tanggal);
    $hari = get_nama_hari(date('l', $timestamp));
    $tanggal_angka = date('j', $timestamp);
    $bulan = get_nama_bulan(date('n', $timestamp));
    $tahun = date('Y', $timestamp);
    
    return "$hari, $tanggal_angka $bulan $tahun";
}

// Fungsi untuk format tanggal singkat
function format_tanggal_singkat($tanggal) {
    $timestamp = strtotime($tanggal);
    $tanggal_angka = date('j', $timestamp);
    $bulan = get_nama_bulan(date('n', $timestamp));
    $tahun = date('Y', $timestamp);
    
    return "$tanggal_angka $bulan $tahun";
}
?>
