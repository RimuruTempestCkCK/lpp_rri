-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 10 Mar 2026 pada 21.28
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `farhan`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `aset`
--

CREATE TABLE `aset` (
  `id` int(11) NOT NULL,
  `nama_aset` varchar(150) NOT NULL,
  `kategori` varchar(100) NOT NULL,
  `kondisi` enum('Baik','Rusak Ringan','Rusak Berat') NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `jumlah` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `aset`
--

INSERT INTO `aset` (`id`, `nama_aset`, `kategori`, `kondisi`, `foto`, `created_at`, `jumlah`) VALUES
(15, 'LAPTOP SAMSUNG', 'Elektronik', 'Baik', '69aea721533dc.jpg', '2026-03-09 10:55:29', 20),
(16, 'SPEAKER', 'Elektronik', 'Baik', '69aebc0fe12b6.jpg', '2026-03-09 12:24:47', 20);

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori`
--

CREATE TABLE `kategori` (
  `id` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kategori`
--

INSERT INTO `kategori` (`id`, `nama_kategori`) VALUES
(2, 'Bangunan'),
(1, 'Elektronik'),
(5, 'Kabel');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pemeliharaan_aset`
--

CREATE TABLE `pemeliharaan_aset` (
  `id` int(11) NOT NULL,
  `aset_id` int(11) NOT NULL,
  `jumlah_pemeliharaan` int(11) NOT NULL DEFAULT 0,
  `tanggal` date NOT NULL,
  `jenis` enum('Rutin','Perbaikan','Darurat') NOT NULL,
  `kondisi_sebelum` enum('Baik','Rusak Ringan','Rusak Berat') NOT NULL,
  `tindakan` text DEFAULT NULL,
  `kondisi_sesudah` enum('Baik','Rusak Ringan','Rusak Berat') DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `status` enum('sedang_pemeliharaan','selesai') NOT NULL DEFAULT 'sedang_pemeliharaan',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `peminjaman_aset`
--

CREATE TABLE `peminjaman_aset` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `aset_id` int(11) NOT NULL,
  `jumlah_pinjam` int(11) NOT NULL DEFAULT 1,
  `tanggal_pinjam` date NOT NULL,
  `tanggal_kembali` date DEFAULT NULL,
  `status` enum('menunggu','disetujui','ditolak','menunggu_pengembalian','dikembalikan') NOT NULL DEFAULT 'menunggu',
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `peminjaman_aset`
--

INSERT INTO `peminjaman_aset` (`id`, `user_id`, `aset_id`, `jumlah_pinjam`, `tanggal_pinjam`, `tanggal_kembali`, `status`, `keterangan`, `created_at`) VALUES
(77, 11, 15, 10, '2026-03-09', '2026-03-09', 'dikembalikan', 'SADFSDF | Keterangan Pengembalian: SDGFSDFSDF', '2026-03-09 14:45:23'),
(78, 5, 15, 10, '2026-03-09', NULL, 'disetujui', 'DFFGDFG', '2026-03-09 14:45:59');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `role` enum('admin','petugas','pimpinan') NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `email`, `password`, `nama`, `role`, `created_at`) VALUES
(1, 'admin@admin.com', '$2y$10$yIPGmD2a4zFwpS3XwH9Idue8ObOXPn.7Aw8PkCqtlPC80n4Ott7py', 'admin', 'admin', '2026-02-08 20:53:05'),
(4, 'farhan@farhan.com', '$2y$10$w87vZZWgR1pq5rX/bTdWe.5NmYASS0JzE25X9l8DROzBrloQxyX/S', 'Farhan', 'admin', '2026-02-08 21:05:01'),
(5, 'petugas1@petugas.com', '$2y$10$1TBGkB2ug7LMgvAspqDkhuVWjt5FXNhwhqqS53vGawYsTInb6i8Zm', 'Zikri Uchiha', 'petugas', '2026-02-08 21:09:19'),
(8, 'ode@petugas.com', '$2y$10$xzAVb8MmbLK8nM6WcSo8euyUUNial1/QiFJ23DqLnGwOxWm8b8uRy', 'Ode Segara', 'petugas', '2026-02-10 10:26:30'),
(9, 'pim@pim.com', '$2y$10$5rfuz.oLrkj6//5lN6AgEerx7fXRN03gIWN0RHpnUXWCoqRSpM/l6', 'Yang Mulia Pimpinan', 'pimpinan', '2026-02-12 12:27:26'),
(10, 'han@han.com', '$2y$10$KZK.zcrVEtY2sIIIb.8Rsu6/7DIgknF.3ShGjVlVQVsAs.1.tJldq', 'Han', 'petugas', '2026-02-23 15:38:57'),
(11, 'alan@gmail.com', '$2y$10$FDbyKPpoIIQLHseiWntxZOkPugl2pYTgswdaoHWnOdAeYiESaEHhm', 'Alan', 'petugas', '2026-03-09 11:17:00');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `aset`
--
ALTER TABLE `aset`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`);

--
-- Indeks untuk tabel `pemeliharaan_aset`
--
ALTER TABLE `pemeliharaan_aset`
  ADD PRIMARY KEY (`id`),
  ADD KEY `aset_id` (`aset_id`);

--
-- Indeks untuk tabel `peminjaman_aset`
--
ALTER TABLE `peminjaman_aset`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `aset_id` (`aset_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `aset`
--
ALTER TABLE `aset`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT untuk tabel `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `pemeliharaan_aset`
--
ALTER TABLE `pemeliharaan_aset`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT untuk tabel `peminjaman_aset`
--
ALTER TABLE `peminjaman_aset`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=79;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `pemeliharaan_aset`
--
ALTER TABLE `pemeliharaan_aset`
  ADD CONSTRAINT `pemeliharaan_aset_ibfk_1` FOREIGN KEY (`aset_id`) REFERENCES `aset` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `peminjaman_aset`
--
ALTER TABLE `peminjaman_aset`
  ADD CONSTRAINT `peminjaman_aset_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `peminjaman_aset_ibfk_2` FOREIGN KEY (`aset_id`) REFERENCES `aset` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
