# Co-op Work Term Management System

A relational database and web application built with MySQL, PHP (mysqli), HTML5, and CSS3 to streamline co-op work term placements across Students, Employers, and Co-op Coordinators, complete with live reporting and analytics.

## Overview

The Co-op Work Term Management System supports end-to-end co-op placement workflows:

- **Students:** Browse approved co-op positions, filter listings by keyword or location, submit applications, and monitor application and interview statuses.
- **Employers:** View organization profiles, submit new position postings, review student applicants, and extend offers that automatically generate work term records.
- **Coordinators:** Review, approve, or reject submitted job postings and monitor student work-term progress and completion.
- **Reports & Analytics:** Real-time metrics tracking employer participation, student placement rates, postings per semester, and filled versus unfilled positions.

## Database Schema & SQL Deliverables

The system uses the coop_management_db relational database structured around six normalized entities:

- **Employer** — Organization profile details, industry sector, primary contact person, contact email, and employer status.
- **Coordinator** — Co-op coordinator records, office location, and contact email.
- **Student** — Student profile, academic program, year of study, GPA, required work terms, and work-term status.
- **Position** — Co-op job postings linked to an Employer and Coordinator, tracking wage, openings, semester offered, location, and approval/position status.
- **Application** — Student applications linked to a Student and Position, tracking application dates, application status, and interview status.
- **Work_term** — Placement records linking a Student and Position, tracking start/end dates, evaluation status, and completion status.

## Included SQL Scripts

- **ProjectDDL.sql** — Drops/creates coop_management_db, defines all six tables with primary and foreign key constraints, and populates initial sample data.
- **ProjectDML.sql** — Contains 16 documented SQL queries covering Student, Employer, Coordinator, and Reporting functional requirements.

## Repository Structure

```text
coop-work-term-management-system/
├── README.md
├── .gitignore
├── database/
│   ├── ProjectDDL.sql
│   └── ProjectDML.sql
└── web-app/
    ├── db_connect.php
    ├── index.php
    ├── action.php
    └── style.css
```

## Setup & Execution Guide (XAMPP on Windows)

Follow these steps to run the database and PHP web interface locally using XAMPP:

### Step 1: Install XAMPP

Download and install XAMPP on Windows (default installation path: `C:\xampp`).

Ensure both Apache and MySQL components are installed.

### Step 2: Clone or Download the Repository

Clone the repository to your computer:

```bash
git clone https://github.com/<your-username>/coop-work-term-management-system.git
```

(Alternatively, click Code > Download ZIP on GitHub and extract the archive.)

### Step 3: Copy the Web Application into C:\xampp\htdocs\coop_app

Open File Explorer (Win + E) and navigate to the web-app folder inside this repository.

Select all files (`db_connect.php`, `index.php`, `action.php`, `style.css`) and press Ctrl + C to copy them.

Navigate to `C:\xampp\htdocs\`.

Create a new folder named coop_app (Ctrl + Shift + N), open it, and press Ctrl + V to paste the files into `C:\xampp\htdocs\coop_app`.

### Step 4: Start MySQL and Apache in XAMPP

Open the XAMPP Control Panel.

Click Start next to MySQL and wait until its status indicator turns green.

Click Start next to Apache and wait until its status indicator turns green.

### Step 5: Create and Populate the MySQL Database

Open phpMyAdmin in your web browser at `http://localhost/phpmyadmin` (or click Admin beside MySQL in the XAMPP Control Panel).

Click the SQL tab at the top of the page.

Open `database/ProjectDDL.sql` from this repository, copy its entire contents, paste it into the SQL query editor, and click Go.

This creates the coop_management_db database, all 6 tables, foreign keys, and initial sample records.

(Optional) Run individual queries from `database/ProjectDML.sql` in phpMyAdmin or VS Code's MySQL extension to inspect query outputs.

### Step 6: Verify Database Connection Settings

Open `C:\xampp\htdocs\coop_app\db_connect.php` and confirm the credentials match your local MySQL server (default XAMPP values are shown below):

```php
<?php
$host = 'localhost';
$user = 'root';
$pass = ''; // Update if you have configured a password for MySQL root
$dbname = 'coop_management_db';
```

### Step 7: Launch the Web Application

Open your browser and go to:

`http://localhost/coop_app/index.php`

## Troubleshooting

- **Database connection failed:** Verify that MySQL is started in the XAMPP Control Panel and that coop_management_db has been created by running ProjectDDL.sql.
- **404 Not Found in browser:** Confirm that index.php, db_connect.php, action.php, and style.css are placed directly inside `C:\xampp\htdocs\coop_app\` (not nested inside an extra subfolder).
- **Port conflicts in XAMPP:** If Apache fails to start due to port 80 being in use, change Apache's listening port in XAMPP (Config > httpd.conf) or close conflicting services.

## Author

Syed Areeb Akhtar — Computing Systems Engineering Technology (Co-op), College of the North Atlantic
