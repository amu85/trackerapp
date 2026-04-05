<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$db = getDB();
$uid = $_SESSION['user_id'];
$isAdmin = $_SESSION['user_role'] === 'admin';

$taskId = (int)($data['task_id'] ?? 0);

if (!$taskId) {
    echo json_encode(['success' => false, 'message' => 'Task ID required']);
    exit;
}

// Verify ownership
$task = $db->query("SELECT * FROM tasks WHERE id=$taskId")->fetch_assoc();
if (!$task || ($task['assigned_to'] != $uid && !$isAdmin)) {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

logActivity($uid, null, 'deleted', "Deleted task: " . $task['title']);
$db->query("DELETE FROM tasks WHERE id=$taskId");

echo json_encode(['success' => true]);
