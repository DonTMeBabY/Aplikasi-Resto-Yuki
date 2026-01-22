<?php
session_start();
require 'koneksi.php';

// Cek login
if (!isset($_SESSION['LOGGED_IN']) || $_SESSION['LOGGED_IN'] !== true) {
  header('Location: login.php');
  exit;
}

// Create
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
  $name = trim($_POST['name']);
  $price = intval($_POST['price']);
  $stock = intval($_POST['stock']);

  $stmt = $conn->prepare("INSERT INTO barang (nama_barang, harga, stok) VALUES (?, ?, ?)");
  $stmt->bind_param("sii", $name, $price, $stock);
  $stmt->execute();
  $stmt->close();

  header('Location: barang.php');
  exit;
}

// update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
  $id = intval($_POST['barang_id']);
  $name = trim($_POST['name']);
  $price = intval($_POST['price']);
  $stock_baru = intval($_POST['stock']);

  // Ambil stok lama
  $q = $conn->prepare("SELECT stok FROM barang WHERE barang_id=?");
  $q->bind_param("i", $id);
  $q->execute();
  $result = $q->get_result();
  $stok_lama = $result->fetch_assoc()['stok'];
  $q->close();

  // Update barang
  $stmt = $conn->prepare("UPDATE barang SET nama_barang=?, harga=?, stok=? WHERE barang_id=?");
  $stmt->bind_param("siii", $name, $price, $stock_baru, $id);
  $stmt->execute();
  $stmt->close();

  // Catat stok masuk kalau bertambah
  if ($stock_baru > $stok_lama) {
    $masuk = $stock_baru - $stok_lama;
    $tanggal = date('Y-m-d');

    $stmt2 = $conn->prepare("INSERT INTO stok_masuk (barang_id, jumlah, tanggal) VALUES (?,?,?)");
    $stmt2->bind_param("iis", $id, $masuk, $tanggal);
    $stmt2->execute();
    $stmt2->close();
  }

  header('Location: barang.php');
  exit;
}

// Delete
if (isset($_GET['hapus'])) {
  $id = intval($_GET['hapus']);

  $stmt = $conn->prepare("DELETE FROM barang WHERE barang_id=?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $stmt->close();

  header('Location: barang.php');
  exit;
}

// Read
$result = $conn->query("SELECT * FROM barang ORDER BY barang_id ASC");

include 'navbar.php';
?>

<div class="container mt-4">
  <h3>Pendataan Barang</h3>

  <!-- Form tambah produk -->
  <div class="card mb-3 p-3">
    <form method="post" class="row g-2">
      <div class="col-md-5">
        <input name="name" class="form-control" placeholder="Nama barang" required>
      </div>
      <div class="col-md-3">
        <input name="price" type="number" class="form-control" placeholder="Harga" required>
      </div>
      <div class="col-md-2">
        <input name="stock" type="number" class="form-control" placeholder="Stok" required>
      </div>
      <div class="col-md-2">
        <button name="add_product" class="btn btn-success w-100">Tambah</button>
      </div>
    </form>
  </div>

  <!-- Tabel produk -->
  <table class="table table-striped table-bordered table-hover align-middle">
    <thead class="table-dark">
      <tr>
        <th>ID</th>
        <th>Nama</th>
        <th>Harga</th>
        <th>Stok</th>
        <th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($p = $result->fetch_assoc()): ?>
        <tr>
          <td><?= $p['barang_id'] ?></td>
          <td><?= htmlspecialchars($p['nama_barang']) ?></td>
          <td>Rp <?= number_format($p['harga']) ?></td>
          <td><?= $p['stok'] ?></td>
          <td>
            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editModal<?= $p['barang_id'] ?>">Edit</button>
            <a class="btn btn-sm btn-danger" href="barang.php?hapus=<?= $p['barang_id'] ?>" onclick="return confirm('Yakin ingin menghapus barang ini?')">Hapus</a>
          </td>
        </tr>

        <!-- Modal Edit Barang -->
        <div class="modal fade" id="editModal<?= $p['barang_id'] ?>" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog">
            <div class="modal-content">
              <form method="post">
                <div class="modal-header">
                  <h5 class="modal-title">Edit Barang</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                  <input type="hidden" name="barang_id" value="<?= $p['barang_id'] ?>">
                  <div class="mb-2">
                    <label>Nama Barang</label>
                    <input name="name" class="form-control" value="<?= htmlspecialchars($p['nama_barang']) ?>" required>
                  </div>
                  <div class="mb-2">
                    <label>Harga</label>
                    <input name="price" type="number" class="form-control" value="<?= $p['harga'] ?>" required>
                  </div>
                  <div class="mb-2">
                    <label>Stok</label>
                    <input name="stock" type="number" class="form-control" value="<?= $p['stok'] ?>" required>
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                  <button name="update_product" class="btn btn-primary">Simpan</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>
