-- Create the database if it doesn't exist
CREATE DATABASE IF NOT EXISTS leave_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE leave_system;

-- =================================================================
-- CORE ACADEMIC STRUCTURE
-- =================================================================

-- Stores degree levels (e.g., Bachelor of Science, Master of Arts)
CREATE TABLE degrees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    abbreviation VARCHAR(20) NOT NULL,
    level ENUM('UG', 'PG') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Stores departments, which also function as "majors" or specializations
CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    abbreviation VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Links a degree and a department to create a specific, unique academic program
CREATE TABLE programs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    degree_id INT NOT NULL,
    department_id INT NOT NULL,
    FOREIGN KEY (degree_id) REFERENCES degrees(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE,
    UNIQUE KEY (degree_id, department_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =================================================================
-- USER AND ROLE STRUCTURE
-- =================================================================

-- Stores all user accounts for the system
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','teacher','student') NOT NULL,
    must_change_password TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE INDEX idx_role ON users(role);

-- Represents a specific class instance (e.g., 1st Year BSc in CS - Division A)
CREATE TABLE classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    degree_id INT NOT NULL,   -- <-- Changed to degree_id
    name VARCHAR(50) NOT NULL,
    teacher_id INT NULL DEFAULT NULL,
    -- ...
    FOREIGN KEY (degree_id) REFERENCES degrees(id) ON DELETE RESTRICT, -- <-- Now links to degrees
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uc_teacher_id (teacher_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Links a user with the 'teacher' role to a department
CREATE TABLE teachers (
    user_id INT PRIMARY KEY,
    department_id INT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Links a user with the 'student' role to a specific class
CREATE TABLE students (
    user_id INT PRIMARY KEY,
    class_id INT,
    parent_email VARCHAR(150),
    parent_phone VARCHAR(20),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =================================================================
-- APPLICATION LOGIC
-- =================================================================

-- Stores all leave requests submitted by students
CREATE TABLE leave_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    class_id INT,
    from_date DATE NOT NULL,
    to_date DATE NOT NULL,
    reason TEXT,
    status ENUM('pending','approved','rejected') DEFAULT 'pending',
    reviewed_by INT DEFAULT NULL,
    review_comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(user_id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE INDEX idx_status ON leave_requests(status);
CREATE INDEX idx_created_at ON leave_requests(created_at);


-- Insert a default admin user
-- The password for this hash is: password123
INSERT INTO users (name, email, password_hash, role, must_change_password) 
VALUES (
    'Admin', 
    'admin@example.com', 
    '$2y$10$inNqh6aT03mh59YjF1tQmuQM62kY9phnzWJdUNE7C0hk3uCOyz2XK', 
    'admin', 
    0
);

-- =================================================================
-- DEFAULT SEED DATA
-- =================================================================

-- 1. Insert Default Degrees
INSERT INTO degrees (id, name, abbreviation, level) VALUES
(1, 'Bachelor of Computer Applications', 'BCA', 'UG'),
(2, 'Bachelor of Science', 'BSc', 'UG'),
(3, 'Master of Computer Applications', 'MCA', 'PG'),
(4, 'Bachelor of Commerce', 'B.Com', 'UG');

-- 2. Insert Default Departments
INSERT INTO departments (id, name, abbreviation) VALUES
(1, 'Computer Science', 'CS'),
(2, 'Physics', 'PHY'),
(3, 'Mathematics', 'MATH'),
(4, 'English', 'ENG'),
(5, 'Commerce', 'COM');

-- 3. Insert Default Programs (Linking Degrees to Departments)
-- This links the degrees to the departments they are associated with.
INSERT INTO programs (degree_id, department_id) VALUES
-- Link BCA (ID 1) to Computer Science (ID 1)
(1, 1),
-- Link BCA (ID 1) to Mathematics (ID 3)
(1, 3),
-- Link BCA (ID 1) to English (ID 4)
(1, 4),

-- Link BSc (ID 2) to Physics (ID 2)
(2, 2),
-- Link BSc (ID 2) to Mathematics (ID 3)
(2, 3),

-- Link MCA (ID 3) to Computer Science (ID 1)
(3, 1),

-- Link B.Com (ID 4) to Commerce (ID 5)
(4, 5),
-- Link B.Com (ID 4) to English (ID 4)
(4, 4);

-- =================================================================
-- DEFAULT USERS AND CLASSES (v2)
-- =================================================================

-- 1. Create a default Teacher user (password: password123)
-- We create the teacher, but we will assign their department using the admin dashboard.
INSERT INTO users (id, name, email, password_hash, role, must_change_password) 
VALUES (
    2, 
    'Prof. Priya Sharma', 
    'priya@teacher.com', 
    '$2y$10$Tw6OWkUF8DunXbMb7ugayuYKhU53s3meNZ3lv9QidB0Jg0hjyKeVO', 
    'teacher', 
    1
);

-- 2. Link this user to the 'teachers' table (department can be NULL)
INSERT INTO teachers (user_id, department_id) VALUES (2, NULL);


-- 3. Create default classes for each Degree, with no teacher assigned
INSERT INTO classes (id, degree_id, name, teacher_id) 
VALUES 
    (1, 1, '1st Year - A', NULL), -- Class for BCA (Degree 1)
    (2, 2, '1st Year - A', NULL), -- Class for BSc (Degree 2)
    (3, 3, '1st Year - A', NULL), -- Class for MCA (Degree 3)
    (4, 4, '1st Year - A', NULL); -- Class for B.Com (Degree 4)