<?php
require_once '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    redirect('../login.php');
}

$conn = getConnection();
$alert = null;
$alert_type = null;

/* ================= TAMBAH KATEGORI ================= */
if (isset($_POST['tambah_kategori'])) {
    $nama = trim($_POST['nama_kategori']);

    $stmt = $conn->prepare("INSERT INTO kategori (nama_kategori) VALUES (?)");

    if ($stmt->bind_param("s", $nama) && $stmt->execute()) {
        $alert      = "Kategori berhasil ditambahkan";
        $alert_type = "success";
    } else {
        $alert      = "Gagal menambahkan kategori (nama sudah ada)";
        $alert_type = "danger";
    }
}

/* ================= UPDATE KATEGORI ================= */
if (isset($_POST['update_kategori'])) {
    $id   = (int)$_POST['id'];
    $nama = trim($_POST['nama_kategori']);

    $stmt = $conn->prepare("UPDATE kategori SET nama_kategori=? WHERE id=?");

    if ($stmt->bind_param("si", $nama, $id) && $stmt->execute()) {
        $alert      = "Kategori berhasil diperbarui";
        $alert_type = "info";
    } else {
        $alert      = "Gagal memperbarui kategori";
        $alert_type = "danger";
    }
}

/* ================= HAPUS KATEGORI ================= */
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];

    if ($conn->query("DELETE FROM kategori WHERE id=$id")) {
        $alert      = "Kategori berhasil dihapus";
        $alert_type = "warning";
    } else {
        $alert      = "Gagal menghapus kategori";
        $alert_type = "danger";
    }
}

/* ================= DATA ================= */
$kategori = $conn->query("SELECT * FROM kategori ORDER BY id DESC");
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
                            <h2>Kelola Data Kategori</h2>
                        </div>
                        <div class="col-md-6 text-end">
                            <button class="main-btn primary-btn btn-hover"
                                data-bs-toggle="modal"
                                data-bs-target="#tambahKategori">
                                <i class="lni lni-plus"></i> Tambah Kategori
                            </button>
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

                    <!-- ================= TABLE KATEGORI ================= -->
                    <div class="col-lg-12 col-md-12 col-sm-12">
                        <div class="card-style mb-30">
                            <h6 class="mb-10">Data Kategori</h6>

                            <div class="table-wrapper table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Nama Kategori</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $no = 1;
                                        if ($kategori && $kategori->num_rows > 0):
                                            while ($k = $kategori->fetch_assoc()):
                                        ?>
                                            <tr>
                                                <td><?= $no++; ?></td>
                                                <td><?= htmlspecialchars($k['nama_kategori']); ?></td>
                                                <td>
                                                    <div class="action">
                                                        <button type="button"
                                                            class="text-warning"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#editKategori<?= $k['id']; ?>">
                                                            <i class="lni lni-pencil"></i>
                                                        </button>

                                                        <a href="?hapus=<?= $k['id']; ?>"
                                                            class="text-danger"
                                                            onclick="return confirm('Hapus kategori ini?')">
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
                                                <td colspan="3" class="text-center">Belum ada data kategori</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </div>

                    <!-- ================= MODAL TAMBAH ================= -->
                    <div class="modal fade" id="tambahKategori">
                        <div class="modal-dialog">
                            <form method="post" class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Tambah Kategori</h5>
                                </div>

                                <div class="modal-body">
                                    <div class="input-style-1">
                                        <label>Nama Kategori</label>
                                        <input type="text" name="nama_kategori" placeholder="Contoh: Elektronik" required>
                                    </div>
                                </div>

                                <div class="modal-footer">
                                    <button type="button" class="main-btn danger-btn btn-hover" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" name="tambah_kategori"
                                        class="main-btn primary-btn btn-hover">
                                        Simpan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- ================= MODAL EDIT ================= -->
                    <?php
                    if ($kategori && $kategori->num_rows > 0) {
                        $kategori->data_seek(0);
                        while ($k = $kategori->fetch_assoc()):
                    ?>
                        <div class="modal fade" id="editKategori<?= $k['id']; ?>">
                            <div class="modal-dialog">
                                <form method="post" class="modal-content">

                                    <input type="hidden" name="id" value="<?= $k['id']; ?>">

                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Kategori</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>

                                    <div class="modal-body">
                                        <div class="input-style-1">
                                            <label>Nama Kategori</label>
                                            <input type="text" name="nama_kategori"
                                                value="<?= htmlspecialchars($k['nama_kategori']); ?>" required>
                                        </div>
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="main-btn danger-btn btn-hover" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="update_kategori"
                                            class="main-btn primary-btn btn-hover">
                                            Update
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php
                        endwhile;
                    }
                    ?>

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

                setTimeout(() => {
                    alertBox.remove();
                }, 500);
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