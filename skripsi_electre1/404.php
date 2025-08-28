<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>404 Not Found</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .error-container { min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .card { border-radius: 20px; box-shadow: 0 10px 30px rgba(102,126,234,0.10); padding: 50px 40px; max-width: 420px; width: 100%; text-align: center; }
        .error-code { font-size: 5rem; font-weight: 700; color: #ff9800; }
        .error-title { font-size: 2rem; font-weight: 700; color: #667eea; margin-bottom: 10px; }
        .error-message { color: #666; margin-bottom: 30px; }
        .btn { font-weight: 600; border-radius: 8px; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }
    </style>
</head>
<body>
<div class="error-container">
    <div class="card">
        <div class="error-code"><i class="fas fa-exclamation-triangle"></i> 404</div>
        <div class="error-title">Halaman Tidak Ditemukan</div>
        <div class="error-message">Maaf, halaman yang Anda cari tidak ditemukan.<br>Periksa URL atau kembali ke dashboard.</div>
        <a href="index.php" class="btn btn-primary mb-2 w-100"><i class="fas fa-home"></i> Kembali ke Beranda</a>
        <a href="login.php" class="btn btn-outline-secondary w-100"><i class="fas fa-sign-in-alt"></i> Login</a>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 