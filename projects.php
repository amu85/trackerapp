<?php
$pageTitle = 'Projects';
require_once 'includes/auth.php';
requireLogin();
$user = getCurrentUser();
$db = getDB();
$uid = $user['id'];

// Get all projects assigned to user
$projects = $db->query("
    SELECT p.*, 
        COUNT(t.id) as total_tasks,
        SUM(CASE WHEN t.status = 'done' THEN 1 ELSE 0 END) as done_tasks,
        SUM(CASE WHEN t.status = 'in_progress' THEN 1 ELSE 0 END) as progress_tasks,
        SUM(CASE WHEN t.status = 'todo' THEN 1 ELSE 0 END) as todo_tasks,
        SUM(CASE WHEN t.status = 'review' THEN 1 ELSE 0 END) as review_tasks
    FROM projects p
    INNER JOIN user_projects up ON p.id = up.project_id AND up.user_id = $uid
    LEFT JOIN tasks t ON t.project_id = p.id AND t.assigned_to = $uid
    GROUP BY p.id
    ORDER BY p.name ASC
");

function getProjectMembers2($db, $projectId) {
    $result = $db->query("SELECT u.full_name, u.avatar_color FROM users u INNER JOIN user_projects up ON u.id = up.user_id WHERE up.project_id = $projectId");
    $members = [];
    while ($row = $result->fetch_assoc()) $members[] = $row;
    return $members;
}

require_once 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>My Projects</h1>
        <div class="subtitle"><?= $projects->num_rows ?> projects assigned to you</div>
    </div>
</div>

<div class="projects-grid">
    <?php while ($proj = $projects->fetch_assoc()): 
        $total = (int)$proj['total_tasks'];
        $done = (int)$proj['done_tasks'];
        $pct = $total > 0 ? round(($done / $total) * 100) : 0;
        $members = getProjectMembers2($db, $proj['id']);
    ?>
    <div class="project-card" style="--project-color: <?= $proj['color'] ?>" onclick="window.location.href='project.php?id=<?= $proj['id'] ?>'">
        <div class="project-header">
            <div class="project-name"><?= sanitize($proj['name']) ?></div>
            <span class="badge badge-<?= $pct === 100 ? 'done' : ($pct > 0 ? 'in_progress' : 'todo') ?>"><?= $pct ?>%</span>
        </div>
        <div class="project-desc"><?= sanitize($proj['description'] ?? '') ?></div>

        <div style="display:flex; gap:12px; margin-bottom:14px;">
            <div style="flex:1; text-align:center; padding:8px; background:var(--primary-bg); border-radius:6px;">
                <div style="font-size:16px; font-weight:700; color:var(--text-muted);"><?= $proj['todo_tasks'] ?? 0 ?></div>
                <div style="font-size:10px; color:var(--text-muted); text-transform:uppercase;">To Do</div>
            </div>
            <div style="flex:1; text-align:center; padding:8px; background:var(--info-bg); border-radius:6px;">
                <div style="font-size:16px; font-weight:700; color:var(--primary);"><?= $proj['progress_tasks'] ?? 0 ?></div>
                <div style="font-size:10px; color:var(--primary); text-transform:uppercase;">Active</div>
            </div>
            <div style="flex:1; text-align:center; padding:8px; background:var(--warning-bg); border-radius:6px;">
                <div style="font-size:16px; font-weight:700; color:var(--warning);"><?= $proj['review_tasks'] ?? 0 ?></div>
                <div style="font-size:10px; color:var(--warning); text-transform:uppercase;">Review</div>
            </div>
            <div style="flex:1; text-align:center; padding:8px; background:var(--success-bg); border-radius:6px;">
                <div style="font-size:16px; font-weight:700; color:var(--success);"><?= $done ?></div>
                <div style="font-size:10px; color:var(--success); text-transform:uppercase;">Done</div>
            </div>
        </div>

        <div class="progress-bar"><div class="progress-fill" style="width: <?= $pct ?>%"></div></div>
        <div class="progress-text"><?= $done ?> of <?= $total ?> tasks complete</div>

        <div class="members-row">
            <?php foreach ($members as $m): ?>
            <div class="member-avatar" style="background: <?= $m['avatar_color'] ?>" title="<?= sanitize($m['full_name']) ?>">
                <?= strtoupper(substr($m['full_name'], 0, 1)) ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
