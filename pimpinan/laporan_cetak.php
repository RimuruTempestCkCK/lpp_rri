<?php
require_once '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pimpinan') {
    redirect('../login.php');
}

$conn = getConnection();

$data = $conn->query("
  SELECT 
    p.id,
    u.nama AS nama_peminjam,
    a.nama_aset,
    p.jumlah,
    p.tanggal_pinjam,
    p.tanggal_kembali,
    p.status,
    p.keterangan
  FROM peminjaman_aset p
  JOIN users u ON p.user_id = u.id
  JOIN aset a ON p.aset_id = a.id
  ORDER BY p.created_at DESC
");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Peminjaman Aset</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #000;
        }

        h2,
        h4 {
            text-align: center;
            margin: 0;
        }

        h4 {
            margin-bottom: 20px;
            font-weight: normal;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        table th,
        table td {
            border: 1px solid #000;
            padding: 6px;
            text-align: center;
        }

        table th {
            background-color: #f0f0f0;
        }

        .footer {
            margin-top: 40px;
            width: 100%;
        }

        .ttd {
            width: 30%;
            float: right;
            text-align: center;
        }

        @media print {
            button {
                display: none;
            }
        }
    </style>
</head>

<body onload="window.print()">

    <h2>LAPORAN PEMINJAMAN & PENGEMBALIAN ASET</h2>
    <h4>LPP RRI Padang</h4>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Peminjam</th>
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
            <?php while ($r = $data->fetch_assoc()): ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><?= htmlspecialchars($r['nama_peminjam']); ?></td>
                    <td><?= htmlspecialchars($r['nama_aset']); ?></td>
                    <td><?= $r['jumlah']; ?></td>
                    <td><?= $r['tanggal_pinjam']; ?></td>
                    <td><?= $r['tanggal_kembali'] ?? '-'; ?></td>
                    <td><?= ucfirst(str_replace('_', ' ', $r['status'])); ?></td>
                    <td><?= htmlspecialchars($r['keterangan'] ?? '-'); ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <div class="footer">
        <div class="ttd">
            <p>Padang, <?= date('d-m-Y'); ?></p>
            <br><br><br>
            <p><strong>Admin</strong></p>
        </div>
    </div>

</body>

</html>