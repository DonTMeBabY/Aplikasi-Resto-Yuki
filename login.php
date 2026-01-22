<?php
session_start();            
require 'koneksi.php';       // koneksi ke database

$err = ''; 
$u = '';
$p = '';     // inisialisasi variabel kosong

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // untuk mengirimkan data ke halaman 
    $u = trim($_POST['username'] ?? '');  // ambil username
    $p = trim($_POST['password'] ?? '');  // ambil password

    // mengecek user
    $stmt = $conn->prepare("SELECT * FROM users WHERE username=?");
    $stmt->bind_param("s", $u);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        // cek password: bcrypt, plain, atau md5
        if (password_verify($p, $row['password']) 
            || $row['password'] === $p 
            || $row['password'] === md5($p)) {

            $_SESSION['LOGGED_IN'] = true; //nandai user udah login
            $_SESSION['AUTH_USER'] = [ //authentifikasi
                'users_id' => $row['users_id'],
                'username' => $row['username'],
                'role'     => $row['role']
            ];
            header('Location: dashboard.php'); exit;
        }
        $err = 'Password salah.';
    } else {
        $err = 'Username tidak ditemukan.';
    }
}
?>

<!doctype html>
<html>

<head>
  <meta charset="utf-8">
  <title>LOGIN KASIR</title>
  <!-- CSS Bootstrap untuk styling -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
  <div class="container mt-5">
    <div class="row justify-content-center">
      <div class="col-md-4">
        <div class="card p-3 shadow-sm">
          <h5 class="mb-3">Login</h5>

          <!-- Tampilkan pesan error kalau ada -->
          <?php if ($err): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
          <?php endif; ?>

          <!-- Form login -->
          <form method="post">
            <div class="mb-2">
              <label class="form-label">Username</label>
              <!-- Input username, value diisi ulang dengan htmlspecialchars biar aman -->
              <input name="username" class="form-control" value="<?= htmlspecialchars($u ?? '') ?>" required>
            </div>
            <div class="mb-2">
              <label class="form-label">Password</label>
              <input name="password" type="password" class="form-control" required>
            </div>
            <button class="btn btn-primary w-100">Login</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</body>

</html>
