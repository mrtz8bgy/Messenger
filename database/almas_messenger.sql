-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 07, 2026 at 12:16 AM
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
-- Database: `almas_messenger`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `role` enum('super_admin','admin','moderator') DEFAULT 'admin',
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `email`, `full_name`, `role`, `is_active`, `last_login`, `created_at`) VALUES
(1, 'admin', '$2y$10$Ed1/oTkZEbqAnLk927ye3O1f0wyVyuEpVasYhLl6fKOss8EZsg9WG', 'admin@almas.com', 'مدیر سیستم', 'super_admin', 1, '2026-06-06 21:07:08', '2026-06-01 00:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `admin_logs`
--

CREATE TABLE `admin_logs` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `target_type` varchar(50) DEFAULT NULL,
  `target_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_logs`
--

INSERT INTO `admin_logs` (`id`, `admin_id`, `action`, `target_type`, `target_id`, `details`, `ip_address`, `created_at`) VALUES
(1, 1, 'login', NULL, NULL, NULL, '127.0.0.1', '2026-06-06 18:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `blocks`
--

CREATE TABLE `blocks` (
  `id` int(11) NOT NULL,
  `blocker_id` int(11) NOT NULL,
  `blocked_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `contacts`
--

CREATE TABLE `contacts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `contact_id` int(11) NOT NULL,
  `is_favorite` tinyint(1) DEFAULT 0,
  `nickname` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contacts`
--

INSERT INTO `contacts` (`id`, `user_id`, `contact_id`, `is_favorite`, `nickname`, `created_at`) VALUES
(1, 1, 2, 1, 'سارا جان', '2026-06-01 00:00:00'),
(2, 1, 3, 0, 'رضا', '2026-06-02 00:00:00'),
(3, 1, 4, 1, 'نرگس', '2026-06-03 00:00:00'),
(4, 1, 5, 0, 'علی', '2026-06-04 00:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `friends`
--

CREATE TABLE `friends` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `friend_id` int(11) NOT NULL,
  `status` enum('pending','accepted','blocked') DEFAULT 'pending',
  `favorite` tinyint(1) DEFAULT 0,
  `nickname` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `friends`
--

INSERT INTO `friends` (`id`, `user_id`, `friend_id`, `status`, `favorite`, `nickname`, `created_at`) VALUES
(1, 1, 2, 'accepted', 1, 'سارا جان', '2026-06-01 00:00:00'),
(2, 1, 3, 'accepted', 0, 'رضا', '2026-06-02 00:00:00'),
(3, 1, 4, 'accepted', 1, 'نرگس خانم', '2026-06-03 00:00:00'),
(4, 1, 5, 'accepted', 0, 'علی', '2026-06-04 00:00:00'),
(5, 2, 3, 'accepted', 0, NULL, '2026-06-02 00:00:00'),
(6, 2, 4, 'accepted', 1, 'نرگس جون', '2026-06-03 00:00:00'),
(7, 3, 5, 'accepted', 0, NULL, '2026-06-04 00:00:00'),
(8, 7, 6, 'accepted', 0, NULL, '2026-06-06 20:34:12'),
(9, 2, 6, 'accepted', 0, NULL, '2026-06-06 20:38:02');

-- --------------------------------------------------------

--
-- Table structure for table `friend_requests`
--

CREATE TABLE `friend_requests` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `status` enum('pending','accepted','rejected','blocked') DEFAULT 'pending',
  `message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `responded_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `friend_requests`
--

INSERT INTO `friend_requests` (`id`, `sender_id`, `receiver_id`, `status`, `message`, `created_at`, `responded_at`) VALUES
(1, 5, 1, 'accepted', 'سلام احمد! میشه دوست باشیم؟', '2026-06-04 10:00:00', '2026-06-04 12:00:00'),
(2, 3, 2, 'pending', 'سلام سارا! درخواست دوستی', '2026-06-05 14:00:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `groups`
--

CREATE TABLE `groups` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `owner_id` int(11) NOT NULL,
  `type` enum('group','channel') DEFAULT 'group',
  `avatar` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `privacy` enum('public','private','invite_only') DEFAULT 'public',
  `invite_link` varchar(255) DEFAULT NULL,
  `invite_link_expires` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `groups`
--

INSERT INTO `groups` (`id`, `name`, `description`, `owner_id`, `type`, `avatar`, `is_active`, `privacy`, `invite_link`, `invite_link_expires`, `created_at`, `updated_at`) VALUES
(1, 'توسعه‌دهندگان', 'گروه تبادل تجربیات برنامه‌نویسی', 1, 'group', 'group1.png', 1, 'public', NULL, NULL, '2026-06-01 00:00:00', NULL),
(2, 'طراحی و هنر', 'گروه علاقه‌مندان به طراحی', 2, 'group', 'group2.png', 1, 'public', NULL, NULL, '2026-06-02 00:00:00', NULL),
(3, 'اخبار فناوری', 'کانال اطلاع‌رسانی فناوری', 3, 'channel', 'group3.png', 1, 'public', NULL, NULL, '2026-06-03 00:00:00', NULL),
(4, 'پروژه الماس', 'گروه توسعه پیام‌رسان الماس', 1, 'group', 'group4.png', 1, 'private', NULL, NULL, '2026-06-04 00:00:00', NULL),
(5, 'dev-ops', 'دواپس ارمان', 6, 'group', NULL, 1, 'public', NULL, NULL, '2026-06-06 20:33:07', '2026-06-06 21:58:04'),
(13, 'developer', 'برنامه نویسان گروه ارمان', 6, 'group', NULL, 1, 'public', NULL, NULL, '2026-06-06 21:59:06', '2026-06-06 22:11:19');

-- --------------------------------------------------------

--
-- Table structure for table `group_members`
--

CREATE TABLE `group_members` (
  `group_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `group_members`
--

INSERT INTO `group_members` (`group_id`, `user_id`, `joined_at`) VALUES
(1, 1, '2026-06-01 00:00:00'),
(1, 2, '2026-06-01 00:00:00'),
(1, 3, '2026-06-01 00:00:00'),
(1, 5, '2026-06-01 00:00:00'),
(2, 1, '2026-06-06 21:21:33'),
(2, 2, '2026-06-02 00:00:00'),
(2, 4, '2026-06-02 00:00:00'),
(3, 1, '2026-06-03 00:00:00'),
(3, 3, '2026-06-03 00:00:00'),
(3, 5, '2026-06-03 00:00:00'),
(4, 1, '2026-06-04 00:00:00'),
(4, 2, '2026-06-04 00:00:00'),
(4, 3, '2026-06-04 00:00:00'),
(4, 4, '2026-06-04 00:00:00'),
(4, 5, '2026-06-04 00:00:00'),
(5, 2, '2026-06-06 21:58:02'),
(5, 6, '2026-06-06 20:33:07'),
(5, 7, '2026-06-06 20:52:56'),
(13, 2, '2026-06-06 22:10:55'),
(13, 6, '2026-06-06 21:59:06'),
(13, 7, '2026-06-06 21:59:06');

-- --------------------------------------------------------

--
-- Table structure for table `group_messages`
--

CREATE TABLE `group_messages` (
  `id` int(11) NOT NULL,
  `group_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `message` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `reply_to` int(11) DEFAULT NULL,
  `self_destruct_at` timestamp NULL DEFAULT NULL,
  `is_deleted` tinyint(1) DEFAULT 0,
  `is_edited` tinyint(1) DEFAULT 0,
  `edited_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `group_messages`
--

INSERT INTO `group_messages` (`id`, `group_id`, `sender_id`, `message`, `file_path`, `reply_to`, `self_destruct_at`, `is_deleted`, `is_edited`, `edited_at`, `created_at`) VALUES
(1, 1, 1, 'سلام به همه! به گروه توسعه خوش آمدید', NULL, NULL, NULL, 0, 0, NULL, '2026-06-05 08:00:00'),
(2, 1, 2, 'سلام! ممنون از پذیرش', NULL, NULL, NULL, 0, 0, NULL, '2026-06-05 08:01:00'),
(3, 1, 3, 'چه گروه خوبی!', NULL, NULL, NULL, 0, 0, NULL, '2026-06-05 08:02:00'),
(4, 1, 1, 'این مستند رو مطالعه کنید', 'docs/guide.pdf', NULL, NULL, 0, 0, NULL, '2026-06-05 09:00:00'),
(5, 1, 5, 'ممنون! خیلی مفید بود', NULL, 4, NULL, 0, 0, NULL, '2026-06-05 09:30:00'),
(6, 2, 2, 'سلام دوستان هنرمند!', NULL, NULL, NULL, 0, 0, NULL, '2026-06-05 10:00:00'),
(7, 2, 4, 'سلام! چه خبر', NULL, NULL, NULL, 0, 0, NULL, '2026-06-05 10:01:00'),
(8, 3, 3, 'خبر فوری: آپدیت جدید واتساپ', NULL, NULL, NULL, 0, 0, NULL, '2026-06-05 11:00:00'),
(9, 4, 1, 'جلسه امروز ساعت ۳ برگزار میشه', NULL, NULL, NULL, 0, 0, NULL, '2026-06-05 12:00:00'),
(10, 4, 2, '📷 تصویر', '1780779417_6a2489994d349.jpg', NULL, NULL, 0, 0, NULL, '2026-06-06 20:56:57'),
(11, 5, 2, '📷 تصویر', '1780779428_6a2489a4279a4.jpg', NULL, NULL, 0, 0, NULL, '2026-06-06 20:57:08'),
(12, 5, 2, 'سلام', NULL, NULL, NULL, 0, 0, NULL, '2026-06-06 20:57:18'),
(13, 5, 6, 'اا', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 20:57:56'),
(14, 5, 6, 'ختخمتت', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 20:58:03'),
(15, 5, 2, 'سلام خسته نباشید', NULL, NULL, NULL, 0, 0, NULL, '2026-06-06 20:58:42'),
(16, 5, 6, 'hfghfg', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 21:06:08'),
(17, 5, 6, 'fgghfghfgh', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 21:06:13'),
(18, 5, 2, 'سلام', NULL, NULL, NULL, 0, 0, NULL, '2026-06-06 21:06:20'),
(19, 4, 2, 'سلام', NULL, NULL, NULL, 0, 0, NULL, '2026-06-06 21:06:26'),
(20, 5, 6, 'چیستان', NULL, NULL, NULL, 0, 0, NULL, '2026-06-06 21:08:09'),
(21, 5, 6, 'fghfg', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 21:10:05'),
(22, 5, 6, 'hgjgjg', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 21:10:38'),
(23, 5, 6, 'dfdfhd', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 21:15:42'),
(24, 5, 6, 'لتلتل', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 21:16:31'),
(25, 5, 6, 'شششششششششششش', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 21:16:50'),
(26, 1, 1, 'Test message from API 00:49:43', NULL, NULL, NULL, 0, 0, NULL, '2026-06-06 21:19:43'),
(27, 2, 1, 'Test message from API 00:51:39', NULL, NULL, NULL, 0, 0, NULL, '2026-06-06 21:21:39'),
(28, 1, 1, 'Test message from API 00:51:44', NULL, NULL, NULL, 0, 0, NULL, '2026-06-06 21:21:44'),
(29, 1, 1, 'Test message from API 00:51:47', NULL, NULL, NULL, 0, 0, NULL, '2026-06-06 21:21:47'),
(30, 2, 1, 'Test message from API 00:51:54', NULL, NULL, NULL, 0, 0, NULL, '2026-06-06 21:21:54'),
(31, 3, 1, 'Test message from API 00:51:57', NULL, NULL, NULL, 0, 0, NULL, '2026-06-06 21:21:57'),
(32, 5, 6, 'لابلاباب', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 21:22:40'),
(33, 5, 6, 'بربربربربربربربربربربربربربر', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 21:23:24'),
(34, 5, 6, 'رذرذدردردردرد', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 21:24:10'),
(35, 3, 1, 'Test message from API 00:55:03', NULL, NULL, NULL, 0, 0, NULL, '2026-06-06 21:25:03'),
(36, 1, 1, 'Test message from API 00:55:08', NULL, NULL, NULL, 0, 0, NULL, '2026-06-06 21:25:08'),
(37, 5, 6, 'یبلیب', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 21:35:33'),
(38, 5, 6, 'یبلیبلی', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 21:35:39'),
(39, 5, 6, 'یبلیبلیب', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 21:36:23'),
(40, 1, 1, 'Test message from API 01:06:47', NULL, NULL, NULL, 0, 0, NULL, '2026-06-06 21:36:47'),
(41, 5, 6, 'aaaaaaaaa', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 21:37:02'),
(42, 5, 6, 'لبابلا', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 21:39:33'),
(43, 5, 6, 'tets', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 21:40:12'),
(44, 5, 6, 'بلاباب', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 21:41:37'),
(45, 5, 6, '1234', NULL, NULL, NULL, 1, 0, NULL, '2026-06-06 21:42:19'),
(46, 13, 6, 'test2', NULL, NULL, NULL, 0, 1, '2026-06-06 22:10:17', '2026-06-06 21:59:13');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `is_deleted` tinyint(1) DEFAULT 0,
  `is_edited` tinyint(1) DEFAULT 0,
  `edited_at` timestamp NULL DEFAULT NULL,
  `reply_to` int(11) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `self_destruct_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `sender_id`, `receiver_id`, `message`, `file_path`, `file_type`, `is_deleted`, `is_edited`, `edited_at`, `reply_to`, `is_read`, `self_destruct_at`, `created_at`) VALUES
(1, 1, 2, 'سلام سارا! چطوری؟', NULL, NULL, 0, 0, NULL, NULL, 1, NULL, '2026-06-05 08:00:00'),
(2, 2, 1, 'سلام احمد! خوبم ممنون. تو چطوری؟', NULL, NULL, 0, 0, NULL, NULL, 1, NULL, '2026-06-05 08:05:00'),
(3, 1, 2, 'خدا رو شکر خوبم. پروژه چطور پیش میره؟', NULL, NULL, 0, 0, NULL, NULL, 1, NULL, '2026-06-05 08:10:00'),
(4, 2, 1, 'عالیه! تقریبا تموم شده', NULL, NULL, 0, 0, NULL, NULL, 1, NULL, '2026-06-05 08:15:00'),
(5, 1, 3, 'سلام رضا! برنامه امروز رو یادت نره', NULL, NULL, 0, 0, NULL, NULL, 0, NULL, '2026-06-05 09:00:00'),
(6, 3, 1, 'سلام! حتما یادم هست ساعت ۳', NULL, NULL, 0, 0, NULL, NULL, 1, NULL, '2026-06-05 09:05:00'),
(7, 1, 4, 'سلام نرگس! این مستند رو برات میفرستم', 'docs/document.pdf', 'file', 0, 0, NULL, NULL, 0, NULL, '2026-06-05 10:00:00'),
(8, 4, 1, 'ممنون احمد! میخونمش', NULL, NULL, 0, 0, NULL, NULL, 1, NULL, '2026-06-05 10:05:00'),
(9, 1, 5, 'سلام علی! تصویر جدید رو ببین', 'images/photo_2026-06-05.jpg', 'image', 0, 0, NULL, NULL, 1, NULL, '2026-06-05 11:00:00'),
(10, 5, 1, 'خیلی قشنگه! ممنون', NULL, NULL, 0, 0, NULL, NULL, 1, NULL, '2026-06-05 11:05:00'),
(11, 1, 2, 'این ویدیو رو هم ببین', 'videos/video_2026-06-05.mp4', 'video', 0, 0, NULL, NULL, 1, NULL, '2026-06-05 12:00:00'),
(12, 7, 6, 'salam', NULL, NULL, 0, 0, NULL, NULL, 1, NULL, '2026-06-06 20:34:18'),
(13, 7, 6, 'khoobi', NULL, NULL, 0, 0, NULL, NULL, 1, NULL, '2026-06-06 20:34:49'),
(14, 6, 7, 'ممنونم عزیزم دلم', NULL, NULL, 0, 1, '2026-06-06 22:04:56', 13, 0, NULL, '2026-06-06 20:36:52'),
(15, 2, 6, 'سلام', NULL, NULL, 0, 0, NULL, NULL, 1, NULL, '2026-06-06 20:38:09'),
(16, 6, 7, 'کجایی بیام', NULL, NULL, 0, 1, '2026-06-06 22:10:40', NULL, 0, NULL, '2026-06-06 20:43:32'),
(17, 6, 2, 'ممنونم', NULL, NULL, 0, 1, '2026-06-06 22:05:20', NULL, 1, NULL, '2026-06-06 20:44:03'),
(18, 6, 2, 'چه خبر', NULL, NULL, 0, 0, NULL, NULL, 1, NULL, '2026-06-06 20:48:18'),
(19, 6, 2, '📷 تصویر', '1780779290_6a24891a39a3f.png', 'image', 0, 0, NULL, NULL, 1, NULL, '2026-06-06 20:54:50'),
(20, 6, 2, 'این عکس چیه؟', NULL, NULL, 0, 0, NULL, 19, 1, NULL, '2026-06-06 20:55:11'),
(22, 6, 7, 'این عکس چیه؟', NULL, NULL, 0, 0, NULL, 19, 0, NULL, '2026-06-06 20:55:38'),
(23, 2, 1, 'سلام', NULL, NULL, 0, 0, NULL, NULL, 0, NULL, '2026-06-06 21:06:33'),
(24, 6, 7, 'اینجام', NULL, NULL, 0, 1, '2026-06-06 22:12:36', NULL, 0, NULL, '2026-06-06 21:10:10'),
(25, 6, 7, 'شهر یار', NULL, NULL, 0, 1, '2026-06-06 22:12:25', NULL, 0, NULL, '2026-06-06 21:35:27'),
(26, 6, 7, 'اوکی', NULL, NULL, 0, 0, NULL, 13, 0, NULL, '2026-06-06 22:12:49'),
(27, 2, 3, 'سلام', NULL, NULL, 0, 0, NULL, NULL, 0, NULL, '2026-06-06 22:14:09'),
(28, 2, 4, 'سلام', NULL, NULL, 0, 0, NULL, NULL, 0, NULL, '2026-06-06 22:14:17'),
(29, 2, 4, '📷 تصویر', '1780784061_6a249bbdcb3c5.jpg', 'image', 0, 0, NULL, NULL, 0, NULL, '2026-06-06 22:14:21'),
(30, 2, 4, '🎥 ویدیو', '1780784079_6a249bcfdc53f.mp4', 'video', 0, 0, NULL, NULL, 0, NULL, '2026-06-06 22:14:39');

-- --------------------------------------------------------

--
-- Table structure for table `message_reads`
--

CREATE TABLE `message_reads` (
  `id` int(11) NOT NULL,
  `message_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `read_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `message_reads`
--

INSERT INTO `message_reads` (`id`, `message_id`, `user_id`, `read_at`) VALUES
(1, 1, 2, '2026-06-05 08:02:00'),
(2, 2, 1, '2026-06-05 08:07:00'),
(3, 3, 2, '2026-06-05 08:12:00'),
(4, 4, 1, '2026-06-05 08:17:00'),
(5, 11, 2, '2026-06-06 20:31:49'),
(6, 6, 1, '2026-06-06 20:32:01'),
(7, 8, 1, '2026-06-06 20:32:02'),
(8, 10, 1, '2026-06-06 20:32:03'),
(9, 12, 6, '2026-06-06 20:36:32'),
(10, 13, 6, '2026-06-06 20:36:32'),
(12, 15, 6, '2026-06-06 20:41:12'),
(13, 17, 2, '2026-06-06 20:56:08'),
(14, 18, 2, '2026-06-06 20:56:08'),
(15, 19, 2, '2026-06-06 20:56:08'),
(16, 20, 2, '2026-06-06 20:56:08');

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int(11) NOT NULL,
  `reporter_id` int(11) NOT NULL,
  `reported_id` int(11) DEFAULT NULL,
  `message_id` int(11) DEFAULT NULL,
  `group_message_id` int(11) DEFAULT NULL,
  `reason` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('pending','reviewed','resolved','dismissed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `resolved_at` timestamp NULL DEFAULT NULL,
  `resolved_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `saved_messages`
--

CREATE TABLE `saved_messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message_id` int(11) DEFAULT NULL,
  `group_message_id` int(11) DEFAULT NULL,
  `saved_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `saved_messages`
--

INSERT INTO `saved_messages` (`id`, `user_id`, `message_id`, `group_message_id`, `saved_at`) VALUES
(1, 1, 4, NULL, '2026-06-05 08:20:00'),
(2, 1, NULL, 4, '2026-06-05 09:05:00');

-- --------------------------------------------------------

--
-- Table structure for table `typing_status`
--

CREATE TABLE `typing_status` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `chat_type` enum('private','group') NOT NULL,
  `chat_id` int(11) NOT NULL,
  `is_typing` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `typing_status`
--

INSERT INTO `typing_status` (`id`, `user_id`, `chat_type`, `chat_id`, `is_typing`, `updated_at`) VALUES
(1, 2, 'private', 1, 0, '2026-06-06 21:06:34'),
(2, 5, 'private', 1, 0, '2026-06-06 20:31:39'),
(3, 3, 'group', 1, 0, '2026-06-06 20:31:39'),
(4, 7, 'private', 6, 0, '2026-06-06 20:34:49'),
(12, 6, 'private', 7, 0, '2026-06-06 22:12:49'),
(16, 2, 'private', 6, 0, '2026-06-06 20:38:10'),
(20, 6, 'private', 2, 0, '2026-06-06 20:55:12'),
(38, 2, 'group', 5, 0, '2026-06-06 21:06:21'),
(40, 6, 'group', 5, 0, '2026-06-06 21:42:20'),
(68, 2, 'group', 4, 0, '2026-06-06 21:06:27'),
(211, 6, 'group', 13, 0, '2026-06-06 21:59:13'),
(223, 2, 'private', 3, 0, '2026-06-06 22:14:10'),
(227, 2, 'private', 4, 0, '2026-06-06 22:14:18');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `avatar` varchar(255) DEFAULT 'default-avatar.png',
  `bio` text DEFAULT NULL,
  `is_online` tinyint(1) DEFAULT 0,
  `last_seen` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1,
  `role` enum('user','moderator','admin') DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `phone`, `email`, `username`, `password`, `avatar`, `bio`, `is_online`, `last_seen`, `created_at`, `is_active`, `role`) VALUES
(1, '09123456789', 'ahmad@example.com', 'احمد رضایی', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'avatar1.png', 'توسعه‌دهنده وب | عاشق برنامه‌نویسی', 1, '2026-06-06 20:31:39', '2026-06-01 00:00:00', 1, 'user'),
(2, '09123456788', 'sara@example.com', 'سارا محمدی', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'avatar2.png', 'طراح رابط کاربری | علاقه‌مند به هنر', 0, '2026-06-05 10:00:00', '2026-06-01 00:00:00', 1, 'user'),
(3, '09123456787', 'reza@example.com', 'رضا کریمی', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'avatar3.png', 'مدیر پروژه | متخصص فناوری اطلاعات', 1, '2026-06-06 20:31:39', '2026-06-02 00:00:00', 1, 'user'),
(4, '09123456786', 'narges@example.com', 'نرگس احمدی', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'avatar4.png', 'تحلیلگر داده | علاقه‌مند به هوش مصنوعی', 0, '2026-06-06 15:00:00', '2026-06-03 00:00:00', 1, 'user'),
(5, '09123456785', 'ali@example.com', 'علی محمدی', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'avatar5.png', 'برنامه‌نویس بک‌اند | عاشق چالش', 1, '2026-06-06 20:31:39', '2026-06-04 00:00:00', 1, 'moderator'),
(6, '09104927131', NULL, 'morteza', '$2y$10$Ed1/oTkZEbqAnLk927ye3O1f0wyVyuEpVasYhLl6fKOss8EZsg9WG', 'default-avatar.png', NULL, 1, '2026-06-06 20:36:31', '2026-06-06 20:32:38', 1, 'user'),
(7, '09306060331', NULL, 'amir', '$2y$10$Ed1/oTkZEbqAnLk927ye3O1f0wyVyuEpVasYhLl6fKOss8EZsg9WG', 'default-avatar.png', NULL, 0, '2026-06-06 20:33:45', '2026-06-06 20:33:45', 1, 'user');

-- --------------------------------------------------------

--
-- Table structure for table `user_settings`
--

CREATE TABLE `user_settings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `theme` enum('light','dark','auto') DEFAULT 'light',
  `notification_sound` tinyint(1) DEFAULT 1,
  `notification_preview` tinyint(1) DEFAULT 1,
  `message_font_size` enum('small','medium','large') DEFAULT 'medium',
  `language` varchar(10) DEFAULT 'fa',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_settings`
--

INSERT INTO `user_settings` (`id`, `user_id`, `theme`, `notification_sound`, `notification_preview`, `message_font_size`, `language`, `updated_at`) VALUES
(1, 1, 'dark', 1, 1, 'medium', 'fa', '2026-06-06 20:31:39'),
(2, 2, 'light', 1, 0, 'medium', 'fa', '2026-06-06 20:31:39'),
(3, 3, 'light', 0, 1, 'large', 'en', '2026-06-06 20:31:39'),
(4, 4, 'dark', 1, 1, 'small', 'fa', '2026-06-06 20:31:39'),
(5, 5, 'light', 1, 1, 'medium', 'fa', '2026-06-06 20:31:39');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `blocks`
--
ALTER TABLE `blocks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_block` (`blocker_id`,`blocked_id`),
  ADD KEY `blocks_ibfk_2` (`blocked_id`);

--
-- Indexes for table `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_contact` (`user_id`,`contact_id`),
  ADD KEY `contacts_ibfk_2` (`contact_id`);

--
-- Indexes for table `friends`
--
ALTER TABLE `friends`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_friendship` (`user_id`,`friend_id`),
  ADD KEY `friends_ibfk_2` (`friend_id`);

--
-- Indexes for table `friend_requests`
--
ALTER TABLE `friend_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_request` (`sender_id`,`receiver_id`),
  ADD KEY `friend_requests_ibfk_2` (`receiver_id`);

--
-- Indexes for table `groups`
--
ALTER TABLE `groups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `owner_id` (`owner_id`);

--
-- Indexes for table `group_members`
--
ALTER TABLE `group_members`
  ADD PRIMARY KEY (`group_id`,`user_id`),
  ADD KEY `group_members_ibfk_2` (`user_id`);

--
-- Indexes for table `group_messages`
--
ALTER TABLE `group_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `group_id` (`group_id`),
  ADD KEY `sender_id` (`sender_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`);

--
-- Indexes for table `message_reads`
--
ALTER TABLE `message_reads`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_read` (`message_id`,`user_id`),
  ADD KEY `message_reads_ibfk_2` (`user_id`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `saved_messages`
--
ALTER TABLE `saved_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `saved_messages_ibfk_1` (`user_id`),
  ADD KEY `saved_messages_ibfk_2` (`message_id`),
  ADD KEY `saved_messages_ibfk_3` (`group_message_id`);

--
-- Indexes for table `typing_status`
--
ALTER TABLE `typing_status`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_typing` (`user_id`,`chat_type`,`chat_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `phone` (`phone`);

--
-- Indexes for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `admin_logs`
--
ALTER TABLE `admin_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `blocks`
--
ALTER TABLE `blocks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `friends`
--
ALTER TABLE `friends`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `friend_requests`
--
ALTER TABLE `friend_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `groups`
--
ALTER TABLE `groups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `group_messages`
--
ALTER TABLE `group_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `message_reads`
--
ALTER TABLE `message_reads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `saved_messages`
--
ALTER TABLE `saved_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `typing_status`
--
ALTER TABLE `typing_status`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=231;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `user_settings`
--
ALTER TABLE `user_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD CONSTRAINT `admin_logs_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `blocks`
--
ALTER TABLE `blocks`
  ADD CONSTRAINT `blocks_ibfk_1` FOREIGN KEY (`blocker_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `blocks_ibfk_2` FOREIGN KEY (`blocked_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `contacts`
--
ALTER TABLE `contacts`
  ADD CONSTRAINT `contacts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `contacts_ibfk_2` FOREIGN KEY (`contact_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `friends`
--
ALTER TABLE `friends`
  ADD CONSTRAINT `friends_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `friends_ibfk_2` FOREIGN KEY (`friend_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `friend_requests`
--
ALTER TABLE `friend_requests`
  ADD CONSTRAINT `friend_requests_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `friend_requests_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `groups`
--
ALTER TABLE `groups`
  ADD CONSTRAINT `groups_ibfk_1` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `group_members`
--
ALTER TABLE `group_members`
  ADD CONSTRAINT `group_members_ibfk_1` FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `group_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `group_messages`
--
ALTER TABLE `group_messages`
  ADD CONSTRAINT `group_messages_ibfk_1` FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `group_messages_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `message_reads`
--
ALTER TABLE `message_reads`
  ADD CONSTRAINT `message_reads_ibfk_1` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `message_reads_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `saved_messages`
--
ALTER TABLE `saved_messages`
  ADD CONSTRAINT `saved_messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `saved_messages_ibfk_2` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `saved_messages_ibfk_3` FOREIGN KEY (`group_message_id`) REFERENCES `group_messages` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `typing_status`
--
ALTER TABLE `typing_status`
  ADD CONSTRAINT `typing_status_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD CONSTRAINT `user_settings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
