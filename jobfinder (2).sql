-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 05, 2025 at 07:49 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `jobfinder`
--

-- --------------------------------------------------------

--
-- Table structure for table `applications`
--

CREATE TABLE `applications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `job_id` int(11) NOT NULL,
  `experience_qualification` text NOT NULL,
  `selected_skills` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`selected_skills`)),
  `selected_experience_level` varchar(50) DEFAULT NULL,
  `date_applied` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','reviewed','accepted','rejected','withdrawn','archived') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `applications`
--

INSERT INTO `applications` (`id`, `user_id`, `job_id`, `experience_qualification`, `selected_skills`, `selected_experience_level`, `date_applied`, `status`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 'I have 4 years of experience in web development using PHP, JavaScript, and MySQL. I\'ve worked on several e-commerce projects and have strong problem-solving skills.', '[\"PHP\", \"JavaScript\", \"MySQL\", \"HTML/CSS\"]', '3-5 years', '2025-10-05 17:48:07', 'pending', '2025-10-05 17:48:07', '2025-10-05 17:48:07'),
(2, 2, 2, 'I have 3 years of experience in digital marketing with a focus on social media campaigns and content creation. I have a proven track record of increasing brand engagement.', '[\"Digital Marketing\", \"Content Strategy\", \"Social Media\"]', '3-5 years', '2025-10-05 17:48:07', '', '2025-10-05 17:48:07', '2025-10-05 17:48:07');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` int(11) NOT NULL,
  `employer_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `location` varchar(100) NOT NULL,
  `salary` varchar(50) NOT NULL,
  `requirements` text NOT NULL,
  `skills` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`skills`)),
  `experience_levels` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`experience_levels`)),
  `date_posted` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `jobs`
--

INSERT INTO `jobs` (`id`, `employer_id`, `title`, `description`, `location`, `salary`, `requirements`, `skills`, `experience_levels`, `date_posted`, `created_at`, `updated_at`) VALUES
(1, 1, 'Software Developer', 'We are looking for a skilled software developer to join our team. You will be responsible for developing web applications using modern technologies.', 'New York, NY', '$80,000 - $120,000', 'Bachelor\'s degree in Computer Science, 3+ years experience', '[\"PHP\", \"JavaScript\", \"MySQL\", \"HTML/CSS\", \"Git\", \"Agile Development\"]', '[\"1-2 years\", \"3-5 years\", \"5-10 years\", \"10+ years\"]', '2025-10-05 17:48:07', '2025-10-05 17:48:07', '2025-10-05 17:48:07'),
(2, 1, 'Marketing Manager', 'Join our marketing team to develop and execute marketing strategies. You will work closely with the sales team to drive business growth.', 'Los Angeles, CA', '$70,000 - $90,000', 'Bachelor\'s degree in Marketing or related field, 5+ years experience', '[\"Digital Marketing\", \"SEO/SEM\", \"Content Strategy\", \"Analytics\", \"Social Media\", \"Project Management\"]', '[\"3-5 years\", \"5-10 years\", \"10+ years\"]', '2025-10-05 17:48:07', '2025-10-05 17:48:07', '2025-10-05 17:48:07'),
(3, 1, 'Data Analyst', 'We need a data analyst to help us make data-driven decisions. You will analyze business data and create reports for management.', 'Chicago, IL', '$60,000 - $80,000', 'Bachelor\'s degree in Statistics or related field, 2+ years experience', '[\"Excel\", \"SQL\", \"Python\", \"Tableau\", \"Statistics\", \"Data Visualization\"]', '[\"1-2 years\", \"3-5 years\", \"5-10 years\"]', '2025-10-05 17:48:07', '2025-10-05 17:48:07', '2025-10-05 17:48:07');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('employer','applicant') NOT NULL DEFAULT 'applicant',
  `company_name` varchar(200) DEFAULT NULL,
  `company_website` varchar(255) DEFAULT NULL,
  `company_description` text DEFAULT NULL,
  `industry` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `company_name`, `company_website`, `company_description`, `industry`, `phone`, `created_at`, `updated_at`) VALUES
(1, 'Administrator', 'employer@jobfinder.com', '202cb962ac59075b964b07152d234b70', 'employer', 'TechCorp Solutions', 'https://techcorp.com', NULL, 'Technology', '+1-555-0123', '2025-10-05 17:48:07', '2025-10-05 17:48:07'),
(2, 'John Applicant', 'applicant@jobfinder.com', '202cb962ac59075b964b07152d234b70', 'applicant', NULL, NULL, NULL, NULL, NULL, '2025-10-05 17:48:07', '2025-10-05 17:48:07');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_application` (`user_id`,`job_id`),
  ADD KEY `job_id` (`job_id`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employer_id` (`employer_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `applications`
--
ALTER TABLE `applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `jobs`
--
ALTER TABLE `jobs`
  ADD CONSTRAINT `jobs_ibfk_1` FOREIGN KEY (`employer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
