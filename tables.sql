CREATE DATABASE IF NOT EXISTS omega_school_management;
USE omega_school_management;

-- Users table for authentication
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'teacher', 'student') NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Students table
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    student_id VARCHAR(20) UNIQUE NOT NULL,
    class_id INT,
    grade_level VARCHAR(20),
    parent_name VARCHAR(100),
    parent_phone VARCHAR(20),
    emergency_contact VARCHAR(20),
    date_of_birth DATE,
    admission_date DATE,
    status ENUM('active', 'inactive') DEFAULT 'active',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Teachers table
CREATE TABLE teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    teacher_id VARCHAR(20) UNIQUE NOT NULL,
    subject VARCHAR(100),
    qualification VARCHAR(200),
    experience_years INT,
    hire_date DATE,
    salary DECIMAL(10,2),
    status ENUM('active', 'inactive') DEFAULT 'active',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Classes table
CREATE TABLE classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(50) NOT NULL,
    grade_level VARCHAR(20),
    section VARCHAR(10),
    class_teacher_id INT,
    max_students INT DEFAULT 30,
    academic_year VARCHAR(20),
    status ENUM('active', 'inactive') DEFAULT 'active',
    FOREIGN KEY (class_teacher_id) REFERENCES teachers(id)
);

-- Subjects table
CREATE TABLE subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_name VARCHAR(100) NOT NULL,
    subject_code VARCHAR(20) UNIQUE,
    class_id INT,
    teacher_id INT,
    credits INT DEFAULT 1,
    description TEXT,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id)
);

-- Grades table
CREATE TABLE grades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    subject_id INT,
    exam_type VARCHAR(50),
    grade DECIMAL(5,2),
    max_marks DECIMAL(5,2) DEFAULT 100,
    exam_date DATE,
    academic_year VARCHAR(20),
    semester VARCHAR(20),
    remarks TEXT,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id)
);

-- Attendance table
CREATE TABLE attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    date DATE NOT NULL,
    status ENUM('present', 'absent', 'late') DEFAULT 'present',
    remarks TEXT,
    recorded_by INT,
    class_id INT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id),
    FOREIGN KEY (class_id) REFERENCES classes(id)
);



-- Announcements table
CREATE TABLE announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    type ENUM('general', 'academic', 'event', 'urgent') DEFAULT 'general',
    target_audience ENUM('all', 'students', 'teachers', 'parents') DEFAULT 'all',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at DATE,
    status ENUM('active', 'inactive') DEFAULT 'active',
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Assignments table
CREATE TABLE assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    subject_id INT,
    class_id INT,
    teacher_id INT,
    assigned_date DATE,
    due_date DATE,
    max_marks DECIMAL(5,2) DEFAULT 100,
    status ENUM('active', 'inactive') DEFAULT 'active',
    FOREIGN KEY (subject_id) REFERENCES subjects(id),
    FOREIGN KEY (class_id) REFERENCES classes(id),
    FOREIGN KEY (teacher_id) REFERENCES teachers(id)
);

-- Assignment submissions table
CREATE TABLE assignment_submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id INT,
    student_id INT,
    submission_text TEXT,
    file_path VARCHAR(255),
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    grade DECIMAL(5,2),
    feedback TEXT,
    status ENUM('submitted', 'graded', 'late') DEFAULT 'submitted',
    FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- Sample admin account (password: admin123)
INSERT INTO users (name, email, password, role, phone, address) VALUES
('Administrator', 'admin@omega.school', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '+251113712139', 'Addis Ababa, Ethiopia');

-- Sample classes
INSERT INTO classes (class_name, grade_level, section, academic_year) VALUES
('Grade 1', '1', 'A', '2024-2025'),
('Grade 2', '2', 'A', '2024-2025'),
('Grade 3', '3', 'A', '2024-2025'),
('Grade 4', '4', 'A', '2024-2025'),
('Grade 5', '5', 'A', '2024-2025'),
('Grade 6', '6', 'A', '2024-2025'),
('Grade 7', '7', 'A', '2024-2025'),
('Grade 8', '8', 'A', '2024-2025'),
('Grade 9', '9', 'A', '2024-2025'),
('Grade 10', '10', 'A', '2024-2025');

-- Sample subjects
INSERT INTO subjects (subject_name, subject_code, class_id) VALUES
('Mathematics', 'MATH-1A', 1),
('English', 'ENG-1A', 1),
('Science', 'SCI-1A', 1),
('Mathematics', 'MATH-2A', 2),
('English', 'ENG-2A', 2),
('Science', 'SCI-2A', 2),
('Mathematics', 'MATH-3A', 3),
('English', 'ENG-3A', 3),
('Science', 'SCI-3A', 3);

-- Sample announcement
INSERT INTO announcements (title, content, type, created_by) VALUES
('Welcome to Omega School', 'Welcome to the new academic year! We are excited to have you as part of our school community.', 'general', 1);