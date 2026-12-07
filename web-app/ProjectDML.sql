-- 
-- PROJECT: Co-op Work Term Management System - Sample Queries
-- File: ProjectDML.sql
-- 

USE coop_management_db;

-- 
-- PART 1: STUDENT-FACING QUERIES (4 Queries)
-- 

-- Q1: View all approved and open co-op positions available for students to browse.
SELECT p.position_id, e.org_name, p.job_title, p.job_type, p.semester_offered, p.location, p.hourly_wage
FROM `Position` p
JOIN Employer e ON p.employer_id = e.employer_id
WHERE p.approval_status = 'Approved' AND p.position_status = 'Open';

-- Q2: Search and filter positions by keyword (e.g., 'Software') and location.
SELECT p.position_id, e.org_name, p.job_title, p.location, p.hourly_wage
FROM `Position` p
JOIN Employer e ON p.employer_id = e.employer_id
WHERE (p.job_title LIKE '%Software%' OR p.job_type LIKE '%Software%')
  AND p.location = 'St. John\'s';

-- Q3: Track application status and interview status for a specific student (e.g., Student ID 1).
SELECT a.application_id, p.job_title, e.org_name, a.application_date, a.application_status, a.interview_status
FROM Application a
JOIN `Position` p ON a.position_id = p.position_id
JOIN Employer e ON p.employer_id = e.employer_id
WHERE a.student_id = 1;

-- Q4: View student profile details and current work term status.
SELECT student_id, student_name, program, year_of_study, gpa, email, work_term_status
FROM Student
WHERE student_id = 1;


-- 
-- PART 2: EMPLOYER-FACING QUERIES (4 Queries)
-- 

-- Q5: View organization profile and status information for a specific employer.
SELECT employer_id, org_name, industry_sector, contact_person, contact_email, employer_status
FROM Employer
WHERE employer_id = 1;

-- Q6: View all position advertisements submitted by a specific employer.
SELECT position_id, job_title, job_type, semester_offered, location, hourly_wage, num_openings, approval_status
FROM `Position`
WHERE employer_id = 1;

-- Q7: Review all applicants who applied for a specific position (e.g., Position ID 1).
SELECT a.application_id, s.student_id, s.student_name, s.program, s.gpa, a.application_date, a.application_status
FROM Application a
JOIN Student s ON a.student_id = s.student_id
WHERE a.position_id = 1;

-- Q8: Identify successful hires (students whose application was accepted and assigned a work term).
SELECT w.work_term_id, s.student_name, p.job_title, w.start_date, w.end_date, w.completion_status
FROM Work_term w
JOIN Student s ON w.student_id = s.student_id
JOIN `Position` p ON w.position_id = p.position_id;


-- 
-- PART 3: COORDINATOR-FACING QUERIES (4 Queries)
-- 

-- Q9: View all pending position postings submitted by employers that require coordinator approval/rejection.
SELECT p.position_id, e.org_name, p.job_title, p.semester_offered, p.approval_status
FROM `Position` p
JOIN Employer e ON p.employer_id = e.employer_id
WHERE p.approval_status = 'Pending';

-- Q10: Maintain and review complete records of all registered students in the co-op program.
SELECT student_id, student_name, program, year_of_study, gpa, terms_required, work_term_status
FROM Student
ORDER BY program, student_name;

-- Q11: Track student work-term requirements and active placement records.
SELECT w.work_term_id, s.student_name, e.org_name, p.job_title, w.evaluation_status, w.completion_status
FROM Work_term w
JOIN Student s ON w.student_id = s.student_id
JOIN `Position` p ON w.position_id = p.position_id
JOIN Employer e ON p.employer_id = e.employer_id;

-- Q12: View contact and status details for all participating employers.
SELECT employer_id, org_name, industry_sector, contact_person, contact_email, employer_status
FROM Employer;


-- 
-- PART 4: REPORT GENERATION QUERIES (4 Queries)
-- 

-- Q13: Report on Employer participation (count of positions posted by each employer).
SELECT e.org_name, COUNT(p.position_id) AS total_positions_posted
FROM Employer e
LEFT JOIN `Position` p ON e.employer_id = p.employer_id
GROUP BY e.employer_id, e.org_name;

-- Q14: Report on Student placement rates (percentage of students currently placed vs searching).
SELECT work_term_status, COUNT(*) AS student_count,
       (COUNT(*) * 100.0 / (SELECT COUNT(*) FROM Student)) AS percentage
FROM Student
GROUP BY work_term_status;

-- Q15: Report on the number of positions posted per semester.
SELECT semester_offered, COUNT(position_id) AS total_positions
FROM `Position`
GROUP BY semester_offered;

-- Q16: Report on filled versus unfilled positions based on active work terms and position openings.
SELECT p.position_id, p.job_title, p.num_openings,
       COUNT(w.work_term_id) AS filled_spots,
       (p.num_openings - COUNT(w.work_term_id)) as remaining_openings
FROM `Position` p
LEFT JOIN Work_term w ON p.position_id = w.position_id
GROUP BY p.position_id, p.job_title, p.num_openings;