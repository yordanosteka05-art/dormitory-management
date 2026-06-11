<?php
/**
 * Warden Update Issue API Endpoint
 * Dormitory Management System
 */

session_start();
require_once '../../includes/classes/Auth.php';
require_once '../../includes/classes/Database.php';

$auth = new Auth();
$auth->requireRole('warden');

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
$allowedActions = ['accept', 'resolve', 'decline'];
if (!in_array($action, $allowedActions)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}

// Get warden ID
$warden = $db->selectOne("SELECT id FROM wardens WHERE user_id = ?", [$user['id']]);
if (!$warden) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Warden not found']);
    exit;
}

// Check if issue is assigned to this warden
$issue = $db->selectOne("
    SELECT id, status, student_id FROM issues
    WHERE id = ? AND assigned_warden_id = ?
", [$issueId, $warden['id']]);

if (!$issue) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Issue not found or not assigned to you']);
    exit;
}

try {
    $newStatus = '';
    $message = '';

    switch ($action) {
        case 'accept':
            if ($issue['status'] !== 'Assigned') {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Issue cannot be accepted']);
                exit;
            }
            $newStatus = 'In Progress';
            $message = 'Issue accepted and marked as in progress';

            // Notify student
            $db->execute("
                INSERT INTO notifications (recipient_type, recipient_id, title, message, type, created_at)
                VALUES ('student', ?, 'Issue Accepted', 'Your reported issue has been accepted by the warden and is now in progress.', 'update', NOW())
            ", [$issue['student_id']]);
            break;

        case 'resolve':
            if ($issue['status'] !== 'In Progress') {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Issue cannot be resolved']);
                exit;
            }
            $newStatus = 'Resolved';
            $message = 'Issue marked as resolved';

            // Notify student
            $db->execute("
                INSERT INTO notifications (recipient_type, recipient_id, title, message, type, created_at)
                VALUES ('student', ?, 'Issue Resolved', 'Your reported issue has been successfully resolved. Thank you for your patience.', 'resolution', NOW())
            ", [$issue['student_id']]);

            // Notify admin
            $admin = $db->selectOne("SELECT id FROM admins LIMIT 1");
            if ($admin) {
                $db->execute("
                    INSERT INTO notifications (recipient_type, recipient_id, title, message, type, created_at)
                    VALUES ('admin', ?, 'Issue Resolved', 'An assigned issue has been resolved by the warden.', 'update', NOW())
                ", [$admin['id']]);
            }
            break;

        case 'decline':
            if (!in_array($issue['status'], ['Assigned', 'In Progress'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Issue cannot be declined']);
                exit;
            }
            $newStatus = 'Declined';
            $message = 'Issue declined';

            // Notify student
            $db->execute("
                INSERT INTO notifications (recipient_type, recipient_id, title, message, type, created_at)
                VALUES ('student', ?, 'Issue Declined', 'Your reported issue has been declined. Please contact administration for more information.', 'update', NOW())
            ", [$issue['student_id']]);
            break;
    }

    // Update issue status
    $db->execute("UPDATE issues SET status = ?, updated_at = NOW() WHERE id = ?", [$newStatus, $issueId]);

    echo json_encode([
        'success' => true,
        'message' => $message,
        'new_status' => $newStatus
    ]);

} catch (Exception $e) {
    error_log("Error updating issue: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update issue. Please try again.'
    ]);
}
?>
