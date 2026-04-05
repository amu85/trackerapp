<?php
$pageTitle = 'Admin Panel';
require_once 'includes/auth.php';
requireAdmin();
$user = getCurrentUser();
$db = getDB();

// Get all users
$users = $db->query("SELECT u.*, 
    (SELECT COUNT(*) FROM tasks WHERE assigned_to=u.id) as task_count,
    (SELECT COUNT(*) FROM tasks WHERE assigned_to=u.id AND status='done') as done_count
    FROM users u ORDER BY u.full_name");

// Get all projects
$allProjects = $db->query("SELECT p.*, 
    (SELECT COUNT(*) FROM tasks WHERE project_id=p.id) as task_count,
    (SELECT COUNT(*) FROM user_projects WHERE project_id=p.id) as member_count
    FROM projects p ORDER BY p.name");

// Get all assignments for the matrix
$assignmentMatrix = [];
$assignResult = $db->query("SELECT user_id, project_id FROM user_projects");
while ($a = $assignResult->fetch_assoc()) {
    $assignmentMatrix[$a['user_id']][$a['project_id']] = true;
}

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_user') {
        $username = trim($_POST['username'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $password = password_hash($_POST['password'] ?? 'password123', PASSWORD_DEFAULT);
        $role = $_POST['role'] ?? 'member';
        $colors = ['#387ed1','#e85d75','#26a69a','#6c5ce7','#e17055','#00b894','#fdcb6e'];
        $color = $colors[array_rand($colors)];
        
        $stmt = $db->prepare("INSERT INTO users (username, password, full_name, role, avatar_color) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $username, $password, $fullName, $role, $color);
        if ($stmt->execute()) {
            header('Location: admin.php?msg=User added successfully');
        } else {
            header('Location: admin.php?error=Username already exists');
        }
        exit;
    }
    
    if ($action === 'add_project') {
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $color = $_POST['color'] ?? '#387ed1';
        
        $stmt = $db->prepare("INSERT INTO projects (name, description, color, created_by) VALUES (?, ?, ?, ?)");
        $uid = $user['id'];
        $stmt->bind_param("sssi", $name, $desc, $color, $uid);
        if ($stmt->execute()) {
            header('Location: admin.php?msg=Project created');
        }
        exit;
    }

    if ($action === 'toggle_assignment') {
        $userId = (int)$_POST['user_id'];
        $projectId = (int)$_POST['project_id'];
        $assigned = (int)$_POST['assigned'];
        
        if ($assigned) {
            $db->query("INSERT IGNORE INTO user_projects (user_id, project_id) VALUES ($userId, $projectId)");
        } else {
            $db->query("DELETE FROM user_projects WHERE user_id=$userId AND project_id=$projectId");
        }
        echo json_encode(['success' => true]);
        exit;
    }
}

require_once 'includes/header.php';
$msg = $_GET['msg'] ?? '';
$error = $_GET['error'] ?? '';
?>

<?php if ($msg): ?>
<div style="background:var(--success-bg);color:var(--success);padding:10px 16px;border-radius:6px;margin-bottom:16px;font-size:13px;">✓ <?= sanitize($msg) ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div style="background:var(--danger-bg);color:var(--danger);padding:10px 16px;border-radius:6px;margin-bottom:16px;font-size:13px;">✕ <?= sanitize($error) ?></div>
<?php endif; ?>

<div class="page-header">
    <div>
        <h1>Admin Panel</h1>
        <div class="subtitle">Manage users, projects, and assignments</div>
    </div>
</div>

<!-- Tabs -->
<div class="tabs">
    <div class="tab-item active" onclick="showTab('users')">Users</div>
    <div class="tab-item" onclick="showTab('projects')">Projects</div>
    <div class="tab-item" onclick="showTab('assignments')">Assignments</div>
</div>

<!-- Users Tab -->
<div id="tab-users" class="tab-content">
    <div style="margin-bottom:16px;">
        <button class="btn btn-primary" onclick="openModal('addUserModal')">+ Add User</button>
    </div>
    <div class="tasks-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Tasks</th>
                    <th>Completed</th>
                    <th>Progress</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($u = $users->fetch_assoc()): 
                    $pct = $u['task_count'] > 0 ? round(($u['done_count'] / $u['task_count']) * 100) : 0;
                ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div class="user-avatar" style="background:<?= $u['avatar_color'] ?>;width:30px;height:30px;font-size:12px;">
                                <?= strtoupper(substr($u['full_name'], 0, 1)) ?>
                            </div>
                            <strong><?= sanitize($u['full_name']) ?></strong>
                        </div>
                    </td>
                    <td><?= sanitize($u['username']) ?></td>
                    <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-in_progress' : 'badge-todo' ?>"><?= ucfirst($u['role']) ?></span></td>
                    <td><?= $u['task_count'] ?></td>
                    <td><?= $u['done_count'] ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div class="progress-bar" style="width:80px;"><div class="progress-fill" style="width:<?= $pct ?>%"></div></div>
                            <span style="font-size:12px;color:var(--text-muted);"><?= $pct ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Projects Tab -->
<div id="tab-projects" class="tab-content" style="display:none;">
    <div style="margin-bottom:16px;">
        <button class="btn btn-primary" onclick="openModal('addProjectModal')">+ Add Project</button>
    </div>
    <div class="tasks-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Project</th>
                    <th>Description</th>
                    <th>Members</th>
                    <th>Tasks</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($p = $allProjects->fetch_assoc()): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span style="width:10px;height:10px;border-radius:3px;background:<?= $p['color'] ?>;display:inline-block;"></span>
                            <strong><?= sanitize($p['name']) ?></strong>
                        </div>
                    </td>
                    <td style="color:var(--text-muted);max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                        <?= sanitize($p['description'] ?? '') ?>
                    </td>
                    <td><?= $p['member_count'] ?></td>
                    <td><?= $p['task_count'] ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Assignments Tab -->
<div id="tab-assignments" class="tab-content" style="display:none;">
    <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px;">Click checkboxes to assign/unassign users to projects.</p>
    <div class="tasks-container" style="overflow-x:auto;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Apps / User</th>
                    <?php 
                    $usersList = [];
                    $usersResult = $db->query("SELECT id, full_name, avatar_color FROM users ORDER BY full_name");
                    while ($u = $usersResult->fetch_assoc()) {
                        $usersList[] = $u;
                        echo '<th style="text-align:center;">';
                        echo '<div class="user-avatar" style="background:'.$u['avatar_color'].';width:28px;height:28px;font-size:11px;margin:0 auto 4px;">';
                        echo strtoupper(substr($u['full_name'], 0, 1));
                        echo '</div>';
                        echo sanitize($u['full_name']);
                        echo '</th>';
                    }
                    ?>
                </tr>
            </thead>
            <tbody>
                <?php 
                $projResult = $db->query("SELECT id, name, color FROM projects ORDER BY name");
                while ($p = $projResult->fetch_assoc()):
                ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span style="width:8px;height:8px;border-radius:2px;background:<?= $p['color'] ?>;display:inline-block;"></span>
                            <?= sanitize($p['name']) ?>
                        </div>
                    </td>
                    <?php foreach ($usersList as $u): 
                        $isAssigned = isset($assignmentMatrix[$u['id']][$p['id']]);
                    ?>
                    <td style="text-align:center;">
                        <input type="checkbox" 
                            <?= $isAssigned ? 'checked' : '' ?> 
                            onchange="toggleAssignment(<?= $u['id'] ?>, <?= $p['id'] ?>, this.checked)"
                            style="width:16px;height:16px;cursor:pointer;accent-color:var(--primary);">
                    </td>
                    <?php endforeach; ?>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal-backdrop" id="addUserModal">
    <div class="modal">
        <div class="modal-header">
            <h3>Add New User</h3>
            <button class="modal-close" onclick="closeModal('addUserModal')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_user">
            <div class="modal-body">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" class="form-control" required placeholder="e.g. John Doe">
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" class="form-control" required placeholder="e.g. john">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" value="password123" placeholder="Default: password123">
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" class="form-control">
                        <option value="member">Member</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addUserModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add User</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Project Modal -->
<div class="modal-backdrop" id="addProjectModal">
    <div class="modal">
        <div class="modal-header">
            <h3>Create New Project</h3>
            <button class="modal-close" onclick="closeModal('addProjectModal')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_project">
            <div class="modal-body">
                <div class="form-group">
                    <label>Project Name</label>
                    <input type="text" name="name" class="form-control" required placeholder="e.g. Mobile App">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" placeholder="Brief description..."></textarea>
                </div>
                <div class="form-group">
                    <label>Color</label>
                    <input type="color" name="color" value="#387ed1" class="form-control" style="height:40px;padding:4px;">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addProjectModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Project</button>
            </div>
        </form>
    </div>
</div>

<script>
function showTab(name) {
    document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.tab-item').forEach(el => el.classList.remove('active'));
    document.getElementById('tab-' + name).style.display = 'block';
    event.target.classList.add('active');
}

async function toggleAssignment(userId, projectId, assigned) {
    const formData = new FormData();
    formData.append('action', 'toggle_assignment');
    formData.append('user_id', userId);
    formData.append('project_id', projectId);
    formData.append('assigned', assigned ? 1 : 0);
    
    const res = await fetch('admin.php', { method: 'POST', body: formData });
    const data = await res.json();
    if (data.success) {
        showToast(assigned ? 'User assigned' : 'User unassigned');
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>
