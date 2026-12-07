-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 07, 2026 at 11:24 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `project_dispendukcapil`
--

-- --------------------------------------------------------

--
-- Table structure for table `alamat`
--

CREATE TABLE `alamat` (
  `id_alamat` int(11) NOT NULL,
  `nama_jalan` varchar(100) NOT NULL,
  `rt` varchar(5) NOT NULL,
  `rw` varchar(5) NOT NULL,
  `kelurahan` varchar(50) NOT NULL,
  `kecamatan` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `alamat`
--

INSERT INTO `alamat` (`id_alamat`, `nama_jalan`, `rt`, `rw`, `kelurahan`, `kecamatan`) VALUES
(1, 'Jl. Jemursari No. 12', '001', '002', 'Jemur Wonosari', 'Wonocolo'),
(2, 'Jl. Siwalankerto No. 45', '003', '004', 'Siwalankerto', 'Wonocolo'),
(3, 'Jl. Ketintang Baru No. 8', '002', '001', 'Ketintang', 'Gayungan'),
(4, 'Jl. Rungkut Asri No. 33', '005', '003', 'Rungkut Kidul', 'Rungkut'),
(5, 'Jl. Kertajaya No. 55', '004', '002', 'Kertajaya', 'Gubeng'),
(6, 'Jl. Melati No. 10', '001', '003', 'Wonokromo', 'Wonokromo'),
(7, 'Jl. Mawar No. 25', '002', '001', 'Darmo', 'Wonokromo'),
(8, 'Jl. Anggrek No. 17', '003', '002', 'Medokan Ayu', 'Rungkut'),
(9, 'Jl. Kenanga No. 8', '004', '001', 'Kedung Baruk', 'Rungkut'),
(10, 'Jl. Cempaka No. 30', '002', '004', 'Ngagel', 'Wonokromo');

-- --------------------------------------------------------

--
-- Table structure for table `berkas_permohonan`
--

CREATE TABLE `berkas_permohonan` (
  `id_berkas` int(11) NOT NULL,
  `id_permohonan` int(11) NOT NULL,
  `id_persyaratan` int(11) NOT NULL,
  `nama_file` varchar(150) NOT NULL,
  `status_verifikasi` varchar(20) NOT NULL DEFAULT 'Belum Dicek'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `berkas_permohonan`
--

INSERT INTO `berkas_permohonan` (`id_berkas`, `id_permohonan`, `id_persyaratan`, `nama_file`, `status_verifikasi`) VALUES
(1, 1, 1, 'kk_ahmad_fauzi.pdf', 'Valid'),
(2, 1, 2, 'pengantar_rt_ahmad.pdf', 'Valid'),
(3, 2, 1, 'kk_siti_rahmawati.pdf', 'Valid'),
(4, 2, 3, 'buku_nikah_siti.pdf', 'Valid'),
(5, 3, 1, 'kk_budi_santoso.pdf', 'Valid'),
(6, 3, 4, 'ket_lahir_rs_budi.pdf', 'Valid'),
(7, 6, 1, 'kk_fitri.pdf', 'Belum Dicek'),
(8, 6, 4, 'ket_lahir_fitri_buram.pdf', 'Belum Dicek'),
(9, 16, 1, 'kk_rizky.pdf', 'Belum Dicek'),
(10, 17, 1, 'kk_aulia.pdf', 'Valid'),
(11, 18, 4, 'surat_lahir_dian.pdf', 'Valid'),
(12, 19, 5, 'surat_kematian_fajar.pdf', 'Belum Dicek'),
(13, 20, 2, 'surat_pengantar_nadia.pdf', 'Belum Dicek');

-- --------------------------------------------------------

--
-- Table structure for table `dokumen_kependudukan`
--

CREATE TABLE `dokumen_kependudukan` (
  `id_dokumen` int(11) NOT NULL,
  `id_permohonan` int(11) NOT NULL,
  `nomor_dokumen` varchar(50) NOT NULL,
  `tanggal_terbit` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dokumen_kependudukan`
--

INSERT INTO `dokumen_kependudukan` (`id_dokumen`, `id_permohonan`, `nomor_dokumen`, `tanggal_terbit`) VALUES
(1, 1, 'KTP-357801-2026-001', '2026-11-03'),
(2, 2, 'KK-357801-2026-002', '2026-11-04'),
(3, 3, 'AKL-357801-2026-003', '2026-11-07'),
(4, 5, 'SKP-357803-2026-004', '2026-11-09'),
(5, 7, 'KK-357805-2026-005', '2026-11-09'),
(6, 8, 'KTP-357805-2026-006', '2026-11-11'),
(7, 11, 'KK-357802-2026-007', '2026-11-13'),
(8, 13, 'KTP-357803-2026-008', '2026-11-15'),
(9, 18, 'AKL-DUMMY-2026-009', '2026-11-20');

-- --------------------------------------------------------

--
-- Table structure for table `dokumen_persyaratan`
--

CREATE TABLE `dokumen_persyaratan` (
  `id_persyaratan` int(11) NOT NULL,
  `nama_dokumen` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dokumen_persyaratan`
--

INSERT INTO `dokumen_persyaratan` (`id_persyaratan`, `nama_dokumen`) VALUES
(1, 'Scan Kartu Keluarga Asli'),
(2, 'Surat Pengantar RT/RW'),
(3, 'Scan Buku Nikah / Akta Perkawinan'),
(4, 'Surat Keterangan Lahir RS/Bidan'),
(5, 'Surat Keterangan Kematian Kelurahan');

-- --------------------------------------------------------

--
-- Table structure for table `jenis_layanan`
--

CREATE TABLE `jenis_layanan` (
  `id_layanan` int(11) NOT NULL,
  `nama_layanan` varchar(100) NOT NULL,
  `deskripsi` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `jenis_layanan`
--

INSERT INTO `jenis_layanan` (`id_layanan`, `nama_layanan`, `deskripsi`) VALUES
(1, 'Cetak KTP-el Baru', 'Perekaman dan pencetakan KTP elektronik baru'),
(2, 'Pembaruan Kartu Keluarga', 'Perubahan elemen data atau penambahan anggota KK'),
(3, 'Penerbitan Akta Kelahiran', 'Pencatatan sipil kelahiran penduduk baru'),
(4, 'Penerbitan Akta Kematian', 'Pencatatan sipil peristiwa kematian'),
(5, 'Surat Pindah Datang (SKPWNI)', 'Pengurusan perpindahan domisili antar wilayah');

-- --------------------------------------------------------

--
-- Table structure for table `kartu_keluarga`
--

CREATE TABLE `kartu_keluarga` (
  `id_kk` int(11) NOT NULL,
  `nomor_kk` varchar(16) NOT NULL,
  `id_alamat` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kartu_keluarga`
--

INSERT INTO `kartu_keluarga` (`id_kk`, `nomor_kk`, `id_alamat`) VALUES
(1, '3578010101100001', 1),
(2, '3578010202120002', 2),
(3, '3578020303150003', 3),
(4, '3578030404180004', 4),
(5, '3578050505200005', 5),
(6, '9999000000000006', 6),
(7, '9999000000000007', 7),
(8, '9999000000000008', 8),
(9, '9999000000000009', 9),
(10, '9999000000000010', 10);

-- --------------------------------------------------------

--
-- Table structure for table `penduduk`
--

CREATE TABLE `penduduk` (
  `id_penduduk` int(11) NOT NULL,
  `nik` varchar(16) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `tanggal_lahir` date NOT NULL,
  `jenis_kelamin` varchar(15) NOT NULL,
  `id_kk` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `penduduk`
--

INSERT INTO `penduduk` (`id_penduduk`, `nik`, `nama`, `tanggal_lahir`, `jenis_kelamin`, `id_kk`) VALUES
(1, '3578011205950001', 'Ahmad Fauzi', '1995-05-12', 'Laki-laki', 1),
(2, '3578014508980002', 'Siti Rahmawati', '1998-08-05', 'Perempuan', 1),
(3, '3578012011900003', 'Budi Santoso', '1990-11-20', 'Laki-laki', 2),
(4, '3578026203000004', 'Dewi Lestari', '2000-03-22', 'Perempuan', 3),
(5, '3578031007880005', 'Eko Prasetyo', '1988-07-10', 'Laki-laki', 4),
(6, '3578035409960006', 'Fitri Handayani', '1996-09-14', 'Perempuan', 4),
(7, '3578051504850007', 'Joko Susilo', '1985-04-15', 'Laki-laki', 5),
(8, '3578055106970008', 'Kartika Sari', '1997-06-11', 'Perempuan', 5),
(9, '0000000000000009', 'Rizky Pratama', '1999-02-14', 'Laki-laki', 6),
(10, '0000000000000010', 'Aulia Safitri', '2001-07-21', 'Perempuan', 7),
(11, '0000000000000011', 'Dian Permata', '1997-04-09', 'Perempuan', 8),
(12, '0000000000000012', 'Fajar Ramadhan', '1995-12-17', 'Laki-laki', 9),
(13, '0000000000000013', 'Nadia Amelia', '2000-09-03', 'Perempuan', 10);

-- --------------------------------------------------------

--
-- Table structure for table `permohonan`
--

CREATE TABLE `permohonan` (
  `id_permohonan` int(11) NOT NULL,
  `id_penduduk` int(11) NOT NULL,
  `id_layanan` int(11) NOT NULL,
  `id_petugas` int(11) NOT NULL,
  `tanggal_pengajuan` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `permohonan`
--

INSERT INTO `permohonan` (`id_permohonan`, `id_penduduk`, `id_layanan`, `id_petugas`, `tanggal_pengajuan`) VALUES
(1, 1, 1, 2, '2026-11-01'),
(2, 2, 2, 4, '2026-11-02'),
(3, 3, 3, 3, '2026-11-03'),
(4, 4, 1, 2, '2026-11-04'),
(5, 5, 5, 1, '2026-11-05'),
(6, 6, 3, 3, '2026-11-06'),
(7, 7, 2, 4, '2026-11-07'),
(8, 8, 1, 2, '2026-11-08'),
(9, 1, 2, 4, '2026-11-09'),
(10, 3, 5, 1, '2026-11-10'),
(11, 4, 2, 4, '2026-11-11'),
(12, 5, 4, 3, '2026-11-12'),
(13, 6, 1, 2, '2026-11-13'),
(14, 7, 3, 3, '2026-11-14'),
(15, 8, 2, 4, '2026-11-15'),
(16, 9, 1, 2, '2026-11-16'),
(17, 10, 2, 4, '2026-11-17'),
(18, 11, 3, 3, '2026-11-18'),
(19, 12, 4, 3, '2026-11-19'),
(20, 13, 5, 1, '2026-11-20');

-- --------------------------------------------------------

--
-- Table structure for table `petugas`
--

CREATE TABLE `petugas` (
  `id_petugas` int(11) NOT NULL,
  `nama_petugas` varchar(100) NOT NULL,
  `jabatan` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `petugas`
--

INSERT INTO `petugas` (`id_petugas`, `nama_petugas`, `jabatan`) VALUES
(1, 'Drs. Bambang Sutrisno', 'Kepala Seksi Pelayanan'),
(2, 'Rina Wulandari, S.Kom', 'Operator Verifikator KTP'),
(3, 'Dimas Anggara, S.AP', 'Operator Verifikator Akta'),
(4, 'Nadia Putri, A.Md', 'Petugas Loket KK');

-- --------------------------------------------------------

--
-- Table structure for table `petugas_layanan`
--

CREATE TABLE `petugas_layanan` (
  `id_petugas` int(11) NOT NULL,
  `id_layanan` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `petugas_layanan`
--

INSERT INTO `petugas_layanan` (`id_petugas`, `id_layanan`) VALUES
(1, 5),
(2, 1),
(3, 3),
(3, 4),
(4, 2);

-- --------------------------------------------------------

--
-- Table structure for table `status_permohonan`
--

CREATE TABLE `status_permohonan` (
  `id_status` int(11) NOT NULL,
  `id_permohonan` int(11) NOT NULL,
  `status` varchar(50) NOT NULL,
  `tanggal_status` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `status_permohonan`
--

INSERT INTO `status_permohonan` (`id_status`, `id_permohonan`, `status`, `tanggal_status`) VALUES
(1, 1, 'Diajukan', '2026-11-01'),
(2, 1, 'Selesai', '2026-11-03'),
(3, 2, 'Selesai', '2026-11-04'),
(4, 3, 'Selesai', '2026-11-07'),
(5, 4, 'Diproses', '2026-11-05'),
(6, 5, 'Selesai', '2026-11-09'),
(7, 6, 'Ditolak', '2026-11-07'),
(8, 7, 'Selesai', '2026-11-09'),
(9, 8, 'Selesai', '2026-11-11'),
(10, 9, 'Menunggu Verifikasi', '2026-11-09'),
(11, 10, 'Diproses', '2026-11-11'),
(12, 11, 'Selesai', '2026-11-13'),
(13, 12, 'Menunggu Verifikasi', '2026-11-12'),
(14, 13, 'Selesai', '2026-11-15'),
(15, 14, 'Diproses', '2026-11-15'),
(16, 15, 'Menunggu Verifikasi', '2026-11-15'),
(17, 16, 'Diajukan', '2026-11-16'),
(18, 17, 'Diproses', '2026-11-18'),
(19, 18, 'Selesai', '2026-11-20'),
(20, 19, 'Menunggu Verifikasi', '2026-11-19'),
(21, 20, 'Ditolak', '2026-11-21');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `alamat`
--
ALTER TABLE `alamat`
  ADD PRIMARY KEY (`id_alamat`);

--
-- Indexes for table `berkas_permohonan`
--
ALTER TABLE `berkas_permohonan`
  ADD PRIMARY KEY (`id_berkas`),
  ADD KEY `id_permohonan` (`id_permohonan`),
  ADD KEY `id_persyaratan` (`id_persyaratan`);

--
-- Indexes for table `dokumen_kependudukan`
--
ALTER TABLE `dokumen_kependudukan`
  ADD PRIMARY KEY (`id_dokumen`),
  ADD UNIQUE KEY `nomor_dokumen` (`nomor_dokumen`),
  ADD KEY `id_permohonan` (`id_permohonan`);

--
-- Indexes for table `dokumen_persyaratan`
--
ALTER TABLE `dokumen_persyaratan`
  ADD PRIMARY KEY (`id_persyaratan`);

--
-- Indexes for table `jenis_layanan`
--
ALTER TABLE `jenis_layanan`
  ADD PRIMARY KEY (`id_layanan`);

--
-- Indexes for table `kartu_keluarga`
--
ALTER TABLE `kartu_keluarga`
  ADD PRIMARY KEY (`id_kk`),
  ADD UNIQUE KEY `nomor_kk` (`nomor_kk`),
  ADD KEY `id_alamat` (`id_alamat`);

--
-- Indexes for table `penduduk`
--
ALTER TABLE `penduduk`
  ADD PRIMARY KEY (`id_penduduk`),
  ADD UNIQUE KEY `nik` (`nik`),
  ADD KEY `id_kk` (`id_kk`);

--
-- Indexes for table `permohonan`
--
ALTER TABLE `permohonan`
  ADD PRIMARY KEY (`id_permohonan`),
  ADD KEY `id_penduduk` (`id_penduduk`),
  ADD KEY `id_layanan` (`id_layanan`),
  ADD KEY `id_petugas` (`id_petugas`);

--
-- Indexes for table `petugas`
--
ALTER TABLE `petugas`
  ADD PRIMARY KEY (`id_petugas`);

--
-- Indexes for table `petugas_layanan`
--
ALTER TABLE `petugas_layanan`
  ADD PRIMARY KEY (`id_petugas`,`id_layanan`),
  ADD KEY `id_layanan` (`id_layanan`);

--
-- Indexes for table `status_permohonan`
--
ALTER TABLE `status_permohonan`
  ADD PRIMARY KEY (`id_status`),
  ADD KEY `id_permohonan` (`id_permohonan`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `alamat`
--
ALTER TABLE `alamat`
  MODIFY `id_alamat` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `berkas_permohonan`
--
ALTER TABLE `berkas_permohonan`
  MODIFY `id_berkas` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `dokumen_kependudukan`
--
ALTER TABLE `dokumen_kependudukan`
  MODIFY `id_dokumen` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `dokumen_persyaratan`
--
ALTER TABLE `dokumen_persyaratan`
  MODIFY `id_persyaratan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `jenis_layanan`
--
ALTER TABLE `jenis_layanan`
  MODIFY `id_layanan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `kartu_keluarga`
--
ALTER TABLE `kartu_keluarga`
  MODIFY `id_kk` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `penduduk`
--
ALTER TABLE `penduduk`
  MODIFY `id_penduduk` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `permohonan`
--
ALTER TABLE `permohonan`
  MODIFY `id_permohonan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `petugas`
--
ALTER TABLE `petugas`
  MODIFY `id_petugas` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `status_permohonan`
--
ALTER TABLE `status_permohonan`
  MODIFY `id_status` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `berkas_permohonan`
--
ALTER TABLE `berkas_permohonan`
  ADD CONSTRAINT `berkas_permohonan_ibfk_1` FOREIGN KEY (`id_permohonan`) REFERENCES `permohonan` (`id_permohonan`),
  ADD CONSTRAINT `berkas_permohonan_ibfk_2` FOREIGN KEY (`id_persyaratan`) REFERENCES `dokumen_persyaratan` (`id_persyaratan`);

--
-- Constraints for table `dokumen_kependudukan`
--
ALTER TABLE `dokumen_kependudukan`
  ADD CONSTRAINT `dokumen_kependudukan_ibfk_1` FOREIGN KEY (`id_permohonan`) REFERENCES `permohonan` (`id_permohonan`);

--
-- Constraints for table `kartu_keluarga`
--
ALTER TABLE `kartu_keluarga`
  ADD CONSTRAINT `kartu_keluarga_ibfk_1` FOREIGN KEY (`id_alamat`) REFERENCES `alamat` (`id_alamat`);

--
-- Constraints for table `penduduk`
--
ALTER TABLE `penduduk`
  ADD CONSTRAINT `penduduk_ibfk_1` FOREIGN KEY (`id_kk`) REFERENCES `kartu_keluarga` (`id_kk`);

--
-- Constraints for table `permohonan`
--
ALTER TABLE `permohonan`
  ADD CONSTRAINT `permohonan_ibfk_1` FOREIGN KEY (`id_penduduk`) REFERENCES `penduduk` (`id_penduduk`),
  ADD CONSTRAINT `permohonan_ibfk_2` FOREIGN KEY (`id_layanan`) REFERENCES `jenis_layanan` (`id_layanan`),
  ADD CONSTRAINT `permohonan_ibfk_3` FOREIGN KEY (`id_petugas`) REFERENCES `petugas` (`id_petugas`);

--
-- Constraints for table `petugas_layanan`
--
ALTER TABLE `petugas_layanan`
  ADD CONSTRAINT `petugas_layanan_ibfk_1` FOREIGN KEY (`id_petugas`) REFERENCES `petugas` (`id_petugas`) ON DELETE CASCADE,
  ADD CONSTRAINT `petugas_layanan_ibfk_2` FOREIGN KEY (`id_layanan`) REFERENCES `jenis_layanan` (`id_layanan`) ON DELETE CASCADE;

--
-- Constraints for table `status_permohonan`
--
ALTER TABLE `status_permohonan`
  ADD CONSTRAINT `status_permohonan_ibfk_1` FOREIGN KEY (`id_permohonan`) REFERENCES `permohonan` (`id_permohonan`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
