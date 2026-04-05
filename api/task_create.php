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

$title = trim($data['title'] ?? '');
$description = trim($data['description'] ?? '');
$projectId = (int)($data['project_id'] ?? 0);
$priority = $data['priority'] ?? 'medium';
$dueDate = $data['due_date'] ?? null;
$assignedTo = (int)($data['assigned_to'] ?? $uid);

// Validate
if (empty($title) || !$projectId) {
    echo json_encode(['success' => false, 'message' => 'Title and project are required']);
    exit;
}

// Verify user has access to this project
$access = $db->query("SELECT 1 FROM user_projects WHERE user_id=$uid AND project_id=$projectId");
if ($access->num_rows === 0 && $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'No access to this project']);
    exit;
}

// Validate priority
$validPriorities = ['low', 'medium', 'high', 'urgent'];
if (!in_array($priority, $validPriorities)) $priority = 'medium';

// If not admin, can only assign to self
if ($_SESSION['user_role'] !== 'admin') {
    $assignedTo = $uid;
}

$stmt = $db->prepare("INSERT INTO tasks (project_id, assigned_to, title, description, priority, due_date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
$dueStr = !empty($dueDate) ? $dueDate : null;
$stmt->bind_param("iissssi", $projectId, $assignedTo, $title, $description, $priority, $dueStr, $uid);

if ($stmt->execute()) {
    $taskId = $stmt->insert_id;
    logActivity($uid, $taskId, 'created', "Created task: $title");
    echo json_encode(['success' => true, 'task_id' => $taskId]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to create task']);
}
$stmt->close();
