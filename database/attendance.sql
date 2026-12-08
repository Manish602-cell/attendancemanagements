-- Student Attendance Management System Database Schema
-- Database Name: student_attendance_management

CREATE DATABASE IF NOT EXISTS `student_attendance_management` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `student_attendance_management`;

-- 1. USERS TABLE (ADMINS ONLY)
DROP TABLE IF EXISTS `attendance`;
DROP TABLE IF EXISTS `subjects`;
DROP TABLE IF EXISTS `classes`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `teachers`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` VARCHAR(20) NOT NULL DEFAULT 'admin',
  `status` ENUM('active', 'inactive', 'blocked') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. TEACHERS TABLE (TEACHERS ONLY)
CREATE TABLE `teachers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `teacher_id` VARCHAR(30) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `photo` VARCHAR(255) DEFAULT 'default_avatar.png',
  `email` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `department` VARCHAR(100) NOT NULL,
  `qualification` VARCHAR(100) NOT NULL,
  `joining_date` DATE NOT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. CLASSES TABLE (CLASSES ONLY)
CREATE TABLE `classes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `class_name` VARCHAR(50) NOT NULL,
  `section` VARCHAR(20) NOT NULL,
  `academic_year` VARCHAR(20) NOT NULL,
  `teacher_id` INT NULL,
  `room_no` VARCHAR(20) NOT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. STUDENTS TABLE (STUDENTS ONLY)
CREATE TABLE `students` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `student_id` VARCHAR(30) NOT NULL UNIQUE,
  `roll_no` VARCHAR(30) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `photo` VARCHAR(255) DEFAULT 'default_avatar.png',
  `gender` ENUM('Male', 'Female', 'Other') NOT NULL,
  `dob` DATE NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `address` TEXT NOT NULL,
  `guardian_name` VARCHAR(100) NOT NULL,
  `guardian_phone` VARCHAR(20) NOT NULL,
  `class_id` INT NOT NULL,
  `section` VARCHAR(20) NOT NULL,
  `admission_date` DATE NOT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. SUBJECTS TABLE
CREATE TABLE `subjects` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `subject_code` VARCHAR(30) NOT NULL UNIQUE,
  `subject_name` VARCHAR(100) NOT NULL,
  `class_id` INT NOT NULL,
  `teacher_id` INT NULL,
  `description` TEXT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. ATTENDANCE TABLE
CREATE TABLE `attendance` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `class_id` INT NOT NULL,
  `subject_id` INT NOT NULL,
  `teacher_id` INT NULL,
  `attendance_date` DATE NOT NULL,
  `status` ENUM('Present', 'Absent', 'Late', 'Leave') NOT NULL DEFAULT 'Present',
  `remarks` VARCHAR(255) DEFAULT '',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_attendance` (`student_id`, `class_id`, `subject_id`, `attendance_date`),
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. NOTIFICATIONS TABLE
CREATE TABLE `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('info', 'success', 'warning', 'danger') DEFAULT 'info',
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. SETTINGS TABLE
CREATE TABLE `settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- SEED SAMPLE DATA
-- Password for all seed users is 'password123'
-- Hash generated via password_hash('password123', PASSWORD_DEFAULT)
-- =========================================================

-- SEED DATA: Only Admins in users table
INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `status`) VALUES
(1, 'admin', 'admin@college.edu', '$2y$10$45z2hRlhF.mK1/6kL5721uQpS46VzT6i2eDkFhR81j7N05y2GjO/S', 'admin', 'active');

-- SEED DATA: Only Teachers in teachers table with their own credentials
INSERT INTO `teachers` (`id`, `user_id`, `teacher_id`, `name`, `username`, `password`, `photo`, `email`, `phone`, `department`, `qualification`, `joining_date`, `status`) VALUES
(1, NULL, 'TCH-1001', 'Dr. Rajesh Sharma', 'dr_sharma', '$2y$10$45z2hRlhF.mK1/6kL5721uQpS46VzT6i2eDkFhR81j7N05y2GjO/S', 'teacher1.jpg', 'teacher@college.edu', '+91 98765 43210', 'Computer Science', 'Ph.D. in Computer Science', '2020-08-15', 'active'),
(2, NULL, 'TCH-1002', 'Prof. Sunita Verma', 'prof_verma', '$2y$10$45z2hRlhF.mK1/6kL5721uQpS46VzT6i2eDkFhR81j7N05y2GjO/S', 'teacher2.jpg', 'verma@college.edu', '+91 98765 43211', 'Information Technology', 'M.Tech in IT', '2021-01-10', 'active');

-- SEED DATA: Only Classes in classes table
INSERT INTO `classes` (`id`, `class_name`, `section`, `academic_year`, `teacher_id`, `room_no`, `status`) VALUES
(1, 'B.Tech CSE', 'A', '2025-2026', 1, 'Lab 301', 'active'),
(2, 'B.Tech CSE', 'B', '2025-2026', 2, 'Room 204', 'active'),
(3, 'B.Tech IT', 'A', '2025-2026', 2, 'Lab 102', 'active');

-- SEED DATA: Only Students in students table with their own credentials
INSERT INTO `students` (`id`, `user_id`, `student_id`, `roll_no`, `name`, `username`, `password`, `photo`, `gender`, `dob`, `email`, `phone`, `address`, `guardian_name`, `guardian_phone`, `class_id`, `section`, `admission_date`, `status`) VALUES
(1, NULL, 'STU-2025-01', '101', 'Aarav Kumar', 'aarav_kumar', '$2y$10$45z2hRlhF.mK1/6kL5721uQpS46VzT6i2eDkFhR81j7N05y2GjO/S', 'student1.jpg', 'Male', '2004-05-12', 'student@college.edu', '+91 98123 45678', '42 MG Road, Bengaluru', 'Suresh Kumar', '+91 98123 00001', 1, 'A', '2023-07-15', 'active'),
(2, NULL, 'STU-2025-02', '102', 'Ananya Singh', 'ananya_singh', '$2y$10$45z2hRlhF.mK1/6kL5721uQpS46VzT6i2eDkFhR81j7N05y2GjO/S', 'student2.jpg', 'Female', '2004-08-20', 'ananya@college.edu', '+91 98123 45679', '15 Park Street, Mumbai', 'Rajesh Singh', '+91 98123 00002', 1, 'A', '2023-07-15', 'active'),
(3, NULL, 'STU-2025-03', '103', 'Rohan Mehta', 'rohan_mehta', '$2y$10$45z2hRlhF.mK1/6kL5721uQpS46VzT6i2eDkFhR81j7N05y2GjO/S', 'student3.jpg', 'Male', '2003-11-04', 'rohan@college.edu', '+91 98123 45680', '88 Ring Road, Delhi', 'Vipul Mehta', '+91 98123 00003', 1, 'A', '2023-07-15', 'active'),
(4, NULL, 'STU-2025-04', '104', 'Priya Sharma', 'priya_sharma', '$2y$10$45z2hRlhF.mK1/6kL5721uQpS46VzT6i2eDkFhR81j7N05y2GjO/S', 'student4.jpg', 'Female', '2004-02-14', 'priya@college.edu', '+91 98123 45681', '7 FC Road, Pune', 'Mahesh Sharma', '+91 98123 00004', 1, 'A', '2023-07-15', 'active'),
(5, NULL, 'STU-2025-05', '105', 'Vivaan Gupta', 'vivaan_gupta', '$2y$10$45z2hRlhF.mK1/6kL5721uQpS46VzT6i2eDkFhR81j7N05y2GjO/S', 'student5.jpg', 'Male', '2004-09-30', 'vivaan@college.edu', '+91 98123 45682', '12 Jubilee Hills, Hyderabad', 'Amit Gupta', '+91 98123 00005', 2, 'B', '2023-07-15', 'active');

INSERT INTO `subjects` (`id`, `subject_code`, `subject_name`, `class_id`, `teacher_id`, `description`, `status`) VALUES
(1, 'CS-301', 'Database Management Systems', 1, 1, 'Relational Database Design, SQL, Transactions & Normalization', 'active'),
(2, 'CS-302', 'Web Technologies (PHP & MySQL)', 1, 1, 'Frontend HTML/CSS/JS with Backend PHP Development', 'active'),
(3, 'CS-303', 'Data Structures & Algorithms', 1, 2, 'Trees, Graphs, Sorting Algorithms & Complexity Analysis', 'active'),
(4, 'IT-201', 'Object Oriented Programming', 2, 2, 'Java / C++ OOP Principles, Inheritance & Polymorphism', 'active');

INSERT INTO `attendance` (`id`, `student_id`, `class_id`, `subject_id`, `teacher_id`, `attendance_date`, `status`, `remarks`) VALUES
(1, 1, 1, 1, 1, CURDATE() - INTERVAL 4 DAY, 'Present', 'On time'),
(2, 2, 1, 1, 1, CURDATE() - INTERVAL 4 DAY, 'Present', 'On time'),
(3, 3, 1, 1, 1, CURDATE() - INTERVAL 4 DAY, 'Absent', 'Medical leave'),
(4, 4, 1, 1, 1, CURDATE() - INTERVAL 4 DAY, 'Present', 'On time'),
(5, 1, 1, 1, 1, CURDATE() - INTERVAL 3 DAY, 'Present', 'On time'),
(6, 2, 1, 1, 1, CURDATE() - INTERVAL 3 DAY, 'Present', 'On time'),
(7, 3, 1, 1, 1, CURDATE() - INTERVAL 3 DAY, 'Late', '10 mins late'),
(8, 4, 1, 1, 1, CURDATE() - INTERVAL 3 DAY, 'Present', 'On time'),
(9, 1, 1, 1, 1, CURDATE() - INTERVAL 2 DAY, 'Present', 'On time'),
(10, 2, 1, 1, 1, CURDATE() - INTERVAL 2 DAY, 'Leave', 'Approved leave'),
(11, 3, 1, 1, 1, CURDATE() - INTERVAL 2 DAY, 'Present', 'On time'),
(12, 4, 1, 1, 1, CURDATE() - INTERVAL 2 DAY, 'Present', 'On time'),
(13, 1, 1, 1, 1, CURDATE() - INTERVAL 1 DAY, 'Present', 'On time'),
(14, 2, 1, 1, 1, CURDATE() - INTERVAL 1 DAY, 'Present', 'On time'),
(15, 3, 1, 1, 1, CURDATE() - INTERVAL 1 DAY, 'Present', 'On time'),
(16, 4, 1, 1, 1, CURDATE() - INTERVAL 1 DAY, 'Absent', 'Uninformed'),
(17, 1, 1, 1, 1, CURDATE(), 'Present', 'On time'),
(18, 2, 1, 1, 1, CURDATE(), 'Present', 'On time'),
(19, 3, 1, 1, 1, CURDATE(), 'Present', 'On time'),
(20, 4, 1, 1, 1, CURDATE(), 'Late', 'Traffic delay');

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `is_read`) VALUES
(1, 1, 'System Setup Completed', 'Student Attendance Management System database and initial seed data created successfully.', 'success', 0),
(2, 4, 'Attendance Alert', 'Your overall attendance for CS-301 DBMS is 100%. Excellent consistency!', 'info', 0),
(3, 7, 'Low Attendance Warning', 'Your attendance for CS-301 DBMS has dropped to 60%. Minimum required is 75%.', 'warning', 0);

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('institution_name', 'National Institute of Technology & Management'),
('academic_session', '2025-2026'),
('min_attendance_percentage', '75'),
('date_format', 'Y-m-d'),
('allow_teacher_edit_days', '7'),
('system_email', 'admin@college.edu'),
('contact_phone', '+91 11 2345 6789'),
('address', 'College Campus, Sector 4, Tech City, India');
