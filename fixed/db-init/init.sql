-- MyEduConnect lab database schema + seed data
USE myeduconnect;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(100) UNIQUE NOT NULL,
  username VARCHAR(50) UNIQUE NOT NULL,
  password VARCHAR(64) NOT NULL,            -- MD5 hash: intentional crypto weakness (CWE-916)
  role ENUM('student','teacher','parent','admin') DEFAULT 'student',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE courses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL,
  teacher_id INT
);

CREATE TABLE enrolments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  course_id INT,
  status VARCHAR(20) DEFAULT 'active',
  enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT,
  user_id INT,
  comment TEXT,                              -- stored without sanitization: stored XSS lives here (CWE-79)
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  course_id INT,
  amount DECIMAL(10,2),
  card_last4 VARCHAR(4),
  status VARCHAR(20),
  paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Demo accounts. Password for ALL seeded accounts: Password123
INSERT INTO users (name, email, username, password, role) VALUES
('System Admin', 'admin@myeduconnect.com.my', 'admin', MD5('Password123'), 'admin'),
('Teacher Tan Wei Ming', 'tan@myeduconnect.com.my', 'tan_teacher', MD5('Password123'), 'teacher'),
('Student Aiman Yusof', 'aiman@myeduconnect.com.my', 'aiman', MD5('Password123'), 'student'),
('Student Mei Ling Lim', 'meiling@myeduconnect.com.my', 'meiling', MD5('Password123'), 'student'),
('Parent Razak Ismail', 'razak@myeduconnect.com.my', 'razak_parent', MD5('Password123'), 'parent');

INSERT INTO courses (title, description, price, teacher_id) VALUES
('SPM Add Maths Crash Course', 'Intensive revision programme covering the full SPM Additional Mathematics syllabus with past-year questions.', 199.00, 2),
('Form 5 Biology Mastery', 'Complete biology syllabus coverage with topical past-year questions and lab simulations.', 149.00, 2),
('UEC Chemistry Foundations', 'Foundational chemistry concepts and exam techniques for UEC students.', 179.00, 2);

INSERT INTO reviews (course_id, user_id, comment) VALUES
(1, 3, 'Really helped me understand differentiation, thank you!'),
(2, 4, 'Clear explanations, would recommend to my friends.');
