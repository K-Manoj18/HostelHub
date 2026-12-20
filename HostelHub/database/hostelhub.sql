-- HostelHub: College Hostel and Student Services Management System
-- Database Schema for MySQL (hostelhub_db)

CREATE DATABASE IF NOT EXISTS `hostelhub_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `hostelhub_db`;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('student', 'warden', 'admin') NOT NULL DEFAULT 'student',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Admissions Table
CREATE TABLE IF NOT EXISTS `admissions` (
  `admission_id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `application_no` VARCHAR(30) NOT NULL,
  `dob` DATE NOT NULL,
  `gender` VARCHAR(20) NOT NULL,
  `mobile` VARCHAR(15) NOT NULL,
  `address` TEXT NOT NULL,
  `qualifying_exam` VARCHAR(100) NOT NULL,
  `percentage_cgpa` DECIMAL(5,2) NOT NULL,
  `course` VARCHAR(100) NOT NULL,
  `study_mode` VARCHAR(30) NOT NULL,
  `total_course_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`admission_id`),
  UNIQUE KEY `uq_admissions_app_no` (`application_no`),
  KEY `idx_admissions_user` (`user_id`),
  CONSTRAINT `fk_admissions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. StudentProfiles Table
CREATE TABLE IF NOT EXISTS `student_profiles` (
  `profile_id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `register_no` VARCHAR(30) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `mobile` VARCHAR(15) DEFAULT '',
  `address` TEXT NULL,
  `course` VARCHAR(100) DEFAULT '',
  `academic_details` TEXT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`profile_id`),
  UNIQUE KEY `uq_profiles_user` (`user_id`),
  UNIQUE KEY `uq_profiles_reg_no` (`register_no`),
  CONSTRAINT `fk_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. HostelRooms Table
CREATE TABLE IF NOT EXISTS `hostel_rooms` (
  `room_id` INT NOT NULL AUTO_INCREMENT,
  `room_number` VARCHAR(20) NOT NULL,
  `block_name` VARCHAR(50) NOT NULL,
  `room_type` VARCHAR(30) NOT NULL,
  `capacity` INT NOT NULL,
  `occupied_beds` INT NOT NULL DEFAULT 0,
  `hostel_fee` DECIMAL(10,2) NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'Available',
  PRIMARY KEY (`room_id`),
  UNIQUE KEY `uq_rooms_number` (`room_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. HostelApplications Table
CREATE TABLE IF NOT EXISTS `hostel_applications` (
  `hostel_app_id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `application_no` VARCHAR(30) NOT NULL,
  `preferred_room_type` VARCHAR(30) NOT NULL,
  `room_id` INT NULL DEFAULT NULL,
  `application_date` DATE NOT NULL,
  `status` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
  `hostel_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`hostel_app_id`),
  UNIQUE KEY `uq_hostel_apps_no` (`application_no`),
  KEY `idx_hostel_apps_user` (`user_id`),
  KEY `idx_hostel_apps_room` (`room_id`),
  CONSTRAINT `fk_hostel_apps_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_hostel_apps_room` FOREIGN KEY (`room_id`) REFERENCES `hostel_rooms` (`room_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. FeePayments Table
CREATE TABLE IF NOT EXISTS `fee_payments` (
  `payment_id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `receipt_no` VARCHAR(30) NOT NULL,
  `fee_type` VARCHAR(30) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_method` VARCHAR(30) NOT NULL,
  `payment_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('Success', 'Failed') NOT NULL DEFAULT 'Success',
  PRIMARY KEY (`payment_id`),
  UNIQUE KEY `uq_payments_receipt` (`receipt_no`),
  KEY `idx_payments_user` (`user_id`),
  CONSTRAINT `fk_payments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. LeaveApplications Table
CREATE TABLE IF NOT EXISTS `leave_applications` (
  `leave_id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `leave_ref_no` VARCHAR(30) NOT NULL,
  `register_no` VARCHAR(30) NOT NULL,
  `leave_type` VARCHAR(50) NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `reason` TEXT NOT NULL,
  `status` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`leave_id`),
  UNIQUE KEY `uq_leave_ref` (`leave_ref_no`),
  KEY `idx_leave_user` (`user_id`),
  CONSTRAINT `fk_leave_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. RoomRequests Table
CREATE TABLE IF NOT EXISTS `room_requests` (
  `request_id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `current_room_id` INT NOT NULL,
  `requested_room_id` INT NULL DEFAULT NULL,
  `request_ref_no` VARCHAR(30) NOT NULL,
  `reason` TEXT NOT NULL,
  `status` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`request_id`),
  UNIQUE KEY `uq_room_req_ref` (`request_ref_no`),
  KEY `idx_room_req_user` (`user_id`),
  KEY `idx_room_req_curr` (`current_room_id`),
  KEY `idx_room_req_target` (`requested_room_id`),
  CONSTRAINT `fk_room_req_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_room_req_curr` FOREIGN KEY (`current_room_id`) REFERENCES `hostel_rooms` (`room_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_room_req_target` FOREIGN KEY (`requested_room_id`) REFERENCES `hostel_rooms` (`room_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample Hostel Rooms Seed Data
INSERT IGNORE INTO `hostel_rooms` (`room_number`, `block_name`, `room_type`, `capacity`, `occupied_beds`, `hostel_fee`, `status`) VALUES
('A-101', 'Block A (North Wing)', 'Single', 1, 0, 45000.00, 'Available'),
('A-102', 'Block A (North Wing)', 'Single', 1, 0, 45000.00, 'Available'),
('A-201', 'Block A (North Wing)', 'Double', 2, 0, 32000.00, 'Available'),
('A-202', 'Block A (North Wing)', 'Double', 2, 0, 32000.00, 'Available'),
('B-101', 'Block B (Central Wing)', 'Double', 2, 0, 32000.00, 'Available'),
('B-102', 'Block B (Central Wing)', 'Double', 2, 0, 32000.00, 'Available'),
('B-201', 'Block B (Central Wing)', 'Shared', 4, 0, 22000.00, 'Available'),
('B-202', 'Block B (Central Wing)', 'Shared', 4, 0, 22000.00, 'Available'),
('C-101', 'Block C (Scholars Wing)', 'Single', 1, 0, 48000.00, 'Available'),
('C-102', 'Block C (Scholars Wing)', 'Shared', 3, 0, 25000.00, 'Available'),
('C-103', 'Block C (Scholars Wing)', 'Double', 2, 0, 34000.00, 'Maintenance');
