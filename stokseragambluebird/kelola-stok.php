
<?php
require_once 'config.php';
wajibAdmin();

$pesan = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id = (int)($_POST['item_id'] ?? 0);
    $stokBaru = filter_var($_POST['stok_baru'] ?? null, FILTER_VALIDATE_INT);

    if ($item_id <= 0 || $stokBaru === false || $stokBaru < 0) {
        $error = "Masukkan data stok yang valid.";
    } else {
        try {
            $conn->begin_transaction();

            // Ambil data barang beserta ukurannya
            $stmt = $conn->prepare("
                SELECT nama_barang, ukuran, stok
                FROM items
                WHERE id = ?
                FOR UPDATE
            ");
            $stmt->bind_param("i", $item_id);
            $stmt->execute();
            $item = $stmt->get_result()->fetch_assoc();

            if (!$item) {
                throw new Exception("Barang tidak ditemukan.");
            }

            $stokLama = (int)$item['stok'];
            $selisih = $stokBaru - $stokLama;

            if ($selisih !== 0) {
                $jenis = $selisih > 0 ? 'masuk' : 'keluar';
                $jumlah = abs($selisih);

                $namaBarang = $item['nama_barang'];
                $ukuran = $item['ukuran'];

                $keterangan = "Penyesuaian stok "
                    . $namaBarang . " ukuran " . $ukuran;

                // Perbarui stok berdasarkan ID barang
                $update = $conn->prepare("
                    UPDATE items
                    SET stok = ?
                    WHERE id = ?
                ");
                $update->bind_param("ii", $stokBaru, $item_id);
                $update->execute();

                // Simpan riwayat perubahan stok
                $insert = $conn->prepare("
                    INSERT INTO stock_transactions
                    (item_id, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                $insert->bind_param(
                    "isiiis",
                    $item_id,
                    $jenis,
                    $jumlah,
                    $stokLama,
                    $stokBaru,
                    $keterangan
                );

                $insert->execute();
            }

            $conn->commit();

            $pesan = "Stok " . $item['nama_barang']
                . " ukuran " . $item['ukuran']
                . " berhasil diperbarui.";

        } catch (Throwable $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

// Ambil daftar barang berdasarkan nama dan ukuran
$items = $conn->query("
    SELECT * FROM items
    ORDER BY nama_barang ASC, ukuran ASC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Stok - Stok Bluebird</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="page-heading">
    <div>
        <h1>Pengaturan Stok</h1>
        <p>Atur jumlah persediaan barang berdasarkan ukuran</p>
    </div>
</div>

<?php if ($pesan): ?>
    <div class="alert alert-success">
        <?= aman($pesan) ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-error">
        <?= aman($error) ?>
    </div>
<?php endif; ?>

<div class="form-card">
    <h2>Perbarui Jumlah Stok</h2>

    <p class="form-description">
        Pilih nama barang dan ukuran, kemudian masukkan jumlah stok
        terbaru. Perubahan stok akan dicatat dalam riwayat transaksi.
    </p>

    <form method="POST">

        <div class="form-group">
            <label>Nama Barang dan Ukuran</label>

            <select name="item_id" required>
                <option value="">-- Pilih Barang --</option>

                <?php while ($item = $items->fetch_assoc()): ?>
                    <option value="<?= $item['id'] ?>">
                        <?= aman($item['nama_barang']) ?>
                        - Ukuran <?= aman($item['ukuran']) ?>
                        (Stok saat ini: <?= number_format($item['stok']) ?>)
                    </option>
                <?php endwhile; ?>

            </select>
        </div>

        <div class="form-group">
            <label>Jumlah Stok Baru</label>

            <input type="number"
                   name="stok_baru"
                   min="0"
                   placeholder="Masukkan jumlah stok"
                   required>
        </div>

        <button type="submit"
                class="btn btn-primary"
                onclick="return confirm('Simpan perubahan stok?')">
            Simpan Perubahan
        </button>

    </form>
</div>

</main></div>

</body>
</html>
