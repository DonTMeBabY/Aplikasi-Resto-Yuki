<?php
session_start();
require 'koneksi.php';

// Cek login
if (!isset($_SESSION['LOGGED_IN']) || $_SESSION['LOGGED_IN'] !== true) {
    header('Location: login.php');
    exit;
}

// Mode Edit → jika ada ?edit=ID
$editMode = false;
$editData = null;
if (isset($_GET['edit'])) {
    $editMode = true;
    $id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM users WHERE users_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editData = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Tambah User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $user = trim($_POST['username']);
    $pass = trim($_POST['password']);
    $role = $_POST['role'];

    $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $user, $pass, $role);
    $stmt->execute();
    $stmt->close();

    header('Location: users.php');
    exit;
}

// Update User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    $id = intval($_POST['users_id']);
    $user = trim($_POST['username']);
    $role = $_POST['role'];

    if (!empty($_POST['password'])) { // Jika password baru diisi
        $pass = trim($_POST['password']);
        $stmt = $conn->prepare("UPDATE users SET username=?, password=?, role=? WHERE users_id=?");
        $stmt->bind_param("sssi", $user, $pass, $role, $id);
    } else { // Jika password dikosongkan → tidak diubah
        $stmt = $conn->prepare("UPDATE users SET username=?, role=? WHERE users_id=?");
        $stmt->bind_param("ssi", $user, $role, $id);
    }
    $stmt->execute();
    $stmt->close();

    header('Location: users.php');
    exit;
}

// Hapus User
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    $stmt = $conn->prepare("DELETE FROM users WHERE users_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    header('Location: users.php');
    exit;
}

// Ambil semua user untuk ditampilkan
$result = $conn->query("SELECT * FROM users ORDER BY users_id ASC");

include 'navbar.php';
?>

<h3>Manajemen User</h3>

<div class="card p-3 mb-3">
    <form method="post" class="row g-2">
        <?php if ($editMode): ?>
            <input type="hidden" name="users_id" value="<?= $editData['users_id'] ?>">
        <?php endif; ?>

        <div class="col-md-4">
            <input name="username" class="form-control" placeholder="Username"
                   value="<?= $editMode ? htmlspecialchars($editData['username']) : '' ?>" required>
        </div>
        <div class="col-md-4">
            <input name="password" type="password" class="form-control"
                   placeholder="<?= $editMode ? 'Kosongkan jika tidak ingin diubah' : 'Password' ?>">
        </div>
        <div class="col-md-2">
            <select name="role" class="form-select">
                <option value="petugas" <?= $editMode && $editData['role'] == 'petugas' ? 'selected' : ''; ?>>Petugas</option>
                <option value="admin" <?= $editMode && $editData['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
            </select>
        </div>
        <div class="col-md-2">
            <?php if ($editMode): ?>
                <button name="update_user" class="btn btn-primary">Update</button>
                <a href="users.php" class="btn btn-secondary">Batal</a>
            <?php else: ?>
                <button name="add_user" class="btn btn-success">Tambah</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Tabel User -->
<table class="table table-striped table-hover table-bordered align-middle">
    <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Role</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($result->num_rows > 0): ?>
            <?php while ($u = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $u['users_id'] ?></td>
                    <td><?= htmlspecialchars($u['username']) ?></td>
                    <td><?= htmlspecialchars($u['role']) ?></td>
                    <td>
                        <!-- Tombol Edit -->
                        <button class="btn btn-sm btn-warning" data-bs-toggle="modal"
                                data-bs-target="#editModal<?= $u['users_id'] ?>">Edit</button>
                        <!-- Tombol Hapus -->
                        <a class="btn btn-sm btn-danger" href="users.php?hapus=<?= $u['users_id'] ?>"
                           onclick="return confirm('Hapus user?')">Hapus</a>
                    </td>
                </tr>

                <!-- Modal Edit User -->
                <div class="modal fade" id="editModal<?= $u['users_id'] ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form method="post">
                                <div class="modal-header">
                                    <h5 class="modal-title">Edit User</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <input type="hidden" name="users_id" value="<?= $u['users_id'] ?>">
                                    <div class="mb-2">
                                        <input name="username" class="form-control"
                                               value="<?= htmlspecialchars($u['username']) ?>" required>
                                    </div>
                                    <div class="mb-2">
                                        <input name="password" type="password" class="form-control"
                                               placeholder="Kosongkan jika tidak diubah">
                                    </div>
                                    <div class="mb-2">
                                        <select name="role" class="form-select">
                                            <option value="petugas" <?= $u['role'] == 'petugas' ? 'selected' : ''; ?>>Petugas</option>
                                            <option value="admin" <?= $u['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button name="update_user" class="btn btn-primary">Simpan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="4" class="text-center">Belum ada user.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
<?php echo '</div>'; ?>
