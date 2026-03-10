# 📡 Sistem Informasi Manajemen Aset LPP RRI Padang

<div align="center">

![LPP RRI](https://img.shields.io/badge/LPP-RRI_PADANG-003087?style=for-the-badge&labelColor=003087&color=E31E24&logoColor=white)

**Sistem Informasi Manajemen Aset Berbasis Web**

[![Status](https://img.shields.io/badge/Status-🟢_Active-28a745?style=for-the-badge)](/)
[![Version](https://img.shields.io/badge/Version-1.0.0-003087?style=for-the-badge)](/)
[![Platform](https://img.shields.io/badge/Platform-Web-E31E24?style=for-the-badge)](/)
[![License](https://img.shields.io/badge/License-MIT-6c757d?style=for-the-badge)](LICENSE)

</div>

---

<div align="center">

## 🛠️ Tech Stack

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![Bootstrap](https://img.shields.io/badge/Bootstrap-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
![SASS](https://img.shields.io/badge/SCSS-CC6699?style=for-the-badge&logo=sass&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-FF6384?style=for-the-badge&logo=chartdotjs&logoColor=white)
![Gulp](https://img.shields.io/badge/Gulp-CF4647?style=for-the-badge&logo=gulp&logoColor=white)
![XAMPP](https://img.shields.io/badge/XAMPP-FB7A24?style=for-the-badge&logo=xampp&logoColor=white)

</div>

---

## 📖 Tentang Sistem

**Sistem Informasi Manajemen Aset LPP RRI Padang** adalah aplikasi berbasis web yang dirancang untuk membantu pengelolaan aset secara terintegrasi di lingkungan **Lembaga Penyiaran Publik Radio Republik Indonesia (LPP RRI) Padang**.

Sistem ini mencakup proses pencatatan aset, peminjaman, pengembalian, pemeliharaan, hingga pelaporan kondisi dan stok aset secara menyeluruh.

---

## ✨ Fitur Utama

<table>
  <tr>
    <td align="center">🗂️</td>
    <td><b>Manajemen Aset</b></td>
    <td>Tambah, edit, hapus data aset beserta kategori dan foto aset</td>
  </tr>
  <tr>
    <td align="center">🔖</td>
    <td><b>Manajemen Kategori</b></td>
    <td>Pengelompokan aset berdasarkan kategori yang dapat dikonfigurasi</td>
  </tr>
  <tr>
    <td align="center">📤</td>
    <td><b>Peminjaman Aset</b></td>
    <td>Proses pengajuan dan verifikasi peminjaman aset oleh petugas</td>
  </tr>
  <tr>
    <td align="center">📥</td>
    <td><b>Pengembalian Aset</b></td>
    <td>Pencatatan pengembalian aset beserta kondisi saat kembali</td>
  </tr>
  <tr>
    <td align="center">🔧</td>
    <td><b>Pemeliharaan Aset</b></td>
    <td>Pencatatan jadwal dan riwayat pemeliharaan aset</td>
  </tr>
  <tr>
    <td align="center">✅</td>
    <td><b>Verifikasi Peminjaman</b></td>
    <td>Admin dapat memverifikasi dan menyetujui pengajuan peminjaman</td>
  </tr>
  <tr>
    <td align="center">📊</td>
    <td><b>Laporan Stok</b></td>
    <td>Laporan stok aset lengkap dengan fitur cetak</td>
  </tr>
  <tr>
    <td align="center">📋</td>
    <td><b>Laporan Status & Kondisi</b></td>
    <td>Laporan status dan kondisi aset yang dapat dicetak</td>
  </tr>
  <tr>
    <td align="center">📑</td>
    <td><b>Laporan Peminjaman</b></td>
    <td>Riwayat dan laporan seluruh transaksi peminjaman aset</td>
  </tr>
  <tr>
    <td align="center">📅</td>
    <td><b>Kalender</b></td>
    <td>Tampilan kalender jadwal peminjaman menggunakan FullCalendar</td>
  </tr>
</table>

---

## 👤 Role Pengguna

| Role | Hak Akses |
|------|-----------|
| 🔴 **Admin** | Kelola aset, kategori, pemeliharaan, pengguna, verifikasi peminjaman, semua laporan |
| 🔵 **Petugas** | Proses peminjaman & pengembalian aset, riwayat transaksi, laporan peminjaman |
| 🟣 **Pimpinan** | Akses seluruh laporan (stok, peminjaman, status & kondisi), cetak laporan |

---

## 📁 Struktur Folder

```
lpp_rri/
│
├── config.php
├── index.php
├── login.php
├── logout.php
├── dashboard.php
├── header.php
├── sidebar.php
│
├── admin/
│   ├── dashboard.php
│   ├── kelola_aset.php
│   ├── kelola_kategori.php
│   ├── kelola_pemeliharaan.php
│   ├── kelola_user.php
│   ├── verifikasi_peminjaman.php
│   ├── laporan.php
│   ├── laporan_cetak.php
│   ├── laporan_stok.php
│   ├── laporan_stok_cetak.php
│   ├── laporan_peminjaman_aset.php
│   ├── laporan_peminjaman_cetak.php
│   ├── laporan_status_dan_kondisi.php
│   └── laporan_status_dan_kondisi_cetak.php
│
├── petugas/
│   ├── dashboard.php
│   ├── peminjaman_aset.php
│   ├── pengembalian_aset.php
│   ├── riwayat_peminjaman.php
│   ├── riwayat_pengembalian.php
│   └── laporan_peminjaman_aset.php
│
├── pimpinan/
│   ├── dashboard.php
│   ├── laporan.php
│   ├── laporan_cetak.php
│   ├── laporan_stok.php
│   ├── laporan_stok_cetak.php
│   ├── laporan_peminjaman_aset.php
│   ├── laporan_peminjaman_cetak.php
│   ├── laporan_status_dan_kondisi.php
│   └── laporan_status_dan_kondisi_cetak.php
│
├── assets/
│   ├── css/
│   ├── js/
│   ├── fonts/
│   ├── images/
│   └── scss/
│
└── uploads/
    └── aset/
```

---

## 🚀 Instalasi

**1. Clone repository**
```bash
git clone https://github.com/username/lpp_rri.git
```

**2. Pindahkan project ke folder XAMPP**
```
xampp/htdocs/lpp_rri
```

**3. Buat database MySQL**
```sql
CREATE DATABASE lpp_rri;
```

**4. Import file database**
```
Import file .sql ke database lpp_rri melalui phpMyAdmin
```

**5. Konfigurasi koneksi di `config.php`**
```php
$host = 'localhost';
$db   = 'lpp_rri';
$user = 'root';
$pass = '';
```

**6. Jalankan aplikasi melalui browser**
```
http://localhost/lpp_rri
```

---

## 🔑 Akun Default

| Role | Username / Email | Password |
|------|------------------|----------|
| 🔴 Admin | admin@lpp-rri.com | admin123 |
| 🔵 Petugas | petugas@lpp-rri.com | petugas123 |
| 🟣 Pimpinan | pimpinan@lpp-rri.com | pimpinan123 |

> ⚠️ **Catatan:** Ubah password default segera setelah instalasi untuk keamanan sistem.

---

## 📸 Screenshot

> Tambahkan screenshot tampilan sistem di sini.

| Dashboard Admin | Kelola Aset | Laporan |
|:-:|:-:|:-:|
| *(screenshot)* | *(screenshot)* | *(screenshot)* |

---

## 🤝 Kontribusi

Pull request sangat terbuka untuk pengembangan lebih lanjut dari sistem ini.

1. Fork repository ini
2. Buat branch baru (`git checkout -b feature/fitur-baru`)
3. Commit perubahan (`git commit -m 'Tambah fitur baru'`)
4. Push ke branch (`git push origin feature/fitur-baru`)
5. Buat Pull Request

---

## 📄 Lisensi

Didistribusikan di bawah lisensi **MIT**. Lihat file [`LICENSE`](LICENSE) untuk informasi lebih lanjut.

---

<div align="center">

Dikembangkan untuk **LPP RRI Padang** 📡

![PHP](https://img.shields.io/badge/Built_with-PHP-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/Database-MySQL-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/UI-Bootstrap-7952B3?style=flat-square&logo=bootstrap&logoColor=white)

</div>
