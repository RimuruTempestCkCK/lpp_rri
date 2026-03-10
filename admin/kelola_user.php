<?php
require_once '../config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  redirect('../login.php');
}

$conn = getConnection();

/* ================= ALERT DEFAULT ================= */
$alert = null;
$alert_type = null;

/* ================= CREATE ================= */
if (isset($_POST['tambah_user'])) {
  $nama     = $_POST['nama'];
  $email    = $_POST['email'];
  $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
  $role     = $_POST['role'];

  $stmt = $conn->prepare(
    "INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)"
  );

  if ($stmt->bind_param("ssss", $nama, $email, $password, $role) && $stmt->execute()) {
    $alert = "User berhasil ditambahkan.";
    $alert_type = "success";
  } else {
    $alert = "Gagal menambahkan user.";
    $alert_type = "danger";
  }
}

/* ================= UPDATE ================= */
if (isset($_POST['update_user'])) {
  $id    = $_POST['id'];
  $nama  = $_POST['nama'];
  $email = $_POST['email'];
  $role  = $_POST['role'];

  if (!empty($_POST['password'])) {
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $stmt = $conn->prepare(
      "UPDATE users SET nama=?, email=?, password=?, role=? WHERE id=?"
    );
    $stmt->bind_param("ssssi", $nama, $email, $password, $role, $id);
  } else {
    $stmt = $conn->prepare(
      "UPDATE users SET nama=?, email=?, role=? WHERE id=?"
    );
    $stmt->bind_param("sssi", $nama, $email, $role, $id);
  }

  if ($stmt->execute()) {
    $alert = "User berhasil diperbarui.";
    $alert_type = "info";
  } else {
    $alert = "Gagal memperbarui user.";
    $alert_type = "danger";
  }
}

/* ================= DELETE ================= */
if (isset($_GET['hapus'])) {
  $id = (int) $_GET['hapus'];

  if ($conn->query("DELETE FROM users WHERE id=$id")) {
    $alert = "User berhasil dihapus.";
    $alert_type = "warning";
  } else {
    $alert = "Gagal menghapus user.";
    $alert_type = "danger";
  }
}

/* ================= READ ================= */
$users = $conn->query("SELECT * FROM users ORDER BY id DESC");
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
              <h2>Kelola Data User</h2>
            </div>
            <div class="col-md-6 text-end">
              <button
                class="main-btn primary-btn btn-hover"
                data-bs-toggle="modal"
                data-bs-target="#tambahUser">
                <i class="lni lni-plus"></i> Tambah User
              </button>
            </div>
          </div>
        </div>

        <div class="row">
          <!-- alters -->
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

          <!-- ================= TABLE USER ================= -->
          <div class="col-lg-12 col-md-12 col-sm-12">
            <div class="card-style mb-30">
              <h6 class="mb-10">Data User</h6>

              <div class="table-wrapper table-responsive">
                <table class="table">
                  <thead>
                    <tr>
                      <th>No</th>
                      <th>Nama</th>
                      <th>Username</th>
                      <th>Role</th>
                      <th>Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php $no = 1;
                    while ($u = $users->fetch_assoc()): ?>
                      <tr>
                        <td><?= $no++; ?></td>
                        <td><?= htmlspecialchars($u['nama']); ?></td>
                        <td><?= htmlspecialchars($u['email']); ?></td>
                        <td>
                          <span class="status-btn
                            <?= $u['role'] == 'admin' ? 'active-btn' : ($u['role'] == 'petugas' ? 'info-btn' : 'warning-btn'); ?>">
                            <?= ucfirst($u['role']); ?>
                          </span>
                        </td>
                        <td>
                          <div class="action">
                            <button class="text-warning"
                              data-bs-toggle="modal"
                              data-bs-target="#editUser<?= $u['id']; ?>">
                              <i class="lni lni-pencil"></i>
                            </button>

                            <a href="?hapus=<?= $u['id']; ?>"
                              onclick="return confirm('Hapus user ini?')"
                              class="text-danger">
                              <i class="lni lni-trash-can"></i>
                            </a>
                          </div>
                        </td>
                      </tr>
                    <?php endwhile; ?>
                  </tbody>

                </table>
              </div>

            </div>
          </div>



          <div class="modal fade" id="tambahUser" tabindex="-1">
            <div class="modal-dialog">
              <form method="post" class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title">Tambah User</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                  <div class="input-style-1">
                    <label>Nama</label>
                    <input type="text" name="nama" required>
                  </div>

                  <div class="input-style-1">
                    <label>Email</label>
                    <input type="email" name="email" required>
                  </div>

                  <div class="input-style-1">
                    <label>Password</label>
                    <input type="password" name="password" required>
                  </div>

                  <div class="select-style-1">
                    <label>Role</label>
                    <div class="select-position">
                      <select name="role" required>
                        <option value="admin">Admin</option>
                        <option value="petugas">Petugas</option>
                        <option value="pimpinan">Pimpinan</option>
                      </select>
                    </div>
                  </div>
                </div>

                <div class="modal-footer">
                  <button type="submit" name="tambah_user"
                    class="main-btn primary-btn btn-hover">
                    Simpan
                  </button>
                </div>
              </form>
            </div>
          </div>

          <?php
          $users->data_seek(0);
          while ($u = $users->fetch_assoc()):
          ?>
            <div class="modal fade" id="editUser<?= $u['id']; ?>" tabindex="-1">
              <div class="modal-dialog">
                <form method="post" class="modal-content">
                  <input type="hidden" name="id" value="<?= $u['id']; ?>">

                  <div class="modal-header">
                    <h5 class="modal-title">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                  </div>

                  <div class="modal-body">
                    <div class="input-style-1">
                      <label>Nama</label>
                      <input type="text" name="nama" value="<?= $u['nama']; ?>" required>
                    </div>

                    <div class="input-style-1">
                      <label>Email</label>
                      <input type="email" name="email" value="<?= $u['email']; ?>" required>
                    </div>

                    <div class="input-style-1">
                      <label>Password (kosongkan jika tidak diubah)</label>
                      <input type="password" name="password">
                    </div>

                    <div class="select-style-1">
                      <label>Role</label>
                      <div class="select-position">
                        <select name="role">
                          <option value="admin" <?= $u['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                          <option value="petugas" <?= $u['role'] == 'petugas' ? 'selected' : ''; ?>>Petugas</option>
                          <option value="pimpinan" <?= $u['role'] == 'pimpinan' ? 'selected' : ''; ?>>Pimpinan</option>
                        </select>
                      </div>
                    </div>
                  </div>

                  <div class="modal-footer">
                    <button type="submit" name="update_user"
                      class="main-btn primary-btn btn-hover">
                      Update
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

        setTimeout(() => {
          alertBox.remove();
        }, 500);
      }, 3000); // 3 detik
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