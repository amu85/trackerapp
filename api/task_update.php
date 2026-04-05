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
$action = $data['action'] ?? 'status_only';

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

if ($action === 'update_full') {
    $title = trim($data['title'] ?? $task['title']);
    $description = trim($data['description'] ?? $task['description']);
    $status = $data['status'] ?? $task['status'];
    $priority = $data['priority'] ?? $task['priority'];
    $dueDate = $data['due_date'] ?? $task['due_date'];

    $validStatuses = ['todo', 'in_progress', 'review', 'done'];
    $validPriorities = ['low', 'medium', 'high', 'urgent'];
    if (!in_array($status, $validStatuses)) $status = $task['status'];
    if (!in_array($priority, $validPriorities)) $priority = $task['priority'];

    $dueStr = !empty($dueDate) ? $dueDate : null;
    $stmt = $db->prepare("UPDATE tasks SET title=?, description=?, status=?, priority=?, due_date=? WHERE id=?");
    $stmt->bind_param("sssssi", $title, $description, $status, $priority, $dueStr, $taskId);
    
    if ($stmt->execute()) {
        logActivity($uid, $taskId, 'updated', "Updated task: $title");
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Update failed']);
    }
    $stmt->close();
} else {
    // Status-only update
    $status = $data['status'] ?? '';
    $validStatuses = ['todo', 'in_progress', 'review', 'done'];
    
    if (!in_array($status, $validStatuses)) {
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
        exit;
    }

    $db->query("UPDATE tasks SET status='$status' WHERE id=$taskId");
    logActivity($uid, $taskId, 'status_changed', "Changed status to: $status");
    echo json_encode(['success' => true]);
}
