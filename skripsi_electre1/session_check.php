<?php
// Fungsi untuk mengecek apakah user sudah login
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Fungsi untuk mengecek apakah user adalah admin
function is_admin() {
    return is_logged_in() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Fungsi untuk mengecek apakah user adalah user biasa
function is_user() {
    return is_logged_in() && isset($_SESSION['role']) && $_SESSION['role'] === 'user';
}

// Fungsi untuk mendapatkan user ID
function get_user_id() {
    return $_SESSION['user_id'] ?? null;
}

// Fungsi untuk mendapatkan username
function get_username() {
    return $_SESSION['username'] ?? 'User';
}

// Fungsi untuk mendapatkan role user
function get_user_role() {
    return $_SESSION['role'] ?? 'user';
}

// Fungsi untuk sanitasi input
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Fungsi untuk validasi email
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Fungsi untuk redirect jika tidak login
function require_login() {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit;
    }
}

// Fungsi untuk redirect jika bukan admin
function require_admin() {
    require_login();
    if (!is_admin()) {
        header("Location: admin_dashboard.php");
        exit;
    }
}

// Fungsi untuk redirect jika bukan user
function require_user() {
    require_login();
    if (!is_user()) {
        header("Location: admin_dashboard.php");
        exit;
    }
}

// Fungsi untuk mengecek session timeout (30 menit)
function check_session_timeout() {
    $timeout = 30 * 60; // 30 menit dalam detik
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > $timeout) {
        session_unset();
        session_destroy();
        header("Location: login.php?message=" . urlencode("Session telah berakhir. Silakan login kembali."));
        exit;
    }
    // Update login time
    $_SESSION['login_time'] = time();
}

// Fungsi untuk menampilkan pesan
function show_message($message, $type = 'info') {
    if ($type == 'success') {
        return '<div class="alert alert-success"><i class="fas fa-check-circle"></i> ' . htmlspecialchars($message) . '</div>';
    } elseif ($type == 'error') {
        return '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> ' . htmlspecialchars($message) . '</div>';
    } else {
        return '<div class="alert alert-info"><i class="fas fa-info-circle"></i> ' . htmlspecialchars($message) . '</div>';
    }
}

// Fungsi untuk mendapatkan pesan dari URL parameter
function get_message_from_url() {
    $success = '';
    $error = '';
    
    if (isset($_GET['message'])) {
        $message = $_GET['message'];
        $type = $_GET['type'] ?? 'info';
        
        if ($type == 'success') {
            $success = $message;
        } else {
            $error = $message;
        }
    }
    
    return ['success' => $success, 'error' => $error];
}

// Auto check session timeout jika user sudah login
if (is_logged_in()) {
    check_session_timeout();
}
?> 