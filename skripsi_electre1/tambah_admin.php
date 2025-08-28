<?php
session_start();
include 'config.php';
include 'session_check.php';

// Pastikan hanya admin yang bisa akses
require_admin();

$success = '';
$error = '';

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

// Proses tambah user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $name = sanitize_input($_POST['name'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'user';

    // Validasi input
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "Semua field harus diisi!";
    } elseif (!validate_email($email)) {
        $error = "Format email tidak valid!";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } elseif ($password !== $confirm_password) {
        $error = "Konfirmasi password tidak cocok!";
    } elseif (!in_array($role, ['admin', 'user'])) {
        $error = "Role tidak valid!";
    } else {
        // Cek apakah email sudah terdaftar
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows > 0) {
            $error = "Email sudah terdaftar!";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user baru
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $hashed_password, $role);
            
            if ($stmt->execute()) {
                $success = "User berhasil ditambahkan!";
            } else {
                $error = "Gagal menambahkan user!";
            }
        }
    }
}

// Proses edit user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_user'])) {
    $edit_id = intval($_POST['edit_id']);
    $name = sanitize_input($_POST['edit_name'] ?? '');
    $email = sanitize_input($_POST['edit_email'] ?? '');
    $role = $_POST['edit_role'] ?? 'user';
    $password = $_POST['edit_password'] ?? '';
    $update_query = "UPDATE users SET name=?, email=?, role=?";
    $params = [$name, $email, $role];
    $types = "sss";
    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $update_query .= ", password=?";
        $params[] = $hashed_password;
        $types .= "s";
    }
    $update_query .= " WHERE id=?";
    $params[] = $edit_id;
    $types .= "i";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param($types, ...$params);
    if ($stmt->execute()) {
        $success = "User berhasil diupdate!";
    } else {
        $error = "Gagal update user!";
    }
}

// Proses hapus user
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    if ($delete_id != get_user_id()) { // Tidak bisa hapus diri sendiri
        $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
        $stmt->bind_param("i", $delete_id);
        if ($stmt->execute()) {
            $success = "User berhasil dihapus!";
        } else {
            $error = "Gagal menghapus user!";
        }
    } else {
        $error = "Tidak bisa menghapus user yang sedang login!";
    }
}

// Ambil daftar user (tanpa created_at)
$users = $conn->query("SELECT id, name, email, role FROM users ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah User - Sistem ELECTRE</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .main-content { background: #fff; border-radius: 20px; box-shadow: 0 10px 30px rgba(102,126,234,0.10); margin: 40px auto 0 auto; max-width: 1200px; padding: 40px 30px 30px 30px; }
        .page-title { color: #667eea; font-weight: 700; margin-bottom: 30px; }
        .breadcrumb { background: none; padding: 0; margin-bottom: 30px; }
        .card { border-radius: 16px; box-shadow: 0 2px 8px rgba(102,126,234,0.08); margin-bottom: 25px; }
        .card-header { border-radius: 16px 16px 0 0; font-weight: 600; background: #f8f9fa; }
        .form-control, .form-select { border-radius: 8px; border: 2px solid #e9ecef; }
        .form-control:focus, .form-select:focus { border-color: #667eea; box-shadow: 0 0 0 0.2rem rgba(102,126,234,0.25); }
        .btn { font-weight: 600; border-radius: 8px; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }
        .btn-success { background: linear-gradient(135deg, #4caf50 0%, #8bc34a 100%); border: none; }
        .btn-danger { background: linear-gradient(135deg, #f44336 0%, #e91e63 100%); border: none; }
        .table th { background: #f8f9fa; font-weight: 700; }
        .badge { font-size: 0.9rem; padding: 8px 16px; border-radius: 20px; }
        .badge-admin { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .badge-user { background: linear-gradient(135deg, #4caf50 0%, #8bc34a 100%); color: white; }
        @media (max-width: 767px) { .main-content { padding: 18px 2vw; } .page-title { font-size: 1.2rem; } }
    </style>
</head>
<body>
<div class="main-content">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="admin_dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Tambah User</li>
        </ol>
    </nav>
    
    <h1 class="page-title"><i class="fas fa-user-plus"></i> Tambah User</h1>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Form Tambah User -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-plus"></i> Tambah User Baru</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="add_user" value="1">
                        <div class="mb-3">
                            <label for="name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" required 
                                   value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" required
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password" name="password" required>
                            <small class="text-muted">Minimal 6 karakter</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="user" <?= ($_POST['role'] ?? '') == 'user' ? 'selected' : '' ?>>User</option>
                                <option value="admin" <?= ($_POST['role'] ?? '') == 'admin' ? 'selected' : '' ?>>Admin</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-save"></i> Tambah User
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Daftar User -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-users"></i> Daftar User</h5>
                </div>
                <div class="card-body">
                    <?php if ($users->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($user = $users->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($user['name']) ?></strong></td>
                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                    <td>
                                        <?php if ($user['role'] == 'admin'): ?>
                                            <span class="badge badge-admin"><i class="fas fa-crown"></i> Admin</span>
                                        <?php else: ?>
                                            <span class="badge badge-user"><i class="fas fa-user"></i> User</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editUserModal<?= $user['id'] ?>"><i class="fas fa-edit"></i></button>
                                        <?php if ($user['id'] != get_user_id()): ?>
                                        <a href="?delete_id=<?= $user['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus user ini?')"><i class="fas fa-trash"></i></a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <!-- Modal Edit User -->
                                <div class="modal fade" id="editUserModal<?= $user['id'] ?>" tabindex="-1" aria-labelledby="editUserModalLabel<?= $user['id'] ?>" aria-hidden="true">
                                  <div class="modal-dialog">
                                    <div class="modal-content">
                                      <form method="post">
                                        <input type="hidden" name="edit_user" value="1">
                                        <input type="hidden" name="edit_id" value="<?= $user['id'] ?>">
                                        <div class="modal-header">
                                          <h5 class="modal-title" id="editUserModalLabel<?= $user['id'] ?>">Edit User</h5>
                                          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                          <div class="mb-3">
                                            <label class="form-label">Nama Lengkap</label>
                                            <input type="text" class="form-control" name="edit_name" value="<?= htmlspecialchars($user['name']) ?>" required>
                                          </div>
                                          <div class="mb-3">
                                            <label class="form-label">Email</label>
                                            <input type="email" class="form-control" name="edit_email" value="<?= htmlspecialchars($user['email']) ?>" required>
                                          </div>
                                          <div class="mb-3">
                                            <label class="form-label">Role</label>
                                            <select class="form-select" name="edit_role" required>
                                              <option value="user" <?= $user['role'] == 'user' ? 'selected' : '' ?>>User</option>
                                              <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                                            </select>
                                          </div>
                                          <div class="mb-3">
                                            <label class="form-label">Password Baru <small class="text-muted">(Kosongkan jika tidak ingin mengubah)</small></label>
                                            <input type="password" class="form-control" name="edit_password" placeholder="Password baru">
                                          </div>
                                        </div>
                                        <div class="modal-footer">
                                          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                          <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                                        </div>
                                      </form>
                                    </div>
                                  </div>
                                </div>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">Belum ada user</h5>
                        <p class="text-muted">Silakan tambah user terlebih dahulu.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="text-center mt-4">
        <a href="admin_dashboard.php" class="btn btn-success btn-lg">
            <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
