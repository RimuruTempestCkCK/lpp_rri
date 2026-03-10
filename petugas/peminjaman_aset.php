<?php
require_once '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'petugas') {
    redirect('../login.php');
}

$conn = getConnection();
$alert = null;
$alert_type = null;
$user_id = $_SESSION['user_id'];

/* ================= NAMA PETUGAS LOGIN ================= */
$user_row = $conn->query("SELECT nama FROM users WHERE id = $user_id LIMIT 1")->fetch_assoc();
$nama_petugas_login = addslashes($user_row['nama'] ?? 'Petugas');

/* ================= AJUKAN PEMINJAMAN ================= */
if (isset($_POST['pinjam_aset'])) {
    $aset_id       = (int)$_POST['aset_id'];
    $tanggal       = $_POST['tanggal_pinjam'];
    $keterangan    = $_POST['keterangan'];
    $jumlah_pinjam = max(1, (int)$_POST['jumlah_pinjam']);

    $stok_row = $conn->query("
        SELECT
            COALESCE(a.jumlah, 0) AS jumlah,
            COALESCE((
                SELECT SUM(p2.jumlah_pinjam)
                FROM peminjaman_aset p2
                WHERE p2.aset_id = a.id
                AND p2.status IN ('disetujui','menunggu_pengembalian')
            ), 0) AS sedang_dipinjam,
            COALESCE((
                SELECT SUM(pm2.jumlah_pemeliharaan)
                FROM pemeliharaan_aset pm2
                WHERE pm2.aset_id = a.id
                AND pm2.status = 'sedang_pemeliharaan'
            ), 0) AS sedang_pemeliharaan
        FROM aset a
        WHERE a.id = $aset_id AND a.kondisi = 'Baik'
    ")->fetch_assoc();

    if (!$stok_row) {
        $alert      = "Aset tidak ditemukan atau tidak dalam kondisi baik.";
        $alert_type = "danger";
    } else {
        $stok_tersedia = $stok_row['jumlah'] - $stok_row['sedang_dipinjam'] - $stok_row['sedang_pemeliharaan'];

        if ($stok_tersedia <= 0) {
            $alert      = "Stok aset ini sudah habis dipinjam. Tidak dapat mengajukan peminjaman.";
            $alert_type = "danger";
        } elseif ($jumlah_pinjam > $stok_tersedia) {
            $alert      = "Stok tidak mencukupi. Stok tersedia saat ini: $stok_tersedia unit.";
            $alert_type = "danger";
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO peminjaman_aset (user_id, aset_id, tanggal_pinjam, keterangan, jumlah_pinjam, status)
                 VALUES (?, ?, ?, ?, ?, 'menunggu')"
            );
            $stmt->bind_param("iissi", $user_id, $aset_id, $tanggal, $keterangan, $jumlah_pinjam);

            if ($stmt->execute()) {
                $alert      = "Permintaan peminjaman berhasil diajukan. Menunggu verifikasi admin.";
                $alert_type = "success";
            } else {
                $alert      = "Gagal mengajukan peminjaman.";
                $alert_type = "danger";
            }
            $stmt->close();
        }
    }
}

/* ================= AJUKAN PENGEMBALIAN ================= */
if (isset($_POST['ajukan_pengembalian'])) {
    $id                      = (int)$_POST['peminjaman_id'];
    $tanggal_kembali         = $_POST['tanggal_kembali'];
    $keterangan_pengembalian = $_POST['keterangan_pengembalian'];

    $row = $conn->query("SELECT * FROM peminjaman_aset WHERE id=$id AND user_id=$user_id AND status='disetujui'")->fetch_assoc();

    if ($row) {
        $keterangan_baru = $row['keterangan'] . ' | Keterangan Pengembalian: ' . $keterangan_pengembalian;

        $stmt = $conn->prepare(
            "UPDATE peminjaman_aset
             SET status='menunggu_pengembalian', tanggal_kembali=?, keterangan=?
             WHERE id=? AND user_id=?"
        );
        $stmt->bind_param("ssii", $tanggal_kembali, $keterangan_baru, $id, $user_id);

        if ($stmt->execute()) {
            $alert      = "Pengajuan pengembalian berhasil. Menunggu verifikasi admin.";
            $alert_type = "success";
        } else {
            $alert      = "Gagal mengajukan pengembalian.";
            $alert_type = "danger";
        }
    } else {
        $alert      = "Data peminjaman tidak ditemukan atau tidak valid.";
        $alert_type = "danger";
    }
}

/* ================= DATA ASET TERSEDIA ================= */
// FIX: stok_tersedia dihitung langsung di SQL, bukan hanya alias a.jumlah
$aset = $conn->query("
    SELECT
        a.id,
        a.nama_aset,
        a.kategori,
        a.kondisi,
        a.foto,
        a.created_at,
        a.jumlah AS total_unit,
        COALESCE((
            SELECT SUM(p.jumlah_pinjam)
            FROM peminjaman_aset p
            WHERE p.aset_id = a.id
            AND p.status IN ('disetujui','menunggu_pengembalian')
        ), 0) AS sedang_dipinjam,
        COALESCE((
            SELECT SUM(pm.jumlah_pemeliharaan)
            FROM pemeliharaan_aset pm
            WHERE pm.aset_id = a.id
            AND pm.status = 'sedang_pemeliharaan'
        ), 0) AS sedang_pemeliharaan,
        (
            a.jumlah
            - COALESCE((
                SELECT SUM(p2.jumlah_pinjam)
                FROM peminjaman_aset p2
                WHERE p2.aset_id = a.id
                AND p2.status IN ('disetujui','menunggu_pengembalian')
            ), 0)
            - COALESCE((
                SELECT SUM(pm2.jumlah_pemeliharaan)
                FROM pemeliharaan_aset pm2
                WHERE pm2.aset_id = a.id
                AND pm2.status = 'sedang_pemeliharaan'
            ), 0)
        ) AS stok_tersedia
    FROM aset a
    WHERE a.kondisi = 'Baik'
    ORDER BY a.nama_aset ASC
");

/* ================= RIWAYAT PEMINJAMAN USER ================= */
$peminjaman = $conn->query("
    SELECT p.*, a.nama_aset, a.kategori, a.foto
    FROM peminjaman_aset p
    JOIN aset a ON p.aset_id = a.id
    WHERE p.user_id = $user_id
    ORDER BY p.created_at DESC
");

function pisahKeterangan($keterangan)
{
    if (empty($keterangan)) {
        return ['peminjaman' => '-', 'pengembalian' => '-'];
    }
    $separator = ' | Keterangan Pengembalian: ';
    if (strpos($keterangan, $separator) !== false) {
        $parts = explode($separator, $keterangan, 2);
        return [
            'peminjaman'   => trim($parts[0]) !== '' ? trim($parts[0]) : '-',
            'pengembalian' => trim($parts[1]) !== '' ? trim($parts[1]) : '-'
        ];
    }
    return [
        'peminjaman'   => trim($keterangan) !== '' ? trim($keterangan) : '-',
        'pengembalian' => '-'
    ];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="shortcut icon" href="../assets/images/favicon.svg" type="image/x-icon" />
    <title>Peminjaman Aset - LPP RRI Padang</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css" />
    <link rel="stylesheet" href="../assets/css/lineicons.css" />
    <link rel="stylesheet" href="../assets/css/materialdesignicons.min.css" />
    <link rel="stylesheet" href="../assets/css/fullcalendar.css" />
    <link rel="stylesheet" href="../assets/css/main.css" />
    <style>
        .badge-jumlah {
            display: inline-block;
            background: #e0e7ff;
            color: #4f46e5;
            font-size: 12px;
            font-weight: 700;
            padding: 2px 10px;
            border-radius: 20px;
            min-width: 32px;
            text-align: center;
        }

        .badge-stok-ok {
            display: inline-block;
            background: #dcfce7;
            color: #16a34a;
            font-size: 12px;
            font-weight: 700;
            padding: 2px 10px;
            border-radius: 20px;
            min-width: 32px;
            text-align: center;
        }

        .badge-stok-habis {
            display: inline-block;
            background: #fee2e2;
            color: #dc2626;
            font-size: 12px;
            font-weight: 700;
            padding: 2px 10px;
            border-radius: 20px;
            min-width: 32px;
            text-align: center;
        }

        .foto-placeholder {
            width: 50px;
            height: 40px;
            background: #f0f0f0;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            font-size: 11px;
        }
    </style>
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

                <!-- Title -->
                <div class="title-wrapper pt-30 mb-30">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h2>Peminjaman Aset</h2>
                        </div>
                    </div>
                </div>

                <div class="row">

                    <!-- Alert -->
                    <?php if ($alert): ?>
                        <div class="col-lg-12 mb-20" id="autoAlert">
                            <div class="alert-box <?= $alert_type ?>-alert">
                                <div class="alert">
                                    <p class="text-medium mb-0"><?= htmlspecialchars($alert) ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- ================= TABEL ASET TERSEDIA ================= -->
                    <div class="col-lg-12">
                        <div class="card-style mb-30">
                            <h6 class="mb-10">Aset Tersedia untuk Dipinjam</h6>
                            <div class="table-wrapper table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>ID Aset</th>
                                            <th>Foto</th>
                                            <th>Nama Aset</th>
                                            <th>Kategori</th>
                                            <th>Kondisi</th>
                                            <th>Sedang Dipinjam</th>
                                            <th>Stok Tersedia</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $no = 1;
                                        if ($aset && $aset->num_rows > 0):
                                            while ($a = $aset->fetch_assoc()):
                                                if ($a['kondisi'] === 'Baik')             $kc = 'success-btn';
                                                elseif ($a['kondisi'] === 'Rusak Ringan') $kc = 'warning-btn';
                                                else                                      $kc = 'danger-btn';

                                                // FIX: pastikan nilai stok tidak negatif
                                                $stok = max(0, (int)$a['stok_tersedia']);
                                        ?>
                                                <tr>
                                                    <td><?= $no++ ?></td>
                                                    <td><strong>AST-<?= str_pad($a['id'], 3, '0', STR_PAD_LEFT) ?></strong></td>
                                                    <td>
                                                        <?php if (!empty($a['foto'])): ?>
                                                            <img src="/farhan-new/uploads/aset/<?= htmlspecialchars($a['foto']) ?>"
                                                                width="50" height="40"
                                                                style="border-radius:6px; object-fit:cover;"
                                                                alt="Foto Aset"
                                                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                            <div class="foto-placeholder" style="display:none;">
                                                                <i class="lni lni-image"></i>
                                                            </div>
                                                        <?php else: ?>
                                                            <div class="foto-placeholder">
                                                                <i class="lni lni-image"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= htmlspecialchars($a['nama_aset']) ?></td>
                                                    <td><?= htmlspecialchars($a['kategori']) ?></td>
                                                    <td>
                                                        <span class="status-btn <?= $kc ?>">
                                                            <?= htmlspecialchars($a['kondisi']) ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge-jumlah"><?= (int)$a['sedang_dipinjam'] ?> unit</span>
                                                    </td>
                                                    <td>
                                                        <?php if ($stok > 0): ?>
                                                            <span class="badge-stok-ok"><?= $stok ?> unit</span>
                                                        <?php else: ?>
                                                            <span class="badge-stok-habis">Habis</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="action">
                                                            <?php if ($stok > 0): ?>
                                                                <button type="button"
                                                                    class="text-primary"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#pinjam<?= $a['id'] ?>"
                                                                    title="Ajukan Peminjaman">
                                                                    <i class="lni lni-hand"></i>
                                                                </button>
                                                            <?php else: ?>
                                                                <span class="text-muted" title="Stok habis">
                                                                    <i class="lni lni-lock"></i>
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php
                                            endwhile;
                                        else:
                                            ?>
                                            <tr>
                                                <td colspan="9" class="text-center text-secondary">Tidak ada aset yang tersedia saat ini</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- ================= RIWAYAT PEMINJAMAN ================= -->
                    <div class="col-lg-12">
                        <div class="card-style mb-30">
                            <h6 class="mb-10">Riwayat Peminjaman Saya</h6>
                            <div class="table-wrapper table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>ID Aset</th>
                                            <th>Nama Aset</th>
                                            <th>Jml Pinjam</th>
                                            <th>Tanggal Pinjam</th>
                                            <th>Tanggal Kembali</th>
                                            <th>Status</th>
                                            <th>Ket. Peminjaman</th>
                                            <th>Ket. Pengembalian</th>
                                            <th>Kartu</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $no = 1;
                                        if ($peminjaman && $peminjaman->num_rows > 0):
                                            while ($p = $peminjaman->fetch_assoc()):
                                                switch ($p['status']) {
                                                    case 'menunggu':
                                                        $sc = 'warning-btn';
                                                        break;
                                                    case 'disetujui':
                                                        $sc = 'success-btn';
                                                        break;
                                                    case 'ditolak':
                                                        $sc = 'danger-btn';
                                                        break;
                                                    case 'menunggu_pengembalian':
                                                        $sc = 'info-btn';
                                                        break;
                                                    case 'dikembalikan':
                                                        $sc = 'info-btn';
                                                        break;
                                                    default:
                                                        $sc = 'warning-btn';
                                                }
                                                $status_label = [
                                                    'menunggu'               => 'Menunggu',
                                                    'disetujui'              => 'Disetujui',
                                                    'ditolak'                => 'Ditolak',
                                                    'menunggu_pengembalian'  => 'Menunggu Pengembalian',
                                                    'dikembalikan'           => 'Dikembalikan',
                                                ];
                                                $ket         = pisahKeterangan($p['keterangan'] ?? '');
                                                $label       = $status_label[$p['status']] ?? ucfirst($p['status']);
                                                $tgl_pinjam  = date('d-m-Y', strtotime($p['tanggal_pinjam']));
                                                $tgl_kembali = $p['tanggal_kembali'] ? date('d-m-Y', strtotime($p['tanggal_kembali'])) : '-';
                                                $kartu_id    = 'KP-' . str_pad($p['id'], 4, '0', STR_PAD_LEFT);
                                                $nama_petugas = $nama_petugas_login;
                                                $nama_aset   = addslashes($p['nama_aset']);
                                        ?>
                                                <tr>
                                                    <td><?= $no++ ?></td>
                                                    <td><strong>AST-<?= str_pad($p['aset_id'], 3, '0', STR_PAD_LEFT) ?></strong></td>
                                                    <td>
                                                        <strong><?= htmlspecialchars($p['nama_aset']) ?></strong><br>
                                                        <small class="text-muted"><?= htmlspecialchars($p['kategori']) ?></small>
                                                    </td>
                                                    <td>
                                                        <span class="badge-jumlah"><?= (int)($p['jumlah_pinjam'] ?? 1) ?> unit</span>
                                                    </td>
                                                    <td><?= date('d/m/Y', strtotime($p['tanggal_pinjam'])) ?></td>
                                                    <td><?= $p['tanggal_kembali'] ? date('d/m/Y', strtotime($p['tanggal_kembali'])) : '-' ?></td>
                                                    <td>
                                                        <span class="status-btn <?= $sc ?>"><?= $label ?></span>
                                                    </td>
                                                    <td><?= htmlspecialchars($ket['peminjaman']) ?></td>
                                                    <td><?= htmlspecialchars($ket['pengembalian']) ?></td>
                                                    <td>
                                                        <div class="action">
                                                            <button type="button"
                                                                class="text-success"
                                                                onclick="cetakKartu({
                                                                    id: '<?= $kartu_id ?>',
                                                                    nama: '<?= $nama_petugas ?>',
                                                                    barang: '<?= $nama_aset ?>',
                                                                    jumlah: '<?= (int)($p['jumlah_pinjam'] ?? 1) ?>',
                                                                    tgl_pinjam: '<?= $tgl_pinjam ?>',
                                                                    tgl_kembali: '<?= $tgl_kembali ?>',
                                                                    status: '<?= $label ?>'
                                                                })"
                                                                title="Cetak Kartu Peminjaman">
                                                                <i class="lni lni-printer"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <?php if ($p['status'] === 'disetujui'): ?>
                                                            <button type="button"
                                                                class="main-btn primary-btn btn-hover btn-sm"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#kembalikan<?= $p['id'] ?>">
                                                                <i class="lni lni-arrow-left"></i> Kembalikan
                                                            </button>
                                                        <?php else: ?>
                                                            -
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php
                                            endwhile;
                                        else:
                                            ?>
                                            <tr>
                                                <td colspan="11" class="text-center text-secondary">Belum ada riwayat peminjaman</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- ================= MODAL PINJAM ================= -->
                    <?php
                    if ($aset && $aset->num_rows > 0):
                        $aset->data_seek(0);
                        while ($a = $aset->fetch_assoc()):
                            $stok = max(0, (int)$a['stok_tersedia']);
                            if ($stok <= 0) continue; // jangan buat modal jika stok habis
                    ?>
                            <div class="modal fade" id="pinjam<?= $a['id'] ?>">
                                <div class="modal-dialog">
                                    <form method="post" class="modal-content">
                                        <input type="hidden" name="aset_id" value="<?= $a['id'] ?>">

                                        <div class="modal-header">
                                            <h5 class="modal-title">
                                                Ajukan Peminjaman —
                                                <span style="color:#4f46e5">AST-<?= str_pad($a['id'], 3, '0', STR_PAD_LEFT) ?></span>
                                            </h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>

                                        <div class="modal-body">
                                            <div class="input-style-1">
                                                <label>Nama Aset</label>
                                                <input type="text" value="<?= htmlspecialchars($a['nama_aset']) ?>" disabled
                                                    style="background:#f5f5f5; font-weight:600; color:#555;">
                                            </div>

                                            <div class="row">
                                                <div class="col-6">
                                                    <div class="input-style-1">
                                                        <label>Total Unit</label>
                                                        <input type="text" value="<?= (int)$a['total_unit'] ?> unit" disabled
                                                            style="background:#f5f5f5; color:#4f46e5; font-weight:700;">
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="input-style-1">
                                                        <label>Stok Tersedia</label>
                                                        <input type="text" value="<?= $stok ?> unit" disabled
                                                            style="background:#f5f5f5; color:#16a34a; font-weight:700;">
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="input-style-1">
                                                <label>Jumlah yang Ingin Dipinjam <span class="text-danger">*</span></label>
                                                <input type="number"
                                                    name="jumlah_pinjam"
                                                    min="1"
                                                    max="<?= $stok ?>"
                                                    value="1"
                                                    required
                                                    oninput="validateJumlah(this, <?= $stok ?>)">
                                                <small class="text-secondary">Maksimal <?= $stok ?> unit</small>
                                            </div>

                                            <div class="input-style-1">
                                                <label>Tanggal Pinjam <span class="text-danger">*</span></label>
                                                <input type="date" name="tanggal_pinjam" required min="<?= date('Y-m-d') ?>">
                                            </div>

                                            <div class="input-style-1">
                                                <label>Keterangan / Keperluan</label>
                                                <textarea name="keterangan" rows="3" placeholder="Tulis keperluan peminjaman..."></textarea>
                                            </div>

                                            <div class="alert-box warning-alert mt-3">
                                                <div class="alert">
                                                    <p class="text-sm mb-0">
                                                        <i class="lni lni-information"></i>
                                                        Peminjaman memerlukan verifikasi admin terlebih dahulu.
                                                    </p>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="modal-footer">
                                            <button type="button" class="main-btn danger-btn btn-hover" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="pinjam_aset" class="main-btn primary-btn btn-hover">
                                                <i class="lni lni-hand"></i> Ajukan Peminjaman
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                    <?php
                        endwhile;
                    endif;
                    ?>

                    <!-- ================= MODAL KEMBALIKAN ================= -->
                    <?php
                    if ($peminjaman && $peminjaman->num_rows > 0):
                        $peminjaman->data_seek(0);
                        while ($p = $peminjaman->fetch_assoc()):
                            if ($p['status'] !== 'disetujui') continue;
                            $ket = pisahKeterangan($p['keterangan'] ?? '');
                            $tgl_pinjam   = new DateTime($p['tanggal_pinjam']);
                            $tgl_sekarang = new DateTime();
                            $lama         = $tgl_pinjam->diff($tgl_sekarang)->days;
                    ?>
                            <div class="modal fade" id="kembalikan<?= $p['id'] ?>">
                                <div class="modal-dialog">
                                    <form method="post" class="modal-content">
                                        <input type="hidden" name="peminjaman_id" value="<?= $p['id'] ?>">

                                        <div class="modal-header">
                                            <h5 class="modal-title">Ajukan Pengembalian Aset</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>

                                        <div class="modal-body">
                                            <?php if ($p['foto']): ?>
                                                <div class="text-center mb-3">
                                                    <img src="/farhan-new/uploads/aset/<?= htmlspecialchars($p['foto']) ?>" width="150" class="rounded">
                                                </div>
                                            <?php endif; ?>

                                            <p><strong>ID Aset:</strong> AST-<?= str_pad($p['aset_id'], 3, '0', STR_PAD_LEFT) ?></p>
                                            <p><strong>Nama Aset:</strong> <?= htmlspecialchars($p['nama_aset']) ?></p>
                                            <p><strong>Kategori:</strong> <?= htmlspecialchars($p['kategori']) ?></p>
                                            <p><strong>Jumlah Dipinjam:</strong> <?= (int)$p['jumlah_pinjam'] ?> unit</p>
                                            <p><strong>Tanggal Pinjam:</strong> <?= date('d/m/Y', strtotime($p['tanggal_pinjam'])) ?></p>
                                            <p><strong>Lama Peminjaman:</strong> <?= $lama ?> hari</p>

                                            <?php if ($ket['peminjaman'] !== '-'): ?>
                                                <p><strong>Keterangan Peminjaman:</strong><br>
                                                    <?= htmlspecialchars($ket['peminjaman']) ?></p>
                                            <?php endif; ?>

                                            <div class="input-style-1">
                                                <label>Tanggal Pengembalian <span style="color:red">*</span></label>
                                                <input type="date" name="tanggal_kembali" required value="<?= date('Y-m-d') ?>">
                                            </div>

                                            <div class="input-style-1">
                                                <label>Keterangan Pengembalian (Opsional)</label>
                                                <textarea name="keterangan_pengembalian" rows="3"
                                                    placeholder="Kondisi aset, catatan pengembalian, dll..."></textarea>
                                            </div>

                                            <div class="alert-box warning-alert mt-3">
                                                <div class="alert">
                                                    <p class="text-sm mb-0">
                                                        <i class="lni lni-information"></i>
                                                        Pengembalian memerlukan verifikasi admin. Pastikan aset dikembalikan dalam kondisi baik.
                                                    </p>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="modal-footer">
                                            <button type="button" class="main-btn danger-btn btn-hover" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="ajukan_pengembalian" class="main-btn primary-btn btn-hover">
                                                <i class="lni lni-checkmark-circle"></i> Ajukan Pengembalian
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                    <?php
                        endwhile;
                    endif;
                    ?>

                </div><!-- /row -->
            </div>
        </section>
    </main>

    <script>
        // Auto hide alert
        const alertBox = document.getElementById('autoAlert');
        if (alertBox) {
            setTimeout(() => {
                alertBox.style.transition = 'opacity 0.5s ease';
                alertBox.style.opacity = '0';
                setTimeout(() => alertBox.remove(), 500);
            }, 4000);
        }

        // Validasi jumlah agar tidak melebihi stok tersedia
        function validateJumlah(input, maxStok) {
            let val = parseInt(input.value);
            if (isNaN(val) || val < 1) input.value = 1;
            if (val > maxStok) {
                input.value = maxStok;
                alert('Jumlah melebihi stok tersedia (' + maxStok + ' unit)!');
            }
        }

        // Cetak kartu peminjaman
        function cetakKartu(data) {
            const win = window.open('', '_blank', 'width=420,height=400');
            win.document.write(`<!DOCTYPE html>
<html><head>
<meta charset="UTF-8">
<title>Kartu Peminjaman</title>
<style>
  body { font-family: 'Courier New', monospace; padding: 30px; font-size: 14px; }
  h2 { text-align: center; letter-spacing: 2px; margin-bottom: 20px; text-decoration: underline; }
  table { width: 100%; border-collapse: collapse; }
  td { padding: 4px 8px; vertical-align: top; }
  td:first-child { width: 160px; white-space: nowrap; }
  @media print { button { display: none; } }
</style>
</head><body>
<h2>KARTU PEMINJAMAN</h2>
<table>
  <tr><td>ID Peminjaman</td><td>: ${data.id}</td></tr>
  <tr><td>Nama Petugas</td><td>: ${data.nama}</td></tr>
  <tr><td>Barang</td><td>: ${data.barang}</td></tr>
  <tr><td>Jumlah Pinjam</td><td>: ${data.jumlah} unit</td></tr>
  <tr><td>Tanggal Pinjam</td><td>: ${data.tgl_pinjam}</td></tr>
  <tr><td>Tanggal Kembali</td><td>: ${data.tgl_kembali}</td></tr>
  <tr><td>Status</td><td>: ${data.status}</td></tr>
</table>
<br>
<div style="text-align:center">
  <button onclick="window.print()" style="padding:6px 20px;cursor:pointer;">🖨️ Cetak</button>
</div>
</body></html>`);
            win.document.close();
        }
    </script>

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