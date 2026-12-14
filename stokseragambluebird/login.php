<?php
require_once 'config.php';

if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}

// Membuat akun admin pertama jika belum tersedia
$cek = $conn->query("SELECT COUNT(*) AS total FROM admins");
$data = $cek->fetch_assoc();

if ($data['total'] == 0) {
    $username = "admin";
    $password = password_hash("admin123", PASSWORD_DEFAULT);

    $stmt = $conn->prepare(
        "INSERT INTO admins (username, password) VALUES (?, ?)"
    );
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();

    $admin = $stmt->get_result()->fetch_assoc();

    if ($admin && password_verify($password, $admin['password'])) {
        session_regenerate_id(true);

        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['flash_success'] = "Login berhasil! Selamat datang, " . $admin['username'] . ".";

        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Username atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Stok Bluebird</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-body">

<div class="login-container">
    <div class="login-logo">BLUEBIRD</div>
    <h2>Stok Seragam</h2>
    <p class="login-subtitle">Silakan masuk ke akun admin</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= aman($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <label>Username</label>
        <input type="text" name="username" placeholder="Masukkan username" required>

        <label>Password</label>
        <input type="password" name="password" placeholder="Masukkan password" required>

        <button type="submit" class="btn btn-primary login-button">
            Masuk
        </button>
    </form>

    <p class="login-footer">Sistem Manajemen Stok Seragam Bluebird</p>
</div>

</body>
</html>