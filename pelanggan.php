<?php
// pelanggan.php
session_start(); 
require 'koneksi.php';

// Cek login
if (!isset($_SESSION['LOGGED_IN']) || $_SESSION['LOGGED_IN'] !== true) 
  header('Location: login.php');

// Ambil data user
$current = $_SESSION['AUTH_USER'];
$role = $current['role'];

// tambah / create
// memastikan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_customer']) && $role === 'petugas') {
  // mengambil data dari form
    $name = trim($_POST['name']);
    $telp = trim($_POST['telp']);
    $alamat = trim($_POST['alamat']);

    $stmt = $conn->prepare("INSERT INTO pelanggan (nama_pelanggan, alamat, telepon) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $alamat, $telp);
    $stmt->execute();
    $stmt->close();

    header('Location: pelanggan.php'); exit;
}

// edit / update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_customer']) && $role === 'petugas') {
    $id = intval($_POST['pelanggan_id']);
    $name = trim($_POST['name']);
    $alamat = trim($_POST['alamat']);
    $telp = trim($_POST['telp']);

    $stmt = $conn->prepare("UPDATE pelanggan SET nama_pelanggan=?, alamat=?, telepon=? WHERE pelanggan_id=?");
    $stmt->bind_param("sssi", $name, $alamat, $telp, $id);
    $stmt->execute();
    $stmt->close();

    header('Location: pelanggan.php'); exit;
}

// hapus / delete
if (isset($_GET['hapus']) && $role === 'petugas') {
    $id = intval($_GET['hapus']);
    $stmt = $conn->prepare("DELETE FROM pelanggan WHERE pelanggan_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    header('Location: pelanggan.php'); exit;
}

// mengambil data
$result = $conn->query("SELECT * FROM pelanggan ORDER BY pelanggan_id ASC");

// Tampilkan navbar
include 'navbar.php';
?>

<h3>Data Pelanggan</h3>

<?php if ($role === 'petugas'): ?>
<!-- Form tambah pelanggan -->
<div class="card mb-3 p-3">
    <form method="post" class="row g-2">
      <div class="col-md-4"><input name="name" class="form-control" placeholder="Nama pelanggan" required></div>
      <div class="col-md-4"><input name="alamat" class="form-control" placeholder="Alamat"></div>
      <div class="col-md-3"><input name="telp" class="form-control" placeholder="Telepon"></div>
      <div class="col-auto"><button name="add_customer" class="btn btn-success">Tambah</button></div>
    </form>
</div>
<?php endif; ?>

<!-- Tabel data pelanggan -->
<table class="table table-bordered table-hover table-striped">
  <thead class="table-dark">
    <tr>
      <th>ID</th>
      <th>Nama</th>
      <th>Alamat</th>
      <th>No Handphone</th>
      <?php if ($role === 'petugas') echo '<th>Aksi</th>'; ?>
    </tr>
  </thead>
  <tbody>
    <?php while ($c = $result->fetch_assoc()): ?>
      <tr>
        <td><?= $c['pelanggan_id'] ?></td>
        <td><?= htmlspecialchars($c['nama_pelanggan']) ?></td>
        <td><?= htmlspecialchars($c['alamat']) ?></td>
        <td><?= htmlspecialchars($c['telepon']) ?></td>
        <?php if ($role === 'petugas'): ?>
          <td>
            <!-- Edit & Hapus -->
            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editModal<?= $c['pelanggan_id'] ?>">Edit</button>
            <a class="btn btn-sm btn-danger" href="pelanggan.php?hapus=<?= $c['pelanggan_id'] ?>" onclick="return confirm('Hapus?')">Hapus</a>

            <!-- Modal Edit -->
            <div class="modal fade" id="editModal<?= $c['pelanggan_id'] ?>" tabindex="-1" aria-hidden="true">
              <div class="modal-dialog">
                <div class="modal-content">
                  <form method="post">
                    <div class="modal-header">
                      <h5 class="modal-title">Edit Pelanggan</h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                      <input type="hidden" name="pelanggan_id" value="<?= $c['pelanggan_id'] ?>">
                      <div class="mb-2"><input name="name" class="form-control" value="<?= htmlspecialchars($c['nama_pelanggan']) ?>" required></div>
                      <div class="mb-2"><input name="alamat" class="form-control" value="<?= htmlspecialchars($c['alamat']) ?>"></div>
                      <div class="mb-2"><input name="telp" class="form-control" value="<?= htmlspecialchars($c['telepon']) ?>"></div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                      <button name="edit_customer" class="btn btn-primary">Simpan</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>

          </td>
        <?php endif; ?>
      </tr>
    <?php endwhile; ?>
  </tbody>
</table>

<?php echo '</div>'; // tutup wrapper ?>
