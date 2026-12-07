<?php
require_once 'config.php';
wajibAdmin();

$pesan = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $passwordLama = $_POST['password_lama'] ?? '';
    $passwordBaru = $_POST['password_baru'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    $id = (int)$_SESSION['admin_id'];

    $stmt = $conn->prepare("SELECT password FROM admins WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();

    if (!$admin || !password_verify($passwordLama, $admin['password'])) {
        $error = "Password lama tidak sesuai.";
    } elseif (strlen($passwordBaru) < 6) {
        $error = "Password baru minimal 6 karakter.";
    } elseif ($passwordBaru !== $konfirmasi) {
        $error = "Konfirmasi password tidak sama.";
    } else {
        $hash = password_hash($passwordBaru, PASSWORD_DEFAULT);

        $update = $conn->prepare("UPDATE admins SET password = ? WHERE id = ?");
        $update->bind_param("si", $hash, $id);
        $update->execute();

        $pesan = "Password berhasil diperbarui.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti Password - Stok Bluebird</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="page-heading">
    <div>
        <h1>Ganti Password</h1>
        <p>Perbarui password untuk menjaga keamanan akun admin</p>
    </div>
</div>

<?php if ($pesan): ?>
    <div class="alert alert-success"><?= aman($pesan) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-error"><?= aman($error) ?></div>
<?php endif; ?>

<div class="form-card">
    <h2>Ubah Password Admin</h2>

    <form method="POST">
        <div class="form-group">
            <label>Password Lama</label>
            <input type="password" name="password_lama"
                   placeholder="Masukkan password lama" required>
        </div>

        <div class="form-group">
            <label>Password Baru</label>
            <input type="password" name="password_baru"
                   placeholder="Minimal 6 karakter" required>
        </div>

        <div class="form-group">
            <label>Konfirmasi Password Baru</label>
            <input type="password" name="konfirmasi"
                   placeholder="Ulangi password baru" required>
        </div>

        <button type="submit" class="btn btn-primary">Simpan Password</button>
    </form>
</div>

</main></div>
</body>
</html>