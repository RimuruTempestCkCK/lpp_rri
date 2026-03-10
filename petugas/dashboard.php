<?php
require_once '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'petugas') {
  redirect('../login.php');
}

$conn = getConnection();

$user_id = (int)$_SESSION['user_id'];

/* ================== DATA DASHBOARD PETUGAS ================== */

// Total Aset (global, tidak berubah)
$total_aset = $conn->query("SELECT COUNT(*) AS total FROM aset")
  ->fetch_assoc()['total'];

// Total Peminjaman milik petugas ini
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM peminjaman_aset WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_peminjaman = (int)$stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Menunggu Persetujuan milik petugas ini
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM peminjaman_aset WHERE user_id = ? AND status = 'menunggu'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$menunggu = (int)$stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Belum Dikembalikan milik petugas ini
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM peminjaman_aset WHERE user_id = ? AND status IN ('disetujui','menunggu_pengembalian')");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$belum_kembali = (int)$stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Ditolak milik petugas ini
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM peminjaman_aset WHERE user_id = ? AND status = 'ditolak'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$ditolak = (int)$stmt->get_result()->fetch_assoc()['total'];
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="shortcut icon" href="assets/images/favicon.svg" type="image/x-icon" />
  <title>LPP RRI Padang</title>

  <!-- ========== All CSS files linkup ========= -->
  <link rel="stylesheet" href="../assets/css/bootstrap.min.css" />
  <link rel="stylesheet" href="../assets/css/lineicons.css" rel="stylesheet" type="text/css" />
  <link rel="stylesheet" href="../assets/css/materialdesignicons.min.css" rel="stylesheet" type="text/css" />
  <link rel="stylesheet" href="../assets/css/fullcalendar.css" />
  <link rel="stylesheet" href="../assets/css/fullcalendar.css" />
  <link rel="stylesheet" href="../assets/css/main.css" />
</head>

<body>
  <!-- ======== Preloader =========== -->
  <div id="preloader">
    <div class="spinner"></div>
  </div>
  <!-- ======== Preloader =========== -->

  <?php include 'sidebar.php'; ?>


  <!-- ======== main-wrapper start =========== -->
  <main class="main-wrapper">

    <?php include 'header.php'; ?>

    <!-- ========== section start ========== -->
    <section class="section">
      <div class="container-fluid">
        <!-- ========== title-wrapper start ========== -->
        <div class="title-wrapper pt-30">
          <div class="row align-items-center">
            <div class="col-md-6">
              <div class="title">
                <h2>Dashboard</h2>
              </div>

              <h3>Selamat datang, <?= htmlspecialchars($_SESSION['nama']); ?></h3>
              <br>

            </div>
          </div>
          <!-- end row -->
        </div>
        <!-- ========== title-wrapper end ========== -->
        <div class="row">

          <!-- TOTAL ASET -->
          <div class="col-xl-3 col-lg-4 col-sm-6">
            <div class="icon-card mb-30">
              <div class="icon purple">
                <i class="lni lni-package"></i>
              </div>
              <div class="content">
                <h6 class="mb-10">Total Aset</h6>
                <h3 class="text-bold mb-10"><?= $total_aset; ?></h3>
                <p class="text-sm text-gray">Aset tersedia</p>
              </div>
            </div>
          </div>

          <!-- TOTAL PEMINJAMAN -->
          <div class="col-xl-3 col-lg-4 col-sm-6">
            <div class="icon-card mb-30">
              <div class="icon success">
                <i class="lni lni-cart-full"></i>
              </div>
              <div class="content">
                <h6 class="mb-10">Total Peminjaman</h6>
                <h3 class="text-bold mb-10"><?= $total_peminjaman; ?></h3>
                <p class="text-sm text-gray">Peminjaman saya</p>
              </div>
            </div>
          </div>

          <!-- MENUNGGU PERSETUJUAN -->
          <div class="col-xl-3 col-lg-4 col-sm-6">
            <div class="icon-card mb-30">
              <div class="icon warning">
                <i class="lni lni-timer"></i>
              </div>
              <div class="content">
                <h6 class="mb-10">Menunggu Persetujuan</h6>
                <h3 class="text-bold mb-10"><?= $menunggu; ?></h3>
                <p class="text-sm text-gray">Belum diproses</p>
              </div>
            </div>
          </div>

          <!-- BELUM DIKEMBALIKAN -->
          <div class="col-xl-3 col-lg-4 col-sm-6">
            <div class="icon-card mb-30">
              <div class="icon orange">
                <i class="lni lni-reload"></i>
              </div>
              <div class="content">
                <h6 class="mb-10">Belum Dikembalikan</h6>
                <h3 class="text-bold mb-10"><?= $belum_kembali; ?></h3>
                <p class="text-sm text-gray">Masih dipinjam</p>
              </div>
            </div>
          </div>

          <!-- DITOLAK -->
          <div class="col-xl-3 col-lg-4 col-sm-6">
            <div class="icon-card mb-30">
              <div class="icon danger">
                <i class="lni lni-close"></i>
              </div>
              <div class="content">
                <h6 class="mb-10">Ditolak</h6>
                <h3 class="text-bold mb-10"><?= $ditolak; ?></h3>
                <p class="text-sm text-gray">Tidak disetujui</p>
              </div>
            </div>
          </div>

        </div>

        <!-- End Row -->
      </div>
      <!-- end container -->
    </section>
    <!-- ========== section end ========== -->

  </main>
  <!-- ======== main-wrapper end =========== -->

  <!-- ========= All Javascript files linkup ======== -->
  <script src="../assets/js/bootstrap.bundle.min.js"></script>
  <script src="../assets/js/Chart.min.js"></script>
  <script src="../assets/js/dynamic-pie-chart.js"></script>
  <script src="../assets/js/moment.min.js"></script>
  <script src="../assets/js/fullcalendar.js"></script>
  <script src="../assets/js/jvectormap.min.js"></script>
  <script src="../assets/js/world-merc.js"></script>
  <script src="../assets/js/polyfill.js"></script>
  <script src="../assets/js/main.js"></script>

</body>

</html>