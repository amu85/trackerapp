<?php
$pageTitle = 'Dashboard';
require_once 'includes/auth.php';
requireLogin();
$user = getCurrentUser();
$db = getDB();
$uid = $user['id'];

// Get task counts for current user
$stats = ['todo' => 0, 'in_progress' => 0, 'review' => 0, 'done' => 0];
$result = $db->query("SELECT status, COUNT(*) as cnt FROM tasks WHERE assigned_to = $uid GROUP BY status");
while ($row = $result->fetch_assoc()) {
    $stats[$row['status']] = (int)$row['cnt'];
}
$totalTasks = array_sum($stats);

// Get user's projects with task counts
$projects = $db->query("
    SELECT p.*, 
        COUNT(t.id) as total_tasks,
        SUM(CASE WHEN t.status = 'done' THEN 1 ELSE 0 END) as done_tasks,
        SUM(CASE WHEN t.status = 'in_progress' THEN 1 ELSE 0 END) as progress_tasks
    FROM projects p
    INNER JOIN user_projects up ON p.id = up.project_id AND up.user_id = $uid
    LEFT JOIN tasks t ON t.project_id = p.id AND t.assigned_to = $uid
    GROUP BY p.id
    ORDER BY p.name ASC
");

// Get recent tasks
$recentTasks = $db->query("
    SELECT t.*, p.name as project_name, p.color as project_color 
    FROM tasks t 
    INNER JOIN projects p ON t.project_id = p.id 
    WHERE t.assigned_to = $uid AND t.status != 'done'
    ORDER BY 
        CASE t.priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END,
        t.due_date ASC
    LIMIT 8
");

// Get recent activity
$activities = $db->query("
    SELECT al.*, u.full_name, u.avatar_color, t.title as task_title
    FROM activity_log al
    INNER JOIN users u ON al.user_id = u.id
    LEFT JOIN tasks t ON al.task_id = t.id
    WHERE al.user_id = $uid
    ORDER BY al.created_at DESC LIMIT 10
");

// Get project members for cards
function getProjectMembers($db, $projectId) {
    $result = $db->query("SELECT u.full_name, u.avatar_color FROM users u INNER JOIN user_projects up ON u.id = up.user_id WHERE up.project_id = $projectId");
    $members = [];
    while ($row = $result->fetch_assoc()) $members[] = $row;
    return $members;
}

require_once 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Welcome back, <?= sanitize($user['full_name']) ?></h1>
        <div class="subtitle">Here's an overview of your projects and tasks</div>
    </div>
    <button class="btn btn-primary" onclick="openModal('newTaskModal')">
        <svg width="14" height="14" viewBox="0 0 14 14" fill="white"><path d="M7 1v12M1 7h12" stroke="white" stroke-width="2" stroke-linecap="round"/></svg>
        New Task
    </button>
</div>

<!-- Stats Row -->
<div class="stats-row">
    <div class="stat-card stat-todo">
        <div class="stat-label">To Do</div>
        <div class="stat-value"><?= $stats['todo'] ?></div>
        <div class="stat-detail">tasks pending</div>
    </div>
    <div class="stat-card stat-progress">
        <div class="stat-label">In Progress</div>
        <div class="stat-value"><?= $stats['in_progress'] ?></div>
        <div class="stat-detail">tasks active</div>
    </div>
    <div class="stat-card stat-review">
        <div class="stat-label">In Review</div>
        <div class="stat-value"><?= $stats['review'] ?></div>
        <div class="stat-detail">awaiting review</div>
    </div>
    <div class="stat-card stat-done">
        <div class="stat-label">Completed</div>
        <div class="stat-value"><?= $stats['done'] ?></div>
        <div class="stat-detail"><?= $totalTasks > 0 ? round(($stats['done'] / $totalTasks) * 100) : 0 ?>% of total</div>
    </div>
</div>

<!-- My Projects -->
<div class="section-title">
    <svg width="16" height="16" viewBox="0 0 16 16" fill="var(--primary)"><path d="M1 2a1 1 0 011-1h4l2 2h6a1 1 0 011 1v9a1 1 0 01-1 1H2a1 1 0 01-1-1V2z"/></svg>
    My Projects
</div>
<div class="projects-grid">
    <?php while ($proj = $projects->fetch_assoc()): 
        $total = (int)$proj['total_tasks'];
        $done = (int)$proj['done_tasks'];
        $pct = $total > 0 ? round(($done / $total) * 100) : 0;
        $members = getProjectMembers($db, $proj['id']);
    ?>
    <div class="project-card" style="--project-color: <?= $proj['color'] ?>" onclick="window.location.href='project.php?id=<?= $proj['id'] ?>'">
        <div class="project-header">
            <div class="project-name"><?= sanitize($proj['name']) ?></div>
            <span class="badge badge-<?= $pct === 100 ? 'done' : ($pct > 0 ? 'in_progress' : 'todo') ?>"><?= $pct ?>%</span>
        </div>
        <div class="project-desc"><?= sanitize($proj['description'] ?? '') ?></div>
        <div class="project-stats">
            <div class="project-stat">
                <div class="project-stat-value"><?= $total ?></div>
                <div class="project-stat-label">Tasks</div>
            </div>
            <div class="project-stat">
                <div class="project-stat-value"><?= $done ?></div>
                <div class="project-stat-label">Done</div>
            </div>
            <div class="project-stat">
                <div class="project-stat-value"><?= (int)$proj['progress_tasks'] ?></div>
                <div class="project-stat-label">Active</div>
            </div>
        </div>
        <div class="progress-bar"><div class="progress-fill" style="width: <?= $pct ?>%"></div></div>
        <div class="progress-text"><?= $pct ?>% complete</div>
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

<!-- Upcoming Tasks -->
<div class="section-title mt-24">
    <svg width="16" height="16" viewBox="0 0 16 16" fill="var(--primary)"><path d="M2 2h12v2H2V2zm0 4h12v2H2V6zm0 4h8v2H2v-2z"/></svg>
    Upcoming Tasks
</div>
<div class="tasks-container">
    <?php if ($recentTasks->num_rows === 0): ?>
    <div class="empty-state">
        <svg viewBox="0 0 48 48" fill="var(--text-light)"><path d="M24 4C12.95 4 4 12.95 4 24s8.95 20 20 20 20-8.95 20-20S35.05 4 24 4zm0 36c-8.84 0-16-7.16-16-16S15.16 8 24 8s16 7.16 16 16-7.16 16-16 16zm-2-22h4v10h-4V18zm0 14h4v4h-4v-4z"/></svg>
        <p>All caught up! No pending tasks.</p>
    </div>
    <?php else: ?>
    <?php while ($task = $recentTasks->fetch_assoc()): 
        $isOverdue = $task['due_date'] && strtotime($task['due_date']) < time();
    ?>
    <div class="task-item">
        <div class="task-checkbox <?= $task['status'] === 'done' ? 'checked' : '' ?>" 
             onclick="event.stopPropagation(); updateTaskStatus(<?= $task['id'] ?>, 'done')"></div>
        <div class="task-info">
            <div class="task-title <?= $task['status'] === 'done' ? 'completed' : '' ?>"><?= sanitize($task['title']) ?></div>
            <div class="task-meta">
                <span class="project-tag" style="background: <?= $task['project_color'] ?>20; color: <?= $task['project_color'] ?>"><?= sanitize($task['project_name']) ?></span>
                <span class="badge badge-<?= $task['priority'] ?>"><?= ucfirst($task['priority']) ?></span>
                <?php if ($task['due_date']): ?>
                <span class="<?= $isOverdue ? 'text-danger' : '' ?>" style="<?= $isOverdue ? 'color:var(--danger)' : '' ?>">
                    📅 <?= date('M j', strtotime($task['due_date'])) ?>
                </span>
                <?php endif; ?>
            </div>
        </div>
        <div class="task-actions">
            <select class="status-select" onchange="updateTaskStatus(<?= $task['id'] ?>, this.value)" id="status-<?= $task['id'] ?>">
                <option value="todo" <?= $task['status']==='todo'?'selected':'' ?>>To Do</option>
                <option value="in_progress" <?= $task['status']==='in_progress'?'selected':'' ?>>In Progress</option>
                <option value="review" <?= $task['status']==='review'?'selected':'' ?>>Review</option>
                <option value="done" <?= $task['status']==='done'?'selected':'' ?>>Done</option>
            </select>
        </div>
    </div>
    <?php endwhile; ?>
    <?php endif; ?>
</div>

<!-- New Task Modal -->
<div class="modal-backdrop" id="newTaskModal">
    <div class="modal">
        <div class="modal-header">
            <h3>Create New Task</h3>
            <button class="modal-close" onclick="closeModal('newTaskModal')">✕</button>
        </div>
        <form method="POST" action="api/task_create.php" id="newTaskForm">
            <div class="modal-body">
                <div class="form-group">
                    <label for="taskTitle">Task Title</label>
                    <input type="text" name="title" id="taskTitle" class="form-control" placeholder="What needs to be done?" required>
                </div>
                <div class="form-group">
                    <label for="taskDesc">Description</label>
                    <textarea name="description" id="taskDesc" class="form-control" placeholder="Add details..."></textarea>
                </div>
                <div class="form-group">
                    <label for="taskProject">Project</label>
                    <select name="project_id" id="taskProject" class="form-control" required>
                        <option value="">Select project</option>
                        <?php
                        $userProjects = $db->query("SELECT p.id, p.name FROM projects p INNER JOIN user_projects up ON p.id = up.project_id WHERE up.user_id = $uid ORDER BY p.name");
                        while ($p = $userProjects->fetch_assoc()):
                        ?>
                        <option value="<?= $p['id'] ?>"><?= sanitize($p['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px;">
                    <div class="form-group">
                        <label for="taskPriority">Priority</label>
                        <select name="priority" id="taskPriority" class="form-control">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="taskDue">Due Date</label>
                        <input type="date" name="due_date" id="taskDue" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('newTaskModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Task</button>
            </div>
        </form>
    </div>
</div>

<script>
async function updateTaskStatus(taskId, status) {
    const res = await apiCall('api/task_update.php', { task_id: taskId, status: status });
    if (res.success) {
        showToast('Task updated successfully');
        setTimeout(() => location.reload(), 800);
    } else {
        showToast(res.message || 'Failed to update task', 'error');
    }
}

document.getElementById('newTaskForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());
    const res = await apiCall('api/task_create.php', data);
    if (res.success) {
        showToast('Task created successfully');
        closeModal('newTaskModal');
        setTimeout(() => location.reload(), 800);
    } else {
        showToast(res.message || 'Failed to create task', 'error');
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
