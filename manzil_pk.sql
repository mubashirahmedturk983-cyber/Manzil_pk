-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 27, 2026 at 06:28 PM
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
-- Database: `manzil_pk`
--

DELIMITER $$
--
-- Procedures
--
DROP PROCEDURE IF EXISTS sp_get_properties_by_mood;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_get_properties_by_mood` (IN `mood` VARCHAR(20))   BEGIN
    SELECT 
        p.*,
        pe.estimated_price,
        ascores.safety_score,
        GROUP_CONCAT(DISTINCT mt.mood_type) AS moods
    FROM properties p
    LEFT JOIN price_estimates pe ON p.id = pe.property_id
    LEFT JOIN area_scores ascores ON p.city = ascores.city
    LEFT JOIN mood_tags mt ON p.id = mt.property_id
    WHERE p.approval_status = 'admin_approved'
    AND mt.mood_type = mood
    GROUP BY p.id
    ORDER BY p.created_at DESC;
END$$

DROP PROCEDURE IF EXISTS sp_seller_analytics;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_seller_analytics` (IN `seller_id` INT)   BEGIN
    SELECT 
        COUNT(DISTINCT p.id) AS total_listings,
        COUNT(DISTINCT t.id) AS total_transactions,
        SUM(CASE WHEN t.payment_status = 'completed' THEN t.total_amount ELSE 0 END) AS total_revenue,
        AVG(r.rating) AS avg_rating
    FROM properties p
    LEFT JOIN transactions t ON p.id = t.property_id
    LEFT JOIN reviews r ON p.id = r.property_id
    WHERE p.seller_id = seller_id;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `admin_logs`
--

CREATE TABLE `admin_logs` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `target_table` varchar(50) DEFAULT NULL,
  `target_id` int(11) DEFAULT NULL,
  `old_values` text DEFAULT NULL,
  `new_values` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_logs`
--

INSERT INTO `admin_logs` (`id`, `admin_id`, `action`, `target_table`, `target_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 'approved', 'properties', 4, NULL, NULL, NULL, NULL, '2026-06-25 06:00:25'),
(2, 1, 'approved', 'properties', 5, NULL, NULL, NULL, NULL, '2026-06-25 09:00:41'),
(3, 1, 'approved', 'properties', 6, NULL, NULL, NULL, NULL, '2026-06-27 06:39:36');

-- --------------------------------------------------------

--
-- Table structure for table `agreements`
--

CREATE TABLE `agreements` (
  `id` int(11) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `agreement_text` longtext NOT NULL,
  `signed_buyer` tinyint(1) DEFAULT 0,
  `signed_seller` tinyint(1) DEFAULT 0,
  `signed_admin` tinyint(1) DEFAULT 0,
  `buyer_signature` varchar(255) DEFAULT NULL,
  `seller_signature` varchar(255) DEFAULT NULL,
  `admin_signature` varchar(255) DEFAULT NULL,
  `signed_at` timestamp NULL DEFAULT NULL,
  `expires_at` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `area_scores`
--

CREATE TABLE `area_scores` (
  `id` int(11) NOT NULL,
  `city` varchar(50) NOT NULL,
  `zone_name` varchar(100) NOT NULL,
  `safety_score` decimal(5,2) DEFAULT 0.00,
  `facilities_score` decimal(5,2) DEFAULT 0.00,
  `investment_score` decimal(5,2) DEFAULT 0.00,
  `infrastructure_score` decimal(5,2) DEFAULT 0.00,
  `maintenance_score` decimal(5,2) DEFAULT 0.00,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `area_scores`
--

INSERT INTO `area_scores` (`id`, `city`, `zone_name`, `safety_score`, `facilities_score`, `investment_score`, `infrastructure_score`, `maintenance_score`, `updated_by`, `updated_at`) VALUES
(1, 'Islamabad', 'Bahria Town Phase 7', 4.80, 4.50, 4.70, 4.60, 4.40, 1, '2026-06-24 18:35:02'),
(2, 'Lahore', 'DHA Phase 5', 4.30, 4.40, 4.50, 4.20, 4.10, 1, '2026-06-24 18:35:02'),
(3, 'Karachi', 'Gulshan-e-Maymar', 3.50, 3.80, 4.00, 3.60, 3.40, 1, '2026-06-24 18:35:02'),
(4, 'Islamabad', 'F-6', 4.90, 4.80, 4.90, 4.70, 4.60, 1, '2026-06-24 18:35:02'),
(5, 'Lahore', 'Gulberg', 4.00, 4.50, 4.30, 4.00, 3.80, 1, '2026-06-24 18:35:02');

-- --------------------------------------------------------

--
-- Table structure for table `bids`
--

CREATE TABLE `bids` (
  `id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `bid_amount` decimal(15,2) NOT NULL,
  `bid_status` enum('active','won','lost','cancelled') DEFAULT 'active',
  `bid_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `investment_returns`
--

CREATE TABLE `investment_returns` (
  `id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `predicted_3yr` decimal(15,2) DEFAULT NULL,
  `predicted_5yr` decimal(15,2) DEFAULT NULL,
  `rental_monthly` decimal(15,2) DEFAULT NULL,
  `roi_percentage` decimal(5,2) DEFAULT NULL,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mood_tags`
--

CREATE TABLE `mood_tags` (
  `id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `mood_type` enum('peaceful','luxury','investment','budget','family','modern') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `negotiations`
--

CREATE TABLE `negotiations` (
  `id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `message` text DEFAULT NULL,
  `offer_price` decimal(15,2) DEFAULT NULL,
  `sender_role` enum('buyer','seller') NOT NULL,
  `negotiation_status` enum('ongoing','accepted','rejected','expired') DEFAULT 'ongoing',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `negotiations`
--

INSERT INTO `negotiations` (`id`, `property_id`, `buyer_id`, `seller_id`, `message`, `offer_price`, `sender_role`, `negotiation_status`, `created_at`, `updated_at`) VALUES
(1, 5, 5, 6, NULL, NULL, 'buyer', 'ongoing', '2026-06-27 09:29:09', '2026-06-27 09:29:09'),
(2, 4, 5, 6, NULL, NULL, 'buyer', 'ongoing', '2026-06-27 09:31:14', '2026-06-27 09:31:14'),
(3, 4, 5, 6, '30000000', NULL, 'buyer', 'ongoing', '2026-06-27 09:31:23', '2026-06-27 09:31:23'),
(4, 6, 7, 6, NULL, NULL, 'buyer', 'ongoing', '2026-06-27 12:19:42', '2026-06-27 12:19:42'),
(5, 6, 7, 6, '50000000', NULL, 'buyer', 'accepted', '2026-06-27 12:20:08', '2026-06-27 12:21:38');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','danger') DEFAULT 'info',
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `read_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `message`, `type`, `link`, `is_read`, `created_at`, `read_at`) VALUES
(1, 6, 'New message in negotiation for luxrey house', 'info', NULL, 0, '2026-06-27 09:31:23', NULL),
(2, 6, 'New message in negotiation for luxery house', 'info', NULL, 0, '2026-06-27 12:20:08', NULL),
(3, 7, 'Offer accepted for luxery house!', 'success', NULL, 0, '2026-06-27 12:21:38', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `payment_type` enum('token','down_payment','monthly_rent','full_payment','security_deposit') NOT NULL,
  `payment_method` enum('bank_transfer','cash','easypaisa','jazzcash','simulated') DEFAULT 'simulated',
  `payment_status` enum('pending','completed','failed','refunded') DEFAULT 'pending',
  `receipt_no` varchar(50) DEFAULT NULL,
  `transaction_reference` varchar(100) DEFAULT NULL,
  `payment_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `price_estimates`
--

CREATE TABLE `price_estimates` (
  `id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `estimated_price` decimal(15,2) NOT NULL,
  `comparison_low` decimal(15,2) DEFAULT NULL,
  `comparison_high` decimal(15,2) DEFAULT NULL,
  `confidence_score` decimal(5,2) DEFAULT 0.00,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `price_estimates`
--

INSERT INTO `price_estimates` (`id`, `property_id`, `estimated_price`, `comparison_low`, `comparison_high`, `confidence_score`, `generated_at`) VALUES
(4, 4, 33250000.00, 29925000.00, 36575000.00, 4.00, '2026-06-24 19:23:08'),
(5, 4, 33100000.00, 29800000.00, 36400000.00, 85.00, '2026-06-24 19:23:08'),
(6, 5, 142500000.00, 128250000.00, 156750000.00, 4.00, '2026-06-25 09:00:15'),
(7, 5, 14000000.00, 12600000.00, 15400000.00, 85.00, '2026-06-25 09:00:15'),
(8, 6, 57000000.00, 51300000.00, 62700000.00, 4.00, '2026-06-27 06:38:49'),
(9, 6, 23200000.00, 20900000.00, 25500000.00, 85.00, '2026-06-27 06:38:49');

-- --------------------------------------------------------

--
-- Table structure for table `properties`
--

CREATE TABLE `properties` (
  `id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `society_id` int(11) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `property_type` enum('house','flat','commercial','agricultural') NOT NULL,
  `subtype` varchar(50) DEFAULT NULL,
  `category` enum('residential','commercial','agricultural') NOT NULL,
  `transaction_type` enum('buy','sell','rent') NOT NULL,
  `status` enum('new','under_construction','used','Sold') DEFAULT 'new',
  `location` varchar(255) NOT NULL,
  `city` varchar(50) NOT NULL,
  `sector` varchar(50) DEFAULT NULL,
  `street_address` text DEFAULT NULL,
  `size_marla` decimal(10,2) NOT NULL,
  `bedrooms` int(11) DEFAULT 0,
  `bathrooms` int(11) DEFAULT 0,
  `price` decimal(15,2) NOT NULL,
  `demand_price` decimal(15,2) DEFAULT NULL,
  `estimated_price` decimal(15,2) DEFAULT NULL,
  `currency` varchar(10) DEFAULT 'PKR',
  `approval_status` enum('pending','society_approved','admin_approved','rejected') DEFAULT 'pending',
  `is_featured` tinyint(1) DEFAULT 0,
  `is_verified` tinyint(1) DEFAULT 0,
  `views_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `properties`
--

INSERT INTO `properties` (`id`, `seller_id`, `society_id`, `title`, `description`, `property_type`, `subtype`, `category`, `transaction_type`, `status`, `location`, `city`, `sector`, `street_address`, `size_marla`, `bedrooms`, `bathrooms`, `price`, `demand_price`, `estimated_price`, `currency`, `approval_status`, `is_featured`, `is_verified`, `views_count`, `created_at`, `updated_at`) VALUES
(4, 6, NULL, 'luxrey house', '', 'house', NULL, 'residential', 'sell', '', 'street 5 house no 5 DHA Rawalpindi', 'Rawalpindi', 'DHA phase 2', NULL, 15.00, 4, 3, 35000000.00, NULL, 33100000.00, 'PKR', 'admin_approved', 0, 0, 14, '2026-06-24 19:23:08', '2026-06-27 12:00:26'),
(5, 6, NULL, 'apartment', 'beautiful apartment', 'flat', NULL, 'residential', 'sell', 'Sold', 'street 7 building no 8 G11', 'islamabad', 'G11', NULL, 10.00, 3, 2, 150000000.00, NULL, 14000000.00, 'PKR', 'admin_approved', 0, 0, 11, '2026-06-25 09:00:15', '2026-06-27 12:04:18'),
(6, 6, NULL, 'luxery house', '', 'house', NULL, 'residential', 'sell', 'new', 'street 4 phase 5 house no 44', 'Multan', 'DHA phase 5', NULL, 10.00, 5, 3, 60000000.00, NULL, 23200000.00, 'PKR', 'admin_approved', 0, 0, 9, '2026-06-27 06:38:49', '2026-06-27 12:23:13');

--
-- Triggers `properties`
--
DELIMITER $$
CREATE TRIGGER `trg_auto_price_estimate` AFTER INSERT ON `properties` FOR EACH ROW BEGIN
    -- Simple rule-based price estimation
    DECLARE base_price DECIMAL(15,2);
    SET base_price = NEW.price * 0.95; -- 5% lower than demand as estimate
    
    INSERT INTO price_estimates (property_id, estimated_price, comparison_low, comparison_high, confidence_score)
    VALUES (NEW.id, base_price, base_price * 0.90, base_price * 1.10, 4.0);
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_auto_transaction` AFTER UPDATE ON `properties` FOR EACH ROW BEGIN
    IF NEW.status = 'sold' AND OLD.status != 'sold' THEN
        -- Logic for transaction creation can be added here
        -- This will be handled by application logic
        SIGNAL SQLSTATE '01000' SET MESSAGE_TEXT = 'Property marked as sold';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `property_images`
--

CREATE TABLE `property_images` (
  `id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `is_primary` tinyint(1) DEFAULT 0,
  `caption` varchar(200) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `property_images`
--

INSERT INTO `property_images` (`id`, `property_id`, `image_path`, `is_primary`, `caption`, `uploaded_at`) VALUES
(6, 4, 'properties/1782328988_6a3c2e9c445df.jpg', 1, NULL, '2026-06-24 19:23:08'),
(7, 5, 'properties/1782378015_6a3cee1f1a5eb.jfif', 1, NULL, '2026-06-25 09:00:15'),
(8, 6, 'properties/1782542329_6a3f6ff93c911.jfif', 1, NULL, '2026-06-27 06:38:49');

-- --------------------------------------------------------

--
-- Table structure for table `property_visits`
--

CREATE TABLE `property_visits` (
  `id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `visit_date` date NOT NULL,
  `visit_time` time NOT NULL,
  `status` enum('scheduled','completed','cancelled','rescheduled') DEFAULT 'scheduled',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `property_visits`
--

INSERT INTO `property_visits` (`id`, `property_id`, `buyer_id`, `visit_date`, `visit_time`, `status`, `notes`, `created_at`, `updated_at`) VALUES
(1, 6, 7, '2026-08-20', '13:15:00', 'scheduled', '', '2026-06-27 12:23:03', '2026-06-27 12:23:03');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(11) DEFAULT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text DEFAULT NULL,
  `transaction_id` int(11) DEFAULT NULL,
  `is_verified_purchase` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `scam_flags`
--

CREATE TABLE `scam_flags` (
  `id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `flagged_by` int(11) NOT NULL,
  `flag_reason` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `flag_status` enum('pending','investigating','resolved','dismissed') DEFAULT 'pending',
  `resolved_by` int(11) DEFAULT NULL,
  `resolution_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `resolved_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `societies`
--

CREATE TABLE `societies` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `location` varchar(255) NOT NULL,
  `city` varchar(50) NOT NULL,
  `manager_id` int(11) DEFAULT NULL,
  `approval_status` enum('pending','approved','rejected') DEFAULT 'pending',
  `area_score` decimal(5,2) DEFAULT 0.00,
  `description` text DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `societies`
--

INSERT INTO `societies` (`id`, `name`, `location`, `city`, `manager_id`, `approval_status`, `area_score`, `description`, `logo`, `created_at`, `updated_at`) VALUES
(1, 'Bahria Town', 'Phase 7', 'Islamabad', 2, 'approved', 4.50, 'One of the most prestigious housing societies in Islamabad', NULL, '2026-06-24 18:35:02', '2026-06-24 18:35:02'),
(2, 'DHA Phase 5', 'Phase 5', 'Lahore', 2, 'approved', 4.20, 'Defence Housing Authority - Premium residential area', NULL, '2026-06-24 18:35:02', '2026-06-24 18:35:02'),
(3, 'Gulshan-e-Maymar', 'Gulshan-e-Maymar', 'Karachi', 2, 'approved', 3.80, 'Affordable housing society in Karachi', NULL, '2026-06-24 18:35:02', '2026-06-24 18:35:02');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `transaction_type` enum('buy','rent') NOT NULL,
  `step_status` int(11) DEFAULT 1,
  `total_steps` int(11) DEFAULT 8,
  `payment_status` enum('pending','partial','completed') DEFAULT 'pending',
  `total_amount` decimal(15,2) NOT NULL,
  `token_amount` decimal(15,2) DEFAULT NULL,
  `down_payment` decimal(15,2) DEFAULT NULL,
  `remaining_amount` decimal(15,2) DEFAULT NULL,
  `commission_amount` decimal(15,2) DEFAULT 0.00,
  `agreement_signed` tinyint(1) DEFAULT 0,
  `possession_transferred` tinyint(1) DEFAULT 0,
  `started_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `commission_rate` decimal(5,2) DEFAULT 0.00,
  `buyer_confirmed` tinyint(1) DEFAULT 0,
  `seller_confirmed` tinyint(1) DEFAULT 0,
  `agent_confirmed` tinyint(1) DEFAULT 0,
  `status` varchar(50) DEFAULT 'pending',
  `current_step` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `property_id`, `buyer_id`, `seller_id`, `transaction_type`, `step_status`, `total_steps`, `payment_status`, `total_amount`, `token_amount`, `down_payment`, `remaining_amount`, `commission_amount`, `agreement_signed`, `possession_transferred`, `started_at`, `created_at`, `completed_at`, `updated_at`, `commission_rate`, `buyer_confirmed`, `seller_confirmed`, `agent_confirmed`, `status`, `current_step`) VALUES
(1, 4, 5, 6, 'buy', 8, 8, 'completed', 35000000.00, NULL, NULL, NULL, 700000.00, 1, 1, '2026-06-27 09:41:26', '2026-06-27 09:41:26', '2026-06-27 10:42:32', '2026-06-27 10:42:32', 2.00, 0, 0, 0, 'In Progress', 9),
(2, 5, 7, 6, 'buy', 8, 8, 'completed', 150000000.00, NULL, NULL, NULL, 3000000.00, 1, 1, '2026-06-27 12:03:57', '2026-06-27 12:03:57', '2026-06-27 12:04:18', '2026-06-27 12:04:18', 2.00, 0, 0, 0, 'pending', 9);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('buyer','seller','admin','society_manager') NOT NULL DEFAULT 'buyer',
  `phone` varchar(20) DEFAULT NULL,
  `cnic` varchar(15) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `email_verified` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `email`, `password_hash`, `role`, `phone`, `cnic`, `address`, `profile_image`, `status`, `email_verified`, `created_at`, `updated_at`) VALUES
(1, 'Admin Manzil', 'admin@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '03001234567', '12345-1234567-1', NULL, NULL, 'active', 1, '2026-06-24 18:35:01', '2026-06-24 18:35:01'),
(2, 'Society Manager', 'manager@manzil.pk', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'society_manager', '03001234568', '12345-1234567-2', NULL, NULL, 'active', 1, '2026-06-24 18:35:01', '2026-06-24 18:35:01'),
(3, 'Ali Buyer', 'buyer@manzil.pk', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'buyer', '03001234569', '12345-1234567-3', NULL, NULL, 'active', 1, '2026-06-24 18:35:02', '2026-06-24 18:35:02'),
(4, 'Sara Seller', 'seller@manzil.pk', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'seller', '03001234570', '12345-1234567-4', NULL, NULL, 'active', 1, '2026-06-24 18:35:02', '2026-06-24 18:35:02'),
(5, 'Mubashir Turk', '23-se-108@student.hitecuni.edu.pk', '$2y$10$I.yA03o.PJhfLScg5lBgAODrvqoOzuLo13Sr6yKxOy.g.UKTvQ2DC', 'buyer', '0349-0557261', '12345-6789352-5', NULL, NULL, 'active', 0, '2026-06-24 19:04:25', '2026-06-24 19:04:25'),
(6, 'haider', '123@gmail.com', '$2y$10$exL0ISfhObt7EzXltOKAAugDD.ZCqNU3GqMoI2Qdw0.EYeXIy9Uai', 'seller', '0311-1111111', '22222-2222222-2', NULL, NULL, 'active', 0, '2026-06-24 19:20:37', '2026-06-24 19:20:37'),
(7, 'Muhamad Tayyab', '456@gmail.com', '$2y$10$SGnBhY45euX.KGgJLO.TX.GEaaI6em5PYv7rfd/G0hUq61z6ZUa0O', 'buyer', '0311-2584647', '13302-5584448-8', NULL, NULL, 'active', 0, '2026-06-27 11:49:07', '2026-06-27 11:49:07');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_active_properties`
-- (See below for the actual view)
--
CREATE TABLE `v_active_properties` (
`id` int(11)
,`title` varchar(200)
,`property_type` enum('house','flat','commercial','agricultural')
,`transaction_type` enum('buy','sell','rent')
,`price` decimal(15,2)
,`city` varchar(50)
,`sector` varchar(50)
,`size_marla` decimal(10,2)
,`status` enum('new','under_construction','used','Sold')
,`seller_name` varchar(100)
,`seller_email` varchar(100)
,`society_name` varchar(100)
,`estimated_price` decimal(15,2)
,`safety_score` decimal(5,2)
,`facilities_score` decimal(5,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_scam_summary`
-- (See below for the actual view)
--
CREATE TABLE `v_scam_summary` (
`id` int(11)
,`property_title` varchar(200)
,`flagged_by_name` varchar(100)
,`flag_reason` varchar(255)
,`flag_status` enum('pending','investigating','resolved','dismissed')
,`created_at` timestamp
,`resolved_by_name` varchar(100)
,`resolved_at` timestamp
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_transaction_summary`
-- (See below for the actual view)
--
CREATE TABLE `v_transaction_summary` (
`id` int(11)
,`transaction_type` enum('buy','rent')
,`property_title` varchar(200)
,`buyer_name` varchar(100)
,`seller_name` varchar(100)
,`total_amount` decimal(15,2)
,`step_status` int(11)
,`total_steps` int(11)
,`payment_status` enum('pending','partial','completed')
,`started_at` timestamp
,`completed_at` timestamp
);

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

CREATE TABLE `wishlist` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `notes` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure for view `v_active_properties`
--
DROP TABLE IF EXISTS `v_active_properties`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_active_properties`  AS SELECT `p`.`id` AS `id`, `p`.`title` AS `title`, `p`.`property_type` AS `property_type`, `p`.`transaction_type` AS `transaction_type`, `p`.`price` AS `price`, `p`.`city` AS `city`, `p`.`sector` AS `sector`, `p`.`size_marla` AS `size_marla`, `p`.`status` AS `status`, `u`.`fullname` AS `seller_name`, `u`.`email` AS `seller_email`, `s`.`name` AS `society_name`, `pe`.`estimated_price` AS `estimated_price`, `ascores`.`safety_score` AS `safety_score`, `ascores`.`facilities_score` AS `facilities_score` FROM ((((`properties` `p` left join `users` `u` on(`p`.`seller_id` = `u`.`id`)) left join `societies` `s` on(`p`.`society_id` = `s`.`id`)) left join `price_estimates` `pe` on(`p`.`id` = `pe`.`property_id`)) left join `area_scores` `ascores` on(`p`.`city` = `ascores`.`city`)) WHERE `p`.`approval_status` = 'admin_approved' AND `p`.`status` <> 'sold' ;

-- --------------------------------------------------------

--
-- Structure for view `v_scam_summary`
--
DROP TABLE IF EXISTS `v_scam_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_scam_summary`  AS SELECT `sf`.`id` AS `id`, `p`.`title` AS `property_title`, `u`.`fullname` AS `flagged_by_name`, `sf`.`flag_reason` AS `flag_reason`, `sf`.`flag_status` AS `flag_status`, `sf`.`created_at` AS `created_at`, `resolved`.`fullname` AS `resolved_by_name`, `sf`.`resolved_at` AS `resolved_at` FROM (((`scam_flags` `sf` join `properties` `p` on(`sf`.`property_id` = `p`.`id`)) join `users` `u` on(`sf`.`flagged_by` = `u`.`id`)) left join `users` `resolved` on(`sf`.`resolved_by` = `resolved`.`id`)) ;

-- --------------------------------------------------------

--
-- Structure for view `v_transaction_summary`
--
DROP TABLE IF EXISTS `v_transaction_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_transaction_summary`  AS SELECT `t`.`id` AS `id`, `t`.`transaction_type` AS `transaction_type`, `p`.`title` AS `property_title`, `buyer`.`fullname` AS `buyer_name`, `seller`.`fullname` AS `seller_name`, `t`.`total_amount` AS `total_amount`, `t`.`step_status` AS `step_status`, `t`.`total_steps` AS `total_steps`, `t`.`payment_status` AS `payment_status`, `t`.`started_at` AS `started_at`, `t`.`completed_at` AS `completed_at` FROM (((`transactions` `t` join `properties` `p` on(`t`.`property_id` = `p`.`id`)) join `users` `buyer` on(`t`.`buyer_id` = `buyer`.`id`)) join `users` `seller` on(`t`.`seller_id` = `seller`.`id`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD KEY `idx_admin` (`admin_id`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_target` (`target_table`,`target_id`);
--
-- Indexes for table `agreements`
--
ALTER TABLE `agreements`
  --
  ADD KEY `idx_transaction` (`transaction_id`);

--
-- Indexes for table `area_scores`
--
ALTER TABLE `area_scores`
  ADD UNIQUE KEY `unique_city_zone` (`city`,`zone_name`),
  ADD KEY `updated_by` (`updated_by`),
  ADD KEY `idx_city_zone` (`city`,`zone_name`);

--
-- Indexes for table `bids`
--
ALTER TABLE `bids`
  
  ADD KEY `idx_property` (`property_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_status` (`bid_status`);

--
-- Indexes for table `investment_returns`
--
ALTER TABLE `investment_returns`
  --
  ADD KEY `idx_property` (`property_id`);

--
-- Indexes for table `mood_tags`
--
ALTER TABLE `mood_tags`
  --
  ADD UNIQUE KEY `unique_property_mood` (`property_id`,`mood_type`),
  ADD KEY `idx_property` (`property_id`);

--
-- Indexes for table `negotiations`
--
ALTER TABLE `negotiations`
  --
  ADD KEY `idx_property` (`property_id`),
  ADD KEY `idx_buyer` (`buyer_id`),
  ADD KEY `idx_seller` (`seller_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  --
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_read` (`is_read`),
  ADD KEY `idx_notifications_user_read` (`user_id`,`is_read`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  --
  ADD UNIQUE KEY `receipt_no` (`receipt_no`),
  ADD KEY `idx_transaction` (`transaction_id`),
  ADD KEY `idx_status` (`payment_status`),
  ADD KEY `idx_receipt` (`receipt_no`);

--
-- Indexes for table `price_estimates`
--
ALTER TABLE `price_estimates`
  --
  ADD KEY `idx_property` (`property_id`);

--
-- Indexes for table `properties`
--
ALTER TABLE `properties`
  --
  ADD KEY `idx_seller` (`seller_id`),
  ADD KEY `idx_society` (`society_id`),
  ADD KEY `idx_type` (`property_type`),
  ADD KEY `idx_transaction` (`transaction_type`),
  ADD KEY `idx_city` (`city`),
  ADD KEY `idx_approval` (`approval_status`),
  ADD KEY `idx_price` (`price`),
  ADD KEY `idx_properties_price_city` (`price`,`city`),
  ADD KEY `idx_properties_transaction_city` (`transaction_type`,`city`);

--
-- Indexes for table `property_images`
--
ALTER TABLE `property_images`
  --
  ADD KEY `idx_property` (`property_id`);

--
-- Indexes for table `property_visits`
--
ALTER TABLE `property_visits`
  --
  ADD KEY `idx_property` (`property_id`),
  ADD KEY `idx_buyer` (`buyer_id`),
  ADD KEY `idx_date` (`visit_date`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  --
  ADD KEY `transaction_id` (`transaction_id`),
  ADD KEY `idx_property` (`property_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_rating` (`rating`);

--
-- Indexes for table `scam_flags`
--
ALTER TABLE `scam_flags`
  --
  ADD KEY `flagged_by` (`flagged_by`),
  ADD KEY `resolved_by` (`resolved_by`),
  ADD KEY `idx_property` (`property_id`),
  ADD KEY `idx_status` (`flag_status`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  --
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `idx_token` (`token`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_expires` (`expires_at`);

--
-- Indexes for table `societies`
--
ALTER TABLE `societies`
  --
  ADD KEY `manager_id` (`manager_id`),
  ADD KEY `idx_city` (`city`),
  ADD KEY `idx_status` (`approval_status`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  --
  ADD KEY `idx_property` (`property_id`),
  ADD KEY `idx_buyer` (`buyer_id`),
  ADD KEY `idx_seller` (`seller_id`),
  ADD KEY `idx_status` (`step_status`),
  ADD KEY `idx_transactions_status_date` (`step_status`,`started_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  --
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_role` (`role`);

--
-- Indexes for table `wishlist`
--
ALTER TABLE `wishlist`
  --
  ADD UNIQUE KEY `unique_wishlist` (`user_id`,`property_id`),
  ADD KEY `property_id` (`property_id`),
  ADD KEY `idx_user` (`user_id`);

--

-- Restore primary keys
ALTER TABLE `admin_logs` ADD PRIMARY KEY (`id`);
ALTER TABLE `agreements` ADD PRIMARY KEY (`id`);
ALTER TABLE `area_scores` ADD PRIMARY KEY (`id`);
ALTER TABLE `bids` ADD PRIMARY KEY (`id`);
ALTER TABLE `investment_returns` ADD PRIMARY KEY (`id`);
ALTER TABLE `mood_tags` ADD PRIMARY KEY (`id`);
ALTER TABLE `negotiations` ADD PRIMARY KEY (`id`);
ALTER TABLE `notifications` ADD PRIMARY KEY (`id`);
ALTER TABLE `payments` ADD PRIMARY KEY (`id`);
ALTER TABLE `price_estimates` ADD PRIMARY KEY (`id`);
ALTER TABLE `properties` ADD PRIMARY KEY (`id`);
ALTER TABLE `property_images` ADD PRIMARY KEY (`id`);
ALTER TABLE `property_visits` ADD PRIMARY KEY (`id`);
ALTER TABLE `reviews` ADD PRIMARY KEY (`id`);
ALTER TABLE `scam_flags` ADD PRIMARY KEY (`id`);
ALTER TABLE `sessions` ADD PRIMARY KEY (`id`);
ALTER TABLE `societies` ADD PRIMARY KEY (`id`);
ALTER TABLE `transactions` ADD PRIMARY KEY (`id`);
ALTER TABLE `users` ADD PRIMARY KEY (`id`);
ALTER TABLE `wishlist` ADD PRIMARY KEY (`id`);

-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_logs`
ALTER TABLE `admin_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
;

--
-- AUTO_INCREMENT for table `area_scores`
--
ALTER TABLE `area_scores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `bids`
--
ALTER TABLE `bids`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `investment_returns`
--
ALTER TABLE `investment_returns`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `mood_tags`
--
ALTER TABLE `mood_tags`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `negotiations`
--
ALTER TABLE `negotiations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `price_estimates`
--
ALTER TABLE `price_estimates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `properties`
--
ALTER TABLE `properties`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `property_images`
--
ALTER TABLE `property_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `property_visits`
--
ALTER TABLE `property_visits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `scam_flags`
--
ALTER TABLE `scam_flags`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sessions`
--
ALTER TABLE `sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `societies`
--
ALTER TABLE `societies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `wishlist`
--
ALTER TABLE `wishlist`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD CONSTRAINT `admin_logs_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `agreements`
--
ALTER TABLE `agreements`
  ADD CONSTRAINT `agreements_ibfk_1` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `area_scores`
--
ALTER TABLE `area_scores`
  ADD CONSTRAINT `area_scores_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `bids`
--
ALTER TABLE `bids`
  ADD CONSTRAINT `bids_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`),
  ADD CONSTRAINT `bids_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `investment_returns`
--
ALTER TABLE `investment_returns`
  ADD CONSTRAINT `investment_returns_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `mood_tags`
--
ALTER TABLE `mood_tags`
  ADD CONSTRAINT `mood_tags_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `negotiations`
--
ALTER TABLE `negotiations`
  ADD CONSTRAINT `negotiations_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`),
  ADD CONSTRAINT `negotiations_ibfk_2` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `negotiations_ibfk_3` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `price_estimates`
--
ALTER TABLE `price_estimates`
  ADD CONSTRAINT `price_estimates_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `properties`
--
ALTER TABLE `properties`
  ADD CONSTRAINT `properties_ibfk_1` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `properties_ibfk_2` FOREIGN KEY (`society_id`) REFERENCES `societies` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `property_images`
--
ALTER TABLE `property_images`
  ADD CONSTRAINT `property_images_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `property_visits`
--
ALTER TABLE `property_visits`
  ADD CONSTRAINT `property_visits_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `property_visits_ibfk_2` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`


--
-- Constraints for table `scam_flags`
--
ALTER TABLE `scam_flags`
  ADD CONSTRAINT `scam_flags_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `scam_flags_ibfk_2` FOREIGN KEY (`flagged_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `scam_flags_ibfk_3` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `sessions`
--
ALTER TABLE `sessions`
  ADD CONSTRAINT `sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `societies`
--
ALTER TABLE `societies`
  ADD CONSTRAINT `societies_ibfk_1` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`),
  ADD CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `transactions_ibfk_3` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD CONSTRAINT `wishlist_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wishlist_ibfk_2` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
