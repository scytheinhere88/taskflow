-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Oct 08, 2025 at 08:55 AM
-- Server version: 10.11.11-MariaDB-ubu2204
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `task_cdnjshost`
--

-- --------------------------------------------------------

--
-- Table structure for table `broadcasts`
--

CREATE TABLE `broadcasts` (
  `id` int(11) NOT NULL,
  `message` text NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `goals`
--

CREATE TABLE `goals` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `target_value` int(11) NOT NULL,
  `progress_value` int(11) DEFAULT 0,
  `deadline` date NOT NULL,
  `status` enum('active','achieved','failed') DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `logs`
--

CREATE TABLE `logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `task_id` int(11) DEFAULT NULL,
  `subtask_id` int(11) DEFAULT NULL,
  `action` varchar(100) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `logs`
--

INSERT INTO `logs` (`id`, `user_id`, `task_id`, `subtask_id`, `action`, `details`, `created_at`) VALUES
(32, 3, NULL, NULL, 'delete_task', 'Deleted task: UP WP 35 biji', '2025-10-08 08:26:42'),
(45, 3, 5, NULL, 'task_created', 'Task \'Buat Tampilan Kapten\' created with 2 domains', '2025-10-08 08:31:18'),
(57, 5, 5, NULL, 'task_started', 'User started working on task', '2025-10-08 08:32:06'),
(58, 5, 5, 67, 'subtask_completed', 'Completed: lab.akuntansikeuangan.com', '2025-10-08 08:32:06'),
(59, 5, 5, NULL, 'task_completed', 'All domains completed', '2025-10-08 08:32:09'),
(60, 5, 5, 68, 'subtask_completed', 'Completed: www.bizzarropizzapalmbay.com', '2025-10-08 08:32:09'),
(61, 3, NULL, NULL, 'delete_task', 'Deleted task: up wp', '2025-10-08 08:34:10'),
(62, 3, 6, NULL, 'task_created', 'Task \'UP Sub Desa (ARIO CLONE)\' created with 45 domains', '2025-10-08 08:42:59'),
(63, 3, 6, NULL, 'task_updated', 'Task \'UP Sub Desa (ARIO CLONE)\' updated with 45 domains', '2025-10-08 08:48:36');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `from_user` int(11) NOT NULL,
  `to_user` int(11) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `from_user`, `to_user`, `message`, `is_read`, `created_at`) VALUES
(5, 3, NULL, 'topuy anjeng', 0, '2025-10-08 08:39:24');

-- --------------------------------------------------------

--
-- Table structure for table `performance_cache`
--

CREATE TABLE `performance_cache` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `week_start` date NOT NULL,
  `week_end` date NOT NULL,
  `total_tasks` int(11) DEFAULT 0,
  `completed_tasks` int(11) DEFAULT 0,
  `total_domains` int(11) DEFAULT 0,
  `completed_domains` int(11) DEFAULT 0,
  `avg_speed` float DEFAULT 0,
  `efficiency` float DEFAULT 0,
  `on_time_rate` float DEFAULT 0,
  `ai_rank` varchar(50) DEFAULT NULL,
  `ai_feedback` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `performance_cache`
--

INSERT INTO `performance_cache` (`id`, `user_id`, `week_start`, `week_end`, `total_tasks`, `completed_tasks`, `total_domains`, `completed_domains`, `avg_speed`, `efficiency`, `on_time_rate`, `ai_rank`, `ai_feedback`, `created_at`) VALUES
(3, 4, '2025-10-06', '2025-10-12', 1, 0, 13, 0, 0, 0, 0, '🧩 Needs Improvement', 'user, perlu perbaikan dalam stabilitas dan manajemen waktu. Fokus pada task prioritas dulu.', '2025-10-08 07:31:04'),
(4, 5, '2025-10-06', '2025-10-12', 1, 0, 1, 0, 0, 0, 0, '🧩 Needs Improvement', 'scythe, perlu perbaikan dalam stabilitas dan manajemen waktu. Fokus pada task prioritas dulu.', '2025-10-08 07:39:05'),
(5, 6, '2025-10-06', '2025-10-12', 1, 0, 1, 0, 0, 0, 0, '🧩 Needs Improvement', 'kacuak, perlu perbaikan dalam stabilitas dan manajemen waktu. Fokus pada task prioritas dulu.', '2025-10-08 07:53:43'),
(6, 7, '2025-10-06', '2025-10-12', 1, 0, 1, 0, 0, 0, 0, '🧩 Needs Improvement', 'topuy, perlu perbaikan dalam stabilitas dan manajemen waktu. Fokus pada task prioritas dulu.', '2025-10-08 07:53:43'),
(7, 8, '2025-10-06', '2025-10-12', 1, 0, 1, 0, 0, 0, 0, '🧩 Needs Improvement', 'malvin, perlu perbaikan dalam stabilitas dan manajemen waktu. Fokus pada task prioritas dulu.', '2025-10-08 07:53:43');

-- --------------------------------------------------------

--
-- Table structure for table `subtasks`
--

CREATE TABLE `subtasks` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `domain_name` varchar(255) NOT NULL,
  `is_done` tinyint(1) DEFAULT 0,
  `completed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subtasks`
--

INSERT INTO `subtasks` (`id`, `task_id`, `domain_name`, `is_done`, `completed_at`) VALUES
(14, 2, 'inspektoratmateng.com', 0, NULL),
(15, 2, 'inspektoratdkijakarta.com', 0, NULL),
(16, 2, 'inspektoratlamteng.com', 0, NULL),
(17, 2, 'inspektoratwajo.com', 0, NULL),
(18, 2, 'inspektoratdaerahkotim.com', 0, NULL),
(19, 2, 'inspektoratlebong.com', 0, NULL),
(20, 2, 'inspektoratkotabitung.com', 0, NULL),
(21, 2, 'inspektoratkabsupiori.com', 0, NULL),
(22, 2, 'inspektoratbengkuluprov.com', 0, NULL),
(23, 2, 'inspektoratbrebes.com', 0, NULL),
(24, 2, 'inspektoratprovmalut.com', 0, NULL),
(25, 2, 'inspektoratkabrokanhilir.com', 0, NULL),
(26, 2, 'inspektoratwajo.org', 0, NULL),
(67, 5, 'lab.akuntansikeuangan.com', 1, '2025-10-08 15:32:06'),
(68, 5, 'www.bizzarropizzapalmbay.com', 1, '2025-10-08 15:32:09'),
(114, 6, 'inf.desapangebatanbantarkawung.com (Informasi umum & pengumuman)', 0, NULL),
(115, 6, 'umkm.desapangebatanbantarkawung.com', 0, NULL),
(116, 6, 'wisata.desapangebatanbantarkawung.com', 0, NULL),
(117, 6, 'portal.desapangebatanbantarkawung.com', 0, NULL),
(118, 6, 'jdih.desapangebatanbantarkawung.com', 0, NULL),
(119, 6, 'inovasi.desapapagarang.com', 0, NULL),
(120, 6, 'desaapps.desapapagarang.com', 0, NULL),
(121, 6, 'bpd.desapapagarang.com (Badan Permusyawaratan Desa)', 0, NULL),
(122, 6, 'daily.desapapagarang.com', 0, NULL),
(123, 6, 'wisata.desapapagarang.com', 0, NULL),
(124, 6, 'bpd.desakalikatir.com (Badan Permusyawaratan Desa)', 0, NULL),
(125, 6, 'villagehub.desakalikatir.com', 0, NULL),
(126, 6, 'future.desakalikatir.com', 0, NULL),
(127, 6, 'program.desakalikatir.com', 0, NULL),
(128, 6, 'berita.desakalikatir.com', 0, NULL),
(129, 6, 'portal.bmdbalikpapan.id', 0, NULL),
(130, 6, 'csr.bmdbalikpapan.id', 0, NULL),
(131, 6, 'career.bmdbalikpapan.id', 0, NULL),
(132, 6, 'project.bmdbalikpapan.id', 0, NULL),
(133, 6, 'corporate.bmdbalikpapan.id', 0, NULL),
(134, 6, 'sid.bumdesaonline.id (sistem informasi desa)', 0, NULL),
(135, 6, 'hub.bumdesaonline.id', 0, NULL),
(136, 6, 'app.bumdesaonline.id', 0, NULL),
(137, 6, 'forum.bumdesaonline.id', 0, NULL),
(138, 6, 'berita.bumdesaonline.id', 0, NULL),
(139, 6, 'data.ilambedesa.id', 0, NULL),
(140, 6, 'blog.ilambedesa.id', 0, NULL),
(141, 6, 'agenda.ilambedesa.id', 0, NULL),
(142, 6, 'infopublik.ilambedesa.id', 0, NULL),
(143, 6, 'sk.ilambedesa.id (Surat Keputusan)', 0, NULL),
(144, 6, 'elearning.sistmikjabar22.id', 0, NULL),
(145, 6, 'pmb.sistmikjabar22.id (Penerimaan Mahasiswa Baru)', 0, NULL),
(146, 6, 'alumni.sistmikjabar22.id', 0, NULL),
(147, 6, 'research.sistmikjabar22.id', 0, NULL),
(148, 6, 'portal.sistmikjabar22.id', 0, NULL),
(149, 6, 'smart.lelehaodesa.id', 0, NULL),
(150, 6, 'ppid.lelehaodesa.id', 0, NULL),
(151, 6, 'regulasi.lelehaodesa.id', 0, NULL),
(152, 6, 'umkm.lelehaodesa.id', 0, NULL),
(153, 6, 'sid.lelehaodesa.id (sistem informasi desa)', 0, NULL),
(154, 6, 'budaya.kampungsuwung.org', 0, NULL),
(155, 6, 'cerita.kampungsuwung.org', 0, NULL),
(156, 6, 'eco.kampungsuwung.org', 0, NULL),
(157, 6, 'profil.kampungsuwung.org', 0, NULL),
(158, 6, 'sid.kampungsuwung.org', 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

CREATE TABLE `tasks` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `assigned_to` int(11) NOT NULL,
  `start_date` date DEFAULT curdate(),
  `deadline` date NOT NULL,
  `status` enum('new','ongoing','done') DEFAULT 'new',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tasks`
--

INSERT INTO `tasks` (`id`, `title`, `description`, `assigned_to`, `start_date`, `deadline`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(2, 'Tugas Dari Kapten', 'Buat tampilan HTML, buat agak gacor dan bagus', 6, '2025-10-08', '2025-10-11', 'new', 3, '2025-10-08 08:17:01', NULL),
(5, 'Buat Tampilan Kapten', 'buat tampilan dan page nya', 5, '2025-10-08', '2025-10-08', 'done', 3, '2025-10-08 08:31:18', '2025-10-08 08:32:09'),
(6, 'UP Sub Desa (ARIO CLONE)', 'Upload FIle Sub Desa Ario yg clone', 6, '2025-10-08', '2025-10-22', 'new', 3, '2025-10-08 08:42:59', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `email` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `email`, `is_active`, `created_at`) VALUES
(3, 'admin', '$2y$12$kHJuSQaGNHtUwcSIaVj4nOA9hvUIyyKGULdqSw0/zVJXhN0jJZDIS', 'admin', 'admin@taskflow.local', 1, '2025-10-08 07:22:08'),
(4, 'user', '$2y$10$bt/3zG2D8KucfZmnxZDGi.YOUq0XWzaXtbr.rGxi/fzjXQu.F7UIu', 'user', 'user@taskflow.local', 1, '2025-10-08 07:29:25'),
(5, 'scythe', '$2y$10$pbzyvzMfySUsMGLJobSUN.FP/vYucgla7WYn3X/XkM2x3vXHz1.3.', 'user', 'scythe@taskflow.local', 1, '2025-10-08 07:38:37'),
(6, 'kacuak', '$2y$10$SH.JdJihB/UyZPnPVll26ukF9iOPD/3wmLqL705aA5rdJAwGeTG2y', 'user', 'kacuak@taskflow.local', 1, '2025-10-08 07:51:56'),
(7, 'topuy', '$2y$10$tIO3hOwba.qfkZ6WDoyTtuaQQ7cr/0I7J3VPm4f786oqbJLkE6eTa', 'user', 'topuy@taskflow.local', 1, '2025-10-08 07:52:25'),
(8, 'malvin', '$2y$10$KxSylAxIWXwYm22AhNjKNeZw155w4c7u8pKFALb8MoNf/c4NBgEHu', 'user', 'malvin@taskflow.local', 1, '2025-10-08 07:52:45');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `broadcasts`
--
ALTER TABLE `broadcasts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `goals`
--
ALTER TABLE `goals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_deadline` (`deadline`);

--
-- Indexes for table `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_task_id` (`task_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `to_user` (`to_user`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_from_user` (`from_user`),
  ADD KEY `idx_is_read` (`is_read`);

--
-- Indexes for table `performance_cache`
--
ALTER TABLE `performance_cache`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_week` (`user_id`,`week_start`),
  ADD KEY `idx_user_week` (`user_id`,`week_start`),
  ADD KEY `idx_week` (`week_start`),
  ADD KEY `idx_efficiency` (`efficiency`);

--
-- Indexes for table `subtasks`
--
ALTER TABLE `subtasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_task_id` (`task_id`),
  ADD KEY `idx_is_done` (`is_done`),
  ADD KEY `idx_done_date` (`is_done`,`completed_at`);

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_assigned_to` (`assigned_to`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_deadline` (`deadline`),
  ADD KEY `idx_assigned_status` (`assigned_to`,`status`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_role` (`role`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `broadcasts`
--
ALTER TABLE `broadcasts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `goals`
--
ALTER TABLE `goals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `logs`
--
ALTER TABLE `logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=64;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `performance_cache`
--
ALTER TABLE `performance_cache`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `subtasks`
--
ALTER TABLE `subtasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=159;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `broadcasts`
--
ALTER TABLE `broadcasts`
  ADD CONSTRAINT `broadcasts_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `goals`
--
ALTER TABLE `goals`
  ADD CONSTRAINT `goals_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `logs`
--
ALTER TABLE `logs`
  ADD CONSTRAINT `logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `logs_ibfk_2` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`from_user`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`to_user`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `performance_cache`
--
ALTER TABLE `performance_cache`
  ADD CONSTRAINT `performance_cache_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subtasks`
--
ALTER TABLE `subtasks`
  ADD CONSTRAINT `subtasks_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tasks_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
