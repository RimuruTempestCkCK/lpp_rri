<!-- ======== sidebar-nav start =========== -->
<aside class="sidebar-nav-wrapper">
  <div class="navbar-logo">
    <a href="dashboard.php">
      <img src="../assets/images/logo/lpp.png" alt="logo" width="100" />
    </a>
  </div>

  <nav class="sidebar-nav">
    <ul>

      <!-- DASHBOARD -->
      <li class="nav-item">
        <a href="dashboard.php">
          <span class="icon">
            <!-- icon tetap -->
          </span>
          <span class="text">Dashboard</span>
        </a>
      </li>

      <!-- TRANSAKSI ASET -->
      <li class="nav-item nav-item-has-children">
        <a
          href="#0"
          class="collapsed"
          data-bs-toggle="collapse"
          data-bs-target="#transaksiAset"
          aria-controls="transaksiAset"
          aria-expanded="false"
          aria-label="Toggle navigation">
          <span class="icon">
            <!-- icon tetap -->
          </span>
          <span class="text">Transaksi Aset</span>
        </a>

        <ul id="transaksiAset" class="collapse dropdown-nav">
          <li>
            <a href="peminjaman_aset.php"> Peminjaman Aset </a>
          </li>
          <li>
            <a href="pengembalian_aset.php"> Pengembalian Aset </a>
          </li>
        </ul>
      </li>

       <li class="nav-item">
        <a href="laporan_peminjaman_aset.php">
          <span class="icon">
            <!-- icon tetap -->
          </span>
          <span class="text">Laporan Peminjaman</span>
        </a>
      </li>
      <!-- RIWAYAT -->
      <!-- <li class="nav-item nav-item-has-children">
        <a
          href="#0"
          class="collapsed"
          data-bs-toggle="collapse"
          data-bs-target="#riwayatAset"
          aria-controls="riwayatAset"
          aria-expanded="false"
          aria-label="Toggle navigation">
          <span class="icon">

          </span>
          <span class="text">Riwayat</span>
        </a>

        <ul id="riwayatAset" class="collapse dropdown-nav">
          <li>
            <a href="riwayat_peminjaman.php"> Riwayat Peminjaman </a>
          </li>
          <li>
            <a href="riwayat_pengembalian.php"> Riwayat Pengembalian </a>
          </li>
        </ul>
      </li> -->

      <span class="divider"><hr /></span>

      <!-- NOTIFICATION -->
      <!-- <li class="nav-item">
        <a href="notification.php">
          <span class="icon">
          </span>
          <span class="text">Notifications</span>
        </a>
      </li> -->

    </ul>
  </nav>
</aside>
<div class="overlay"></div>
<!-- ======== sidebar-nav end =========== -->
