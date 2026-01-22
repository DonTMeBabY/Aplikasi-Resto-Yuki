<?php
// apakah session belum dimulai
if (session_status() === PHP_SESSION_NONE)
  // Kalau belum, baru jalankan
  session_start();
if (!isset($_SESSION['LOGGED_IN']) || $_SESSION['LOGGED_IN'] !== true) {
  header('Location: login.php');
  exit;
}
$user = $_SESSION['AUTH_USER'];
$role = $user['role'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>APK KASIR</title>
  <link href="assets/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>

<body>
  <!-- Navbar atas (mobile toggle) -->
  <nav class="navbar navbar-light bg-light border-bottom d-md-none px-3">
    <button class="btn btn-outline-secondary" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu">
      <i class="bi bi-list"></i>
    </button>
    <span class="navbar-brand mb-0 h1 text-danger fw-bold">RM. Yuki</span>
  </nav>

  <div class="d-flex">
    <!-- Sidebar / Offcanvas -->
    <div class="offcanvas-md offcanvas-start bg-light border-end" tabindex="-1" id="sidebarMenu" style="width:240px;">
      <div class="offcanvas-header d-md-none">
        <h5 class="offcanvas-title text-danger fw-bold">RM. Yuki</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
      </div>

      <div class="offcanvas-body d-flex flex-column p-3">
        <a href="dashboard.php" class="d-flex align-items-center mb-1x text-decoration-none">
          <span class="fs-3 fw-bold text-danger d-none d-md-inline bi bi-shop"> RM. Yuki</span>
        </a>
        <hr>

        <ul class="nav nav-pills flex-column mb-auto">
          <li class="nav-item">
            <a href="dashboard.php" class="nav-link text-secondary">
              <i class="bi bi-bar-chart me-2"></i> Dashboard</a>
          </li>

          <li class="mt-3 mb-1 text-muted small fw-bold">Master</li>
          <?php if ($role === 'admin'): ?>
            <li><a href="barang.php" class="nav-link text-secondary"><i class="bi bi-box-seam me-2"></i> Pendataan
                Barang</a></li>
          <?php endif; ?>
          
          <li><a href="stok.php" class="nav-link text-secondary"><i class="bi bi-clipboard-data me-2"></i> Stok
              Barang</a></li>
               
          <li><a href="pelanggan.php" class="nav-link text-secondary"><i class="bi bi-people me-2"></i> Data
              Pelanggan</a></li>

          <li class="mt-3 mb-1 text-muted small fw-bold">Transaksi</li>
          <?php if ($role === 'petugas'): ?>
            <li><a href="transaksi.php" class="nav-link text-secondary"><i class="bi bi-cart-check me-2"></i>
                Transaksi</a></li>
          <?php endif; ?>
          <li><a href="transaksi_history.php" class="nav-link text-secondary"><i class="bi bi-clock-history me-2"></i>
              Riwayat Transaksi</a></li>

          <?php if ($role === 'admin'): ?>
            <li class="mt-3 mb-1 text-muted small fw-bold">Admin</li>
            <li><a href="users.php" class="nav-link text-secondary"><i class="bi bi-person-gear me-2"></i> Manajemen
                User</a></li>
            <li><a href="laporan.php" class="nav-link text-secondary"><i class="bi bi-graph-up-arrow me-2"></i> Laporan &
                Rekap</a></li>
          <?php endif; ?>
        </ul>

        <hr>
        <div class="mt-auto">
          <div class="d-flex align-items-center">
            <i class="bi bi-person-circle fs-4 me-2"></i>
            <div>
              <div class="fw-semibold"><?= htmlspecialchars($user['username']) ?></div>
              <div class="small text-muted"><?= htmlspecialchars($user['role']) ?></div>
            </div>
          </div>
          <a href="logout.php" class="btn btn-sm btn-outline-danger w-100 mt-2">
            <i class="bi bi-box-arrow-right me-1"></i> Logout
          </a>
        </div>
      </div>
    </div>

    <!-- Content wrapper -->
    <div class="flex-grow-1 p-4">
      <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
