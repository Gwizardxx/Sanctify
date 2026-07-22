-- ============================================
-- Sanctify Database Schema & Sample Data
-- ============================================
-- Database: sanctify_db
-- Engine: InnoDB (for foreign key support)
-- Charset: utf8mb4
-- ============================================

CREATE DATABASE IF NOT EXISTS `sanctify_db`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `sanctify_db`;

-- --------------------------------------------
-- Table: users
-- Stores registered user accounts
-- --------------------------------------------
DROP TABLE IF EXISTS `contact_submissions`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `display_name` VARCHAR(100) DEFAULT NULL,
  `bio` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`),
  UNIQUE KEY `uq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------
-- Table: contact_submissions
-- Stores messages submitted via Contact Us form
-- --------------------------------------------
CREATE TABLE `contact_submissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `message` TEXT NOT NULL,
  `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_submitted_at` (`submitted_at`),
  CONSTRAINT `fk_submissions_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------
-- Table: login_attempts
-- Stores login attempts for security purposes
-- --------------------------------------------
CREATE TABLE login_attempts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempts INT NOT NULL DEFAULT 1,
    last_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX(email),
    INDEX(ip_address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------
-- Table: activity_logs
-- Stores user activity logs for security purposes
-- --------------------------------------------
CREATE TABLE activity_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Sample Data
-- ============================================

-- Sample users (passwords are bcrypt hashes)
-- User 1: password = "Password123"
-- User 2: password = "SecurePass456"
INSERT INTO `users` (`username`, `email`, `password`, `display_name`, `bio`, `created_at`) VALUES
('johndoe', 'john.doe@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Doe', 'Full-stack developer passionate about building secure web applications.', '2026-07-01 10:00:00'),
('janesmith', 'jane.smith@example.com', '$2y$10$Dz1VJwE1x1TmVl5mK2v1QeXpHcV6VQ4iE3RZGaCjDqA2gLgR1LxNe', 'Jane Smith', 'UI/UX designer who loves creating beautiful and intuitive interfaces.', '2026-07-05 14:30:00');

-- Sample contact submissions
INSERT INTO `contact_submissions` (`user_id`, `name`, `email`, `subject`, `message`, `submitted_at`) VALUES
(1, 'John Doe', 'john.doe@example.com', 'Feature Request', 'I would love to see a dark mode toggle added to the dashboard. It would greatly improve the user experience during nighttime usage.', '2026-07-10 09:15:00'),
(1, 'John Doe', 'john.doe@example.com', 'Bug Report', 'The profile page takes a long time to load when the bio field contains special characters. Please investigate.', '2026-07-12 16:45:00'),
(2, 'Jane Smith', 'jane.smith@example.com', 'General Inquiry', 'Hi team, I was wondering if there is an API available for integrating the contact system with external CRM tools. Thanks!', '2026-07-15 11:20:00');
