<?php
session_start();
require_once __DIR__ . '/../config/database.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['user_role'] !== 'admin') {
        header('Location: dashboard.php');
        exit;
    }
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? 'User',
        'full_name' => $_SESSION['full_name'] ?? ($_SESSION['username'] ?? 'User'),
        'role' => $_SESSION['user_role'] ?? 'member',
        'avatar_color' => $_SESSION['avatar_color'] ?? '#387ed1'
    ];
}

function loginUser($username, $password) {
    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, password, full_name, role, avatar_color FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['full_name'] = $row['full_name'];
            $_SESSION['user_role'] = $row['role'];
            $_SESSION['avatar_color'] = $row['avatar_color'];
            $stmt->close();
            return true;
        }
    }
    $stmt->close();
    return false;
}

function logActivity($userId, $taskId, $action, $details = '') {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO activity_log (user_id, task_id, action, details) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $userId, $taskId, $action, $details);
    $stmt->execute();
    $stmt->close();
}

function sanitize($str) {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}
