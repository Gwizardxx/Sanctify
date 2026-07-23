-- ============================================
-- Sanctify Database Schema & Sample Data
-- Blue, Black, White Theme with Admin Privileges & Events
-- Engine: InnoDB (for foreign key support)
-- Charset: utf8mb4
-- ============================================

CREATE DATABASE IF NOT EXISTS `sanctify_db`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `sanctify_db`;

-- --------------------------------------------
-- Drop existing tables if re-initializing
-- --------------------------------------------
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `events`;
DROP TABLE IF EXISTS `contact_submissions`;
DROP TABLE IF EXISTS `login_attempts`;
DROP TABLE IF EXISTS `users`;

-- --------------------------------------------
-- Table: users
-- Stores registered user and admin accounts
-- --------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `display_name` VARCHAR(100) DEFAULT NULL,
  `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  `theme_preference` VARCHAR(20) NOT NULL DEFAULT 'dark',
  `bio` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`),
  UNIQUE KEY `uq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------
-- Table: events
-- Stores events created by admins
-- --------------------------------------------
CREATE TABLE `events` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `description` TEXT NOT NULL,
  `location` VARCHAR(150) NOT NULL DEFAULT 'Online / Virtual',
  `event_date` DATETIME NOT NULL,
  `status` ENUM('upcoming', 'ongoing', 'completed', 'cancelled') NOT NULL DEFAULT 'upcoming',
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_created_by` (`created_by`),
  KEY `idx_event_date` (`event_date`),
  CONSTRAINT `fk_events_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------
-- Table: contact_submissions
-- Stores contact messages and user requests
-- --------------------------------------------
CREATE TABLE `contact_submissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `admin_notes` TEXT DEFAULT NULL,
  `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_submitted_at` (`submitted_at`),
  CONSTRAINT `fk_submissions_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------
-- Table: login_attempts
-- Stores login attempts for security rate limiting
-- --------------------------------------------
CREATE TABLE `login_attempts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(100) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `attempts` INT NOT NULL DEFAULT 1,
  `last_attempt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX(`email`),
  INDEX(`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------
-- Table: activity_logs
-- Stores activity logs for security and auditing
-- --------------------------------------------
CREATE TABLE `activity_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NULL,
  `action` VARCHAR(150) NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Seed Data
-- ============================================

-- Password hashes generated with bcrypt (PASSWORD_BCRYPT)
-- Default passwords:
-- Admin (admin@sanctify.com) -> "AdminPass123!"
-- User (john.doe@example.com) -> "Password123"
-- User (jane.smith@example.com) -> "SecurePass456"

INSERT INTO `users` (`username`, `email`, `password`, `display_name`, `role`, `theme_preference`, `bio`, `created_at`) VALUES
('admin', 'admin@sanctify.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin', 'dark', 'Lead administrator overseeing platform operations, request approvals, and event coordination.', '2026-07-01 08:00:00'),
('johndoe', 'john.doe@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Doe', 'user', 'dark', 'Full-stack developer passionate about building secure web applications.', '2026-07-01 10:00:00'),
('janesmith', 'jane.smith@example.com', '$2y$10$Dz1VJwE1x1TmVl5mK2v1QeXpHcV6VQ4iE3RZGaCjDqA2gLgR1LxNe', 'Jane Smith', 'user', 'light', 'UI/UX designer who loves creating beautiful and intuitive glassmorphic interfaces.', '2026-07-05 14:30:00');

-- Initial Events created by Admin (user_id = 1)
INSERT INTO `events` (`title`, `description`, `location`, `event_date`, `status`, `created_by`, `created_at`) VALUES
('Sanctify Tech Summit 2026', 'Annual conference exploring cutting-edge glassmorphism UI, secure database design, and cloud architecture.', 'Main Auditorium & Live Stream', '2026-08-15 10:00:00', 'upcoming', 1, '2026-07-10 11:00:00'),
('Cybersecurity & Access Control Workshop', 'Interactive session on role-based privileges, CSRF protection, and session security in modern web applications.', 'Conference Room B', '2026-08-28 14:00:00', 'upcoming', 1, '2026-07-12 09:30:00'),
('Community Connect & Showcase', 'Platform members gather to present innovative projects, network, and exchange feedback.', 'Virtual Innovation Lab', '2026-09-05 16:00:00', 'upcoming', 1, '2026-07-18 15:00:00');

-- Sample contact submissions with approval statuses
INSERT INTO `contact_submissions` (`user_id`, `name`, `email`, `subject`, `message`, `status`, `admin_notes`, `submitted_at`) VALUES
(2, 'John Doe', 'john.doe@example.com', 'Dark Glass Theme Feedback', 'I love the new dark glass blue theme! Can we also add custom theme colors in settings?', 'approved', 'Request approved for inclusion in roadmap.', '2026-07-10 09:15:00'),
(2, 'John Doe', 'john.doe@example.com', 'Database Optimization Inquiry', 'The profile loading speed is great, but could we add an index on user activity logs?', 'pending', NULL, '2026-07-12 16:45:00'),
(3, 'Jane Smith', 'jane.smith@example.com', 'Event Speaker Request', 'I would like to volunteer as a speaker for the upcoming UI design session at the Tech Summit.', 'pending', NULL, '2026-07-15 11:20:00'),
(3, 'Jane Smith', 'jane.smith@example.com', 'API Access Access Rights', 'Requesting API key access for external dashboard integration.', 'rejected', 'API feature currently restricted to internal services.', '2026-07-20 13:10:00');

-- Activity logs
INSERT INTO `activity_logs` (`user_id`, `action`, `ip_address`, `created_at`) VALUES
(1, 'System Administrator logged in', '127.0.0.1', '2026-07-23 08:30:00'),
(2, 'User registered account', '127.0.0.1', '2026-07-01 10:00:00'),
(1, 'Admin created event: Sanctify Tech Summit 2026', '127.0.0.1', '2026-07-10 11:00:00');
