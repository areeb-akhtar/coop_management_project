<?php
require_once 'db_connect.php';

$activeTab = $_GET['tab'] ?? 'student';
$allowedTabs = ['student', 'employer', 'coordinator', 'reports'];
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'student';
}

$flashMsg = $_GET['msg'] ?? '';
$flashType = $_GET['type'] ?? 'success';

// Active demo context IDs (can be switched via query params if needed)
$currentStudentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 1;
$currentEmployerId = isset($_GET['employer_id']) ? (int)$_GET['employer_id'] : 1;

$searchKeyword = trim($_GET['search'] ?? '');
$locationFilter = trim($_GET['location'] ?? '');

// 1. Fetch active student profile
$stmtStu = $conn->prepare("SELECT * FROM Student WHERE student_id = ?");
$stmtStu->bind_param("i", $currentStudentId);
$stmtStu->execute();
$studentProfile = $stmtStu->get_result()->fetch_assoc();
$stmtStu->close();

// 2. Fetch active employer profile
$stmtEmp = $conn->prepare("SELECT * FROM Employer WHERE employer_id = ?");
$stmtEmp->bind_param("i", $currentEmployerId);
$stmtEmp->execute();
$employerProfile = $stmtEmp->get_result()->fetch_assoc();
$stmtEmp->close();

// 3. Fetch approved & open positions for Student (with live search & location filters)
$posSql = "SELECT p.*, e.org_name
           FROM `Position` p
           JOIN Employer e ON p.employer_id = e.employer_id
           WHERE p.approval_status = 'Approved' AND p.position_status = 'Open'";
$params = [];
$types = "";

if ($searchKeyword !== '') {
    $posSql .= " AND (p.job_title LIKE ? OR p.job_type LIKE ?)";
    $like = "%{$searchKeyword}%";
    $params[] = $like;
    $params[] = $like;
    $types .= "ss";
}

if ($locationFilter !== '') {
    $posSql .= " AND p.location = ?";
    $params[] = $locationFilter;
    $types .= "s";
}

$posSql .= " ORDER BY p.position_id DESC";
$stmtPos = $conn->prepare($posSql);
if (!empty($params)) {
    $stmtPos->bind_param($types, ...$params);
}
$stmtPos->execute();
$openPositions = $stmtPos->get_result();
$stmtPos->close();

// Distinct locations for filter dropdown
$locationsRes = $conn->query("SELECT DISTINCT location FROM `Position` WHERE location IS NOT NULL AND location <> '' ORDER BY location");

// 4. Fetch current student's applications
$stmtMyApps = $conn->prepare("SELECT a.*, p.job_title, e.org_name
                              FROM Application a
                              JOIN `Position` p ON a.position_id = p.position_id
                              JOIN Employer e ON p.employer_id = e.employer_id
                              WHERE a.student_id = ?
                              ORDER BY a.application_date DESC");
$stmtMyApps->bind_param("i", $currentStudentId);
$stmtMyApps->execute();
$myApplications = $stmtMyApps->get_result();
$stmtMyApps->close();

// 5. Fetch applicants for Employer review
$stmtEmpApps = $conn->prepare("SELECT a.application_id, a.student_id, a.position_id, a.application_date, a.application_status, a.interview_status,
                                      s.student_name, s.program, s.gpa, p.job_title
                               FROM Application a
                               JOIN Student s ON a.student_id = s.student_id
                               JOIN `Position` p ON a.position_id = p.position_id
                               WHERE p.employer_id = ?
                               ORDER BY a.application_date DESC");
$stmtEmpApps->bind_param("i", $currentEmployerId);
$stmtEmpApps->execute();
$employerApplicants = $stmtEmpApps->get_result();
$stmtEmpApps->close();

// Coordinators list for position form
$coordinatorsRes = $conn->query("SELECT coordinator_id, coordinator_name FROM Coordinator ORDER BY coordinator_name");

// 6. Fetch all positions for Coordinator approval queue
$allPositionsRes = $conn->query("SELECT p.*, e.org_name, c.coordinator_name
                                 FROM `Position` p
                                 JOIN Employer e ON p.employer_id = e.employer_id
                                 LEFT JOIN Coordinator c ON p.coordinator_id = c.coordinator_id
                                 ORDER BY FIELD(p.approval_status, 'Pending', 'Approved', 'Rejected'), p.position_id DESC");

// 7. Fetch work terms
$workTermsRes = $conn->query("SELECT w.*, s.student_name, p.job_title, e.org_name
                              FROM Work_term w
                              JOIN Student s ON w.student_id = s.student_id
                              JOIN `Position` p ON w.position_id = p.position_id
                              JOIN Employer e ON p.employer_id = e.employer_id
                              ORDER BY w.work_term_id DESC");

// 8. Live Report Queries
$totalEmployers = (int)($conn->query("SELECT COUNT(*) AS cnt FROM Employer")->fetch_assoc()['cnt'] ?? 0);
$totalPositions = (int)($conn->query("SELECT COUNT(*) AS cnt FROM `Position`")->fetch_assoc()['cnt'] ?? 0);
$totalOpenings = (int)($conn->query("SELECT COALESCE(SUM(num_openings), 0) AS total_open FROM `Position`")->fetch_assoc()['total_open'] ?? 0);
$filledSpots = (int)($conn->query("SELECT COUNT(*) AS cnt FROM Work_term")->fetch_assoc()['cnt'] ?? 0);
$totalStudents = (int)($conn->query("SELECT COUNT(*) AS cnt FROM Student")->fetch_assoc()['cnt'] ?? 0);
$placedStudents = (int)($conn->query("SELECT COUNT(*) AS cnt FROM Student WHERE work_term_status = 'Placed'")->fetch_assoc()['cnt'] ?? 0);
$placementRate = $totalStudents > 0 ? round(($placedStudents / $totalStudents) * 100, 1) : 0.0;

$semesterReportRes = $conn->query("SELECT p.semester_offered,
                                          COUNT(p.position_id) AS positions_posted,
                                          COALESCE(SUM(p.num_openings), 0) AS total_openings,
                                          COUNT(w.work_term_id) AS filled_spots
                                   FROM `Position` p
                                   LEFT JOIN Work_term w ON p.position_id = w.position_id
                                   GROUP BY p.semester_offered
                                   ORDER BY p.semester_offered");

$employerParticipationRes = $conn->query("SELECT e.org_name, e.industry_sector, e.employer_status,
                                                 COUNT(p.position_id) AS positions_posted
                                          FROM Employer e
                                          LEFT JOIN `Position` p ON e.employer_id = p.employer_id
                                          GROUP BY e.employer_id, e.org_name, e.industry_sector, e.employer_status
                                          ORDER BY positions_posted DESC, e.org_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Co-op Work Term Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="topbar">
    <div class="brand">
        <h1>Co-op Work Term Management System</h1>
    </div>
    <nav class="role-tabs">
        <button class="tab-btn <?= $activeTab === 'student' ? 'active' : '' ?>" onclick="showTab('student', this)">Student Portal</button>
        <button class="tab-btn <?= $activeTab === 'employer' ? 'active' : '' ?>" onclick="showTab('employer', this)">Employer Portal</button>
        <button class="tab-btn <?= $activeTab === 'coordinator' ? 'active' : '' ?>" onclick="showTab('coordinator', this)">Coordinator Portal</button>
        <button class="tab-btn <?= $activeTab === 'reports' ? 'active' : '' ?>" onclick="showTab('reports', this)">Reports & Analytics</button>
    </nav>
</header>

<main class="container">
    <?php if ($flashMsg !== ''): ?>
        <div class="alert <?= $flashType === 'error' ? 'error' : 'success' ?>">
            <?= htmlspecialchars($flashMsg) ?>
        </div>
    <?php endif; ?>

    <!-- ==================== 1. STUDENT PORTAL ==================== -->
    <section id="student" class="tab-content <?= $activeTab === 'student' ? 'active' : '' ?>">
        <?php if ($studentProfile): ?>
        <div class="profile-banner">
            <div>
                <h2><?= htmlspecialchars($studentProfile['student_name']) ?> (Student #<?= (int)$studentProfile['student_id'] ?>)</h2>
                <p>
                    Program: <?= htmlspecialchars($studentProfile['program']) ?> |
                    Year: <?= htmlspecialchars($studentProfile['year_of_study']) ?> |
                    GPA: <?= htmlspecialchars($studentProfile['gpa']) ?> |
                    Terms Required: <?= htmlspecialchars($studentProfile['terms_required']) ?>
                </p>
            </div>
            <span class="status-pill eligible">Status: <?= htmlspecialchars($studentProfile['work_term_status']) ?></span>
        </div>
        <?php endif; ?>

        <div class="card">
            <h3>Browse Approved & Open Co-op Positions</h3>
            <form method="GET" action="index.php" class="filter-bar">
                <input type="hidden" name="tab" value="student">
                <input type="text" name="search" value="<?= htmlspecialchars($searchKeyword) ?>" placeholder="Search by title or type (e.g., Software, Full-time)...">
                <select name="location">
                    <option value="">All Locations</option>
                    <?php while ($locRow = $locationsRes->fetch_assoc()): ?>
                        <?php $locVal = $locRow['location']; ?>
                        <option value="<?= htmlspecialchars($locVal) ?>" <?= $locationFilter === $locVal ? 'selected' : '' ?>>
                            <?= htmlspecialchars($locVal) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <button type="submit" class="btn primary">Filter</button>
                <a href="index.php?tab=student" class="btn secondary-link">Reset</a>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>Job Title</th>
                        <th>Employer</th>
                        <th>Type</th>
                        <th>Semester</th>
                        <th>Location</th>
                        <th>Wage</th>
                        <th>Openings</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($openPositions->num_rows > 0): ?>
                        <?php while ($pos = $openPositions->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($pos['job_title']) ?></strong></td>
                            <td><?= htmlspecialchars($pos['org_name']) ?></td>
                            <td><?= htmlspecialchars($pos['job_type']) ?></td>
                            <td><?= htmlspecialchars($pos['semester_offered']) ?></td>
                            <td><?= htmlspecialchars($pos['location']) ?></td>
                            <td>$<?= number_format((float)$pos['hourly_wage'], 2) ?>/hr</td>
                            <td><?= (int)$pos['num_openings'] ?></td>
                            <td>
                                <form action="action.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="action_type" value="apply_position">
                                    <input type="hidden" name="student_id" value="<?= $currentStudentId ?>">
                                    <input type="hidden" name="position_id" value="<?= (int)$pos['position_id'] ?>">
                                    <button type="submit" class="btn primary">Apply</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="8" class="muted">No matching open positions found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <h3>My Applications & Interview Status</h3>
            <table>
                <thead>
                    <tr>
                        <th>App ID</th>
                        <th>Position</th>
                        <th>Employer</th>
                        <th>Date Applied</th>
                        <th>Application Status</th>
                        <th>Interview Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($myApplications->num_rows > 0): ?>
                        <?php while ($app = $myApplications->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= (int)$app['application_id'] ?></td>
                            <td><?= htmlspecialchars($app['job_title']) ?></td>
                            <td><?= htmlspecialchars($app['org_name']) ?></td>
                            <td><?= htmlspecialchars($app['application_date']) ?></td>
                            <td><span class="status-pill"><?= htmlspecialchars($app['application_status']) ?></span></td>
                            <td><span class="status-pill info"><?= htmlspecialchars($app['interview_status']) ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="muted">No applications submitted yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- ==================== 2. EMPLOYER PORTAL ==================== -->
    <section id="employer" class="tab-content <?= $activeTab === 'employer' ? 'active' : '' ?>">
        <?php if ($employerProfile): ?>
        <div class="profile-banner">
            <div>
                <h2><?= htmlspecialchars($employerProfile['org_name']) ?></h2>
                <p>
                    Sector: <?= htmlspecialchars($employerProfile['industry_sector']) ?> |
                    Contact: <?= htmlspecialchars($employerProfile['contact_person']) ?> (<?= htmlspecialchars($employerProfile['contact_email']) ?>)
                </p>
            </div>
            <span class="status-pill eligible">Status: <?= htmlspecialchars($employerProfile['employer_status']) ?></span>
        </div>
        <?php endif; ?>

        <div class="card">
            <h3>Submit New Co-op Position</h3>
            <form action="action.php" method="POST" class="grid-form">
                <input type="hidden" name="action_type" value="create_position">
                <input type="hidden" name="employer_id" value="<?= $currentEmployerId ?>">
                <div>
                    <label>Job Title</label>
                    <input type="text" name="job_title" placeholder="e.g., Network Systems Co-op" required>
                </div>
                <div>
                    <label>Job Type</label>
                    <select name="job_type">
                        <option value="Full-time">Full-time</option>
                        <option value="Part-time">Part-time</option>
                    </select>
                </div>
                <div>
                    <label>Semester Offered</label>
                    <select name="semester_offered">
                        <option value="Winter 2027">Winter 2027</option>
                        <option value="Spring 2027">Spring 2027</option>
                        <option value="Fall 2026">Fall 2026</option>
                    </select>
                </div>
                <div>
                    <label>Location</label>
                    <input type="text" name="location" placeholder="e.g., St. John's" required>
                </div>
                <div>
                    <label>Hourly Wage ($)</label>
                    <input type="number" step="0.25" min="1" name="hourly_wage" placeholder="24.00" required>
                </div>
                <div>
                    <label>Coordinator</label>
                    <select name="coordinator_id">
                        <?php while ($coord = $coordinatorsRes->fetch_assoc()): ?>
                            <option value="<?= (int)$coord['coordinator_id'] ?>">
                                <?= htmlspecialchars($coord['coordinator_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label>Number of Openings</label>
                    <input type="number" min="1" name="num_openings" value="1" required>
                </div>
                <div class="full-width">
                    <button type="submit" class="btn primary">Post Position</button>
                </div>
            </form>
        </div>

        <div class="card">
            <h3>Applicants & Hires</h3>
            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Program</th>i ant 
                        <th>GPA</th>
                        <th>Position</th>
                        <th>Applied</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($employerApplicants->num_rows > 0): ?>
                        <?php while ($ea = $employerApplicants->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($ea['student_name']) ?></strong></td>
                            <td><?= htmlspecialchars($ea['program']) ?></td>
                            <td><?= htmlspecialchars($ea['gpa']) ?></td>
                            <td><?= htmlspecialchars($ea['job_title']) ?></td>
                            <td><?= htmlspecialchars($ea['application_date']) ?></td>
                            <td><span class="status-pill"><?= htmlspecialchars($ea['application_status']) ?></span></td>
                            <td>
                                <?php if ($ea['application_status'] !== 'Accepted'): ?>
                                <form action="action.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="action_type" value="extend_offer">
                                    <input type="hidden" name="application_id" value="<?= (int)$ea['application_id'] ?>">
                                    <input type="hidden" name="student_id" value="<?= (int)$ea['student_id'] ?>">
                                    <input type="hidden" name="position_id" value="<?= (int)$ea['position_id'] ?>">
                                    <button type="submit" class="btn success-btn">Hire & Start Work Term</button>
                                </form>
                                <?php else: ?>
                                    <span class="status-pill eligible">Hired</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="muted">No applications received yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- ==================== 3. COORDINATOR PORTAL ==================== -->
    <section id="coordinator" class="tab-content <?= $activeTab === 'coordinator' ? 'active' : '' ?>">
        <div class="card">
            <h3>Position Approval Queue</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Employer</th>
                        <th>Job Title</th>
                        <th>Semester</th>
                        <th>Wage</th>
                        <th>Approval</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($pRow = $allPositionsRes->fetch_assoc()): ?>
                    <tr>
                        <td>#<?= (int)$pRow['position_id'] ?></td>
                        <td><?= htmlspecialchars($pRow['org_name']) ?></td>
                        <td><?= htmlspecialchars($pRow['job_title']) ?></td>
                        <td><?= htmlspecialchars($pRow['semester_offered']) ?></td>
                        <td>$<?= number_format((float)$pRow['hourly_wage'], 2) ?>/hr</td>
                        <td>
                            <span class="status-pill <?= $pRow['approval_status'] === 'Approved' ? 'eligible' : ($pRow['approval_status'] === 'Pending' ? 'pending' : 'danger') ?>">
                                <?= htmlspecialchars($pRow['approval_status']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($pRow['approval_status'] === 'Pending'): ?>
                                <form action="action.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="action_type" value="review_position">
                                    <input type="hidden" name="position_id" value="<?= (int)$pRow['position_id'] ?>">
                                    <input type="hidden" name="decision" value="Approved">
                                    <button type="submit" class="btn success-btn">Approve</button>
                                </form>
                                <form action="action.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="action_type" value="review_position">
                                    <input type="hidden" name="position_id" value="<?= (int)$pRow['position_id'] ?>">
                                    <input type="hidden" name="decision" value="Rejected">
                                    <button type="submit" class="btn danger-btn">Reject</button>
                                </form>
                            <?php else: ?>
                                <span class="muted">Processed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <h3>Work Term Records</h3>
            <table>
                <thead>
                    <tr>
                        <th>WT ID</th>
                        <th>Student</th>
                        <th>Employer</th>
                        <th>Position</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Evaluation</th>
                        <th>Completion</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($wt = $workTermsRes->fetch_assoc()): ?>
                    <tr>
                        <td>#<?= (int)$wt['work_term_id'] ?></td>
                        <td><?= htmlspecialchars($wt['student_name']) ?></td>
                        <td><?= htmlspecialchars($wt['org_name']) ?></td>
                        <td><?= htmlspecialchars($wt['job_title']) ?></td>
                        <td><?= htmlspecialchars($wt['start_date']) ?></td>
                        <td><?= htmlspecialchars($wt['end_date']) ?></td>
                        <td><?= htmlspecialchars($wt['evaluation_status']) ?></td>
                        <td><span class="status-pill eligible"><?= htmlspecialchars($wt['completion_status']) ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- ==================== 4. REPORTS & ANALYTICS ==================== -->
    <section id="reports" class="tab-content <?= $activeTab === 'reports' ? 'active' : '' ?>">
        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-num"><?= $totalEmployers ?></span>
                <span class="stat-label">Participating Employers</span>
            </div>
            <div class="stat-card">
                <span class="stat-num"><?= $placementRate ?>%</span>
                <span class="stat-label">Student Placement Rate (<?= $placedStudents ?>/<?= $totalStudents ?>)</span>
            </div>
            <div class="stat-card">
                <span class="stat-num"><?= $totalPositions ?></span>
                <span class="stat-label">Total Positions Posted</span>
            </div>
            <div class="stat-card">
                <span class="stat-num"><?= $filledSpots ?> / <?= $totalOpenings ?></span>
                <span class="stat-label">Filled Spots vs Total Openings</span>
            </div>
        </div>

        <div class="card">
            <h3>Positions & Openings by Semester</h3>
            <table>
                <thead>
                    <tr>
                        <th>Semester</th>
                        <th>Positions Posted</th>
                        <th>Total Openings</th>
                        <th>Filled Spots</th>
                        <th>Remaining Openings</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($sem = $semesterReportRes->fetch_assoc()): ?>
                        <?php $rem = (int)$sem['total_openings'] - (int)$sem['filled_spots']; ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($sem['semester_offered']) ?></strong></td>
                            <td><?= (int)$sem['positions_posted'] ?></td>
                            <td><?= (int)$sem['total_openings'] ?></td>
                            <td><?= (int)$sem['filled_spots'] ?></td>
                            <td><?= max(0, $rem) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <h3>Employer Participation Breakdown</h3>
            <table>
                <thead>
                    <tr>
                        <th>Organization</th>
                        <th>Industry Sector</th>
                        <th>Status</th>
                        <th>Positions Posted</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($empPart = $employerParticipationRes->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($empPart['org_name']) ?></strong></td>
                        <td><?= htmlspecialchars($empPart['industry_sector']) ?></td>
                        <td><span class="status-pill"><?= htmlspecialchars($empPart['employer_status']) ?></span></td>
                        <td><?= (int)$empPart['positions_posted'] ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<script>
function showTab(tabId, btn) {
    document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
    document.getElementById(tabId).classList.add('active');
    btn.classList.add('active');
}
</script>

</body>
</html>