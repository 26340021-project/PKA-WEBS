-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 04 Des 2026 pada 04.44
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
-- Database: `pka_careers`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `applications`
--

CREATE TABLE `applications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `career_listing_id` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'submitted',
  `cover_letter` text NOT NULL,
  `resume_path` varchar(255) NOT NULL,
  `match_score` tinyint(3) UNSIGNED DEFAULT NULL,
  `matched_skills` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`matched_skills`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `application_messages`
--

CREATE TABLE `application_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `application_id` bigint(20) UNSIGNED NOT NULL,
  `sender_id` bigint(20) UNSIGNED NOT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `candidate_profiles`
--

CREATE TABLE `candidate_profiles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `phone` varchar(32) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `headline` varchar(255) DEFAULT NULL,
  `summary` text DEFAULT NULL,
  `skills` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`skills`)),
  `experience` text DEFAULT NULL,
  `education` text DEFAULT NULL,
  `cv_file_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `birth_place` text DEFAULT NULL,
  `birth_date` text DEFAULT NULL,
  `nik` text DEFAULT NULL,
  `address` text DEFAULT NULL,
  `gender` text DEFAULT NULL,
  `last_education` varchar(120) DEFAULT NULL,
  `major` varchar(160) DEFAULT NULL,
  `graduation_year` smallint(5) UNSIGNED DEFAULT NULL,
  `work_history` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`work_history`)),
  `mother_name` text DEFAULT NULL,
  `emergency_contact_name` text DEFAULT NULL,
  `emergency_contact_phone` text DEFAULT NULL,
  `emergency_contact_address` text DEFAULT NULL,
  `ktp_file_path` varchar(255) DEFAULT NULL,
  `diploma_file_path` varchar(255) DEFAULT NULL,
  `certificate_file_path` varchar(255) DEFAULT NULL,
  `other_file_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `candidate_profiles`
--

INSERT INTO `candidate_profiles` (`id`, `user_id`, `phone`, `location`, `headline`, `summary`, `skills`, `experience`, `education`, `cv_file_path`, `created_at`, `updated_at`, `photo_path`, `birth_place`, `birth_date`, `nik`, `address`, `gender`, `last_education`, `major`, `graduation_year`, `work_history`, `mother_name`, `emergency_contact_name`, `emergency_contact_phone`, `emergency_contact_address`, `ktp_file_path`, `diploma_file_path`, `certificate_file_path`, `other_file_path`) VALUES
(1, 2, '628999940070', 'SEMARANG', 'Staff Admin 2 tahun', 'kerja cerdas', '[]', NULL, NULL, NULL, '2026-12-02 10:34:45', '2026-12-02 10:34:45', 'candidate-photos/ocLtBkXcMSpjLQnKvlUpDkx1AK27xPveN5URzv8H.jpg', 'eyJpdiI6Ik41bTI2M1JzTkJGWWFVN0hZd3diTVE9PSIsInZhbHVlIjoiRjJ2VE1CaUZ0b2w3ZWk5RVA1Sm5qdz09IiwibWFjIjoiNDc4ZmFhM2YyYWY3OTIzNzU0OWU5ODE3YmFkMDllYTFiOTA1M2FmY2VlNDE5ZThiN2RmNzViYTk3OTEwNTc0OSIsInRhZyI6IiJ9', 'eyJpdiI6InNiZi96YUI1SHQzMnNLUGVFUUpzL2c9PSIsInZhbHVlIjoiOEl2UERKT3JiS0ppMWkzK0ZHdDRqUT09IiwibWFjIjoiYmUzMTJkMTkyOTI5YTIwM2FjZWM1ODJlMzk0YTk2NmY2OGI1NjkwYzBkY2M2Y2E2MWUzNGI0ZDFmY2E0M2E2YiIsInRhZyI6IiJ9', 'eyJpdiI6IjJhb1JXdnloTUNvLzdoK01aQmtnS2c9PSIsInZhbHVlIjoiQUE5bWRSWWlJU0t6d0MwMnZTWkI1SHBDZWl0QWxCTmRxOEtDaENDbUxEND0iLCJtYWMiOiI3MTFiZTRjYmVkZDhmNjE0MmI2NmYzMzEyMTEwNWYxNzBmMzhjNWI5ODFlNWVjNTBmN2VhNjU2NjI4NDBiNTI2IiwidGFnIjoiIn0=', 'eyJpdiI6IjF5djc5V0lwYmhKNUxoOVQxb3hMQWc9PSIsInZhbHVlIjoiK24yVXZLK1RJMWI0RDJjeFhicHhOOVUyVmNpdkVqblN6SGI4S0lPTnpzMD0iLCJtYWMiOiJlNGRkNmY4ZDlmMTFmMjBlMDI5NjRkNWM0MTAyNjZjMGQ5NTU5ZWQ1MTQ3MTliMWZjZWEzOGUyMDA5NjU4YmFmIiwidGFnIjoiIn0=', 'eyJpdiI6InlMUTNEVWlTNHRsTW04QTRCMWxia2c9PSIsInZhbHVlIjoieU1OemhLK3l1MHRSR2xZK1llVllFUT09IiwibWFjIjoiNDM3MWYyN2M1ODg1NjAyZWU0ZjY1MGIwYjQ4YWVhYWVjYmE2MDYyMmFiY2U2MTFiOWU2M2I2OWRiNjVkMDRkNSIsInRhZyI6IiJ9', 'SMK', 'REKAYASA PERANGKAT LUNAK', 2020, '[]', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `career_listings`
--

CREATE TABLE `career_listings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `slug` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `department` varchar(255) NOT NULL,
  `location` varchar(255) NOT NULL,
  `employment_type` varchar(255) NOT NULL,
  `workplace_mode` varchar(255) NOT NULL DEFAULT 'On-site',
  `salary_min` bigint(20) UNSIGNED DEFAULT NULL,
  `salary_max` bigint(20) UNSIGNED DEFAULT NULL,
  `description` text NOT NULL,
  `requirements` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`requirements`)),
  `responsibilities` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`responsibilities`)),
  `matching_skills` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`matching_skills`)),
  `deadline` date DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'draft',
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `is_sample` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `career_listings`
--

INSERT INTO `career_listings` (`id`, `slug`, `title`, `department`, `location`, `employment_type`, `workplace_mode`, `salary_min`, `salary_max`, `description`, `requirements`, `responsibilities`, `matching_skills`, `deadline`, `status`, `is_featured`, `is_sample`, `created_at`, `updated_at`, `image_path`) VALUES
(1, 'staff-administrasi-demo', 'Staff Administrasi', 'Administrasi', 'Semarang, Jawa Tengah', 'Full-time', 'On-site', NULL, NULL, 'Contoh posisi untuk pratinjau portal. Peran ini membantu memastikan dokumentasi dan administrasi operasional berjalan teratur. Silakan ganti uraian ini dengan informasi resmi sebelum website dipublikasikan.', '[\"Pendidikan minimal SMA\\/SMK atau sederajat\",\"Mampu menggunakan Microsoft Excel dan aplikasi perkantoran\",\"Teliti, terorganisir, dan komunikatif\"]', '[\"Mengelola dokumen dan data administrasi\",\"Membantu penyusunan laporan rutin\",\"Berkoordinasi dengan tim terkait\"]', '[\"Administrasi\",\"Microsoft Excel\",\"Pengelolaan dokumen\",\"Komunikasi\",\"Ketelitian\"]', '2026-12-31', 'draft', 1, 1, '2026-12-01 06:24:53', '2026-12-01 08:35:17', NULL),
(2, 'staf-operasional-demo', 'Staf Operasional', 'Operasional', 'Semarang, Jawa Tengah', 'Full-time', 'On-site', NULL, NULL, 'Contoh posisi untuk pratinjau portal. Peran ini mendukung koordinasi kegiatan operasional harian dan pencatatan proses kerja. Detail pekerjaan ini bukan informasi rekrutmen resmi.', '[\"Mampu berkomunikasi dan bekerja sama dalam tim\",\"Mampu membuat pencatatan kerja yang rapi\",\"Bersedia bekerja di area Semarang\"]', '[\"Membantu koordinasi kegiatan operasional\",\"Menyusun catatan dan laporan kegiatan\",\"Menjaga komunikasi antarbagian\"]', '[\"Operasional\",\"Koordinasi\",\"Komunikasi\",\"Pencatatan\",\"Kerja tim\"]', '2026-12-31', 'draft', 0, 1, '2026-12-01 06:24:53', '2026-12-01 08:35:17', NULL),
(3, 'customer-service-demo', 'Customer Service', 'Layanan Pelanggan', 'Semarang, Jawa Tengah', 'Contract', 'On-site', NULL, NULL, 'Contoh posisi untuk pratinjau portal. Peran ini berfokus pada komunikasi yang ramah dan tindak lanjut pertanyaan pelanggan. Silakan sesuaikan dengan kebutuhan rekrutmen perusahaan.', '[\"Komunikatif dan berorientasi pada layanan\",\"Mampu menangani pertanyaan dengan sopan\",\"Mampu menggunakan aplikasi perkantoran dasar\"]', '[\"Menanggapi pertanyaan dan kebutuhan pelanggan\",\"Mencatat permintaan serta tindak lanjut\",\"Berkoordinasi untuk menyelesaikan kendala\"]', '[\"Customer service\",\"Komunikasi\",\"Microsoft Office\",\"Penanganan pelanggan\",\"Administrasi\"]', '2026-12-31', 'draft', 0, 1, '2026-12-01 06:24:53', '2026-12-01 08:35:17', NULL),
(4, 'spv-produksi', 'SPV Produksi', 'Produksi Farmasi', 'Semarang', 'Full-time', 'On-site', NULL, NULL, 'SPV Produksi untuk penempatan di Semarang. Posisi ini mensyaratkan pendidikan D3/S1 Farmasi atau Kimia, pengalaman minimal 1 tahun di bidang farmasi, serta kesediaan bekerja dalam 3 shift. Tanggung jawab rinci akan dikonfirmasi saat proses seleksi.', '[\"Pria atau wanita.\",\"Pendidikan minimal D3\\/S1 Farmasi atau Kimia.\",\"Memiliki pengalaman di bidang farmasi minimal 1 tahun.\",\"Bersedia bekerja dalam 3 shift.\",\"Bersedia ditempatkan di Semarang.\"]', '[\"Rincian tanggung jawab dan target posisi akan dijelaskan pada tahap seleksi.\"]', '[\"Farmasi\",\"Kimia\",\"Produksi\",\"Kepemimpinan\"]', NULL, 'published', 0, 0, '2026-12-01 08:35:17', '2026-12-01 08:35:17', 'images/jobs/farmasi-positions.jpeg'),
(5, 'analis-qc', 'Analis QC', 'Quality Control', 'Semarang', 'Full-time', 'On-site', NULL, NULL, 'Analis QC untuk penempatan di Semarang. Posisi ini mensyaratkan pendidikan D3/S1 Farmasi atau Kimia, pengalaman minimal 1 tahun di bidang farmasi, serta kesediaan bekerja dalam 3 shift. Tanggung jawab rinci akan dikonfirmasi saat proses seleksi.', '[\"Pria atau wanita.\",\"Pendidikan minimal D3\\/S1 Farmasi atau Kimia.\",\"Memiliki pengalaman di bidang farmasi minimal 1 tahun.\",\"Bersedia bekerja dalam 3 shift.\",\"Bersedia ditempatkan di Semarang.\"]', '[\"Rincian tanggung jawab dan target posisi akan dijelaskan pada tahap seleksi.\"]', '[\"Farmasi\",\"Kimia\",\"Quality Control\",\"Analisis\"]', NULL, 'published', 0, 0, '2026-12-01 08:35:17', '2026-12-01 08:35:17', 'images/jobs/farmasi-positions.jpeg'),
(6, 'ipqa', 'IPQA', 'Quality Assurance', 'Semarang', 'Full-time', 'On-site', NULL, NULL, 'IPQA untuk penempatan di Semarang. Posisi ini mensyaratkan pendidikan D3/S1 Farmasi atau Kimia, pengalaman minimal 1 tahun di bidang farmasi, serta kesediaan bekerja dalam 3 shift. Tanggung jawab rinci akan dikonfirmasi saat proses seleksi.', '[\"Pria atau wanita.\",\"Pendidikan minimal D3\\/S1 Farmasi atau Kimia.\",\"Memiliki pengalaman di bidang farmasi minimal 1 tahun.\",\"Bersedia bekerja dalam 3 shift.\",\"Bersedia ditempatkan di Semarang.\"]', '[\"Rincian tanggung jawab dan target posisi akan dijelaskan pada tahap seleksi.\"]', '[\"Farmasi\",\"Kimia\",\"IPQA\",\"Quality Assurance\"]', NULL, 'published', 0, 0, '2026-12-01 08:35:17', '2026-12-01 08:35:17', 'images/jobs/farmasi-positions.jpeg'),
(7, 'maintenance-farmasi', 'Maintenance', 'Maintenance', 'Semarang', 'Full-time', 'On-site', NULL, NULL, 'Maintenance untuk penempatan di Semarang. Posisi ini mensyaratkan pendidikan SMK Mesin atau SMK Farmasi, pengalaman minimal 1 tahun di bidang farmasi, serta kesediaan bekerja dalam 3 shift. Tanggung jawab rinci akan dikonfirmasi saat proses seleksi.', '[\"Pria atau wanita.\",\"Pendidikan minimal SMK Mesin atau SMK Farmasi.\",\"Memiliki pengalaman di bidang farmasi minimal 1 tahun.\",\"Bersedia bekerja dalam 3 shift.\",\"Bersedia ditempatkan di Semarang.\"]', '[\"Rincian tanggung jawab dan target posisi akan dijelaskan pada tahap seleksi.\"]', '[\"Maintenance\",\"Mesin\",\"Farmasi\"]', NULL, 'published', 0, 0, '2026-12-01 08:35:17', '2026-12-01 08:35:17', 'images/jobs/farmasi-positions.jpeg'),
(8, 'operator-granulasi', 'Operator Granulasi', 'Produksi Farmasi', 'Semarang', 'Full-time', 'On-site', NULL, NULL, 'Operator Granulasi untuk penempatan di Semarang. Posisi ini mensyaratkan pendidikan SMK Mesin atau SMK Farmasi, pengalaman minimal 1 tahun di bidang farmasi, serta kesediaan bekerja dalam 3 shift. Tanggung jawab rinci akan dikonfirmasi saat proses seleksi.', '[\"Pria atau wanita.\",\"Pendidikan minimal SMK Mesin atau SMK Farmasi.\",\"Memiliki pengalaman di bidang farmasi minimal 1 tahun.\",\"Bersedia bekerja dalam 3 shift.\",\"Bersedia ditempatkan di Semarang.\"]', '[\"Rincian tanggung jawab dan target posisi akan dijelaskan pada tahap seleksi.\"]', '[\"Granulasi\",\"Mesin\",\"Farmasi\",\"Produksi\"]', NULL, 'published', 0, 0, '2026-12-01 08:35:17', '2026-12-01 08:35:17', 'images/jobs/farmasi-positions.jpeg'),
(9, 'operator-kemas', 'Operator Kemas', 'Produksi Farmasi', 'Semarang', 'Full-time', 'On-site', NULL, NULL, 'Operator Kemas untuk penempatan di Semarang. Posisi ini mensyaratkan pendidikan SMK Mesin atau SMK Farmasi, pengalaman minimal 1 tahun di bidang farmasi, serta kesediaan bekerja dalam 3 shift. Tanggung jawab rinci akan dikonfirmasi saat proses seleksi.', '[\"Pria atau wanita.\",\"Pendidikan minimal SMK Mesin atau SMK Farmasi.\",\"Memiliki pengalaman di bidang farmasi minimal 1 tahun.\",\"Bersedia bekerja dalam 3 shift.\",\"Bersedia ditempatkan di Semarang.\"]', '[\"Rincian tanggung jawab dan target posisi akan dijelaskan pada tahap seleksi.\"]', '[\"Pengemasan\",\"Mesin\",\"Farmasi\",\"Produksi\"]', NULL, 'published', 0, 0, '2026-12-01 08:35:18', '2026-12-01 08:35:18', 'images/jobs/farmasi-positions.jpeg'),
(10, 'staff-administrasi-finance', 'Staff Administrasi & Finance', 'Administrasi & Finance', 'Semarang (Tambakaji)', 'Full-time', 'On-site', NULL, NULL, 'Mendukung pekerjaan administrasi dan finance perusahaan di Tambakaji, Semarang. Kualifikasi mencakup kemampuan Microsoft Excel dan Word serta pemahaman pencatatan transaksi, pengarsipan dokumen, dan administrasi keuangan.', '[\"Pendidikan minimal SMK; D3\\/S1 lebih diutamakan.\",\"Memiliki pengalaman di bidang administrasi\\/finance.\",\"Teliti, rapi, komunikatif, dan bertanggung jawab.\",\"Mampu mengoperasikan Microsoft Excel dan Word.\",\"Memahami pencatatan transaksi, pengarsipan dokumen, serta administrasi keuangan.\",\"Mampu bekerja sama dalam tim.\"]', '[\"Rincian tanggung jawab harian akan dikonfirmasi pada tahap seleksi.\"]', '[\"Administrasi\",\"Finance\",\"Microsoft Excel\",\"Microsoft Word\",\"Pencatatan transaksi\",\"Pengarsipan\"]', NULL, 'published', 0, 0, '2026-12-01 08:35:18', '2026-12-01 08:35:18', 'images/jobs/administrasi-finance.jpeg'),
(11, 'operator-sprayman', 'Operator Sprayman', 'Produksi Mebel', 'Semarang', 'Full-time', 'On-site', NULL, NULL, 'Operator Sprayman untuk penempatan di Semarang. Pengalaman kerja di bidang mebel minimal 1 tahun dibutuhkan; kemampuan setting dan mixing warna diutamakan.', '[\"Pria.\",\"Usia maksimal 45 tahun sesuai informasi pada poster.\",\"Diutamakan mampu melakukan setting dan mixing warna.\",\"Pengalaman di bidang mebel minimal 1 tahun.\",\"Bersedia ditempatkan di Semarang.\"]', '[\"Rincian tanggung jawab dan target posisi akan dijelaskan pada tahap seleksi.\"]', '[\"Sprayman\",\"Finishing\",\"Mixing warna\",\"Industri mebel\"]', NULL, 'published', 0, 0, '2026-12-01 08:35:18', '2026-12-01 08:35:18', 'images/jobs/operator-mebel.jpeg'),
(12, 'operator-sample-maker-finishing', 'Operator Sample Maker Finishing', 'Produksi Mebel', 'Semarang', 'Full-time', 'On-site', NULL, NULL, 'Operator Sample Maker Finishing untuk penempatan di Semarang. Pengalaman kerja di bidang mebel minimal 1 tahun dibutuhkan; kemampuan setting dan mixing warna diutamakan.', '[\"Pria.\",\"Usia maksimal 45 tahun sesuai informasi pada poster.\",\"Diutamakan mampu melakukan setting dan mixing warna.\",\"Pengalaman di bidang mebel minimal 1 tahun.\",\"Bersedia ditempatkan di Semarang.\"]', '[\"Rincian tanggung jawab dan target posisi akan dijelaskan pada tahap seleksi.\"]', '[\"Sample maker\",\"Finishing\",\"Setting warna\",\"Industri mebel\"]', NULL, 'published', 0, 0, '2026-12-01 08:35:18', '2026-12-01 08:35:18', 'images/jobs/operator-mebel.jpeg');

-- --------------------------------------------------------

--
-- Struktur dari tabel `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `job_recommendations`
--

CREATE TABLE `job_recommendations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `career_listing_id` bigint(20) UNSIGNED NOT NULL,
  `match_score` tinyint(3) UNSIGNED NOT NULL,
  `matched_skills` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`matched_skills`)),
  `missing_skills` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`missing_skills`)),
  `required_count` tinyint(3) UNSIGNED NOT NULL,
  `method` varchar(80) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_11_30_000001_create_career_listings_table', 1),
(5, '2026_11_30_000002_create_candidate_profiles_table', 1),
(6, '2026_11_30_000003_create_applications_table', 1),
(7, '2026_12_01_000001_add_role_to_users_table', 1),
(8, '2026_12_01_000002_create_application_messages_table', 1),
(9, '2026_12_01_000003_create_job_recommendations_table', 1),
(10, '2026_12_01_000004_add_candidate_account_status_and_photo', 2),
(11, '2026_12_01_000005_add_image_path_to_career_listings', 3),
(12, '2026_12_02_000001_add_employee_biodata_to_candidate_profiles', 4);

-- --------------------------------------------------------

--
-- Struktur dari tabel `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('Fqsc4hUJIkS6tda8dxaiT2sKuxs1hRVRQyfYC8aO', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.149.0 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiTkE5OFhxeUhBN252TkxLa25OUzBWMlUyaXVFNzA2TVVXN0lwbGZSRiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly9sb2NhbGhvc3QvUEtBV0VCUy9wdWJsaWMvbG9naW4iO3M6NToicm91dGUiO3M6NToibG9naW4iO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1796351795),
('OgJpsvd5Sd3OdmUX03R2ftfwbqTkDmye5fKkJpfG', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.149.0 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiYU95ZFB1SVZyY3V2b3lMeE56NXZvMWVuamR5WWZDdEhDdDc0azFNZSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly9sb2NhbGhvc3QvUEtBV0VCUy9wdWJsaWMvbG9naW4iO3M6NToicm91dGUiO3M6NToibG9naW4iO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1796351193),
('Tv2yYk8yCIpIQbL4tf8WIsngZSAfWIP6CY0Vv0Zx', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoibnV3S2t5Q2hPc05UcWk0RldvR2djNThYaThFYjhWY1ZUdmNBbGZQWCI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czozNToiaHR0cDovL2xvY2FsaG9zdC9QS0FXRUJTL3B1YmxpYy9ocmQiO31zOjk6Il9wcmV2aW91cyI7YToyOntzOjM6InVybCI7czozNzoiaHR0cDovL2xvY2FsaG9zdC9QS0FXRUJTL3B1YmxpYy9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1796351225),
('xBCP44yTIsYibr8d4uE47yrXhrp58RAhSVCJoBy1', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.149.0 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiYTlmTWNUYUNJYUZWSkR2a2Izd0VydE9Ud0tSaUIxb0NJOEZIN2QwdyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly9sb2NhbGhvc3QvUEtBV0VCUy9wdWJsaWMvbG9naW4iO3M6NToicm91dGUiO3M6NToibG9naW4iO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1796353331);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(255) NOT NULL DEFAULT 'candidate',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `role`, `remember_token`, `created_at`, `updated_at`, `is_active`) VALUES
(1, 'Admin HRD PKA', 'putrakusumaagung@gmail.com', NULL, '$2y$12$WXx.TvvmpR9EuHvj.Cdzjuf5iNs4h/miiOm/FmmFbHFLIUtuH5mC6', 'hrd', NULL, '2026-12-01 06:41:40', '2026-12-01 06:41:40', 1),
(2, 'ATIF NAUFAL HANDIKA', 'atifnaufalh@gmail.com', NULL, '$2y$12$OLzkoRYN9WLibWBU6XqcfeiU7x58bQMBotOWjNOH.jfZJy2fbzCzG', 'candidate', NULL, '2026-12-02 09:39:55', '2026-12-02 09:39:55', 1);

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `applications_user_id_career_listing_id_unique` (`user_id`,`career_listing_id`),
  ADD KEY `applications_career_listing_id_foreign` (`career_listing_id`),
  ADD KEY `applications_status_index` (`status`);

--
-- Indeks untuk tabel `application_messages`
--
ALTER TABLE `application_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `application_messages_sender_id_foreign` (`sender_id`),
  ADD KEY `application_messages_application_id_created_at_index` (`application_id`,`created_at`);

--
-- Indeks untuk tabel `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indeks untuk tabel `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indeks untuk tabel `candidate_profiles`
--
ALTER TABLE `candidate_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `candidate_profiles_user_id_unique` (`user_id`);

--
-- Indeks untuk tabel `career_listings`
--
ALTER TABLE `career_listings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `career_listings_slug_unique` (`slug`),
  ADD KEY `career_listings_status_index` (`status`);

--
-- Indeks untuk tabel `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indeks untuk tabel `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indeks untuk tabel `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `job_recommendations`
--
ALTER TABLE `job_recommendations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `job_recommendations_user_id_career_listing_id_unique` (`user_id`,`career_listing_id`),
  ADD KEY `job_recommendations_career_listing_id_foreign` (`career_listing_id`);

--
-- Indeks untuk tabel `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indeks untuk tabel `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD KEY `users_role_index` (`role`),
  ADD KEY `users_is_active_index` (`is_active`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `applications`
--
ALTER TABLE `applications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `application_messages`
--
ALTER TABLE `application_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `candidate_profiles`
--
ALTER TABLE `candidate_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `career_listings`
--
ALTER TABLE `career_listings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT untuk tabel `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `job_recommendations`
--
ALTER TABLE `job_recommendations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_career_listing_id_foreign` FOREIGN KEY (`career_listing_id`) REFERENCES `career_listings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `applications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `application_messages`
--
ALTER TABLE `application_messages`
  ADD CONSTRAINT `application_messages_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `application_messages_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `candidate_profiles`
--
ALTER TABLE `candidate_profiles`
  ADD CONSTRAINT `candidate_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `job_recommendations`
--
ALTER TABLE `job_recommendations`
  ADD CONSTRAINT `job_recommendations_career_listing_id_foreign` FOREIGN KEY (`career_listing_id`) REFERENCES `career_listings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `job_recommendations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
