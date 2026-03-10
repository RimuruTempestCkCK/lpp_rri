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
          <span class="icon"></span>
          <span class="text">Dashboard</span>
        </a>
      </li>

      <!-- MASTER DATA -->
      <li class="nav-item nav-item-has-children">
        <a
          href="#0"
          class="collapsed"
          data-bs-toggle="collapse"
          data-bs-target="#masterData"
          aria-controls="masterData"
          aria-expanded="false"
          aria-label="Toggle navigation">
          <span class="icon"></span>
          <span class="text">Master Data</span>
        </a>

        <ul id="masterData" class="collapse dropdown-nav">
          <li>
            <a href="kelola_user.php">Data User</a>
          </li>
          <li>
            <a href="kelola_aset.php">Data Aset</a>
          </li>
          <li>
            <a href="kelola_kategori.php">Data Kategori</a>
          </li>
        </ul>
      </li>

      <!-- TRANSAKSI -->
      <li class="nav-item nav-item-has-children">
        <a
          href="#0"
          class="collapsed"
          data-bs-toggle="collapse"
          data-bs-target="#transaksiMenu"
          aria-controls="transaksiMenu"
          aria-expanded="false"
          aria-label="Toggle navigation">
          <span class="icon"></span>
          <span class="text">Transaksi</span>
        </a>

        <ul id="transaksiMenu" class="collapse dropdown-nav">
          <li>
            <a href="verifikasi_peminjaman.php">Verifikasi Peminjaman</a>
          </li>
          <li>
            <a href="kelola_pemeliharaan.php">Pemeliharaan Aset</a>
          </li>
        </ul>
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

      <span class="divider">
        <hr />
      </span>

    </ul>
  </nav>
</aside>

<div class="overlay"></div>
<!-- ======== sidebar-nav end =========== -->
