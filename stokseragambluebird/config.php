<?php
date_default_timezone_set('Asia/Jakarta');

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_stokseragam";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function aman($data) {
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}

function wajibAdmin() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: login.php");
        exit;
    }
}

// Stok di bawah atau sama dengan angka ini dianggap menipis
const STOK_MINIM = 10;

function labelStok($s) {
    return $s <= 0 ? 'habis' : ($s <= STOK_MINIM ? 'menipis' : 'aman');
}

function tanggalIndo($ts = null) {
    $ts = $ts ?? time();
    $h = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    $b = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return $h[date('w',$ts)] . ', ' . date('j',$ts) . ' ' . $b[(int)date('n',$ts)] . ' ' . date('Y',$ts);
}

function bobotUkuran($u) {
    $u = strtoupper(trim($u));
    $p = ['XXS'=>0,'XS'=>1,'S'=>2,'M'=>3,'L'=>4,'XL'=>5,'XXL'=>6,'2XL'=>6,'XXXL'=>7,'3XL'=>7,'4XL'=>8];
    if (isset($p[$u])) return $p[$u];
    return is_numeric($u) ? 100 + (float)$u : 1000;
}

function bandingUkuran($a, $b) {
    return (bobotUkuran($a) <=> bobotUkuran($b)) ?: strnatcasecmp($a, $b);
}
?>