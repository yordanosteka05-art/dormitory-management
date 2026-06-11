<?php
/**
 * Admin Assign Issue API Endpoint
 * Dormitory Management System
 */

session_start();
require_once '../../includes/classes/Auth.php';
require_once '../../includes/classes/Database.php';

$auth = new Auth();
$auth->requireRole('admin');

$db = Database::getInstance();
$user = $auth->getCurrentUser();

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['issue_id']) || !isset($input['warden_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request data']);
    exit;
}

$issueId = (int)$input['issue_id'];
$wardenId = (int)$input['warden_id'];

// Validate warden exists
$warden = $db->selectOne("SELECT id FROM wardens WHERE id = ?", [$wardenId]);
if (!$warden) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid warden selected']);
    exit;
}

// Check if issue exists and is in correct status
$issue = $db->selectOne("
    SELECT id, status, student_id FROM issues
    WHERE id = ? AND status = 'Submitted'
", [$issueId]);

if (!$issue) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Issue not found or already assigned']);
    exit;
}

try {
    // Assign issue to warden
    $db->execute("
        UPDATE issues
        SET assigned_warden_id = ?, status = 'Assigned', updated_at = NOW()
        WHERE id = ?
    ", [$wardenId, $issueId]);

    // Create notification for warden
    $db->execute("
        INSERT INTO notifications (recipient_type, recipient_id, title, message, type, created_at)
        VALUES ('warden', ?, 'New Issue Assigned', 'A new maintenance issue has been assigned to you. Please check your dashboard.', 'assignment', NOW())
    ", [$wardenId]);

    // Create notification for student
    $db->execute("
        INSERT INTO notifications (recipient_type, recipient_id, title, message, type, created_at)
        VALUES ('student', ?, 'Issue Assigned', 'Your reported issue has been assigned to a warden and is being processed.', 'update', NOW())
    ", [$issue['student_id']]);

    echo json_encode([
        'success' => true,
        'message' => 'Issue assigned successfully to warden'
    ]);

} catch (Exception $e) {
    error_log("Error assigning issue: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to assign issue. Please try again.'
    ]);
}
?>
