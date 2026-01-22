<?php
session_start();               
require 'koneksi.php';         // koneksi ke database

// cek login kalau belum, balik ke login
if (!isset($_SESSION['LOGGED_IN']) || $_SESSION['LOGGED_IN'] !== true) {
  header('Location: login.php'); exit;
}

// ambil data user dari session
$current = $_SESSION['AUTH_USER'];
$role = $current['role'];         

$today = date('Y-m-d');        

if ($role === 'admin') {
    // admin: hitung total penghasilan hari ini
    $stmt = $conn->prepare("SELECT SUM(total) AS total_harian FROM transaksi WHERE DATE(tanggal) = ?");
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $total_harian = $result['total_harian'] ?? 0;
    $stmt->close();
} else {
    // petugas: hitung jumlah transaksi hari ini
    $stmt = $conn->prepare("SELECT COUNT(*) AS jml_transaksi FROM transaksi WHERE DATE(tanggal) = ?");
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $jml_transaksi = $result['jml_transaksi'] ?? 0;
    $stmt->close();
}

include 'navbar.php';
?>

  <div class="d-flex justify-content-center align-items-center vh-100"
       style="background: url('assets/img/dwnld.jpeg') no-repeat center center; background-size: cover;">
       
    <div class="card text-center shadow-lg p-5 w-50" style="background: rgba(255, 255, 255, 0.6);">
      <div class="card-body">
        <?php if ($role === 'admin'): ?>
          <h5 class="card-title fs-3 mb-4">Pendapatan Hari Ini (<?= date("d-m-Y") ?>)</h5>
          <h1 class="display-3 fw-bold my-4">Rp <?= number_format($total_harian, 0, ',', '.') ?></h1>
          <a href="laporan.php?tanggal=<?= $today ?>" class="btn btn-lg btn-primary px-5 py-3">
            <i class="bi bi-journal-text"></i> Lihat Laporan
          </a>
        <?php else: ?>
          <h5 class="card-title fs-3 mb-4">Jumlah Transaksi Hari Ini (<?= date("d-m-Y") ?>)</h5>
          <h1 class="display-3 fw-bold my-4"><?= $jml_transaksi ?></h1>
          <a href="transaksi.php?tanggal=<?= $today ?>" class="btn btn-lg btn-primary px-5 py-3">
            <i class="bi bi-cart-check"></i> Transaksi
            </a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php echo '</div>'; // tutup wrapper dari navbar.php ?>
