-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Host: sql302.infinityfree.com
-- Generation Time: Jun 17, 2026 at 10:04 AM
-- Server version: 11.4.12-MariaDB
-- PHP Version: 7.2.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_41449359_business_dashboard`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `id` int(11) NOT NULL,
  `action` varchar(255) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `user_role` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`id`, `action`, `details`, `user_role`, `created_at`) VALUES
(1, 'User Login', 'Admin logged in successfully', 'admin', '2026-06-16 15:07:05'),
(2, 'User Added', 'Added new manager: Sarah Johnson', 'admin', '2026-06-16 15:07:05'),
(3, 'Department Created', 'Created Engineering department', 'admin', '2026-06-16 15:07:05'),
(4, 'User Added', 'Added new employee: Arinda iradi (ID: E001)', 'admin', '2026-06-16 15:16:01'),
(5, 'Notification Sent', 'Sent notification: Less than 2hrs to start. to all', 'admin', '2026-06-16 15:19:17'),
(6, 'User Added', 'Added new manager: Abaho pius (ID: M01)', 'admin', '2026-06-16 15:40:16'),
(7, 'Password Reset', 'Reset password for: Abaho pius', 'admin', '2026-06-16 15:45:02'),
(8, 'User Deleted', 'Deleted manager: Abaho pius', 'admin', '2026-06-16 15:45:19'),
(9, 'User Added', 'Added new manager: Abaho pius (ID: M01)', 'admin', '2026-06-16 15:45:35'),
(10, 'User Added', 'Added new manager: Abaho loyce (ID: M02) - Default Password: Welcome123', 'admin', '2026-06-17 01:59:37'),
(11, 'User Added', 'Added new employee: KAKURU JOSHUA (ID: E002) - Default Password: Welcome123', 'admin', '2026-06-17 21:48:39'),
(12, 'User Deleted', 'Deleted manager: Abaho loyce', 'admin', '2026-06-17 22:24:24'),
(13, 'Password Reset', 'Reset password for: KAKURU JOSHUA to Welcome123', 'admin', '2026-06-17 22:24:52'),
(14, 'User Added', 'Added new employee: birugi (ID: E003)', 'admin', '2026-06-17 22:31:18'),
(15, 'Report Uploaded', 'Employee: birugi uploaded report: Final yera', 'employee', '2026-06-17 15:59:03'),
(16, 'User Added', 'Added new manager: brian (ID: M02)', 'admin', '2026-06-17 23:06:14'),
(17, 'User Added', 'Added new employee: barina (ID: E004)', 'admin', '2026-06-17 23:07:48'),
(18, 'Report Uploaded', 'Employee: barina uploaded report: weekly', 'employee', '2026-06-17 16:10:10'),
(19, 'Report Feedback', 'Manager: brian provided feedback on report ID: 4', 'manager', '2026-06-17 23:11:29'),
(20, 'Report Feedback', 'Manager: brian provided feedback on report ID: 4', 'manager', '2026-06-17 23:13:19'),
(21, 'Notification Sent', 'Sent notification: Reminder to employee', 'admin', '2026-06-17 23:21:49');

-- --------------------------------------------------------

--
-- Table structure for table `backup_history`
--

CREATE TABLE `backup_history` (
  `id` int(11) NOT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `file_size` varchar(50) DEFAULT NULL,
  `backup_type` enum('manual','scheduled','auto') DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `backup_history`
--

INSERT INTO `backup_history` (`id`, `file_name`, `file_size`, `backup_type`, `created_by`, `created_at`) VALUES
(1, 'backup_2025-01-20.sql', '2.4 MB', 'manual', NULL, '2026-06-16 15:07:05'),
(2, 'backup_2025-01-19.sql', '2.3 MB', 'scheduled', NULL, '2026-06-16 15:07:05'),
(3, 'backup_2025-01-18.sql', '2.3 MB', 'scheduled', NULL, '2026-06-16 15:07:05');

-- --------------------------------------------------------

--
-- Table structure for table `customer_feedback`
--

CREATE TABLE `customer_feedback` (
  `id` int(11) NOT NULL,
  `customer_name` varchar(100) DEFAULT NULL,
  `satisfaction_score` int(11) DEFAULT 0,
  `retention_status` varchar(20) DEFAULT NULL,
  `complaint_text` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `customer_feedback`
--

INSERT INTO `customer_feedback` (`id`, `customer_name`, `satisfaction_score`, `retention_status`, `complaint_text`, `created_at`) VALUES
(1, 'Tech Corp', 92, 'retained', NULL, '2026-06-15 13:03:21'),
(2, 'Global Inc', 88, 'retained', NULL, '2026-06-15 13:03:21'),
(3, 'Startup Co', 76, 'at_risk', NULL, '2026-06-15 13:03:21');

-- --------------------------------------------------------

--
-- Table structure for table `custom_kpis`
--

CREATE TABLE `custom_kpis` (
  `id` int(11) NOT NULL,
  `kpi_name` varchar(100) DEFAULT NULL,
  `target_value` decimal(10,2) DEFAULT NULL,
  `current_value` decimal(10,2) DEFAULT NULL,
  `weight_percent` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `custom_kpis`
--

INSERT INTO `custom_kpis` (`id`, `kpi_name`, `target_value`, `current_value`, `weight_percent`, `created_at`) VALUES
(1, 'Sales per week', '380000.00', '362000.00', 40, '2026-06-15 13:03:21'),
(2, 'Response Time', '2.00', '1.80', 25, '2026-06-15 13:03:21'),
(3, 'Employee NPS', '75.00', '71.00', 35, '2026-06-15 13:03:21');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `head` varchar(100) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `head`, `created_by`, `created_at`) VALUES
(1, 'Engineering', 'Dr. Sarah Johnson', 1, '2026-06-16 15:07:05'),
(2, 'Sales', 'Michael Chen', 1, '2026-06-16 15:07:05'),
(3, 'Marketing', 'Emma Davis', 1, '2026-06-16 15:07:05'),
(4, 'HR', 'Lisa Anderson', 1, '2026-06-16 15:07:05'),
(5, 'Operations', 'Robert Wilson', 1, '2026-06-16 15:07:05'),
(6, 'Finance', 'David Miller', 1, '2026-06-16 15:07:05');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `department` varchar(50) DEFAULT NULL,
  `attendance` decimal(5,2) DEFAULT NULL,
  `task_completion` decimal(5,2) DEFAULT NULL,
  `productivity` decimal(5,2) DEFAULT NULL,
  `feedback` decimal(5,2) DEFAULT NULL,
  `total_score` decimal(5,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `name`, `department`, `attendance`, `task_completion`, `productivity`, `feedback`, `total_score`, `created_at`) VALUES
(1, 'Alice Johnson', 'Engineering', '96.00', '94.00', '92.00', '89.00', '92.75', '2026-06-15 13:03:21'),
(2, 'Bob Williams', 'Sales', '88.00', '85.00', '82.00', '80.00', '83.75', '2026-06-15 13:03:21'),
(3, 'Carol Davis', 'Marketing', '92.00', '90.00', '88.00', '86.00', '89.00', '2026-06-15 13:03:21'),
(4, 'David Brown', 'Engineering', '78.00', '72.00', '70.00', '68.00', '72.00', '2026-06-15 13:03:21'),
(5, 'Emma Wilson', 'HR', '95.00', '92.00', '90.00', '94.00', '92.75', '2026-06-15 13:03:21'),
(6, 'Arinda iradi', 'Marketing', '0.03', '0.02', '0.05', '0.01', '0.03', '2026-06-15 13:27:31'),
(7, 'John Employee', 'Engineering', '92.00', '88.00', '85.00', '82.00', '86.75', '2026-06-17 12:39:14'),
(8, 'Sarah Manager', 'Engineering', '95.00', '92.00', '90.00', '88.00', '91.25', '2026-06-17 12:39:14'),
(9, 'John Employee', 'Engineering', '92.00', '88.00', '85.00', '82.00', '86.75', '2026-06-17 12:44:02'),
(10, 'Sarah Manager', 'Engineering', '95.00', '92.00', '90.00', '88.00', '91.25', '2026-06-17 12:44:02'),
(11, 'Arinda iradi', 'Engineering', '89.00', '85.00', '80.00', '78.00', '83.00', '2026-06-17 12:44:02'),
(12, 'Abaho pius', 'Sales', '90.00', '87.00', '82.00', '80.00', '84.75', '2026-06-17 12:44:02'),
(13, 'Abaho loyce', 'Marketing', '88.00', '84.00', '79.00', '76.00', '81.75', '2026-06-17 12:44:02'),
(14, 'Your Employee Name', 'Your Department', '95.00', '90.00', '88.00', '85.00', '89.50', '2026-06-17 12:44:54');

-- --------------------------------------------------------

--
-- Table structure for table `financial_records`
--

CREATE TABLE `financial_records` (
  `id` int(11) NOT NULL,
  `month` date DEFAULT NULL,
  `revenue` decimal(12,2) DEFAULT 0.00,
  `expenses` decimal(12,2) DEFAULT 0.00,
  `profit` decimal(12,2) DEFAULT 0.00,
  `roi` decimal(5,2) DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `financial_records`
--

INSERT INTO `financial_records` (`id`, `month`, `revenue`, `expenses`, `profit`, `roi`, `created_at`) VALUES
(1, '2024-12-01', '1350000.00', '520000.00', '830000.00', '14.20', '2026-06-15 13:03:21'),
(2, '2025-01-01', '1420000.00', '498000.00', '922000.00', '15.10', '2026-06-15 13:03:21');

-- --------------------------------------------------------

--
-- Table structure for table `kpis`
--

CREATE TABLE `kpis` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `target_value` decimal(10,2) DEFAULT NULL,
  `current_value` decimal(10,2) DEFAULT NULL,
  `weight_percent` int(11) DEFAULT 0,
  `department` varchar(50) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `kpis`
--

INSERT INTO `kpis` (`id`, `name`, `target_value`, `current_value`, `weight_percent`, `department`, `status`, `created_by`, `created_at`) VALUES
(1, 'Sales per week', '150000.00', '142000.00', 40, 'All', 'active', NULL, '2026-06-16 15:07:05'),
(2, 'Customer Satisfaction', '90.00', '88.00', 30, 'All', 'active', NULL, '2026-06-16 15:07:05'),
(3, 'Delivery Speed', '96.00', '92.00', 30, 'Operations', 'active', NULL, '2026-06-16 15:07:05'),
(4, 'Employee Performance', '85.00', '82.00', 25, 'HR', 'active', NULL, '2026-06-16 15:07:05'),
(5, 'Revenue Growth', '15.00', '12.50', 35, 'Finance', 'active', NULL, '2026-06-16 15:07:05');

-- --------------------------------------------------------

--
-- Table structure for table `modules`
--

CREATE TABLE `modules` (
  `id` int(11) NOT NULL,
  `module_name` varchar(50) DEFAULT NULL,
  `score` decimal(5,2) DEFAULT NULL,
  `last_update` timestamp NULL DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `recipient_type` enum('all','admin','manager','employee') DEFAULT NULL,
  `sent_by` int(11) DEFAULT NULL,
  `status` enum('sent','pending','failed') DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `subject`, `message`, `recipient_type`, `sent_by`, `status`, `created_at`) VALUES
(1, 'Welcome to Control Hub', 'Welcome to the Business Performance Dashboard System!', 'all', NULL, 'sent', '2026-06-16 15:07:05'),
(2, 'System Maintenance', 'Scheduled maintenance this Sunday at 2 AM.', 'all', NULL, 'sent', '2026-06-16 15:07:05'),
(3, 'Performance Review', 'Please submit your Q1 performance reviews by Friday.', 'all', NULL, 'sent', '2026-06-16 15:07:05'),
(4, 'Less than 2hrs to start.', 'please', 'all', 1, 'sent', '2026-06-16 15:19:17'),
(5, 'Welcome to Control Hub', 'Welcome to the Business Performance Dashboard System!', 'all', NULL, 'sent', '2026-06-17 12:44:02'),
(6, 'Performance Review', 'Your Q1 performance review is ready for viewing.', 'employee', NULL, 'sent', '2026-06-17 12:44:02'),
(7, 'Training Session', 'New employee training session scheduled for next week.', 'all', NULL, 'sent', '2026-06-17 12:44:02'),
(8, 'Reminder', 'There will be system update at 7pm,', 'employee', 1, 'sent', '2026-06-17 23:21:49');

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` int(11) NOT NULL,
  `project_name` varchar(100) DEFAULT NULL,
  `status` enum('active','completed','delayed') DEFAULT 'active',
  `completion_time` int(11) DEFAULT NULL,
  `efficiency_score` decimal(5,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `projects`
--

INSERT INTO `projects` (`id`, `project_name`, `status`, `completion_time`, `efficiency_score`, `created_at`) VALUES
(1, 'Website Redesign', 'completed', 45, '88.00', '2026-06-15 13:03:21'),
(2, 'Mobile App', 'active', 30, '82.00', '2026-06-15 13:03:21'),
(3, 'Cloud Migration', 'delayed', 60, '70.00', '2026-06-15 13:03:21');

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `employee_name` varchar(100) NOT NULL,
  `department` varchar(50) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `file_size` varchar(20) DEFAULT NULL,
  `status` enum('pending','reviewed','approved','rejected') DEFAULT 'pending',
  `feedback` text DEFAULT NULL,
  `feedback_by` int(11) DEFAULT NULL,
  `feedback_date` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `reports`
--

INSERT INTO `reports` (`id`, `employee_id`, `employee_name`, `department`, `title`, `description`, `file_name`, `file_path`, `file_type`, `file_size`, `status`, `feedback`, `feedback_by`, `feedback_date`, `created_at`, `updated_at`) VALUES
(1, 1, 'John Employee', 'Engineering', 'Q1 Performance Report', 'Detailed performance analysis for Q1 2025', 'q1_report.pdf', NULL, NULL, NULL, 'pending', NULL, NULL, NULL, '2026-06-17 12:49:06', '2026-06-17 12:49:06'),
(2, 2, 'Sarah Manager', 'Engineering', 'Project Alpha Update', 'Progress report on Project Alpha', 'project_alpha.docx', NULL, NULL, NULL, 'reviewed', NULL, NULL, NULL, '2026-06-17 12:49:06', '2026-06-17 12:49:06'),
(3, 9, 'birugi', 'Finance', 'Final yera', 'i delayed but easy', 'Unit 1 - Introduction to AI.pdf', 'uploads/reports/1781701143_Unit_1_-_Introduction_to_AI.pdf', 'application/pdf', '770291', 'pending', NULL, NULL, NULL, '2026-06-17 12:59:03', '2026-06-17 12:59:03'),
(4, 11, 'barina', 'HR', 'weekly', 'de', 'Unit 2 - Classes of AI (1).pdf', 'uploads/reports/1781701810_Unit_2_-_Classes_of_AI__1_.pdf', 'application/pdf', '965360', 'approved', 'well', 10, '2026-06-17 13:13:19', '2026-06-17 13:10:10', '2026-06-17 13:13:19');

-- --------------------------------------------------------

--
-- Table structure for table `report_feedback`
--

CREATE TABLE `report_feedback` (
  `id` int(11) NOT NULL,
  `report_id` int(11) NOT NULL,
  `feedback_by` int(11) NOT NULL,
  `feedback_by_name` varchar(100) DEFAULT NULL,
  `feedback_text` text DEFAULT NULL,
  `rating` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `report_feedback`
--

INSERT INTO `report_feedback` (`id`, `report_id`, `feedback_by`, `feedback_by_name`, `feedback_text`, `rating`, `created_at`) VALUES
(1, 4, 10, 'brian', 'well recieved', 0, '2026-06-17 23:11:29'),
(2, 4, 10, 'brian', 'well', 0, '2026-06-17 23:13:19');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL,
  `supplier_name` varchar(100) DEFAULT NULL,
  `delivery_time` decimal(5,2) DEFAULT NULL,
  `quality_rating` decimal(5,2) DEFAULT NULL,
  `reliability_score` decimal(5,2) DEFAULT NULL,
  `cost_rating` decimal(5,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `supplier_name`, `delivery_time`, `quality_rating`, `reliability_score`, `cost_rating`, `created_at`) VALUES
(1, 'EcoLogistics', '98.00', '96.00', '95.00', '88.00', '2026-06-15 13:03:21'),
(2, 'GreenSupply', '94.00', '90.00', '91.00', '85.00', '2026-06-15 13:03:21'),
(3, 'FastTrack', '89.00', '85.00', '87.00', '82.00', '2026-06-15 13:03:21');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','manager','employee') DEFAULT 'employee',
  `department` varchar(50) DEFAULT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `unique_id` varchar(20) DEFAULT NULL,
  `default_password` varchar(255) DEFAULT NULL,
  `password_changed` tinyint(1) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `role`, `department`, `employee_id`, `status`, `last_login`, `created_at`, `unique_id`, `default_password`, `password_changed`, `created_by`) VALUES
(1, 'admin', 'admin@controlhub.com', '$2y$10$HMT0vAFZDbDuJuIR.t8QzORykak6lFHGiLHUOUV2SdVdik5YnUys2', 'System Administrator', 'admin', 'Management', NULL, 'active', '2026-06-17 13:19:44', '2026-06-15 14:22:40', 'ADMIN', NULL, 1, NULL),
(11, 'E004', 'barina@controlhub.com', '$2y$10$TPyu2BqDUMJ/fgQuXxFCl.KXO0FD.6JByUBWL3spalwzl.to7lBvK', 'barina', 'employee', 'HR', NULL, 'active', '2026-06-17 13:46:42', '2026-06-17 23:07:48', 'E004', NULL, 1, 1),
(4, 'E001', 'arinda.iradi@controlhub.com', '$2y$10$wupdJ9JzDQXkBsAxVl/gQOOd3sh92iNrz.f6LhxbHmh7j.yR0LXYy', 'Arinda iradi', 'employee', 'HR', NULL, 'active', NULL, '2026-06-16 15:16:01', 'E001', '$2y$10$wupdJ9JzDQXkBsAxVl/gQOOd3sh92iNrz.f6LhxbHmh7j.yR0LXYy', 0, 1),
(8, 'E002', 'kakuru.joshua@controlhub.com', '$2y$10$H.zq9SZWbd0a7lJfFq9u9e0MeiDwptbLm1dHDmiMLJdKa5O0D7Cpi', 'KAKURU JOSHUA', 'employee', 'Sales', NULL, 'active', NULL, '2026-06-17 21:48:39', 'E002', '$2y$10$H.zq9SZWbd0a7lJfFq9u9e0MeiDwptbLm1dHDmiMLJdKa5O0D7Cpi', 0, 1),
(6, 'M01', 'abaho.pius@controlhub.com', '$2y$10$wupdJ9JzDQXkBsAxVl/gQOOd3sh92iNrz.f6LhxbHmh7j.yR0LXYy', 'Abaho pius', 'manager', 'Sales', NULL, 'active', NULL, '2026-06-16 15:45:35', 'M01', '$2y$10$wupdJ9JzDQXkBsAxVl/gQOOd3sh92iNrz.f6LhxbHmh7j.yR0LXYy', 0, 1),
(9, 'E003', 'birugi@controlhub.com', '$2y$10$5OVp1ChJMltg8WEr2KBfNuc62deivb2UCFjHyCCJSFDvr2SvkoYtK', 'birugi', 'employee', 'Finance', NULL, 'active', '2026-06-17 13:13:31', '2026-06-17 22:31:18', 'E003', NULL, 1, 1),
(10, 'M02', 'brian@controlhub.com', '$2y$10$/2PUPRPaYX9J0EPAs/CKUu0w01qeHv8YtWTQds59ndXoqlxusAy6m', 'brian', 'manager', 'HR', NULL, 'active', '2026-06-17 13:13:55', '2026-06-17 23:06:14', 'M02', NULL, 1, 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `backup_history`
--
ALTER TABLE `backup_history`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customer_feedback`
--
ALTER TABLE `customer_feedback`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `custom_kpis`
--
ALTER TABLE `custom_kpis`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `financial_records`
--
ALTER TABLE `financial_records`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `kpis`
--
ALTER TABLE `kpis`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `modules`
--
ALTER TABLE `modules`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_employee` (`employee_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `report_feedback`
--
ALTER TABLE `report_feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `report_id` (`report_id`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `unique_id` (`unique_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `backup_history`
--
ALTER TABLE `backup_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `customer_feedback`
--
ALTER TABLE `customer_feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `custom_kpis`
--
ALTER TABLE `custom_kpis`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `financial_records`
--
ALTER TABLE `financial_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `kpis`
--
ALTER TABLE `kpis`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `modules`
--
ALTER TABLE `modules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `report_feedback`
--
ALTER TABLE `report_feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
