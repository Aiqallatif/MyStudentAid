CREATE DATABASE IF NOT EXISTS mystudentaid
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE mystudentaid;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(30) UNIQUE,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'admin') DEFAULT 'student',
    programme_of_study VARCHAR(150),
    year_of_study INT,
    household_income DECIMAL(10, 2),
    cgpa DECIMAL(3, 2),
    state VARCHAR(60),
    is_active TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS programmes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    provider VARCHAR(150) NOT NULL,
    category VARCHAR(50) NOT NULL,
    amount_text VARCHAR(60) NOT NULL,
    eligibility_text VARCHAR(255) NOT NULL,
    deadline DATE NULL,
    source_url VARCHAR(255) NULL,
    source_updated DATE NULL,
    is_active TINYINT DEFAULT 1
);

CREATE TABLE IF NOT EXISTS applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    programme_id INT NOT NULL,
    status ENUM('Pending', 'Approved', 'Rejected', 'Withdrawn') DEFAULT 'Pending',
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    evidence_file VARCHAR(255) NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (programme_id) REFERENCES programmes(id)
);

CREATE TABLE IF NOT EXISTS eligibility_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    programme_id INT NOT NULL,
    rule_type VARCHAR(30) NOT NULL,
    rule_value VARCHAR(100) NOT NULL,
    label VARCHAR(150) NOT NULL,
    FOREIGN KEY (programme_id) REFERENCES programmes(id)
);
