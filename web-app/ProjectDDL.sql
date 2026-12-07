-- PROJECT: Co-op Work Term Management System - DDL & Population Script
-- File: ProjectDDL.sql
-- 

DROP DATABASE IF EXISTS coop_management_db;
CREATE DATABASE coop_management_db;
USE coop_management_db;

 
-- 1. TABLE CREATION (DDL)
 

CREATE TABLE Employer (
    employer_id INT PRIMARY KEY AUTO_INCREMENT,
    org_name VARCHAR(100) NOT NULL,
    industry_sector VARCHAR(50),
    contact_person VARCHAR(50),
    contact_email VARCHAR(100),
    employer_status VARCHAR(30)
);

CREATE TABLE Coordinator (
    coordinator_id INT PRIMARY KEY AUTO_INCREMENT,
    coordinator_name VARCHAR(50) NOT NULL,
    office_location VARCHAR(50),
    email VARCHAR(100)
);

CREATE TABLE Student (
    student_id INT PRIMARY KEY AUTO_INCREMENT,
    student_name VARCHAR(50) NOT NULL,
    program VARCHAR(50),
    year_of_study INT,
    gpa DECIMAL(3,2),
    email VARCHAR(100),
    terms_required INT,
    work_term_status VARCHAR(30)
);

CREATE TABLE `Position` (
    position_id INT PRIMARY KEY AUTO_INCREMENT,
    employer_id INT,
    coordinator_id INT,
    job_title VARCHAR(100),
    job_type VARCHAR(30),
    semester_offered VARCHAR(20),
    location VARCHAR(50),
    hourly_wage DECIMAL(6,2),
    num_openings INT,
    position_status VARCHAR(30),
    approval_status VARCHAR(30),
    FOREIGN KEY (employer_id) REFERENCES Employer(employer_id),
    FOREIGN KEY (coordinator_id) REFERENCES Coordinator(coordinator_id)
);

CREATE TABLE Application (
    application_id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT,
    position_id INT,
    application_date DATE,
    application_status VARCHAR(30),
    interview_status VARCHAR(30),
    FOREIGN KEY (student_id) REFERENCES Student(student_id),
    FOREIGN KEY (position_id) REFERENCES `Position`(position_id)
);

CREATE TABLE Work_term (
    work_term_id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT,
    position_id INT,
    start_date DATE,
    end_date DATE,
    evaluation_status VARCHAR(30),
    completion_status VARCHAR(30),
    FOREIGN KEY (student_id) REFERENCES Student(student_id),
    FOREIGN KEY (position_id) REFERENCES `Position`(position_id)
);

-- ---------------------------------------------------------------------
-- 2. SAMPLE DATA INSERTION (POPULATION)
-- ---------------------------------------------------------------------

-- Employers
INSERT INTO Employer (org_name, industry_sector, contact_person, contact_email, employer_status) VALUES
('TechCorp Solutions', 'Information Technology', 'Alice Smith', 'alice@techcorp.com', 'Active'),
('Global Engineering Inc.', 'Engineering', 'Bob Jones', 'bjones@globaleng.com', 'Active'),
('DataInsights Ltd.', 'Data Analytics', 'Carol White', 'carol@datainsights.ca', 'Pending');

-- Coordinators
INSERT INTO Coordinator (coordinator_name, office_location, email) VALUES
('Dr. John Davis', 'EN-3012', 'jdavis@cna.nl.ca'),
('Sarah Jenkins', 'EN-3014', 'sjenkins@cna.nl.ca');

-- Students
INSERT INTO Student (student_name, program, year_of_study, gpa, email, terms_required, work_term_status) VALUES
('Syed Areeb Akhtar', 'Computing Systems Engineering Tech', 2, 3.85, 'sakhtar@student.com', 3, 'Eligible'),
('Emily Blunt', 'Software Engineering Tech', 2, 3.60, 'eblunt@student.com', 3, 'Placed'),
('Michael Jordan', 'Electrical Engineering Tech', 1, 3.20, 'mjordan@student.com', 2, 'Searching');

-- Positions
INSERT INTO `Position` (employer_id, coordinator_id, job_title, job_type, semester_offered, location, hourly_wage, num_openings, position_status, approval_status) VALUES
(1, 1, 'Junior Software Developer', 'Full-time', 'Fall 2026', 'St. John\'s', 25.00, 2, 'Open', 'Approved'),
(1, 1, 'IT Support Analyst', 'Full-time', 'Fall 2026', 'Remote', 22.50, 1, 'Open', 'Approved'),
(2, 2, 'Civil Engineering Co-op', 'Full-time', 'Winter 2027', 'Mount Pearl', 28.00, 3, 'Draft', 'Pending'),
(3, 2, 'Data Analyst Intern', 'Part-time', 'Fall 2026', 'St. John\'s', 24.00, 1, 'Open', 'Approved');

-- Applications
INSERT INTO Application (student_id, position_id, application_date, application_status, interview_status) VALUES
(1, 1, '2026-09-01', 'Submitted', 'Interview Scheduled'),
(2, 1, '2026-09-02', 'Accepted', 'Completed'),
(3, 2, '2026-09-03', 'Under Review', 'Pending');

-- Work Terms
INSERT INTO Work_term (student_id, position_id, start_date, end_date, evaluation_status, completion_status) VALUES
(2, 1, '2026-09-10', '2026-12-15', 'Passed', 'Completed');