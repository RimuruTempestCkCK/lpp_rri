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

      <!-- LAPORAN -->
      <li class="nav-item nav-item-has-children">
        <a
          href="#0"
          class="collapsed"
          data-bs-toggle="collapse"
          data-bs-target="#laporanMenu"
          aria-controls="laporanMenu"
          aria-expanded="false"
          aria-label="Toggle navigation">
          <span class="icon">
            <!-- icon tetap -->
          </span>
          <span class="text">Laporan</span>
        </a>

        <ul id="laporanMenu" class="collapse dropdown-nav">
          <li>
            <a href="laporan_peminjaman_aset.php">
              Laporan Peminjaman Aset
            </a>
          </li>
          <li>
            <a href="laporan_stok.php">
              Laporan Stok
            </a>
          </li>
          <li>
            <a href="laporan_status_dan_kondisi.php">
              Laporan Status dan Kondisi
            </a>
          </li>
        </ul>
      </li>

      <span class="divider"><hr /></span>

    </ul>
  </nav>
</aside>
<div class="overlay"></div>
<!-- ======== sidebar-nav end =========== -->