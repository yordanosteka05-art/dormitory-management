<?php
/**
 * Student Update Issue API Endpoint
 * Dormitory Management System
 */

session_start();
require_once '../../includes/classes/Auth.php';
require_once '../../includes/classes/Database.php';

$auth = new Auth();
$auth->requireRole('student');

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

if (!$input || !isset($input['issue_id']) || !isset($input['action'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request data']);
    exit;
}

$issueId = (int)$input['issue_id'];
$action = $input['action'];

// Validate action
$allowedActions = ['cancel'];
if (!in_array($action, $allowedActions)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}

// Get student ID
$student = $db->selectOne("SELECT id FROM students WHERE user_id = ?", [$user['id']]);
if (!$student) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Student not found']);
    exit;
}

// Check if issue belongs to this student and can be cancelled
$issue = $db->selectOne("
    SELECT id, status FROM issues
    WHERE id = ? AND student_id = ? AND status IN ('Submitted', 'In Progress')
", [$issueId, $student['id']]);

if (!$issue) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Issue not found or cannot be cancelled']);
    exit;
}

try {
    // Cancel the issue
    $db->execute("UPDATE issues SET status = 'Cancelled', updated_at = NOW() WHERE id = ?", [$issueId]);

    // Log the action (optional)
    // You could add audit logging here

    echo json_encode([
        'success' => true,
        'message' => 'Issue cancelled successfully'
    ]);

} catch (Exception $e) {
    error_log("Error cancelling issue: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to cancel issue. Please try again.'
    ]);
}
?>
