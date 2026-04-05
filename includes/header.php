<?php
require_once __DIR__ . '/auth.php';
$currentUser = getCurrentUser();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Task Tracker — Track projects and tasks across your team">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' — ' : '' ?>Task Tracker</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>✓</text></svg>">
</head>
<body>

<?php if ($currentUser): ?>
<nav class="navbar">
    <div class="navbar-brand">
        <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect width="32" height="32" rx="6" fill="#387ed1"/>
            <path d="M9 16.5L13.5 21L23 11" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        Task Tracker
    </div>

    <ul class="navbar-nav">
        <li><a href="dashboard.php" class="<?= $currentPage === 'dashboard' ? 'active' : '' ?>">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor"><path d="M1 1h6v6H1V1zm0 8h6v6H1V9zm8-8h6v6H9V1zm0 8h6v6H9V9z" opacity="0.85"/></svg>
            Dashboard
        </a></li>
        <li><a href="projects.php" class="<?= $currentPage === 'projects' ? 'active' : '' ?>">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor"><path d="M1 2a1 1 0 011-1h4l2 2h6a1 1 0 011 1v9a1 1 0 01-1 1H2a1 1 0 01-1-1V2z" opacity="0.85"/></svg>
            Projects
        </a></li>
        <li><a href="tasks.php" class="<?= $currentPage === 'tasks' ? 'active' : '' ?>">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor"><path d="M2 2h12v2H2V2zm0 4h12v2H2V6zm0 4h8v2H2v-2z" opacity="0.85"/></svg>
            My Tasks
        </a></li>
        <?php if ($currentUser['role'] === 'admin'): ?>
        <li><a href="admin.php" class="<?= $currentPage === 'admin' ? 'active' : '' ?>">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor"><path d="M8 0a2 2 0 012 2 2 2 0 01-2 2A2 2 0 016 2 2 2 0 018 0zM4 6h8a1 1 0 011 1v2a5 5 0 01-10 0V7a1 1 0 011-1z" opacity="0.85"/></svg>
            Admin
        </a></li>
        <?php endif; ?>
    </ul>

    <div class="navbar-right">
        <div class="user-menu" onclick="toggleDropdown()" id="userMenu">
            <div class="user-avatar" style="background: <?= $currentUser['avatar_color'] ?>">
                <?= strtoupper(substr($currentUser['full_name'], 0, 1)) ?>
            </div>
            <div>
                <div class="user-name"><?= sanitize($currentUser['full_name']) ?></div>
                <div class="user-role"><?= ucfirst($currentUser['role']) ?></div>
            </div>
            <svg width="10" height="10" viewBox="0 0 10 10" fill="#888"><path d="M5 7L1 3h8z"/></svg>

            <div class="dropdown-menu" id="dropdownMenu">
                <a href="profile.php">
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor"><path d="M8 0a4 4 0 110 8A4 4 0 018 0zm-6 14c0-3 2.7-5 6-5s6 2 6 5v1H2v-1z"/></svg>
                    Profile
                </a>
                <div class="divider"></div>
                <a href="logout.php" style="color: var(--danger);">
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor"><path d="M6 2v2H3v8h3v2H1V2h5zm4.3 3.3L13.6 8l-3.3 2.7V9H5V7h5.6V5.3z"/></svg>
                    Logout
                </a>
            </div>
        </div>
    </div>
</nav>
<?php endif; ?>

<div class="toast-container" id="toastContainer"></div>

<main class="main-content">
