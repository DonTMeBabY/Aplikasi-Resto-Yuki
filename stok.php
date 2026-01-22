<?php
// stok.php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['LOGGED_IN']) || $_SESSION['LOGGED_IN'] !== true) {
    header('Location: login.php');
    exit;
}

$current = $_SESSION['AUTH_USER'];
$role = $current['role'];

// Filter tanggal
$filter = $_GET['filter'] ?? 'hari';
$today = date('Y-m-d');
$month = date('Y-m');
$year = date('Y');

$whereMasuk = $whereKeluar = "1=1";
if ($filter === 'hari') {
    $whereMasuk = "DATE(tanggal) = '$today'";
    $whereKeluar = "DATE(t.tanggal) = '$today'";
} elseif ($filter === 'bulan') {
    $whereMasuk = "DATE_FORMAT(tanggal,'%Y-%m') = '$month'";
    $whereKeluar = "DATE_FORMAT(t.tanggal,'%Y-%m') = '$month'";
} elseif ($filter === 'tahun') {
    $whereMasuk = "YEAR(tanggal) = '$year'";
    $whereKeluar = "YEAR(t.tanggal) = '$year'";
} elseif ($filter === 'tanggal' && isset($_GET['tanggal'])) {
    $tgl = $_GET['tanggal'];
    $whereMasuk = "DATE(tanggal) = '$tgl'";
    $whereKeluar = "DATE(t.tanggal) = '$tgl'";
}

// Ambil data barang
$sql = "
SELECT 
    b.barang_id,
    b.nama_barang,
    b.harga,
    b.stok,
    COALESCE(m.total_masuk,0) AS stok_masuk,
    COALESCE(k.total_keluar,0) AS stok_keluar
FROM barang b
LEFT JOIN (
    SELECT barang_id, SUM(jumlah) AS total_masuk 
    FROM stok_masuk 
    WHERE $whereMasuk
    GROUP BY barang_id
) m ON b.barang_id = m.barang_id
LEFT JOIN (
    SELECT d.barang_id, SUM(d.qty) AS total_keluar
    FROM detail_transaksi d
    JOIN transaksi t ON d.transaksi_id = t.transaksi_id
    WHERE $whereKeluar
    GROUP BY d.barang_id
) k ON b.barang_id = k.barang_id
ORDER BY b.barang_id DESC
";
$result = $conn->query($sql);

include 'navbar.php';
?>

<h3>Laporan Stok</h3>

<!-- Filter -->
<form method="get" class="mb-3 d-flex">
  <select name="filter" class="form-select me-2" style="width:200px" onchange="this.form.submit()">
    <option value="hari" <?= $filter=='hari'?'selected':'' ?>>Hari ini</option>
    <option value="bulan" <?= $filter=='bulan'?'selected':'' ?>>Bulan ini</option>
    <option value="tahun" <?= $filter=='tahun'?'selected':'' ?>>Tahun ini</option>
    <option value="tanggal" <?= $filter=='tanggal'?'selected':'' ?>>Pilih Tanggal</option>
  </select>
  <?php if ($filter=='tanggal'): ?>
    <input type="date" name="tanggal" value="<?= $_GET['tanggal'] ?? '' ?>" class="form-control me-2" style="width:200px">
    <button class="btn btn-primary">Tampilkan</button>
  <?php endif; ?>
</form>

<table class="table table-bordered table-hover table-striped align-middle">
  <thead class="table-dark">
    <tr>
      <th>ID</th>
      <th>Nama</th>
      <th>Harga</th>
      <th>Stok Akhir</th>
      <th>Stok Masuk</th>
      <th>Stok Keluar</th>
    </tr>
  </thead>
  <tbody>
    <?php while ($row = $result->fetch_assoc()): ?>
      <tr>
        <td><?= $row['barang_id'] ?></td>
        <td><?= htmlspecialchars($row['nama_barang']) ?></td>
        <td>Rp <?= number_format($row['harga'], 0, ',', '.') ?></td>
        <td><?= $row['stok'] ?></td>
        <td class="text-success fw-bold"><?= $row['stok_masuk'] ?></td>
        <td class="text-danger fw-bold"><?= $row['stok_keluar'] ?></td>
      </tr>
    <?php endwhile; ?>
  </tbody>
</table>

<?php echo '</div>'; ?>
