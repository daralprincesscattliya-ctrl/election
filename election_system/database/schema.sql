-- School Election System Database Schema
-- Run this file to initialize the database

CREATE DATABASE IF NOT EXISTS election_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE election_system;

-- Users table (students, admins, officers)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','voter','officer') DEFAULT 'voter',
    grade_level VARCHAR(20),
    section VARCHAR(20),
    photo VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    has_voted TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_student_id (student_id),
    INDEX idx_role (role)
);

-- Positions table
CREATE TABLE positions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    max_votes INT DEFAULT 1,
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1
);

-- Partylists table
CREATE TABLE partylists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    acronym VARCHAR(20),
    color VARCHAR(7) DEFAULT '#FFB400',
    logo VARCHAR(255),
    description TEXT,
    is_active TINYINT(1) DEFAULT 1
);

-- Candidates table
CREATE TABLE candidates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    position_id INT NOT NULL,
    partylist_id INT,
    full_name VARCHAR(100) NOT NULL,
    photo VARCHAR(255),
    platform TEXT,
    grade_level VARCHAR(20),
    section VARCHAR(20),
    vote_count INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE CASCADE,
    FOREIGN KEY (partylist_id) REFERENCES partylists(id) ON DELETE SET NULL,
    INDEX idx_position (position_id)
);

-- Votes table
CREATE TABLE votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voter_id INT NOT NULL,
    candidate_id INT NOT NULL,
    position_id INT NOT NULL,
    ip_address VARCHAR(45),
    voted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (voter_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
    FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE CASCADE,
    UNIQUE KEY unique_vote (voter_id, candidate_id),
    INDEX idx_candidate (candidate_id),
    INDEX idx_voted_at (voted_at)
);

-- Election settings
CREATE TABLE election_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    election_name VARCHAR(200) DEFAULT 'School Election 2026',
    school_name VARCHAR(200) DEFAULT 'Sample High School',
    start_time DATETIME,
    end_time DATETIME,
    is_active TINYINT(1) DEFAULT 0,
    allow_view_results TINYINT(1) DEFAULT 0,
    logo VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Audit logs
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    user_agent VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
);

-- =====================
-- SEED DATA
-- =====================

INSERT INTO election_settings (election_name, school_name, start_time, end_time, is_active, allow_view_results)
VALUES ('Supreme Student Government Election 2026', 'Sample National High School', 
        '2026-04-29 08:00:00', '2026-04-29 17:00:00', 1, 1);

INSERT INTO positions (title, description, max_votes, display_order) VALUES
('President', 'Leads the Supreme Student Government', 1, 1),
('Vice President', 'Assists the President', 1, 2),
('Secretary', 'Handles documentation and records', 1, 3),
('Treasurer', 'Manages finances', 1, 4),
('Auditor', 'Audits financial records', 1, 5),
('P.R.O.', 'Public Relations Officer', 1, 6);

INSERT INTO partylists (name, acronym, color, description) VALUES
('Students for Progress', 'SFP', '#FFB400', 'Committed to academic excellence and student welfare'),
('United Youth Alliance', 'UYA', '#4CAF50', 'Unity, service, and leadership for all students'),
('Independent', 'IND', '#9E9E9E', 'Independent candidates');

-- Admin user (password: Admin@123)
INSERT INTO users (student_id, email, full_name, password_hash, role) VALUES
('ADMIN001', 'admin@school.edu', 'System Administrator', '$2y$12$LmS.0ManrmreFqccsnFjheZ7R0yo7DIu8G.rPsxnu1EKdAULbvKSS', 'admin');

-- Officer user (password: Officer@123)
INSERT INTO users (student_id, email, full_name, password_hash, role) VALUES
('OFF001', 'officer@school.edu', 'Election Officer', '$2y$12$uCCRIS5Stpco7oAyZmDlkeH9R7R/CQbPeHwlSX/r3LAsgE.PQ0Bpy', 'officer');

-- Sample voters (password: Student@123)
INSERT INTO users (student_id, email, full_name, password_hash, role, grade_level, section) VALUES
('2026-0001', 'juan.dela.cruz@school.edu', 'Juan Dela Cruz', '$2y$12$1ekqvRRtfRYSoATjKKNocuuIbLgI2mzlQtQ6nLRb2pcJVLrnLMA9.', 'voter', 'Grade 11', 'STEM-A'),
('2026-0002', 'maria.santos@school.edu', 'Maria Santos', '$2y$12$1ekqvRRtfRYSoATjKKNocuuIbLgI2mzlQtQ6nLRb2pcJVLrnLMA9.', 'voter', 'Grade 12', 'ABM-B'),
('2026-0003', 'pedro.reyes@school.edu', 'Pedro Reyes', '$2y$12$1ekqvRRtfRYSoATjKKNocuuIbLgI2mzlQtQ6nLRb2pcJVLrnLMA9.', 'voter', 'Grade 10', 'Section-C');

-- Sample candidates
INSERT INTO candidates (position_id, partylist_id, full_name, platform, grade_level, section) VALUES
(1, 1, 'Ana Reyes', 'Better facilities, stronger academics, and inclusive programs for all students.', 'Grade 12', 'STEM-A'),
(1, 2, 'Carlos Mendoza', 'Unity and progress through collaborative leadership and transparent governance.', 'Grade 12', 'ABM-A'),
(2, 1, 'Sofia Lim', 'Supporting the president and ensuring student voices are heard.', 'Grade 11', 'HUMSS-B'),
(2, 2, 'Miguel Torres', 'Bridging the gap between administration and students.', 'Grade 12', 'STEM-B'),
(3, 1, 'Jasmine Cruz', 'Efficient documentation and transparent communication.', 'Grade 11', 'ABM-A'),
(3, 3, 'Ryan Santos', 'Independent and unbiased record-keeping for all students.', 'Grade 11', 'STEM-C'),
(4, 2, 'Lea Gonzales', 'Responsible financial management and student fund transparency.', 'Grade 12', 'ABM-B'),
(4, 1, 'Mark Villanueva', 'Smart budgeting for maximum student benefit.', 'Grade 11', 'HUMSS-A'),
(5, 1, 'Nina Flores', 'Strict and fair auditing for student government funds.', 'Grade 12', 'STEM-A'),
(5, 2, 'Jose Ramos', 'Accountability and transparency in all financial matters.', 'Grade 11', 'ABM-B'),
(6, 2, 'Carla Bautista', 'Promoting school events and student achievements.', 'Grade 12', 'HUMSS-A'),
(6, 3, 'Daniel Aquino', 'Independent voice for student representation.', 'Grade 11', 'STEM-B');
