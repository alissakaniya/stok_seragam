
<?php
require_once 'config.php';
wajibAdmin();

$filter = $_GET['jenis'] ?? '';
$q = trim($_GET['q'] ?? '');

$where = []; $tipe = ''; $isi = [];
if (in_array($filter, ['masuk', 'keluar'])) {
    $where[] = 't.jenis = ?'; $tipe .= 's'; $isi[] = $filter;
}
if ($q !== '') {
    $where[] = '(t.keterangan LIKE ? OR i.nama_barang LIKE ?)';
    $tipe .= 'ss'; $isi[] = "%$q%"; $isi[] = "%$q%";
}

$stmt = $conn->prepare("
    SELECT t.*, i.nama_barang, i.ukuran
    FROM stock_transactions t
    JOIN items i ON t.item_id = i.id
    " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
    ORDER BY t.tanggal DESC, t.id DESC
");
if ($tipe) $stmt->bind_param($tipe, ...$isi);
$stmt->execute();
$data = $stmt->get_result();

// Ekspor ke CSV (bisa dibuka di Excel)
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="riwayat-stok-' . date('Ymd') . '.csv"');
    echo "\xEF\xBB\xBF";
    $o = fopen('php://output', 'w');
    fputcsv($o, ['Tanggal','Barang','Ukuran','Jenis','Jumlah','Stok Sebelum','Stok Sesudah','Keterangan'], ';', '"', '\\');
    foreach ($data as $x) {
        fputcsv($o, [$x['tanggal'],$x['nama_barang'],$x['ukuran'],$x['jenis'],$x['jumlah'],$x['stok_sebelum'],$x['stok_sesudah'],$x['keterangan']], ';', '"', '\\');
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi - Stok Bluebird</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="page-heading">
    <div>
        <h1>Riwayat Transaksi</h1>
        <p>Daftar seluruh aktivitas perubahan stok barang</p>
    </div>
</div>

<div class="table-card">
    <div class="table-heading">
        <div>
            <h2>Data Riwayat</h2>
            <p>Gunakan filter untuk melihat jenis transaksi tertentu</p>
        </div>

        <form method="GET" class="inline-filter">
            <input type="search" name="q" value="<?= aman($q) ?>" placeholder="Cari barang / keterangan">
            <select name="jenis">
                <option value="">Semua Transaksi</option>
                <option value="masuk" <?= $filter == 'masuk' ? 'selected' : '' ?>>Stok Masuk</option>
                <option value="keluar" <?= $filter == 'keluar' ? 'selected' : '' ?>>Stok Keluar</option>
            </select>
            <button class="btn btn-primary" type="submit">Filter</button>
            <a class="btn btn-light" href="?<?= aman(http_build_query(['jenis'=>$filter,'q'=>$q,'export'=>1])) ?>">Ekspor CSV</a>
        </form>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Tanggal</th>
                    <th>Nama Barang</th>
                    <th>Ukuran</th>
                    <th>Jenis Transaksi</th>
                    <th>Jumlah</th>
                    <th>Stok Sebelum</th>
                    <th>Stok Sesudah</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($data->num_rows > 0): ?>
                    <?php $no = 1; while ($row = $data->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($row['tanggal'])) ?></td>
                            <td><?= aman($row['nama_barang']) ?></td>
                            <td><?= aman($row['ukuran']) ?></td>
                            <td>
                                <span class="status <?= aman($row['jenis']) ?>">
                                    <?= ucfirst(aman($row['jenis'])) ?>
                                </span>
                            </td>
                            <td><?= number_format($row['jumlah']) ?></td>
                            <td><?= number_format($row['stok_sebelum']) ?></td>
                            <td><?= number_format($row['stok_sesudah']) ?></td>
                            <td><?= aman($row['keterangan'] ?: '-') ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="empty">
                            Belum ada riwayat transaksi.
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
