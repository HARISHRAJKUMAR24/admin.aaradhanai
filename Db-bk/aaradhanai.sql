-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2026 at 01:43 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `aaradhanai`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL DEFAULT 'AARADHANAI Admin',
  `email` varchar(191) NOT NULL,
  `password` varchar(255) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `auth_token` varchar(64) DEFAULT NULL,
  `token_fingerprint` varchar(64) DEFAULT NULL,
  `token_expires_at` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `name`, `email`, `password`, `status`, `auth_token`, `token_fingerprint`, `token_expires_at`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'AARADHANAI Admin', 'aardhanai@admin.com', '$2y$10$.vp32ildnri9hyhN5nsB0OVBsXW5AqXjxCsErW0WVZ.YFf/LWdIFu', 1, '40bd9c016fb4bebc79c55c67d922fc0ddd47f027b20a0f9d15fb189608f04e26', '131778405cd9eb50bc2db95ee980835a597f9a19834ab44b235561e91865e31d', '2026-12-03 14:08:01', '2026-12-03 12:05:05', '2026-12-02 09:09:28', '2026-12-03 06:38:01');

-- --------------------------------------------------------

--
-- Table structure for table `admin_settings`
--

CREATE TABLE `admin_settings` (
  `id` int(11) UNSIGNED NOT NULL,
  `site_name` varchar(150) NOT NULL DEFAULT 'AARADHANAI',
  `header_top_content` varchar(255) DEFAULT NULL,
  `mobile_number` varchar(30) DEFAULT NULL,
  `email_address` varchar(190) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `currency` varchar(10) NOT NULL DEFAULT '₹',
  `currency_code` varchar(10) NOT NULL DEFAULT 'INR',
  `razorpay_key_id` varchar(255) DEFAULT NULL,
  `razorpay_key_secret` varchar(255) DEFAULT NULL,
  `upi_id` varchar(255) DEFAULT NULL,
  `tax_status` tinyint(1) NOT NULL DEFAULT 0,
  `tax_type` varchar(20) NOT NULL DEFAULT 'exclusive',
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `gst_number` varchar(15) DEFAULT NULL,
  `favicon_image` varchar(255) DEFAULT NULL,
  `logo_image` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_settings`
--

INSERT INTO `admin_settings` (`id`, `site_name`, `header_top_content`, `mobile_number`, `email_address`, `address`, `currency`, `currency_code`, `razorpay_key_id`, `razorpay_key_secret`, `upi_id`, `tax_status`, `tax_type`, `tax_rate`, `gst_number`, `favicon_image`, `logo_image`, `updated_at`) VALUES
(1, 'AARADHANAI', 'ॐ சரவணபவ • Sacred Astrology, Jathagam & Temple Homam Services', '+91 98765 43210', 'support@aaradhanai.in', 'Thanjavur, Tamil Nadu, India', '₹', 'INR', 'rzp_test_qqq', 'rzp_test_rzp_test_rzp_test_', 'aaradhanai@okicici', 0, 'exclusive', 0.00, NULL, 'uploads/settings/02-12-2026/121683/e8d4f663-5392-4c4c-b738-e236ca40b779.png', 'uploads/settings/02-12-2026/198642/e8d4f663-5392-4c4c-b738-e236ca40b779.png', '2026-12-02 10:33:58');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_admin_email` (`email`),
  ADD KEY `idx_auth_token` (`auth_token`);

--
-- Indexes for table `admin_settings`
--
ALTER TABLE `admin_settings`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `admin_settings`
--
ALTER TABLE `admin_settings`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
