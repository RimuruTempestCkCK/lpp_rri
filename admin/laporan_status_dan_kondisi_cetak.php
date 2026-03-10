<?php
require_once '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    redirect('../login.php');
}

$conn = getConnection();

/* ================= HELPER (didefinisikan PALING ATAS) ================= */
function getLabelPrioritas($kondisi, $terakhir_dipelihara)
{
    if ($kondisi == 'Rusak Berat')    return 'Sangat Tinggi';
    if ($kondisi == 'Rusak Ringan')   return 'Tinggi';
    if ($terakhir_dipelihara == null) return 'Perlu Pemeliharaan';
    $selisih = (strtotime(date('Y-m-d')) - strtotime($terakhir_dipelihara)) / 86400;
    return $selisih > 180 ? 'Perlu Pemeliharaan' : 'Normal';
}
function getLabelStatus($jumlah, $jumlah_dipinjam)
{
    $sisa = $jumlah - $jumlah_dipinjam;
    if ($sisa <= 0)           return 'Habis Dipinjam';
    if ($jumlah_dipinjam > 0) return 'Sebagian Dipinjam (' . $sisa . ' tersisa)';
    return 'Tersedia';
}
function getClassStatus($jumlah, $jumlah_dipinjam)
{
    $sisa = $jumlah - $jumlah_dipinjam;
    if ($sisa <= 0)           return 'badge-rusak-berat';
    if ($jumlah_dipinjam > 0) return 'badge-dipinjam';
    return 'badge-tersedia';
}
function getClassKondisi($kondisi)
{
    if ($kondisi == 'Baik')         return 'badge-baik';
    if ($kondisi == 'Rusak Ringan') return 'badge-rusak-ringan';
    if ($kondisi == 'Rusak Berat')  return 'badge-rusak-berat';
    return 'badge-info';
}
function getClassPrioritas($kondisi, $terakhir_dipelihara)
{
    $label = getLabelPrioritas($kondisi, $terakhir_dipelihara);
    if ($label === 'Sangat Tinggi')      return 'badge-rusak-berat';
    if ($label === 'Tinggi')             return 'badge-rusak-ringan';
    if ($label === 'Perlu Pemeliharaan') return 'badge-rusak-ringan';
    return 'badge-info';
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

/* ================= STATISTIK ================= */
$stats = $conn->query("
    SELECT COUNT(*) AS total_aset,
           SUM(CASE WHEN kondisi = 'Baik' THEN 1 ELSE 0 END) AS kondisi_baik,
           SUM(CASE WHEN kondisi = 'Rusak Ringan' THEN 1 ELSE 0 END) AS kondisi_rusak_ringan,
           SUM(CASE WHEN kondisi = 'Rusak Berat' THEN 1 ELSE 0 END) AS kondisi_rusak_berat
    FROM aset
")->fetch_assoc();

$total = count($all_rows);
$total_tersedia = $total_dipinjam_habis = 0;
foreach ($all_rows as $r) {
    $sisa = $r['jumlah'] - $r['jumlah_dipinjam'];
    if ($sisa <= 0) $total_dipinjam_habis++;
    else $total_tersedia++;
}

// Label filter aktif
$filter_aktif = [];
if ($filter_nama)      $filter_aktif[] = "Nama: <strong>" . htmlspecialchars($filter_nama) . "</strong>";
if ($filter_kategori)  $filter_aktif[] = "Kategori: <strong>" . htmlspecialchars($filter_kategori) . "</strong>";
if ($filter_kondisi)   $filter_aktif[] = "Kondisi: <strong>" . htmlspecialchars($filter_kondisi) . "</strong>";
if ($filter_status) {
    $sm = ['tersedia' => 'Tersedia', 'sebagian' => 'Sebagian Dipinjam', 'habis' => 'Habis Dipinjam'];
    $filter_aktif[] = "Status: <strong>" . ($sm[$filter_status] ?? $filter_status) . "</strong>";
}
if ($filter_prioritas) {
    $pm = ['sangat_tinggi' => 'Sangat Tinggi', 'tinggi' => 'Tinggi', 'perlu' => 'Perlu Pemeliharaan', 'normal' => 'Normal'];
    $filter_aktif[] = "Prioritas: <strong>" . ($pm[$filter_prioritas] ?? $filter_prioritas) . "</strong>";
}

$back_query = http_build_query([
    'nama' => $filter_nama,
    'kategori' => $filter_kategori,
    'kondisi' => $filter_kondisi,
    'status' => $filter_status,
    'prioritas' => $filter_prioritas
]);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Cetak Laporan Status dan Kondisi Aset - LPP RRI Padang</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #000;
            background: #fff;
            padding: 20px;
        }

        .header {
            display: flex;
            align-items: center;
            border-bottom: 3px solid #000;
            padding-bottom: 10px;
            margin-bottom: 6px;
        }

        .header img {
            width: 70px;
            height: 70px;
            object-fit: contain;
            margin-right: 16px;
        }

        .header-text h2 {
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .header-text p {
            font-size: 11px;
            margin-top: 2px;
            color: #333;
        }

        .sub-header {
            text-align: center;
            margin: 10px 0 4px;
        }

        .sub-header h3 {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .sub-header p {
            font-size: 11px;
            color: #555;
        }

        .filter-info {
            font-size: 11px;
            color: #444;
            margin: 6px 0 4px;
            text-align: center;
        }

        hr.divider {
            border: none;
            border-top: 1px solid #000;
            margin: 8px 0 14px;
        }

        .stats-wrapper {
            display: flex;
            gap: 10px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }

        .stat-box {
            flex: 1;
            min-width: 100px;
            border: 1px solid #ccc;
            border-radius: 6px;
            padding: 10px 12px;
            text-align: center;
        }

        .stat-box .stat-num {
            font-size: 22px;
            font-weight: bold;
            line-height: 1.2;
        }

        .stat-box .stat-label {
            font-size: 10px;
            color: #555;
            margin-top: 2px;
        }

        .stat-total {
            border-color: #2c3e50;
        }

        .stat-total .stat-num {
            color: #2c3e50;
        }

        .stat-baik {
            border-color: #28a745;
        }

        .stat-baik .stat-num {
            color: #28a745;
        }

        .stat-rr {
            border-color: #ffc107;
        }

        .stat-rr .stat-num {
            color: #d39e00;
        }

        .stat-rb {
            border-color: #dc3545;
        }

        .stat-rb .stat-num {
            color: #dc3545;
        }

        .stat-dipinjam {
            border-color: #fd7e14;
        }

        .stat-dipinjam .stat-num {
            color: #fd7e14;
        }

        .stat-tersedia {
            border-color: #17a2b8;
        }

        .stat-tersedia .stat-num {
            color: #17a2b8;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        thead tr {
            background-color: #2c3e50;
            color: #fff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        thead th {
            padding: 7px 6px;
            text-align: center;
            font-size: 11px;
            border: 1px solid #999;
        }

        tbody td {
            padding: 5px 6px;
            border: 1px solid #ccc;
            font-size: 11px;
            vertical-align: middle;
        }

        tbody tr:nth-child(even) {
            background-color: #f5f5f5;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .text-center {
            text-align: center;
        }

        .text-muted {
            color: #888;
        }

        .foto-aset {
            width: 42px;
            height: 42px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #ddd;
        }

        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
            white-space: nowrap;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .badge-baik {
            background: #d1e7dd;
            color: #0f5132;
            border: 1px solid #198754;
        }

        .badge-rusak-ringan {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffc107;
        }

        .badge-rusak-berat {
            background: #f8d7da;
            color: #842029;
            border: 1px solid #dc3545;
        }

        .badge-tersedia {
            background: #d1e7dd;
            color: #0f5132;
            border: 1px solid #198754;
        }

        .badge-dipinjam {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffc107;
        }

        .badge-info {
            background: #cff4fc;
            color: #055160;
            border: 1px solid #0dcaf0;
        }

        .footer-info {
            font-size: 11px;
            color: #555;
            margin-bottom: 30px;
        }

        .ttd-wrapper {
            display: flex;
            justify-content: flex-end;
            margin-top: 10px;
        }

        .ttd-box {
            text-align: center;
            width: 200px;
        }

        .ttd-box p {
            font-size: 11px;
            margin-bottom: 60px;
        }

        .ttd-box .nama {
            font-weight: bold;
            border-top: 1px solid #000;
            padding-top: 4px;
            font-size: 12px;
        }

        .print-btn-wrapper {
            text-align: center;
            margin-bottom: 20px;
        }

        .btn-print {
            background-color: #2c3e50;
            color: #fff;
            border: none;
            padding: 8px 24px;
            font-size: 13px;
            border-radius: 5px;
            cursor: pointer;
            margin-right: 8px;
        }

        .btn-print:hover {
            background-color: #1a252f;
        }

        .btn-back {
            background-color: #6c757d;
            color: #fff;
            border: none;
            padding: 8px 24px;
            font-size: 13px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
        }

        @media print {
            .print-btn-wrapper {
                display: none;
            }

            body {
                padding: 10px;
            }
        }
    </style>
</head>

<body>

    <div class="print-btn-wrapper">
        <button class="btn-print" onclick="window.print()">&#128438; Cetak / Simpan PDF</button>
        <a class="btn-back" href="laporan_status_dan_kondisi.php?<?= htmlspecialchars($back_query) ?>">&#8592; Kembali</a>
    </div>

    <div class="header">
        <img src="../assets/images/favicon.svg" alt="Logo" onerror="this.style.display='none'">
        <div class="header-text">
            <h2>LPP RRI Padang</h2>
            <p>Lembaga Penyiaran Publik Radio Republik Indonesia Padang</p>
            <p>Jl. Jend. Sudirman No. 12, Padang, Sumatera Barat</p>
        </div>
    </div>

    <div class="sub-header">
        <h3>Laporan Status dan Kondisi Aset</h3>
        <p>Dicetak pada: <?= date('d/m/Y H:i') ?> WIB</p>
    </div>

    <?php if (!empty($filter_aktif)): ?>
        <div class="filter-info">Filter: <?= implode(' &nbsp;|&nbsp; ', $filter_aktif) ?></div>
    <?php endif; ?>

    <hr class="divider">

    <table>
        <thead>
            <tr>
                <th style="width:28px">No</th>
                <th style="width:44px">Foto</th>
                <th style="width:60px">ID Aset</th>
                <th>Nama Aset</th>
                <th>Kategori</th>
                <th>Jumlah</th>
                <th>Kondisi</th>
                <th>Status</th>
                <th>Info Peminjaman</th>
                <th>Terakhir Dipelihara</th>
                <th>Prioritas Perawatan</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($all_rows)): ?>
                <tr>
                    <td colspan="11" class="text-center">Tidak ada data yang sesuai filter.</td>
                </tr>
                <?php else: $no = 1;
                foreach ($all_rows as $r):
                    $sisa = $r['jumlah'] - $r['jumlah_dipinjam']; ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td class="text-center">
                            <?php if ($r['foto']): ?>
                                <img src="../uploads/aset/<?= htmlspecialchars($r['foto']) ?>"
                                    alt="<?= htmlspecialchars($r['nama_aset']) ?>"
                                    class="foto-aset"
                                    onerror="this.outerHTML='<span class=\'text-muted\'>-</span>'">
                            <?php else: ?><span class="text-muted">-</span><?php endif; ?>
                        </td>
                        <td class="text-center"><strong>AST-<?= str_pad($r['id'], 3, '0', STR_PAD_LEFT) ?></strong></td>
                        <td><strong><?= htmlspecialchars($r['nama_aset']) ?></strong></td>
                        <td><?= htmlspecialchars($r['kategori']) ?></td>
                        <td class="text-center"><?= $r['jumlah'] ?></td>
                        <td class="text-center">
                            <span class="badge <?= getClassKondisi($r['kondisi']) ?>"><?= htmlspecialchars($r['kondisi']) ?></span>
                        </td>
                        <td class="text-center">
                            <span class="badge <?= getClassStatus($r['jumlah'], $r['jumlah_dipinjam']) ?>">
                                <?= getLabelStatus($r['jumlah'], $r['jumlah_dipinjam']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($r['jumlah_dipinjam'] > 0): ?>
                                <strong><?= htmlspecialchars($r['nama_peminjam'] ?? '-') ?></strong><br>
                                <span class="text-muted">Sejak <?= $r['tanggal_dipinjam'] ? date('d/m/Y', strtotime($r['tanggal_dipinjam'])) : '-' ?></span><br>
                                <span class="text-muted">Dipinjam: <?= $r['jumlah_dipinjam'] ?> | Sisa: <?= $sisa ?></span>
                            <?php else: ?><span class="text-muted">-</span><?php endif; ?>
                        </td>
                        <td>
                            <?php if ($r['terakhir_dipelihara']): ?>
                                <?= date('d/m/Y', strtotime($r['terakhir_dipelihara'])) ?><br>
                                <span class="text-muted">(<?= htmlspecialchars($r['jenis_pemeliharaan_terakhir']) ?>)</span>
                            <?php else: ?>
                                <span class="text-muted">Belum pernah</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <span class="badge <?= getClassPrioritas($r['kondisi'], $r['terakhir_dipelihara']) ?>">
                                <?= getLabelPrioritas($r['kondisi'], $r['terakhir_dipelihara']) ?>
                            </span>
                        </td>
                    </tr>
            <?php endforeach;
            endif; ?>
        </tbody>
    </table>

    <div class="footer-info">
        <p>Total Data: <strong><?= $total ?></strong> aset
            <?= !empty($filter_aktif) ? ' <em>(terfilter)</em>' : '' ?>
            &nbsp;|&nbsp; Kondisi Baik: <strong><?= (int)$stats['kondisi_baik'] ?></strong>
            &nbsp;|&nbsp; Rusak Ringan: <strong><?= (int)$stats['kondisi_rusak_ringan'] ?></strong>
            &nbsp;|&nbsp; Rusak Berat: <strong><?= (int)$stats['kondisi_rusak_berat'] ?></strong>
            &nbsp;|&nbsp; Tersedia: <strong><?= $total_tersedia ?></strong>
            &nbsp;|&nbsp; Habis Dipinjam: <strong><?= $total_dipinjam_habis ?></strong>
        </p>
    </div>

    <div class="ttd-wrapper">
        <div class="ttd-box">
            <p>
                Padang, <?= date('d/m/Y') ?><br>
                Mengetahui,<br>
                <?= ucfirst($_SESSION['role']); ?>
            </p>
            <br><br><br>
            <div class="nama">
                ( <?= $_SESSION['nama']; ?> )
            </div>
        </div>

</body>

</html>