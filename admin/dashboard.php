<?php
require_once '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  redirect('../login.php');
}

$conn = getConnection();

/* ================== HELPER ================== */
function queryCount($conn, $sql) {
  $result = $conn->query($sql);
  if (!$result) return 0;
  $row = $result->fetch_assoc();
  return $row ? (int)$row['total'] : 0;
}
function queryAll($conn, $sql) {
  $result = $conn->query($sql);
  if (!$result) return [];
  return $result->fetch_all(MYSQLI_ASSOC);
}

/* ================== HITUNG DATA ================== */
$total_aset         = queryCount($conn, "SELECT COUNT(*) AS total FROM aset");
$total_user         = queryCount($conn, "SELECT COUNT(*) AS total FROM users");
$total_peminjaman   = queryCount($conn, "SELECT COUNT(*) AS total FROM peminjaman_aset");
$sedang_dipinjam    = queryCount($conn, "SELECT COUNT(*) AS total FROM peminjaman_aset WHERE status IN ('disetujui','menunggu_pengembalian')");
$total_pemeliharaan = queryCount($conn, "SELECT COUNT(*) AS total FROM pemeliharaan_aset");
$peminjaman_ditolak = queryCount($conn, "SELECT COUNT(*) AS total FROM peminjaman_aset WHERE status = 'ditolak'");

/* ================== DATA GRAFIK ================== */

// Grafik 1: Status Peminjaman (Doughnut)
$status_rows = queryAll($conn, "SELECT status, COUNT(*) AS total FROM peminjaman_aset GROUP BY status");
$status_labels = []; $status_data = []; $status_colors = [];
$color_map = [
  'menunggu'              => '#f59e0b',
  'disetujui'             => '#10b981',
  'ditolak'               => '#ef4444',
  'menunggu_pengembalian' => '#3b82f6',
  'dikembalikan'          => '#8b5cf6',
];
foreach ($status_rows as $row) {
  $status_labels[] = ucfirst(str_replace('_', ' ', $row['status']));
  $status_data[]   = (int)$row['total'];
  $status_colors[] = $color_map[$row['status']] ?? '#6b7280';
}

// Grafik 2: Peminjaman per Bulan (Bar) — 6 bulan terakhir
$bulan_rows = queryAll($conn, "
  SELECT DATE_FORMAT(tanggal_pinjam, '%b %Y') AS bulan,
         DATE_FORMAT(tanggal_pinjam, '%Y-%m') AS bulan_sort,
         COUNT(*) AS total
  FROM peminjaman_aset
  GROUP BY bulan_sort, bulan
  ORDER BY bulan_sort DESC
  LIMIT 6
");
$bulan_rows   = array_reverse($bulan_rows);
$bulan_labels = array_column($bulan_rows, 'bulan');
$bulan_data   = array_map('intval', array_column($bulan_rows, 'total'));

// Grafik 3: Kondisi Aset (Doughnut)
$kondisi_rows   = queryAll($conn, "SELECT kondisi, COUNT(*) AS total FROM aset GROUP BY kondisi");
$kondisi_labels = array_column($kondisi_rows, 'kondisi');
$kondisi_data   = array_map('intval', array_column($kondisi_rows, 'total'));
$kondisi_palette = ['#10b981', '#f59e0b', '#ef4444', '#3b82f6', '#8b5cf6'];
$kondisi_colors = [];
foreach ($kondisi_labels as $i => $v) {
  $kondisi_colors[] = $kondisi_palette[$i] ?? '#6b7280';
}

// Grafik 4: Aset per Kategori (Bar)
$kategori_rows   = queryAll($conn, "SELECT kategori, COUNT(*) AS total FROM aset GROUP BY kategori ORDER BY total DESC");
$kategori_labels = array_column($kategori_rows, 'kategori');
$kategori_data   = array_map('intval', array_column($kategori_rows, 'total'));

$nama_user = isset($_SESSION['nama']) ? $_SESSION['nama'] : 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="shortcut icon" href="assets/images/favicon.svg" type="image/x-icon" />
  <title>LPP RRI Padang</title>
  <link rel="stylesheet" href="../assets/css/bootstrap.min.css" />
  <link rel="stylesheet" href="../assets/css/lineicons.css" type="text/css" />
  <link rel="stylesheet" href="../assets/css/materialdesignicons.min.css" type="text/css" />
  <link rel="stylesheet" href="../assets/css/fullcalendar.css" />
  <link rel="stylesheet" href="../assets/css/main.css" />
</head>
<body>

  <div id="preloader"><div class="spinner"></div></div>

  <?php include 'sidebar.php'; ?>

  <main class="main-wrapper">
    <?php include 'header.php'; ?>

    <section class="section">
      <div class="container-fluid">

        <!-- Title -->
        <div class="title-wrapper pt-30">
          <div class="row align-items-center">
            <div class="col-md-6">
              <div class="title"><h2>Dashboard</h2></div>
              <h3>Selamat datang, <?= htmlspecialchars($nama_user) ?></h3>
              <br>
            </div>
          </div>
        </div>

        <!-- ========== Cards ========== -->
        <div class="row">

          <div class="col-xl-3 col-lg-4 col-sm-6">
            <div class="icon-card mb-30">
              <div class="icon purple"><i class="lni lni-package"></i></div>
              <div class="content">
                <h6 class="mb-10">Total Aset</h6>
                <h3 class="text-bold mb-10"><?= $total_aset ?></h3>
                <p class="text-sm text-gray">Data seluruh aset</p>
              </div>
            </div>
          </div>

          <div class="col-xl-3 col-lg-4 col-sm-6">
            <div class="icon-card mb-30">
              <div class="icon success"><i class="lni lni-users"></i></div>
              <div class="content">
                <h6 class="mb-10">Total User</h6>
                <h3 class="text-bold mb-10"><?= $total_user ?></h3>
                <p class="text-sm text-gray">Semua pengguna sistem</p>
              </div>
            </div>
          </div>

          <div class="col-xl-3 col-lg-4 col-sm-6">
            <div class="icon-card mb-30">
              <div class="icon primary"><i class="lni lni-cart-full"></i></div>
              <div class="content">
                <h6 class="mb-10">Total Peminjaman</h6>
                <h3 class="text-bold mb-10"><?= $total_peminjaman ?></h3>
                <p class="text-sm text-gray">Semua transaksi peminjaman</p>
              </div>
            </div>
          </div>

          <div class="col-xl-3 col-lg-4 col-sm-6">
            <div class="icon-card mb-30">
              <div class="icon orange"><i class="lni lni-reload"></i></div>
              <div class="content">
                <h6 class="mb-10">Sedang Dipinjam</h6>
                <h3 class="text-bold mb-10"><?= $sedang_dipinjam ?></h3>
                <p class="text-sm text-gray">Belum dikembalikan</p>
              </div>
            </div>
          </div>

          <div class="col-xl-3 col-lg-4 col-sm-6">
            <div class="icon-card mb-30">
              <div class="icon info"><i class="lni lni-cog"></i></div>
              <div class="content">
                <h6 class="mb-10">Pemeliharaan Aset</h6>
                <h3 class="text-bold mb-10"><?= $total_pemeliharaan ?></h3>
                <p class="text-sm text-gray">Riwayat perawatan</p>
              </div>
            </div>
          </div>

          <div class="col-xl-3 col-lg-4 col-sm-6">
            <div class="icon-card mb-30">
              <div class="icon danger"><i class="lni lni-close"></i></div>
              <div class="content">
                <h6 class="mb-10">Peminjaman Ditolak</h6>
                <h3 class="text-bold mb-10"><?= $peminjaman_ditolak ?></h3>
                <p class="text-sm text-gray">Tidak disetujui</p>
              </div>
            </div>
          </div>

        </div>
        <!-- ========== End Cards ========== -->

        <!-- ========== Grafik Baris 1 ========== -->
        <div class="row">

          <!-- Bar: Peminjaman per Bulan -->
          <div class="col-lg-8">
            <div class="card-style mb-30">
              <div class="title d-flex flex-wrap align-items-center mb-30 gap-3">
                <div class="flex-grow-1">
                  <h6>Peminjaman per Bulan</h6>
                  <p class="text-sm text-gray">6 bulan terakhir</p>
                </div>
              </div>
              <canvas id="chartPeminjamanBulan" height="110"></canvas>
            </div>
          </div>

          <!-- Doughnut: Status Peminjaman -->
          <div class="col-lg-4">
            <div class="card-style mb-30">
              <div class="title d-flex flex-wrap align-items-center mb-30 gap-3">
                <div class="flex-grow-1">
                  <h6>Status Peminjaman</h6>
                  <p class="text-sm text-gray">Distribusi semua status</p>
                </div>
              </div>
              <?php if (!empty($status_data)): ?>
                <canvas id="chartStatusPeminjaman" height="200"></canvas>
                <div class="mt-20">
                  <?php foreach ($status_labels as $i => $label): ?>
                    <div class="d-flex align-items-center justify-content-between mb-10">
                      <div class="d-flex align-items-center gap-2">
                        <span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:<?= $status_colors[$i] ?>;"></span>
                        <span class="text-sm"><?= htmlspecialchars($label) ?></span>
                      </div>
                      <span class="text-sm text-bold"><?= $status_data[$i] ?></span>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <p class="text-sm text-gray">Belum ada data peminjaman.</p>
              <?php endif; ?>
            </div>
          </div>

        </div>

        <!-- ========== Grafik Baris 2 ========== -->
        <div class="row">

          <!-- Doughnut: Kondisi Aset -->
          <div class="col-lg-4">
            <div class="card-style mb-30">
              <div class="title d-flex flex-wrap align-items-center mb-30 gap-3">
                <div class="flex-grow-1">
                  <h6>Kondisi Aset</h6>
                  <p class="text-sm text-gray">Berdasarkan kondisi fisik</p>
                </div>
              </div>
              <?php if (!empty($kondisi_data)): ?>
                <canvas id="chartKondisiAset" height="200"></canvas>
                <div class="mt-20">
                  <?php foreach ($kondisi_labels as $i => $label): ?>
                    <div class="d-flex align-items-center justify-content-between mb-10">
                      <div class="d-flex align-items-center gap-2">
                        <span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:<?= $kondisi_colors[$i] ?? '#6b7280' ?>;"></span>
                        <span class="text-sm"><?= htmlspecialchars($label) ?></span>
                      </div>
                      <span class="text-sm text-bold"><?= $kondisi_data[$i] ?></span>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <p class="text-sm text-gray">Belum ada data aset.</p>
              <?php endif; ?>
            </div>
          </div>

          <!-- Bar: Aset per Kategori -->
          <div class="col-lg-8">
            <div class="card-style mb-30">
              <div class="title d-flex flex-wrap align-items-center mb-30 gap-3">
                <div class="flex-grow-1">
                  <h6>Aset per Kategori</h6>
                  <p class="text-sm text-gray">Jumlah aset berdasarkan kategori</p>
                </div>
              </div>
              <canvas id="chartKategori" height="110"></canvas>
            </div>
          </div>

        </div>
        <!-- ========== End Grafik ========== -->

      </div>
    </section>
  </main>

  <script src="../assets/js/bootstrap.bundle.min.js"></script>
  <script src="../assets/js/Chart.min.js"></script>
  <script src="../assets/js/dynamic-pie-chart.js"></script>
  <script src="../assets/js/moment.min.js"></script>
  <script src="../assets/js/fullcalendar.js"></script>
  <script src="../assets/js/jvectormap.min.js"></script>
  <script src="../assets/js/world-merc.js"></script>
  <script src="../assets/js/polyfill.js"></script>
  <script src="../assets/js/main.js"></script>

  <script>
    // Grafik 1: Peminjaman per Bulan (Bar)
    const ctxBulan = document.getElementById('chartPeminjamanBulan');
    if (ctxBulan) {
      new Chart(ctxBulan.getContext('2d'), {
        type: 'bar',
        data: {
          labels: <?= json_encode($bulan_labels) ?>,
          datasets: [{
            label: 'Jumlah Peminjaman',
            data: <?= json_encode($bulan_data) ?>,
            backgroundColor: 'rgba(99,102,241,0.7)',
            borderColor: 'rgba(99,102,241,1)',
            borderWidth: 1,
            borderRadius: 6
          }]
        },
        options: {
          responsive: true,
          plugins: { legend: { display: false }, tooltip: { mode: 'index', intersect: false } },
          scales: {
            y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(0,0,0,0.05)' } },
            x: { grid: { display: false } }
          }
        }
      });
    }

    // Grafik 2: Status Peminjaman (Doughnut)
    const ctxStatus = document.getElementById('chartStatusPeminjaman');
    if (ctxStatus) {
      new Chart(ctxStatus.getContext('2d'), {
        type: 'doughnut',
        data: {
          labels: <?= json_encode($status_labels) ?>,
          datasets: [{
            data: <?= json_encode($status_data) ?>,
            backgroundColor: <?= json_encode($status_colors) ?>,
            borderWidth: 2,
            borderColor: '#fff'
          }]
        },
        options: {
          responsive: true,
          cutout: '65%',
          plugins: { legend: { display: false } }
        }
      });
    }

    // Grafik 3: Kondisi Aset (Doughnut)
    const ctxKondisi = document.getElementById('chartKondisiAset');
    if (ctxKondisi) {
      new Chart(ctxKondisi.getContext('2d'), {
        type: 'doughnut',
        data: {
          labels: <?= json_encode($kondisi_labels) ?>,
          datasets: [{
            data: <?= json_encode($kondisi_data) ?>,
            backgroundColor: <?= json_encode($kondisi_colors) ?>,
            borderWidth: 2,
            borderColor: '#fff'
          }]
        },
        options: {
          responsive: true,
          cutout: '65%',
          plugins: { legend: { display: false } }
        }
      });
    }

    // Grafik 4: Aset per Kategori (Bar)
    const ctxKategori = document.getElementById('chartKategori');
    if (ctxKategori) {
      new Chart(ctxKategori.getContext('2d'), {
        type: 'bar',
        data: {
          labels: <?= json_encode($kategori_labels) ?>,
          datasets: [{
            label: 'Jumlah Aset',
            data: <?= json_encode($kategori_data) ?>,
            backgroundColor: [
              'rgba(139,92,246,0.7)',
              'rgba(16,185,129,0.7)',
              'rgba(59,130,246,0.7)',
              'rgba(249,115,22,0.7)',
              'rgba(239,68,68,0.7)',
            ],
            borderColor: [
              'rgba(139,92,246,1)',
              'rgba(16,185,129,1)',
              'rgba(59,130,246,1)',
              'rgba(249,115,22,1)',
              'rgba(239,68,68,1)',
            ],
            borderWidth: 1,
            borderRadius: 6
          }]
        },
        options: {
          responsive: true,
          plugins: { legend: { display: false }, tooltip: { mode: 'index', intersect: false } },
          scales: {
            y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(0,0,0,0.05)' } },
            x: { grid: { display: false } }
          }
        }
      });
    }
  </script>

</body>
</html>