<?php
require_once '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'petugas') {
    redirect('../login.php');
}

$conn = getConnection();
$alert = null;
$alert_type = null;
$user_id = $_SESSION['user_id'];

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

/* ================= DATA PEMINJAMAN AKTIF USER ================= */
$peminjaman_aktif = $conn->query("
    SELECT p.*, a.nama_aset, a.kategori, a.foto
    FROM peminjaman_aset p
    JOIN aset a ON p.aset_id = a.id
    WHERE p.user_id = $user_id AND p.status = 'disetujui'
    ORDER BY p.tanggal_pinjam DESC
");

/* ================= MENUNGGU VERIFIKASI PENGEMBALIAN ================= */
$menunggu_verifikasi = $conn->query("
    SELECT p.*, a.nama_aset, a.kategori, a.foto
    FROM peminjaman_aset p
    JOIN aset a ON p.aset_id = a.id
    WHERE p.user_id = $user_id AND p.status = 'menunggu_pengembalian'
    ORDER BY p.tanggal_kembali DESC
");

/* ================= RIWAYAT PENGEMBALIAN USER ================= */
$riwayat_pengembalian = $conn->query("
    SELECT p.*, a.nama_aset, a.kategori
    FROM peminjaman_aset p
    JOIN aset a ON p.aset_id = a.id
    WHERE p.user_id = $user_id AND p.status = 'dikembalikan'
    ORDER BY p.tanggal_kembali DESC
    LIMIT 20
");

/* Helper pisah keterangan */
function pisahKeterangan($keterangan) {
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
    <title>LPP RRI Padang</title>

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
                            <h2>Pengembalian Aset</h2>
                        </div>
                    </div>
                </div>

                <div class="row">

                    <!-- Alerts -->
                    <?php if ($alert): ?>
                        <div class="col-lg-12 col-md-12 col-sm-12 mb-20" id="autoAlert">
                            <div class="alert-box <?= $alert_type; ?>-alert">
                                <div class="alert">
                                    <p class="text-medium mb-0">
                                        <?= htmlspecialchars($alert); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- ================= PEMINJAMAN AKTIF ================= -->
                    <div class="col-lg-12 col-md-12 col-sm-12">
                        <div class="card-style mb-30">
                            <div class="d-flex justify-content-between align-items-center mb-10">
                                <h6 class="mb-0">Aset yang Sedang Dipinjam</h6>
                                <span class="status-btn success-btn">
                                    <?= $peminjaman_aktif->num_rows; ?> Peminjaman Aktif
                                </span>
                            </div>

                            <div class="table-wrapper table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>ID Aset</th>
                                            <th>Foto</th>
                                            <th>Nama Aset</th>
                                            <th>Kategori</th>
                                            <th>Jml Pinjam</th>
                                            <th>Tanggal Pinjam</th>
                                            <th>Lama Pinjam</th>
                                            <th>Keterangan</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $no = 1;
                                        if ($peminjaman_aktif->num_rows > 0):
                                            while ($pa = $peminjaman_aktif->fetch_assoc()):
                                                $tgl_pinjam   = new DateTime($pa['tanggal_pinjam']);
                                                $tgl_sekarang = new DateTime();
                                                $lama         = $tgl_pinjam->diff($tgl_sekarang)->days;
                                                $ket          = pisahKeterangan($pa['keterangan'] ?? '');
                                        ?>
                                            <tr>
                                                <td><?= $no++; ?></td>
                                                <td><span class="status-btn info-btn">AST-<?= str_pad($pa['aset_id'], 3, '0', STR_PAD_LEFT); ?></span></td>
                                                <td>
                                                    <?php if ($pa['foto']): ?>
                                                        <img src="../uploads/aset/<?= $pa['foto']; ?>" width="50">
                                                    <?php else: ?>
                                                        -
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= htmlspecialchars($pa['nama_aset']); ?></td>
                                                <td><?= htmlspecialchars($pa['kategori']); ?></td>
                                                <td>
                                                    <span class="status-btn info-btn">
                                                        <?= $pa['jumlah_pinjam']; ?> unit
                                                    </span>
                                                </td>
                                                <td><?= date('d/m/Y', strtotime($pa['tanggal_pinjam'])); ?></td>
                                                <td>
                                                    <?php if ($lama == 0): ?>
                                                        <span class="status-btn success-btn">Hari ini</span>
                                                    <?php elseif ($lama <= 7): ?>
                                                        <span class="status-btn info-btn"><?= $lama; ?> hari</span>
                                                    <?php elseif ($lama <= 14): ?>
                                                        <span class="status-btn warning-btn"><?= $lama; ?> hari</span>
                                                    <?php else: ?>
                                                        <span class="status-btn danger-btn"><?= $lama; ?> hari</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= htmlspecialchars($ket['peminjaman']); ?></td>
                                                <td>
                                                    <div class="action">
                                                        <button type="button"
                                                            class="text-primary"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#kembalikan<?= $pa['id']; ?>"
                                                            title="Ajukan Pengembalian">
                                                            <i class="lni lni-checkmark-circle"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php
                                            endwhile;
                                        else:
                                        ?>
                                            <tr>
                                                <td colspan="10" class="text-center">Tidak ada aset yang sedang dipinjam</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- ================= MENUNGGU VERIFIKASI PENGEMBALIAN ================= -->
                    <div class="col-lg-12 col-md-12 col-sm-12">
                        <div class="card-style mb-30">
                            <div class="d-flex justify-content-between align-items-center mb-10">
                                <h6 class="mb-0">Menunggu Verifikasi Pengembalian</h6>
                                <span class="status-btn warning-btn">
                                    <?= $menunggu_verifikasi->num_rows; ?> Menunggu
                                </span>
                            </div>

                            <div class="table-wrapper table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>ID Aset</th>
                                            <th>Foto</th>
                                            <th>Nama Aset</th>
                                            <th>Kategori</th>
                                            <th>Jml Pinjam</th>
                                            <th>Tanggal Pinjam</th>
                                            <th>Tanggal Pengajuan Kembali</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $no = 1;
                                        if ($menunggu_verifikasi->num_rows > 0):
                                            while ($mv = $menunggu_verifikasi->fetch_assoc()):
                                        ?>
                                            <tr>
                                                <td><?= $no++; ?></td>
                                                <td><span class="status-btn info-btn">AST-<?= str_pad($mv['aset_id'], 3, '0', STR_PAD_LEFT); ?></span></td>
                                                <td>
                                                    <?php if ($mv['foto']): ?>
                                                        <img src="../uploads/aset/<?= $mv['foto']; ?>" width="50">
                                                    <?php else: ?>
                                                        -
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= htmlspecialchars($mv['nama_aset']); ?></td>
                                                <td><?= htmlspecialchars($mv['kategori']); ?></td>
                                                <td>
                                                    <span class="status-btn info-btn">
                                                        <?= $mv['jumlah_pinjam']; ?> unit
                                                    </span>
                                                </td>
                                                <td><?= date('d/m/Y', strtotime($mv['tanggal_pinjam'])); ?></td>
                                                <td><?= date('d/m/Y', strtotime($mv['tanggal_kembali'])); ?></td>
                                                <td>
                                                    <span class="status-btn warning-btn">
                                                        <i class="lni lni-hourglass"></i> Menunggu Verifikasi
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php
                                            endwhile;
                                        else:
                                        ?>
                                            <tr>
                                                <td colspan="9" class="text-center">Tidak ada pengembalian yang menunggu verifikasi</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- ================= RIWAYAT PENGEMBALIAN ================= -->
                    <div class="col-lg-12 col-md-12 col-sm-12">
                        <div class="card-style mb-30">
                            <h6 class="mb-10">Riwayat Pengembalian</h6>

                            <div class="table-wrapper table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>ID Aset</th>
                                            <th>Nama Aset</th>
                                            <th>Kategori</th>
                                            <th>Jml Pinjam</th>
                                            <th>Tanggal Pinjam</th>
                                            <th>Tanggal Kembali</th>
                                            <th>Lama Pinjam</th>
                                            <th>Ket. Peminjaman</th>
                                            <th>Ket. Pengembalian</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $no = 1;
                                        if ($riwayat_pengembalian->num_rows > 0):
                                            while ($rp = $riwayat_pengembalian->fetch_assoc()):
                                                $tgl_pinjam  = new DateTime($rp['tanggal_pinjam']);
                                                $tgl_kembali = new DateTime($rp['tanggal_kembali']);
                                                $lama        = $tgl_pinjam->diff($tgl_kembali)->days;
                                                $ket         = pisahKeterangan($rp['keterangan'] ?? '');
                                        ?>
                                            <tr>
                                                <td><?= $no++; ?></td>
                                                <td><span class="status-btn info-btn">AST-<?= str_pad($rp['aset_id'], 3, '0', STR_PAD_LEFT); ?></span></td>
                                                <td><?= htmlspecialchars($rp['nama_aset']); ?></td>
                                                <td><?= htmlspecialchars($rp['kategori']); ?></td>
                                                <td>
                                                    <span class="status-btn info-btn">
                                                        <?= $rp['jumlah_pinjam']; ?> unit
                                                    </span>
                                                </td>
                                                <td><?= date('d/m/Y', strtotime($rp['tanggal_pinjam'])); ?></td>
                                                <td><?= date('d/m/Y', strtotime($rp['tanggal_kembali'])); ?></td>
                                                <td><?= $lama; ?> hari</td>
                                                <td><?= htmlspecialchars($ket['peminjaman']); ?></td>
                                                <td><?= htmlspecialchars($ket['pengembalian']); ?></td>
                                            </tr>
                                        <?php
                                            endwhile;
                                        else:
                                        ?>
                                            <tr>
                                                <td colspan="10" class="text-center">Belum ada riwayat pengembalian</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- ================= MODAL KEMBALIKAN ================= -->
                    <?php
                    $peminjaman_aktif->data_seek(0);
                    while ($pa = $peminjaman_aktif->fetch_assoc()):
                        $tgl_pinjam   = new DateTime($pa['tanggal_pinjam']);
                        $tgl_sekarang = new DateTime();
                        $lama         = $tgl_pinjam->diff($tgl_sekarang)->days;
                        $ket          = pisahKeterangan($pa['keterangan'] ?? '');
                    ?>
                        <div class="modal fade" id="kembalikan<?= $pa['id']; ?>">
                            <div class="modal-dialog">
                                <form method="post" class="modal-content">
                                    <input type="hidden" name="peminjaman_id" value="<?= $pa['id']; ?>">

                                    <div class="modal-header">
                                        <h5 class="modal-title">Ajukan Pengembalian Aset</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>

                                    <div class="modal-body">
                                        <?php if ($pa['foto']): ?>
                                            <div class="text-center mb-3">
                                                <img src="../uploads/aset/<?= $pa['foto']; ?>" width="150" class="rounded">
                                            </div>
                                        <?php endif; ?>

                                        <p><strong>ID Aset:</strong> AST-<?= str_pad($pa['aset_id'], 3, '0', STR_PAD_LEFT); ?></p>
                                        <p><strong>Nama Aset:</strong> <?= htmlspecialchars($pa['nama_aset']); ?></p>
                                        <p><strong>Kategori:</strong> <?= htmlspecialchars($pa['kategori']); ?></p>
                                        <p><strong>Jumlah Dipinjam:</strong> <?= $pa['jumlah_pinjam']; ?> unit</p>
                                        <p><strong>Tanggal Pinjam:</strong> <?= date('d/m/Y', strtotime($pa['tanggal_pinjam'])); ?></p>
                                        <p><strong>Lama Peminjaman:</strong> <?= $lama; ?> hari</p>

                                        <?php if ($ket['peminjaman'] !== '-'): ?>
                                            <p><strong>Keterangan Peminjaman:</strong><br>
                                            <?= htmlspecialchars($ket['peminjaman']); ?></p>
                                        <?php endif; ?>

                                        <div class="input-style-1">
                                            <label>Tanggal Pengembalian <span style="color:red">*</span></label>
                                            <input type="date" name="tanggal_kembali" required value="<?= date('Y-m-d'); ?>">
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