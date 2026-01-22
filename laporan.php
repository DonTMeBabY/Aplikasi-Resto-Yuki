<?php
session_start();
require 'koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['LOGGED_IN']) || $_SESSION['LOGGED_IN'] !== true)
  header('Location: login.php');

include 'navbar.php';

// --- Ambil filter rentang tanggal dari GET ---
$from = $_GET['from'] ?? ''; // tanggal awal
$to   = $_GET['to'] ?? '';   // tanggal akhir

$where = "";   // kondisi WHERE
$params = [];  // parameter untuk bind_param
$types  = "";  // tipe data parameter

// Jika ada from & to → BETWEEN
if ($from && $to) {
  $where = "WHERE DATE(t.tanggal) BETWEEN ? AND ?";
  $params = [$from, $to];
  $types = "ss";
} 
// Jika hanya from → >=
elseif ($from) {
  $where = "WHERE DATE(t.tanggal) >= ?";
  $params = [$from];
  $types = "s";
} 
// Jika hanya to → <=
elseif ($to) {
  $where = "WHERE DATE(t.tanggal) <= ?";
  $params = [$to];
  $types = "s";
}

// --- Query data transaksi direkap per tanggal ---
$sql = "
    SELECT DATE(t.tanggal) as tanggal, SUM(t.total) as total_harian
    FROM transaksi t
    LEFT JOIN pelanggan p ON t.pelanggan_id = p.pelanggan_id
    $where
    GROUP BY DATE(t.tanggal)
    ORDER BY DATE(t.tanggal) ASC
";

// Siapkan query
$stmt = $conn->prepare($sql);

// Jika ada parameter (from / to), bind ke query
if (!empty($params)) {
  $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

// Simpan hasil ke array
$rekap = [];
$total_semua = 0;
while ($row = $result->fetch_assoc()) {
  $rekap[] = $row;
  $total_semua += $row['total_harian']; // jumlahkan total
}
$stmt->close();
?>

<h3>Laporan & Rekap</h3>

<!-- Filter Rentang Tanggal -->
<form method="get" class="row g-2 mb-3">
  <div class="col-md-3">
    <label>Dari Tanggal</label>
    <input type="date" name="from" class="form-control" value="<?= htmlspecialchars($from) ?>">
  </div>
  <div class="col-md-3">
    <label>Sampai Tanggal</label>
    <input type="date" name="to" class="form-control" value="<?= htmlspecialchars($to) ?>">
  </div>
  <div class="col-auto d-flex align-items-end">
    <button type="submit" class="btn btn-primary me-2">
      <i class="bi bi-funnel"></i> Filter
    </button>
    <a href="laporan.php" class="btn btn-secondary">
      <i class="bi bi-arrow-repeat"></i> Reset
    </a>
  </div>
</form>

<!-- Total keseluruhan -->
<div class="alert alert-info">
  Total penjualan <?= $from ?: 'awal' ?> sampai <?= $to ?: 'hari ini' ?>:
  <strong>Rp <?= number_format($total_semua, 0, ',', '.') ?></strong>
</div>

<?php if (empty($rekap)): ?>
  <!-- Jika tidak ada transaksi -->
  <div class="alert alert-secondary">
    Tidak ada transaksi pada rentang tanggal ini.
  </div>
<?php else: ?>
  <!-- Jika ada transaksi, tampilkan tabel -->
  <table class="table table-bordered table-striped">
    <thead class="table-dark">
      <tr>
        <th>Tanggal</th>
        <th>Total Harian</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rekap as $r): ?>
        <tr>
          <!-- Format tanggal ke d-m-Y -->
          <td><?= date("d-m-Y", strtotime($r['tanggal'])) ?></td>
          <td>Rp <?= number_format($r['total_harian'], 0, ',', '.') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
