-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 01, 2026 at 03:21 AM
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
-- Database: `expense_tracker_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_activity_logs`
--

DROP TABLE IF EXISTS `admin_activity_logs`;
CREATE TABLE `admin_activity_logs` (
  `log_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `admin_email` varchar(100) NOT NULL,
  `action` varchar(100) NOT NULL,
  `target_user_id` int(11) DEFAULT NULL,
  `target_user_email` varchar(100) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- RELATIONSHIPS FOR TABLE `admin_activity_logs`:
--

--
-- Dumping data for table `admin_activity_logs`
--

INSERT INTO `admin_activity_logs` (`log_id`, `admin_id`, `admin_email`, `action`, `target_user_id`, `target_user_email`, `details`, `ip_address`, `created_at`) VALUES
(1, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-02-08 22:45:05'),
(2, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-02-08 22:54:28'),
(3, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-02-08 23:22:57'),
(4, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-02-08 23:31:57'),
(5, 0, 'superadmin@system.local', 'CREATE_USER', 3, 'b1@yahoo.com', 'Created admin: b1@yahoo.com', '::1', '2026-02-08 23:34:13'),
(6, 0, 'superadmin@system.local', 'CREATE_USER', 4, 'c1@yahoo.com', 'Created user: c1@yahoo.com', '::1', '2026-02-08 23:34:47'),
(7, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-02-08 23:41:17'),
(8, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-02-09 00:50:45'),
(9, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-02-09 02:11:56'),
(10, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-02-09 02:16:44'),
(11, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-02-09 02:18:04'),
(12, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-02-09 02:18:26'),
(13, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-02-09 02:18:29'),
(14, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-02-09 02:18:32'),
(15, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-02-09 02:19:35'),
(16, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-02-09 02:19:41'),
(17, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-02-09 02:27:39'),
(18, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-02-09 02:30:43'),
(19, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-02-09 02:34:52'),
(20, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-02-09 02:34:57'),
(21, 3, 'b1@yahoo.com', 'UNLOCK_ACCOUNT', 4, 'c1@yahoo.com', 'Account unlocked by admin', '::1', '2026-02-09 03:07:35'),
(22, 3, 'b1@yahoo.com', 'ACCOUNT_UNLOCKED', 4, 'c1@yahoo.com', 'Account manually unlocked by admin - User: smith', '::1', '2026-02-09 03:07:35'),
(23, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-02-09 03:08:15'),
(24, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-02-09 03:08:30'),
(25, 3, 'b1@yahoo.com', 'EXPORTED_DATA', NULL, NULL, 'Exported activity logs to CSV', '::1', '2026-02-09 03:08:30'),
(26, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-02-11 01:42:42'),
(27, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-02-11 01:44:08'),
(28, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-02-11 01:44:54'),
(29, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-02-13 00:16:44'),
(30, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-02-13 00:57:07'),
(31, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-05-31 16:16:38'),
(32, 0, 'superadmin@system.local', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-05-31 16:17:49'),
(33, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-05-31 16:21:03'),
(34, 0, 'superadmin@system.local', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-05-31 16:22:00'),
(35, 0, 'superadmin@system.local', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-05-31 16:22:47'),
(36, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-05-31 16:32:33'),
(37, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-05-31 17:07:52'),
(38, 0, 'superadmin@system.local', 'UNLOCK_ACCOUNT', 3, 'b1@yahoo.com', 'Account unlocked by admin', '::1', '2026-05-31 17:08:21'),
(39, 0, 'superadmin@system.local', 'ACCOUNT_UNLOCKED', 3, 'b1@yahoo.com', 'Account manually unlocked by admin - User: john', '::1', '2026-05-31 17:08:21'),
(40, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-05-31 17:10:25'),
(41, 0, 'superadmin@system.local', 'UNLOCK_ACCOUNT', 3, 'b1@yahoo.com', 'Account unlocked by admin', '::1', '2026-05-31 17:10:45'),
(42, 0, 'superadmin@system.local', 'ACCOUNT_UNLOCKED', 3, 'b1@yahoo.com', 'Account manually unlocked by admin - User: john', '::1', '2026-05-31 17:10:45'),
(43, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-05-31 18:06:30'),
(44, 0, 'superadmin@system.local', 'CREATE_USER', 5, 'x1@yahoo.com', 'Created user: x1@yahoo.com', '::1', '2026-05-31 18:07:50'),
(45, 0, 'superadmin@system.local', 'USER_CREATED', NULL, 'x1@yahoo.com', 'New user account created - Name: xoxoxox', '::1', '2026-05-31 18:07:50'),
(46, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-05-31 19:30:18'),
(47, 0, 'superadmin@system.local', 'CREATE_USER', 6, 'vv@yahoo.com', 'Created user: vv@yahoo.com', '::1', '2026-05-31 19:31:49'),
(48, 0, 'superadmin@system.local', 'USER_CREATED', NULL, 'vv@yahoo.com', 'New user account created - Name: vvbbbnnn', '::1', '2026-05-31 19:31:49'),
(49, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-05-31 21:03:02'),
(50, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-05-31 21:08:42'),
(51, 0, 'superadmin@system.local', 'UNLOCK_ACCOUNT', 3, 'b1@yahoo.com', 'Account unlocked by admin', '::1', '2026-05-31 21:09:16'),
(52, 0, 'superadmin@system.local', 'ACCOUNT_UNLOCKED', 3, 'b1@yahoo.com', 'Account manually unlocked by admin - User: john', '::1', '2026-05-31 21:09:16'),
(53, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-05-31 21:18:38'),
(54, 0, 'superadmin@system.local', 'UNLOCK_ACCOUNT', 3, 'b1@yahoo.com', 'Account unlocked by admin', '::1', '2026-05-31 21:18:53'),
(55, 0, 'superadmin@system.local', 'ACCOUNT_UNLOCKED', 3, 'b1@yahoo.com', 'Account manually unlocked by admin - User: john', '::1', '2026-05-31 21:18:53'),
(56, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-05-31 21:20:32'),
(57, 0, 'superadmin@system.local', 'UNLOCK_ACCOUNT', 3, 'b1@yahoo.com', 'Account unlocked by admin', '::1', '2026-05-31 21:20:46'),
(58, 0, 'superadmin@system.local', 'ACCOUNT_UNLOCKED', 3, 'b1@yahoo.com', 'Account manually unlocked by admin - User: john', '::1', '2026-05-31 21:20:46'),
(59, 0, 'superadmin@system.local', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-05-31 21:20:54'),
(60, 0, 'superadmin@system.local', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-05-31 21:35:10'),
(61, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-05-31 21:40:11'),
(62, 0, 'superadmin@system.local', 'UNLOCK_ACCOUNT', 3, 'b1@yahoo.com', 'Account unlocked by admin', '::1', '2026-05-31 21:40:22'),
(63, 0, 'superadmin@system.local', 'ACCOUNT_UNLOCKED', 3, 'b1@yahoo.com', 'Account manually unlocked by admin - User: john', '::1', '2026-05-31 21:40:22'),
(64, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-05-31 21:47:22'),
(65, 0, 'superadmin@system.local', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-05-31 21:47:49'),
(66, 0, 'superadmin@system.local', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-05-31 21:52:00'),
(67, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-05-31 21:53:12'),
(68, 0, 'superadmin@system.local', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-05-31 21:53:33'),
(69, 0, 'superadmin@system.local', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-05-31 21:54:59'),
(70, 0, 'superadmin@system.local', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-05-31 21:55:09'),
(71, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-05-31 22:24:43'),
(72, 0, 'superadmin@system.local', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-05-31 22:25:15'),
(73, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-06-01 00:19:03'),
(74, 0, 'superadmin@system.local', 'PASSWORD_RESET', 3, 'b1@yahoo.com', 'Admin reset password for john (b1@yahoo.com). Forced password change enabled.', '::1', '2026-06-01 00:23:08'),
(75, 3, 'b1@yahoo.com', 'VIEWED_ACTIVITY_LOGS', NULL, NULL, 'Admin accessed activity logs page', '::1', '2026-06-01 00:28:07'),
(76, 0, 'superadmin@system.local', 'SUPER_ADMIN_LOGIN', NULL, NULL, 'Super admin logged in', '::1', '2026-06-01 00:59:52'),
(77, 0, 'superadmin@system.local', 'PASSWORD_RESET', 2, 'a1@yahoo.com', 'Admin reset password for ady (a1@yahoo.com). Forced password change enabled.', '::1', '2026-06-01 01:01:41');

-- --------------------------------------------------------

--
-- Table structure for table `budgets`
--

DROP TABLE IF EXISTS `budgets`;
CREATE TABLE `budgets` (
  `budget_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `budget_amount` decimal(10,2) NOT NULL,
  `budget_period` varchar(20) DEFAULT 'monthly',
  `start_date` date DEFAULT NULL,
  `month_year` varchar(7) NOT NULL,
  `spent_amount` decimal(10,2) DEFAULT 0.00,
  `period_type` enum('weekly','monthly','yearly') DEFAULT 'monthly',
  `month` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `alert_threshold` int(11) DEFAULT 80,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- RELATIONSHIPS FOR TABLE `budgets`:
--   `user_id`
--       `users` -> `user_id`
--   `category_id`
--       `categories` -> `category_id`
--

--
-- Dumping data for table `budgets`
--

INSERT INTO `budgets` (`budget_id`, `user_id`, `category_id`, `budget_amount`, `budget_period`, `start_date`, `month_year`, `spent_amount`, `period_type`, `month`, `year`, `alert_threshold`, `is_active`, `created_at`, `updated_at`) VALUES
(5, 1, 14, 600.00, 'monthly', NULL, '', 0.00, 'monthly', 2, 2026, 80, 1, '2026-02-08 03:51:40', '2026-02-08 03:51:40'),
(7, 1, 6, 200.00, 'monthly', NULL, '', 0.00, 'monthly', 2, 2026, 80, 1, '2026-02-08 03:56:48', '2026-02-08 03:56:48'),
(8, 1, 10, 300.00, 'monthly', NULL, '', 0.00, 'monthly', 2, 2026, 80, 1, '2026-02-08 03:57:04', '2026-02-08 03:57:04'),
(9, 2, 7, 100.00, 'monthly', NULL, '', 0.00, 'monthly', 2, 2026, 80, 1, '2026-02-08 21:41:37', '2026-02-08 21:41:37'),
(10, 2, 13, 670.00, 'monthly', NULL, '', 0.00, 'monthly', 2, 2026, 80, 1, '2026-02-08 21:41:50', '2026-02-08 21:41:50'),
(12, 3, 13, 700.00, 'monthly', NULL, '', 0.00, 'monthly', 2, 2026, 80, 1, '2026-02-11 03:19:32', '2026-02-11 03:19:32'),
(13, 3, 18, 100.00, 'monthly', NULL, '', 0.00, 'monthly', 2, 2026, 80, 1, '2026-02-11 03:19:41', '2026-02-11 03:19:41'),
(14, 3, 6, 250.00, 'monthly', NULL, '', 0.00, 'monthly', 2, 2026, 80, 1, '2026-02-11 03:19:51', '2026-02-11 03:19:51'),
(15, 3, 8, 300.00, 'monthly', NULL, '', 0.00, 'monthly', 12, 2025, 80, 1, '2026-02-11 22:36:52', '2026-02-11 22:36:52'),
(16, 3, 10, 1000.00, 'monthly', NULL, '', 0.00, 'monthly', 1, 2026, 80, 1, '2026-06-01 00:29:25', '2026-06-01 00:29:25'),
(20, 3, 12, 1000.00, 'monthly', NULL, '', 0.00, 'monthly', 6, 2026, 80, 1, '2026-06-01 00:34:33', '2026-06-01 00:34:33'),
(21, 3, 20, 500.00, 'monthly', NULL, '', 0.00, 'monthly', 6, 2026, 80, 1, '2026-06-01 00:35:16', '2026-06-01 00:35:16'),
(22, 6, 10, 200.00, 'monthly', NULL, '', 0.00, 'monthly', 6, 2026, 80, 1, '2026-06-01 00:39:19', '2026-06-01 00:39:19'),
(24, 6, 10, 500.00, 'monthly', '2026-07-01', '2026-07', 0.00, 'monthly', 7, 2026, 80, 1, '2026-06-01 00:51:23', '2026-06-01 00:51:23'),
(25, 6, 12, 200.00, 'monthly', '2026-06-01', '2026-06', 0.00, 'monthly', 6, 2026, 80, 1, '2026-06-01 00:52:37', '2026-06-01 00:52:37'),
(26, 6, 12, 100.00, 'monthly', '2026-07-01', '2026-07', 0.00, 'monthly', 7, 2026, 80, 1, '2026-06-01 00:54:24', '2026-06-01 00:54:24'),
(27, 2, 10, 100.00, 'monthly', '2026-06-01', '2026-06', 0.00, 'monthly', 6, 2026, 80, 1, '2026-06-01 01:06:21', '2026-06-01 01:06:21'),
(28, 2, 12, 200.00, 'monthly', '2026-07-01', '2026-07', 0.00, 'monthly', 7, 2026, 80, 1, '2026-06-01 01:06:38', '2026-06-01 01:06:38');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `category_name` varchar(50) NOT NULL,
  `category_type` enum('income','expense') NOT NULL,
  `icon` varchar(50) DEFAULT 'default',
  `color` varchar(7) DEFAULT '#6c757d',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- RELATIONSHIPS FOR TABLE `categories`:
--   `user_id`
--       `users` -> `user_id`
--

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `user_id`, `category_name`, `category_type`, `icon`, `color`, `is_active`, `created_at`) VALUES
(1, NULL, 'Salary', 'income', 'briefcase', '#28a745', 1, '2026-02-07 04:05:20'),
(2, NULL, 'Freelance', 'income', 'laptop', '#17a2b8', 1, '2026-02-07 04:05:20'),
(3, NULL, 'Investment', 'income', 'chart-line', '#6f42c1', 1, '2026-02-07 04:05:20'),
(4, NULL, 'Gift', 'income', 'gift', '#fd7e14', 1, '2026-02-07 04:05:20'),
(5, NULL, 'Other Income', 'income', 'plus-circle', '#6c757d', 1, '2026-02-07 04:05:20'),
(6, NULL, 'Food & Dining', 'expense', 'utensils', '#dc3545', 1, '2026-02-07 04:05:20'),
(7, NULL, 'Transport', 'expense', 'car', '#ffc107', 1, '2026-02-07 04:05:20'),
(8, NULL, 'Shopping', 'expense', 'shopping-bag', '#e83e8c', 1, '2026-02-07 04:05:20'),
(9, NULL, 'Entertainment', 'expense', 'film', '#6610f2', 1, '2026-02-07 04:05:20'),
(10, NULL, 'Bills & Utilities', 'expense', 'file-invoice', '#fd7e14', 1, '2026-02-07 04:05:20'),
(11, NULL, 'Healthcare', 'expense', 'heartbeat', '#20c997', 1, '2026-02-07 04:05:20'),
(12, NULL, 'Education', 'expense', 'graduation-cap', '#17a2b8', 1, '2026-02-07 04:05:20'),
(13, NULL, 'Housing', 'expense', 'home', '#343a40', 1, '2026-02-07 04:05:20'),
(14, NULL, 'Insurance', 'expense', 'shield', '#6c757d', 1, '2026-02-07 04:05:20'),
(15, NULL, 'Other Expenses', 'expense', 'ellipsis-h', '#adb5bd', 1, '2026-02-07 04:05:20'),
(16, 1, 'Dividends', 'income', 'default', '#009688', 1, '2026-02-08 00:34:02'),
(17, 3, 'Dividends', 'income', 'default', '#ff5722', 1, '2026-02-11 01:47:45'),
(18, 3, 'Subscriptions', 'expense', 'default', '#795548', 1, '2026-02-11 01:48:09'),
(19, 3, 'investment', 'expense', 'default', '#2196f3', 1, '2026-02-11 01:51:14'),
(20, 3, 'Holiday', 'expense', 'default', '#f44336', 1, '2026-02-12 03:07:40');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

DROP TABLE IF EXISTS `login_attempts`;
CREATE TABLE `login_attempts` (
  `attempt_id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempt_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `success` tinyint(1) DEFAULT 0,
  `account_locked_at_time` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- RELATIONSHIPS FOR TABLE `login_attempts`:
--

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`attempt_id`, `email`, `ip_address`, `attempt_time`, `success`, `account_locked_at_time`) VALUES
(6, 'adita_cosa@yahoo.com', '::1', '2026-02-08 21:05:35', 0, 0),
(36, 'superadmin@system.local', '::1', '2026-02-09 00:50:45', 1, 0),
(82, 'b2@yahoo.com', '::1', '2026-02-13 00:15:47', 0, 0),
(83, 'b2@yahoo.com', '::1', '2026-02-13 00:15:47', 0, 0),
(84, 'b2@yahoo.com', '::1', '2026-02-13 00:16:07', 0, 0),
(85, 'b2@yahoo.com', '::1', '2026-02-13 00:16:07', 0, 0),
(87, 'b2@yahoo.com', '::1', '2026-02-13 00:56:16', 0, 0),
(88, 'b2@yahoo.com', '::1', '2026-02-13 00:56:16', 0, 0),
(89, 'b2@yahoo.com', '::1', '2026-02-13 00:56:24', 0, 0),
(90, 'b2@yahoo.com', '::1', '2026-02-13 00:56:24', 0, 0),
(91, 'b2@yahoo.com', '::1', '2026-02-13 00:56:36', 0, 0),
(92, 'b2@yahoo.com', '::1', '2026-02-13 00:56:36', 0, 0),
(97, 'superadmin@system.local', '::1', '2026-05-31 16:16:38', 1, 0),
(98, 'superadmin@system.local', '::1', '2026-05-31 16:21:03', 1, 0),
(99, 'c1@yahoo.com', '::1', '2026-05-31 16:25:32', 0, 0),
(100, 'c1@yahoo.com', '::1', '2026-05-31 16:25:49', 0, 0),
(101, 'c1@yahoo.com', '::1', '2026-05-31 16:26:06', 0, 0),
(102, 'superadmin@system.local', '::1', '2026-05-31 16:32:33', 1, 0),
(108, 'superadmin@system.local', '::1', '2026-05-31 17:07:52', 1, 0),
(114, 'superadmin@system.local', '::1', '2026-05-31 17:10:25', 1, 0),
(115, 'superadmin@system.local', '::1', '2026-05-31 18:06:30', 1, 0),
(116, 'x1@yahoo.com', '::1', '2026-05-31 18:08:23', 0, 0),
(117, 'superadmin@system.local', '::1', '2026-05-31 19:30:18', 1, 0),
(118, 'vv@yahoo.com', '::1', '2026-05-31 19:40:05', 1, 0),
(122, 'superadmin@system.local', '::1', '2026-05-31 21:03:02', 1, 0),
(125, 'vv@yahoo.com', '::1', '2026-05-31 21:06:36', 0, 0),
(126, 'vv@yahoo.com', '::1', '2026-05-31 21:06:41', 0, 0),
(127, 'vv@yahoo.com', '::1', '2026-05-31 21:06:47', 1, 0),
(128, 'superadmin@system.local', '::1', '2026-05-31 21:08:42', 1, 0),
(130, 'vv@yahoo.com', '::1', '2026-05-31 21:16:45', 0, 0),
(131, 'vv@yahoo.com', '::1', '2026-05-31 21:16:52', 1, 0),
(136, 'superadmin@system.local', '::1', '2026-05-31 21:18:38', 1, 0),
(142, 'superadmin@system.local', '::1', '2026-05-31 21:20:32', 1, 0),
(143, 'vv@yahoo.com', '::1', '2026-05-31 21:36:11', 1, 0),
(149, 'superadmin@system.local', '::1', '2026-05-31 21:40:11', 1, 0),
(150, 'b1@yahoo.com', '::1', '2026-05-31 21:40:55', 0, 0),
(151, 'b1@yahoo.com', '::1', '2026-05-31 21:41:01', 0, 0),
(152, 'b1@yahoo.com', '::1', '2026-05-31 21:41:10', 0, 0),
(153, 'b1@yahoo.com', '::1', '2026-05-31 21:41:16', 0, 0),
(154, 'superadmin@system.local', '::1', '2026-05-31 21:47:22', 1, 0),
(155, 'superadmin@system.local', '::1', '2026-05-31 21:53:12', 1, 0),
(156, 'vv@yahoo.com', '::1', '2026-05-31 21:55:57', 1, 0),
(157, 'vv@yahoo.com', '::1', '2026-05-31 22:01:21', 1, 0),
(158, 'b1@yahoo.com', '::1', '2026-05-31 22:10:51', 0, 1),
(159, 'vv@yahoo.com', '::1', '2026-05-31 22:11:09', 1, 0),
(160, 'superadmin@system.local', '::1', '2026-05-31 22:24:43', 1, 0),
(161, 'superadmin@system.local', '::1', '2026-06-01 00:19:03', 1, 0),
(162, 'b1@yahoo.com', '::1', '2026-06-01 00:25:38', 1, 0),
(163, 'b1@yahoo.com', '::1', '2026-06-01 00:26:52', 1, 0),
(164, 'vv@yahoo.com', '::1', '2026-06-01 00:38:31', 1, 0),
(165, 'vv@yahoo.com', '::1', '2026-06-01 00:50:57', 1, 0),
(166, 'superadmin@system.local', '::1', '2026-06-01 00:59:52', 1, 0),
(167, 'a1@yahoo.com', '::1', '2026-06-01 01:02:07', 1, 0),
(168, 'a1@yahoo.com', '::1', '2026-06-01 01:03:37', 0, 0),
(169, 'a1@yahoo.com', '::1', '2026-06-01 01:03:52', 1, 0),
(170, 'a1@yahoo.com', '::1', '2026-06-01 01:05:49', 1, 0),
(171, 'a1@yahoo.com', '::1', '2026-06-01 01:17:03', 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `login_sessions`
--

DROP TABLE IF EXISTS `login_sessions`;
CREATE TABLE `login_sessions` (
  `session_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `login_time` datetime NOT NULL,
  `logout_time` datetime DEFAULT NULL,
  `session_duration` int(11) DEFAULT NULL COMMENT 'Duration in seconds',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `status` enum('active','logged_out','expired') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- RELATIONSHIPS FOR TABLE `login_sessions`:
--   `user_id`
--       `users` -> `user_id`
--

--
-- Dumping data for table `login_sessions`
--

INSERT INTO `login_sessions` (`session_id`, `user_id`, `login_time`, `logout_time`, `session_duration`, `ip_address`, `user_agent`, `status`, `created_at`) VALUES
(1, 1, '2026-02-08 04:15:21', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'active', '2026-02-08 04:15:21'),
(2, 1, '2026-02-08 06:46:46', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'active', '2026-02-08 06:46:46'),
(3, 2, '2026-02-08 19:30:07', '2026-02-08 19:30:41', 34, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-08 19:30:07'),
(4, 1, '2026-02-08 19:32:37', '2026-02-08 19:38:43', 366, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-08 19:32:37'),
(5, 2, '2026-02-08 20:45:02', '2026-02-08 20:45:50', 48, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-08 20:45:02'),
(6, 2, '2026-02-08 20:49:26', '2026-02-08 20:49:29', 3, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-08 20:49:26'),
(7, 1, '2026-02-08 21:05:54', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'active', '2026-02-08 21:05:54'),
(8, 2, '2026-02-08 21:38:05', NULL, NULL, '::1', 'Mozilla/5.0 (Linux; Android 8.0.0; SM-G955U Build/R16NW) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Mobile Safari/537.36', 'active', '2026-02-08 21:38:05'),
(9, 2, '2026-02-08 21:40:10', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'active', '2026-02-08 21:40:10'),
(10, 2, '2026-02-08 22:03:58', '2026-02-08 22:44:41', 2443, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '', '2026-02-08 22:03:58'),
(11, 3, '2026-02-08 23:35:23', '2026-02-08 23:36:30', 67, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-08 23:35:23'),
(12, 4, '2026-02-08 23:36:42', '2026-02-08 23:40:51', 249, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-08 23:36:42'),
(13, 3, '2026-02-08 23:43:01', '2026-02-09 00:09:22', 1581, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-08 23:43:01'),
(14, 3, '2026-02-09 00:09:43', '2026-02-09 00:22:49', 786, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-09 00:09:43'),
(15, 3, '2026-02-09 00:23:07', '2026-02-09 00:27:56', 289, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-09 00:23:07'),
(16, 3, '2026-02-09 00:28:25', '2026-02-09 00:29:59', 94, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-09 00:28:25'),
(17, 3, '2026-02-09 00:37:17', '2026-02-09 00:50:16', 779, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-09 00:37:17'),
(18, 3, '2026-02-09 00:52:39', '2026-02-09 00:53:16', 37, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-09 00:52:39'),
(19, 3, '2026-02-09 00:53:52', '2026-02-09 01:00:45', 413, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-09 00:53:52'),
(20, 3, '2026-02-09 01:01:15', '2026-02-09 01:01:54', 39, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-09 01:01:15'),
(21, 3, '2026-02-09 01:02:22', '2026-02-09 01:07:24', 302, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-09 01:02:22'),
(22, 3, '2026-02-09 01:08:26', '2026-02-09 01:10:24', 118, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-09 01:08:26'),
(23, 3, '2026-02-09 01:12:44', '2026-02-09 01:18:01', 317, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-09 01:12:44'),
(24, 3, '2026-02-09 01:18:52', '2026-02-09 01:20:00', 68, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-09 01:18:52'),
(25, 3, '2026-02-09 01:22:04', '2026-02-09 01:22:16', 12, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-09 01:22:04'),
(26, 3, '2026-02-09 01:22:38', '2026-02-09 01:22:47', 9, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-09 01:22:38'),
(27, 3, '2026-02-09 01:36:24', '2026-02-09 01:36:33', 9, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-09 01:36:24'),
(28, 3, '2026-02-09 01:37:06', '2026-02-09 01:48:41', 695, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-09 01:37:06'),
(29, 3, '2026-02-09 01:49:12', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'active', '2026-02-09 01:49:12'),
(30, 3, '2026-02-11 01:41:43', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'active', '2026-02-11 01:41:43'),
(31, 3, '2026-02-11 01:43:52', '2026-02-11 02:02:01', 1089, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-11 01:43:52'),
(32, 3, '2026-02-11 02:02:51', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'active', '2026-02-11 02:02:51'),
(33, 3, '2026-02-11 02:07:37', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'active', '2026-02-11 02:07:37'),
(34, 3, '2026-02-11 20:28:48', '2026-02-11 21:35:30', 4002, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '', '2026-02-11 20:28:48'),
(35, 3, '2026-02-11 21:35:43', '2026-02-11 22:31:04', 3321, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'logged_out', '2026-02-11 21:35:43'),
(36, 3, '2026-02-11 22:31:23', '2026-02-12 02:57:36', 15973, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '', '2026-02-11 22:31:23'),
(37, 3, '2026-02-12 02:57:55', '2026-02-12 04:07:55', 4200, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '', '2026-02-12 02:57:55'),
(38, 3, '2026-02-12 04:08:16', '2026-02-12 05:52:56', 6280, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '', '2026-02-12 04:08:16'),
(39, 3, '2026-02-12 05:53:12', '2026-02-12 06:47:38', 3266, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '', '2026-02-12 05:53:12'),
(40, 3, '2026-02-13 00:16:22', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'active', '2026-02-13 00:16:22'),
(41, 3, '2026-02-13 00:56:57', '2026-02-13 02:13:56', 4619, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '', '2026-02-13 00:56:57'),
(42, 3, '2026-02-13 02:14:22', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'active', '2026-02-13 02:14:22'),
(43, 6, '2026-05-31 19:40:05', '2026-05-31 19:46:32', 387, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'logged_out', '2026-05-31 19:40:05'),
(44, 6, '2026-05-31 21:06:47', '2026-05-31 21:07:44', 57, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'logged_out', '2026-05-31 21:06:47'),
(45, 6, '2026-05-31 21:16:52', '2026-05-31 21:17:39', 47, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'logged_out', '2026-05-31 21:16:52'),
(46, 6, '2026-05-31 21:36:11', '2026-05-31 21:38:15', 124, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'logged_out', '2026-05-31 21:36:11'),
(47, 6, '2026-05-31 21:55:57', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'active', '2026-05-31 21:55:57'),
(48, 6, '2026-05-31 22:01:21', NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'active', '2026-05-31 22:01:21'),
(49, 6, '2026-05-31 22:11:09', '2026-05-31 22:24:20', 791, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'logged_out', '2026-05-31 22:11:09'),
(50, 3, '2026-06-01 00:25:38', '2026-06-01 00:26:25', 47, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'logged_out', '2026-06-01 00:25:38'),
(51, 3, '2026-06-01 00:26:52', '2026-06-01 00:37:51', 659, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'logged_out', '2026-06-01 00:26:52'),
(52, 6, '2026-06-01 00:38:31', '2026-06-01 00:50:34', 723, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'logged_out', '2026-06-01 00:38:31'),
(53, 6, '2026-06-01 00:50:57', '2026-06-01 00:58:38', 461, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'logged_out', '2026-06-01 00:50:57'),
(54, 2, '2026-06-01 01:02:07', '2026-06-01 01:03:03', 56, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'logged_out', '2026-06-01 01:02:07'),
(55, 2, '2026-06-01 01:03:52', '2026-06-01 01:05:12', 80, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'logged_out', '2026-06-01 01:03:52'),
(56, 2, '2026-06-01 01:05:49', '2026-06-01 01:16:45', 656, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'logged_out', '2026-06-01 01:05:49'),
(57, 2, '2026-06-01 01:17:03', '2026-06-01 01:18:05', 62, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'logged_out', '2026-06-01 01:17:03');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE `password_reset_tokens` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `token` varchar(100) NOT NULL,
  `expiry_date` datetime NOT NULL,
  `used` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- RELATIONSHIPS FOR TABLE `password_reset_tokens`:
--

--
-- Dumping data for table `password_reset_tokens`
--

INSERT INTO `password_reset_tokens` (`id`, `email`, `token`, `expiry_date`, `used`, `created_at`) VALUES
(1, 'adita_cosa@yahoo.com', 'f0d234b487c1772f78db448c0b0cfa5edd4af84cee4f4a4f84bd20590503d195', '2026-02-08 01:05:49', 1, '2026-02-07 23:05:49');

-- --------------------------------------------------------

--
-- Table structure for table `payment_methods`
--

DROP TABLE IF EXISTS `payment_methods`;
CREATE TABLE `payment_methods` (
  `payment_method_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `method_name` varchar(50) NOT NULL,
  `method_type` enum('cash','card','bank_transfer','digital_wallet','other') NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- RELATIONSHIPS FOR TABLE `payment_methods`:
--   `user_id`
--       `users` -> `user_id`
--

--
-- Dumping data for table `payment_methods`
--

INSERT INTO `payment_methods` (`payment_method_id`, `user_id`, `method_name`, `method_type`, `is_active`, `created_at`) VALUES
(1, NULL, 'Cash', 'cash', 1, '2026-02-07 04:05:20'),
(2, NULL, 'Credit Card', 'card', 1, '2026-02-07 04:05:20'),
(3, NULL, 'Debit Card', 'card', 1, '2026-02-07 04:05:20'),
(4, NULL, 'Bank Transfer', 'bank_transfer', 1, '2026-02-07 04:05:20'),
(5, NULL, 'PayPal', 'digital_wallet', 1, '2026-02-07 04:05:20'),
(6, NULL, 'Other', 'other', 1, '2026-02-07 04:05:20'),
(7, 3, 'Credit Card', 'cash', 1, '2026-02-11 02:57:44'),
(8, 3, 'Debit Card', 'cash', 1, '2026-02-11 02:57:44'),
(9, 3, 'Bank Transfer', 'cash', 1, '2026-02-11 02:57:44'),
(10, 3, 'Direct Debit', 'cash', 1, '2026-02-11 02:57:44'),
(11, 3, 'Cash', 'cash', 1, '2026-02-11 22:31:57'),
(12, 3, 'PayPal', 'digital_wallet', 1, '2026-02-11 22:47:32');

-- --------------------------------------------------------

--
-- Table structure for table `recurring_expenses`
--

DROP TABLE IF EXISTS `recurring_expenses`;
CREATE TABLE `recurring_expenses` (
  `recurring_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `payment_method_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `transaction_type` enum('income','expense') NOT NULL,
  `description` text NOT NULL,
  `frequency` enum('daily','weekly','monthly','yearly') NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `next_occurrence` date NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `auto_create` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- RELATIONSHIPS FOR TABLE `recurring_expenses`:
--   `user_id`
--       `users` -> `user_id`
--   `category_id`
--       `categories` -> `category_id`
--   `payment_method_id`
--       `payment_methods` -> `payment_method_id`
--

-- --------------------------------------------------------

--
-- Table structure for table `savings_goals`
--

DROP TABLE IF EXISTS `savings_goals`;
CREATE TABLE `savings_goals` (
  `goal_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `goal_name` varchar(100) NOT NULL,
  `target_amount` decimal(10,2) NOT NULL,
  `current_amount` decimal(10,2) DEFAULT 0.00,
  `target_date` date DEFAULT NULL,
  `status` enum('active','completed','cancelled') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- RELATIONSHIPS FOR TABLE `savings_goals`:
--   `user_id`
--       `users` -> `user_id`
--

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

DROP TABLE IF EXISTS `transactions`;
CREATE TABLE `transactions` (
  `transaction_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `payment_method_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `transaction_type` enum('income','expense') NOT NULL,
  `transaction_date` date NOT NULL,
  `description` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `tags` varchar(255) DEFAULT NULL,
  `receipt_path` varchar(255) DEFAULT NULL,
  `is_recurring` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- RELATIONSHIPS FOR TABLE `transactions`:
--   `user_id`
--       `users` -> `user_id`
--   `category_id`
--       `categories` -> `category_id`
--   `payment_method_id`
--       `payment_methods` -> `payment_method_id`
--

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`transaction_id`, `user_id`, `category_id`, `payment_method_id`, `amount`, `transaction_type`, `transaction_date`, `description`, `notes`, `tags`, `receipt_path`, `is_recurring`, `created_at`, `updated_at`) VALUES
(6, 1, 16, 4, 1000.00, 'income', '2026-02-08', 'stock market', NULL, NULL, NULL, 0, '2026-02-08 01:56:00', '2026-02-08 01:56:00'),
(7, 1, 6, 1, 50.00, 'expense', '2026-02-08', 'grocery', NULL, NULL, NULL, 0, '2026-02-08 02:01:36', '2026-02-08 02:01:36'),
(8, 1, 1, 4, 2000.00, 'income', '2026-02-08', 'Monthly salary', NULL, NULL, NULL, 0, '2026-02-08 02:09:13', '2026-02-08 02:09:13'),
(9, 1, 14, 2, 400.00, 'expense', '2026-02-08', 'car insurance', NULL, NULL, NULL, 0, '2026-02-08 03:20:09', '2026-02-08 03:20:09'),
(10, 2, 13, 4, 670.00, 'expense', '2026-02-08', 'RENT', NULL, NULL, NULL, 0, '2026-02-08 21:42:20', '2026-02-08 21:42:20'),
(11, 2, 1, 4, 2000.00, 'income', '2026-02-08', 'Monthly salary', NULL, NULL, NULL, 0, '2026-02-08 22:04:54', '2026-02-08 22:04:54'),
(330, 3, 1, 9, 2500.00, 'income', '2025-01-15', 'Monthly Salary', 'Company ABC Ltd', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(331, 3, 13, 10, 750.00, 'expense', '2025-01-15', 'Rent Payment', 'Monthly rent', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(332, 3, 6, 7, 92.45, 'expense', '2025-01-16', 'Tesco Groceries', 'Weekly shopping', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(333, 3, 7, 8, 48.50, 'expense', '2025-01-18', 'Shell Petrol', 'Fuel fill-up', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(334, 3, 13, 10, 85.00, 'expense', '2025-01-20', 'Electricity Bill', 'Monthly electricity', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(335, 3, 6, 7, 67.80, 'expense', '2025-01-22', 'Restaurant Dinner', 'Date night', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(336, 3, 8, 7, 124.99, 'expense', '2025-01-25', 'Amazon Purchase', 'Electronics accessories', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(337, 3, 3, 9, 450.00, 'income', '2025-01-28', 'Freelance Work', 'Side project', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(338, 3, 18, 10, 29.99, 'expense', '2025-01-30', 'Gym Membership', 'Monthly fitness', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(339, 3, 6, 8, 76.30, 'expense', '2025-01-31', 'Sainsbury&#039;s Shopping', 'Groceries', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(340, 3, 13, 10, 145.00, 'expense', '2025-02-02', 'Council Tax', 'Monthly council tax', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(341, 3, 6, 7, 12.45, 'expense', '2025-02-05', 'Costa Coffee', 'Morning coffee', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(342, 3, 9, 7, 28.00, 'expense', '2025-02-08', 'Cinema Tickets', 'Movie night', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(343, 3, 1, 9, 300.00, 'income', '2025-02-10', 'Bonus Payment', 'Performance bonus', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(344, 3, 13, 10, 32.50, 'expense', '2025-02-12', 'Water Bill', 'Quarterly water', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(345, 3, 1, 9, 2500.00, 'income', '2025-02-15', 'Monthly Salary', 'Company ABC Ltd', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(346, 3, 13, 10, 750.00, 'expense', '2025-02-15', 'Rent Payment', 'Monthly rent', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(347, 3, 6, 8, 88.25, 'expense', '2025-02-16', 'Morrisons Groceries', 'Weekly shopping', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(348, 3, 7, 7, 45.60, 'expense', '2025-02-18', 'Trainline Tickets', 'Train to London', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(349, 3, 18, 7, 9.99, 'expense', '2025-02-20', 'Netflix Subscription', 'Monthly streaming', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(350, 3, 11, 8, 23.50, 'expense', '2025-02-22', 'Boots Pharmacy', 'Medicines and toiletries', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(351, 3, 13, 10, 95.00, 'expense', '2025-02-25', 'Gas Bill', 'Monthly heating', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(352, 3, 3, 9, 650.00, 'income', '2025-02-27', 'Consulting Fee', 'Advisory work', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(353, 3, 18, 7, 9.99, 'expense', '2025-02-28', 'Spotify Premium', 'Monthly music', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(354, 3, 6, 8, 15.80, 'expense', '2025-03-03', 'McDonald&#039;s', 'Quick lunch', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(355, 3, 14, 10, 125.00, 'expense', '2025-03-05', 'Car Insurance', 'Monthly car insurance', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(356, 3, 6, 7, 101.75, 'expense', '2025-03-08', 'Asda Shopping', 'Weekly groceries', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(357, 3, 3, 9, 85.50, 'income', '2025-03-10', 'Dividend Payment', 'Stock dividends', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(358, 3, 8, 11, 25.00, 'expense', '2025-03-12', 'Haircut', 'Monthly trim', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(359, 3, 1, 9, 2600.00, 'income', '2025-03-15', 'Monthly Salary', 'Company ABC Ltd - Raise', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(360, 3, 13, 10, 750.00, 'expense', '2025-03-15', 'Rent Payment', 'Monthly rent', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(361, 3, 7, 7, 52.00, 'expense', '2025-03-17', 'Shell Petrol', 'Fuel fill-up', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(362, 3, 13, 10, 35.00, 'expense', '2025-03-19', 'Mobile Phone Bill', 'O2 monthly plan', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(363, 3, 8, 7, 89.99, 'expense', '2025-03-22', 'Zara Clothing', 'Spring wardrobe', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(364, 3, 6, 7, 78.50, 'expense', '2025-03-25', 'Restaurant Meal', 'Birthday celebration', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(365, 3, 3, 9, 725.00, 'income', '2025-03-28', 'Freelance Project', 'Web design work', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(366, 3, 18, 7, 8.99, 'expense', '2025-03-30', 'Amazon Prime', 'Monthly subscription', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(367, 3, 6, 8, 95.60, 'expense', '2025-03-31', 'Tesco Shopping', 'Monthly stock-up', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(368, 3, 13, 10, 145.00, 'expense', '2025-04-05', 'Council Tax', 'Monthly council tax', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(369, 3, 6, 7, 18.75, 'expense', '2025-04-08', 'Starbucks', 'Coffee and pastries', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(370, 3, 1, 9, 100.00, 'income', '2025-04-10', 'Gift Income', 'Birthday gift from parents', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(371, 3, 13, 10, 78.00, 'expense', '2025-04-12', 'Electricity Bill', 'Monthly electricity', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(372, 3, 1, 9, 2600.00, 'income', '2025-04-15', 'Monthly Salary', 'Company ABC Ltd', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(373, 3, 13, 10, 750.00, 'expense', '2025-04-15', 'Rent Payment', 'Monthly rent', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(374, 3, 6, 7, 83.40, 'expense', '2025-04-17', 'Sainsbury&#039;s Groceries', 'Weekly shopping', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(375, 3, 7, 8, 46.80, 'expense', '2025-04-20', 'BP Petrol', 'Fuel fill-up', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(376, 3, 18, 10, 29.99, 'expense', '2025-04-22', 'Gym Membership', 'Monthly fitness', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(377, 3, 3, 12, 55.00, 'income', '2025-04-25', 'eBay Sale', 'Old electronics sold', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(378, 3, 8, 7, 42.50, 'expense', '2025-04-28', 'Waterstones Books', 'New novels', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(379, 3, 13, 10, 88.00, 'expense', '2025-04-30', 'Gas Bill', 'Monthly heating', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(380, 3, 1, 9, 2600.00, 'income', '2025-05-15', 'Monthly Salary', 'Company ABC Ltd', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(381, 3, 13, 10, 750.00, 'expense', '2025-05-15', 'Rent Payment', 'Monthly rent', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(382, 3, 7, 7, 49.90, 'expense', '2025-05-18', 'Esso Petrol', 'Fuel fill-up', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(383, 3, 13, 10, 32.00, 'expense', '2025-05-20', 'Broadband Bill', 'Virgin Media monthly', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(384, 3, 6, 8, 65.40, 'expense', '2025-05-22', 'Lidl Shopping', 'Budget groceries', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(385, 3, 7, 8, 185.00, 'expense', '2025-05-25', 'Car Service', 'Annual MOT and service', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(386, 3, 3, 9, 420.00, 'income', '2025-05-28', 'Consulting Income', 'Advisory session', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(387, 3, 13, 10, 72.00, 'expense', '2025-05-30', 'Gas Bill', 'Monthly heating', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(388, 3, 1, 9, 2600.00, 'income', '2025-06-15', 'Monthly Salary', 'Company ABC Ltd', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(389, 3, 13, 10, 750.00, 'expense', '2025-06-15', 'Rent Payment', 'Monthly rent', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(390, 3, 6, 7, 87.30, 'expense', '2025-06-18', 'Tesco Groceries', 'Weekly shopping', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(391, 3, 9, 7, 42.00, 'expense', '2025-06-22', 'Cinema Date', 'Movie and snacks', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(392, 3, 18, 10, 29.99, 'expense', '2025-06-25', 'Gym Membership', 'Monthly fitness', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(393, 3, 1, 9, 2600.00, 'income', '2025-07-15', 'Monthly Salary', 'Company ABC Ltd', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(394, 3, 13, 10, 750.00, 'expense', '2025-07-15', 'Rent Payment', 'Monthly rent', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(395, 3, 8, 7, 156.80, 'expense', '2025-07-20', 'Amazon Purchase', 'Summer clothes', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(396, 3, 6, 7, 92.50, 'expense', '2025-07-25', 'Restaurant Dinner', 'Family meal', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(397, 3, 1, 9, 2600.00, 'income', '2025-08-15', 'Monthly Salary', 'Company ABC Ltd', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(398, 3, 13, 10, 750.00, 'expense', '2025-08-15', 'Rent Payment', 'Monthly rent', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(399, 3, 7, 8, 54.20, 'expense', '2025-08-18', 'Shell Petrol', 'Fuel fill-up', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(400, 3, 18, 7, 9.99, 'expense', '2025-08-22', 'Spotify Premium', 'Monthly music', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(401, 3, 1, 9, 2700.00, 'income', '2026-01-15', 'Monthly Salary', 'Company ABC Ltd', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(402, 3, 13, 10, 780.00, 'expense', '2026-01-15', 'Rent Payment', 'Monthly rent - increase', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(403, 3, 6, 7, 98.75, 'expense', '2026-01-16', 'Tesco Groceries', 'Weekly shopping', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(404, 3, 7, 8, 51.20, 'expense', '2026-01-18', 'Shell Petrol', 'Fuel fill-up', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(405, 3, 18, 7, 10.99, 'expense', '2026-01-20', 'Netflix Subscription', 'Monthly streaming', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(406, 3, 3, 9, 580.00, 'income', '2026-01-22', 'Freelance Work', 'Design project', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(407, 3, 13, 10, 92.00, 'expense', '2026-01-23', 'Electricity Bill', 'Monthly electricity', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(408, 3, 6, 7, 95.50, 'expense', '2026-01-25', 'Restaurant Dinner', 'Anniversary dinner', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(409, 3, 8, 7, 67.99, 'expense', '2026-01-27', 'Amazon Purchase', 'Home supplies', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(410, 3, 13, 10, 150.00, 'expense', '2026-01-28', 'Council Tax', 'Monthly council tax', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(411, 3, 18, 10, 29.99, 'expense', '2026-01-29', 'Gym Membership', 'Monthly fitness', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(412, 3, 6, 8, 84.30, 'expense', '2026-01-30', 'Morrisons Shopping', 'Groceries', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(413, 3, 3, 9, 125.40, 'income', '2026-01-31', 'Dividend Income', 'Quarterly dividends', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(414, 3, 6, 7, 85.50, 'expense', '2026-02-01', 'Tesco Groceries', 'Weekly shopping', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(415, 3, 7, 8, 45.00, 'expense', '2026-02-01', 'Shell Petrol', 'Fuel fill-up', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(416, 3, 1, 9, 2700.00, 'income', '2026-02-02', 'Monthly Salary', 'Company ABC Ltd', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(417, 3, 13, 10, 780.00, 'expense', '2026-02-03', 'Rent Payment', 'Monthly rent', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(418, 3, 18, 7, 10.99, 'expense', '2026-02-05', 'Netflix Subscription', 'Monthly entertainment', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(419, 3, 13, 10, 36.50, 'expense', '2026-02-05', 'Water Bill', 'Quarterly water', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(420, 3, 8, 7, 35.00, 'expense', '2026-02-07', 'Amazon Purchase', 'Books and supplies', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(421, 3, 6, 7, 14.20, 'expense', '2026-02-08', 'Costa Coffee', 'Weekend coffee', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(422, 3, 13, 10, 35.00, 'expense', '2026-02-09', 'Mobile Phone Bill', 'O2 monthly plan', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(423, 3, 3, 9, 500.00, 'income', '2026-02-10', 'Freelance Work', 'Client XYZ project', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(424, 3, 6, 8, 72.85, 'expense', '2026-02-10', 'Sainsbury&#039;s Shopping', 'Weekly groceries', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(425, 3, 18, 10, 29.99, 'expense', '2026-02-11', 'Gym Membership', 'Monthly fitness', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(426, 3, 7, 7, 48.50, 'expense', '2026-02-11', 'BP Petrol', 'Fuel fill-up', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(427, 3, 18, 7, 9.99, 'expense', '2026-02-11', 'Spotify Premium', 'Monthly music', NULL, NULL, 0, '2026-02-11 23:29:24', '2026-02-11 23:29:24'),
(428, 3, 1, 9, 2000.00, 'income', '2025-11-13', 'salary', NULL, NULL, NULL, 0, '2026-02-12 03:02:13', '2026-02-12 03:02:13'),
(429, 3, 1, 9, 2000.00, 'income', '2025-12-19', 'salary', NULL, NULL, NULL, 0, '2026-02-12 03:02:43', '2026-02-12 03:02:43'),
(430, 3, 1, 9, 2500.00, 'income', '2026-01-01', 'salary', NULL, NULL, NULL, 0, '2026-02-12 03:03:45', '2026-02-12 03:03:45'),
(431, 3, 1, 9, 2500.00, 'income', '2026-02-01', 'salary', NULL, NULL, NULL, 0, '2026-02-12 03:04:09', '2026-02-12 03:04:09'),
(432, 3, 1, 9, 2000.00, 'income', '2025-09-01', 'salary', NULL, NULL, NULL, 0, '2026-02-12 03:06:32', '2026-02-12 03:06:32'),
(433, 3, 20, 1, 2000.00, 'expense', '2025-10-31', 'Holiday', NULL, NULL, NULL, 0, '2026-02-12 03:08:19', '2026-02-12 03:08:19');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `recovery_code_hash` varchar(255) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `user_role` enum('user','admin','superadmin') DEFAULT 'user',
  `is_protected` tinyint(1) DEFAULT 0,
  `currency` varchar(3) DEFAULT 'GBP',
  `date_format` varchar(20) DEFAULT 'DD/MM/YYYY',
  `account_status` enum('active','inactive','suspended') DEFAULT 'active',
  `is_verified` tinyint(1) DEFAULT 0,
  `verification_token` varchar(100) DEFAULT NULL,
  `reset_token` varchar(100) DEFAULT NULL,
  `reset_token_expiry` datetime DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `failed_login_attempts` int(11) DEFAULT 0,
  `account_locked_until` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `account_locked` tinyint(1) DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `failed_attempts` int(11) DEFAULT 0,
  `last_failed_login` timestamp NULL DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- RELATIONSHIPS FOR TABLE `users`:
--

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `email`, `created_by`, `password_hash`, `recovery_code_hash`, `full_name`, `user_role`, `is_protected`, `currency`, `date_format`, `account_status`, `is_verified`, `verification_token`, `reset_token`, `reset_token_expiry`, `last_login`, `is_active`, `failed_login_attempts`, `account_locked_until`, `created_at`, `updated_at`, `account_locked`, `locked_until`, `failed_attempts`, `last_failed_login`, `must_change_password`) VALUES
(1, 'adita_cosa1@yahoo.com', NULL, '$2y$12$IMkll4hFeZ0UWKjbk.5J1uYaPYYkt5jKD9mHsvIUMIKJdcKddzs5O', NULL, 'adrian', 'user', 0, 'GBP', 'DD/MM/YYYY', 'active', 1, NULL, NULL, NULL, '2026-02-08 03:49:18', 1, 0, NULL, '2026-02-07 21:54:18', '2026-02-08 03:49:18', 0, NULL, 0, NULL, 0),
(2, 'a1@yahoo.com', NULL, '$2y$10$ZSeuPy89ffBehvdmTzjvUuOzle0YhhDNc04VaKsCbvG2bFism36pW', NULL, 'ady', 'user', 0, 'GBP', 'DD/MM/YYYY', 'active', 1, NULL, NULL, NULL, '2026-06-01 01:17:03', 1, 0, NULL, '2026-02-08 19:29:31', '2026-06-01 01:17:03', 0, NULL, 0, NULL, 0),
(3, 'b1@yahoo.com', 0, '$2y$10$epBkkaRakyReHb9UX.b/r.4gz5SfwVroIh4uxySfUKFFru4DNRYRq', NULL, 'john', 'admin', 0, 'GBP', 'DD/MM/YYYY', 'active', 0, NULL, NULL, NULL, '2026-06-01 00:26:52', 1, 0, NULL, '2026-02-08 23:34:13', '2026-06-01 00:26:52', 0, NULL, 0, NULL, 0),
(4, 'c1@yahoo.com', 0, '$2y$10$R16k6pe1zFtWEWgb6roeeObcy59.oCXORA.eY07swkMOF69Jd02A.', NULL, 'smith', 'user', 0, 'GBP', 'DD/MM/YYYY', 'active', 0, NULL, NULL, NULL, '2026-02-08 23:36:42', 1, 3, NULL, '2026-02-08 23:34:47', '2026-05-31 16:26:06', 0, NULL, 0, NULL, 0),
(5, 'x1@yahoo.com', 0, '$2y$10$vs4kn7N5p9MycDYYeVmtKe7S.htDPvGfBcHdPwKX3K2zev6wMeR8a', '$2y$10$Cd/j8r0eb/bHuD2in96Mcep2l/IvEDk/XAgQdFfa8b4FGJOFFLMVO', 'xoxoxox', 'user', 0, 'GBP', 'DD/MM/YYYY', 'active', 0, NULL, NULL, NULL, NULL, 1, 1, NULL, '2026-05-31 18:07:50', '2026-05-31 18:08:23', 0, NULL, 0, NULL, 0),
(6, 'vv@yahoo.com', 0, '$2y$10$PPY.Xs5k2JdfpY2ONmTNSO84zth5JQcC7Kq8/e2iRPXjU8so8jxf2', '$2y$10$eTb2YisZ/MDGAAWQaWx8NOz7uJa1YccHLknzPUAwOrs0K6cAjt9Ki', 'vvbbbnnn', 'user', 0, 'GBP', 'DD/MM/YYYY', 'active', 0, NULL, NULL, NULL, '2026-06-01 00:50:57', 1, 0, NULL, '2026-05-31 19:31:49', '2026-06-01 00:50:57', 0, NULL, 0, NULL, 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_activity_logs`
--
ALTER TABLE `admin_activity_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `idx_admin_id` (`admin_id`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `budgets`
--
ALTER TABLE `budgets`
  ADD PRIMARY KEY (`budget_id`),
  ADD UNIQUE KEY `unique_user_category_month` (`user_id`,`category_id`,`month_year`),
  ADD UNIQUE KEY `unique_budget` (`user_id`,`category_id`,`period_type`,`month`,`year`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `idx_user_period` (`user_id`,`year`,`month`),
  ADD KEY `idx_active` (`is_active`),
  ADD KEY `idx_user_month_year` (`user_id`,`month`,`year`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD KEY `idx_user_type` (`user_id`,`category_type`),
  ADD KEY `idx_active` (`is_active`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`attempt_id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_ip` (`ip_address`),
  ADD KEY `idx_attempt_time` (`attempt_time`);

--
-- Indexes for table `login_sessions`
--
ALTER TABLE `login_sessions`
  ADD PRIMARY KEY (`session_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_login_time` (`login_time`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_token` (`token`),
  ADD KEY `idx_email` (`email`);

--
-- Indexes for table `payment_methods`
--
ALTER TABLE `payment_methods`
  ADD PRIMARY KEY (`payment_method_id`),
  ADD KEY `idx_user_active` (`user_id`,`is_active`);

--
-- Indexes for table `recurring_expenses`
--
ALTER TABLE `recurring_expenses`
  ADD PRIMARY KEY (`recurring_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `payment_method_id` (`payment_method_id`),
  ADD KEY `idx_user_active` (`user_id`,`is_active`),
  ADD KEY `idx_next_occurrence` (`next_occurrence`);

--
-- Indexes for table `savings_goals`
--
ALTER TABLE `savings_goals`
  ADD PRIMARY KEY (`goal_id`),
  ADD KEY `idx_user_status` (`user_id`,`status`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`transaction_id`),
  ADD KEY `payment_method_id` (`payment_method_id`),
  ADD KEY `idx_user_date` (`user_id`,`transaction_date`),
  ADD KEY `idx_user_type` (`user_id`,`transaction_type`),
  ADD KEY `idx_category` (`category_id`),
  ADD KEY `idx_date` (`transaction_date`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_status` (`account_status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_activity_logs`
--
ALTER TABLE `admin_activity_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT for table `budgets`
--
ALTER TABLE `budgets`
  MODIFY `budget_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `attempt_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=172;

--
-- AUTO_INCREMENT for table `login_sessions`
--
ALTER TABLE `login_sessions`
  MODIFY `session_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payment_methods`
--
ALTER TABLE `payment_methods`
  MODIFY `payment_method_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `recurring_expenses`
--
ALTER TABLE `recurring_expenses`
  MODIFY `recurring_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `savings_goals`
--
ALTER TABLE `savings_goals`
  MODIFY `goal_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `transaction_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=434;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `budgets`
--
ALTER TABLE `budgets`
  ADD CONSTRAINT `budgets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `budgets_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`);

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `categories_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `login_sessions`
--
ALTER TABLE `login_sessions`
  ADD CONSTRAINT `login_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `payment_methods`
--
ALTER TABLE `payment_methods`
  ADD CONSTRAINT `payment_methods_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `recurring_expenses`
--
ALTER TABLE `recurring_expenses`
  ADD CONSTRAINT `recurring_expenses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `recurring_expenses_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`),
  ADD CONSTRAINT `recurring_expenses_ibfk_3` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`payment_method_id`) ON DELETE SET NULL;

--
-- Constraints for table `savings_goals`
--
ALTER TABLE `savings_goals`
  ADD CONSTRAINT `savings_goals_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`),
  ADD CONSTRAINT `transactions_ibfk_3` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`payment_method_id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
