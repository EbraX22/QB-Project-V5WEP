CREATE DATABASE IF NOT EXISTS qb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE qb;

CREATE TABLE specializations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL
);

-- كل مادة تابعة لتخصص + سنة دراسية
CREATE TABLE subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  specialization_id INT NOT NULL,
  academic_year TINYINT NOT NULL,
  name VARCHAR(150) NOT NULL,
  FOREIGN KEY (specialization_id) REFERENCES specializations(id) ON DELETE CASCADE,
  INDEX idx_spec_year (specialization_id, academic_year)
);

CREATE TABLE questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject_id INT NOT NULL,
  academic_year TINYINT NOT NULL,
  type ENUM('mcq','tf') NOT NULL DEFAULT 'mcq',
  text TEXT NOT NULL,
  status ENUM('pending','approved') NOT NULL DEFAULT 'approved', -- AI-extracted questions without a known answer = 'pending'
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
  INDEX idx_filter (subject_id, academic_year, status)
);

CREATE TABLE choices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  question_id INT NOT NULL,
  text VARCHAR(500) NOT NULL,
  is_correct TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
);

-- ===== Specializations =====
INSERT INTO specializations (name) VALUES
  ('BIS'),
  ('Accounting'),
  ('CS'),
  ('Business Administration');

-- ===== Subjects =====
INSERT INTO subjects (specialization_id, academic_year, name) VALUES
  (1, 1, 'Principles of Management'),
  (1, 1, 'Principles of Economics (Micro & Macro)'),
  (1, 1, 'Principles of Financial Accounting'),
  (1, 1, 'Introduction to Computers and Information Technology'),
  (1, 1, 'Business Mathematics'),
  (1, 1, 'Communication Skills / Business English'),
  (1, 2, 'Principles of Marketing'),
  (1, 2, 'Cost and Managerial Accounting'),
  (1, 2, 'Programming Fundamentals'),
  (1, 2, 'Database Systems'),
  (1, 2, 'Management Information Systems (MIS)'),
  (1, 2, 'Applied Statistics'),
  (1, 3, 'Systems Analysis and Design (SAD)'),
  (1, 3, 'Advanced Database Management'),
  (1, 3, 'Computer Networks and Information Security'),
  (1, 3, 'Project Management'),
  (1, 3, 'Accounting Information Systems (AIS)'),
  (1, 4, 'Business Intelligence and Decision Support Systems (BI / DSS)'),
  (1, 4, 'E-Business and E-Commerce'),
  (1, 4, 'Enterprise Resource Planning (ERP)'),
  (1, 4, 'Information Systems Governance and Auditing'),
  (1, 4, 'Graduation Project'),
  (2, 1, 'Principles of Financial Accounting'),
  (2, 1, 'Principles of Economics'),
  (2, 1, 'Principles of Management'),
  (2, 1, 'Financial Mathematics'),
  (2, 1, 'Statistics'),
  (2, 1, 'Commercial Law / Business Language'),
  (2, 2, 'Intermediate Accounting'),
  (2, 2, 'Cost Accounting'),
  (2, 2, 'Managerial Accounting'),
  (2, 2, 'Corporate Finance and Financial Management'),
  (2, 2, 'Accounting Information Systems'),
  (2, 3, 'Partnership and Corporate Accounting'),
  (2, 3, 'Tax Accounting'),
  (2, 3, 'Auditing and Assurance'),
  (2, 3, 'Governmental and National Accounting'),
  (2, 3, 'Financial Statement Analysis'),
  (2, 4, 'International Accounting Standards (IFRS)'),
  (2, 4, 'Advanced Auditing'),
  (2, 4, 'Specialized Sector Accounting (Banks, Insurance, Petroleum)'),
  (2, 4, 'Corporate Governance'),
  (2, 4, 'Graduation Project / Research'),
  (3, 1, 'Programming Fundamentals'),
  (3, 1, 'Calculus / Discrete Mathematics'),
  (3, 1, 'Linear Algebra'),
  (3, 1, 'Digital Logic Design'),
  (3, 1, 'Introduction to Computer Science'),
  (3, 2, 'Object-Oriented Programming (OOP)'),
  (3, 2, 'Data Structures'),
  (3, 2, 'Design and Analysis of Algorithms'),
  (3, 2, 'Computer Organization and Architecture'),
  (3, 2, 'Database Systems'),
  (3, 3, 'Microprocessor and Assembly Language'),
  (3, 3, 'Numerical Computing'),
  (3, 3, 'Advanced Computer Network'),
  (3, 3, 'Artificial Intelligence'),
  (3, 3, 'Computer Graphics'),
  (3, 3, 'Web Programming'),
  (3, 3, 'Information Storage and Management'),
  (3, 3, 'Natural Language Processing'),
  (3, 4, 'Information / Cybersecurity'),
  (3, 4, 'Cloud / Distributed Computing'),
  (3, 4, 'Computer Graphics / Image Processing'),
  (3, 4, 'Advanced Electives'),
  (3, 4, 'Graduation Project'),
  (4, 1, 'Principles of Management'),
  (4, 1, 'Principles of Economics (Micro & Macro)'),
  (4, 1, 'Principles of Accounting'),
  (4, 1, 'Mathematics and Statistics'),
  (4, 1, 'Principles of Marketing / Organizational Behavior'),
  (4, 2, 'Organizational Behavior'),
  (4, 2, 'Marketing Management'),
  (4, 2, 'Financial Management'),
  (4, 2, 'Operations and Production Management'),
  (4, 2, 'Human Resource Management'),
  (4, 3, 'Project Management'),
  (4, 3, 'Operations Research / Decision Making'),
  (4, 3, 'Feasibility Study and Project Evaluation'),
  (4, 3, 'Quality Management'),
  (4, 3, 'Digital / International Marketing'),
  (4, 4, 'Strategic Management'),
  (4, 4, 'Entrepreneurship'),
  (4, 4, 'Business Ethics and Corporate Governance'),
  (4, 4, 'International Business'),
  (4, 4, 'Graduation Project / Practical Training');

-- ===== Sample questions (CS) - تقدر تمسحهم بعد ما تجرب =====
INSERT INTO questions (subject_id, academic_year, type, text) VALUES
  (50, 2, 'mcq', 'Which data structure uses the LIFO principle?'),
  (50, 2, 'tf',  'A queue follows the FIFO principle.'),
  (50, 2, 'mcq', 'What is the average time complexity of binary search?'),
  (56, 3, 'mcq', 'Which layer of the OSI model is responsible for routing?'),
  (56, 3, 'tf',  'UDP guarantees delivery of packets.');

INSERT INTO choices (question_id, text, is_correct) VALUES
  (1, 'Queue', 0), (1, 'Stack', 1), (1, 'Linked List', 0), (1, 'Tree', 0),
  (2, 'True', 1), (2, 'False', 0),
  (3, 'O(n)', 0), (3, 'O(log n)', 1), (3, 'O(n^2)', 0), (3, 'O(1)', 0),
  (4, 'Data Link', 0), (4, 'Transport', 0), (4, 'Network', 1), (4, 'Session', 0),
  (5, 'True', 0), (5, 'False', 1);
