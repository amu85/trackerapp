<?php
$pageTitle = 'Profile';
require_once 'includes/auth.php';
requireLogin();
$user = getCurrentUser();
$db = getDB();
$uid = $user['id'];

// Handle password change
$msg = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPass = $_POST['current_password'] ?? '';
    $newPass = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';
    
    if (empty($currentPass) || empty($newPass)) {
        $error = 'All fields are required.';
    } elseif ($newPass !== $confirmPass) {
        $error = 'New passwords do not match.';
    } elseif (strlen($newPass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $uid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        
        if (password_verify($currentPass, $row['password'])) {
            $hashed = password_hash($newPass, PASSWORD_DEFAULT);
            $db->query("UPDATE users SET password = '$hashed' WHERE id = $uid");
            $msg = 'Password updated successfully.';
        } else {
            $error = 'Current password is incorrect.';
        }
    }
}

// Stats
$stats = $db->query("SELECT 
    COUNT(*) as total,
    SUM(status='done') as done,
    SUM(status='in_progress') as active,
    (SELECT COUNT(*) FROM user_projects WHERE user_id=$uid) as projects
    FROM tasks WHERE assigned_to=$uid")->fetch_assoc();

require_once 'includes/header.php';
?>

<div class="page-header">
    <h1>Profile</h1>
</div>

<div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px;">
    <!-- Profile Info -->
    <div class="tasks-container" style="padding:24px;">
        <div style="display:flex;align-items:center;gap:16px;margin-bottom:24px;">
            <div class="user-avatar" style="background:<?= $user['avatar_color'] ?>;width:56px;height:56px;font-size:22px;">
                <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
            </div>
            <div>
                <div style="font-size:18px;font-weight:600;color:var(--text-dark);"><?= sanitize($user['full_name']) ?></div>
                <div style="font-size:13px;color:var(--text-muted);">@<?= sanitize($user['username']) ?> · <?= ucfirst($user['role']) ?></div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;">
            <div style="text-align:center;padding:16px;background:var(--primary-bg);border-radius:8px;">
                <div style="font-size:22px;font-weight:700;color:var(--primary);"><?= $stats['projects'] ?></div>
                <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;">Projects</div>
            </div>
            <div style="text-align:center;padding:16px;background:var(--info-bg);border-radius:8px;">
                <div style="font-size:22px;font-weight:700;color:var(--info);"><?= $stats['total'] ?></div>
                <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;">Total Tasks</div>
            </div>
            <div style="text-align:center;padding:16px;background:var(--success-bg);border-radius:8px;">
                <div style="font-size:22px;font-weight:700;color:var(--success);"><?= $stats['done'] ?></div>
                <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;">Completed</div>
            </div>
        </div>
    </div>

    <!-- Change Password -->
    <div class="tasks-container" style="padding:24px;">
        <h2 style="font-size:15px;font-weight:600;margin-bottom:20px;">Change Password</h2>
        
        <?php if ($msg): ?>
        <div style="background:var(--success-bg);color:var(--success);padding:10px;border-radius:6px;margin-bottom:16px;font-size:13px;">✓ <?= $msg ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div style="background:var(--danger-bg);color:var(--danger);padding:10px;border-radius:6px;margin-bottom:16px;font-size:13px;">✕ <?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Current Password</label>
                <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" class="form-control" required minlength="6">
            </div>
            <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">Update Password</button>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
