-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 28, 2026 at 05:56 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `klinik_gigi`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `table_name` varchar(50) DEFAULT NULL,
  `record_id` int(11) DEFAULT NULL,
  `old_values` text DEFAULT NULL,
  `new_values` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`id`, `user_id`, `action`, `table_name`, `record_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 'login', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 13:27:19'),
(2, 1, 'update', 'diseases', 23, '{\"disease_code\":\"iopiprtjr\",\"disease_name\":\"errrrrgwr\",\"is_active\":1}', '{\"disease_code\":\"iopiprtjr\",\"disease_name\":\"errrrrgwr EDY\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:32:01'),
(3, 1, 'toggle_status', 'diseases', 23, NULL, '{\"is_active\":false}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:32:14'),
(4, 1, 'toggle_status', 'diseases', 23, NULL, '{\"is_active\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:34:48'),
(5, 1, 'create', 'diseases', 29, NULL, '{\"disease_code\":\"adad\",\"disease_name\":\"TES\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:35:00'),
(6, 1, 'create', 'diseases', 30, NULL, '{\"disease_code\":\"fwqqfq\",\"disease_name\":\"TES11e\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:35:11'),
(7, 1, 'bulk_deactivate', 'diseases', 29, NULL, '{\"action\":\"deactivate\",\"ids\":[29,30,23],\"affected\":3}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:35:30'),
(8, 1, 'update', 'diseases', 29, '{\"disease_code\":\"adad\",\"disease_name\":\"TES\",\"is_active\":0}', '{\"disease_code\":\"adad\",\"disease_name\":\"TES qq\",\"is_active\":0}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:35:51'),
(9, 1, 'toggle_status', 'diseases', 29, NULL, '{\"is_active\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:35:54'),
(10, 1, 'delete', 'diseases', 29, NULL, '{\"deleted\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:35:59'),
(11, 1, 'create', 'diseases', 31, NULL, '{\"disease_code\":\"qwfqw\",\"disease_name\":\"q3wfq3\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:36:08'),
(12, 1, 'bulk_deactivate', 'diseases', 31, NULL, '{\"action\":\"deactivate\",\"ids\":[31],\"affected\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:36:41'),
(13, 1, 'bulk_delete', 'diseases', 30, NULL, '{\"action\":\"delete\",\"ids\":[30,23],\"affected\":2}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:36:55'),
(14, 1, 'delete', 'diseases', 31, NULL, '{\"deleted\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:37:09'),
(15, 1, 'create', 'diseases', 32, NULL, '{\"disease_code\":\"P015\",\"disease_name\":\"rqrqw\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:41:45'),
(16, 1, 'toggle_status', 'diseases', 32, NULL, '{\"is_active\":false}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:41:59'),
(17, 1, 'update', 'diseases', 32, '{\"disease_code\":\"P015\",\"disease_name\":\"rqrqw\",\"is_active\":0}', '{\"disease_code\":\"P015\",\"disease_name\":\"rqrqw TES\",\"is_active\":0}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:42:09'),
(18, 1, 'bulk_activate', 'diseases', 32, NULL, '{\"action\":\"activate\",\"ids\":[32],\"affected\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:42:16'),
(19, 1, 'delete', 'diseases', 32, NULL, '{\"deleted\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:42:22'),
(20, 1, 'create', 'diseases', 33, NULL, '{\"disease_code\":\"P015\",\"disease_name\":\"adad\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:50:24'),
(21, 1, 'toggle_status', 'diseases', 33, NULL, '{\"is_active\":false}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:50:34'),
(22, 1, 'bulk_deactivate', 'diseases', 33, NULL, '{\"action\":\"deactivate\",\"ids\":[33],\"affected\":0}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:50:44'),
(23, 1, 'bulk_delete', 'diseases', 33, NULL, '{\"action\":\"delete\",\"ids\":[33],\"affected\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:51:05'),
(24, 1, 'inline_edit', 'diseases', 1, NULL, '{\"field\":\"disease_name\",\"new_value\":\"Stomatitis (Sariawan)\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:54:25'),
(25, 1, 'inline_edit', 'diseases', 1, NULL, '{\"field\":\"disease_name\",\"new_value\":\"Stomatitis (Sariawan))\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:54:30'),
(26, 1, 'inline_edit', 'diseases', 1, NULL, '{\"field\":\"disease_name\",\"new_value\":\"Stomatitis (Sariawan)\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 03:54:33'),
(27, 1, 'inline_edit', 'diseases', 1, NULL, '{\"field\":\"disease_name\",\"new_value\":\"Stomatitis (Sariawan)q\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 04:03:26'),
(28, 1, 'inline_edit', 'diseases', 1, NULL, '{\"field\":\"disease_name\",\"new_value\":\"Stomatitis (Sariawan)\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 04:03:28'),
(29, 1, 'login', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 04:03:55'),
(30, 1, 'create', 'symptoms', 48, NULL, '{\"symptom_code\":\"G048\",\"symptom_name\":\"COBA\",\"symptom_type\":\"minor\",\"weight\":1,\"category\":\"umum\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 04:39:36'),
(31, 1, 'update', 'symptoms', 48, '{\"symptom_code\":\"G048\",\"symptom_name\":\"COBA\",\"symptom_type\":\"minor\",\"weight\":1,\"category\":\"umum\",\"is_active\":1}', '{\"symptom_code\":\"G048\",\"symptom_name\":\"COBA EDIT\",\"symptom_type\":\"minor\",\"weight\":1,\"category\":\"umum\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 04:39:52'),
(32, 1, 'toggle_status', 'symptoms', 48, NULL, '{\"is_active\":false}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 04:40:00'),
(33, 1, 'delete', 'symptoms', 48, NULL, '{\"deleted\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 04:40:33'),
(34, 1, 'inline_edit', 'rules', 1, NULL, '{\"field\":\"description\",\"new_value\":\"Stomatitis - luka putih + nyeri + demamm\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 07:45:17'),
(35, 1, 'update', 'rules', 1, '{\"rule_code\":\"R001\",\"disease_id\":1,\"description\":\"Stomatitis - luka putih + nyeri + demamm\",\"is_active\":1}', '{\"rule_code\":\"R001\",\"disease_id\":1,\"description\":\"Stomatitis - luka putih + nyeri + demam\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 07:45:23'),
(36, 1, 'toggle_status', 'rules', 1, NULL, '{\"is_active\":false}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 07:45:29'),
(37, 1, 'toggle_status', 'rules', 1, NULL, '{\"is_active\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 07:45:34'),
(38, 1, 'toggle_status', 'rules', 1, NULL, '{\"is_active\":false}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 07:49:48'),
(39, 1, 'toggle_status', 'rules', 1, NULL, '{\"is_active\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 07:49:52'),
(40, 1, 'update', 'rules', 1, '{\"rule_code\":\"R001\",\"disease_id\":1,\"description\":\"Stomatitis - luka putih + nyeri + demam\",\"is_active\":1}', '{\"rule_code\":\"R001\",\"disease_id\":1,\"description\":\"Stomatitis - luka putih + nyeri + demamm\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 07:54:30'),
(41, 1, 'inline_edit', 'rules', 1, NULL, '{\"field\":\"description\",\"new_value\":\"Stomatitis - luka putih + nyeri + demam\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 07:54:34'),
(42, 1, 'import', 'patients', 0, NULL, '{\"success_count\":2,\"error_count\":0,\"filename\":\"template.csv\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 09:10:25'),
(43, 1, 'inline_edit', 'patients', 1, NULL, '{\"field\":\"full_name\",\"new_value\":\"Budi Santosoo\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 09:10:58'),
(44, 1, 'inline_edit', 'patients', 1, NULL, '{\"field\":\"full_name\",\"new_value\":\"Budi Santoso\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 09:11:10'),
(45, 1, 'bulk_approve', 'diagnosis_results', 1, NULL, '{\"action\":\"approve\",\"ids\":[1,4],\"affected\":0}', '::1', '', '2026-07-27 09:28:39'),
(46, 1, 'bulk_approve', 'diagnosis_results', 2, NULL, '{\"action\":\"approve\",\"ids\":[2,3],\"affected\":2}', '::1', '', '2026-07-27 09:39:40'),
(47, 1, 'login', 'users', 1, NULL, NULL, '::1', 'curl/8.7.1', '2026-07-27 10:12:25'),
(48, 1, 'create', 'patient_queue', 1, NULL, '{\"queue_number\":\"ZTEST\",\"patient_name\":\"TestPasien\"}', '::1', 'curl/8.7.1', '2026-07-27 10:12:48'),
(49, 1, 'status_change', 'patient_queue', 1, NULL, '{\"status\":\"called\"}', '::1', 'curl/8.7.1', '2026-07-27 10:12:55'),
(50, 1, 'inline_edit', 'patient_queue', 1, NULL, '{\"field\":\"complaint\",\"new_value\":\"KeluhanTest\"}', '::1', 'curl/8.7.1', '2026-07-27 10:12:55'),
(51, 1, 'bulk_delete', 'patient_queue', 1, NULL, '{\"action\":\"delete\",\"ids\":[1],\"affected\":1}', '::1', 'curl/8.7.1', '2026-07-27 10:12:55'),
(52, 1, 'create', 'patient_queue', 2, NULL, '{\"queue_number\":\"adad\",\"patient_name\":\"WO\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 10:20:44'),
(53, 1, 'status_change', 'patient_queue', 2, NULL, '{\"status\":\"called\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 10:21:09'),
(54, 1, 'status_change', 'patient_queue', 2, NULL, '{\"status\":\"in_progress\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 10:21:13'),
(55, 1, 'create', 'patient_queue', 3, NULL, '{\"queue_number\":\"A001\",\"patient_name\":\"Budi\"}', '::1', 'curl/8.7.1', '2026-07-27 10:25:00'),
(56, 1, 'create', 'patient_queue', 4, NULL, '{\"queue_number\":\"A002\",\"patient_name\":\"Siti\"}', '::1', 'curl/8.7.1', '2026-07-27 10:25:08'),
(57, 1, 'create', 'patient_queue', 5, NULL, '{\"queue_number\":\"A003\",\"patient_name\":\"Joko\"}', '::1', 'curl/8.7.1', '2026-07-27 10:25:08'),
(58, 1, 'create', 'users', 2, NULL, '{\"username\":\"dr_siti\",\"role\":\"doctor\"}', '::1', 'curl/8.7.1', '2026-07-27 10:31:39'),
(59, 1, 'create', 'users', 3, NULL, '{\"username\":\"dr_budi\",\"role\":\"doctor\"}', '::1', 'curl/8.7.1', '2026-07-27 10:32:00'),
(60, 1, 'create', 'users', 4, NULL, '{\"username\":\"dr_agus\",\"role\":\"doctor\"}', '::1', 'curl/8.7.1', '2026-07-27 11:34:31'),
(61, 1, 'create', 'users', 5, NULL, '{\"username\":\"dr_dewi\",\"role\":\"doctor\"}', '::1', 'curl/8.7.1', '2026-07-27 11:34:31'),
(62, 1, 'login', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/150.0.0.0 Safari/537.36', '2026-07-27 12:55:28'),
(63, 1, 'create', 'diseases', 34, NULL, '{\"disease_code\":\"P015\",\"disease_name\":\"wqdqw TES\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 14:55:40'),
(64, 1, 'update', 'diseases', 34, '{\"disease_code\":\"P015\",\"disease_name\":\"wqdqw TES\",\"is_active\":1}', '{\"disease_code\":\"P015\",\"disease_name\":\"wqdqw TES EDIT\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 14:55:51'),
(65, 1, 'toggle_status', 'diseases', 34, NULL, '{\"is_active\":false}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 14:55:59'),
(66, 1, 'delete', 'diseases', 34, NULL, '{\"deleted\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 14:56:04'),
(67, 1, 'create', 'symptoms', 49, NULL, '{\"symptom_code\":\"G048\",\"symptom_name\":\"TES\",\"symptom_type\":\"minor\",\"weight\":1,\"category\":\"umum\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 14:56:18'),
(68, 1, 'update', 'symptoms', 49, '{\"symptom_code\":\"G048\",\"symptom_name\":\"TES\",\"symptom_type\":\"minor\",\"weight\":1,\"category\":\"umum\",\"is_active\":1}', '{\"symptom_code\":\"G048\",\"symptom_name\":\"TES EDUT\",\"symptom_type\":\"minor\",\"weight\":1,\"category\":\"umum\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 14:56:39'),
(69, 1, 'toggle_status', 'symptoms', 49, NULL, '{\"is_active\":false}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 14:56:45'),
(70, 1, 'delete', 'symptoms', 49, NULL, '{\"deleted\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 14:56:50'),
(71, 1, 'create', 'rules', 46, NULL, '{\"rule_code\":\"R046\",\"disease_id\":8,\"description\":\"TES ATURAN\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 14:57:04'),
(72, 1, 'update', 'rules', 46, '{\"rule_code\":\"R046\",\"disease_id\":8,\"description\":\"TES ATURAN\",\"is_active\":1}', '{\"rule_code\":\"R046\",\"disease_id\":8,\"description\":\"TES ATURAN EDIT\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 14:57:24'),
(73, 1, 'toggle_status', 'rules', 46, NULL, '{\"is_active\":false}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 14:57:35'),
(74, 1, 'delete', 'rules', 46, NULL, '{\"deleted\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 14:57:42'),
(75, 1, 'create', 'patients', 12, NULL, '{\"medical_record_no\":\"RM0003\",\"full_name\":\"TES\",\"gender\":\"L\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 14:58:07'),
(76, 1, 'delete', 'patients', 12, NULL, '{\"deleted\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 14:58:28'),
(77, 1, 'assign_doctor', 'patient_queue', 8, NULL, '{\"doctor_id\":6}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 14:58:59'),
(78, 1, 'create', 'diseases', 35, NULL, '{\"disease_code\":\"P015\",\"disease_name\":\"TEWA\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 15:16:16'),
(79, 1, 'update', 'diseases', 35, '{\"disease_code\":\"P015\",\"disease_name\":\"TEWA\",\"is_active\":1}', '{\"disease_code\":\"P015\",\"disease_name\":\"TEWA TES\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 15:16:25'),
(80, 1, 'toggle_status', 'diseases', 35, NULL, '{\"is_active\":false}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 15:16:29'),
(81, 1, 'delete', 'diseases', 35, NULL, '{\"deleted\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 15:16:34'),
(82, 1, 'login', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-28 01:08:41'),
(83, 1, 'login', 'users', 1, NULL, NULL, '127.0.0.1', 'curl/8.7.1', '2026-07-28 01:25:04'),
(84, 1, 'login', 'users', 1, NULL, NULL, '127.0.0.1', 'curl/8.7.1', '2026-07-28 01:28:37'),
(85, 1, 'login', 'users', 1, NULL, NULL, '127.0.0.1', 'curl/8.7.1', '2026-07-28 01:37:01'),
(86, 1, 'login', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-28 01:48:05'),
(87, 1, 'login', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/150.0.0.0 Safari/537.36', '2026-07-28 01:51:33'),
(88, 1, 'create', 'diseases', 36, NULL, '{\"disease_code\":\"P015\",\"disease_name\":\"TES\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-28 01:56:12'),
(89, 1, 'update', 'diseases', 36, '{\"disease_code\":\"P015\",\"disease_name\":\"TES\",\"is_active\":1}', '{\"disease_code\":\"P015\",\"disease_name\":\"TES DD\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-28 01:56:25'),
(90, 1, 'toggle_status', 'diseases', 36, NULL, '{\"is_active\":false}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-28 01:56:29'),
(91, 1, 'delete', 'diseases', 36, NULL, '{\"deleted\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-28 01:56:34'),
(92, 1, 'create', 'symptoms', 50, NULL, '{\"symptom_code\":\"G048\",\"symptom_name\":\"TES\",\"symptom_type\":\"minor\",\"weight\":1,\"category\":\"umum\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-28 01:56:53'),
(93, 1, 'login', 'users', 1, NULL, NULL, '127.0.0.1', 'curl/8.7.1', '2026-07-28 01:57:04'),
(94, 1, 'update', 'symptoms', 50, '{\"symptom_code\":\"G048\",\"symptom_name\":\"TES\",\"symptom_type\":\"minor\",\"weight\":1,\"category\":\"umum\",\"is_active\":1}', '{\"symptom_code\":\"G048\",\"symptom_name\":\"TESEE\",\"symptom_type\":\"minor\",\"weight\":1,\"category\":\"umum\",\"is_active\":1}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-28 01:57:10'),
(95, 1, 'toggle_status', 'symptoms', 50, NULL, '{\"is_active\":false}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-28 01:57:15'),
(96, 1, 'inline_edit', 'symptoms', 50, NULL, '{\"field\":\"symptom_name\",\"new_value\":\"TESEEe\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-28 02:03:12'),
(97, 1, 'inline_edit', 'symptoms', 50, NULL, '{\"field\":\"description\",\"new_value\":\"adadadad\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-28 02:03:18'),
(98, 1, 'delete', 'symptoms', 50, NULL, '{\"deleted\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-28 02:25:49');

-- --------------------------------------------------------

--
-- Table structure for table `clinic_settings`
--

CREATE TABLE `clinic_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `clinic_settings`
--

INSERT INTO `clinic_settings` (`id`, `setting_key`, `setting_value`, `updated_at`) VALUES
(1, 'clinic_name', 'KPRJ Abdullah & Apotek Nabilah', '2026-07-26 11:13:17'),
(2, 'clinic_address', 'Jl. Pekapuran No.4 A, Sukatani, Kec. Tapos, Kota Depok, Jawa Barat 16455', '2026-07-26 11:13:17'),
(3, 'clinic_phone', '021-87743157', '2026-07-26 11:13:17'),
(4, 'target_accuracy', '85', '2026-07-26 11:13:17');

-- --------------------------------------------------------

--
-- Table structure for table `diagnosis_results`
--

CREATE TABLE `diagnosis_results` (
  `id` int(11) NOT NULL,
  `patient_id` int(11) DEFAULT NULL,
  `patient_name` varchar(100) DEFAULT NULL,
  `patient_age` int(11) DEFAULT NULL,
  `patient_gender` enum('L','P') DEFAULT NULL,
  `patient_birth_date` date DEFAULT NULL,
  `patient_phone` varchar(20) DEFAULT NULL,
  `patient_address` text DEFAULT NULL,
  `disease_id` int(11) DEFAULT NULL,
  `disease_name` varchar(100) DEFAULT NULL,
  `selected_symptoms` text DEFAULT NULL,
  `matched_rules` text DEFAULT NULL,
  `anamnesis` text DEFAULT NULL,
  `anamnesis_detected_symptoms` text DEFAULT NULL,
  `approval_status` enum('pending','approved','rejected') DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `doctor_notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `session_fingerprint` varchar(32) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `diagnosis_results`
--

INSERT INTO `diagnosis_results` (`id`, `patient_id`, `patient_name`, `patient_age`, `patient_gender`, `patient_birth_date`, `patient_phone`, `patient_address`, `disease_id`, `disease_name`, `selected_symptoms`, `matched_rules`, `anamnesis`, `anamnesis_detected_symptoms`, `approval_status`, `approved_by`, `approved_at`, `doctor_notes`, `created_by`, `created_at`, `session_fingerprint`) VALUES
(1, NULL, 'KAMU', 21, NULL, NULL, NULL, NULL, 6, 'Gingivitis (Radang Gusi)', '[{\"id\":22,\"name\":\"Gusi meradang\"},{\"id\":23,\"name\":\"Gusi mudah berdarah\"},{\"id\":24,\"name\":\"Gusi tampak merah dan bengkak\"}]', '[{\"id\":20,\"rule_code\":\"R020\",\"disease_id\":6,\"description\":\"Gingivitis - gusi merah + mudah berdarah\",\"symptoms\":[{\"id\":23,\"name\":\"Gusi mudah berdarah\",\"type\":\"minor\",\"weight\":1},{\"id\":24,\"name\":\"Gusi tampak merah dan bengkak\",\"type\":\"minor\",\"weight\":1}]},{\"id\":21,\"rule_code\":\"R021\",\"disease_id\":6,\"description\":\"Gingivitis - gusi bengkak + berdarah saat sikat\",\"symptoms\":[{\"id\":22,\"name\":\"Gusi meradang\",\"type\":\"minor\",\"weight\":1},{\"id\":24,\"name\":\"Gusi tampak merah dan bengkak\",\"type\":\"minor\",\"weight\":1}]}]', '', '[]', 'approved', 1, '2026-07-26 18:56:25', NULL, NULL, '2026-07-26 11:21:01', NULL),
(2, NULL, 'KK', 22, NULL, NULL, NULL, NULL, 6, 'Gingivitis (Radang Gusi)', '[{\"id\":22,\"name\":\"Gusi meradang\"},{\"id\":23,\"name\":\"Gusi mudah berdarah\"},{\"id\":24,\"name\":\"Gusi tampak merah dan bengkak\"}]', '[{\"id\":20,\"rule_code\":\"R020\",\"disease_id\":6,\"description\":\"Gingivitis - gusi merah + mudah berdarah\",\"symptoms\":[{\"id\":23,\"name\":\"Gusi mudah berdarah\",\"type\":\"minor\",\"weight\":1},{\"id\":24,\"name\":\"Gusi tampak merah dan bengkak\",\"type\":\"minor\",\"weight\":1}]},{\"id\":21,\"rule_code\":\"R021\",\"disease_id\":6,\"description\":\"Gingivitis - gusi bengkak + berdarah saat sikat\",\"symptoms\":[{\"id\":22,\"name\":\"Gusi meradang\",\"type\":\"minor\",\"weight\":1},{\"id\":24,\"name\":\"Gusi tampak merah dan bengkak\",\"type\":\"minor\",\"weight\":1}]}]', '', '[]', 'pending', NULL, NULL, NULL, NULL, '2026-07-26 11:51:25', NULL),
(3, 13, 'KAMU', 22, NULL, NULL, NULL, NULL, 1, 'Stomatitis (Sariawan)', '[{\"id\":1,\"name\":\"Luka oval\\/bulat putih\\/kuning dengan tepi merah\"},{\"id\":31,\"name\":\"Luka nyeri saat tersentuh\"},{\"id\":45,\"name\":\"Terjadi demam\"}]', '[{\"id\":1,\"rule_code\":\"R001\",\"disease_id\":1,\"description\":\"Stomatitis - luka putih + nyeri + demam\",\"symptoms\":[{\"id\":1,\"name\":\"Luka oval\\/bulat putih\\/kuning dengan tepi merah\",\"type\":\"mayor\",\"weight\":1.5},{\"id\":31,\"name\":\"Luka nyeri saat tersentuh\",\"type\":\"mayor\",\"weight\":1.5},{\"id\":45,\"name\":\"Terjadi demam\",\"type\":\"minor\",\"weight\":1}]}]', '', '[]', 'approved', 1, '2026-07-27 21:58:37', NULL, NULL, '2026-07-27 08:56:59', '00f68af50709a146e06f5f4d549db103'),
(6, 5, 'UDIN', 22, NULL, NULL, NULL, NULL, 3, 'Karies (Gigi Berlubang)', '[{\"id\":18,\"name\":\"Gigi terasa nyeri, ngilu, sensitif\"},{\"id\":42,\"name\":\"Terdapat lubang pada gigi\"},{\"id\":47,\"name\":\"Bercak coklat, hitam, atau putih pada gigi\"}]', '[{\"id\":9,\"rule_code\":\"R009\",\"disease_id\":3,\"description\":\"Karies - lubang gigi + sensitif + manis\",\"symptoms\":[{\"id\":18,\"name\":\"Gigi terasa nyeri, ngilu, sensitif\",\"type\":\"minor\",\"weight\":1},{\"id\":42,\"name\":\"Terdapat lubang pada gigi\",\"type\":\"mayor\",\"weight\":1.5},{\"id\":47,\"name\":\"Bercak coklat, hitam, atau putih pada gigi\",\"type\":\"minor\",\"weight\":1}]},{\"id\":10,\"rule_code\":\"R010\",\"disease_id\":3,\"description\":\"Karies - lubang + nyeri + bercak hitam\",\"symptoms\":[{\"id\":19,\"name\":\"Gigi terasa sakit atau berdenyut\",\"type\":\"minor\",\"weight\":1},{\"id\":42,\"name\":\"Terdapat lubang pada gigi\",\"type\":\"mayor\",\"weight\":1.5},{\"id\":47,\"name\":\"Bercak coklat, hitam, atau putih pada gigi\",\"type\":\"minor\",\"weight\":1}]},{\"id\":12,\"rule_code\":\"R012\",\"disease_id\":3,\"description\":\"Karies dalam - lubang besar + sensitif panas\\/dingin\",\"symptoms\":[{\"id\":3,\"name\":\"Bau napas tidak sedap\",\"type\":\"minor\",\"weight\":0.8},{\"id\":18,\"name\":\"Gigi terasa nyeri, ngilu, sensitif\",\"type\":\"minor\",\"weight\":1},{\"id\":42,\"name\":\"Terdapat lubang pada gigi\",\"type\":\"mayor\",\"weight\":1.5}]},{\"id\":40,\"rule_code\":\"R040\",\"disease_id\":13,\"description\":\"Sensitivitas - nyeri panas\\/dingin + manis\",\"symptoms\":[{\"id\":3,\"name\":\"Bau napas tidak sedap\",\"type\":\"minor\",\"weight\":0.8},{\"id\":18,\"name\":\"Gigi terasa nyeri, ngilu, sensitif\",\"type\":\"minor\",\"weight\":1},{\"id\":47,\"name\":\"Bercak coklat, hitam, atau putih pada gigi\",\"type\":\"minor\",\"weight\":1}]}]', '', '[]', 'approved', 1, '2026-07-27 16:58:24', NULL, NULL, '2026-07-27 09:57:22', '802b046479791db5af92493c02210d74'),
(8, 7, 'SEED Anak', 10, NULL, NULL, NULL, NULL, 12, 'Persistensi Gigi Sulung', NULL, NULL, NULL, NULL, 'approved', NULL, NULL, NULL, NULL, '2026-07-26 11:27:16', NULL),
(9, 8, 'SEED Remaja', 16, NULL, NULL, NULL, NULL, 11, 'Maloklusi', NULL, NULL, NULL, NULL, 'approved', NULL, NULL, NULL, NULL, '2026-07-25 11:27:16', NULL),
(10, 9, 'SEED Dewasa', 35, NULL, NULL, NULL, NULL, 3, 'Karies (Gigi Berlubang)', NULL, NULL, NULL, NULL, 'pending', NULL, NULL, NULL, NULL, '2026-07-24 11:27:16', NULL),
(11, 10, 'SEED Lansia', 67, NULL, NULL, NULL, NULL, 5, 'Periodontitis', NULL, NULL, NULL, NULL, 'rejected', NULL, NULL, NULL, NULL, '2026-07-23 11:27:16', NULL),
(12, 11, 'WW', 32, 'L', '1994-02-17', NULL, NULL, 3, 'Karies (Gigi Berlubang)', '[{\"id\":3,\"name\":\"Bau napas tidak sedap\"},{\"id\":18,\"name\":\"Gigi terasa nyeri, ngilu, sensitif\"},{\"id\":42,\"name\":\"Terdapat lubang pada gigi\"}]', '[{\"id\":9,\"rule_code\":\"R009\",\"disease_id\":3,\"description\":\"Karies - lubang gigi + sensitif + manis\",\"symptoms\":[{\"id\":18,\"name\":\"Gigi terasa nyeri, ngilu, sensitif\",\"type\":\"minor\",\"weight\":1},{\"id\":42,\"name\":\"Terdapat lubang pada gigi\",\"type\":\"mayor\",\"weight\":1.5},{\"id\":47,\"name\":\"Bercak coklat, hitam, atau putih pada gigi\",\"type\":\"minor\",\"weight\":1}]},{\"id\":12,\"rule_code\":\"R012\",\"disease_id\":3,\"description\":\"Karies dalam - lubang besar + sensitif panas\\/dingin\",\"symptoms\":[{\"id\":3,\"name\":\"Bau napas tidak sedap\",\"type\":\"minor\",\"weight\":0.8},{\"id\":18,\"name\":\"Gigi terasa nyeri, ngilu, sensitif\",\"type\":\"minor\",\"weight\":1},{\"id\":42,\"name\":\"Terdapat lubang pada gigi\",\"type\":\"mayor\",\"weight\":1.5}]},{\"id\":40,\"rule_code\":\"R040\",\"disease_id\":13,\"description\":\"Sensitivitas - nyeri panas\\/dingin + manis\",\"symptoms\":[{\"id\":3,\"name\":\"Bau napas tidak sedap\",\"type\":\"minor\",\"weight\":0.8},{\"id\":18,\"name\":\"Gigi terasa nyeri, ngilu, sensitif\",\"type\":\"minor\",\"weight\":1},{\"id\":47,\"name\":\"Bercak coklat, hitam, atau putih pada gigi\",\"type\":\"minor\",\"weight\":1}]}]', '', '[]', 'pending', NULL, NULL, NULL, NULL, '2026-07-27 11:47:04', 'd97261f775de8bf17234760a69d7c248'),
(13, 14, 'AA', 0, 'L', '2026-07-23', 'qdwwdq', 'adad', 3, 'Karies (Gigi Berlubang)', '[{\"id\":18,\"name\":\"Gigi terasa nyeri, ngilu, sensitif\"},{\"id\":42,\"name\":\"Terdapat lubang pada gigi\"},{\"id\":47,\"name\":\"Bercak coklat, hitam, atau putih pada gigi\"}]', '[{\"id\":9,\"rule_code\":\"R009\",\"disease_id\":3,\"description\":\"Karies - lubang gigi + sensitif + manis\",\"symptoms\":[{\"id\":18,\"name\":\"Gigi terasa nyeri, ngilu, sensitif\",\"type\":\"minor\",\"weight\":1},{\"id\":42,\"name\":\"Terdapat lubang pada gigi\",\"type\":\"mayor\",\"weight\":1.5},{\"id\":47,\"name\":\"Bercak coklat, hitam, atau putih pada gigi\",\"type\":\"minor\",\"weight\":1}]},{\"id\":10,\"rule_code\":\"R010\",\"disease_id\":3,\"description\":\"Karies - lubang + nyeri + bercak hitam\",\"symptoms\":[{\"id\":19,\"name\":\"Gigi terasa sakit atau berdenyut\",\"type\":\"minor\",\"weight\":1},{\"id\":42,\"name\":\"Terdapat lubang pada gigi\",\"type\":\"mayor\",\"weight\":1.5},{\"id\":47,\"name\":\"Bercak coklat, hitam, atau putih pada gigi\",\"type\":\"minor\",\"weight\":1}]},{\"id\":12,\"rule_code\":\"R012\",\"disease_id\":3,\"description\":\"Karies dalam - lubang besar + sensitif panas\\/dingin\",\"symptoms\":[{\"id\":3,\"name\":\"Bau napas tidak sedap\",\"type\":\"minor\",\"weight\":0.8},{\"id\":18,\"name\":\"Gigi terasa nyeri, ngilu, sensitif\",\"type\":\"minor\",\"weight\":1},{\"id\":42,\"name\":\"Terdapat lubang pada gigi\",\"type\":\"mayor\",\"weight\":1.5}]},{\"id\":40,\"rule_code\":\"R040\",\"disease_id\":13,\"description\":\"Sensitivitas - nyeri panas\\/dingin + manis\",\"symptoms\":[{\"id\":3,\"name\":\"Bau napas tidak sedap\",\"type\":\"minor\",\"weight\":0.8},{\"id\":18,\"name\":\"Gigi terasa nyeri, ngilu, sensitif\",\"type\":\"minor\",\"weight\":1},{\"id\":47,\"name\":\"Bercak coklat, hitam, atau putih pada gigi\",\"type\":\"minor\",\"weight\":1}]}]', '', '[]', 'approved', 1, '2026-07-27 22:02:07', NULL, NULL, '2026-07-27 15:01:11', 'b4315b23c347743e4d8497c6a999e768'),
(14, 15, 'OO', 32, 'L', '1994-02-17', NULL, 'jl raya', 1, 'Stomatitis (Sariawan)', '[{\"id\":1,\"name\":\"Luka oval\\/bulat putih\\/kuning dengan tepi merah\"},{\"id\":31,\"name\":\"Luka nyeri saat tersentuh\"},{\"id\":45,\"name\":\"Terjadi demam\"}]', '[{\"id\":1,\"rule_code\":\"R001\",\"disease_id\":1,\"description\":\"Stomatitis - luka putih + nyeri + demam\",\"symptoms\":[{\"id\":1,\"name\":\"Luka oval\\/bulat putih\\/kuning dengan tepi merah\",\"type\":\"mayor\",\"weight\":1.5},{\"id\":31,\"name\":\"Luka nyeri saat tersentuh\",\"type\":\"mayor\",\"weight\":1.5},{\"id\":45,\"name\":\"Terjadi demam\",\"type\":\"minor\",\"weight\":1}]}]', '', '[]', 'approved', 1, '2026-07-28 09:24:53', NULL, NULL, '2026-07-28 02:22:27', 'ccbc5b2b235a3e789fcb9be033a9e51d');

-- --------------------------------------------------------

--
-- Table structure for table `diseases`
--

CREATE TABLE `diseases` (
  `id` int(11) NOT NULL,
  `disease_code` varchar(10) NOT NULL,
  `disease_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `solution` text DEFAULT NULL,
  `prevention` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `diseases`
--

INSERT INTO `diseases` (`id`, `disease_code`, `disease_name`, `description`, `solution`, `prevention`, `image`, `is_active`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'P01', 'Stomatitis (Sariawan)', 'Peradangan pada selaput lendir mulut yang menyebabkan luka kecil berwarna putih atau kuning.', 'Obat kumur antiseptik, salep kortikosteroid, dan obat pereda nyeri.', 'Jaga kebersihan mulut, hindari stres, dan konsumsi makanan pedas/asam.', NULL, 1, '2026-07-26 11:13:17', '2026-07-27 04:03:28', NULL),
(2, 'P02', 'Abses Gigi', 'Kumpulan nanah akibat infeksi bakteri pada akar gigi atau jaringan sekitar gigi.', 'Drainase abses, antibiotik, dan perawatan saluran akar (root canal).', 'Jaga kebersihan mulut, jangan tunda perawatan gigi berlubang.', NULL, 1, '2026-07-26 11:13:17', NULL, NULL),
(3, 'P03', 'Karies (Gigi Berlubang)', 'Kerusakan enamel gigi akibat aktivitas bakteri yang memecah gula menjadi asam.', 'Penambalan gigi, saluran akar, atau pencabutan gigi jika parah.', 'Sikat gigi 2x sehari, kurangi konsumsi gula, dan gunakan benang gigi.', NULL, 1, '2026-07-26 11:13:17', NULL, NULL),
(4, 'P04', 'Halitosis (Bau Mulut)', 'Kondisi bau mulut tidak sedap yang dapat disebabkan oleh masalah mulut atau sistemik.', 'Scaling, tambal lubang, pembersihan lidah, dan perawatan gusi.', 'Sikat gigi dan lidah teratur, gunakan benang gigi, dan minum air putih.', NULL, 1, '2026-07-26 11:13:17', NULL, NULL),
(5, 'P05', 'Periodontitis', 'Infeksi serius pada jaringan pendukung gigi yang dapat merusak tulang alveolar.', 'Scaling & root planing, operasi flap, dan antibiotik jika diperlukan.', 'Jaga kebersihan mulut, berhenti merokok, dan kontrol rutin ke dokter gigi.', NULL, 1, '2026-07-26 11:13:17', NULL, NULL),
(6, 'P06', 'Gingivitis (Radang Gusi)', 'Peradangan pada gusi yang menyebabkan kemerahan, bengkak, dan mudah berdarah.', 'Scaling (pembersihan karang gigi), kumur antiseptik chlorhexidine.', 'Sikat gigi dengan benar, gunakan benang gigi rutin, dan kontrol 6 bulanan.', NULL, 1, '2026-07-26 11:13:17', NULL, NULL),
(7, 'P07', 'Kanker Mulut', 'Pertumbuhan sel ganas pada mulut yang dapat menginvasi dan merusak jaringan sekitar.', 'Bedah pengangkatan tumor, radioterapi, dan kemoterapi.', 'Hindari rokok dan alkohol, konsumsi sayur buah, dan kontrol rutin.', NULL, 1, '2026-07-26 11:13:17', NULL, NULL),
(8, 'P08', 'Abrasi Gigi', 'Keausan permukaan gigi akibat gesekan mekanis dari benda asing atau kebiasaan menggosok.', 'Restorasi komposit, veneer, atau crown jika parah.', 'Jangan menggosok gigi terlalu keras dan hindari penggunaan benda keras untuk membersihkan gigi.', NULL, 1, '2026-07-26 11:13:17', NULL, NULL),
(9, 'P09', 'Herpes Labialis', 'Infeksi virus herpes simpleks yang menyebabkan lepuhan berisi air di sekitar bibir.', 'Obat antiviral topikal atau oral, dan kompres dingin untuk meredakan gejala.', 'Hindari kontak langsung dengan penderita, jangan memegang atau memecah lepuhan.', NULL, 1, '2026-07-26 11:13:17', NULL, NULL),
(10, 'P10', 'Cheilitis', 'Peradangan pada bibir yang menyebabkan pembengkakan, kemerahan, dan pecah-pecah.', 'Kompres hangat, salep pelembab, dan menghindari menjilat bibir.', 'Jaga kelembaban bibir, hindari kebiasaan menjilat bibir, dan gunakan lip balm.', NULL, 1, '2026-07-26 11:13:17', NULL, NULL),
(11, 'P11', 'Maloklusi', 'Keselarasan gigi yang tidak normal seperti gigi yang tidak rapi, berantakan, atau overlapping.', 'Perawatan ortodonti (kawat gigi, aligner, atau braces).', 'Deteksi dini pada anak, konsultasi ke ortodonti, dan gunakan retainers setelah perawatan.', NULL, 1, '2026-07-26 11:13:17', NULL, NULL),
(12, 'P12', 'Persistensi Gigi Sulung', 'Gigi susu yang tidak tanggal secara alami meskipun gigi permanen sudah muncul.', 'Pencabutan gigi susu yang tertahan oleh dokter gigi.', 'Kontrol rutin ke dokter gigi untuk memantau pertumbuhan gigi anak.', NULL, 1, '2026-07-26 11:13:17', NULL, NULL),
(13, 'P13', 'Gigi Sensitif', 'Nyeri mendadak pada gigi terhadap rangsangan panas, dingin, manis, atau tekanan.', 'Gel sensitivitas, bonding, atau perawatan saluran akar jika perlu.', 'Gunakan pasta gigi untuk gigi sensitif, hindari makanan/minuman asam, dan sikat gigi lembut.', NULL, 1, '2026-07-26 11:13:17', NULL, NULL),
(14, 'P14', 'Glositis', 'Peradangan pada lidah yang menyebabkan pembengkakan, kemerahan, dan nyeri.', 'Obat anti-inflamasi, suplemen vitamin B, dan perawatan penyebab underlying.', 'Jaga kebersihan mulut, hindari iritan, dan konsumsi makanan bergizi.', NULL, 1, '2026-07-26 11:13:17', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `diagnosis_result_id` int(11) DEFAULT NULL,
  `patient_name` varchar(100) DEFAULT NULL,
  `rating` tinyint(4) DEFAULT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `matches` enum('yes','no','unsure') DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`id`, `diagnosis_result_id`, `patient_name`, `rating`, `matches`, `comment`, `created_at`) VALUES
(1, 8, 'SEED Anak', 5, 'yes', 'Diagnosis sesuai keluhan.', '2026-07-26 11:27:16'),
(2, 9, 'SEED Remaja', 4, 'yes', 'Diagnosis sesuai keluhan.', '2026-07-25 11:27:16'),
(3, 10, 'SEED Dewasa', 3, 'unsure', 'Kurang yakin, perlu konfirmasi.', '2026-07-24 11:27:16'),
(4, 11, 'SEED Lansia', 2, 'no', 'Tidak sesuai dengan pemeriksaan dokter.', '2026-07-23 11:27:16'),
(5, 12, 'WW', 5, 'yes', 'bagus banget ini', '2026-07-27 12:01:38');

-- --------------------------------------------------------

--
-- Table structure for table `patients`
--

CREATE TABLE `patients` (
  `id` int(11) NOT NULL,
  `medical_record_no` varchar(20) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `gender` enum('L','P') DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `allergies` text DEFAULT NULL,
  `medical_history` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `patients`
--

INSERT INTO `patients` (`id`, `medical_record_no`, `full_name`, `gender`, `birth_date`, `age`, `phone`, `address`, `allergies`, `medical_history`, `created_at`) VALUES
(1, 'RM0001', 'Budi Santoso', 'L', NULL, 25, '08123456789', 'Jl. Mawar No. 10', 'Tidak ada', 'Tidak ada', '2026-07-27 09:10:25'),
(2, 'RM0002', 'Siti Aminah', 'P', NULL, 30, '08234567890', 'Jl. Melati No. 5', 'Antibiotik', 'Riwayat asma', '2026-07-27 09:10:25'),
(5, 'RM-003', 'UDIN', 'L', NULL, 22, NULL, NULL, NULL, NULL, '2026-07-27 09:57:22'),
(7, 'SEED001', 'SEED Anak', 'L', NULL, 10, '0812000000', 'Jl. Seed No. 1', NULL, NULL, '2026-07-26 11:27:16'),
(8, 'SEED002', 'SEED Remaja', 'P', NULL, 16, '0812000001', 'Jl. Seed No. 2', NULL, NULL, '2026-07-25 11:27:16'),
(9, 'SEED003', 'SEED Dewasa', 'L', NULL, 35, '0812000002', 'Jl. Seed No. 3', NULL, NULL, '2026-07-24 11:27:16'),
(10, 'SEED004', 'SEED Lansia', 'P', NULL, 67, '0812000003', 'Jl. Seed No. 4', NULL, NULL, '2026-07-23 11:27:16'),
(11, 'RM-008', 'WW', 'L', '1994-02-17', 32, NULL, NULL, NULL, NULL, '2026-07-27 11:47:04'),
(13, 'RM-009', 'KAMU', NULL, NULL, 22, NULL, NULL, NULL, NULL, '2026-07-27 14:58:37'),
(14, 'RM-010', 'AA', 'L', '2026-07-23', 0, 'qdwwdq', 'adad', NULL, NULL, '2026-07-27 15:01:11'),
(15, 'RM-011', 'OO', 'L', '1994-02-17', 32, NULL, 'jl raya', NULL, NULL, '2026-07-28 02:22:27');

-- --------------------------------------------------------

--
-- Table structure for table `patient_queue`
--

CREATE TABLE `patient_queue` (
  `id` int(11) NOT NULL,
  `queue_number` varchar(10) NOT NULL,
  `patient_name` varchar(100) NOT NULL,
  `patient_phone` varchar(20) DEFAULT NULL,
  `complaint` text DEFAULT NULL,
  `status` enum('waiting','called','in_progress','completed','cancelled') DEFAULT 'waiting',
  `diagnosis_result_id` int(11) DEFAULT NULL,
  `assigned_doctor_id` int(11) DEFAULT NULL,
  `called_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `patient_queue`
--

INSERT INTO `patient_queue` (`id`, `queue_number`, `patient_name`, `patient_phone`, `complaint`, `status`, `diagnosis_result_id`, `assigned_doctor_id`, `called_at`, `completed_at`, `created_at`) VALUES
(6, '001', 'SEED Anak', NULL, 'Keluhan gigi', 'completed', 8, NULL, '2026-07-26 18:32:16', '2026-07-26 18:44:16', '2026-07-26 11:27:16'),
(7, '002', 'SEED Remaja', NULL, 'Keluhan gigi', 'completed', 9, NULL, '2026-07-25 18:32:16', '2026-07-25 18:57:16', '2026-07-25 11:27:16'),
(8, '003', 'SEED Dewasa', NULL, 'Keluhan gigi', 'completed', 10, 6, '2026-07-24 18:32:16', '2026-07-24 19:12:16', '2026-07-24 11:27:16'),
(9, '004', 'SEED Lansia', NULL, 'Keluhan gigi', 'cancelled', 11, NULL, NULL, NULL, '2026-07-23 11:27:16');

-- --------------------------------------------------------

--
-- Table structure for table `rules`
--

CREATE TABLE `rules` (
  `id` int(11) NOT NULL,
  `rule_code` varchar(20) NOT NULL,
  `disease_id` int(11) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rules`
--

INSERT INTO `rules` (`id`, `rule_code`, `disease_id`, `description`, `is_active`, `created_at`) VALUES
(1, 'R001', 1, 'Stomatitis - luka putih + nyeri + demam', 1, '2026-07-26 11:13:17'),
(2, 'R002', 1, 'Stomatitis - sariawan + sulit menelan', 1, '2026-07-26 11:13:17'),
(3, 'R003', 1, 'Stomatitis - luka + bengkak KGB', 1, '2026-07-26 11:13:17'),
(4, 'R004', 1, 'Stomatitis aftosa - luka oval + perih', 1, '2026-07-26 11:13:17'),
(5, 'R005', 2, 'Abses - benjolan + nanah + demam', 1, '2026-07-26 11:13:17'),
(6, 'R006', 2, 'Abses - nyeri tekan + bengkak + demam', 1, '2026-07-26 11:13:17'),
(7, 'R007', 2, 'Abses - gigi nyeri + nanah + bau', 1, '2026-07-26 11:13:17'),
(8, 'R008', 2, 'Abses periapikal - nyeri hebat + bengkak pipi', 1, '2026-07-26 11:13:17'),
(9, 'R009', 3, 'Karies - lubang gigi + sensitif + manis', 1, '2026-07-26 11:13:17'),
(10, 'R010', 3, 'Karies - lubang + nyeri + bercak hitam', 1, '2026-07-26 11:13:17'),
(11, 'R011', 3, 'Karies - lubang + sakit ngunyah', 1, '2026-07-26 11:13:17'),
(12, 'R012', 3, 'Karies dalam - lubang besar + sensitif panas/dingin', 1, '2026-07-26 11:13:17'),
(13, 'R013', 4, 'Halitosis - bau mulut + gusi berdarah', 1, '2026-07-26 11:13:17'),
(14, 'R014', 4, 'Halitosis - bau napas + lidah kotor', 1, '2026-07-26 11:13:17'),
(15, 'R015', 4, 'Halitosis kronis - bau + gusi merah + plak', 1, '2026-07-26 11:13:17'),
(16, 'R016', 5, 'Periodontitis - gusi bengkak + goyang + nanah', 1, '2026-07-26 11:13:17'),
(17, 'R017', 5, 'Periodontitis - gusi turun + goyang + bau', 1, '2026-07-26 11:13:17'),
(18, 'R018', 5, 'Periodontitis - kantong periodontal + goyang', 1, '2026-07-26 11:13:17'),
(19, 'R019', 5, 'Periodontitis lanjut - goyang parah + KGB membesar', 1, '2026-07-26 11:13:17'),
(20, 'R020', 6, 'Gingivitis - gusi merah + mudah berdarah', 1, '2026-07-26 11:13:17'),
(21, 'R021', 6, 'Gingivitis - gusi bengkak + berdarah saat sikat', 1, '2026-07-26 11:13:17'),
(22, 'R022', 6, 'Gingivitis - gusi merah + bengkak + sensitif', 1, '2026-07-26 11:13:17'),
(23, 'R023', 7, 'Kanker - luka tidak sembuh + benjolan', 1, '2026-07-26 11:13:17'),
(24, 'R024', 7, 'Kanker - bercak putih/merah + nyeri', 1, '2026-07-26 11:13:17'),
(25, 'R025', 7, 'Kanker mulut - luka melepuh + KGB membesar', 1, '2026-07-26 11:13:17'),
(26, 'R026', 8, 'Abrasi - gigi terkikis + sensitif', 1, '2026-07-26 11:13:17'),
(27, 'R027', 8, 'Abrasi - bentuk permukaan berubah + nyeri', 1, '2026-07-26 11:13:17'),
(28, 'R028', 9, 'Herpes - luka melepuh + perih + demam', 1, '2026-07-26 11:13:17'),
(29, 'R029', 9, 'Herpes labialis - lepuhan bibir + gatal', 1, '2026-07-26 11:13:17'),
(30, 'R030', 9, 'Herpes - bercak melepuh + nyeri', 1, '2026-07-26 11:13:17'),
(31, 'R031', 10, 'Cheilitis - bibir pecah + kering', 1, '2026-07-26 11:13:17'),
(32, 'R032', 10, 'Cheilitis - bibir bengkak + perih', 1, '2026-07-26 11:13:17'),
(33, 'R033', 10, 'Cheilitis - bibir mudah berdarah + gatal', 1, '2026-07-26 11:13:17'),
(34, 'R034', 11, 'Maloklusi - gigi berantakan + renggang', 1, '2026-07-26 11:13:17'),
(35, 'R035', 11, 'Maloklusi - gigi tonggos + sulit mengunyah', 1, '2026-07-26 11:13:17'),
(36, 'R036', 11, 'Maloklusi - susunan gigi tidak rapi', 1, '2026-07-26 11:13:17'),
(37, 'R037', 12, 'Persistensi - gigi sulung tak kunjung tanggal', 1, '2026-07-26 11:13:17'),
(38, 'R038', 12, 'Persistensi - gigi permanen muncul + sulung tetap', 1, '2026-07-26 11:13:17'),
(39, 'R039', 12, 'Persistensi - gingsul + gigi sulung tetap', 1, '2026-07-26 11:13:17'),
(40, 'R040', 13, 'Sensitivitas - nyeri panas/dingin + manis', 1, '2026-07-26 11:13:17'),
(41, 'R041', 13, 'Sensitivitas - nyeri saat sikat + udara', 1, '2026-07-26 11:13:17'),
(42, 'R042', 13, 'Gigi sensitif - cekungan V + nyeri tekan', 1, '2026-07-26 11:13:17'),
(43, 'R043', 14, 'Glositis - lidah merah + bengkak + nyeri', 1, '2026-07-26 11:13:17'),
(44, 'R044', 14, 'Glositis - lidah kemerahan + perih', 1, '2026-07-26 11:13:17'),
(45, 'R045', 14, 'Glositis - perubahan warna lidah + nyeri', 1, '2026-07-26 11:13:17');

-- --------------------------------------------------------

--
-- Table structure for table `rule_symptoms`
--

CREATE TABLE `rule_symptoms` (
  `id` int(11) NOT NULL,
  `rule_id` int(11) NOT NULL,
  `symptom_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rule_symptoms`
--

INSERT INTO `rule_symptoms` (`id`, `rule_id`, `symptom_id`) VALUES
(1, 1, 1),
(2, 1, 31),
(3, 1, 45),
(4, 2, 1),
(5, 2, 40),
(6, 3, 1),
(7, 3, 33),
(8, 4, 1),
(9, 4, 12),
(10, 5, 4),
(11, 5, 44),
(12, 5, 45),
(14, 6, 11),
(13, 6, 19),
(15, 6, 45),
(18, 7, 2),
(16, 7, 19),
(17, 7, 44),
(21, 8, 3),
(20, 8, 11),
(19, 8, 19),
(23, 9, 18),
(22, 9, 42),
(24, 9, 47),
(26, 10, 19),
(25, 10, 42),
(27, 10, 47),
(29, 11, 38),
(28, 11, 42),
(32, 12, 3),
(31, 12, 18),
(30, 12, 42),
(33, 13, 2),
(34, 13, 23),
(35, 14, 3),
(36, 14, 27),
(37, 15, 2),
(39, 15, 6),
(38, 15, 24),
(41, 16, 15),
(40, 16, 24),
(42, 16, 44),
(45, 17, 2),
(44, 17, 15),
(43, 17, 26),
(47, 18, 15),
(46, 18, 41),
(48, 19, 15),
(49, 19, 33),
(51, 20, 23),
(50, 20, 24),
(53, 21, 22),
(52, 21, 24),
(54, 22, 24),
(55, 22, 25),
(57, 23, 4),
(56, 23, 31),
(58, 24, 6),
(59, 24, 30),
(61, 25, 33),
(60, 25, 43),
(62, 26, 5),
(63, 26, 18),
(65, 27, 19),
(64, 27, 34),
(67, 28, 12),
(66, 28, 43),
(68, 28, 45),
(70, 29, 29),
(69, 29, 43),
(72, 30, 30),
(71, 30, 43),
(74, 31, 8),
(73, 31, 10),
(75, 32, 11),
(76, 32, 12),
(77, 33, 9),
(78, 33, 29),
(79, 34, 13),
(80, 34, 16),
(81, 35, 20),
(82, 35, 38),
(83, 36, 13),
(84, 37, 17),
(85, 38, 17),
(86, 38, 21),
(88, 39, 17),
(87, 39, 21),
(90, 40, 3),
(89, 40, 18),
(91, 40, 47),
(94, 41, 7),
(93, 41, 8),
(92, 41, 18),
(96, 42, 19),
(95, 42, 41),
(99, 43, 28),
(98, 43, 30),
(97, 43, 35),
(101, 44, 12),
(100, 44, 35),
(103, 45, 30),
(102, 45, 35);

-- --------------------------------------------------------

--
-- Table structure for table `symptoms`
--

CREATE TABLE `symptoms` (
  `id` int(11) NOT NULL,
  `symptom_code` varchar(10) NOT NULL,
  `symptom_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `symptom_type` enum('mayor','minor') DEFAULT 'minor',
  `weight` float DEFAULT 1,
  `category` varchar(50) DEFAULT 'umum',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `symptoms`
--

INSERT INTO `symptoms` (`id`, `symptom_code`, `symptom_name`, `description`, `symptom_type`, `weight`, `category`, `is_active`, `created_at`) VALUES
(1, 'G01', 'Luka oval/bulat putih/kuning dengan tepi merah', 'Luka berbentuk oval atau bulat berwarna putih/kuning dengan tepi merah di dalam rongga mulut', 'mayor', 1.5, 'umum', 1, '2026-07-26 11:13:17'),
(2, 'G02', 'Bau mulut tak sedap', 'Nafas atau mulut memiliki bau yang tidak sedap', 'minor', 0.8, 'umum', 1, '2026-07-26 11:13:17'),
(3, 'G03', 'Bau napas tidak sedap', 'Nafas yang keluar dari mulut memiliki bau tidak menyenangkan', 'minor', 0.8, 'umum', 1, '2026-07-26 11:13:17'),
(4, 'G04', 'Benjolan atau penebalan di dinding mulut/gusi', 'Adanya benjolan atau penebalan pada dinding dalam mulut atau gusi', 'minor', 1, 'umum', 1, '2026-07-26 11:13:17'),
(5, 'G05', 'Bentuk gigi terkikis', 'Bentuk gigi tampak terkikis atau aus', 'minor', 1, 'gigi', 1, '2026-07-26 11:13:17'),
(6, 'G06', 'Bercak merah atau putih dalam mulut', 'Adanya bercak berwarna merah atau putih di dalam rongga mulut', 'mayor', 1.5, 'umum', 1, '2026-07-26 11:13:17'),
(7, 'G07', 'Bibir atau mulut terasa kesemutan', 'Rasa kesemutan pada bibir atau area mulut', 'minor', 1, 'umum', 1, '2026-07-26 11:13:17'),
(8, 'G08', 'Bibir kering', 'Bibir terasa kering dan dehidrasi', 'minor', 0.8, 'umum', 1, '2026-07-26 11:13:17'),
(9, 'G09', 'Bibir mudah berdarah', 'Bibir mudah mengalami pendarahan tanpa sebab yang jelas', 'minor', 1, 'umum', 1, '2026-07-26 11:13:17'),
(10, 'G10', 'Bibir pecah-pecah', 'Bibir terlihat retak atau pecah-pecah', 'minor', 1, 'umum', 1, '2026-07-26 11:13:17'),
(11, 'G11', 'Bibir tampak bengkak', 'Pembengkakan pada bibir yang terlihat jelas', 'minor', 1, 'umum', 1, '2026-07-26 11:13:17'),
(12, 'G12', 'Bibir terasa perih', 'Rasa perih atau sakit pada bibir', 'minor', 1, 'umum', 1, '2026-07-26 11:13:17'),
(13, 'G13', 'Gigi berantakan', 'Susunan gigi tidak rapi dan berantakan', 'minor', 1, 'gigi', 1, '2026-07-26 11:13:17'),
(14, 'G14', 'Gigi berubah warna', 'Perubahan warna gigi menjadi kuning, coklat, atau gelap', 'minor', 1, 'gigi', 1, '2026-07-26 11:13:17'),
(15, 'G15', 'Gigi goyang', 'Gigi terasa tidak stabil dan mudah bergerak', 'minor', 1, 'gigi', 1, '2026-07-26 11:13:17'),
(16, 'G16', 'Gigi renggang', 'Adanya celah atau jarak antar gigi yang lebih lebar dari normal', 'minor', 1, 'gigi', 1, '2026-07-26 11:13:17'),
(17, 'G17', 'Gigi sulung yang tak kunjung tanggal', 'Gigi susu masih tetap ada meskipun seharusnya sudah tanggal', 'minor', 1, 'gigi', 1, '2026-07-26 11:13:17'),
(18, 'G18', 'Gigi terasa nyeri, ngilu, sensitif', 'Nyeri, ngilu, dan sensitivitas gigi terhadap rasa manis, panas, atau dingin', 'minor', 1, 'gigi', 1, '2026-07-26 11:13:17'),
(19, 'G19', 'Gigi terasa sakit atau berdenyut', 'Rasa sakit atau berdenyut pada gigi', 'minor', 1, 'gigi', 1, '2026-07-26 11:13:17'),
(20, 'G20', 'Gigi tonggos', 'Gigi yang menonjol ke depan atau posisi yang tidak normal', 'minor', 1, 'gigi', 1, '2026-07-26 11:13:17'),
(21, 'G21', 'Gingsul', 'Adanya gingsul atau pertumbuhan gigi di area yang tidak semestinya', 'minor', 1, 'gigi', 1, '2026-07-26 11:13:17'),
(22, 'G22', 'Gusi meradang', 'Peradangan pada gusi yang menyebabkan kemerahan dan bengkak', 'minor', 1, 'gusi', 1, '2026-07-26 11:13:17'),
(23, 'G23', 'Gusi mudah berdarah', 'Gusi mudah berdarah saat menyikat gigi atau tanpa sebab', 'minor', 1, 'gusi', 1, '2026-07-26 11:13:17'),
(24, 'G24', 'Gusi tampak merah dan bengkak', 'Warna gusi kemerahan dan terlihat bengkak', 'minor', 1, 'gusi', 1, '2026-07-26 11:13:17'),
(25, 'G25', 'Gusi terasa sakit atau nyeri', 'Rasa sakit atau nyeri pada area gusi', 'minor', 1, 'gusi', 1, '2026-07-26 11:13:17'),
(26, 'G26', 'Gusi yang turun membuat gigi terlihat lebih panjang', 'Penurunan gusi sehingga akar gigi terlihat dan gigi terlihat lebih panjang', 'minor', 1, 'gusi', 1, '2026-07-26 11:13:17'),
(27, 'G27', 'Hilangnya papila (lidah licin)', 'Hilangnya papila gustasi pada lidah sehingga lidah terlihat licin', 'minor', 0.8, 'lidah', 1, '2026-07-26 11:13:17'),
(28, 'G28', 'Keretakan pada permukaan lidah', 'Adanya retakan atau keretakan pada permukaan lidah', 'minor', 0.8, 'lidah', 1, '2026-07-26 11:13:17'),
(29, 'G29', 'Kulit di sekitar bibir/mulut terasa gatal', 'Rasa gatal pada kulit sekitar bibir atau mulut', 'minor', 0.8, 'umum', 1, '2026-07-26 11:13:17'),
(30, 'G30', 'Lidah mengalami nyeri', 'Rasa sakit pada lidah', 'minor', 1, 'lidah', 1, '2026-07-26 11:13:17'),
(31, 'G31', 'Luka nyeri saat tersentuh', 'Luka di mulut yang terasa sakit ketika disentuh', 'mayor', 1.5, 'umum', 1, '2026-07-26 11:13:17'),
(32, 'G32', 'Mulut Kering', 'Mulut terasa kering karena produksi air liur berkurang', 'minor', 0.8, 'umum', 1, '2026-07-26 11:13:17'),
(33, 'G33', 'Pembengkakan kelenjar getah bening', 'Kelenjar getah bening di leher membesar dan terasa nyeri', 'minor', 1, 'umum', 1, '2026-07-26 11:13:17'),
(34, 'G34', 'Permukaan gigi berubah bentuk seperti patah', 'Permukaan gigi mengalami perubahan bentuk atau terlihat seperti patah', 'minor', 1, 'gigi', 1, '2026-07-26 11:13:17'),
(35, 'G35', 'Perubahan warna lidah (kemerahan/pucat)', 'Warna lidah berubah menjadi kemerahan atau pucat', 'minor', 0.8, 'lidah', 1, '2026-07-26 11:13:17'),
(36, 'G36', 'Rahang terasa kaku atau sakit', 'Rahang terasa kaku atau sakit saat digerakkan', 'minor', 1, 'umum', 1, '2026-07-26 11:13:17'),
(37, 'G37', 'Rasa tidak nyaman, asam, atau pahit di mulut', 'Rasa asam atau pahit yang tetap di mulut', 'minor', 0.8, 'umum', 1, '2026-07-26 11:13:17'),
(38, 'G38', 'Sakit saat mengunyah atau mengigit', 'Nyeri saat melakukan aktivitas mengunyah atau mengigit', 'minor', 1, 'gigi', 1, '2026-07-26 11:13:17'),
(39, 'G39', 'Sakit tenggorokan', 'Nyeri atau sakit pada area tenggorokan', 'minor', 1, 'umum', 1, '2026-07-26 11:13:17'),
(40, 'G40', 'Sulit atau sakit saat menelan', 'Rasa sakit atau kesulitan saat menelan makanan atau minuman', 'minor', 1, 'umum', 1, '2026-07-26 11:13:17'),
(41, 'G41', 'Cekungan tajam berbentuk huruf V pada leher gigi', 'Adanya cekungan dalam dan tajam di area leher gigi dekat gusi', 'minor', 1, 'gigi', 1, '2026-07-26 11:13:17'),
(42, 'G42', 'Terdapat lubang pada gigi', 'Adanya lubang atau cavity pada permukaan gigi', 'mayor', 1.5, 'gigi', 1, '2026-07-26 11:13:17'),
(43, 'G43', 'Luka melepuh (lenting) di sekitar mulut/bibir', 'Luka berisi air (lepuh) di sekitar area mulut atau bibir', 'mayor', 1.5, 'umum', 1, '2026-07-26 11:13:17'),
(44, 'G44', 'Terdapat nanah antara gigi dan gusi', 'Adanya nanah atau cairan bernanah di sela gigi dan gusi', 'mayor', 1.5, 'gusi', 1, '2026-07-26 11:13:17'),
(45, 'G45', 'Terjadi demam', 'Suhu tubuh meningkat di atas normal', 'minor', 1, 'umum', 1, '2026-07-26 11:13:17'),
(46, 'G46', 'Benih gigi dengan posisi abnormal', 'Pertumbuhan gigi yang tumbuh di posisi yang tidak normal', 'minor', 1, 'gigi', 1, '2026-07-26 11:13:17'),
(47, 'G47', 'Bercak coklat, hitam, atau putih pada gigi', 'Adanya bercak berwarna coklat, hitam, atau putih pada permukaan gigi', 'minor', 1, 'gigi', 1, '2026-07-26 11:13:17');

-- --------------------------------------------------------

--
-- Table structure for table `symptom_contradictions`
--

CREATE TABLE `symptom_contradictions` (
  `id` int(11) NOT NULL,
  `symptom_id_a` int(11) NOT NULL,
  `symptom_id_b` int(11) NOT NULL,
  `reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `symptom_contradictions`
--

INSERT INTO `symptom_contradictions` (`id`, `symptom_id_a`, `symptom_id_b`, `reason`, `created_at`) VALUES
(1, 1, 6, 'Sariawan stomatitis (ulkus aftosa) dan bercak leukoplakia/eritroleukoplakia adalah lesi mukosa berbeda yang perlu evaluasi terpisah', '2026-07-27 08:51:14'),
(2, 42, 5, 'Lubang gigi (karies) dan gigi terkikis (abrasi) memiliki etiologi & penanganan berbeda', '2026-07-27 08:51:14'),
(3, 43, 1, 'Luka melepuh berisi air (herpes labialis) secara mutual eksklusif dengan ulkus aftosa (sariawan)', '2026-07-27 08:51:14'),
(4, 43, 31, 'Lepuhan vesikel (herpes) vs luka nyeri saat tersentuh (ulkus aftosa) adalah dua entitas berbeda', '2026-07-27 08:51:14'),
(5, 20, 21, 'Gigi tonggos (protrusi) dan gingsul (rotasi/crowding) adalah maloklusi dengan arah berlawanan', '2026-07-27 08:51:14');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `gender` enum('male','female') DEFAULT NULL,
  `role` enum('superadmin','admin','doctor') DEFAULT 'admin',
  `is_active` tinyint(1) DEFAULT 1,
  `must_change_password` tinyint(1) DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `gender`, `role`, `is_active`, `must_change_password`, `last_login`, `created_at`) VALUES
(1, 'admin', '$2y$10$KaPc/xLt4m2qeEOciPMx2ukt5FzXtfTfr7g3p2P7WOGZAnePeNBAW', 'Administrator', NULL, 'superadmin', 1, 0, '2026-07-28 08:57:04', '2026-07-26 11:13:17'),
(6, 'dr_agung', '$2y$10$KaPc/xLt4m2qeEOciPMx2ukt5FzXtfTfr7g3p2P7WOGZAnePeNBAW', 'dr. Agung P.', 'male', 'doctor', 1, 1, NULL, '2026-07-27 11:43:17'),
(7, 'dr_sari', '$2y$10$KaPc/xLt4m2qeEOciPMx2ukt5FzXtfTfr7g3p2P7WOGZAnePeNBAW', 'dr. Sari M.', 'female', 'doctor', 1, 1, NULL, '2026-07-27 11:43:17'),
(8, 'dr_bayu', '$2y$10$KaPc/xLt4m2qeEOciPMx2ukt5FzXtfTfr7g3p2P7WOGZAnePeNBAW', 'dr. Bayu W.', 'male', 'doctor', 1, 1, NULL, '2026-07-27 11:43:17');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_audit_user` (`user_id`),
  ADD KEY `idx_audit_action` (`action`),
  ADD KEY `idx_audit_created` (`created_at`);

--
-- Indexes for table `clinic_settings`
--
ALTER TABLE `clinic_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `diagnosis_results`
--
ALTER TABLE `diagnosis_results`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `idx_diagnosis_created` (`created_at`),
  ADD KEY `idx_diagnosis_status` (`approval_status`),
  ADD KEY `idx_diagnosis_patient` (`patient_name`),
  ADD KEY `idx_diagnosis_disease` (`disease_id`),
  ADD KEY `idx_fp` (`session_fingerprint`);

--
-- Indexes for table `diseases`
--
ALTER TABLE `diseases`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `disease_code` (`disease_code`),
  ADD KEY `idx_diseases_active` (`is_active`),
  ADD KEY `idx_diseases_name` (`disease_name`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_feedback_diagnosis` (`diagnosis_result_id`);

--
-- Indexes for table `patients`
--
ALTER TABLE `patients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `medical_record_no` (`medical_record_no`),
  ADD KEY `idx_patients_name` (`full_name`),
  ADD KEY `idx_patients_created` (`created_at`);

--
-- Indexes for table `patient_queue`
--
ALTER TABLE `patient_queue`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `queue_number` (`queue_number`),
  ADD KEY `diagnosis_result_id` (`diagnosis_result_id`),
  ADD KEY `assigned_doctor_id` (`assigned_doctor_id`),
  ADD KEY `idx_queue_status` (`status`),
  ADD KEY `idx_queue_created` (`created_at`);

--
-- Indexes for table `rules`
--
ALTER TABLE `rules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `rule_code` (`rule_code`),
  ADD KEY `idx_rules_active` (`is_active`),
  ADD KEY `idx_rules_disease` (`disease_id`);

--
-- Indexes for table `rule_symptoms`
--
ALTER TABLE `rule_symptoms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_rule_symptom` (`rule_id`,`symptom_id`),
  ADD KEY `idx_rule_symptoms_symptom` (`symptom_id`);

--
-- Indexes for table `symptoms`
--
ALTER TABLE `symptoms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `symptom_code` (`symptom_code`),
  ADD KEY `idx_symptoms_active` (`is_active`),
  ADD KEY `idx_symptoms_category` (`category`),
  ADD KEY `idx_symptoms_type` (`symptom_type`);

--
-- Indexes for table `symptom_contradictions`
--
ALTER TABLE `symptom_contradictions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_contradiction` (`symptom_id_a`,`symptom_id_b`),
  ADD KEY `symptom_id_b` (`symptom_id_b`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=99;

--
-- AUTO_INCREMENT for table `clinic_settings`
--
ALTER TABLE `clinic_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `diagnosis_results`
--
ALTER TABLE `diagnosis_results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `diseases`
--
ALTER TABLE `diseases`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `patients`
--
ALTER TABLE `patients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `patient_queue`
--
ALTER TABLE `patient_queue`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `rules`
--
ALTER TABLE `rules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `rule_symptoms`
--
ALTER TABLE `rule_symptoms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=104;

--
-- AUTO_INCREMENT for table `symptoms`
--
ALTER TABLE `symptoms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `symptom_contradictions`
--
ALTER TABLE `symptom_contradictions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `diagnosis_results`
--
ALTER TABLE `diagnosis_results`
  ADD CONSTRAINT `diagnosis_results_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `diagnosis_results_ibfk_2` FOREIGN KEY (`disease_id`) REFERENCES `diseases` (`id`);

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`diagnosis_result_id`) REFERENCES `diagnosis_results` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `patient_queue`
--
ALTER TABLE `patient_queue`
  ADD CONSTRAINT `patient_queue_ibfk_1` FOREIGN KEY (`diagnosis_result_id`) REFERENCES `diagnosis_results` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `patient_queue_ibfk_2` FOREIGN KEY (`assigned_doctor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `rules`
--
ALTER TABLE `rules`
  ADD CONSTRAINT `rules_ibfk_1` FOREIGN KEY (`disease_id`) REFERENCES `diseases` (`id`);

--
-- Constraints for table `rule_symptoms`
--
ALTER TABLE `rule_symptoms`
  ADD CONSTRAINT `rule_symptoms_ibfk_1` FOREIGN KEY (`rule_id`) REFERENCES `rules` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `rule_symptoms_ibfk_2` FOREIGN KEY (`symptom_id`) REFERENCES `symptoms` (`id`);

--
-- Constraints for table `symptom_contradictions`
--
ALTER TABLE `symptom_contradictions`
  ADD CONSTRAINT `symptom_contradictions_ibfk_1` FOREIGN KEY (`symptom_id_a`) REFERENCES `symptoms` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `symptom_contradictions_ibfk_2` FOREIGN KEY (`symptom_id_b`) REFERENCES `symptoms` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
