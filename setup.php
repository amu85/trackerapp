<?php
/**
 * Database Setup Script
 * Run this once to create the database, tables, and seed data.
 * Access: http://localhost/app/setup.php
 */

$conn = new mysqli('localhost', 'root', '');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database
$conn->query("CREATE DATABASE IF NOT EXISTS task_tracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->select_db('task_tracker');

// Users table
$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin','member') DEFAULT 'member',
    avatar_color VARCHAR(7) DEFAULT '#387ed1',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

// Projects table
$conn->query("CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    color VARCHAR(7) DEFAULT '#387ed1',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB");

// User-Project assignment (many-to-many)
$conn->query("CREATE TABLE IF NOT EXISTS user_projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    project_id INT NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    UNIQUE KEY unique_assignment (user_id, project_id)
) ENGINE=InnoDB");

// Tasks table
$conn->query("CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    assigned_to INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    status ENUM('todo','in_progress','review','done') DEFAULT 'todo',
    priority ENUM('low','medium','high','urgent') DEFAULT 'medium',
    due_date DATE DEFAULT NULL,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB");

// Activity log
$conn->query("CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    task_id INT,
    action VARCHAR(50) NOT NULL,
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE SET NULL
) ENGINE=InnoDB");

// --- Seed Data ---

// Users (password: password123 for all)
$hashedPassword = password_hash('password123', PASSWORD_DEFAULT);
$users = [
    ['amit', $hashedPassword, 'Amit', 'admin', '#387ed1'],
    ['nirav', $hashedPassword, 'Nirav', 'member', '#e85d75'],
    ['nachiket', $hashedPassword, 'Nachiket', 'member', '#26a69a'],
];

foreach ($users as $u) {
    $stmt = $conn->prepare("INSERT IGNORE INTO users (username, password, full_name, role, avatar_color) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $u[0], $u[1], $u[2], $u[3], $u[4]);
    $stmt->execute();
    $stmt->close();
}

// Projects with colors
$projects = [
    ['Book Tracker', 'Track reading progress and book reviews', '#6c5ce7'],
    ['Study Tracker', 'Monitor study sessions and learning goals', '#00b894'],
    ['Project Tracker', 'Manage project milestones and deliverables', '#387ed1'],
    ['Dhruti Frontend App', 'Frontend development for Dhruti trading platform', '#e17055'],
    ['Meritroot Frontend App', 'Frontend development for Meritroot platform', '#fdcb6e'],
    ['Cash Flow Module', 'Financial cash flow tracking and analytics', '#00cec9'],
    ['Study Content Tracker', 'Organize and track study materials', '#a29bfe'],
    ['Documentation Tracker', 'Manage project documentation and wikis', '#55a3e8'],
    ['Marketing Module', 'Marketing campaigns and analytics', '#e85d75'],
    ['AI / ML Module', 'AI and Machine Learning development module', '#2d3436'],
];

foreach ($projects as $p) {
    $stmt = $conn->prepare("INSERT IGNORE INTO projects (name, description, color, created_by) VALUES (?, ?, ?, 1)");
    $stmt->bind_param("sss", $p[0], $p[1], $p[2]);
    $stmt->execute();
    $stmt->close();
}

// User-Project assignments (from screenshot)
$assignments = [
    // [username, project_name]
    ['nirav', 'Book Tracker'],
    ['nirav', 'Study Tracker'],
    ['amit', 'Project Tracker'], ['nirav', 'Project Tracker'], ['nachiket', 'Project Tracker'],
    ['amit', 'Dhruti Frontend App'], ['nirav', 'Dhruti Frontend App'], ['nachiket', 'Dhruti Frontend App'],
    ['amit', 'Meritroot Frontend App'], ['nirav', 'Meritroot Frontend App'], ['nachiket', 'Meritroot Frontend App'],
    ['nirav', 'Cash Flow Module'], ['nachiket', 'Cash Flow Module'],
    ['amit', 'Study Content Tracker'], ['nirav', 'Study Content Tracker'], ['nachiket', 'Study Content Tracker'],
    ['amit', 'Documentation Tracker'], ['nirav', 'Documentation Tracker'],
    ['amit', 'Marketing Module'],
    ['nirav', 'AI / ML Module'], ['nachiket', 'AI / ML Module'],
];

foreach ($assignments as $a) {
    $conn->query("INSERT IGNORE INTO user_projects (user_id, project_id) 
        SELECT u.id, p.id FROM users u, projects p WHERE u.username='{$a[0]}' AND p.name='{$a[1]}'");
}

// Seed some tasks
$sampleTasks = [
    ['Project Tracker', 'amit', 'Setup database schema', 'Design and implement the MySQL database schema', 'done', 'high', '2026-04-05'],
    ['Project Tracker', 'amit', 'Build login system', 'Implement user authentication with sessions', 'done', 'high', '2026-04-06'],
    ['Project Tracker', 'amit', 'Create dashboard UI', 'Design the main dashboard with task cards', 'in_progress', 'high', '2026-04-08'],
    ['Project Tracker', 'nirav', 'API integration', 'Connect frontend with backend APIs', 'in_progress', 'medium', '2026-04-10'],
    ['Project Tracker', 'nachiket', 'Write unit tests', 'Create unit tests for core modules', 'todo', 'medium', '2026-04-12'],
    ['Dhruti Frontend App', 'amit', 'Design landing page', 'Create modern landing page for Dhruti', 'in_progress', 'high', '2026-04-07'],
    ['Dhruti Frontend App', 'nirav', 'Implement chart components', 'Build reusable chart components', 'todo', 'high', '2026-04-09'],
    ['Dhruti Frontend App', 'nachiket', 'Setup CI/CD pipeline', 'Configure automated build and deployment', 'review', 'medium', '2026-04-11'],
    ['Meritroot Frontend App', 'amit', 'User profile module', 'Build user profile and settings page', 'todo', 'medium', '2026-04-14'],
    ['Meritroot Frontend App', 'nirav', 'Notification system', 'Implement in-app notifications', 'todo', 'low', '2026-04-15'],
    ['Study Content Tracker', 'amit', 'Content categorization', 'Implement tagging and categorization system', 'in_progress', 'medium', '2026-04-10'],
    ['Documentation Tracker', 'amit', 'Markdown editor', 'Integrate markdown editor for documentation', 'todo', 'high', '2026-04-13'],
    ['Documentation Tracker', 'nirav', 'Version control for docs', 'Add versioning support for documents', 'todo', 'medium', '2026-04-16'],
    ['Marketing Module', 'amit', 'Campaign analytics dashboard', 'Build analytics dashboard for marketing campaigns', 'todo', 'high', '2026-04-18'],
    ['AI / ML Module', 'nirav', 'Data preprocessing pipeline', 'Build ETL pipeline for ML data', 'in_progress', 'high', '2026-04-12'],
    ['AI / ML Module', 'nachiket', 'Model training framework', 'Setup model training and evaluation framework', 'todo', 'urgent', '2026-04-14'],
    ['Book Tracker', 'nirav', 'Reading list feature', 'Add wishlist and reading list functionality', 'in_progress', 'low', '2026-04-08'],
    ['Cash Flow Module', 'nirav', 'Expense categories', 'Define and implement expense categories', 'review', 'medium', '2026-04-09'],
    ['Cash Flow Module', 'nachiket', 'Monthly report generator', 'Auto generate monthly financial reports', 'todo', 'high', '2026-04-15'],
];

foreach ($sampleTasks as $t) {
    $conn->query("INSERT IGNORE INTO tasks (project_id, assigned_to, title, description, status, priority, due_date, created_by) 
        SELECT p.id, u.id, '{$t[2]}', '{$t[3]}', '{$t[4]}', '{$t[5]}', '{$t[6]}', 1
        FROM projects p, users u WHERE p.name='{$t[0]}' AND u.username='{$t[1]}'
        AND NOT EXISTS (SELECT 1 FROM tasks WHERE title='{$t[2]}' AND assigned_to=u.id)");
}

echo "<!DOCTYPE html><html><head><title>Setup Complete</title>
<style>
body { font-family: 'Inter', sans-serif; background: #f4f5f7; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
.card { background: white; border-radius: 8px; padding: 40px 48px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); text-align: center; max-width: 480px; }
h1 { color: #387ed1; font-size: 22px; margin-bottom: 8px; }
p { color: #666; font-size: 14px; line-height: 1.6; }
a { display: inline-block; margin-top: 20px; background: #387ed1; color: white; padding: 10px 28px; border-radius: 4px; text-decoration: none; font-size: 14px; }
a:hover { background: #2c6cb5; }
.info { background: #f0f6ff; border-radius: 6px; padding: 16px; margin: 20px 0; text-align: left; font-size: 13px; color: #444; }
.info strong { color: #387ed1; }
</style></head><body>
<div class='card'>
<h1>✓ Setup Complete</h1>
<p>Database, tables, and seed data created successfully.</p>
<div class='info'>
<strong>Login Credentials:</strong><br><br>
<strong>Amit (Admin):</strong> amit / password123<br>
<strong>Nirav:</strong> nirav / password123<br>
<strong>Nachiket:</strong> nachiket / password123
</div>
<a href='index.php'>Go to Login →</a>
</div></body></html>";

$conn->close();
?>
