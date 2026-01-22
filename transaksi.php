<?php
// transaksi.php
session_start();
require 'koneksi.php'; // sudah ada $conn = new mysqli(...)

if (!isset($_SESSION['LOGGED_IN']) || $_SESSION['LOGGED_IN'] !== true) {
    header('Location: login.php');
    exit;
}

$current = $_SESSION['AUTH_USER'];
$role = $current['role'];
$canAdd = ($role === 'petugas');

// ambil data barang & pelanggan
$products = $conn->query("SELECT * FROM barang ORDER BY nama_barang ASC");
$customers = $conn->query("SELECT * FROM pelanggan ORDER BY nama_pelanggan ASC");

// keranjang pakai session
if (!isset($_SESSION['CART'])) $_SESSION['CART'] = [];
$cart =& $_SESSION['CART'];

// Tambah ke keranjang
if ($canAdd && isset($_POST['add_to_cart'])) {
    $id_barang = (int)$_POST['barang_id'];
    $qty = max(1, (int)$_POST['qty']);

    $prod = $conn->query("SELECT * FROM barang WHERE barang_id=$id_barang")->fetch_assoc();
    if (!$prod) {
        $err = "Barang tidak ditemukan.";
    } elseif ($qty > $prod['stok']) {
        $err = "Stok tidak cukup untuk {$prod['nama_barang']}.";
    } else {
        $found = false;
        foreach ($cart as &$it) {
            if ($it['barang_id'] == $id_barang) {
                $it['qty'] += $qty;
                $it['subtotal'] = $it['qty'] * $it['harga'];
                $found = true; break;
            }
        }
        if (!$found) {
            $cart[] = [
                'barang_id'=>$prod['barang_id'],
                'nama_barang'=>$prod['nama_barang'],
                'harga'=>$prod['harga'],
                'qty'=>$qty,
                'subtotal'=>$prod['harga'] * $qty
            ];
        }
    }
    header("Location: transaksi.php"); exit;
}

// Hapus item keranjang
if ($canAdd && isset($_GET['hapus'])) {
    $i = (int)$_GET['hapus'];
    if (isset($cart[$i])) array_splice($cart, $i, 1);
    header("Location: transaksi.php"); exit;
}

// Simpan transaksi
if ($canAdd && isset($_POST['save_transaction'])) {
    $id_pelanggan = ($_POST['pelanggan']==='umum') ? null : (int)$_POST['pelanggan'];
    $total = array_sum(array_column($cart, 'subtotal'));

    $stmt = $conn->prepare("INSERT INTO transaksi (tanggal, pelanggan_id, users_id, total) VALUES (NOW(), ?, ?, ?)");
    $stmt->bind_param("iii", $id_pelanggan, $current['users_id'], $total);
    $stmt->execute();
    $transaksi_id = $conn->insert_id;

    foreach ($cart as $it) {
        $stmt = $conn->prepare("INSERT INTO detail_transaksi (transaksi_id, barang_id, qty, harga, subtotal) VALUES (?,?,?,?,?)");
        $stmt->bind_param("iiiii", $transaksi_id, $it['barang_id'], $it['qty'], $it['harga'], $it['subtotal']);
        $stmt->execute();

        $conn->query("UPDATE barang SET stok=stok-{$it['qty']} WHERE barang_id={$it['barang_id']}");
    }

    $_SESSION['CART'] = [];
    header("Location: transaksi.php?success=1"); exit;
}

include 'navbar.php';
?>

<h3>Pembelian / Transaksi</h3>

<?php if(isset($err)): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
<?php endif; ?>
<?php if(isset($_GET['success'])): ?>
  <div class="alert alert-success">Transaksi berhasil disimpan.</div>
<?php endif; ?>

<!-- Form tambah ke keranjang (hanya petugas) -->
<?php if ($canAdd): ?>
<div class="card mb-3 p-3">
  <form method="post" class="row g-2">
    <div class="col-md-6">
      <label>Pilih Barang</label>
      <select name="barang_id" class="form-select" required>
        <?php $products->data_seek(0); while ($p = $products->fetch_assoc()): if($p['stok'] <= 0) continue; ?>
          <option value="<?=$p['barang_id']?>"><?= htmlspecialchars($p['nama_barang']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label>Jumlah</label>
      <input type="number" name="qty" value="1" min="1" class="form-control">
    </div>
    <div class="col-md-4 align-self-end">
      <button name="add_to_cart" class="btn btn-success">Tambah ke Keranjang</button>
    </div>
  </form>
</div>
<?php else: ?>
  <div class="alert alert-info">Anda (admin) hanya bisa melihat transaksi. Untuk input transaksi gunakan akun petugas.</div>
<?php endif; ?>

<!-- Tabel Keranjang -->
<h5>Keranjang</h5>
<table class="table table-bordered">
  <thead><tr><th>No</th><th>Barang</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th>Aksi</th></tr></thead>
  <tbody>
    <?php $total = 0; foreach ($cart as $i => $it): $total += $it['subtotal']; ?>
      <tr>
        <td><?= $i+1 ?></td>
        <td><?= htmlspecialchars($it['nama_barang']) ?></td>
        <td>Rp <?= number_format($it['harga']) ?></td>
        <td><?= $it['qty'] ?></td>
        <td>Rp <?= number_format($it['subtotal']) ?></td>
        <td>
          <?php if ($canAdd): ?>
            <a class="btn btn-sm btn-danger" href="transaksi.php?hapus=<?= $i ?>" onclick="return confirm('Hapus item?')">Hapus</a>
          <?php else: ?> - 
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
  <tfoot>
    <tr><th colspan="4">Total</th><th colspan="2">Rp <?= number_format($total) ?></th></tr>
  </tfoot>
</table>

<!-- Pilih pelanggan dan simpan transaksi -->
<div class="card p-3">
  <form method="post" class="row g-2">
    <div class="col-md-6">
      <label>Pilih Pelanggan</label>
      <select name="pelanggan" class="form-select">
        <option value="umum">Umum</option>
        <?php while ($c = $customers->fetch_assoc()): ?>
          <option value="<?= $c['pelanggan_id'] ?>"><?= htmlspecialchars($c['nama_pelanggan']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="col-md-6 align-self-end">
      <?php if ($canAdd): ?>
        <button name="save_transaction" class="btn btn-primary">Simpan Transaksi</button>
      <?php endif; ?>
      <a class="btn btn-secondary" href="transaksi_history.php">Lihat Semua Transaksi</a>
    </div>
  </form>
  <small class="text-muted">Jika pelanggan belum terdaftar pilih <strong>Umum</strong>.</small>
</div>

<?php echo '</div>'; ?>

