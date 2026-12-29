
-- Database: `library_management`
--

-- Table structure for table `books`
--
CREATE DATABASE IF NOT EXISTS library_management;
USE library_management;

CREATE TABLE `books` (
  `book_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `author` varchar(100) NOT NULL,
  `isbn` varchar(30) DEFAULT NULL,
  `category_id` int(11) NOT NULL,
  `published_year` year(4) DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `available_quantity` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `books`
--

INSERT INTO `books` (`book_id`, `title`, `author`, `isbn`, `category_id`, `published_year`, `quantity`, `available_quantity`, `created_at`) VALUES
(1, 'PHP and MySQL', 'Luke Welling', 'ISBN001', 1, '2020', 5, 5, '2026-12-22 07:39:43'),
(2, 'Computer Networks', 'Andrew Tanenbaum', 'ISBN002', 2, '2019', 3, 3, '2026-12-22 07:39:43'),
(3, 'Database System', 'Elmasri', 'ISBN003', 3, '2021', 4, 2, '2026-12-22 07:39:43'),
(4, 'HTML and CSS', 'Jon Duckett', 'ISBN004', 4, '2018', 6, 5, '2026-12-22 07:39:43'),
(5, 'Java Programming', 'Alex Herbal', 'ISBN005', 1, '2022', 5, 5, '2026-12-22 07:39:43'),
(7, 'React 19', 'Zaki mahir', 'ISBN100', 1, '2019', 5, 5, '2026-12-26 10:30:15'),
(9, 'Python Basics', 'Eric Matthes', 'ISBN900', 7, '2023', 4, 4, '2026-12-28 06:35:42');

-- --------------------------------------------------------

--
-- Table structure for table `borrowings`
--

CREATE TABLE `borrowings` (
  `borrowing_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `request_date` datetime DEFAULT current_timestamp(),
  `borrow_date` date DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `return_date` date DEFAULT NULL,
  `return_request_date` datetime DEFAULT NULL,
  `status` enum('pending','borrowed','rejected','return_requested','returned') NOT NULL DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `borrowings`
--

INSERT INTO `borrowings` (`borrowing_id`, `book_id`, `member_id`, `user_id`, `request_date`, `borrow_date`, `due_date`, `return_date`, `return_request_date`, `status`) VALUES
(1, 1, 1, 1, '2026-12-17 10:00:00', '2026-12-18', '2026-12-25', '2026-12-26', NULL, 'returned'),
(2, 2, 2, 1, '2026-12-09 09:00:00', '2026-12-10', '2026-12-17', '2026-12-16', NULL, 'returned'),
(3, 3, 1, 1, '2026-12-20 14:30:00', '2026-12-26', '2027-01-02', NULL, NULL, 'borrowed'),
(4, 4, 3, 1, '2026-12-14 08:00:00', '2026-12-15', '2026-12-22', NULL, '2026-12-20 16:00:00', 'return_requested'),
(5, 5, 2, 1, '2026-12-19 11:00:00', NULL, NULL, NULL, NULL, 'rejected'),
(6, 5, 5, NULL, '2026-12-25 19:13:28', NULL, NULL, NULL, NULL, 'pending'),
(7, 2, 5, NULL, '2026-12-26 13:42:48', NULL, NULL, NULL, NULL, 'pending'),
(8, 3, 5, 1, '2026-12-26 13:44:41', '2026-12-27', '2027-01-03', NULL, NULL, 'borrowed'),
(9, 2, 6, NULL, '2026-12-26 13:55:50', NULL, NULL, NULL, NULL, 'pending'),
(10, 9, 8, 1, '2026-12-28 09:41:17', '2026-12-28', '2027-01-09', '2026-12-28', NULL, 'returned'),
(11, 9, 7, 1, '2026-12-28 09:46:29', '2026-12-28', '2027-01-04', '2026-12-28', '2026-12-28 09:47:02', 'returned');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `description`) VALUES
(1, 'Programming', 'Programming and coding books'),
(2, 'Networking', 'Computer networking books'),
(3, 'Database', 'Database management books'),
(4, 'Web Development', 'Website development books'),
(7, 'AI and Data', 'Books about AI');

-- --------------------------------------------------------

--
-- Table structure for table `members`
--

CREATE TABLE `members` (
  `member_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `sex` enum('Male','Female') NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `join_date` date NOT NULL,
  `status` enum('active','not active') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `members`
--

INSERT INTO `members` (`member_id`, `full_name`, `sex`, `phone`, `email`, `address`, `join_date`, `status`) VALUES
(1, 'Ahmed Ali', 'Male', '0612345678', 'ahmed@example.com', 'Mogadishu', '2026-12-18', 'active'),
(2, 'Amina Hassan', 'Female', '0612345679', 'amina@example.com', 'Mogadishu', '2026-12-18', 'active'),
(3, 'Mohamed Omar', 'Male', '0612345680', 'mohamed@example.com', 'Mogadishu', '2026-12-18', 'active'),
(5, 'Ahmed Mohamed Farah', 'Female', '612345789', 'ahmed12@gmail.com', NULL, '2026-12-25', 'active'),
(6, 'C/maalik C/laahi Maxamuud', 'Female', '613456789', 'C/malik@gmail.com', 'Benadir', '2026-12-26', 'active'),
(7, 'Sahra Xasan Abdi', 'Female', '0619752651', 'sahra@gmail.com', NULL, '2026-12-28', 'active'),
(8, 'Faiza Abukar Mohamed', 'Female', '619876534', 'Faiza12@gmail.com', 'Waberi', '2026-12-27', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `sex` enum('Male','Female') NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT 'default.png',
  `user_type` enum('admin','user') NOT NULL DEFAULT 'user',
  `user_status` enum('active','not active') DEFAULT 'active',
  `member_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `first_name`, `last_name`, `sex`, `username`, `password`, `phone`, `email`, `profile_picture`, `user_type`, `user_status`, `member_id`, `created_at`) VALUES
(1, 'System', 'Admin', 'Male', 'admin', '$2y$12$vJx8TqIBt8S4/wzl1DbtIuY.SGQsXZZdrNudOc687iBFelPO26dHC', '0611111111', 'admin@example.com', 'default.png', 'admin', 'active', NULL, '2026-12-22 07:39:43'),
(2, 'Ahmed', 'Ali', 'Male', 'student', '$2y$12$hMJcqYviT2nLp5RWRp776ev784qQz0Uun5r.C3b4zYcM0s21iIquy', '0612345678', 'ahmed@example.com', 'default.png', 'user', 'active', 1, '2026-12-22 07:39:43'),
(3, 'Abdulahi', 'Yusuf', 'Male', 'Abdalla', '$2y$10$uqMp.tGYXOAl/aObI50RTuf8RF7QSrtZNHullP/SQTAlpRVT5Jav2', '613456789', 'Abdalla@gmail.com', 'default.png', 'user', 'active', NULL, '2026-12-23 15:52:47'),
(4, 'Ahmed', 'Mohamed Farah', 'Female', 'ahmett', '$2y$10$70JySe2oQCqomk/Uwhk8euRZAFDpIbRZaPVNqhAsUQiH75.c7ZxqG', '612345789', 'ahmed12@gmail.com', '954e0c4756bb4f4b2d822acf2f28a4d9.jpg', 'user', 'active', 5, '2026-12-25 16:11:50'),
(5, 'Hodan', 'Omar', 'Female', 'Hodan', '$2y$10$jCZnacqLnlMsnJy4R9Th0uGvrNgGLSoYYNTEb86A6vbklkNBhyOGu', '613276754', 'hoadn@gmail.com', 'default.png', 'user', 'active', 2, '2026-12-26 10:54:21'),
(6, 'Sahra', 'Xasan Abdi', 'Female', 'sahra', '$2y$10$nLpgTZdtaiTq1Sn5F2.w.OvBdZTrasIM9oew5MoQ4kIA1Y0xcecJS', '0619752651', 'sahra@gmail.com', '77dee9b9400db5cbf9c93407ffbdabeb.jpg', 'user', 'active', 7, '2026-12-28 06:31:27');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`book_id`),
  ADD UNIQUE KEY `isbn` (`isbn`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `borrowings`
--
ALTER TABLE `borrowings`
  ADD PRIMARY KEY (`borrowing_id`),
  ADD KEY `book_id` (`book_id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `members`
--
ALTER TABLE `members`
  ADD PRIMARY KEY (`member_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `member_id` (`member_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `books`
--
ALTER TABLE `books`
  MODIFY `book_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `borrowings`
--
ALTER TABLE `borrowings`
  MODIFY `borrowing_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `members`
--
ALTER TABLE `members`
  MODIFY `member_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `books`
--
ALTER TABLE `books`
  ADD CONSTRAINT `books_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON UPDATE CASCADE;

--
-- Constraints for table `borrowings`
--
ALTER TABLE `borrowings`
  ADD CONSTRAINT `borrowings_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `borrowings_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `borrowings_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

