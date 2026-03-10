<?php
require_once '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pimpinan') {
    redirect('../login.php');
}

$conn = getConnection();

/* ================= HELPER ================= */
function getLabelPrioritas($kondisi, $terakhir_dipelihara)
{
    if ($kondisi == 'Rusak Berat')    return 'Sangat Tinggi';
    if ($kondisi == 'Rusak Ringan')   return 'Tinggi';
    if ($terakhir_dipelihara == null) return 'Perlu Pemeliharaan';
    $selisih = (strtotime(date('Y-m-d')) - strtotime($terakhir_dipelihara)) / 86400;
    return $selisih > 180 ? 'Perlu Pemeliharaan' : 'Normal';
}
function getBadgeKondisi($kondisi)
{
    switch ($kondisi) {
        case 'Baik':
            return '<span class="status-btn success-btn">Baik</span>';
        case 'Rusak Ringan':
            return '<span class="status-btn warning-btn">Rusak Ringan</span>';
        case 'Rusak Berat':
            return '<span class="status-btn danger-btn">Rusak Berat</span>';
        default:
            return '<span class="status-btn info-btn">' . htmlspecialchars($kondisi) . '</span>';
    }
}
function getStatusKetersediaan($jumlah, $jumlah_dipinjam)
{
    $sisa = $jumlah - $jumlah_dipinjam;
    if ($sisa <= 0)               return '<span class="status-btn danger-btn">Habis Dipinjam</span>';
    elseif ($jumlah_dipinjam > 0) return '<span class="status-btn warning-btn">Sebagian Dipinjam (' . $sisa . ' tersisa)</span>';
    return '<span class="status-btn success-btn">Tersedia</span>';
}
function getPrioritasPerawatan($kondisi, $terakhir_dipelihara)
{
    $label = getLabelPrioritas($kondisi, $terakhir_dipelihara);
    $map = [
        'Sangat Tinggi'      => 'danger-btn',
        'Tinggi'             => 'warning-btn',
        'Perlu Pemeliharaan' => 'warning-btn',
        'Normal'             => 'info-btn',
    ];
    $class = $map[$label] ?? 'info-btn';
    return '<span class="status-btn ' . $class . '">' . $label . '</span>';
}

/* ================= FILTER ================= */
$filter_nama      = isset($_GET['nama'])      ? trim($_GET['nama'])      : '';
$filter_kategori  = isset($_GET['kategori'])  ? trim($_GET['kategori'])  : '';
$filter_kondisi   = isset($_GET['kondisi'])   ? trim($_GET['kondisi'])   : '';
$filter_status    = isset($_GET['status'])    ? trim($_GET['status'])    : '';
$filter_prioritas = isset($_GET['prioritas']) ? trim($_GET['prioritas']) : '';

$where  = ["1=1"];
$params = [];
$types  = '';

if ($filter_nama !== '') {
    $where[] = "a.nama_aset LIKE ?";
    $params[] = '%' . $filter_nama . '%';
    $types .= 's';
}
if ($filter_kategori !== '') {
    $where[] = "a.kategori = ?";
    $params[] = $filter_kategori;
    $types .= 's';
}
if ($filter_kondisi !== '') {
    $where[] = "a.kondisi = ?";
    $params[] = $filter_kondisi;
    $types .= 's';
}

$where_sql = implode(' AND ', $where);

$sql = "
  SELECT 
    a.id, a.nama_aset, a.kategori, a.kondisi, a.jumlah, a.foto, a.created_at,
    COALESCE((
      SELECT SUM(jumlah_pinjam) FROM peminjaman_aset
      WHERE aset_id = a.id AND status IN ('disetujui','menunggu_pengembalian')
    ), 0) AS jumlah_dipinjam,
    (SELECT tanggal_pinjam FROM peminjaman_aset WHERE aset_id = a.id AND status = 'disetujui' ORDER BY tanggal_pinjam DESC LIMIT 1) AS tanggal_dipinjam,
    (SELECT u.nama FROM peminjaman_aset p JOIN users u ON p.user_id = u.id WHERE p.aset_id = a.id AND p.status = 'disetujui' ORDER BY p.tanggal_pinjam DESC LIMIT 1) AS nama_peminjam,
    (SELECT tanggal FROM pemeliharaan_aset WHERE aset_id = a.id ORDER BY tanggal DESC LIMIT 1) AS terakhir_dipelihara,
    (SELECT jenis  FROM pemeliharaan_aset WHERE aset_id = a.id ORDER BY tanggal DESC LIMIT 1) AS jenis_pemeliharaan_terakhir
  FROM aset a
  WHERE $where_sql
  ORDER BY
    CASE WHEN a.kondisi = 'Rusak Berat' THEN 1 WHEN a.kondisi = 'Rusak Ringan' THEN 2 ELSE 3 END,
    a.kategori, a.nama_aset
";

$all_rows = [];
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($r = $result->fetch_assoc()) $all_rows[] = $r;
    $stmt->close();
} else {
    $result = $conn->query($sql);
    while ($r = $result->fetch_assoc()) $all_rows[] = $r;
}

// Filter status & prioritas di PHP
if ($filter_status !== '') {
    $all_rows = array_filter($all_rows, function ($r) use ($filter_status) {
        $sisa = $r['jumlah'] - $r['jumlah_dipinjam'];
        if ($filter_status === 'tersedia') return $r['jumlah_dipinjam'] == 0;
        if ($filter_status === 'sebagian') return $r['jumlah_dipinjam'] > 0 && $sisa > 0;
        if ($filter_status === 'habis')    return $sisa <= 0;
        return true;
    });
    $all_rows = array_values($all_rows);
}
if ($filter_prioritas !== '') {
    $all_rows = array_filter($all_rows, function ($r) use ($filter_prioritas) {
        $label = getLabelPrioritas($r['kondisi'], $r['terakhir_dipelihara']);
        $map = ['sangat_tinggi' => 'Sangat Tinggi', 'tinggi' => 'Tinggi', 'perlu' => 'Perlu Pemeliharaan', 'normal' => 'Normal'];
        return isset($map[$filter_prioritas]) && $label === $map[$filter_prioritas];
    });
    $all_rows = array_values($all_rows);
}

// Ambil kategori untuk dropdown
$kategori_list = [];
$kat_result = $conn->query("SELECT DISTINCT kategori FROM aset ORDER BY kategori");
while ($k = $kat_result->fetch_assoc()) $kategori_list[] = $k['kategori'];

/* ================= STATISTIK ================= */
$stats_result = $conn->query("
    SELECT 
        COUNT(*) AS total_aset,
        SUM(CASE WHEN kondisi = 'Baik' THEN 1 ELSE 0 END) AS kondisi_baik,
        SUM(CASE WHEN kondisi = 'Rusak Ringan' THEN 1 ELSE 0 END) AS kondisi_rusak_ringan,
        SUM(CASE WHEN kondisi = 'Rusak Berat' THEN 1 ELSE 0 END) AS kondisi_rusak_berat
    FROM aset
");
$stats = $stats_result ? $stats_result->fetch_assoc() : ['total_aset' => 0, 'kondisi_baik' => 0, 'kondisi_rusak_ringan' => 0, 'kondisi_rusak_berat' => 0];

// FIX: Gunakan LEFT JOIN agar tidak NULL ketika tabel peminjaman kosong
$sk_result = $conn->query("
    SELECT 
        COALESCE(COUNT(DISTINCT CASE WHEN status = 'disetujui' THEN aset_id END), 0) AS sedang_dipinjam,
        (SELECT COUNT(*) FROM aset) - COALESCE(COUNT(DISTINCT CASE WHEN status = 'disetujui' THEN aset_id END), 0) AS tersedia
    FROM peminjaman_aset
");
$status_ketersediaan = $sk_result ? $sk_result->fetch_assoc() : ['sedang_dipinjam' => 0, 'tersedia' => 0];
// Jika hasil NULL (tabel kosong), fallback ke jumlah total aset
if ($status_ketersediaan === null || $status_ketersediaan['tersedia'] === null) {
    $status_ketersediaan = ['sedang_dipinjam' => 0, 'tersedia' => (int)$stats['total_aset']];
}

$cetak_query = http_build_query([
    'nama'      => $filter_nama,
    'kategori'  => $filter_kategori,
    'kondisi'   => $filter_kondisi,
    'status'    => $filter_status,
    'prioritas' => $filter_prioritas,
]);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="shortcut icon" href="../assets/images/favicon.svg" type="image/x-icon" />
    <title>Laporan Status dan Kondisi Aset</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css" />
    <link rel="stylesheet" href="../assets/css/lineicons.css" />
    <link rel="stylesheet" href="../assets/css/materialdesignicons.min.css" />
    <link rel="stylesheet" href="../assets/css/fullcalendar.css" />
    <link rel="stylesheet" href="../assets/css/main.css" />
</head>

<body>

    <div id="preloader">
        <div class="spinner"></div>
    </div>

    <?php include 'sidebar.php'; ?>

    <main class="main-wrapper">
        <?php include 'header.php'; ?>

        <section class="table-components">
            <div class="container-fluid">

                <div class="title-wrapper pt-30 mb-30">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h2>Laporan Status dan Kondisi Aset</h2>
                        </div>
                        <div class="col-md-6 text-end">
                            <a href="laporan_status_dan_kondisi_cetak.php?<?= htmlspecialchars($cetak_query) ?>"
                                target="_blank" class="main-btn success-btn btn-hover">
                                <i class="lni lni-printer"></i> Cetak Laporan
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Chart -->
                <div class="row mb-30">
                    <div class="col-lg-6">
                        <div class="card-style mb-30">
                            <h6 class="mb-25">Distribusi Kondisi Aset</h6>
                            <!-- FIX: Bungkus canvas dalam div dengan fixed height untuk mencegah infinity loop -->
                            <div style="position: relative; height: 250px; max-height: 250px; width: 100%;">
                                <canvas id="kondisiChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card-style mb-30">
                            <h6 class="mb-25">Status Ketersediaan Aset</h6>
                            <!-- FIX: Bungkus canvas dalam div dengan fixed height untuk mencegah infinity loop -->
                            <div style="position: relative; height: 250px; max-height: 250px; width: 100%;">
                                <canvas id="ketersediaanChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Filter -->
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

                                    <div class="col-md-2">
                                        <label class="form-label text-sm">Kategori</label>
                                        <select name="kategori" class="form-select">
                                            <option value="">-- Semua --</option>
                                            <?php foreach ($kategori_list as $kat): ?>
                                                <option value="<?= htmlspecialchars($kat) ?>"
                                                    <?= $filter_kategori === $kat ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($kat) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label text-sm">Kondisi</label>
                                        <select name="kondisi" class="form-select">
                                            <option value="">-- Semua --</option>
                                            <?php foreach (['Baik', 'Rusak Ringan', 'Rusak Berat'] as $k): ?>
                                                <option value="<?= $k ?>" <?= $filter_kondisi === $k ? 'selected' : '' ?>><?= $k ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label text-sm">Status Ketersediaan</label>
                                        <select name="status" class="form-select">
                                            <option value="">-- Semua --</option>
                                            <option value="tersedia" <?= $filter_status === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                                            <option value="sebagian" <?= $filter_status === 'sebagian' ? 'selected' : '' ?>>Sebagian Dipinjam</option>
                                            <option value="habis" <?= $filter_status === 'habis'    ? 'selected' : '' ?>>Habis Dipinjam</option>
                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label text-sm">Prioritas Perawatan</label>
                                        <select name="prioritas" class="form-select">
                                            <option value="">-- Semua --</option>
                                            <option value="sangat_tinggi" <?= $filter_prioritas === 'sangat_tinggi' ? 'selected' : '' ?>>Sangat Tinggi</option>
                                            <option value="tinggi" <?= $filter_prioritas === 'tinggi'        ? 'selected' : '' ?>>Tinggi</option>
                                            <option value="perlu" <?= $filter_prioritas === 'perlu'         ? 'selected' : '' ?>>Perlu Pemeliharaan</option>
                                            <option value="normal" <?= $filter_prioritas === 'normal'        ? 'selected' : '' ?>>Normal</option>
                                        </select>
                                    </div>

                                    <div class="col-md-12 d-flex gap-2 pt-1">
                                        <button type="submit" class="main-btn primary-btn btn-hover">
                                            <i class="lni lni-search-alt"></i> Filter
                                        </button>
                                        <a href="laporan_status_dan_kondisi.php" class="main-btn danger-btn btn-hover">
                                            <i class="lni lni-reload"></i> Reset
                                        </a>
                                    </div>

                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Table -->
                <div class="row">
                    <div class="col-lg-12">
                        <div class="card-style mb-30">
                            <div class="d-flex justify-content-between align-items-center mb-20">
                                <h6>Detail Status dan Kondisi Aset</h6>
                                <span class="text-sm text-gray">Total: <strong><?= count($all_rows) ?></strong> aset</span>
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
                                            <th>Jumlah</th>
                                            <th>Kondisi</th>
                                            <th>Status Ketersediaan</th>
                                            <th>Info Peminjaman</th>
                                            <th>Terakhir Dipelihara</th>
                                            <th>Prioritas Perawatan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($all_rows)): ?>
                                            <tr>
                                                <td colspan="11" class="text-center text-gray py-3">
                                                    Tidak ada data yang sesuai filter.
                                                </td>
                                            </tr>
                                            <?php else: $no = 1;
                                            foreach ($all_rows as $r): ?>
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
                                                    <td class="text-center"><?= $r['jumlah'] ?></td>
                                                    <td><?= getBadgeKondisi($r['kondisi']) ?></td>
                                                    <td><?= getStatusKetersediaan($r['jumlah'], $r['jumlah_dipinjam']) ?></td>
                                                    <td>
                                                        <?php if ($r['jumlah_dipinjam'] > 0): ?>
                                                            <small>
                                                                <strong>Peminjam:</strong> <?= htmlspecialchars($r['nama_peminjam'] ?? '-') ?><br>
                                                                <strong>Sejak:</strong> <?= $r['tanggal_dipinjam'] ? date('d/m/Y', strtotime($r['tanggal_dipinjam'])) : '-' ?>
                                                            </small>
                                                        <?php else: ?>
                                                            <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($r['terakhir_dipelihara']): ?>
                                                            <small>
                                                                <?= date('d/m/Y', strtotime($r['terakhir_dipelihara'])) ?><br>
                                                                <span class="text-muted">(<?= htmlspecialchars($r['jenis_pemeliharaan_terakhir']) ?>)</span>
                                                            </small>
                                                        <?php else: ?>
                                                            <span class="text-muted">Belum pernah</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= getPrioritasPerawatan($r['kondisi'], $r['terakhir_dipelihara']) ?></td>
                                                </tr>
                                        <?php endforeach;
                                        endif; ?>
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

    <script>
        // FIX: Chart.js dengan responsive:true HARUS ada wrapper div fixed height
        // Tanpa ini, canvas akan terus membesar → infinity scroll loop
        const kondisiCtx = document.getElementById('kondisiChart');
        if (kondisiCtx) {
            new Chart(kondisiCtx.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['Baik', 'Rusak Ringan', 'Rusak Berat'],
                    datasets: [{
                        data: [
                            <?= (int)$stats['kondisi_baik'] ?>,
                            <?= (int)$stats['kondisi_rusak_ringan'] ?>,
                            <?= (int)$stats['kondisi_rusak_berat'] ?>
                        ],
                        backgroundColor: ['#28a745', '#ffc107', '#dc3545'],
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        }

        const ketersediaanCtx = document.getElementById('ketersediaanChart');
        if (ketersediaanCtx) {
            new Chart(ketersediaanCtx.getContext('2d'), {
                type: 'pie',
                data: {
                    labels: ['Tersedia', 'Sedang Dipinjam'],
                    datasets: [{
                        data: [
                            <?= (int)$status_ketersediaan['tersedia'] ?>,
                            <?= (int)$status_ketersediaan['sedang_dipinjam'] ?>
                        ],
                        backgroundColor: ['#28a745', '#ffc107'],
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        }
    </script>

</body>

</html>