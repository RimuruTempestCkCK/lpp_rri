<?php
require_once '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'petugas') {
    redirect('../login.php');
}

$conn    = getConnection();
$user_id = $_SESSION['user_id'];

/* ================= NAMA PETUGAS LOGIN ================= */
$user_row           = $conn->query("SELECT nama FROM users WHERE id = $user_id LIMIT 1")->fetch_assoc();
$nama_petugas_login = $user_row['nama'] ?? 'Petugas';

/* ================= FILTER ================= */
$filter_status     = isset($_GET['status'])     ? trim($_GET['status'])     : '';
$filter_aset       = isset($_GET['aset'])       ? trim($_GET['aset'])       : '';
$filter_tgl_dari   = isset($_GET['tgl_dari'])   ? trim($_GET['tgl_dari'])   : '';
$filter_tgl_sampai = isset($_GET['tgl_sampai']) ? trim($_GET['tgl_sampai']) : '';

$where  = array("p.user_id = ?");
$params = array($user_id);
$types  = 'i';

if ($filter_status !== '') {
    $where[]  = "p.status = ?";
    $params[] = $filter_status;
    $types   .= 's';
}
if ($filter_aset !== '') {
    $where[]  = "a.nama_aset LIKE ?";
    $params[] = '%' . $filter_aset . '%';
    $types   .= 's';
}
if ($filter_tgl_dari !== '') {
    $where[]  = "p.tanggal_pinjam >= ?";
    $params[] = $filter_tgl_dari;
    $types   .= 's';
}
if ($filter_tgl_sampai !== '') {
    $where[]  = "p.tanggal_pinjam <= ?";
    $params[] = $filter_tgl_sampai;
    $types   .= 's';
}

$where_sql = implode(' AND ', $where);
$sql = "
    SELECT
        p.id,
        a.id AS aset_id,
        a.nama_aset,
        a.kategori,
        p.jumlah_pinjam,
        p.tanggal_pinjam,
        p.tanggal_kembali,
        p.status,
        p.keterangan,
        p.created_at
    FROM peminjaman_aset p
    JOIN aset a ON p.aset_id = a.id
    WHERE $where_sql
    ORDER BY p.created_at DESC
";

$rows = array();
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
while ($r = $result->fetch_assoc()) $rows[] = $r;
$stmt->close();

/* ================= HELPER ================= */
function pisahKeterangan($keterangan) {
    if (empty($keterangan)) return array('peminjaman' => '-', 'pengembalian' => '-');
    $separator = ' | Keterangan Pengembalian: ';
    if (strpos($keterangan, $separator) !== false) {
        $parts = explode($separator, $keterangan, 2);
        return array(
            'peminjaman'   => trim($parts[0]) !== '' ? trim($parts[0]) : '-',
            'pengembalian' => trim($parts[1]) !== '' ? trim($parts[1]) : '-'
        );
    }
    return array('peminjaman' => trim($keterangan) !== '' ? trim($keterangan) : '-', 'pengembalian' => '-');
}

function labelStatus($status) {
    $map = array(
        'menunggu'              => 'Menunggu',
        'disetujui'             => 'Disetujui',
        'ditolak'               => 'Ditolak',
        'menunggu_pengembalian' => 'Menunggu Pengembalian',
        'dikembalikan'          => 'Dikembalikan',
    );
    return isset($map[$status]) ? $map[$status] : ucfirst(str_replace('_', ' ', $status));
}

$filter_aktif = array();
if ($filter_aset)       $filter_aktif[] = "Aset: <strong>" . htmlspecialchars($filter_aset) . "</strong>";
if ($filter_status)     $filter_aktif[] = "Status: <strong>" . labelStatus($filter_status) . "</strong>";
if ($filter_tgl_dari)   $filter_aktif[] = "Dari: <strong>" . date('d/m/Y', strtotime($filter_tgl_dari)) . "</strong>";
if ($filter_tgl_sampai) $filter_aktif[] = "Sampai: <strong>" . date('d/m/Y', strtotime($filter_tgl_sampai)) . "</strong>";

// Hitung ringkasan — PERBAIKAN: ganti arrow function fn() => dengan function() {}
$total_semua    = count($rows);
$total_aktif    = count(array_filter($rows, function($r) { return $r['status'] === 'disetujui'; }));
$total_kembali  = count(array_filter($rows, function($r) { return $r['status'] === 'dikembalikan'; }));
$total_menunggu = count(array_filter($rows, function($r) { return in_array($r['status'], array('menunggu', 'menunggu_pengembalian')); }));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Cetak Laporan Peminjaman - <?= htmlspecialchars($nama_petugas_login) ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 12px; color: #000; background: #fff; padding: 20px; }
        .header { display: flex; align-items: center; border-bottom: 3px solid #000; padding-bottom: 10px; margin-bottom: 6px; }
        .header img { width: 70px; height: 70px; object-fit: contain; margin-right: 16px; }
        .header-text h2 { font-size: 16px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; }
        .header-text p { font-size: 11px; margin-top: 2px; color: #333; }
        .sub-header { text-align: center; margin: 10px 0 4px; }
        .sub-header h3 { font-size: 14px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; }
        .sub-header p { font-size: 11px; color: #555; }
        .info-petugas { text-align: center; margin: 6px 0 4px; font-size: 12px; }
        .info-petugas strong { color: #1d4ed8; }
        .filter-info { font-size: 11px; color: #444; margin: 4px 0 4px; text-align: center; }
        .divider { border: none; border-top: 1px solid #000; margin: 8px 0 14px; }
        .ringkasan { display: flex; gap: 10px; margin-bottom: 14px; justify-content: center; }
        .ring-box { border: 1px solid #ccc; border-radius: 6px; padding: 8px 16px; text-align: center; min-width: 100px; }
        .ring-box .angka { font-size: 22px; font-weight: bold; }
        .ring-box .keterangan { font-size: 10px; color: #555; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        thead tr { background-color: #2c3e50; color: #fff; }
        thead th { padding: 7px 6px; text-align: center; font-size: 11px; border: 1px solid #999; }
        tbody td { padding: 6px; border: 1px solid #ccc; font-size: 11px; vertical-align: top; }
        tbody tr:nth-child(even) { background-color: #f5f5f5; }
        .text-center { text-align: center; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 10px; font-weight: bold; white-space: nowrap; }
        .badge-menunggu              { background: #fff3cd; color: #856404; border: 1px solid #ffc107; }
        .badge-disetujui             { background: #d1e7dd; color: #0f5132; border: 1px solid #198754; }
        .badge-ditolak               { background: #f8d7da; color: #842029; border: 1px solid #dc3545; }
        .badge-menunggu_pengembalian { background: #cff4fc; color: #055160; border: 1px solid #0dcaf0; }
        .badge-dikembalikan          { background: #d0f0e8; color: #0a5940; border: 1px solid #20c997; }
        .footer-info { font-size: 11px; color: #555; margin-bottom: 30px; }
        .ttd-wrapper { display: flex; justify-content: flex-end; margin-top: 10px; }
        .ttd-box { text-align: center; width: 200px; }
        .ttd-box p { font-size: 11px; margin-bottom: 60px; }
        .ttd-box .nama { font-weight: bold; border-top: 1px solid #000; padding-top: 4px; font-size: 12px; }
        .print-btn-wrapper { text-align: center; margin-bottom: 20px; }
        .btn-print { background-color: #2c3e50; color: #fff; border: none; padding: 8px 24px; font-size: 13px; border-radius: 5px; cursor: pointer; margin-right: 8px; }
        .btn-print:hover { background-color: #1a252f; }
        .btn-back { background-color: #6c757d; color: #fff; border: none; padding: 8px 24px; font-size: 13px; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; }
        @media print {
            .print-btn-wrapper { display: none; }
            body { padding: 10px; }
            thead tr { background-color: #2c3e50 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .badge { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .ring-box { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>

    <div class="print-btn-wrapper">
        <button class="btn-print" onclick="window.print()">&#128438; Cetak / Simpan PDF</button>
        <a class="btn-back" href="laporan_peminjaman_aset.php">&#8592; Kembali</a>
    </div>

    <!-- Kop Surat -->
    <div class="header">
        <img src="../assets/images/favicon.svg" alt="Logo" onerror="this.style.display='none'">
        <div class="header-text">
            <h2>LPP RRI Padang</h2>
            <p>Lembaga Penyiaran Publik Radio Republik Indonesia Padang</p>
            <p>Jl. Jend. Sudirman No. 12, Padang, Sumatera Barat</p>
        </div>
    </div>

    <div class="sub-header">
        <h3>Laporan Peminjaman Aset</h3>
        <p>Dicetak pada: <?= date('d/m/Y H:i') ?> WIB</p>
    </div>

    <div class="info-petugas">
        Nama Petugas: <strong><?= htmlspecialchars($nama_petugas_login) ?></strong>
    </div>

    <?php if (!empty($filter_aktif)): ?>
    <div class="filter-info">
        Filter: <?= implode(' &nbsp;|&nbsp; ', $filter_aktif) ?>
    </div>
    <?php endif; ?>

    <hr class="divider">

    <table>
        <thead>
            <tr>
                <th style="width:30px">No</th>
                <th>ID Aset</th>
                <th>Nama Aset</th>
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
                    <td colspan="10" class="text-center">Tidak ada data yang sesuai filter.</td>
                </tr>
            <?php else: ?>
                <?php $no = 1; foreach ($rows as $r):
                    $ket = pisahKeterangan($r['keterangan'] ?? ''); ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td class="text-center"><strong>AST-<?= str_pad($r['aset_id'], 3, '0', STR_PAD_LEFT) ?></strong></td>
                    <td><?= htmlspecialchars($r['nama_aset']) ?></td>
                    <td><?= htmlspecialchars($r['kategori']) ?></td>
                    <td class="text-center"><?= (int)$r['jumlah_pinjam'] ?> unit</td>
                    <td class="text-center"><?= date('d/m/Y', strtotime($r['tanggal_pinjam'])) ?></td>
                    <td class="text-center"><?= $r['tanggal_kembali'] ? date('d/m/Y', strtotime($r['tanggal_kembali'])) : '-' ?></td>
                    <td class="text-center">
                        <span class="badge badge-<?= htmlspecialchars($r['status']) ?>">
                            <?= labelStatus($r['status']) ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($ket['peminjaman']) ?></td>
                    <td><?= htmlspecialchars($ket['pengembalian']) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer-info">
        <p>Total Data: <strong><?= count($rows) ?></strong> peminjaman<?= !empty($filter_aktif) ? ' (terfilter)' : '' ?></p>
    </div>

    <div class="ttd-wrapper">
        <div class="ttd-box">
            <p>
                Padang, <?= date('d/m/Y') ?><br>
                Petugas,
            </p>
            <br><br><br>
            <div class="nama">( <?= htmlspecialchars($nama_petugas_login) ?> )</div>
        </div>
    </div>

</body>
</html>