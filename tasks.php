<?php
$pageTitle = 'My Tasks';
require_once 'includes/auth.php';
requireLogin();
$user = getCurrentUser();
$db = getDB();
$uid = $user['id'];

// Filter params
$filterStatus = $_GET['status'] ?? 'all';
$filterProject = (int)($_GET['project'] ?? 0);

$where = "WHERE t.assigned_to = $uid";
if ($filterStatus !== 'all') {
    $where .= " AND t.status = '" . $db->real_escape_string($filterStatus) . "'";
}
if ($filterProject) {
    $where .= " AND t.project_id = $filterProject";
}

$tasks = $db->query("
    SELECT t.*, p.name as project_name, p.color as project_color 
    FROM tasks t 
    INNER JOIN projects p ON t.project_id = p.id 
    $where
    ORDER BY 
        CASE t.status WHEN 'in_progress' THEN 1 WHEN 'todo' THEN 2 WHEN 'review' THEN 3 ELSE 4 END,
        CASE t.priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END,
        t.due_date ASC
");

// User projects for filter
$userProjects = $db->query("SELECT p.id, p.name FROM projects p INNER JOIN user_projects up ON p.id=up.project_id WHERE up.user_id=$uid ORDER BY p.name");

require_once 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>My Tasks</h1>
        <div class="subtitle"><?= $tasks->num_rows ?> tasks total</div>
    </div>
</div>

<!-- Filters -->
<div class="tasks-container" style="margin-bottom:16px;">
    <div class="tasks-header">
        <div class="tasks-filters">
            <a href="tasks.php" class="filter-btn <?= $filterStatus === 'all' ? 'active' : '' ?>">All</a>
            <a href="tasks.php?status=todo" class="filter-btn <?= $filterStatus === 'todo' ? 'active' : '' ?>">To Do</a>
            <a href="tasks.php?status=in_progress" class="filter-btn <?= $filterStatus === 'in_progress' ? 'active' : '' ?>">In Progress</a>
            <a href="tasks.php?status=review" class="filter-btn <?= $filterStatus === 'review' ? 'active' : '' ?>">Review</a>
            <a href="tasks.php?status=done" class="filter-btn <?= $filterStatus === 'done' ? 'active' : '' ?>">Done</a>
        </div>
        <div class="tasks-filters">
            <select class="form-control" style="width:auto;font-size:12px;padding:6px 28px 6px 10px;" onchange="filterByProject(this.value)">
                <option value="0">All Projects</option>
                <?php while ($p = $userProjects->fetch_assoc()): ?>
                <option value="<?= $p['id'] ?>" <?= $filterProject == $p['id'] ? 'selected' : '' ?>><?= sanitize($p['name']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
    </div>
</div>

<!-- Task List -->
<div class="tasks-container">
    <?php if ($tasks->num_rows === 0): ?>
    <div class="empty-state">
        <svg viewBox="0 0 48 48" fill="var(--text-light)"><path d="M24 4C12.95 4 4 12.95 4 24s8.95 20 20 20 20-8.95 20-20S35.05 4 24 4zm-4 28l-8-8 2.83-2.83L20 26.34l13.17-13.17L36 16 20 32z"/></svg>
        <p>No tasks found for this filter.</p>
    </div>
    <?php else: ?>
    <?php while ($task = $tasks->fetch_assoc()): 
        $isOverdue = $task['due_date'] && strtotime($task['due_date']) < time() && $task['status'] !== 'done';
    ?>
    <div class="task-item">
        <div class="task-checkbox <?= $task['status'] === 'done' ? 'checked' : '' ?>"
             onclick="toggleDone(<?= $task['id'] ?>, '<?= $task['status'] ?>')"></div>
        <div class="task-info">
            <div class="task-title <?= $task['status'] === 'done' ? 'completed' : '' ?>"><?= sanitize($task['title']) ?></div>
            <div class="task-meta">
                <span class="project-tag" style="background: <?= $task['project_color'] ?>20; color: <?= $task['project_color'] ?>"><?= sanitize($task['project_name']) ?></span>
                <span class="badge badge-<?= $task['priority'] ?>"><?= ucfirst($task['priority']) ?></span>
                <?php if ($task['due_date']): ?>
                <span style="<?= $isOverdue ? 'color:var(--danger);font-weight:600;' : '' ?>">
                    📅 <?= date('M j, Y', strtotime($task['due_date'])) ?>
                    <?= $isOverdue ? '(overdue)' : '' ?>
                </span>
                <?php endif; ?>
            </div>
        </div>
        <div class="task-actions">
            <select class="status-select" onchange="updateTaskStatus(<?= $task['id'] ?>, this.value)">
                <option value="todo" <?= $task['status']==='todo'?'selected':'' ?>>To Do</option>
                <option value="in_progress" <?= $task['status']==='in_progress'?'selected':'' ?>>In Progress</option>
                <option value="review" <?= $task['status']==='review'?'selected':'' ?>>Review</option>
                <option value="done" <?= $task['status']==='done'?'selected':'' ?>>Done</option>
            </select>
            <button class="btn-icon" onclick="deleteTaskConfirm(<?= $task['id'] ?>)" title="Delete">
                <svg width="14" height="14" viewBox="0 0 14 14" fill="currentColor"><path d="M5 1V0h4v1h4v2H1V1h4zM2 4h10l-.7 9.1a1 1 0 01-1 .9H3.7a1 1 0 01-1-.9L2 4z"/></svg>
            </button>
        </div>
    </div>
    <?php endwhile; ?>
    <?php endif; ?>
</div>

<script>
function filterByProject(projectId) {
    const status = '<?= $filterStatus ?>';
    let url = 'tasks.php?';
    if (status !== 'all') url += 'status=' + status + '&';
    if (projectId > 0) url += 'project=' + projectId;
    window.location.href = url;
}

async function updateTaskStatus(taskId, status) {
    const res = await apiCall('api/task_update.php', { task_id: taskId, status: status });
    if (res.success) {
        showToast('Task updated');
        setTimeout(() => location.reload(), 600);
    } else showToast(res.message || 'Error', 'error');
}

async function toggleDone(taskId, currentStatus) {
    const newStatus = currentStatus === 'done' ? 'todo' : 'done';
    await updateTaskStatus(taskId, newStatus);
}

async function deleteTaskConfirm(taskId) {
    if (!confirm('Delete this task?')) return;
    const res = await apiCall('api/task_delete.php', { task_id: taskId });
    if (res.success) {
        showToast('Task deleted');
        setTimeout(() => location.reload(), 600);
    } else showToast(res.message || 'Error', 'error');
}
</script>

<?php require_once 'includes/footer.php'; ?>
