<?php
session_start();
include 'config.php';
include 'session_check.php';

// Redirect jika sudah login
if (is_logged_in()) {
    if (is_admin()) {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: dashboard_user.php");
    }
    exit;
}

$error = '';
$success = '';

// Ambil pesan dari URL parameter
if (isset($_GET['message'])) {
    $message = $_GET['message'];
    $type = $_GET['type'] ?? 'info';
    
    if ($type == 'success') {
        $success = $message;
    } else {
        $error = $message;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validasi input
    if (empty($email) || empty($password)) {
        $error = "Email dan password harus diisi.";
    } elseif (!validate_email($email)) {
        $error = "Format email tidak valid.";
    } else {
    // Cek user berdasarkan email
    $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $user = $res->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            // Login sukses, buat session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['login_time'] = time();

            // Redirect sesuai role
            if ($user['role'] === 'admin') {
                header("Location: admin_dashboard.php");
                } else {
                    header("Location: dashboard_user.php");
                }
                exit;
            } else {
                $error = "Password salah.";
            }
        } else {
            $error = "Email tidak ditemukan.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <title>Login - SPK ELECTRE</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .login-container { min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .card { border-radius: 20px; box-shadow: 0 10px 30px rgba(102,126,234,0.10); padding: 40px 30px; max-width: 400px; width: 100%; }
        .page-title { color: #4caf50; font-weight: 700; margin-bottom: 30px; text-align: center; }
        .btn { font-weight: 600; border-radius: 8px; font-size: 1.1rem; }
        .btn-success { background: linear-gradient(135deg, #4caf50 0%, #8bc34a 100%); border: none; color: #fff; }
        .btn-success:hover { background: linear-gradient(135deg, #388e3c 0%, #689f38 100%); }
        .form-label { font-weight: 600; }
        .form-control { border-radius: 8px; }
        .alert { font-size: 1rem; }
        .register-link { display: block; text-align: center; margin-top: 18px; color: #667eea; font-weight: 600; }
        .register-link:hover { color: #4caf50; }
    </style>
</head>
<body>
<div class="login-container">
    <div class="card">
        <h1 class="page-title"><i class="fas fa-sign-in-alt"></i> Login</h1>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        
        <form method="post">
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" name="email" id="email" class="form-control" required autofocus>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" name="password" id="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-success w-100"><i class="fas fa-sign-in-alt"></i> Login</button>
    </form>
        <a href="register.php" class="register-link">Belum punya akun? Daftar</a>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
