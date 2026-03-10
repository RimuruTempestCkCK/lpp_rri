<?php
require_once '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    redirect('../login.php');
}

$conn = getConnection();
$alert = null;
$alert_type = null;

/* ─── Tambah kolom jumlah jika belum ada ─── */
$cols = $conn->query("SHOW COLUMNS FROM aset LIKE 'jumlah'");
if ($cols->num_rows === 0) {
    $conn->query("ALTER TABLE aset ADD COLUMN jumlah INT NOT NULL DEFAULT 1 AFTER kondisi");
}

/* ================= TAMBAH ASET ================= */
if (isset($_POST['tambah_aset'])) {
    $nama     = trim($_POST['nama_aset']);
    $kategori = $_POST['kategori'];
    $kondisi  = $_POST['kondisi'];
    $jumlah   = max(1, (int)$_POST['jumlah']);

    $foto = null;

    if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] === 0) {
        $upload_path = __DIR__ . "/../uploads/aset/";

        if (!is_dir($upload_path)) {
            mkdir($upload_path, 0755, true);
        }

        $ext     = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (in_array($ext, $allowed)) {
            $foto = uniqid() . '.' . $ext;
            if (!move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path . $foto)) {
                $foto       = null;
                $alert      = "Gagal mengupload foto";
                $alert_type = "warning";
            }
        } else {
            $alert      = "Format foto tidak didukung. Gunakan JPG, PNG, atau GIF";
            $alert_type = "warning";
        }
    }

    if (!isset($alert)) {
        $stmt = $conn->prepare(
            "INSERT INTO aset (nama_aset, kategori, kondisi, jumlah, foto) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("sssis", $nama, $kategori, $kondisi, $jumlah, $foto);

        if ($stmt->execute()) {
            $alert      = "Aset berhasil ditambahkan";
            $alert_type = "success";
        } else {
            $alert      = "Gagal menambahkan aset: " . $stmt->error;
            $alert_type = "danger";
        }
        $stmt->close();
    }
}

/* ================= UPDATE ASET ================= */
if (isset($_POST['update_aset'])) {
    $id       = (int)$_POST['id'];
    $nama     = trim($_POST['nama_aset']);
    $kategori = $_POST['kategori'];
    $kondisi  = $_POST['kondisi'];
    $jumlah   = max(1, (int)$_POST['jumlah']);

    $result = $conn->query("SELECT foto FROM aset WHERE id=$id");
    $old    = $result->fetch_assoc();
    $foto   = $old['foto'];

    if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] === 0) {
        $upload_path = __DIR__ . "/../uploads/aset/";
        $ext         = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $allowed     = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (in_array($ext, $allowed)) {
            if ($foto && file_exists($upload_path . $foto)) {
                @unlink($upload_path . $foto);
            }
            $foto = uniqid() . '.' . $ext;
            if (!move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path . $foto)) {
                $foto       = $old['foto'];
                $alert      = "Gagal mengupload foto baru, data lain tetap diupdate";
                $alert_type = "warning";
            }
        }
    }

    $stmt = $conn->prepare(
        "UPDATE aset SET nama_aset=?, kategori=?, kondisi=?, jumlah=?, foto=? WHERE id=?"
    );
    $stmt->bind_param("sssisi", $nama, $kategori, $kondisi, $jumlah, $foto, $id);

    if ($stmt->execute()) {
        if (!isset($alert)) {
            $alert      = "Aset berhasil diperbarui";
            $alert_type = "info";
        }
    } else {
        $alert      = "Gagal memperbarui aset: " . $stmt->error;
        $alert_type = "danger";
    }
    $stmt->close();
}

/* ================= HAPUS ================= */
if (isset($_GET['hapus'])) {
    $id   = (int)$_GET['hapus'];
    $data = $conn->query("SELECT foto FROM aset WHERE id=$id")->fetch_assoc();

    if ($data && $data['foto']) {
        $file_path = __DIR__ . "/../uploads/aset/" . $data['foto'];
        if (file_exists($file_path)) {
            @unlink($file_path);
        }
    }

    if ($conn->query("DELETE FROM aset WHERE id=$id")) {
        $alert      = "Aset berhasil dihapus";
        $alert_type = "warning";
    } else {
        $alert      = "Gagal menghapus aset: " . $conn->error;
        $alert_type = "danger";
    }
}

/* ================= DATA ASET (dengan stok real-time) ================= */
$aset = $conn->query("
    SELECT
        a.*,
        COALESCE((
            SELECT SUM(p.jumlah_pinjam)
            FROM peminjaman_aset p
            WHERE p.aset_id = a.id
              AND p.status IN ('disetujui', 'menunggu_pengembalian')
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
                  AND p2.status IN ('disetujui', 'menunggu_pengembalian')
            ), 0)
            - COALESCE((
                SELECT SUM(pm2.jumlah_pemeliharaan)
                FROM pemeliharaan_aset pm2
                WHERE pm2.aset_id = a.id
                  AND pm2.status = 'sedang_pemeliharaan'
            ), 0)
        ) AS stok_tersedia
    FROM aset a
    ORDER BY a.id DESC
");

$kategori_list = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori ASC");
$kategori_arr  = [];
while ($k = $kategori_list->fetch_assoc()) {
    $kategori_arr[] = $k;
}

$next_id_raw = $conn->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM aset")->fetch_assoc()['next_id'];
$next_id     = 'AST-' . str_pad($next_id_raw, 3, '0', STR_PAD_LEFT);

// Rekap
$rekap = $conn->query("
    SELECT
        COALESCE(SUM(jumlah), 0) AS total,
        COALESCE(SUM(CASE WHEN kondisi='Baik' THEN jumlah ELSE 0 END), 0) AS baik,
        COALESCE(SUM(CASE WHEN kondisi='Rusak Ringan' THEN jumlah ELSE 0 END), 0) AS ringan,
        COALESCE(SUM(CASE WHEN kondisi='Rusak Berat' THEN jumlah ELSE 0 END), 0) AS berat
    FROM aset
")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="shortcut icon" href="../assets/images/favicon.svg" type="image/x-icon" />
    <title>Kelola Aset - LPP RRI Padang</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css" />
    <link rel="stylesheet" href="../assets/css/lineicons.css" />
    <link rel="stylesheet" href="../assets/css/materialdesignicons.min.css" />
    <link rel="stylesheet" href="../assets/css/fullcalendar.css" />
    <link rel="stylesheet" href="../assets/css/main.css" />
    <style>
        .jumlah-control {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .jumlah-control button {
            width: 28px;
            height: 28px;
            border: 1px solid #ddd;
            background: #f5f5f5;
            border-radius: 6px;
            font-size: 16px;
            line-height: 1;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: .15s;
        }

        .jumlah-control button:hover {
            background: #e0e7ff;
            border-color: #4f46e5;
            color: #4f46e5;
        }

        .jumlah-control input[type=number] {
            width: 56px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 2px 4px;
            font-weight: 600;
            font-size: 14px;
            -moz-appearance: textfield;
        }

        .jumlah-control input[type=number]::-webkit-inner-spin-button {
            -webkit-appearance: none;
        }

        /* Badge stok */
        .badge-total {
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

        .badge-dipinjam {
            display: inline-block;
            background: #fef9c3;
            color: #854d0e;
            font-size: 12px;
            font-weight: 700;
            padding: 2px 10px;
            border-radius: 20px;
            min-width: 32px;
            text-align: center;
        }

        .badge-tersedia {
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

        .badge-habis {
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

        .rekap-card {
            background: #f8faff;
            border: 1px solid #e0e7ff;
            border-radius: 10px;
            padding: 14px 20px;
            margin-bottom: 20px;
        }

        .rekap-card .rekap-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-right: 24px;
            font-size: 14px;
        }

        .rekap-card .rekap-num {
            font-weight: 800;
            font-size: 18px;
        }

        .img-preview {
            max-width: 100%;
            border-radius: 8px;
            margin-top: 10px;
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

        /* stok mini info di tabel */
        .stok-info {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .stok-info small {
            font-size: 10px;
            color: #94a3b8;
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
                            <h2>Kelola Data Aset</h2>
                        </div>
                        <div class="col-md-6 text-end">
                            <button class="main-btn primary-btn btn-hover"
                                data-bs-toggle="modal" data-bs-target="#tambahAset">
                                <i class="lni lni-plus"></i> Tambah Aset
                            </button>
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

                    <!-- Rekap -->
                    <!-- <div class="col-lg-12">
                        <div class="rekap-card">
                            <span class="rekap-item">
                                <i class="lni lni-archive" style="color:#4f46e5"></i>
                                Total Unit: <span class="rekap-num" style="color:#4f46e5"><?= $rekap['total'] ?></span>
                            </span>
                            <span class="rekap-item">
                                <i class="lni lni-checkmark-circle" style="color:#16a34a"></i>
                                Kondisi Baik: <span class="rekap-num" style="color:#16a34a"><?= $rekap['baik'] ?></span>
                            </span>
                            <span class="rekap-item">
                                <i class="lni lni-warning" style="color:#d97706"></i>
                                Rusak Ringan: <span class="rekap-num" style="color:#d97706"><?= $rekap['ringan'] ?></span>
                            </span>
                            <span class="rekap-item">
                                <i class="lni lni-close" style="color:#dc2626"></i>
                                Rusak Berat: <span class="rekap-num" style="color:#dc2626"><?= $rekap['berat'] ?></span>
                            </span>
                        </div>
                    </div> -->

                    <!-- Tabel Aset -->
                    <div class="col-lg-12">
                        <div class="card-style mb-30">
                            <h6 class="mb-10">Data Aset</h6>
                            <div class="table-wrapper table-responsive">
                                <table class="table" id="tabelAset">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>ID Aset</th>
                                            <th>Foto</th>
                                            <th>Nama Aset</th>
                                            <th>Kategori</th>
                                            <th>Kondisi</th>
                                            <th>Total Unit</th>
                                            <th>Dipinjam</th>
                                            <th>Tersedia</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        if ($aset->num_rows > 0):
                                            $no = 1;
                                            while ($a = $aset->fetch_assoc()):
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
                                                        <?php
                                                        if ($a['kondisi'] === 'Baik')            $kc = 'success-btn';
                                                        elseif ($a['kondisi'] === 'Rusak Ringan') $kc = 'warning-btn';
                                                        else                                      $kc = 'danger-btn';
                                                        ?>
                                                        <span class="status-btn <?= $kc ?>"><?= htmlspecialchars($a['kondisi']) ?></span>
                                                    </td>
                                                    <!-- Total Unit -->
                                                    <td>
                                                        <span class="badge-total"><?= (int)$a['jumlah'] ?> unit</span>
                                                    </td>
                                                    <!-- Sedang Dipinjam -->
                                                    <td>
                                                        <?php if ((int)$a['sedang_dipinjam'] > 0): ?>
                                                            <span class="badge-dipinjam"><?= (int)$a['sedang_dipinjam'] ?> unit</span>
                                                        <?php else: ?>
                                                            <span style="color:#94a3b8; font-size:13px;">—</span>
                                                        <?php endif; ?>
                                                        <?php if ((int)$a['sedang_pemeliharaan'] > 0): ?>
                                                            <br><small style="color:#7c3aed; font-size:10px;">
                                                                +<?= (int)$a['sedang_pemeliharaan'] ?> pemeliharaan
                                                            </small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <!-- Stok Tersedia -->
                                                    <td>
                                                        <?php if ($stok > 0): ?>
                                                            <span class="badge-tersedia"><?= $stok ?> unit</span>
                                                        <?php else: ?>
                                                            <span class="badge-habis">Habis</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="action">
                                                            <button type="button" class="text-warning"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#editAset<?= $a['id'] ?>">
                                                                <i class="lni lni-pencil"></i>
                                                            </button>
                                                            <a href="?hapus=<?= $a['id'] ?>"
                                                                class="text-danger"
                                                                onclick="return confirm('Hapus aset ini beserta seluruh data terkait?\n\nNama: <?= htmlspecialchars($a['nama_aset']) ?>')">
                                                                <i class="lni lni-trash-can"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php
                                            endwhile;
                                        else:
                                            ?>
                                            <tr>
                                                <td colspan="10" class="text-center text-secondary">Belum ada data aset</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- ================= MODAL TAMBAH ================= -->
                    <div class="modal fade" id="tambahAset">
                        <div class="modal-dialog">
                            <form method="post" enctype="multipart/form-data" class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Tambah Aset</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">

                                    <div class="input-style-1">
                                        <label>ID Aset (Otomatis)</label>
                                        <input type="text" value="<?= $next_id ?>" disabled
                                            style="background:#f5f5f5; font-weight:600; color:#555;">
                                    </div>

                                    <div class="input-style-1">
                                        <label>Nama Aset <span class="text-danger">*</span></label>
                                        <input type="text" name="nama_aset" required placeholder="Contoh: Laptop Dell Latitude 5420">
                                    </div>

                                    <div class="select-style-1">
                                        <label>Kategori <span class="text-danger">*</span></label>
                                        <div class="select-position">
                                            <select name="kategori" required>
                                                <option value="" disabled selected>-- Pilih Kategori --</option>
                                                <?php foreach ($kategori_arr as $k): ?>
                                                    <option value="<?= htmlspecialchars($k['nama_kategori']) ?>">
                                                        <?= htmlspecialchars($k['nama_kategori']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="select-style-1">
                                        <label>Kondisi <span class="text-danger">*</span></label>
                                        <div class="select-position">
                                            <select name="kondisi" required>
                                                <option value="Baik" selected>Baik</option>
                                                <option value="Rusak Ringan">Rusak Ringan</option>
                                                <option value="Rusak Berat">Rusak Berat</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="input-style-1">
                                        <label>Jumlah Unit <span class="text-danger">*</span></label>
                                        <input type="number" name="jumlah" value="1" min="1" max="9999" required
                                            placeholder="Jumlah unit aset">
                                    </div>

                                    <div class="input-style-1">
                                        <label>Foto Aset <small class="text-secondary">(Opsional - Max 2MB)</small></label>
                                        <input type="file" name="foto" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                                            onchange="previewImage(this, 'previewTambah')">
                                        <small class="text-secondary d-block mt-1">Format: JPG, PNG, GIF, WEBP</small>
                                        <img id="previewTambah" class="img-preview" style="display:none;">
                                    </div>

                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="main-btn danger-btn btn-hover" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" name="tambah_aset" class="main-btn primary-btn btn-hover">
                                        <i class="lni lni-save"></i> Simpan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- ================= MODAL EDIT ================= -->
                    <?php
                    $aset->data_seek(0);
                    while ($a = $aset->fetch_assoc()):
                        $stok_edit = max(0, (int)$a['stok_tersedia']);
                    ?>
                        <div class="modal fade" id="editAset<?= $a['id'] ?>">
                            <div class="modal-dialog">
                                <form method="post" enctype="multipart/form-data" class="modal-content">
                                    <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Aset — <span style="color:#4f46e5">AST-<?= str_pad($a['id'], 3, '0', STR_PAD_LEFT) ?></span></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">

                                        <div class="input-style-1">
                                            <label>ID Aset</label>
                                            <input type="text" value="AST-<?= str_pad($a['id'], 3, '0', STR_PAD_LEFT) ?>"
                                                disabled style="background:#f5f5f5; font-weight:600; color:#555;">
                                        </div>

                                        <!-- Info stok saat ini -->
                                        <div style="background:#f8fafc; border:1px solid #e0e7ff; border-radius:8px; padding:10px 14px; margin-bottom:14px; font-size:13px;">
                                            <strong>Stok saat ini:</strong>
                                            &nbsp; Total: <strong style="color:#4f46e5"><?= (int)$a['jumlah'] ?></strong>
                                            &nbsp;|&nbsp; Dipinjam: <strong style="color:#d97706"><?= (int)$a['sedang_dipinjam'] ?></strong>
                                            &nbsp;|&nbsp; Tersedia:
                                            <strong style="color:<?= $stok_edit > 0 ? '#16a34a' : '#dc2626' ?>">
                                                <?= $stok_edit > 0 ? $stok_edit : 'Habis' ?>
                                            </strong>
                                            <?php if ((int)$a['sedang_dipinjam'] > 0): ?>
                                                <br><small style="color:#64748b;">⚠️ Jumlah minimal yang bisa diset: <?= (int)$a['sedang_dipinjam'] ?> (sedang dipinjam)</small>
                                            <?php endif; ?>
                                        </div>

                                        <div class="input-style-1">
                                            <label>Nama Aset <span class="text-danger">*</span></label>
                                            <input type="text" name="nama_aset"
                                                value="<?= htmlspecialchars($a['nama_aset']) ?>" required>
                                        </div>

                                        <div class="select-style-1">
                                            <label>Kategori <span class="text-danger">*</span></label>
                                            <div class="select-position">
                                                <select name="kategori" required>
                                                    <option value="" disabled>-- Pilih Kategori --</option>
                                                    <?php foreach ($kategori_arr as $k): ?>
                                                        <option value="<?= htmlspecialchars($k['nama_kategori']) ?>"
                                                            <?= $a['kategori'] == $k['nama_kategori'] ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($k['nama_kategori']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="select-style-1">
                                            <label>Kondisi <span class="text-danger">*</span></label>
                                            <div class="select-position">
                                                <select name="kondisi" required>
                                                    <option value="Baik" <?= $a['kondisi'] == 'Baik' ? 'selected' : '' ?>>Baik</option>
                                                    <option value="Rusak Ringan" <?= $a['kondisi'] == 'Rusak Ringan' ? 'selected' : '' ?>>Rusak Ringan</option>
                                                    <option value="Rusak Berat" <?= $a['kondisi'] == 'Rusak Berat' ? 'selected' : '' ?>>Rusak Berat</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="input-style-1">
                                            <label>Jumlah Unit <span class="text-danger">*</span></label>
                                            <input type="number" name="jumlah"
                                                value="<?= (int)($a['jumlah'] ?? 1) ?>"
                                                min="<?= max(1, (int)$a['sedang_dipinjam']) ?>"
                                                max="9999" required>
                                        </div>

                                        <?php if (!empty($a['foto'])): ?>
                                            <div class="mb-3">
                                                <small class="text-secondary d-block mb-1">Foto saat ini:</small>
                                                <img src="/farhan-new/uploads/aset/<?= htmlspecialchars($a['foto']) ?>"
                                                    width="120"
                                                    style="border-radius:8px; object-fit:cover; height:90px; border: 2px solid #e0e7ff;"
                                                    alt="Foto Aset"
                                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block';">
                                                <span style="display:none; color:#999; font-size:12px;">⚠️ Foto tidak ditemukan</span>
                                            </div>
                                        <?php endif; ?>

                                        <div class="input-style-1">
                                            <label>Ganti Foto <small class="text-secondary">(Kosongkan jika tidak diganti)</small></label>
                                            <input type="file" name="foto" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                                                onchange="previewImage(this, 'previewEdit<?= $a['id'] ?>')">
                                            <small class="text-secondary d-block mt-1">Format: JPG, PNG, GIF, WEBP - Max 2MB</small>
                                            <img id="previewEdit<?= $a['id'] ?>" class="img-preview" style="display:none;">
                                        </div>

                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="main-btn danger-btn btn-hover" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="update_aset" class="main-btn primary-btn btn-hover">
                                            <i class="lni lni-checkmark"></i> Update
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endwhile; ?>

                </div><!-- /row -->
            </div>
        </section>
    </main>

    <script>
        /* Auto-hide alert */
        const alertBox = document.getElementById('autoAlert');
        if (alertBox) {
            setTimeout(() => {
                alertBox.style.transition = 'opacity 0.5s ease';
                alertBox.style.opacity = '0';
                setTimeout(() => alertBox.remove(), 500);
            }, 4000);
        }

        /* Preview image before upload */
        function previewImage(input, previewId) {
            const preview = document.getElementById(previewId);

            if (input.files && input.files[0]) {
                const file = input.files[0];

                if (file.size > 2 * 1024 * 1024) {
                    alert('Ukuran file terlalu besar! Maksimal 2MB');
                    input.value = '';
                    preview.style.display = 'none';
                    return;
                }

                const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                if (!validTypes.includes(file.type)) {
                    alert('Format file tidak didukung! Gunakan JPG, PNG, GIF, atau WEBP');
                    input.value = '';
                    preview.style.display = 'none';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }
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