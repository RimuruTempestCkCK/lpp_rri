<?php
require_once '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    redirect('../login.php');
}

$conn = getConnection();

/* ================= FILTER ================= */
$filter_nama     = isset($_GET['nama'])     ? trim($_GET['nama'])     : '';
$filter_kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
$filter_kondisi  = isset($_GET['kondisi'])  ? trim($_GET['kondisi'])  : '';
$filter_status   = isset($_GET['status'])   ? trim($_GET['status'])   : '';

$where  = ["1=1"];
$params = [];
$types  = '';

if ($filter_nama !== '') {
    $where[] = "a.nama_aset LIKE ?";
    $params[] = '%' . $filter_nama . '%';
    $types   .= 's';
}
if ($filter_kategori !== '') {
    $where[] = "a.kategori = ?";
    $params[] = $filter_kategori;
    $types   .= 's';
}
if ($filter_kondisi !== '') {
    $where[] = "a.kondisi = ?";
    $params[] = $filter_kondisi;
    $types   .= 's';
}

$where_sql = implode(' AND ', $where);

$sql = "
  SELECT 
    a.id, a.nama_aset, a.kategori, a.kondisi, a.jumlah, a.foto, a.created_at,

    COUNT(DISTINCT p.id)  AS total_peminjaman,
    COUNT(DISTINCT pm.id) AS total_pemeliharaan,

    COALESCE(SUM(
        CASE 
            WHEN p.status IN ('disetujui','menunggu_pengembalian') 
            THEN p.jumlah_pinjam 
            ELSE 0 
        END
    ),0) AS jumlah_dipinjam

  FROM aset a
  LEFT JOIN peminjaman_aset p  ON a.id = p.aset_id
  LEFT JOIN pemeliharaan_aset pm ON a.id = pm.aset_id

  WHERE $where_sql
  GROUP BY a.id
  ORDER BY a.kategori, a.nama_aset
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

// Filter status ketersediaan (di PHP, bukan SQL karena computed)
if ($filter_status !== '') {
    $rows = array_filter($rows, function($r) use ($filter_status) {
        $sisa = $r['jumlah'] - $r['jumlah_dipinjam'];
        if ($filter_status === 'tersedia')        return $r['jumlah_dipinjam'] == 0;
        if ($filter_status === 'sebagian')        return $r['jumlah_dipinjam'] > 0 && $sisa > 0;
        if ($filter_status === 'habis')           return $sisa <= 0;
        return true;
    });
    $rows = array_values($rows);
}

// Ambil daftar kategori untuk dropdown
$kategori_list = [];
$kat_result = $conn->query("SELECT DISTINCT kategori FROM aset ORDER BY kategori");
while ($k = $kat_result->fetch_assoc()) $kategori_list[] = $k['kategori'];

/* ================= HELPER ================= */
function getStatusKetersediaan($jumlah, $jumlah_dipinjam) {
    $sisa = $jumlah - $jumlah_dipinjam; // Correct calculation
    if ($sisa <= 0) {
        return '<span class="status-btn danger-btn">Habis Dipinjam</span>';
    } elseif ($jumlah_dipinjam > 0) {
        // return '<span class="status-btn warning-btn">Sebagian Dipinjam (' . $sisa . ' tersisa)</span>';
                return '<span class="status-btn warning-btn">Sebagian Dipinjam</span>';

    }
    return '<span class="status-btn success-btn">Tersedia</span>';
}

function getBadgeKondisi($kondisi) {
    switch ($kondisi) {
        case 'Baik':        return '<span class="status-btn success-btn">Baik</span>';
        case 'Rusak Ringan':return '<span class="status-btn warning-btn">Rusak Ringan</span>';
        case 'Rusak Berat': return '<span class="status-btn danger-btn">Rusak Berat</span>';
        default:            return '<span class="status-btn info-btn">' . htmlspecialchars($kondisi) . '</span>';
    }
}

$cetak_query = http_build_query([
    'nama'     => $filter_nama,
    'kategori' => $filter_kategori,
    'kondisi'  => $filter_kondisi,
    'status'   => $filter_status,
]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="shortcut icon" href="../assets/images/favicon.svg" type="image/x-icon" />
    <title>Laporan Stok Aset</title>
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
                            <h2>Laporan Stok Aset</h2>
                        </div>
                        <div class="col-md-6 text-end">
                            <a href="laporan_stok_cetak.php?<?= htmlspecialchars($cetak_query) ?>"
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
                                        <label class="form-label text-sm">Nama Aset</label>
                                        <input type="text" name="nama" class="form-control"
                                               placeholder="Cari nama aset..."
                                               value="<?= htmlspecialchars($filter_nama) ?>">
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label text-sm">Kategori</label>
                                        <select name="kategori" class="form-select">
                                            <option value="">-- Semua Kategori --</option>
                                            <?php foreach ($kategori_list as $kat): ?>
                                            <option value="<?= htmlspecialchars($kat) ?>"
                                                <?= $filter_kategori === $kat ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($kat) ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label text-sm">Kondisi</label>
                                        <select name="kondisi" class="form-select">
                                            <option value="">-- Semua Kondisi --</option>
                                            <?php foreach (['Baik','Rusak Ringan','Rusak Berat'] as $k): ?>
                                            <option value="<?= $k ?>"
                                                <?= $filter_kondisi === $k ? 'selected' : '' ?>>
                                                <?= $k ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label text-sm">Status Ketersediaan</label>
                                        <select name="status" class="form-select">
                                            <option value="">-- Semua Status --</option>
                                            <option value="tersedia"  <?= $filter_status === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                                            <option value="sebagian"  <?= $filter_status === 'sebagian' ? 'selected' : '' ?>>Sebagian Dipinjam</option>
                                            <option value="habis"     <?= $filter_status === 'habis'    ? 'selected' : '' ?>>Habis Dipinjam</option>
                                        </select>
                                    </div>

                                    <div class="col-md-12 d-flex gap-2 pt-1">
                                        <button type="submit" class="main-btn primary-btn btn-hover">
                                            <i class="lni lni-search-alt"></i> Filter
                                        </button>
                                        <a href="laporan_stok.php" class="main-btn danger-btn btn-hover">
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
                                <h6>Data Laporan Stok Aset</h6>
                                <span class="text-sm text-gray">Total: <strong><?= count($rows) ?></strong> aset</span>
                            </div>

                            <div class="table-wrapper table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Foto</th>
                                            <th>ID Aset</th>
                                            <th>Nama Aset</th>
                                            <th>Kategori</th>
                                            <th>Kondisi</th>
                                            <th>Jumlah</th>
                                            <th>Status</th>
                                            <th>Total Peminjaman</th>
                                            <th>Total Pemeliharaan</th>
                                            <th>Tanggal Input</th>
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
                                            <?php $no = 1; foreach ($rows as $r): ?>
                                            <tr>
                                                <td><?= $no++ ?></td>
                                                <td>
                                                    <?php if ($r['foto']): ?>
                                                        <img src="../uploads/aset/<?= htmlspecialchars($r['foto']) ?>"
                                                             alt="<?= htmlspecialchars($r['nama_aset']) ?>"
                                                             style="width:50px;height:50px;object-fit:cover;border-radius:5px;">
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><strong>AST-<?= str_pad($r['id'], 3, '0', STR_PAD_LEFT) ?></strong></td>
                                                <td><strong><?= htmlspecialchars($r['nama_aset']) ?></strong></td>
                                                <td><?= htmlspecialchars($r['kategori']) ?></td>
                                                <td><?= getBadgeKondisi($r['kondisi']) ?></td>
                                                <td class="text-center"><?= $r['jumlah'] ?></td>
                                                <td><?= getStatusKetersediaan($r['jumlah'], $r['jumlah_dipinjam']) ?></td>
                                                <td class="text-center"><?= $r['total_peminjaman'] ?>x</td>
                                                <td class="text-center"><?= $r['total_pemeliharaan'] ?>x</td>
                                                <td><?= date('d/m/Y', strtotime($r['created_at'])) ?></td>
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