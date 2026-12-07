
<?php
require_once 'config.php';
wajibAdmin();

$pesan = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id = (int)($_POST['item_id'] ?? 0);
    $jenis = $_POST['jenis'] ?? '';
    $jumlah = (int)($_POST['jumlah'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');

    if ($item_id <= 0 || !in_array($jenis, ['masuk', 'keluar']) || $jumlah <= 0) {
        $error = "Data transaksi tidak valid.";
    } else {
        try {
            $conn->begin_transaction();

            // Ambil stok barang berdasarkan ID dan kunci data
            $stmt = $conn->prepare("
                SELECT stok, nama_barang, ukuran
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

            $stokSebelum = (int)$item['stok'];

            // Periksa ketersediaan stok
            if ($jenis === 'keluar' && $jumlah > $stokSebelum) {
                throw new Exception("Stok tidak mencukupi untuk transaksi keluar.");
            }

            // Hitung stok setelah transaksi
            $stokSesudah = ($jenis === 'masuk')
                ? $stokSebelum + $jumlah
                : $stokSebelum - $jumlah;

            // Perbarui stok barang
            $update = $conn->prepare("
                UPDATE items SET stok = ? WHERE id = ?
            ");
            $update->bind_param("ii", $stokSesudah, $item_id);
            $update->execute();

            // Tambahkan informasi barang dan ukuran ke keterangan
            $namaBarang = $item['nama_barang'];
            $ukuran = $item['ukuran'];

            $detail = $namaBarang . " ukuran " . $ukuran;

            $keteranganLengkap = $keterangan
                ? $detail . " - " . $keterangan
                : $detail;

            // Simpan riwayat transaksi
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
                $stokSebelum,
                $stokSesudah,
                $keteranganLengkap
            );

            $insert->execute();

            $conn->commit();

            $pesan = "Transaksi " . $jenis . " berhasil disimpan untuk "
                . $namaBarang . " ukuran " . $ukuran . ".";

        } catch (Throwable $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

// Ambil seluruh barang berdasarkan nama dan ukuran
$items = $conn->query("
    SELECT * FROM items
    ORDER BY nama_barang ASC, ukuran ASC
");

$daftarBarang = $conn->query("
    SELECT * FROM items
    ORDER BY nama_barang ASC, ukuran ASC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Stok - Stok Bluebird</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="page-heading">
    <div>
        <h1>Transaksi Stok</h1>
        <p>Catat penambahan dan pengurangan persediaan barang</p>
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
    <h2>Form Transaksi Barang</h2>
    <p class="form-description">
        Pilih jenis barang dan ukuran untuk melakukan transaksi stok.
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
                        (Stok: <?= number_format($item['stok']) ?>)
                    </option>
                <?php endwhile; ?>

            </select>
        </div>

        <div class="form-group">
            <label>Jenis Transaksi</label>

            <select name="jenis" required>
                <option value="">-- Pilih Jenis --</option>
                <option value="masuk">Stok Masuk</option>
                <option value="keluar">Stok Keluar</option>
            </select>
        </div>

        <div class="form-group">
            <label>Jumlah Barang</label>

            <input type="number"
                   name="jumlah"
                   min="1"
                   placeholder="Masukkan jumlah barang"
                   required>
        </div>

        <div class="form-group">
            <label>Keterangan</label>

            <textarea name="keterangan"
                      rows="4"
                      placeholder="Contoh: Penambahan stok seragam"></textarea>
        </div>

        <button type="submit" class="btn btn-primary">
            Simpan Transaksi
        </button>

        <button type="reset" class="btn btn-light">
            Reset
        </button>

    </form>
</div>

<div class="table-card">

    <div class="table-heading">
        <div>
            <h2>Stok Saat Ini</h2>
            <p>Jumlah persediaan setiap barang berdasarkan ukuran</p>
        </div>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Barang</th>
                    <th>Ukuran</th>
                    <th>Jumlah Stok</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($daftarBarang->num_rows > 0): ?>

                    <?php $no = 1; while ($item = $daftarBarang->fetch_assoc()): ?>

                        <tr>
                            <td><?= $no++ ?></td>

                            <td>
                                <?= aman($item['nama_barang']) ?>
                            </td>

                            <td>
                                <?= aman($item['ukuran']) ?>
                            </td>

                            <td>
                                <?= number_format($item['stok']) ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="empty">
                            Belum ada data stok barang.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>
    </div>

</div>

</main></div>

</body>
</html>
