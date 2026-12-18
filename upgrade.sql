-- Run this ONCE in phpMyAdmin if you already imported the older setup.sql.
-- Click the student_system database, then SQL, paste this, then Go.
USE student_system;

ALTER TABLE students ENGINE=InnoDB;
ALTER TABLE users ENGINE=InnoDB;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS role ENUM('admin','student') NOT NULL DEFAULT 'student' AFTER password,
    ADD COLUMN IF NOT EXISTS student_id INT NULL UNIQUE AFTER role;

ALTER TABLE users DROP FOREIGN KEY IF EXISTS fk_users_student;
ALTER TABLE users
    ADD CONSTRAINT fk_users_student FOREIGN KEY (student_id)
        REFERENCES students(id) ON DELETE CASCADE;

-- The existing admin account keeps full access.
UPDATE users SET role = 'admin' WHERE username = 'admin';
