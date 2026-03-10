<?php
require_once '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    redirect('../login.php');
}

$conn = getConnection();
$alert = null;
$alert_type = null;

/* ================= SETUJUI PEMINJAMAN ================= */
if (isset($_POST['setujui'])) {
    $id = (int)$_POST['id'];

    $stmt_cek = $conn->prepare("SELECT aset_id, jumlah_pinjam FROM peminjaman_aset WHERE id=? AND status='menunggu'");
    $stmt_cek->bind_param("i", $id);
    $stmt_cek->execute();
    $row = $stmt_cek->get_result()->fetch_assoc();
    $stmt_cek->close();

    if ($row) {
        $aset_id       = $row['aset_id'];
        $jumlah_pinjam = (int)$row['jumlah_pinjam'];

        // Ambil total unit asli (TIDAK pernah diubah)
        $stok_row = $conn->query("SELECT jumlah FROM aset WHERE id=$aset_id")->fetch_assoc();

        // Hitung yang sedang dipinjam aktif
        $dipinjam_row = $conn->query("
            SELECT COALESCE(SUM(jumlah_pinjam), 0) AS total
            FROM peminjaman_aset
            WHERE aset_id = $aset_id
              AND status IN ('disetujui', 'menunggu_pengembalian')
        ")->fetch_assoc();

        $stok_tersedia = (int)$stok_row['jumlah'] - (int)$dipinjam_row['total'];

        if ($jumlah_pinjam > $stok_tersedia) {
            $alert      = "Gagal menyetujui: stok tidak mencukupi. Stok tersedia: $stok_tersedia unit.";
            $alert_type = "danger";
        } else {
            // Hanya update status — JANGAN ubah kolom jumlah di tabel aset
            $stmt = $conn->prepare("UPDATE peminjaman_aset SET status='disetujui' WHERE id=?");
            $stmt->bind_param("i", $id);

            if ($stmt->execute()) {
                $alert      = "Peminjaman berhasil disetujui.";
                $alert_type = "success";
            } else {
                $alert      = "Gagal menyetujui peminjaman.";
                $alert_type = "danger";
            }
            $stmt->close();
        }
    } else {
        $alert      = "Data peminjaman tidak ditemukan.";
        $alert_type = "danger";
    }
}

/* ================= TOLAK PEMINJAMAN ================= */
if (isset($_POST['tolak'])) {
    $id     = (int)$_POST['id'];
    $alasan = $_POST['alasan_tolak'];

    $stmt = $conn->prepare("UPDATE peminjaman_aset SET status='ditolak', keterangan=? WHERE id=?");
    $stmt->bind_param("si", $alasan, $id);

    if ($stmt->execute()) {
        $alert      = "Peminjaman berhasil ditolak.";
        $alert_type = "warning";
    } else {
        $alert      = "Gagal menolak peminjaman.";
        $alert_type = "danger";
    }
    $stmt->close();
}

/* ================= KONFIRMASI PENGEMBALIAN ================= */
if (isset($_POST['konfirmasi_pengembalian'])) {
    $id = (int)$_POST['id'];

    $stmt_cek = $conn->prepare("SELECT aset_id, jumlah_pinjam FROM peminjaman_aset WHERE id=? AND status='menunggu_pengembalian'");
    $stmt_cek->bind_param("i", $id);
    $stmt_cek->execute();
    $row = $stmt_cek->get_result()->fetch_assoc();
    $stmt_cek->close();

    if ($row) {
        // Hanya update status — JANGAN tambah kolom jumlah di tabel aset
        $stmt = $conn->prepare("UPDATE peminjaman_aset SET status='dikembalikan' WHERE id=?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            $alert      = "Pengembalian aset berhasil dikonfirmasi. Stok otomatis bertambah.";
            $alert_type = "success";
        } else {
            $alert      = "Gagal mengkonfirmasi pengembalian.";
            $alert_type = "danger";
        }
        $stmt->close();
    } else {
        $alert      = "Data peminjaman tidak ditemukan.";
        $alert_type = "danger";
    }
}

/* ================= TOLAK PENGEMBALIAN ================= */
if (isset($_POST['tolak_pengembalian'])) {
    $id     = (int)$_POST['id'];
    $alasan = $_POST['alasan_tolak_pengembalian'];

    $peminjaman        = $conn->query("SELECT keterangan FROM peminjaman_aset WHERE id=$id")->fetch_assoc();
    $keterangan_update = $peminjaman['keterangan'] . " | Pengembalian ditolak: " . $alasan;

    // Status kembali ke disetujui, tanggal_kembali di-NULL kan
    $stmt = $conn->prepare("UPDATE peminjaman_aset SET status='disetujui', tanggal_kembali=NULL, keterangan=? WHERE id=?");
    $stmt->bind_param("si", $keterangan_update, $id);

    if ($stmt->execute()) {
        $alert      = "Pengembalian ditolak. Status dikembalikan ke peminjaman aktif.";
        $alert_type = "warning";
    } else {
        $alert      = "Gagal menolak pengembalian.";
        $alert_type = "danger";
    }
    $stmt->close();
}

/* ================= DATA PEMINJAMAN ================= */
$menunggu = $conn->query("
    SELECT p.*, a.nama_aset, a.kategori, u.nama as nama_peminjam, u.email
    FROM peminjaman_aset p
    JOIN aset a ON p.aset_id = a.id
    JOIN users u ON p.user_id = u.id
    WHERE p.status = 'menunggu'
    ORDER BY p.created_at DESC
");

$disetujui = $conn->query("
    SELECT p.*, a.nama_aset, a.kategori, u.nama as nama_peminjam, u.email
    FROM peminjaman_aset p
    JOIN aset a ON p.aset_id = a.id
    JOIN users u ON p.user_id = u.id
    WHERE p.status = 'disetujui'
    ORDER BY p.tanggal_pinjam DESC
");

$menunggu_pengembalian = $conn->query("
    SELECT p.*, a.nama_aset, a.kategori, u.nama as nama_peminjam, u.email
    FROM peminjaman_aset p
    JOIN aset a ON p.aset_id = a.id
    JOIN users u ON p.user_id = u.id
    WHERE p.status = 'menunggu_pengembalian'
    ORDER BY p.tanggal_kembali DESC
");

$riwayat = $conn->query("
    SELECT p.*, a.nama_aset, a.kategori, u.nama as nama_peminjam, u.email
    FROM peminjaman_aset p
    JOIN aset a ON p.aset_id = a.id
    JOIN users u ON p.user_id = u.id
    WHERE p.status IN ('ditolak', 'dikembalikan')
    ORDER BY p.created_at DESC
    LIMIT 50
");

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
    <title>LPP RRI Padang</title>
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

            <div class="title-wrapper pt-30 mb-30">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h2>Verifikasi Peminjaman Aset</h2>
                    </div>
                </div>
            </div>

            <div class="row">

                <?php if ($alert): ?>
                    <div class="col-lg-12 mb-20" id="autoAlert">
                        <div class="alert-box <?= $alert_type ?>-alert">
                            <div class="alert">
                                <p class="text-medium mb-0"><?= htmlspecialchars($alert) ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- ================= MENUNGGU VERIFIKASI PEMINJAMAN ================= -->
                <div class="col-lg-12">
                    <div class="card-style mb-30">
                        <div class="d-flex justify-content-between align-items-center mb-10">
                            <h6 class="mb-0">Menunggu Verifikasi Peminjaman</h6>
                            <span class="status-btn warning-btn"><?= $menunggu->num_rows ?> Pengajuan</span>
                        </div>
                        <div class="table-wrapper table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Peminjam</th>
                                        <th>Aset</th>
                                        <th>Jml Pinjam</th>
                                        <th>Tanggal Pinjam</th>
                                        <th>Keterangan</th>
                                        <th>Tanggal Pengajuan</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $no = 1;
                                    if ($menunggu->num_rows > 0):
                                        while ($m = $menunggu->fetch_assoc()):
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($m['nama_peminjam']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($m['email']) ?></small>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($m['nama_aset']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($m['kategori']) ?></small>
                                        </td>
                                        <td><span class="status-btn info-btn"><?= $m['jumlah_pinjam'] ?> unit</span></td>
                                        <td><?= date('d/m/Y', strtotime($m['tanggal_pinjam'])) ?></td>
                                        <td><?= $m['keterangan'] ? htmlspecialchars($m['keterangan']) : '-' ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></td>
                                        <td>
                                            <div class="action">
                                                <button type="button" class="text-success"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#setujui<?= $m['id'] ?>"
                                                    title="Setujui">
                                                    <i class="lni lni-checkmark"></i>
                                                </button>
                                                <button type="button" class="text-danger"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#tolak<?= $m['id'] ?>"
                                                    title="Tolak">
                                                    <i class="lni lni-close"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php
                                        endwhile;
                                    else: ?>
                                    <tr><td colspan="8" class="text-center">Tidak ada peminjaman yang menunggu verifikasi</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- ================= MENUNGGU VERIFIKASI PENGEMBALIAN ================= -->
                <div class="col-lg-12">
                    <div class="card-style mb-30">
                        <div class="d-flex justify-content-between align-items-center mb-10">
                            <h6 class="mb-0">Menunggu Verifikasi Pengembalian</h6>
                            <span class="status-btn warning-btn"><?= $menunggu_pengembalian->num_rows ?> Pengajuan</span>
                        </div>
                        <div class="table-wrapper table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Peminjam</th>
                                        <th>Aset</th>
                                        <th>Jml Pinjam</th>
                                        <th>Tanggal Pinjam</th>
                                        <th>Tanggal Pengajuan Kembali</th>
                                        <th>Ket. Peminjaman</th>
                                        <th>Ket. Pengembalian</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $no = 1;
                                    if ($menunggu_pengembalian->num_rows > 0):
                                        while ($mp = $menunggu_pengembalian->fetch_assoc()):
                                            $ket_mp = pisahKeterangan($mp['keterangan'] ?? '');
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($mp['nama_peminjam']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($mp['email']) ?></small>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($mp['nama_aset']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($mp['kategori']) ?></small>
                                        </td>
                                        <td><span class="status-btn info-btn"><?= $mp['jumlah_pinjam'] ?> unit</span></td>
                                        <td><?= date('d/m/Y', strtotime($mp['tanggal_pinjam'])) ?></td>
                                        <td><?= date('d/m/Y', strtotime($mp['tanggal_kembali'])) ?></td>
                                        <td><?= htmlspecialchars($ket_mp['peminjaman']) ?></td>
                                        <td><?= htmlspecialchars($ket_mp['pengembalian']) ?></td>
                                        <td>
                                            <div class="action">
                                                <button type="button" class="text-success"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#konfirmasiPengembalian<?= $mp['id'] ?>"
                                                    title="Konfirmasi">
                                                    <i class="lni lni-checkmark"></i>
                                                </button>
                                                <button type="button" class="text-danger"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#tolakPengembalian<?= $mp['id'] ?>"
                                                    title="Tolak">
                                                    <i class="lni lni-close"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php
                                        endwhile;
                                    else: ?>
                                    <tr><td colspan="9" class="text-center">Tidak ada pengembalian yang menunggu verifikasi</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- ================= SEDANG DIPINJAM ================= -->
                <div class="col-lg-12">
                    <div class="card-style mb-30">
                        <div class="d-flex justify-content-between align-items-center mb-10">
                            <h6 class="mb-0">Sedang Dipinjam</h6>
                            <span class="status-btn success-btn"><?= $disetujui->num_rows ?> Peminjaman Aktif</span>
                        </div>
                        <div class="table-wrapper table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Peminjam</th>
                                        <th>Aset</th>
                                        <th>Jml Pinjam</th>
                                        <th>Tanggal Pinjam</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $no = 1;
                                    if ($disetujui->num_rows > 0):
                                        while ($d = $disetujui->fetch_assoc()):
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($d['nama_peminjam']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($d['email']) ?></small>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($d['nama_aset']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($d['kategori']) ?></small>
                                        </td>
                                        <td><span class="status-btn info-btn"><?= $d['jumlah_pinjam'] ?> unit</span></td>
                                        <td><?= date('d/m/Y', strtotime($d['tanggal_pinjam'])) ?></td>
                                        <td><?= $d['keterangan'] ? htmlspecialchars($d['keterangan']) : '-' ?></td>
                                    </tr>
                                    <?php
                                        endwhile;
                                    else: ?>
                                    <tr><td colspan="6" class="text-center">Tidak ada peminjaman aktif</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- ================= RIWAYAT ================= -->
                <div class="col-lg-12">
                    <div class="card-style mb-30">
                        <h6 class="mb-10">Riwayat Peminjaman</h6>
                        <div class="table-wrapper table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Peminjam</th>
                                        <th>Aset</th>
                                        <th>Jml Pinjam</th>
                                        <th>Tanggal Pinjam</th>
                                        <th>Tanggal Kembali</th>
                                        <th>Status</th>
                                        <th>Ket. Peminjaman</th>
                                        <th>Ket. Pengembalian</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $no = 1;
                                    if ($riwayat->num_rows > 0):
                                        while ($r = $riwayat->fetch_assoc()):
                                            $status_class = $r['status'] == 'dikembalikan' ? 'info-btn' : 'danger-btn';
                                            $ket = pisahKeterangan($r['keterangan'] ?? '');
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($r['nama_peminjam']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($r['email']) ?></small>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($r['nama_aset']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($r['kategori']) ?></small>
                                        </td>
                                        <td><span class="status-btn info-btn"><?= $r['jumlah_pinjam'] ?> unit</span></td>
                                        <td><?= date('d/m/Y', strtotime($r['tanggal_pinjam'])) ?></td>
                                        <td><?= $r['tanggal_kembali'] ? date('d/m/Y', strtotime($r['tanggal_kembali'])) : '-' ?></td>
                                        <td><span class="status-btn <?= $status_class ?>"><?= ucfirst($r['status']) ?></span></td>
                                        <td><?= htmlspecialchars($ket['peminjaman']) ?></td>
                                        <td><?= htmlspecialchars($ket['pengembalian']) ?></td>
                                    </tr>
                                    <?php
                                        endwhile;
                                    else: ?>
                                    <tr><td colspan="9" class="text-center">Belum ada riwayat</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- ================= MODAL SETUJUI ================= -->
                <?php $menunggu->data_seek(0); while ($m = $menunggu->fetch_assoc()): ?>
                <div class="modal fade" id="setujui<?= $m['id'] ?>">
                    <div class="modal-dialog">
                        <form method="post" class="modal-content">
                            <input type="hidden" name="id" value="<?= $m['id'] ?>">
                            <div class="modal-header">
                                <h5 class="modal-title">Setujui Peminjaman</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <p><strong>Peminjam:</strong> <?= htmlspecialchars($m['nama_peminjam']) ?></p>
                                <p><strong>Aset:</strong> <?= htmlspecialchars($m['nama_aset']) ?></p>
                                <p><strong>Jumlah Pinjam:</strong> <span class="status-btn info-btn"><?= $m['jumlah_pinjam'] ?> unit</span></p>
                                <p><strong>Tanggal Pinjam:</strong> <?= date('d/m/Y', strtotime($m['tanggal_pinjam'])) ?></p>
                                <div class="alert-box success-alert">
                                    <div class="alert">
                                        <p class="text-sm mb-0">
                                            <i class="lni lni-information"></i>
                                            Menyetujui peminjaman ini. Stok tersedia akan otomatis berkurang.
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="submit" name="setujui" class="main-btn success-btn btn-hover">
                                    <i class="lni lni-checkmark"></i> Setujui
                                </button>
                                <button type="button" class="main-btn danger-btn btn-hover" data-bs-dismiss="modal">Batal</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>

                <!-- ================= MODAL TOLAK PEMINJAMAN ================= -->
                <?php $menunggu->data_seek(0); while ($m = $menunggu->fetch_assoc()): ?>
                <div class="modal fade" id="tolak<?= $m['id'] ?>">
                    <div class="modal-dialog">
                        <form method="post" class="modal-content">
                            <input type="hidden" name="id" value="<?= $m['id'] ?>">
                            <div class="modal-header">
                                <h5 class="modal-title">Tolak Peminjaman</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <p><strong>Peminjam:</strong> <?= htmlspecialchars($m['nama_peminjam']) ?></p>
                                <p><strong>Aset:</strong> <?= htmlspecialchars($m['nama_aset']) ?></p>
                                <p><strong>Jumlah Pinjam:</strong> <span class="status-btn info-btn"><?= $m['jumlah_pinjam'] ?> unit</span></p>
                                <div class="input-style-1">
                                    <label>Alasan Penolakan</label>
                                    <textarea name="alasan_tolak" rows="3" required placeholder="Tuliskan alasan penolakan..."></textarea>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="submit" name="tolak" class="main-btn danger-btn btn-hover">
                                    <i class="lni lni-close"></i> Tolak
                                </button>
                                <button type="button" class="main-btn warning-btn btn-hover" data-bs-dismiss="modal">Batal</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>

                <!-- ================= MODAL KONFIRMASI PENGEMBALIAN ================= -->
                <?php $menunggu_pengembalian->data_seek(0); while ($mp = $menunggu_pengembalian->fetch_assoc()): ?>
                <div class="modal fade" id="konfirmasiPengembalian<?= $mp['id'] ?>">
                    <div class="modal-dialog">
                        <form method="post" class="modal-content">
                            <input type="hidden" name="id" value="<?= $mp['id'] ?>">
                            <div class="modal-header">
                                <h5 class="modal-title">Konfirmasi Pengembalian</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <p><strong>Peminjam:</strong> <?= htmlspecialchars($mp['nama_peminjam']) ?></p>
                                <p><strong>Aset:</strong> <?= htmlspecialchars($mp['nama_aset']) ?></p>
                                <p><strong>Jumlah Dikembalikan:</strong> <span class="status-btn info-btn"><?= $mp['jumlah_pinjam'] ?> unit</span></p>
                                <p><strong>Tanggal Pinjam:</strong> <?= date('d/m/Y', strtotime($mp['tanggal_pinjam'])) ?></p>
                                <p><strong>Tanggal Kembali:</strong> <?= date('d/m/Y', strtotime($mp['tanggal_kembali'])) ?></p>
                                <div class="alert-box success-alert">
                                    <div class="alert">
                                        <p class="text-sm mb-0">
                                            <i class="lni lni-information"></i>
                                            Mengkonfirmasi pengembalian. Stok tersedia akan otomatis bertambah.
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="submit" name="konfirmasi_pengembalian" class="main-btn success-btn btn-hover">
                                    <i class="lni lni-checkmark-circle"></i> Konfirmasi Pengembalian
                                </button>
                                <button type="button" class="main-btn danger-btn btn-hover" data-bs-dismiss="modal">Batal</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>

                <!-- ================= MODAL TOLAK PENGEMBALIAN ================= -->
                <?php $menunggu_pengembalian->data_seek(0); while ($mp = $menunggu_pengembalian->fetch_assoc()): ?>
                <div class="modal fade" id="tolakPengembalian<?= $mp['id'] ?>">
                    <div class="modal-dialog">
                        <form method="post" class="modal-content">
                            <input type="hidden" name="id" value="<?= $mp['id'] ?>">
                            <div class="modal-header">
                                <h5 class="modal-title">Tolak Pengembalian</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <p><strong>Peminjam:</strong> <?= htmlspecialchars($mp['nama_peminjam']) ?></p>
                                <p><strong>Aset:</strong> <?= htmlspecialchars($mp['nama_aset']) ?></p>
                                <p><strong>Jumlah Pinjam:</strong> <span class="status-btn info-btn"><?= $mp['jumlah_pinjam'] ?> unit</span></p>
                                <div class="input-style-1">
                                    <label>Alasan Penolakan</label>
                                    <textarea name="alasan_tolak_pengembalian" rows="3" required
                                        placeholder="Contoh: Aset rusak, tidak lengkap, dll..."></textarea>
                                </div>
                                <div class="alert-box warning-alert mt-3">
                                    <div class="alert">
                                        <p class="text-sm mb-0">
                                            <i class="lni lni-warning"></i>
                                            Pengembalian akan ditolak dan status kembali ke 'Sedang Dipinjam'.
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="submit" name="tolak_pengembalian" class="main-btn danger-btn btn-hover">
                                    <i class="lni lni-close"></i> Tolak Pengembalian
                                </button>
                                <button type="button" class="main-btn warning-btn btn-hover" data-bs-dismiss="modal">Batal</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>

            </div>
        </div>
    </section>
</main>

<script>
    const alertBox = document.getElementById('autoAlert');
    if (alertBox) {
        setTimeout(() => {
            alertBox.style.transition = 'opacity 0.5s ease';
            alertBox.style.opacity = '0';
            setTimeout(() => alertBox.remove(), 500);
        }, 3000);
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