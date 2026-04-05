<?php
$pageTitle = 'Project Detail';
require_once 'includes/auth.php';
requireLogin();
$user = getCurrentUser();
$db = getDB();
$uid = $user['id'];

$projectId = (int)($_GET['id'] ?? 0);
if (!$projectId) { header('Location: projects.php'); exit; }

// Verify user has access
$access = $db->query("SELECT 1 FROM user_projects WHERE user_id=$uid AND project_id=$projectId");
if ($access->num_rows === 0) { header('Location: projects.php'); exit; }

// Get project
$project = $db->query("SELECT * FROM projects WHERE id=$projectId")->fetch_assoc();
if (!$project) { header('Location: projects.php'); exit; }

// Get all members of this project
$members = $db->query("SELECT u.id, u.full_name, u.avatar_color FROM users u INNER JOIN user_projects up ON u.id = up.user_id WHERE up.project_id = $projectId ORDER BY u.full_name");

// Get all tasks for this project (for current user, or all if admin)
$isAdmin = $user['role'] === 'admin';
$taskQuery = "SELECT t.*, u.full_name as assignee_name, u.avatar_color as assignee_color 
              FROM tasks t 
              INNER JOIN users u ON t.assigned_to = u.id 
              WHERE t.project_id = $projectId";
if (!$isAdmin) {
    $taskQuery .= " AND t.assigned_to = $uid";
}
$taskQuery .= " ORDER BY CASE t.priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END, t.due_date ASC";

$allTasks = $db->query($taskQuery);
$tasksByStatus = ['todo' => [], 'in_progress' => [], 'review' => [], 'done' => []];
while ($t = $allTasks->fetch_assoc()) {
    $tasksByStatus[$t['status']][] = $t;
}

$pageTitle = $project['name'];
require_once 'includes/header.php';
?>

<div class="page-header">
    <div>
        <div style="display:flex; align-items:center; gap:10px; margin-bottom:4px;">
            <a href="projects.php" style="color:var(--text-muted);font-size:13px;">← Projects</a>
            <span style="color:var(--text-light)">/</span>
        </div>
        <h1 style="display:flex; align-items:center; gap:10px;">
            <span style="width:12px;height:12px;border-radius:3px;background:<?= $project['color'] ?>;display:inline-block;"></span>
            <?= sanitize($project['name']) ?>
        </h1>
        <div class="subtitle"><?= sanitize($project['description'] ?? '') ?></div>
    </div>
    <button class="btn btn-primary" onclick="openModal('newTaskModal')">
        <svg width="14" height="14" viewBox="0 0 14 14" fill="white"><path d="M7 1v12M1 7h12" stroke="white" stroke-width="2" stroke-linecap="round"/></svg>
        Add Task
    </button>
</div>

<!-- Kanban Board -->
<div class="kanban-board">
    <?php 
    $statusLabels = ['todo' => 'To Do', 'in_progress' => 'In Progress', 'review' => 'In Review', 'done' => 'Done'];
    foreach ($statusLabels as $status => $label):
        $tasks = $tasksByStatus[$status];
    ?>
    <div class="kanban-column">
        <div class="kanban-column-header">
            <span><?= $label ?></span>
            <span class="count"><?= count($tasks) ?></span>
        </div>
        <div class="kanban-cards">
            <?php foreach ($tasks as $task): 
                $isOverdue = $task['due_date'] && strtotime($task['due_date']) < time() && $task['status'] !== 'done';
            ?>
            <div class="kanban-card" onclick="openEditTask(<?= htmlspecialchars(json_encode($task)) ?>)">
                <div style="display:flex;align-items:center;gap:6px;margin-bottom:6px;">
                    <span class="badge badge-<?= $task['priority'] ?>"><?= ucfirst($task['priority']) ?></span>
                </div>
                <div class="card-title"><?= sanitize($task['title']) ?></div>
                <div class="card-meta">
                    <div style="display:flex;align-items:center;gap:4px;">
                        <div class="member-avatar" style="background:<?= $task['assignee_color'] ?>;width:20px;height:20px;font-size:8px;border:none;margin:0;">
                            <?= strtoupper(substr($task['assignee_name'], 0, 1)) ?>
                        </div>
                        <span><?= sanitize($task['assignee_name']) ?></span>
                    </div>
                    <?php if ($task['due_date']): ?>
                    <span class="card-due <?= $isOverdue ? 'overdue' : '' ?>">
                        📅 <?= date('M j', strtotime($task['due_date'])) ?>
                    </span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if (empty($tasks)): ?>
            <div style="text-align:center;padding:24px 12px;color:var(--text-light);font-size:12px;">
                No tasks
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- New Task Modal -->
<div class="modal-backdrop" id="newTaskModal">
    <div class="modal">
        <div class="modal-header">
            <h3>Add Task to <?= sanitize($project['name']) ?></h3>
            <button class="modal-close" onclick="closeModal('newTaskModal')">✕</button>
        </div>
        <form id="newTaskForm">
            <input type="hidden" name="project_id" value="<?= $projectId ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label for="taskTitle">Task Title</label>
                    <input type="text" name="title" id="taskTitle" class="form-control" placeholder="What needs to be done?" required>
                </div>
                <div class="form-group">
                    <label for="taskDesc">Description</label>
                    <textarea name="description" id="taskDesc" class="form-control" placeholder="Add details..."></textarea>
                </div>
                <?php if ($isAdmin): ?>
                <div class="form-group">
                    <label for="taskAssignee">Assign To</label>
                    <select name="assigned_to" id="taskAssignee" class="form-control">
                        <?php 
                        $members->data_seek(0);
                        while ($m = $members->fetch_assoc()): ?>
                        <option value="<?= $m['id'] ?>" <?= $m['id'] == $uid ? 'selected' : '' ?>><?= sanitize($m['full_name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <?php endif; ?>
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

<!-- Edit Task Modal -->
<div class="modal-backdrop" id="editTaskModal">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Task</h3>
            <button class="modal-close" onclick="closeModal('editTaskModal')">✕</button>
        </div>
        <form id="editTaskForm">
            <input type="hidden" name="task_id" id="editTaskId">
            <div class="modal-body">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" id="editTitle" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="editDesc" class="form-control"></textarea>
                </div>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px;">
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" id="editStatus" class="form-control">
                            <option value="todo">To Do</option>
                            <option value="in_progress">In Progress</option>
                            <option value="review">In Review</option>
                            <option value="done">Done</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Priority</label>
                        <select name="priority" id="editPriority" class="form-control">
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Due Date</label>
                    <input type="date" name="due_date" id="editDue" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger btn-sm" onclick="deleteTask()" id="deleteTaskBtn">Delete</button>
                <div style="flex:1"></div>
                <button type="button" class="btn btn-outline" onclick="closeModal('editTaskModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('newTaskForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(this).entries());
    const res = await apiCall('api/task_create.php', data);
    if (res.success) {
        showToast('Task created');
        setTimeout(() => location.reload(), 600);
    } else showToast(res.message || 'Error', 'error');
});

function openEditTask(task) {
    document.getElementById('editTaskId').value = task.id;
    document.getElementById('editTitle').value = task.title;
    document.getElementById('editDesc').value = task.description || '';
    document.getElementById('editStatus').value = task.status;
    document.getElementById('editPriority').value = task.priority;
    document.getElementById('editDue').value = task.due_date || '';
    openModal('editTaskModal');
}

document.getElementById('editTaskForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(this).entries());
    data.action = 'update_full';
    const res = await apiCall('api/task_update.php', data);
    if (res.success) {
        showToast('Task updated');
        setTimeout(() => location.reload(), 600);
    } else showToast(res.message || 'Error', 'error');
});

async function deleteTask() {
    if (!confirm('Are you sure you want to delete this task?')) return;
    const taskId = document.getElementById('editTaskId').value;
    const res = await apiCall('api/task_delete.php', { task_id: taskId });
    if (res.success) {
        showToast('Task deleted');
        setTimeout(() => location.reload(), 600);
    } else showToast(res.message || 'Error', 'error');
}
</script>

<?php require_once 'includes/footer.php'; ?>
