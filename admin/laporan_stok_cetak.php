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
    COUNT(DISTINCT p.id)  AS total_peminjaman,
    COUNT(DISTINCT pm.id) AS total_pemeliharaan,
    COALESCE((
      SELECT SUM(jumlah_pinjam) FROM peminjaman_aset
      WHERE aset_id = a.id AND status IN ('disetujui','menunggu_pengembalian')
    ), 0) AS jumlah_dipinjam
  FROM aset a
  LEFT JOIN peminjaman_aset p  ON a.id = p.aset_id
  LEFT JOIN pemeliharaan_aset pm ON a.id = pm.aset_id
  WHERE $where_sql
  GROUP BY a.id
  ORDER BY a.kategori, a.nama_aset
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

// Filter status ketersediaan di PHP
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

// Hitung statistik
$total = count($all_rows);
$total_tersedia = $total_dipinjam = $total_baik = $total_rusak = 0;
foreach ($all_rows as $r) {
    if ($r['jumlah_dipinjam'] > 0) $total_dipinjam++;
    else $total_tersedia++;
    if ($r['kondisi'] === 'Baik') $total_baik++;
    else $total_rusak++;
}

/* ================= HELPER ================= */
function getStatusKetersediaan($jumlah, $jumlah_dipinjam)
{
    $sisa = $jumlah - $jumlah_dipinjam;
    if ($sisa <= 0)              return ['label' => 'Habis Dipinjam',                          'class' => 'badge-habis'];
    elseif ($jumlah_dipinjam > 0) return ['label' => 'Sebagian Dipinjam', 'class' => 'badge-sebagian'];
    return ['label' => 'Tersedia', 'class' => 'badge-tersedia'];
}
function getBadgeKondisi($kondisi)
{
    switch ($kondisi) {
        case 'Baik':
            return ['label' => 'Baik',        'class' => 'badge-baik'];
        case 'Rusak Ringan':
            return ['label' => 'Rusak Ringan', 'class' => 'badge-rusak-ringan'];
        case 'Rusak Berat':
            return ['label' => 'Rusak Berat', 'class' => 'badge-rusak-berat'];
        default:
            return ['label' => htmlspecialchars($kondisi), 'class' => 'badge-info'];
    }
}

// Label filter aktif
$filter_aktif = [];
if ($filter_nama)     $filter_aktif[] = "Nama: <strong>" . htmlspecialchars($filter_nama) . "</strong>";
if ($filter_kategori) $filter_aktif[] = "Kategori: <strong>" . htmlspecialchars($filter_kategori) . "</strong>";
if ($filter_kondisi)  $filter_aktif[] = "Kondisi: <strong>" . htmlspecialchars($filter_kondisi) . "</strong>";
if ($filter_status) {
    $status_map = ['tersedia' => 'Tersedia', 'sebagian' => 'Sebagian Dipinjam', 'habis' => 'Habis Dipinjam'];
    $filter_aktif[] = "Status: <strong>" . ($status_map[$filter_status] ?? $filter_status) . "</strong>";
}

$back_query = http_build_query([
    'nama'     => $filter_nama,
    'kategori' => $filter_kategori,
    'kondisi'  => $filter_kondisi,
    'status'   => $filter_status,
]);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Cetak Laporan Stok Aset - LPP RRI Padang</title>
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

        .divider {
            border: none;
            border-top: 1px solid #000;
            margin: 8px 0 14px;
        }

        .summary {
            display: flex;
            gap: 10px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }

        .summary-box {
            flex: 1;
            min-width: 100px;
            border: 1px solid #ccc;
            border-radius: 6px;
            padding: 8px 12px;
            text-align: center;
        }

        .summary-box .num {
            font-size: 20px;
            font-weight: bold;
        }

        .summary-box .lbl {
            font-size: 10px;
            color: #555;
            margin-top: 2px;
        }

        .box-total {
            border-color: #2c3e50;
        }

        .box-total .num {
            color: #2c3e50;
        }

        .box-tersedia {
            border-color: #198754;
        }

        .box-tersedia .num {
            color: #198754;
        }

        .box-dipinjam {
            border-color: #e67e22;
        }

        .box-dipinjam .num {
            color: #e67e22;
        }

        .box-baik {
            border-color: #0d6efd;
        }

        .box-baik .num {
            color: #0d6efd;
        }

        .box-rusak {
            border-color: #dc3545;
        }

        .box-rusak .num {
            color: #dc3545;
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
            padding: 6px;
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

        .foto-aset {
            width: 45px;
            height: 45px;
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

        .badge-info {
            background: #cff4fc;
            color: #055160;
            border: 1px solid #0dcaf0;
        }

        .badge-tersedia {
            background: #d1e7dd;
            color: #0f5132;
            border: 1px solid #198754;
        }

        .badge-sebagian {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffc107;
        }

        .badge-habis {
            background: #f8d7da;
            color: #842029;
            border: 1px solid #dc3545;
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
        <a class="btn-back" href="laporan_stok.php?<?= htmlspecialchars($back_query) ?>">&#8592; Kembali</a>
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
        <h3>Laporan Stok Aset</h3>
        <p>Dicetak pada: <?= date('d/m/Y H:i') ?> WIB</p>
    </div>

    <?php if (!empty($filter_aktif)): ?>
        <div class="filter-info">Filter: <?= implode(' &nbsp;|&nbsp; ', $filter_aktif) ?></div>
    <?php endif; ?>

    <hr class="divider">

    <table>
        <thead>
            <tr>
                <th style="width:30px">No</th>
                <th style="width:55px">Foto</th>
                <th style="width:60px">ID Aset</th>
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
            <?php if (empty($all_rows)): ?>
                <tr>
                    <td colspan="11" class="text-center">Tidak ada data yang sesuai filter.</td>
                </tr>
            <?php else: ?>
                <?php $no = 1;
                foreach ($all_rows as $r):
                    $kondisi = getBadgeKondisi($r['kondisi']);
                    $status  = getStatusKetersediaan($r['jumlah'], $r['jumlah_dipinjam']); ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td class="text-center">
                            <?php if ($r['foto']): ?>
                                <img class="foto-aset" src="../uploads/aset/<?= htmlspecialchars($r['foto']) ?>"
                                    alt="<?= htmlspecialchars($r['nama_aset']) ?>">
                            <?php else: ?><span style="color:#aaa">-</span><?php endif; ?>
                        </td>
                        <td class="text-center"><strong>AST-<?= str_pad($r['id'], 3, '0', STR_PAD_LEFT) ?></strong></td>
                        <td><strong><?= htmlspecialchars($r['nama_aset']) ?></strong></td>
                        <td><?= htmlspecialchars($r['kategori']) ?></td>
                        <td class="text-center"><span class="badge <?= $kondisi['class'] ?>"><?= $kondisi['label'] ?></span></td>
                        <td class="text-center"><?= $r['jumlah'] ?></td>
                        <td class="text-center"><span class="badge <?= $status['class'] ?>"><?= $status['label'] ?></span></td>
                        <td class="text-center"><?= $r['total_peminjaman'] ?>x</td>
                        <td class="text-center"><?= $r['total_pemeliharaan'] ?>x</td>
                        <td class="text-center"><?= date('d/m/Y', strtotime($r['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer-info">
        <p>Total Aset: <strong><?= $total ?></strong> &nbsp;|&nbsp;
            Tersedia: <strong><?= $total_tersedia ?></strong> &nbsp;|&nbsp;
            Sedang Dipinjam: <strong><?= $total_dipinjam ?></strong> &nbsp;|&nbsp;
            Kondisi Baik: <strong><?= $total_baik ?></strong> &nbsp;|&nbsp;
            Kondisi Rusak: <strong><?= $total_rusak ?></strong>
            <?= !empty($filter_aktif) ? ' <em>(terfilter)</em>' : '' ?>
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