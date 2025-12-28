-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 16, 2025 at 05:14 PM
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
-- Database: `laraere`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `email`, `full_name`, `created_at`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@laraere.com', 'System Administrator', '2025-12-15 08:02:44');

-- --------------------------------------------------------

--
-- Table structure for table `business_cards`
--

CREATE TABLE `business_cards` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `card_number` varchar(16) NOT NULL,
  `card_holder_name` varchar(255) NOT NULL,
  `expiry_date` date NOT NULL,
  `cvv` varchar(4) NOT NULL,
  `card_type` enum('crypto','standard') DEFAULT 'crypto',
  `status` enum('active','frozen','expired') DEFAULT 'active',
  `issued_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_used` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `business_cards`
--

INSERT INTO `business_cards` (`id`, `customer_id`, `card_number`, `card_holder_name`, `expiry_date`, `cvv`, `card_type`, `status`, `issued_date`, `last_used`) VALUES
(1, 1, '4532123456789012', 'JOHN DOE', '2027-12-31', '123', 'crypto', 'active', '2025-12-15 08:02:44', NULL),
(2, 2, '4532123456789034', 'JANE SMITH', '2027-12-31', '456', 'crypto', 'active', '2025-12-15 08:02:44', NULL),
(3, 3, '4532123456789056', 'MIKE JOHNSON', '2027-12-31', '789', 'crypto', 'active', '2025-12-15 08:02:44', NULL),
(4, 2, '4532382474535279', 'JANE SMITH', '2028-12-15', '517', 'crypto', 'active', '2025-12-15 13:19:33', NULL),
(5, 2, '4532691001815831', 'JANE SMITH', '2028-12-15', '125', 'standard', 'active', '2025-12-15 13:19:54', NULL),
(6, 7, '4532471758205240', 'TEST', '2028-12-16', '339', 'crypto', 'active', '2025-12-16 11:01:01', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `business_numbers`
--

CREATE TABLE `business_numbers` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `business_number` varchar(20) NOT NULL,
  `number_type` enum('account','reference','crypto') DEFAULT 'account',
  `status` enum('active','frozen','expired') DEFAULT 'active',
  `issued_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_used` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `business_numbers`
--

INSERT INTO `business_numbers` (`id`, `customer_id`, `business_number`, `number_type`, `status`, `issued_date`, `last_used`) VALUES
(1, 1, 'BN1001234567', 'account', 'active', '2025-12-15 08:02:44', '2025-12-15 13:11:57'),
(2, 2, 'BN1001234568', 'account', 'active', '2025-12-15 08:02:44', NULL),
(3, 3, 'BN1001234569', 'account', 'active', '2025-12-15 08:02:44', NULL),
(4, 2, 'BN1003587557', 'reference', 'active', '2025-12-15 13:20:10', '2025-12-15 14:39:07'),
(5, 1, 'BN1002843294', 'reference', 'active', '2025-12-15 14:36:56', NULL),
(6, 4, 'BN1007085026', 'account', 'active', '2025-12-15 16:40:00', NULL),
(7, 6, 'BN1008714818', 'account', 'active', '2025-12-15 16:41:08', NULL),
(8, 7, 'BN1007749142', 'account', 'active', '2025-12-16 11:00:13', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `image_url` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `parent_id`, `display_order`, `status`, `image_url`, `created_at`, `updated_at`) VALUES
(1, 'Women', 'women', 'Women\'s athletic apparel and accessories', NULL, 1, 'active', NULL, '2025-12-16 09:31:11', '2025-12-16 09:31:11'),
(2, 'Men', 'men', 'Men\'s athletic apparel and accessories', NULL, 2, 'active', NULL, '2025-12-16 09:31:11', '2025-12-16 09:31:11'),
(3, 'Accessories', 'accessories', 'Bags, mats, and workout essentials', NULL, 3, 'active', NULL, '2025-12-16 09:31:11', '2025-12-16 09:31:11'),
(4, 'Sweatshirts &amp; Hoodies', 'sweatshirts-amp-hoodies', 'Sweatshirts &amp; Hoodies', 1, 4, 'active', NULL, '2025-12-16 09:31:11', '2025-12-16 11:10:34'),
(5, 'Sports Bras', 'sports-bras', 'Sports Bras', 1, 2, 'active', NULL, '2025-12-16 09:31:11', '2025-12-16 11:12:33'),
(6, 'Shirts', 'shirts', 'Shirts', 2, 1, 'active', NULL, '2025-12-16 09:31:11', '2025-12-16 11:13:55'),
(7, 'Pants', 'pants', 'Pants', 2, 2, 'active', NULL, '2025-12-16 09:31:11', '2025-12-16 11:14:42'),
(8, 'Leggins', 'leggins', 'Leggins', 1, 8, 'active', NULL, '2025-12-16 09:31:11', '2025-12-16 09:51:10'),
(9, 'Bags', 'bags', '', 3, 1, 'active', NULL, '2025-12-16 11:15:39', '2025-12-16 11:15:39'),
(10, 'Hats', 'hats', 'Hats', 3, 2, 'active', NULL, '2025-12-16 11:16:50', '2025-12-16 11:16:50');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `business_number` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `zip_code` varchar(20) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `balance` decimal(10,2) DEFAULT 0.00,
  `available_balance` decimal(10,2) DEFAULT 0.00,
  `pending_holds` decimal(10,2) DEFAULT 0.00,
  `status` enum('active','suspended','frozen') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `full_name`, `email`, `password`, `phone`, `business_number`, `address`, `city`, `state`, `zip_code`, `country`, `balance`, `available_balance`, `pending_holds`, `status`, `created_at`, `updated_at`) VALUES
(1, 'John Doe', 'john@example.com', '$2y$10$hguGtFrtk0bJ7KV6umbmp.X.Icwen1mdCg4xLCtK3VdNQ3gvlA9L6', '+1234567890', 'BN1001234567', '123 Main St', 'New York', 'NY', '10001', 'USA', 4551.03, 4551.03, 0.00, 'active', '2025-12-15 08:02:44', '2025-12-16 15:15:05'),
(2, 'Jane Smith', 'jane@example.com', '$2y$10$hguGtFrtk0bJ7KV6umbmp.X.Icwen1mdCg4xLCtK3VdNQ3gvlA9L6', '+1234567891', 'BN1001234568', '456 Oak Ave', 'Los Angeles', 'CA', '90001', 'USA', 2810.05, 2810.05, 0.00, 'active', '2025-12-15 08:02:44', '2025-12-16 13:40:32'),
(3, 'Mike Johnson', 'mike@example.com', '$2y$10$hguGtFrtk0bJ7KV6umbmp.X.Icwen1mdCg4xLCtK3VdNQ3gvlA9L6', '+1234567892', 'BN1001234569', '789 Pine Rd', 'Chicago', 'IL', '60601', 'USA', 7500.00, 7500.00, 0.00, 'active', '2025-12-15 08:02:44', '2025-12-15 16:42:48'),
(4, 'Salini Angappan', 'sal@gmail.com', '$2y$10$hguGtFrtk0bJ7KV6umbmp.X.Icwen1mdCg4xLCtK3VdNQ3gvlA9L6', '09629270872', 'BN1007085026', '690, Sri Kumaran Avenue, Ponnampalayam, Erode, Tamilnadu - 638459', 'Erode', 'Tamil Nadu', '638459', 'USA', 0.00, 0.00, 0.00, 'active', '2025-12-15 16:40:00', '2025-12-15 16:42:44'),
(6, 'Sal', 'sal1@gmail.com', '$2y$10$hguGtFrtk0bJ7KV6umbmp.X.Icwen1mdCg4xLCtK3VdNQ3gvlA9L6', '09629270872', 'BN1008714818', '690, Sri Kumaran Avenue, Ponnampalayam, Erode, Tamilnadu - 638459', 'Erode', 'Tamil Nadu', '638459', 'USA', 1500.00, 1500.00, 0.00, 'active', '2025-12-15 16:41:08', '2025-12-15 16:41:08'),
(7, 'test', 'test@gmail.com', '$2y$10$15Ir.UKZzzR..NHivY1pL.pgF1H.t0WnWKm2bK15CPHWgPOPN/9gu', '9878787776', 'BN1007749142', '690, Sri Kumaran Avenue, Ponnampalayam, Erode, Tamilnadu - 638459', 'Erode', 'Tamil Nadu', '638459', 'USA', 200.00, 200.00, 0.00, 'active', '2025-12-16 11:00:12', '2025-12-16 11:00:12');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `order_number` varchar(50) NOT NULL,
  `customer_name` varchar(255) NOT NULL,
  `customer_email` varchar(255) NOT NULL,
  `customer_phone` varchar(50) DEFAULT NULL,
  `billing_address` text DEFAULT NULL,
  `payment_method` enum('business_card','business_number') NOT NULL,
  `payment_instrument` varchar(50) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `balance_before` decimal(10,2) DEFAULT NULL,
  `balance_after` decimal(10,2) DEFAULT NULL,
  `status` enum('pending','paid','declined','cancelled','refunded') DEFAULT 'pending',
  `payment_status` enum('pending','approved','declined') DEFAULT 'pending',
  `decline_reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `customer_id`, `order_number`, `customer_name`, `customer_email`, `customer_phone`, `billing_address`, `payment_method`, `payment_instrument`, `total_amount`, `balance_before`, `balance_after`, `status`, `payment_status`, `decline_reason`, `created_at`, `updated_at`) VALUES
(1, 1, 'ORD-91DCDB57', 'SALINI ANGAPPAN', 'saliniangappan11@gmail.com', '09985655310', '690, Sri Kumaran Avenue, Ponnampalayam, Erode, Tamilnadu - 638459, Erode, Tamil Nadu 638459, USA', 'business_number', 'BN1001234567', 199.99, 5000.00, 4800.01, 'paid', 'approved', NULL, '2025-12-15 13:11:57', '2025-12-15 13:11:57'),
(2, 2, 'ORD-D8BA68B4', 'Salini Angappan', 'saliniangappan11@gmail.com', '09629270872', '690, Sri Kumaran Avenue, Ponnampalayam, Erode, Tamilnadu - 638459, Erode, Tamil Nadu 638459, USA', 'business_number', 'BN1003587557', 114.98, 3000.00, 2885.02, 'paid', 'approved', NULL, '2025-12-15 14:39:07', '2025-12-15 14:39:07'),
(3, 1, 'ORD-20DDBBDA', 'John Doe', 'john@example.com', '+1234567890', '123 Main St, New York, NY 10001, USA', 'business_number', 'BN1001234567', 199.99, 4901.01, 4701.02, 'paid', 'approved', NULL, '2025-12-15 17:14:53', '2025-12-15 17:14:53'),
(4, 2, 'ORD-39A8E0ED', 'Jane Smith', 'jane@example.com', '+1234567891', '456 Oak Ave, Los Angeles, CA 90001, USA', 'business_number', 'BN1001234568', 49.98, 2885.02, 2835.04, 'paid', 'approved', NULL, '2025-12-15 17:21:30', '2025-12-15 17:21:30'),
(5, 2, 'ORD-1510184B', 'Jane Smith', 'jane@example.com', '+1234567891', '456 Oak Ave, Los Angeles, CA 90001, USA', 'business_number', 'BN1001234568', 24.99, 2835.04, 2810.05, 'paid', 'approved', NULL, '2025-12-16 13:40:33', '2025-12-16 13:40:33'),
(6, 1, 'ORD-77972B83', 'John Doe', 'john@example.com', '+1234567890', '123 Main St, New York, NY 10001, USA', 'business_number', 'BN1001234567', 149.99, 4701.02, 4551.03, 'paid', 'approved', NULL, '2025-12-16 15:15:05', '2025-12-16 15:15:05');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `selected_size` varchar(20) DEFAULT NULL,
  `selected_color` varchar(50) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `selected_size`, `selected_color`, `quantity`, `unit_price`, `total_price`) VALUES
(1, 1, 2, 'Wireless Headphones', NULL, NULL, 1, 199.99, 199.99),
(2, 2, 3, 'Organic Coffee Beans', NULL, NULL, 1, 24.99, 24.99),
(3, 2, 1, 'Premium Yoga Mat', NULL, NULL, 1, 89.99, 89.99),
(4, 3, 2, 'Wireless Headphones', NULL, NULL, 1, 199.99, 199.99),
(5, 4, 3, 'Organic Coffee Beans', NULL, NULL, 2, 24.99, 49.98),
(6, 5, 3, 'Organic Coffee Beans', NULL, NULL, 1, 24.99, 24.99),
(7, 6, 5, 'Fitness Tracker', NULL, NULL, 1, 149.99, 149.99);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `long_description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `compare_at_price` decimal(10,2) DEFAULT NULL,
  `stock_quantity` int(11) DEFAULT 0,
  `category_id` int(11) DEFAULT NULL,
  `subcategory_id` int(11) DEFAULT NULL,
  `primary_image` varchar(500) DEFAULT NULL,
  `image_gallery` text DEFAULT NULL,
  `available_sizes` text DEFAULT NULL,
  `available_colors` text DEFAULT NULL,
  `fit` varchar(50) DEFAULT NULL,
  `product_type` varchar(100) DEFAULT NULL,
  `features` text DEFAULT NULL,
  `fabric` varchar(255) DEFAULT NULL,
  `climate` varchar(50) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `status` enum('active','inactive','out_of_stock') DEFAULT 'active',
  `is_featured` tinyint(1) DEFAULT 0,
  `is_new_arrival` tinyint(1) DEFAULT 0,
  `shipping_time` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `slug`, `description`, `long_description`, `price`, `compare_at_price`, `stock_quantity`, `category_id`, `subcategory_id`, `primary_image`, `image_gallery`, `available_sizes`, `available_colors`, `fit`, `product_type`, `features`, `fabric`, `climate`, `category`, `image_url`, `status`, `is_featured`, `is_new_arrival`, `shipping_time`, `created_at`, `updated_at`) VALUES
(1, 'lululemon Align No Line High-Rise Pant 25', 'premium-yoga-mat-1', 'Eco-friendly yoga mat with excellent grip and cushioning', NULL, 89.99, NULL, 50, 1, 8, 'uploads/products/product_6941418c4b324_1765884300.webp', NULL, '[\"XS\", \"S\", \"M\", \"L\", \"XL\"]', '[{\"name\": \"Black\", \"hex\": \"#000000\"}]', 'True to Size', NULL, '[\"High Quality\", \"Durable\"]', NULL, NULL, 'Yoga', 'uploads/products/product_6941418c4b324_1765884300.webp', 'active', 0, 0, 10, '2025-12-15 08:02:44', '2025-12-16 15:47:35'),
(2, 'Wireless Headphones', 'wireless-headphones-2', 'High-quality wireless headphones with noise cancellation', NULL, 199.99, NULL, 30, 1, 5, 'uploads/products/product_6940198b0dc10_1765808523.webp', NULL, '[\"XS\", \"S\", \"M\", \"L\", \"XL\"]', '[{\"name\": \"Black\", \"hex\": \"#000000\"}]', 'True to Size', NULL, '[\"High Quality\", \"Durable\"]', NULL, NULL, 'Electronics', 'uploads/products/product_6940198b0dc10_1765808523.webp', 'active', 0, 0, 2, '2025-12-15 08:02:44', '2025-12-16 15:47:47'),
(3, 'Organic Coffee Beans', 'organic-coffee-beans-3', 'Premium organic coffee beans, medium roast', NULL, 24.99, NULL, 100, 2, 6, 'uploads/products/product_694019dce0071_1765808604.webp', NULL, '[\"XS\", \"S\", \"M\", \"L\", \"XL\"]', '[{\"name\": \"Black\", \"hex\": \"#000000\"}]', 'True to Size', NULL, '[\"High Quality\", \"Durable\"]', NULL, NULL, 'Food', 'uploads/products/product_694019dce0071_1765808604.webp', 'active', 0, 0, 3, '2025-12-15 08:02:44', '2025-12-16 15:48:04'),
(4, 'Designer Watch', 'designer-watch-4', 'Elegant minimalist watch with leather strap', NULL, 349.99, NULL, 20, 3, 9, 'uploads/products/product_69401a0780141_1765808647.jpg', NULL, '[\"XS\", \"S\", \"M\", \"L\", \"XL\"]', '[{\"name\": \"Black\", \"hex\": \"#000000\"}]', 'True to Size', NULL, '[\"High Quality\", \"Durable\"]', NULL, NULL, 'Accessories', 'uploads/products/product_69401a0780141_1765808647.jpg', 'active', 0, 0, 4, '2025-12-15 08:02:44', '2025-12-16 15:48:19'),
(5, 'Fitness Tracker', 'fitness-tracker-5', 'Smart fitness tracker with heart rate monitor', NULL, 149.99, NULL, 40, 2, 6, 'uploads/products/product_69401a24ab026_1765808676.webp', NULL, '[\"XS\", \"S\", \"M\", \"L\", \"XL\"]', '[{\"name\": \"Black\", \"hex\": \"#000000\"}]', 'True to Size', NULL, '[\"High Quality\", \"Durable\"]', NULL, NULL, 'Electronics', 'uploads/products/product_69401a24ab026_1765808676.webp', 'active', 0, 0, 4, '2025-12-15 08:02:44', '2025-12-16 15:48:35'),
(6, 'Leather Backpack', 'leather-backpack-6', 'Premium leather backpack for work and travel', NULL, 179.99, NULL, 25, 3, NULL, 'uploads/products/product_69401a9614f03_1765808790.webp', NULL, '[\"XS\", \"S\", \"M\", \"L\", \"XL\"]', '[{\"name\": \"Black\", \"hex\": \"#000000\"}]', 'True to Size', NULL, '[\"High Quality\", \"Durable\"]', NULL, NULL, 'Accessories', 'uploads/products/product_69401a9614f03_1765808790.webp', 'active', 0, 0, 0, '2025-12-15 08:02:44', '2025-12-16 09:31:13'),
(7, 'Aromatherapy Diffuser', 'aromatherapy-diffuser-7', 'Ultrasonic essential oil diffuser with LED lights', NULL, 39.99, NULL, 60, 6, NULL, 'uploads/products/product_69401ab62487e_1765808822.jpg', NULL, '[\"XS\", \"S\", \"M\", \"L\", \"XL\"]', '[{\"name\": \"Black\", \"hex\": \"#000000\"}]', 'True to Size', NULL, '[\"High Quality\", \"Durable\"]', NULL, NULL, 'Home', 'uploads/products/product_69401ab62487e_1765808822.jpg', 'active', 0, 0, 0, '2025-12-15 08:02:44', '2025-12-16 09:31:13'),
(8, 'Running Shoes', 'running-shoes-8', 'Lightweight running shoes with superior cushioning', NULL, 129.99, NULL, 35, 1, NULL, 'uploads/products/product_6940195413d5f_1765808468.jpg', NULL, '[\"XS\", \"S\", \"M\", \"L\", \"XL\"]', '[{\"name\": \"Black\", \"hex\": \"#000000\"}]', 'True to Size', NULL, '[\"High Quality\", \"Durable\"]', NULL, NULL, 'Sports', 'uploads/products/product_6940195413d5f_1765808468.jpg', 'active', 0, 0, 0, '2025-12-15 08:02:44', '2025-12-16 09:31:13');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `transaction_type` enum('debit','credit','hold','release') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `balance_before` decimal(10,2) NOT NULL,
  `balance_after` decimal(10,2) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `customer_id`, `order_id`, `transaction_type`, `amount`, `balance_before`, `balance_after`, `description`, `created_at`) VALUES
(1, 1, 1, 'debit', 199.99, 5000.00, 4800.01, 'Order payment: ORD-91DCDB57', '2025-12-15 13:11:57'),
(2, 1, NULL, 'credit', 100.00, 4800.01, 4900.01, '', '2025-12-15 13:17:04'),
(3, 1, NULL, 'credit', 1.00, 4900.01, 4901.01, '', '2025-12-15 14:37:18'),
(4, 2, 2, 'debit', 114.98, 3000.00, 2885.02, 'Order payment: ORD-D8BA68B4', '2025-12-15 14:39:07'),
(5, 1, 3, 'debit', 199.99, 4901.01, 4701.02, 'Order payment: ORD-20DDBBDA', '2025-12-15 17:14:53'),
(6, 2, 4, 'debit', 49.98, 2885.02, 2835.04, 'Order payment: ORD-39A8E0ED', '2025-12-15 17:21:30'),
(7, 2, 5, 'debit', 24.99, 2835.04, 2810.05, 'Order payment: ORD-1510184B', '2025-12-16 13:40:33'),
(8, 1, 6, 'debit', 149.99, 4701.02, 4551.03, 'Order payment: ORD-77972B83', '2025-12-16 15:15:05');

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

CREATE TABLE `wishlist` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wishlist`
--

INSERT INTO `wishlist` (`id`, `customer_id`, `product_id`, `created_at`) VALUES
(1, 6, 3, '2025-12-16 11:35:03'),
(2, 1, 5, '2025-12-16 15:14:44');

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
-- Indexes for table `business_cards`
--
ALTER TABLE `business_cards`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `card_number` (`card_number`),
  ADD KEY `idx_card_number` (`card_number`),
  ADD KEY `idx_customer` (`customer_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `business_numbers`
--
ALTER TABLE `business_numbers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `business_number` (`business_number`),
  ADD KEY `idx_business_number` (`business_number`),
  ADD KEY `idx_customer` (`customer_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_parent` (`parent_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_slug` (`slug`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `business_number` (`business_number`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_business_number` (`business_number`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `idx_order_number` (`order_number`),
  ADD KEY `idx_customer` (`customer_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order` (`order_id`),
  ADD KEY `idx_product` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_products_category` (`category_id`),
  ADD KEY `idx_products_subcategory` (`subcategory_id`),
  ADD KEY `idx_products_slug` (`slug`),
  ADD KEY `idx_products_featured` (`is_featured`),
  ADD KEY `idx_products_new` (`is_new_arrival`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_customer` (`customer_id`),
  ADD KEY `idx_order` (`order_id`),
  ADD KEY `idx_type` (`transaction_type`);

--
-- Indexes for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_wishlist` (`customer_id`,`product_id`),
  ADD KEY `idx_customer` (`customer_id`),
  ADD KEY `idx_product` (`product_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `business_cards`
--
ALTER TABLE `business_cards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `business_numbers`
--
ALTER TABLE `business_numbers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `wishlist`
--
ALTER TABLE `wishlist`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `business_cards`
--
ALTER TABLE `business_cards`
  ADD CONSTRAINT `business_cards_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `business_numbers`
--
ALTER TABLE `business_numbers`
  ADD CONSTRAINT `business_numbers_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `fk_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_products_subcategory` FOREIGN KEY (`subcategory_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- Constraints for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD CONSTRAINT `wishlist_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wishlist_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
