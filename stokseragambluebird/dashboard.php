<?php
require_once 'config.php';
wajibAdmin();

// Flash message (ambil sekali, lalu hapus dari session)
$flashSuccess = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

$items = $conn->query("SELECT * FROM items ORDER BY nama_barang ASC")->fetch_all(MYSQLI_ASSOC);

// Kelompokkan per barang, urutkan ukuran S → XXL
$grup = [];
foreach ($items as $it) $grup[$it['nama_barang']][] = $it;
foreach ($grup as &$g) usort($g, fn($a, $b) => bandingUkuran($a['ukuran'], $b['ukuran']));
unset($g);

$totalStok = array_sum(array_column($items, 'stok'));

$perluRestock = array_values(array_filter($items, fn($i) => $i['stok'] <= STOK_MINIM));
usort($perluRestock, fn($a, $b) => $a['stok'] <=> $b['stok']);

// Stok masuk & keluar bulan ini
$awal = date('Y-m-01 00:00:00');
$stmt = $conn->prepare("SELECT jenis, COALESCE(SUM(jumlah),0) AS total
                        FROM stock_transactions WHERE tanggal >= ? GROUP BY jenis");
$stmt->bind_param("s", $awal);
$stmt->execute();
$bln = ['masuk' => 0, 'keluar' => 0];
foreach ($stmt->get_result() as $r) $bln[$r['jenis']] = (int)$r['total'];

$terbaru = $conn->query("
    SELECT t.*, i.nama_barang, i.ukuran
    FROM stock_transactions t
    JOIN items i ON t.item_id = i.id
    ORDER BY t.tanggal DESC, t.id DESC
    LIMIT 6
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Stok Bluebird</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'nav.php'; ?>

<?php if ($flashSuccess): ?>
    <div class="alert alert-success" id="flash-message">
        <?= aman($flashSuccess) ?>
    </div>
<?php endif; ?>

<div class="page-heading">
    <div>
        <h1>Dashboard</h1>
        <p><?= tanggalIndo() ?></p>
    </div>
    <a href="transaksi.php" class="btn btn-primary">+ Transaksi Baru</a>
</div>

<div class="summary-grid">
    <div class="summary-card blue">
        <div class="summary-label">Total stok</div>
        <div class="summary-number"><?= number_format($totalStok) ?></div>
        <div class="summary-note"><?= count($grup) ?> jenis · <?= count($items) ?> ukuran</div>
    </div>
    <div class="summary-card green">
        <div class="summary-label">Masuk bulan ini</div>
        <div class="summary-number">+<?= number_format($bln['masuk']) ?></div>
        <div class="summary-note">Barang yang ditambahkan</div>
    </div>
    <div class="summary-card orange">
        <div class="summary-label">Keluar bulan ini</div>
        <div class="summary-number">−<?= number_format($bln['keluar']) ?></div>
        <div class="summary-note">Barang yang dikeluarkan</div>
    </div>
    <div class="summary-card <?= $perluRestock ? 'red' : 'green' ?>">
        <div class="summary-label">Perlu restock</div>
        <div class="summary-number"><?= count($perluRestock) ?></div>
        <div class="summary-note">Stok ≤ <?= STOK_MINIM ?> pcs</div>
    </div>
</div>

<div class="dash-cols">

    <section class="table-card">
        <div class="table-heading">
            <div>
                <h2>Stok per ukuran</h2>
                <p>Klik ukuran untuk mencatat transaksi</p>
            </div>
            <div class="legend">
                <span class="dot aman"></span>Aman
                <span class="dot menipis"></span>Menipis
                <span class="dot habis"></span>Habis
            </div>
        </div>

        <div class="matrix">
            <?php if (!$grup): ?>
                <p class="empty">Belum ada data persediaan barang.</p>
            <?php endif; ?>
            <?php foreach ($grup as $nama => $daftar): ?>
                <div class="mx-row">
                    <div class="mx-name">
                        <b><?= aman($nama) ?></b>
                        <small>Total <?= number_format(array_sum(array_column($daftar, 'stok'))) ?></small>
                    </div>
                    <div class="mx-cells">
                        <?php foreach ($daftar as $d): $st = labelStok((int)$d['stok']); ?>
                            <a class="cell <?= $st ?>" href="transaksi.php"
                               title="<?= aman($nama) ?> ukuran <?= aman($d['ukuran']) ?>: <?= (int)$d['stok'] ?> (<?= $st ?>)">
                                <span class="sz"><?= aman($d['ukuran']) ?></span>
                                <span class="n"><?= number_format($d['stok']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="table-card">
        <div class="table-heading">
            <div>
                <h2>Perlu restock</h2>
                <p>Stok paling sedikit lebih dulu</p>
            </div>
        </div>
        <div class="feed">
            <?php if (!$perluRestock): ?>
                <p class="empty">Semua stok masih aman.</p>
            <?php endif; ?>
            <?php foreach (array_slice($perluRestock, 0, 7) as $p): $st = labelStok((int)$p['stok']); ?>
                <div class="feed-row">
                    <div>
                        <b><?= aman($p['nama_barang']) ?></b>
                        <small>Ukuran <?= aman($p['ukuran']) ?></small>
                    </div>
                    <span class="status <?= $st ?>"><?= $p['stok'] > 0 ? number_format($p['stok']) . ' pcs' : 'Habis' ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

</div>

<section class="table-card">
    <div class="table-heading">
        <div>
            <h2>Transaksi terbaru</h2>
            <p>Enam aktivitas terakhir</p>
        </div>
        <a href="riwayat.php" class="text-link">Lihat semua</a>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Barang</th>
                    <th>Jenis</th>
                    <th class="num">Jumlah</th>
                    <th class="num">Stok akhir</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($terbaru->num_rows > 0): ?>
                    <?php while ($row = $terbaru->fetch_assoc()): ?>
                        <tr>
                            <td><?= date('d/m H:i', strtotime($row['tanggal'])) ?></td>
                            <td><b><?= aman($row['nama_barang']) ?></b> · <?= aman($row['ukuran']) ?></td>
                            <td><span class="status <?= aman($row['jenis']) ?>"><?= ucfirst(aman($row['jenis'])) ?></span></td>
                            <td class="num"><?= $row['jenis'] == 'masuk' ? '+' : '−' ?><?= number_format($row['jumlah']) ?></td>
                            <td class="num"><?= number_format($row['stok_sesudah']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="empty">Belum ada transaksi.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

</main></div>

<script>
    const flash = document.getElementById('flash-message');
    if (flash) {
        setTimeout(() => {
            flash.style.opacity = '0';
            setTimeout(() => flash.remove(), 500);
        }, 3000);
    }
</script>

</body>
</html>