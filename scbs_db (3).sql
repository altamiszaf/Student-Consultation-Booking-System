-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 14 Des 2026 pada 02.00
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
-- Database: `scbs_db`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `bookings`
--

CREATE TABLE `bookings` (
  `booking_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `slot_id` int(10) UNSIGNED NOT NULL,
  `booking_reason` text NOT NULL,
  `status` enum('Pending','Approved','Rejected','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `active_slot_id` int(10) UNSIGNED GENERATED ALWAYS AS (case when `status` in ('Pending','Approved','Completed') then `slot_id` else NULL end) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `bookings`
--

INSERT INTO `bookings` (`booking_id`, `student_id`, `slot_id`, `booking_reason`, `status`, `created_at`, `updated_at`) VALUES
(1, 3, 2, 'Perbincangan mengenai FYP', 'Rejected', '2026-11-30 02:56:57', '2026-11-30 09:19:23'),
(4, 11, 5, 'lalala', 'Approved', '2026-12-07 09:34:17', '2026-12-07 09:35:05');

-- --------------------------------------------------------

--
-- Struktur dari tabel `consultation_slots`
--

CREATE TABLE `consultation_slots` (
  `slot_id` int(10) UNSIGNED NOT NULL,
  `lecturer_id` int(10) UNSIGNED NOT NULL,
  `consultation_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `consultation_type` enum('Face-to-Face','Online') NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `meeting_link` varchar(500) DEFAULT NULL,
  `availability_status` enum('Available','Unavailable') NOT NULL DEFAULT 'Available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data untuk tabel `consultation_slots`
--

INSERT INTO `consultation_slots` (`slot_id`, `lecturer_id`, `consultation_date`, `start_time`, `end_time`, `consultation_type`, `location`, `meeting_link`, `availability_status`, `created_at`) VALUES
(1, 7, '2026-11-30', '00:30:00', '22:35:00', 'Online', NULL, 'http://localhost/dashboard/SCBS/lecturer/create_slot.php', 'Available', '2026-11-30 02:35:57'),
(2, 7, '2026-11-30', '10:40:00', '11:00:00', 'Face-to-Face', 'DKG 4', NULL, 'Available', '2026-11-30 02:40:20'),
(5, 7, '2026-12-07', '18:33:00', '19:33:00', 'Face-to-Face', 'DKG 4', NULL, 'Available', '2026-12-07 09:33:28');

-- --------------------------------------------------------

--
-- Struktur dari tabel `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `notifications`
--

INSERT INTO `notifications` (`notification_id`, `user_id`, `message`, `is_read`, `created_at`) VALUES
(1, 7, 'New consultation request from MUHAMMAD ALWALEED ZAFRI BIN ISMARIZAL.', 1, '2026-11-30 02:56:57'),
(2, 7, 'New consultation request from NURUL NADEEA.', 0, '2026-11-30 09:16:30'),
(3, 3, 'Your consultation booking has been Rejected.', 0, '2026-11-30 09:19:23'),
(4, 9, 'Your consultation booking has been Rejected.', 0, '2026-11-30 09:19:34'),
(5, 7, 'New consultation request from MUHAMMAD ALWALEED ZAHIN BIN ISMARIZAL.', 0, '2026-12-07 01:07:53'),
(6, 10, 'Your consultation booking has been Rejected.', 0, '2026-12-07 01:29:55'),
(7, 7, 'New consultation request from ALYSSA ZAHRA BINTI ISMARIZAL.', 0, '2026-12-07 09:34:17'),
(8, 11, 'Your consultation booking has been Approved.', 0, '2026-12-07 09:35:05');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Student','Lecturer') NOT NULL,
  `student_id` varchar(30) DEFAULT NULL,
  `staff_id` varchar(30) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `School & Programme` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `password`, `role`, `student_id`, `staff_id`, `created_at`, `School & Programme`) VALUES
(1, 'Muhammad Student', 'student@scbs.com', 'Zafri123', 'Student', 'STU001', NULL, '2026-11-30 00:45:51', '0'),
(3, 'MUHAMMAD ALWALEED ZAFRI BIN ISMARIZAL', 'muhammad_altamis@soc.uum.edu.my', '$2y$10$2OazylhvFtItjE95mXEsWuXq8ygEVJH2h9KTwEIy98ygIVmLiawF2', 'Student', '298455', NULL, '2026-11-30 00:47:33', '0'),
(4, 'ANIQ RAIZAL', 'aniq_raizal@soc.uum.edu.my', '$2y$10$aGpHFu96WjRX88xuThfvJuC9uBeoywNYsX5jzPUdOEFJa2.R9/TLW', 'Student', '309706', NULL, '2026-11-30 01:28:01', '0'),
(6, 'Dr. Siti Aminah', 'siti@scbs.com', '$2y$10$aGpHFu96WjRX88xuThfvJuC9uBeoywNYsX5jzPUdOEFJa2.R9/TLW', 'Lecturer', NULL, 'STAFF003', '2026-11-30 02:14:42', '0'),
(7, 'Dr Faizal', 'faizal11@scbs.com', '$2y$10$2WcMU05WXCbtT6OyF76S0.AxrAuZuWBmaVxGblnjedk3Fdc7x82Hy', 'Lecturer', NULL, 'STAFF010', '2026-11-30 02:18:35', '0'),
(8, 'Dr. Ahmad Lecturer', 'alaa@scbs.com', '$2y$10$LwPOxbKhVRJ2m6nTqIhMI.j9q6JXnsC75vb8Z4LnTMDCnoFksezLS', 'Lecturer', NULL, 'STAFF633', '2026-11-30 02:30:53', '0'),
(9, 'NURUL NADEEA', 'nurul_nadeea@soc.uum.edu.my', '$2y$10$J4Dde5CEUGV3RjqKUhApGuWXWZvI.4klouZhy/xdNggnEKDCwvuoi', 'Student', '309613', NULL, '2026-11-30 09:14:28', '0'),
(10, 'MUHAMMAD ALWALEED ZAHIN BIN ISMARIZAL', 'muhammad_alwaleed@soc.uum.edu.my', '$2y$10$3hOu.hZraG8m5dz2dnWFXuRKpJDiNPKNE5FfRAmbqzxdn9IqHmIMS', 'Student', '309789', NULL, '2026-12-07 01:07:20', '0'),
(11, 'ALYSSA ZAHRA BINTI ISMARIZAL', 'alyssa_zahra@soc.uum.edu.my', '$2y$10$t/DiJfhKKhJ0YNgej0z0kuL4SArifYeqSJZYC73ZZnZU3/mHYuix.', 'Student', '309111', NULL, '2026-12-07 08:59:01', 'Accounting, Finance & Business | Bachelor of Marketing with Honours'),
(12, 'MUHAMMAD ALWALEED ZAHIN BIN ISMARIZAL', 'alwaleed_zahin@soc.uum.edu.my', '$2y$10$m2A1riKchAHO5BcM4fB0BuXo3TZa/9c4dMimXRmqj88/LTFFXzBsK', 'Student', '309909', NULL, '2026-12-09 03:32:38', 'Accounting, Finance & Business | Bachelor of Business Administration (Golf Management) with Honours');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`booking_id`),
  ADD UNIQUE KEY `uq_active_booking` (`active_slot_id`),
  ADD KEY `idx_student_booking` (`student_id`),
  ADD KEY `idx_booking_status` (`status`),
  ADD KEY `idx_booking_slot` (`slot_id`);

--
-- Indeks untuk tabel `consultation_slots`
--
ALTER TABLE `consultation_slots`
  ADD PRIMARY KEY (`slot_id`),
  ADD UNIQUE KEY `uq_lecturer_slot` (`lecturer_id`,`consultation_date`,`start_time`,`end_time`),
  ADD KEY `idx_lecturer_date` (`lecturer_id`,`consultation_date`),
  ADD KEY `idx_slot_availability` (`availability_status`,`consultation_date`);

--
-- Indeks untuk tabel `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `idx_user_notification` (`user_id`,`is_read`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `student_id` (`student_id`),
  ADD UNIQUE KEY `staff_id` (`staff_id`),
  ADD KEY `idx_user_role` (`role`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `bookings`
--
ALTER TABLE `bookings`
  MODIFY `booking_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `consultation_slots`
--
ALTER TABLE `consultation_slots`
  MODIFY `slot_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_booking_slot` FOREIGN KEY (`slot_id`) REFERENCES `consultation_slots` (`slot_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_booking_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `consultation_slots`
--
ALTER TABLE `consultation_slots`
  ADD CONSTRAINT `fk_slot_lecturer` FOREIGN KEY (`lecturer_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notification_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
