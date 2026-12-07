<?php
require_once 'config.php';
wajibAdmin();

$jenisLaporan = $_GET['jenis'] ?? 'harian';
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$bulan = $_GET['bulan'] ?? date('Y-m');
$tahun = $_GET['tahun'] ?? date('Y');

if (!in_array($jenisLaporan, ['harian', 'bulanan', 'tahunan'])) {
    $jenisLaporan = 'harian';
}

if ($jenisLaporan === 'harian') {
    $awal = $tanggal . " 00:00:00";
    $akhir = date('Y-m-d', strtotime($tanggal . ' +1 day')) . " 00:00:00";
    $judulPeriode = date('d-m-Y', strtotime($tanggal));
} elseif ($jenisLaporan === 'bulanan') {
    $awal = $bulan . "-01 00:00:00";
    $akhir = date('Y-m-d H:i:s', strtotime($awal . ' +1 month'));
    $judulPeriode = date('F Y', strtotime($awal));
} else {
    $awal = $tahun . "-01-01 00:00:00";
    $akhir = ((int)$tahun + 1) . "-01-01 00:00:00";
    $judulPeriode = $tahun;
}

$stmt = $conn->prepare("
    SELECT t.*, i.nama_barang
    FROM stock_transactions t
    JOIN items i ON t.item_id = i.id
    WHERE t.tanggal >= ? AND t.tanggal < ?
    ORDER BY t.tanggal DESC, t.id DESC
");
$stmt->bind_param("ss", $awal, $akhir);
$stmt->execute();
$data = $stmt->get_result();

$stmtMasuk = $conn->prepare("
    SELECT COALESCE(SUM(jumlah), 0) AS total
    FROM stock_transactions
    WHERE jenis = 'masuk' AND tanggal >= ? AND tanggal < ?
");
$stmtMasuk->bind_param("ss", $awal, $akhir);
$stmtMasuk->execute();
$totalMasuk = $stmtMasuk->get_result()->fetch_assoc()['total'];

$stmtKeluar = $conn->prepare("
    SELECT COALESCE(SUM(jumlah), 0) AS total
    FROM stock_transactions
    WHERE jenis = 'keluar' AND tanggal >= ? AND tanggal < ?
");
$stmtKeluar->bind_param("ss", $awal, $akhir);
$stmtKeluar->execute();
$totalKeluar = $stmtKeluar->get_result()->fetch_assoc()['total'];

$totalTransaksi = $data->num_rows;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Stok - Stok Bluebird</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="page-heading">
    <div>
        <h1>Laporan Stok</h1>
        <p>Laporan transaksi persediaan barang berdasarkan periode</p>
    </div>
</div>

<div class="form-card no-print">
    <h2>Filter Laporan</h2>

    <form method="GET" class="filter-form">
        <div class="form-group">
            <label>Jenis Laporan</label>
            <select name="jenis" id="jenisLaporan" onchange="ubahFilter()">
                <option value="harian" <?= $jenisLaporan == 'harian' ? 'selected' : '' ?>>Harian</option>
                <option value="bulanan" <?= $jenisLaporan == 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
                <option value="tahunan" <?= $jenisLaporan == 'tahunan' ? 'selected' : '' ?>>Tahunan</option>
            </select>
        </div>

        <div class="form-group" id="filterHarian">
            <label>Pilih Tanggal</label>
            <input type="date" name="tanggal" value="<?= aman($tanggal) ?>">
        </div>

        <div class="form-group" id="filterBulanan">
            <label>Pilih Bulan</label>
            <input type="month" name="bulan" value="<?= aman($bulan) ?>">
        </div>

        <div class="form-group" id="filterTahunan">
            <label>Pilih Tahun</label>
            <input type="number" name="tahun" min="2000" max="2100"
                   value="<?= aman($tahun) ?>">
        </div>

        <button type="submit" class="btn btn-primary">Tampilkan</button>
    </form>
</div>

<div class="section-heading">
    <div>
        <h2>Hasil Laporan</h2>
        <p>Periode: <?= aman($judulPeriode) ?></p>
    </div>

    <button onclick="window.print()" class="btn btn-dark no-print">
        Cetak Laporan
    </button>
</div>

<div class="summary-grid report-summary">
    <div class="summary-card blue">
        <div class="summary-label">Jumlah Transaksi</div>
        <div class="summary-number"><?= number_format($totalTransaksi) ?></div>
    </div>
    <div class="summary-card green">
        <div class="summary-label">Total Barang Masuk</div>
        <div class="summary-number"><?= number_format($totalMasuk) ?></div>
    </div>
    <div class="summary-card orange">
        <div class="summary-label">Total Barang Keluar</div>
        <div class="summary-number"><?= number_format($totalKeluar) ?></div>
    </div>
</div>

<div class="table-card">
    <div class="table-heading">
        <div>
            <h2>Rincian Transaksi</h2>
            <p>Data transaksi pada periode yang dipilih</p>
        </div>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Tanggal</th>
                    <th>Nama Barang</th>
                    <th>Jenis</th>
                    <th>Jumlah</th>
                    <th>Stok Sebelum</th>
                    <th>Stok Sesudah</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($totalTransaksi > 0): ?>
                    <?php $no = 1; while ($row = $data->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($row['tanggal'])) ?></td>
                            <td><?= aman($row['nama_barang']) ?></td>
                            <td>
                                <span class="status <?= $row['jenis'] ?>">
                                    <?= ucfirst($row['jenis']) ?>
                                </span>
                            </td>
                            <td><?= number_format($row['jumlah']) ?></td>
                            <td><?= number_format($row['stok_sebelum']) ?></td>
                            <td><?= number_format($row['stok_sesudah']) ?></td>
                            <td><?= aman($row['keterangan'] ?: '-') ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="empty">Tidak ada transaksi pada periode ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="print-footer">
    Dicetak pada <?= date('d-m-Y H:i') ?>
</div>

</main></div>

<script>
function ubahFilter() {
    const jenis = document.getElementById('jenisLaporan').value;

    document.getElementById('filterHarian').style.display =
        jenis === 'harian' ? 'block' : 'none';

    document.getElementById('filterBulanan').style.display =
        jenis === 'bulanan' ? 'block' : 'none';

    document.getElementById('filterTahunan').style.display =
        jenis === 'tahunan' ? 'block' : 'none';
}
ubahFilter();
</script>

</body>
</html>