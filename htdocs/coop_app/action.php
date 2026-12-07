<?php
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$action_type = $_POST['action_type'] ?? '';

function redirect_with($msg, $type = 'success', $tab = 'student') {
    header("Location: index.php?msg=" . urlencode($msg) . "&type=" . urlencode($type) . "&tab=" . urlencode($tab));
    exit;
}

switch ($action_type) {
    case 'apply_position':
        $student_id = (int)($_POST['student_id'] ?? 1);
        $position_id = (int)($_POST['position_id'] ?? 0);

        if ($position_id <= 0) {
            redirect_with("Invalid position selected.", "error", "student");
        }

        // Prevent duplicate application by the same student for the same position
        $check = $conn->prepare("SELECT application_id FROM Application WHERE student_id = ? AND position_id = ?");
        $check->bind_param("ii", $student_id, $position_id);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $check->close();
            redirect_with("You have already applied for Position #$position_id.", "error", "student");
        }
        $check->close();

        $stmt = $conn->prepare("INSERT INTO Application (student_id, position_id, application_date, application_status, interview_status) VALUES (?, ?, CURDATE(), 'Submitted', 'Pending')");
        $stmt->bind_param("ii", $student_id, $position_id);

        if ($stmt->execute()) {
            $stmt->close();
            redirect_with("Application submitted for Position #$position_id!", "success", "student");
        } else {
            $err = $stmt->error;
            $stmt->close();
            redirect_with("Failed to submit application: $err", "error", "student");
        }

    case 'create_position':
        $employer_id = (int)($_POST['employer_id'] ?? 1);
        $coordinator_id = (int)($_POST['coordinator_id'] ?? 1);
        $job_title = trim($_POST['job_title'] ?? '');
        $job_type = trim($_POST['job_type'] ?? 'Full-time');
        $semester_offered = trim($_POST['semester_offered'] ?? 'Winter 2027');
        $location = trim($_POST['location'] ?? '');
        $hourly_wage = (float)($_POST['hourly_wage'] ?? 0);
        $num_openings = (int)($_POST['num_openings'] ?? 1);

        if ($job_title === '' || $location === '' || $hourly_wage <= 0) {
            redirect_with("Please provide a valid job title, location, and hourly wage.", "error", "employer");
        }

        $stmt = $conn->prepare("INSERT INTO `Position` (employer_id, coordinator_id, job_title, job_type, semester_offered, location, hourly_wage, num_openings, position_status, approval_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Open', 'Pending')");
        $stmt->bind_param("iissssdi", $employer_id, $coordinator_id, $job_title, $job_type, $semester_offered, $location, $hourly_wage, $num_openings);

        if ($stmt->execute()) {
            $stmt->close();
            redirect_with("Position '$job_title' submitted and awaiting Coordinator approval.", "success", "employer");
        } else {
            $err = $stmt->error;
            $stmt->close();
            redirect_with("Error creating position: $err", "error", "employer");
        }

    case 'extend_offer':
        $application_id = (int)($_POST['application_id'] ?? 0);
        $student_id = (int)($_POST['student_id'] ?? 0);
        $position_id = (int)($_POST['position_id'] ?? 0);

        if ($application_id <= 0 || $student_id <= 0 || $position_id <= 0) {
            redirect_with("Invalid applicant data.", "error", "employer");
        }

        $conn->begin_transaction();
        try {
            $updApp = $conn->prepare("UPDATE Application SET application_status = 'Accepted', interview_status = 'Completed' WHERE application_id = ?");
            $updApp->bind_param("i", $application_id);
            $updApp->execute();
            $updApp->close();

            $insWt = $conn->prepare("INSERT INTO Work_term (student_id, position_id, start_date, end_date, evaluation_status, completion_status) VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 4 MONTH), 'Pending', 'In Progress')");
            $insWt->bind_param("ii", $student_id, $position_id);
            $insWt->execute();
            $insWt->close();

            $updStu = $conn->prepare("UPDATE Student SET work_term_status = 'Placed' WHERE student_id = ?");
            $updStu->bind_param("i", $student_id);
            $updStu->execute();
            $updStu->close();

            $conn->commit();
            redirect_with("Offer extended! Work term created and Student #$student_id marked as Placed.", "success", "employer");
        } catch (Throwable $e) {
            $conn->rollback();
            redirect_with("Could not complete offer: " . $e->getMessage(), "error", "employer");
        }

    case 'review_position':
        $position_id = (int)($_POST['position_id'] ?? 0);
        $decision = $_POST['decision'] ?? '';

        if ($position_id <= 0 || !in_array($decision, ['Approved', 'Rejected'], true)) {
            redirect_with("Invalid approval action.", "error", "coordinator");
        }

        $stmt = $conn->prepare("UPDATE `Position` SET approval_status = ? WHERE position_id = ?");
        $stmt->bind_param("si", $decision, $position_id);

        if ($stmt->execute()) {
            $stmt->close();
            redirect_with("Position #$position_id marked as $decision.", "success", "coordinator");
        } else {
            $err = $stmt->error;
            $stmt->close();
            redirect_with("Failed to update position status: $err", "error", "coordinator");
        }

    default:
        redirect_with("Unknown action requested.", "error", "student");
}