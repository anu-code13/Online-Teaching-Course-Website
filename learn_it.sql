-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 16, 2026 at 03:43 PM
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
-- Database: `learn_it`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `role` varchar(50) DEFAULT 'admin',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `name`, `role`, `created_at`) VALUES
(1, 'admin2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin User', 'admin', '2025-09-11 12:46:02');

-- --------------------------------------------------------

--
-- Table structure for table `bookmarks`
--

CREATE TABLE `bookmarks` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookmarks`
--

INSERT INTO `bookmarks` (`id`, `user_id`, `course_id`, `created_at`) VALUES
(1, 2, 11, '2025-09-12 03:49:18'),
(2, 7, 5, '2025-09-27 07:20:52'),
(3, 7, 19, '2025-09-27 07:20:58'),
(4, 7, 13, '2025-09-27 07:21:11'),
(5, 7, 8, '2025-09-27 07:21:16'),
(6, 7, 1, '2025-09-27 11:26:41'),
(7, 8, 17, '2025-10-12 11:08:15'),
(8, 8, 3, '2025-10-12 11:08:20'),
(9, 9, 7, '2025-10-13 07:25:14'),
(10, 9, 6, '2025-10-13 07:25:30'),
(11, 8, 2, '2025-10-13 08:24:24');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `icon` varchar(50) DEFAULT 'fa-book',
  `color` varchar(20) DEFAULT '#6c63ff'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `name`, `icon`, `color`) VALUES
(1, 'Programming', 'fa-code', '#6c63ff'),
(2, 'Design', 'fa-paint-brush', '#e91e63'),
(3, 'Business', 'fa-briefcase', '#4caf50'),
(4, 'Data Science', 'fa-chart-line', '#ff9800'),
(5, 'Cyber Security', 'fa-shield-alt', '#f44336');

-- --------------------------------------------------------

--
-- Table structure for table `contact_submissions`
--

CREATE TABLE `contact_submissions` (
  `id` int(6) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `submission_date` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_submissions`
--

INSERT INTO `contact_submissions` (`id`, `name`, `email`, `message`, `submission_date`) VALUES
(1, 'subject2', 'subject2@gmail.com', 'okay it works!... or so i think', '2025-09-12 04:56:39'),
(2, 'sanika mulik', 'sanikamulik41@gmail.com', 'good', '2025-09-12 07:25:19'),
(3, 'test25', 'test25@gmail.com', 'I&#039;ve been using this website for a long and i must say it has been a good experience and the the user interface is convenient!', '2025-10-12 11:36:15'),
(4, 'shravani', 'srm1@gmail.com', 'wow anuuuuu you&#039;re so smarttttt!!!!!!!!!!', '2025-10-13 07:20:05'),
(5, 'test25', 'test5@gmail.com', 'hiii', '2025-10-13 08:25:21');

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `course_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `duration_hours` int(11) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `is_featured` tinyint(1) DEFAULT 0,
  `image_url` varchar(255) DEFAULT 'default-course.jpg',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`course_id`, `title`, `description`, `price`, `duration_hours`, `category_id`, `is_featured`, `image_url`, `created_at`) VALUES
(1, 'Python for Beginners', 'Learn Python from scratch with hands-on projects. Perfect for beginners looking to start programming.', 1299.00, 12, 1, 1, 'https://images.unsplash.com/photo-1542831371-29b0f74f9713?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60', '2025-09-11 13:12:06'),
(2, 'Web Development Bootcamp', 'Become a full-stack developer with HTML, CSS, JavaScript and modern frameworks like React and Node.js.', 1999.00, 20, 1, 1, 'https://images.unsplash.com/photo-1621839673705-6617adf9e890?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60', '2025-09-11 13:12:06'),
(3, 'JavaScript Mastery', 'Master JavaScript fundamentals and advanced concepts to build interactive web applications.', 1799.00, 18, 1, 0, 'https://images.unsplash.com/photo-1555066931-4365d14bab8c?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60', '2025-09-11 13:12:06'),
(4, 'C++ Programming', 'Learn C++ programming for system/software development and game programming.', 1699.00, 16, 1, 0, 'https://images.unsplash.com/photo-1580927752452-89d86da3fa0a?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60', '2025-09-11 13:12:06'),
(5, 'UI/UX Design Fundamentals', 'Master user interface and experience design principles for digital products.', 1799.00, 12, 2, 0, 'https://images.unsplash.com/photo-1618005198919-d3d4b5a92ead?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60', '2025-09-11 13:12:06'),
(6, 'Graphic Design Principles', 'Learn core graphic design principles, typography, and color theory for stunning visuals.', 1599.00, 14, 2, 0, 'https://images.unsplash.com/photo-1626785774573-4b799315345d?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60', '2025-09-11 13:12:06'),
(7, 'Adobe Photoshop Pro', 'Professional photo editing and digital art creation with Adobe Photoshop.', 1899.00, 15, 2, 0, 'https://images.unsplash.com/photo-1547658719-da2b51169166?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60', '2025-09-11 13:12:06'),
(8, 'Figma for Beginners', 'Design and prototype modern user interfaces with Figma\'s collaborative tools.', 1499.00, 10, 2, 0, 'https://cdn.prod.website-files.com/65c1ae21fb2191466dd6ce72/66027beff9359d328dd30bf7_64a58568b465070c8fc01b13_6234d60806fd0306fa58be6c_FreeCodeCamp-1024x576.jpeg', '2025-09-11 13:12:06'),
(9, 'Digital Marketing 101', 'Learn digital marketing strategies including SEO, social media, and content marketing.', 1299.00, 10, 3, 0, 'https://images.unsplash.com/photo-1434626881859-194d67b2b86f?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60', '2025-09-11 13:12:06'),
(10, 'Entrepreneurship Basics', 'Essential knowledge for starting and running your own successful business.', 1499.00, 12, 3, 0, 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60', '2025-09-11 13:12:06'),
(11, 'Financial Planning', 'Personal and business financial planning, budgeting, and investment strategies.', 1699.00, 14, 3, 0, 'https://images.unsplash.com/photo-1450101499163-c8848c66ca85?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60', '2025-09-11 13:12:06'),
(12, 'Project Management', 'Project management methodologies and tools for successful project delivery.', 1599.00, 16, 3, 0, 'https://images.unsplash.com/photo-1554224155-6726b3ff858f?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60', '2025-09-11 13:12:06'),
(13, 'Data Science Essentials', 'Fundamentals of data analysis, visualization, and statistical modeling.', 2499.00, 25, 4, 1, 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60', '2025-09-11 13:12:06'),
(14, 'Machine Learning Basics', 'Introduction to machine learning algorithms and predictive modeling.', 2799.00, 30, 4, 0, 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60', '2025-09-11 13:12:06'),
(15, 'Data Visualization', 'Create effective data visualizations and dashboards for business insights.', 2199.00, 18, 4, 0, 'https://images.unsplash.com/photo-1620712943543-bcc4688e7485?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60', '2025-09-11 13:12:06'),
(16, 'Big Data Fundamentals', 'Working with large datasets and distributed computing frameworks.', 2999.00, 28, 4, 0, 'https://cdn.prod.website-files.com/65a790f0493b6806e60d6e21/666ac55c4eef5e4bda5c2a1b_big-data-image.jpg', '2025-09-11 13:12:06'),
(17, 'Ethical Hacking', 'Ethical hacking techniques to identify and fix security vulnerabilities.', 2199.00, 18, 5, 0, 'https://cyberoctet.com/wp-content/uploads/2025/05/Ethical-Hacking-Large.webp', '2025-09-11 13:12:06'),
(18, 'Network Security', 'Protect network infrastructure from cyber threats and attacks.', 2399.00, 20, 5, 0, 'https://media.istockphoto.com/id/1412282189/photo/lock-network-technology-concept.jpg?s=612x612&w=0&k=20&c=hripuxLs9pS_7Ln6YWQR-Ow2_-BU5RdQ4vOY8s1q1iQ=', '2025-09-11 13:12:06'),
(19, 'Cyber Defense Strategies', 'Modern defense strategies against evolving cyber threats.', 2599.00, 22, 5, 0, 'https://managex.ae/wp-content/uploads/2024/04/The-Evolution-of-Cyber-Threats-Modern-Defense-Strategies-for-Your-Business.jpg', '2025-09-11 13:12:06'),
(20, 'Cryptography Basics', 'Fundamentals of encryption and secure communication protocols.', 2299.00, 16, 5, 0, 'https://cdn.britannica.com/36/241736-050-D40F2AEC/Abstract-cryptocurrency-with-gold-bitcoin-background.jpg', '2025-09-11 13:12:06');

-- --------------------------------------------------------

--
-- Table structure for table `course_ratings`
--

CREATE TABLE `course_ratings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `course_ratings`
--

INSERT INTO `course_ratings` (`id`, `user_id`, `course_id`, `rating`, `created_at`) VALUES
(1, 1, 0, 3, '2025-09-11 14:49:11'),
(2, 2, 0, 4, '2025-09-12 03:38:16'),
(3, 4, 4, 5, '2025-09-12 07:24:36'),
(4, 6, 8, 4, '2025-09-12 08:04:15'),
(5, 8, 14, 4, '2025-10-12 11:16:21'),
(6, 8, 12, 3, '2025-10-12 11:30:15'),
(7, 9, 7, 5, '2025-10-13 07:18:58'),
(8, 8, 1, 4, '2025-10-13 08:24:10');

-- --------------------------------------------------------

--
-- Table structure for table `enrollments`
--

CREATE TABLE `enrollments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `course_name` varchar(255) NOT NULL,
  `enrollment_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `progress_percentage` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `enrollments`
--

INSERT INTO `enrollments` (`id`, `user_id`, `course_name`, `enrollment_date`, `progress_percentage`) VALUES
(1, 1, 'Graphic Design Principles', '2025-09-11 11:14:23', 0),
(2, 2, 'Web Development Bootcamp', '2025-09-12 00:06:39', 0),
(3, 1, 'Data Science Essentials', '2025-09-12 01:30:53', 0),
(4, 3, 'C++ Programming', '2025-09-12 03:48:06', 0),
(5, 4, 'C++ Programming', '2025-09-12 03:53:52', 0),
(6, 5, 'Adobe Photoshop Pro', '2025-09-12 04:17:51', 0),
(7, 6, 'Figma for Beginners', '2025-09-12 04:34:02', 0),
(8, 7, 'Financial Planning', '2025-09-27 03:43:08', 0),
(9, 7, 'Machine Learning Basics', '2025-09-27 03:45:55', 0),
(10, 7, 'Web Development Bootcamp', '2025-09-27 03:52:45', 0),
(11, 8, 'Machine Learning Basics', '2025-10-12 07:39:23', 0),
(12, 8, 'Project Management', '2025-10-12 08:00:00', 0),
(13, 9, 'Adobe Photoshop Pro', '2025-10-13 03:48:27', 0),
(14, 8, 'Python for Beginners', '2025-10-13 04:53:39', 0);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `payment_status` enum('pending','completed','failed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `user_id`, `course_id`, `amount`, `payment_method`, `transaction_id`, `payment_status`, `created_at`, `updated_at`) VALUES
(1, 1, 6, 1599.00, 'credit_card', 'TXN_1757601863_4894', 'completed', '2025-09-11 14:44:23', '2025-09-11 14:44:23'),
(2, 2, 2, 1999.00, 'credit_card', 'TXN_1757648199_7894', 'completed', '2025-09-12 03:36:39', '2025-09-12 03:36:39'),
(3, 1, 13, 2499.00, 'credit_card', 'TXN_1757653253_5482', 'completed', '2025-09-12 05:00:53', '2025-09-12 05:00:53'),
(4, 3, 4, 1699.00, 'credit_card', 'TXN_1757661486_5131', 'completed', '2025-09-12 07:18:06', '2025-09-12 07:18:06'),
(5, 4, 4, 1699.00, 'credit_card', 'TXN_1757661832_6758', 'completed', '2025-09-12 07:23:52', '2025-09-12 07:23:52'),
(6, 5, 7, 1899.00, 'credit_card', 'TXN_1757663271_6987', 'completed', '2025-09-12 07:47:51', '2025-09-12 07:47:51'),
(7, 6, 8, 1499.00, 'credit_card', 'TXN_1757664242_5815', 'completed', '2025-09-12 08:04:02', '2025-09-12 08:04:02'),
(8, 7, 11, 1699.00, 'credit_card', 'TXN_1758957188_1005', 'completed', '2025-09-27 07:13:08', '2025-09-27 07:13:08'),
(9, 7, 14, 2799.00, 'credit_card', 'TXN_1758957355_5038', 'completed', '2025-09-27 07:15:55', '2025-09-27 07:15:55'),
(10, 7, 2, 1999.00, 'credit_card', 'TXN_1758957765_9493', 'completed', '2025-09-27 07:22:45', '2025-09-27 07:22:45'),
(11, 8, 14, 2799.00, 'credit_card', 'TXN_1760267363_5775', 'completed', '2025-10-12 11:09:23', '2025-10-12 11:09:23'),
(12, 8, 12, 1599.00, 'credit_card', 'TXN_1760268600_6035', 'completed', '2025-10-12 11:30:00', '2025-10-12 11:30:00'),
(13, 9, 7, 1899.00, 'credit_card', 'TXN_1760339906_3740', 'completed', '2025-10-13 07:18:27', '2025-10-13 07:18:27'),
(14, 8, 1, 1299.00, 'credit_card', 'TXN_1760343819_6683', 'completed', '2025-10-13 08:23:39', '2025-10-13 08:23:39');

-- --------------------------------------------------------

--
-- Table structure for table `register`
--

CREATE TABLE `register` (
  `id` int(11) NOT NULL,
  `user_name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `register`
--

INSERT INTO `register` (`id`, `user_name`, `email`, `password_hash`, `date_created`, `last_login`, `is_active`) VALUES
(1, 'subject2', 'subject2@gmail.com', '$2y$10$akrNJ4ssUPIsS9LwwXmjle0OLT8SBZgL.d.GQ3A9UzZdHT24czrke', '2025-09-11 12:47:38', '2025-09-12 05:24:29', 1),
(2, 'shravani', 'srm@gmail.com', '$2y$10$1KxlDx0ECOEQnQ1P1ZFtAeTEFYMi0s.KABEkzmPx7X/yFdlfhlXeK', '2025-09-12 03:26:42', NULL, 1),
(3, 'saniya', 'saniyarawool21@gmail.com', '$2y$10$zUvcMhkUggBQYfwUBRJ7n.Tn8gawoqXpNko5QDbwLMCqW26gf2Vli', '2025-09-12 07:15:35', NULL, 1),
(4, 'sanika mulik', 'sanikamulik41@gmail.com', '$2y$10$2p6aXkt4BgeBoMTFdH3ByujLgsdWCxJkUwYYxn5klp5CL/6/rbU2m', '2025-09-12 07:20:43', NULL, 1),
(5, 'anvesha', 'anvesha@gmail.com', '$2y$10$ZNXsadE.Jh.MwUU9ovhd1OFNGibP3xtWnUv8CyjsPiXTR6bl3QDZu', '2025-09-12 07:45:46', NULL, 1),
(6, 'nida baig', 'nidabaig@gmail.com', '$2y$10$RXkRUkeUKDtErbht4gUbkercCq8.0Qwjql32XEZIbTFyx/5dz69n6', '2025-09-12 08:02:32', NULL, 1),
(7, 'Anvesha Munankar', 'anv13esha@gmail.com', '$2y$10$Vzwlkl/h5lXJg01lWu7i3uzBkdctOMiNL.VhTlQg7TjRHfe6fWQnq', '2025-09-27 06:17:50', NULL, 1),
(8, 'test subject', 'test25@gmail.com', '$2y$10$z384bsx7ibyDX1hsIdPOMe9b6zzEZAAXokyTbtPzpVaS9e/s9WIVO', '2025-10-12 11:03:34', '2025-10-13 08:21:42', 1),
(9, 'shravani mestry', 'srm1@gmail.com', '$2y$10$TBq66ALRz6471.0651KOZOkekBM6YR3OfcgF8hat4weskWXOQcaS2', '2025-10-13 07:16:09', NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `user_video_progress`
--

CREATE TABLE `user_video_progress` (
  `progress_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `video_id` int(11) DEFAULT NULL,
  `course_id` int(11) DEFAULT NULL,
  `progress_percentage` int(11) DEFAULT 0,
  `last_position` int(11) DEFAULT 0,
  `is_completed` tinyint(1) DEFAULT 0,
  `last_watched` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `videos`
--

CREATE TABLE `videos` (
  `id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `youtube_id` varchar(20) DEFAULT NULL,
  `duration` int(11) DEFAULT 600,
  `sort_order` int(11) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `videos`
--

INSERT INTO `videos` (`id`, `course_id`, `title`, `youtube_id`, `duration`, `sort_order`, `created_at`) VALUES
(1, 1, 'Python Installation & Setup', 'YYXdXT2l-Gg', 600, 1, '2025-09-11 14:00:23'),
(2, 1, 'Variables & Data Types', 'RSQjxL5WRNM', 600, 2, '2025-09-11 14:00:23'),
(3, 1, 'Control Flow & Loops', 'hbIXis4Y_O0', 600, 3, '2025-09-11 14:00:23'),
(4, 1, 'Python Functions', 'BVfCWuca9nw', 600, 4, '2025-09-11 14:00:23'),
(5, 1, 'Build a Calculator App', 'do0hUPjayQ4', 600, 5, '2025-09-11 14:00:23'),
(6, 2, 'HTML5 Crash Course', 'PlxWf493en4', 600, 1, '2025-09-11 14:00:48'),
(7, 2, 'CSS3 Fundamentals', '1PnVor36_40', 600, 2, '2025-09-11 14:00:48'),
(8, 2, 'JavaScript Basics', 'W6NZfCO5SIk', 600, 3, '2025-09-11 14:00:48'),
(9, 2, 'Responsive Design', 'srvUrASNj0s', 600, 4, '2025-09-11 14:00:48'),
(10, 2, 'Build a Portfolio Website', 'xV7S8BhIeBo', 600, 5, '2025-09-11 14:00:48'),
(11, 3, 'JavaScript Basics', 'W6NZfCO5SIk', 600, 1, '2025-09-11 14:01:37'),
(12, 3, 'DOM Manipulation', 'FIORjGvT0kk', 600, 2, '2025-09-11 14:01:37'),
(13, 3, 'Async JavaScript & APIs', 'fvowySuuEIw', 600, 3, '2025-09-11 14:01:37'),
(14, 3, 'Modern ES6+ Features', 'NCwa_xi0Uuc', 600, 4, '2025-09-11 14:01:37'),
(15, 3, 'Build a Weather App', 'KqZGuzrY9D4', 600, 5, '2025-09-11 14:01:37'),
(16, 4, 'C++ Setup & First Program', 'ZzaPdXTrSb8', 600, 1, '2025-09-11 14:02:02'),
(17, 4, 'Variables & Data Types', '8jLOx1hD3_o', 600, 2, '2025-09-11 14:02:02'),
(18, 4, 'Functions & OOP Basics', 'wN0x9eZLix4', 600, 3, '2025-09-11 14:02:02'),
(19, 4, 'STL & Templates', 'okhdtEk1iKk', 600, 4, '2025-09-11 14:02:02'),
(20, 4, 'Build a Bank System', 'Rub-JsjMhWY', 600, 5, '2025-09-11 14:02:02'),
(21, 5, 'Design Principles', 'c9Wg6Cb_YlU', 600, 1, '2025-09-11 14:02:31'),
(22, 5, 'User Research Methods', 'ZK86XQ1iFVs', 600, 2, '2025-09-11 14:02:31'),
(23, 5, 'Wireframing & Prototyping', '_2LLXnUdUIc', 600, 3, '2025-09-11 14:02:31'),
(24, 5, 'Figma Tutorial', 'uQsyobT2Rv8', 600, 4, '2025-09-11 14:02:31'),
(25, 5, 'Design Portfolio Project', 'agbh1wbfJt8', 600, 5, '2025-09-11 14:02:31'),
(26, 6, 'Color Theory', 'YeI6Wqn4I78', 600, 1, '2025-09-11 14:02:54'),
(27, 6, 'Typography Guide', 'bD7whayQgYg', 600, 2, '2025-09-11 14:02:54'),
(28, 6, 'Layout Design', 'a5KYlHNKQB8', 600, 3, '2025-09-11 14:02:54'),
(29, 6, 'Brand Identity', '9EPTM91TBDU', 600, 4, '2025-09-11 14:02:54'),
(30, 6, 'Logo Design', 'l9_BM1opTj8', 600, 5, '2025-09-11 14:02:54'),
(31, 7, 'Photoshop Interface', 'Dam4wNiyPII', 600, 1, '2025-09-11 14:03:36'),
(32, 7, 'Photo Editing Techniques', 'dVThXY45jGI', 600, 2, '2025-09-11 14:03:36'),
(33, 7, 'Advanced Selections', 'X-4IFMG-_nQ', 600, 3, '2025-09-11 14:03:36'),
(34, 7, 'Layers & Masking', 'sbS5oUuGbGY', 600, 4, '2025-09-11 14:03:36'),
(35, 7, 'Digital Painting Project', 'ZOQ0A46IAGI', 600, 5, '2025-09-11 14:03:36'),
(36, 8, 'Figma Basics', 'bI6q16ffdgQ&t=160s', 600, 1, '2025-09-11 14:04:11'),
(37, 8, 'Components & variants', 'aGvWDDPsjUM', 600, 2, '2025-09-11 14:04:11'),
(39, 8, 'Collaboration Features', 'd7eRJN8FuLQ', 600, 4, '2025-09-11 14:04:11'),
(40, 8, 'Mobile App Design', 'PeGfX7W1mJk', 600, 5, '2025-09-11 14:04:11'),
(41, 9, 'Marketing Fundamentals', 'h95cQkEWBx0', 600, 1, '2025-09-11 14:04:49'),
(42, 9, 'SEO Strategies', 'xsVTqzratPs', 600, 2, '2025-09-11 14:04:49'),
(43, 9, 'Social Media Marketing', 'RmwI_QqcPQc', 600, 3, '2025-09-11 14:04:49'),
(44, 9, 'Google Ads Basics', '_47prikuh_I', 600, 4, '2025-09-11 14:04:49'),
(45, 9, 'Create Marketing Campaign', '0VtSDWsqJbM', 600, 5, '2025-09-11 14:04:49'),
(46, 10, 'Business Ideation', 'aozlwC3XwfY', 600, 1, '2025-09-11 14:05:14'),
(47, 10, 'Business Planning', 'ZEMbKzy7FD8', 600, 2, '2025-09-11 14:05:14'),
(48, 10, 'Funding Strategies', '2b-H6HWRtBo', 600, 3, '2025-09-11 14:05:14'),
(49, 10, 'Marketing & Sales', 'ZYw52nVZl_0', 600, 4, '2025-09-11 14:05:14'),
(50, 10, 'Pitch Deck Creation', 'SB16xgtFmco', 600, 5, '2025-09-11 14:05:14'),
(51, 11, 'Personal Finance Basics', 'UcAY6qRHlw0', 600, 1, '2025-09-11 14:06:13'),
(52, 11, 'Investment Strategies', '8zWQ9aXmeaY', 600, 2, '2025-09-11 14:06:13'),
(53, 11, 'Retirement Planning', 'hRhKNiu6k7A', 600, 3, '2025-09-11 14:06:13'),
(54, 11, 'Tax Optimization', 'Se2aQUbRuwI', 600, 4, '2025-09-11 14:06:13'),
(55, 11, 'Financial Plan Project', 'QSlta0EnGJo', 600, 5, '2025-09-11 14:06:13'),
(56, 12, 'PM Fundamentals', 'ThDdHETxA-g', 600, 1, '2025-09-11 14:06:44'),
(57, 12, 'Agile Methodology', 'WjwEh15M5Rw', 600, 2, '2025-09-11 14:06:44'),
(58, 12, 'Risk Management', 'kXkVV7PFWgE', 600, 3, '2025-09-11 14:06:44'),
(59, 12, 'Team Leadership', 'ypLw8he1Xh0', 600, 4, '2025-09-11 14:06:44'),
(60, 12, 'Project Plan Development', 'qb80N-HfKbk', 600, 5, '2025-09-11 14:06:44'),
(61, 13, 'Data Analysis Basics', 'yZvFH7B6gKI', 600, 1, '2025-09-11 14:07:14'),
(62, 13, 'Statistical Methods', 'd2vZ4UevNcs', 600, 2, '2025-09-11 14:07:14'),
(63, 13, 'Data Visualization', 'l7cAdp0f4X0', 600, 3, '2025-09-11 14:07:14'),
(64, 13, 'Machine Learning Intro', 'ukzFI9rgwfU', 600, 4, '2025-09-11 14:07:14'),
(65, 13, 'Data Science Project', 'YAwiLoY8i-s', 600, 5, '2025-09-11 14:07:14'),
(66, 14, 'ML Introduction', 'KNAWp2S3w94', 600, 1, '2025-09-11 14:07:56'),
(67, 14, 'Supervised Learning', 'LKlOH8OLLcw', 600, 2, '2025-09-11 14:07:56'),
(68, 14, 'Neural Networks', 'mlk0rddP3L4', 600, 3, '2025-09-11 14:07:56'),
(69, 14, 'Model Evaluation', 'lt1YxJ_8Jzs', 600, 4, '2025-09-11 14:07:56'),
(70, 14, 'ML Project', 'Hr06nSA-qww', 600, 5, '2025-09-11 14:07:56'),
(71, 15, 'Visualization Principles', 'MiiANxRHSv4', 600, 1, '2025-09-11 14:08:19'),
(72, 15, 'Chart Types & Uses', 'csXmVBw8cdo', 600, 2, '2025-09-11 14:08:19'),
(73, 15, 'Dashboard Design', 'proZkvEICXU', 600, 3, '2025-09-11 14:08:19'),
(74, 15, 'Interactive Visualizations', 'ZPmdUfOcjbk', 600, 4, '2025-09-11 14:08:19'),
(75, 15, 'Viz Project', 'D3QpqEcp8Ao', 600, 5, '2025-09-11 14:08:19'),
(76, 16, 'Big Data Concepts', 'yHxi-oHAMaU', 600, 1, '2025-09-11 14:08:49'),
(77, 16, 'Hadoop Ecosystem', 'iANBytZ26MI', 600, 2, '2025-09-11 14:08:49'),
(78, 16, 'Spark Framework', 'v_uodKAywXA', 600, 3, '2025-09-11 14:08:49'),
(79, 16, 'Data Processing', 'urxsku2V9VI', 600, 4, '2025-09-11 14:08:49'),
(80, 16, 'Big Data Project', '2i_lzXa2LAY', 600, 5, '2025-09-11 14:08:49'),
(81, 17, 'Hacking Ethics', 'Uw9IPEL67cI', 600, 1, '2025-09-11 14:09:13'),
(82, 17, 'Network Security', 'NQ1cvwEvh44', 600, 2, '2025-09-11 14:09:13'),
(83, 17, 'Penetration Testing', '-e_eDYoJbsk', 600, 3, '2025-09-11 14:09:13'),
(84, 17, 'Security Tools', 'cZk2S6mgU0o', 600, 4, '2025-09-11 14:09:13'),
(85, 17, 'Security Assessment', 'QXSyH4lx6Sk', 600, 5, '2025-09-11 14:09:13'),
(86, 18, 'Network Fundamentals', 'NIRXtMg-0z8', 600, 1, '2025-09-11 14:09:45'),
(87, 18, 'Firewalls & VPNs', '3G2bDQaqwyk', 600, 2, '2025-09-11 14:09:45'),
(88, 18, 'Network Hardening', 'XPmA846tIzQ', 600, 3, '2025-09-11 14:09:45'),
(89, 18, 'Intrusion Detection', 'dfVAi87BSEs', 600, 4, '2025-09-11 14:09:45'),
(90, 18, 'Security Protocols', 'G9Px24hHlUA', 600, 5, '2025-09-11 14:09:45'),
(91, 19, 'Threat Landscape', '6atu2uBpbFY', 600, 1, '2025-09-11 14:10:27'),
(92, 19, 'Defense Mechanisms', 'BdluJhRaAMA', 600, 2, '2025-09-11 14:10:27'),
(93, 19, 'Incident Response', 'YZSM3YPn998', 600, 3, '2025-09-11 14:10:27'),
(94, 19, 'Security Operations', 'Kk9fTI70lkc', 600, 4, '2025-09-11 14:10:27'),
(95, 19, 'Defense Plan', 'FxjGktOwTQM', 600, 5, '2025-09-11 14:10:27'),
(96, 20, 'Crypto Fundamentals', 'jhXCTbFnK8o', 600, 1, '2025-09-11 14:11:27'),
(97, 20, 'Encryption Algorithms', 'o_g-M7UBqI8', 600, 2, '2025-09-11 14:11:27'),
(98, 20, 'Digital Signatures', '_zyKvPvh808', 600, 3, '2025-09-11 14:11:27'),
(99, 20, 'Crypto Applications', 'NuyzuNBFWxQ', 600, 4, '2025-09-11 14:11:27'),
(100, 20, 'Security Implementation', '2oXKjPwBSUk', 600, 5, '2025-09-11 14:11:27'),
(101, 8, 'Prototyping', 'UUsysuFmVrA', 600, 3, '2025-10-12 11:50:53');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD KEY `username` (`username`);

--
-- Indexes for table `bookmarks`
--
ALTER TABLE `bookmarks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_bookmark` (`user_id`,`course_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD KEY `name` (`name`);

--
-- Indexes for table `contact_submissions`
--
ALTER TABLE `contact_submissions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`course_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `course_ratings`
--
ALTER TABLE `course_ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_rating` (`user_id`,`course_id`),
  ADD UNIQUE KEY `unique_user_course` (`user_id`,`course_id`);

--
-- Indexes for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `register`
--
ALTER TABLE `register`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_video_progress`
--
ALTER TABLE `user_video_progress`
  ADD PRIMARY KEY (`progress_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `video_id` (`video_id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `videos`
--
ALTER TABLE `videos`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `bookmarks`
--
ALTER TABLE `bookmarks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `contact_submissions`
--
ALTER TABLE `contact_submissions`
  MODIFY `id` int(6) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `course_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `course_ratings`
--
ALTER TABLE `course_ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `enrollments`
--
ALTER TABLE `enrollments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `register`
--
ALTER TABLE `register`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `user_video_progress`
--
ALTER TABLE `user_video_progress`
  MODIFY `progress_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `videos`
--
ALTER TABLE `videos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=102;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookmarks`
--
ALTER TABLE `bookmarks`
  ADD CONSTRAINT `bookmarks_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `register` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookmarks_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE;

--
-- Constraints for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD CONSTRAINT `enrollments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `register` (`id`);

--
-- Constraints for table `user_video_progress`
--
ALTER TABLE `user_video_progress`
  ADD CONSTRAINT `user_video_progress_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `register` (`id`),
  ADD CONSTRAINT `user_video_progress_ibfk_2` FOREIGN KEY (`video_id`) REFERENCES `videos` (`id`),
  ADD CONSTRAINT `user_video_progress_ibfk_3` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
