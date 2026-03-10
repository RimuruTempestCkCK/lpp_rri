<?php
require_once '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pimpinan') {
    redirect('../login.php');
}

$conn = getConnection();

/* ================= READ DATA LAPORAN ================= */
$laporan = $conn->query("
  SELECT 
    p.id,
    u.nama AS nama_peminjam,
    a.nama_aset,
    p.jumlah,
    p.tanggal_pinjam,
    p.tanggal_kembali,
    p.status,
    p.keterangan,
    p.created_at
  FROM peminjaman_aset p
  JOIN users u ON p.user_id = u.id
  JOIN aset a ON p.aset_id = a.id
  ORDER BY p.created_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="shortcut icon" href="../assets/images/favicon.svg" type="image/x-icon" />
    <title>Laporan Peminjaman & Pengembalian Aset</title>

    <!-- CSS -->
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css" />
    <link rel="stylesheet" href="../assets/css/lineicons.css" />
    <link rel="stylesheet" href="../assets/css/materialdesignicons.min.css" />
    <link rel="stylesheet" href="../assets/css/fullcalendar.css" />
    <link rel="stylesheet" href="../assets/css/main.css" />
</head>

<body>

    <!-- Preloader -->
    <div id="preloader">
        <div class="spinner"></div>
    </div>

    <?php include 'sidebar.php'; ?>

    <main class="main-wrapper">
        <?php include 'header.php'; ?>

        <section class="table-components">
            <div class="container-fluid">

                <!-- Title -->
                <div class="title-wrapper pt-30 mb-30">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h2>Laporan Peminjaman & Pengembalian Aset</h2>
                        </div>
                        <div class="col-md-6 text-end">
                            <a href="laporan_cetak.php" target="_blank"
                                class="main-btn success-btn btn-hover">
                                <i class="lni lni-printer"></i> Cetak Laporan
                            </a>
                        </div>
                    </div>
                </div>


                <!-- ================= TABLE LAPORAN ================= -->
                <div class="row">
                    <div class="col-lg-12">
                        <div class="card-style mb-30">
                            <h6 class="mb-10">Data Laporan</h6>

                            <div class="table-wrapper table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Peminjam</th>
                                            <th>Aset</th>
                                            <th>Jumlah</th>
                                            <th>Tgl Pinjam</th>
                                            <th>Tgl Kembali</th>
                                            <th>Status</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $no = 1; ?>
                                        <?php while ($r = $laporan->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= $no++; ?></td>
                                                <td><?= htmlspecialchars($r['nama_peminjam']); ?></td>
                                                <td><?= htmlspecialchars($r['nama_aset']); ?></td>
                                                <td><?= $r['jumlah']; ?></td>
                                                <td><?= $r['tanggal_pinjam']; ?></td>
                                                <td><?= $r['tanggal_kembali'] ?? '-'; ?></td>
                                                <td>
                                                    <span class="status-btn
                            <?=
                                            $r['status'] == 'disetujui' ? 'active-btn' : ($r['status'] == 'dikembalikan' ? 'success-btn' : ($r['status'] == 'ditolak' ? 'danger-btn' : ($r['status'] == 'menunggu_pengembalian' ? 'warning-btn' : 'info-btn')));
                            ?>">
                                                        <?= ucfirst(str_replace('_', ' ', $r['status'])); ?>
                                                    </span>
                                                </td>
                                                <td><?= htmlspecialchars($r['keterangan'] ?? '-'); ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </section>
    </main>

    <!-- JS -->
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/Chart.min.js"></script>
    <script src="../assets/js/moment.min.js"></script>
    <script src="../assets/js/fullcalendar.js"></script>
    <script src="../assets/js/jvectormap.min.js"></script>
    <script src="../assets/js/world-merc.js"></script>
    <script src="../assets/js/polyfill.js"></script>
    <script src="../assets/js/main.js"></script>

</body>

</html>