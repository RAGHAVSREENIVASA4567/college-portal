-- Integrated College Management Portal : database schema
CREATE DATABASE IF NOT EXISTS college_portal CHARACTER SET utf8mb4;
USE college_portal;

CREATE TABLE IF NOT EXISTS Courses (
  course_id INT AUTO_INCREMENT PRIMARY KEY,
  course_name VARCHAR(100) NOT NULL UNIQUE,
  total_fee DECIMAL(10,2) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Students (
  student_id INT AUTO_INCREMENT PRIMARY KEY,
  register_no VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  course_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (course_id) REFERENCES Courses(course_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Admissions (
  admission_id INT AUTO_INCREMENT PRIMARY KEY,
  reference_no VARCHAR(20) NOT NULL UNIQUE,
  student_id INT NOT NULL,
  qualifying_exam VARCHAR(100) NOT NULL,
  percentage DECIMAL(5,2) NOT NULL,
  study_mode ENUM('Full-time','Part-time','Online') NOT NULL,
  status ENUM('Pending','Approved','Rejected') DEFAULT 'Pending',
  applied_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES Students(student_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS StudentProfiles (
  profile_id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL UNIQUE,
  dob DATE NOT NULL,
  gender ENUM('Male','Female','Other') NOT NULL,
  mobile CHAR(10) NOT NULL,
  address VARCHAR(255) NOT NULL,
  FOREIGN KEY (student_id) REFERENCES Students(student_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS FeePayments (
  payment_id INT AUTO_INCREMENT PRIMARY KEY,
  receipt_no VARCHAR(20) NOT NULL UNIQUE,
  student_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  method ENUM('UPI','Credit Card','Debit Card','Net Banking') NOT NULL,
  paid_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES Students(student_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS LeaveApplications (
  leave_id INT AUTO_INCREMENT PRIMARY KEY,
  reference_no VARCHAR(20) NOT NULL UNIQUE,
  student_id INT NOT NULL,
  leave_type ENUM('Sick','Casual','Emergency','Academic') NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  reason VARCHAR(500) NOT NULL,
  status ENUM('Pending','Approved','Rejected') DEFAULT 'Pending',
  applied_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES Students(student_id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO Courses (course_name,total_fee) VALUES
 ('B.E. Computer Science & Engineering',150000),('B.E. Electronics & Communication',140000),
 ('B.E. Mechanical Engineering',130000),('MBA',180000),('BCA',90000);

-- Demo student so the portal can be explored immediately
INSERT IGNORE INTO Students (student_id,register_no,name,email,course_id) VALUES (1,'JIT2026001','Demo Student','demo@jit.edu',1);
INSERT IGNORE INTO StudentProfiles (student_id,dob,gender,mobile,address) VALUES (1,'2005-05-15','Male','9876543210','Bengaluru, Karnataka');
INSERT IGNORE INTO Admissions (reference_no,student_id,qualifying_exam,percentage,study_mode,status) VALUES ('APP2026-0001',1,'PUC / 12th',88.50,'Full-time','Approved');
