-- Import this file in phpMyAdmin (http://localhost/phpmyadmin > Import).
-- If you already imported an older version, run upgrade.sql instead.
CREATE DATABASE IF NOT EXISTS student_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE student_system;

CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_no VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    course VARCHAR(100) NOT NULL,
    year_level TINYINT NOT NULL,
    email VARCHAR(120) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Every login account. Student accounts point to their record through student_id.
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','student') NOT NULL DEFAULT 'student',
    student_id INT NULL UNIQUE,
    CONSTRAINT fk_users_student FOREIGN KEY (student_id)
        REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Admin login: admin / admin123  (change it after your first login)
INSERT IGNORE INTO users (username, password, role)
VALUES ('admin', '$2y$10$oCk002cgJ7TRdBE0i8ZobO16H.JmpE9LAGS3HhJQm4uVBCLWylW4G', 'admin');

INSERT IGNORE INTO students (student_no, full_name, course, year_level, email) VALUES
('2026-0001', 'Maria Santos', 'BS Information Technology', 2, 'maria@example.com'),
('2026-0002', 'Juan Dela Cruz', 'BS Accountancy', 3, 'juan@example.com'),
('2026-0003', 'Ana Reyes', 'BS Nursing', 1, 'ana@example.com');
