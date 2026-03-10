<?php
require_once '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pimpinan') {
    redirect('../login.php');
}

$conn = getConnection();

/* ================= FILTER ================= */
$filter_status     = isset($_GET['status'])      ? trim($_GET['status'])      : '';
$filter_peminjam   = isset($_GET['peminjam'])    ? trim($_GET['peminjam'])    : '';
$filter_aset       = isset($_GET['aset'])        ? trim($_GET['aset'])        : '';
$filter_tgl_dari   = isset($_GET['tgl_dari'])    ? trim($_GET['tgl_dari'])    : '';
$filter_tgl_sampai = isset($_GET['tgl_sampai'])  ? trim($_GET['tgl_sampai'])  : '';

$where = ["1=1"];
$params = [];
$types  = '';

if ($filter_status !== '') {
    $where[] = "p.status = ?";
    $params[] = $filter_status;
    $types   .= 's';
}
if ($filter_peminjam !== '') {
    $where[] = "u.nama LIKE ?";
    $params[] = '%' . $filter_peminjam . '%';
    $types   .= 's';
}
if ($filter_aset !== '') {
    $where[] = "a.nama_aset LIKE ?";
    $params[] = '%' . $filter_aset . '%';
    $types   .= 's';
}
if ($filter_tgl_dari !== '') {
    $where[] = "p.tanggal_pinjam >= ?";
    $params[] = $filter_tgl_dari;
    $types   .= 's';
}
if ($filter_tgl_sampai !== '') {
    $where[] = "p.tanggal_pinjam <= ?";
    $params[] = $filter_tgl_sampai;
    $types   .= 's';
}

$where_sql = implode(' AND ', $where);

$sql = "
  SELECT 
    p.id,
    a.id AS aset_id,
    u.nama AS nama_peminjam,
    a.nama_aset,
    a.kategori,
    p.jumlah_pinjam,
    p.tanggal_pinjam,
    p.tanggal_kembali,
    p.status,
    p.keterangan,
    p.created_at
  FROM peminjaman_aset p
  JOIN users u ON p.user_id = u.id
  JOIN aset a ON p.aset_id = a.id
  WHERE $where_sql
  ORDER BY p.created_at DESC
";

$rows = [];
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($r = $result->fetch_assoc()) $rows[] = $r;
    $stmt->close();
} else {
    $result = $conn->query($sql);
    while ($r = $result->fetch_assoc()) $rows[] = $r;
}

/* ================= HELPER ================= */
function pisahKeterangan($keterangan) {
    if (empty($keterangan)) return ['peminjaman' => '-', 'pengembalian' => '-'];
    $separator = ' | Keterangan Pengembalian: ';
    if (strpos($keterangan, $separator) !== false) {
        $parts = explode($separator, $keterangan, 2);
        return [
            'peminjaman'   => trim($parts[0]) !== '' ? trim($parts[0]) : '-',
            'pengembalian' => trim($parts[1]) !== '' ? trim($parts[1]) : '-'
        ];
    }
    return ['peminjaman' => trim($keterangan) !== '' ? trim($keterangan) : '-', 'pengembalian' => '-'];
}

// Buat query string untuk tombol cetak (teruskan filter ke halaman cetak)
$cetak_query = http_build_query([
    'status'      => $filter_status,
    'peminjam'    => $filter_peminjam,
    'aset'        => $filter_aset,
    'tgl_dari'    => $filter_tgl_dari,
    'tgl_sampai'  => $filter_tgl_sampai,
]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="shortcut icon" href="../assets/images/favicon.svg" type="image/x-icon" />
    <title>Laporan Peminjaman Aset</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css" />
    <link rel="stylesheet" href="../assets/css/lineicons.css" />
    <link rel="stylesheet" href="../assets/css/materialdesignicons.min.css" />
    <link rel="stylesheet" href="../assets/css/fullcalendar.css" />
    <link rel="stylesheet" href="../assets/css/main.css" />
</head>
<body>

    <div id="preloader"><div class="spinner"></div></div>

    <?php include 'sidebar.php'; ?>

    <main class="main-wrapper">
        <?php include 'header.php'; ?>

        <section class="table-components">
            <div class="container-fluid">

                <!-- Title -->
                <div class="title-wrapper pt-30 mb-30">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h2>Laporan Peminjaman Aset</h2>
                        </div>
                        <div class="col-md-6 text-end">
                            <a href="laporan_peminjaman_cetak.php?<?= htmlspecialchars($cetak_query) ?>"
                               target="_blank" class="main-btn success-btn btn-hover">
                                <i class="lni lni-printer"></i> Cetak Laporan
                            </a>
                        </div>
                    </div>
                </div>

                <!-- ================= FORM FILTER ================= -->
                <div class="row mb-30">
                    <div class="col-lg-12">
                        <div class="card-style">
                            <h6 class="mb-20">Filter Data</h6>
                            <form method="GET" action="">
                                <div class="row g-3 align-items-end">

                                    <div class="col-md-3">
                                        <label class="form-label text-sm">Nama Peminjam</label>
                                        <input type="text" name="peminjam" class="form-control"
                                               placeholder="Cari nama peminjam..."
                                               value="<?= htmlspecialchars($filter_peminjam) ?>">
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label text-sm">Nama Aset</label>
                                        <input type="text" name="aset" class="form-control"
                                               placeholder="Cari nama aset..."
                                               value="<?= htmlspecialchars($filter_aset) ?>">
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label text-sm">Status</label>
                                        <select name="status" class="form-select">
                                            <option value="">-- Semua Status --</option>
                                            <?php
                                            $statuses = ['menunggu','disetujui','ditolak','menunggu_pengembalian','dikembalikan'];
                                            foreach ($statuses as $s):
                                                $selected = ($filter_status === $s) ? 'selected' : '';
                                            ?>
                                            <option value="<?= $s ?>" <?= $selected ?>>
                                                <?= ucfirst(str_replace('_', ' ', $s)) ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label text-sm">Tgl Pinjam Dari</label>
                                        <input type="date" name="tgl_dari" class="form-control"
                                               value="<?= htmlspecialchars($filter_tgl_dari) ?>">
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label text-sm">Tgl Pinjam Sampai</label>
                                        <input type="date" name="tgl_sampai" class="form-control"
                                               value="<?= htmlspecialchars($filter_tgl_sampai) ?>">
                                    </div>

                                    <div class="col-md-12 d-flex gap-2 pt-1">
                                        <button type="submit" class="main-btn primary-btn btn-hover">
                                            <i class="lni lni-search-alt"></i> Filter
                                        </button>
                                        <a href="laporan_peminjaman_aset.php" class="main-btn danger-btn btn-hover">
                                            <i class="lni lni-reload"></i> Reset
                                        </a>
                                    </div>

                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <!-- ================= END FORM FILTER ================= -->

                <!-- ================= TABLE ================= -->
                <div class="row">
                    <div class="col-lg-12">
                        <div class="card-style mb-30">
                            <div class="d-flex justify-content-between align-items-center mb-20">
                                <h6>Data Laporan Peminjaman Aset</h6>
                                <span class="text-sm text-gray">Total: <strong><?= count($rows) ?></strong> data</span>
                            </div>

                            <div class="table-wrapper table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Peminjam</th>
                                            <th>ID Aset</th>
                                            <th>Aset</th>
                                            <th>Kategori</th>
                                            <th>Jumlah</th>
                                            <th>Tgl Pinjam</th>
                                            <th>Tgl Kembali</th>
                                            <th>Status</th>
                                            <th>Ket. Peminjaman</th>
                                            <th>Ket. Pengembalian</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($rows)): ?>
                                            <tr>
                                                <td colspan="11" class="text-center text-gray py-3">
                                                    Tidak ada data yang sesuai filter.
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php $no = 1; foreach ($rows as $r):
                                                $ket = pisahKeterangan($r['keterangan'] ?? ''); ?>
                                            <tr>
                                                <td><?= $no++ ?></td>
                                                <td><?= htmlspecialchars($r['nama_peminjam']) ?></td>
                                                <td><strong>AST-<?= str_pad($r['aset_id'], 3, '0', STR_PAD_LEFT) ?></strong></td>
                                                <td><?= htmlspecialchars($r['nama_aset']) ?></td>
                                                <td><?= htmlspecialchars($r['kategori']) ?></td>
                                                <td><?= $r['jumlah_pinjam'] ?></td>
                                                <td><?= date('d/m/Y', strtotime($r['tanggal_pinjam'])) ?></td>
                                                <td><?= $r['tanggal_kembali'] ? date('d/m/Y', strtotime($r['tanggal_kembali'])) : '-' ?></td>
                                                <td>
                                                    <span class="status-btn <?=
                                                        $r['status'] == 'disetujui'             ? 'active-btn'  :
                                                        ($r['status'] == 'dikembalikan'         ? 'success-btn' :
                                                        ($r['status'] == 'ditolak'              ? 'danger-btn'  :
                                                        ($r['status'] == 'menunggu_pengembalian'? 'warning-btn' : 'info-btn')))
                                                    ?>">
                                                        <?= ucfirst(str_replace('_', ' ', $r['status'])) ?>
                                                    </span>
                                                </td>
                                                <td><?= htmlspecialchars($ket['peminjaman']) ?></td>
                                                <td><?= htmlspecialchars($ket['pengembalian']) ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </section>
    </main>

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