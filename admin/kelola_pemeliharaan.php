<?php
require_once '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    redirect('../login.php');
}

$conn = getConnection();
$alert = null;
$alert_type = null;

/* ================= TAMBAH PEMELIHARAAN ================= */
if (isset($_POST['tambah_pemeliharaan'])) {
    $aset_id         = (int)$_POST['aset_id'];
    $tanggal         = $_POST['tanggal'];
    $jenis           = $_POST['jenis'];
    $kondisi_sebelum = $_POST['kondisi_sebelum'];
    $tindakan        = $_POST['tindakan'];
    $keterangan      = $_POST['keterangan'];
    $jumlah_rusak    = max(0, (int)$_POST['jumlah_rusak']);
    // kondisi_sesudah = NULL, diisi saat selesai

    $aset_row = $conn->query("SELECT jumlah, nama_aset FROM aset WHERE id=$aset_id")->fetch_assoc();

    if (!$aset_row) {
        $alert      = "Aset tidak ditemukan.";
        $alert_type = "danger";
    } elseif ($jumlah_rusak > 0 && $jumlah_rusak > $aset_row['jumlah']) {
        $alert      = "Jumlah melebihi stok aset yang tersedia ({$aset_row['jumlah']} unit).";
        $alert_type = "danger";
    } else {
        // FIX: kondisi_sesudah tidak diisi (NULL) — diisi nanti saat selesai
        $stmt = $conn->prepare(
            "INSERT INTO pemeliharaan_aset
             (aset_id, tanggal, jenis, kondisi_sebelum, tindakan, keterangan, jumlah_pemeliharaan, kondisi_sesudah, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, NULL, 'sedang_pemeliharaan')"
        );
        // var_dump($jumlah_rusak);die();
        if ($stmt->bind_param(
            "isssssi",
            $aset_id,
            $tanggal,
            $jenis,
            $kondisi_sebelum,
            $tindakan,
            $keterangan,
            $jumlah_rusak
        ) && $stmt->execute()) {

            if ($jumlah_rusak > 0) {
                $conn->query("UPDATE aset SET jumlah = jumlah - $jumlah_rusak WHERE id = $aset_id");
                $alert = "Pemeliharaan berhasil ditambahkan. Stok aset dikurangi $jumlah_rusak unit. Status: Sedang Pemeliharaan.";
            } else {
                $alert = "Pemeliharaan berhasil ditambahkan. Status: Sedang Pemeliharaan.";
            }
            $alert_type = "success";
        } else {
            $alert      = "Gagal menyimpan data pemeliharaan.";
            $alert_type = "danger";
        }
    }
}

/* ================= SELESAIKAN PEMELIHARAAN ================= */
if (isset($_POST['selesai_pemeliharaan'])) {
    $id              = (int)$_POST['id'];
    $kondisi_sesudah = $_POST['kondisi_sesudah'];

    $row = $conn->query("SELECT aset_id, jumlah_pemeliharaan, status FROM pemeliharaan_aset WHERE id=$id")->fetch_assoc();

    if (!$row || $row['status'] !== 'sedang_pemeliharaan') {
        $alert      = "Data tidak valid atau sudah selesai.";
        $alert_type = "danger";
    } else {
        $stmt = $conn->prepare("UPDATE pemeliharaan_aset SET status='selesai', kondisi_sesudah=? WHERE id=?");
        $stmt->bind_param("si", $kondisi_sesudah, $id);

        if ($stmt->execute()) {
            $jumlah = (int)$row['jumlah_pemeliharaan'];
            if ($jumlah > 0) {
                $conn->query("UPDATE aset SET jumlah = jumlah + $jumlah WHERE id = {$row['aset_id']}");
                $alert = "Pemeliharaan selesai. Kondisi sesudah: $kondisi_sesudah. Stok aset bertambah $jumlah unit kembali.";
            } else {
                $alert = "Pemeliharaan selesai. Kondisi sesudah: $kondisi_sesudah.";
            }
            $alert_type = "success";
        } else {
            $alert      = "Gagal menyelesaikan pemeliharaan.";
            $alert_type = "danger";
        }
    }
}

/* ================= DATA ================= */
$sedang = $conn->query("
    SELECT p.*, a.nama_aset, a.jumlah as stok_aset
    FROM pemeliharaan_aset p
    JOIN aset a ON p.aset_id = a.id
    WHERE p.status = 'sedang_pemeliharaan'
    ORDER BY p.id DESC
");

$selesai = $conn->query("
    SELECT p.*, a.nama_aset, a.jumlah as stok_aset
    FROM pemeliharaan_aset p
    JOIN aset a ON p.aset_id = a.id
    WHERE p.status = 'selesai'
    ORDER BY p.id DESC
");

$aset = $conn->query("SELECT * FROM aset ORDER BY nama_aset ASC");
$aset->data_seek(0);

function kondisiBadge($kondisi) {
    if ($kondisi == 'Rusak Berat')  return 'danger';
    if ($kondisi == 'Rusak Ringan') return 'warning';
    return 'success';
}

// FIX: Fungsi khusus untuk tampilkan kondisi_sesudah yang bisa NULL
function kondisiSesudahBadge($kondisi) {
    if ($kondisi === null || $kondisi === '') {
        return '<span class="status-btn info-btn">Belum Selesai</span>';
    }
    return '<span class="status-btn ' . kondisiBadge($kondisi) . '-btn">' . htmlspecialchars($kondisi) . '</span>';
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

    <div id="preloader">
        <div class="spinner"></div>
    </div>

    <?php include 'sidebar.php'; ?>

    <main class="main-wrapper">
        <?php include 'header.php'; ?>

        <section class="table-components">
            <div class="container-fluid">

                <!-- TITLE -->
                <div class="title-wrapper pt-30 mb-30">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h2>Kelola Pemeliharaan Aset</h2>
                        </div>
                        <div class="col-md-6 text-end">
                            <button class="main-btn primary-btn btn-hover"
                                data-bs-toggle="modal"
                                data-bs-target="#tambahPemeliharaan">
                                <i class="lni lni-plus"></i> Tambah Pemeliharaan
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ALERT -->
                <?php if ($alert): ?>
                    <div class="col-lg-12 mb-20" id="autoAlert">
                        <div class="alert-box <?= $alert_type; ?>-alert">
                            <div class="alert">
                                <p class="text-medium mb-0"><?= htmlspecialchars($alert); ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- ===== TABLE SEDANG PEMELIHARAAN ===== -->
                <div class="card-style mb-30">
                    <div class="d-flex justify-content-between align-items-center mb-10">
                        <h6 class="mb-0">Sedang Pemeliharaan</h6>
                        <span class="status-btn warning-btn"><?= $sedang->num_rows; ?> Aset</span>
                    </div>

                    <div class="table-wrapper table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Aset</th>
                                    <th>Stok Saat Ini</th>
                                    <th>Jml Dipelihara</th>
                                    <th>Tanggal</th>
                                    <th>Jenis</th>
                                    <th>Kondisi Sebelum</th>
                                    <th>Kondisi Sesudah</th>
                                    <th>Tindakan</th>
                                    <th>Keterangan</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                if ($sedang->num_rows > 0):
                                    while ($p = $sedang->fetch_assoc()):
                                ?>
                                    <tr>
                                        <td><?= $no++; ?></td>
                                        <td><?= htmlspecialchars($p['nama_aset']); ?></td>
                                        <td><span class="status-btn info-btn"><?= $p['stok_aset']; ?> unit</span></td>
                                        <td>
                                            <span class="status-btn warning-btn">
                                                <?= $p['jumlah_pemeliharaan'] > 0 ? $p['jumlah_pemeliharaan'] . ' unit' : '-'; ?>
                                            </span>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($p['tanggal'])); ?></td>
                                        <td><?= $p['jenis']; ?></td>
                                        <td>
                                            <span class="status-btn <?= kondisiBadge($p['kondisi_sebelum']); ?>-btn">
                                                <?= htmlspecialchars($p['kondisi_sebelum']); ?>
                                            </span>
                                        </td>
                                        <!-- FIX: Tampilkan "Belum Selesai" jika kondisi_sesudah masih NULL -->
                                        <td><?= kondisiSesudahBadge($p['kondisi_sesudah']); ?></td>
                                        <td><?= $p['tindakan'] ? htmlspecialchars($p['tindakan']) : '-'; ?></td>
                                        <td><?= $p['keterangan'] ? htmlspecialchars($p['keterangan']) : '-'; ?></td>
                                        <td>
                                            <span class="status-btn warning-btn">Sedang Pemeliharaan</span>
                                        </td>
                                        <td>
                                            <div class="action">
                                                <button type="button"
                                                    class="text-success"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalSelesai<?= $p['id']; ?>"
                                                    title="Tandai Selesai">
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
                                        <td colspan="12" class="text-center">Tidak ada aset yang sedang dipelihara</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ===== TABLE SELESAI PEMELIHARAAN ===== -->
                <div class="card-style mb-30">
                    <div class="d-flex justify-content-between align-items-center mb-10">
                        <h6 class="mb-0">Riwayat Pemeliharaan Selesai</h6>
                        <span class="status-btn success-btn"><?= $selesai->num_rows; ?> Selesai</span>
                    </div>

                    <div class="table-wrapper table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Aset</th>
                                    <th>Stok Saat Ini</th>
                                    <th>Jml Dipelihara</th>
                                    <th>Tanggal</th>
                                    <th>Jenis</th>
                                    <th>Kondisi Sebelum</th>
                                    <th>Kondisi Sesudah</th>
                                    <th>Tindakan</th>
                                    <th>Keterangan</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                if ($selesai->num_rows > 0):
                                    while ($p = $selesai->fetch_assoc()):
                                ?>
                                    <tr>
                                        <td><?= $no++; ?></td>
                                        <td><?= htmlspecialchars($p['nama_aset']); ?></td>
                                        <td><span class="status-btn info-btn"><?= $p['stok_aset']; ?> unit</span></td>
                                        <td>
                                            <span class="status-btn info-btn">
                                                <?= $p['jumlah_pemeliharaan'] > 0 ? $p['jumlah_pemeliharaan'] . ' unit' : '-'; ?>
                                            </span>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($p['tanggal'])); ?></td>
                                        <td><?= $p['jenis']; ?></td>
                                        <td>
                                            <span class="status-btn <?= kondisiBadge($p['kondisi_sebelum']); ?>-btn">
                                                <?= htmlspecialchars($p['kondisi_sebelum']); ?>
                                            </span>
                                        </td>
                                        <td><?= kondisiSesudahBadge($p['kondisi_sesudah']); ?></td>
                                        <td><?= $p['tindakan'] ? htmlspecialchars($p['tindakan']) : '-'; ?></td>
                                        <td><?= $p['keterangan'] ? htmlspecialchars($p['keterangan']) : '-'; ?></td>
                                        <td>
                                            <span class="status-btn success-btn">Selesai</span>
                                        </td>
                                    </tr>
                                <?php
                                    endwhile;
                                else:
                                ?>
                                    <tr>
                                        <td colspan="11" class="text-center">Belum ada riwayat pemeliharaan selesai</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </section>
    </main>

    <!-- ===== MODAL TAMBAH PEMELIHARAAN ===== -->
    <div class="modal fade" id="tambahPemeliharaan">
        <div class="modal-dialog">
            <form method="post" class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Tambah Pemeliharaan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <div class="select-style-1">
                        <label>Aset</label>
                        <div class="select-position">
                            <select name="aset_id" id="selectAset" required onchange="updateStokInfo(this)">
                                <?php while ($a = $aset->fetch_assoc()): ?>
                                    <option value="<?= $a['id']; ?>"
                                        data-stok="<?= $a['jumlah']; ?>">
                                        <?= htmlspecialchars($a['nama_aset']); ?>
                                        (Stok: <?= $a['jumlah']; ?> unit)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>

                    <div class="alert-box info-alert mb-10" id="infoStok" style="margin-top:8px;">
                        <div class="alert">
                            <p class="text-sm mb-0">
                                <i class="lni lni-information"></i>
                                Stok tersedia: <strong id="stokLabel">-</strong> unit
                            </p>
                        </div>
                    </div>

                    <div class="input-style-1">
                        <label>Jumlah Aset yang Dipelihara (dikurangi dari stok)</label>
                        <input type="number"
                            name="jumlah_rusak"
                            id="inputJumlah"
                            min="0"
                            value="0"
                            oninput="validateJumlahPemeliharaan(this)">
                        <small style="color:#888;">
                            Isi 0 jika tidak mengurangi stok. Stok akan dikembalikan otomatis saat pemeliharaan <strong>Selesai</strong>.
                            Maksimal: <span id="maxStokLabel">-</span> unit
                        </small>
                    </div>

                    <div class="input-style-1">
                        <label>Tanggal</label>
                        <input type="date" name="tanggal" required>
                    </div>

                    <div class="select-style-1">
                        <label>Jenis</label>
                        <div class="select-position">
                            <select name="jenis">
                                <option>Rutin</option>
                                <option>Perbaikan</option>
                                <option>Darurat</option>
                            </select>
                        </div>
                    </div>

                    <div class="select-style-1">
                        <label>Kondisi Sebelum</label>
                        <div class="select-position">
                            <select name="kondisi_sebelum">
                                <option>Baik</option>
                                <option>Rusak Ringan</option>
                                <option>Rusak Berat</option>
                            </select>
                        </div>
                    </div>

                    <div class="input-style-1">
                        <label>Tindakan</label>
                        <textarea name="tindakan"></textarea>
                    </div>

                    <div class="input-style-1">
                        <label>Keterangan</label>
                        <textarea name="keterangan"></textarea>
                    </div>

                    <div class="alert-box warning-alert mt-10">
                        <div class="alert">
                            <p class="text-sm mb-0">
                                <i class="lni lni-warning"></i>
                                Status awal: <strong>Sedang Pemeliharaan</strong>.
                                Kondisi Sesudah diisi saat ditandai <strong>Selesai</strong>.
                                Stok akan kembali otomatis setelah selesai.
                            </p>
                        </div>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="main-btn danger-btn btn-hover" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah_pemeliharaan" class="main-btn primary-btn btn-hover">
                        <i class="lni lni-save"></i> Simpan
                    </button>
                </div>

            </form>
        </div>
    </div>

    <!-- ===== MODAL SELESAI PEMELIHARAAN ===== -->
    <?php
    $sedang->data_seek(0);
    while ($p = $sedang->fetch_assoc()):
    ?>
        <div class="modal fade" id="modalSelesai<?= $p['id']; ?>">
            <div class="modal-dialog">
                <form method="post" class="modal-content">
                    <input type="hidden" name="id" value="<?= $p['id']; ?>">

                    <div class="modal-header">
                        <h5 class="modal-title">Tandai Selesai Pemeliharaan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">
                        <p><strong>Aset:</strong> <?= htmlspecialchars($p['nama_aset']); ?></p>
                        <p><strong>Jenis:</strong> <?= $p['jenis']; ?></p>
                        <p><strong>Tanggal:</strong> <?= date('d/m/Y', strtotime($p['tanggal'])); ?></p>
                        <p><strong>Kondisi Sebelum:</strong>
                            <span class="status-btn <?= kondisiBadge($p['kondisi_sebelum']); ?>-btn">
                                <?= $p['kondisi_sebelum']; ?>
                            </span>
                        </p>
                        <p><strong>Jumlah Dipelihara:</strong>
                            <span class="status-btn warning-btn">
                                <?= $p['jumlah_pemeliharaan'] > 0 ? $p['jumlah_pemeliharaan'] . ' unit' : '-'; ?>
                            </span>
                        </p>

                        <!-- Kondisi Sesudah hanya diisi di sini saat selesai -->
                        <div class="select-style-1">
                            <label>Kondisi Sesudah Pemeliharaan <span style="color:red">*</span></label>
                            <div class="select-position">
                                <select name="kondisi_sesudah" required>
                                    <option value="Baik">Baik</option>
                                    <option value="Rusak Ringan">Rusak Ringan</option>
                                    <option value="Rusak Berat">Rusak Berat</option>
                                </select>
                            </div>
                        </div>

                        <?php if ($p['jumlah_pemeliharaan'] > 0): ?>
                            <div class="alert-box success-alert mt-10">
                                <div class="alert">
                                    <p class="text-sm mb-0">
                                        <i class="lni lni-information"></i>
                                        Menandai selesai akan mengembalikan <strong><?= $p['jumlah_pemeliharaan']; ?> unit</strong>
                                        ke stok aset.
                                    </p>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="alert-box info-alert mt-10">
                                <div class="alert">
                                    <p class="text-sm mb-0">
                                        <i class="lni lni-information"></i>
                                        Isi kondisi sesudah lalu konfirmasi penyelesaian pemeliharaan.
                                    </p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="main-btn danger-btn btn-hover" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="selesai_pemeliharaan" class="main-btn success-btn btn-hover">
                            <i class="lni lni-checkmark-circle"></i> Tandai Selesai
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endwhile; ?>

    <script>
        const alertBox = document.getElementById('autoAlert');
        if (alertBox) {
            setTimeout(() => {
                alertBox.style.opacity = '0';
                setTimeout(() => alertBox.remove(), 500);
            }, 3000);
        }

        function updateStokInfo(select) {
            const opt  = select.options[select.selectedIndex];
            const stok = opt.getAttribute('data-stok') || 0;
            document.getElementById('stokLabel').textContent    = stok;
            document.getElementById('maxStokLabel').textContent = stok;
            document.getElementById('inputJumlah').max          = stok;
        }

        function validateJumlahPemeliharaan(input) {
            const max = parseInt(input.max) || 0;
            let val   = parseInt(input.value);
            if (isNaN(val) || val < 0) input.value = 0;
            if (val > max) {
                input.value = max;
                alert('Jumlah melebihi stok tersedia (' + max + ' unit)!');
            }
        }

        document.getElementById('tambahPemeliharaan').addEventListener('shown.bs.modal', function () {
            const select = document.getElementById('selectAset');
            if (select) updateStokInfo(select);
        });
    </script>

    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>

</body>

</html>