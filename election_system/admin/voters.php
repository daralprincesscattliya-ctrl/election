<?php
require_once __DIR__ . '/../includes/layout.php';
requireRole('admin');
$user = currentUser();
$db   = getDB();

$msg = $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $sid   = trim($_POST['student_id'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $name  = trim($_POST['full_name'] ?? '');
        $role  = in_array($_POST['role'] ?? '', ['admin','voter','officer']) ? $_POST['role'] : 'voter';
        $grade = trim($_POST['grade_level'] ?? '');
        $sec   = trim($_POST['section'] ?? '');

        if (!$sid || !$email || !$name) { $err = 'Student ID, email, and name are required.'; }
        else {
            if ($action === 'add') {
                $pwd = trim($_POST['password'] ?? '');
                if (!$pwd) { $err = 'Password is required for new users.'; }
                else {
                    $hash = password_hash($pwd, PASSWORD_BCRYPT, ['cost' => 12]);
                    try {
                        $db->prepare("INSERT INTO users (student_id, email, full_name, password_hash, role, grade_level, section) VALUES (?,?,?,?,?,?,?)")
                           ->execute([$sid, $email, $name, $hash, $role, $grade, $sec]);
                        auditLog($user['id'], 'user_add', "Added user: $name ($sid)");
                        $msg = 'User added successfully.';
                    } catch (PDOException $e) {
                        $err = 'Student ID or email already exists.';
                    }
                }
            } else {
                $id = (int)$_POST['id'];
                $db->prepare("UPDATE users SET student_id=?, email=?, full_name=?, role=?, grade_level=?, section=? WHERE id=?")
                   ->execute([$sid, $email, $name, $role, $grade, $sec, $id]);
                if (!empty($_POST['password'])) {
                    $hash = password_hash($_POST['password'], PASSWORD_BCRYPT, ['cost' => 12]);
                    $db->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([$hash, $id]);
                }
                auditLog($user['id'], 'user_edit', "Edited user ID: $id");
                $msg = 'User updated.';
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        if ($id === $user['id']) { $err = 'Cannot delete your own account.'; }
        else {
            $db->exec("SET FOREIGN_KEY_CHECKS=0");
            $db->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
            $db->exec("SET FOREIGN_KEY_CHECKS=1");
            auditLog($user['id'], 'user_delete', "Deleted user ID: $id");
            $msg = 'User deleted.';
        }
    } elseif ($action === 'reset_vote') {
        $id = (int)$_POST['id'];
        $db->beginTransaction();
        // Decrement vote_count for each candidate this voter voted for
        $db->prepare("UPDATE candidates c JOIN votes v ON c.id = v.candidate_id SET c.vote_count = GREATEST(0, c.vote_count - 1) WHERE v.voter_id = ?")->execute([$id]);
        $db->prepare("DELETE FROM votes WHERE voter_id=?")->execute([$id]);
        $db->prepare("UPDATE users SET has_voted=0 WHERE id=?")->execute([$id]);
        $db->commit();
        auditLog($user['id'], 'vote_reset', "Reset vote for user ID: $id");
        $msg = 'Vote reset successfully.';
    } elseif ($action === 'toggle') {
        $id = (int)$_POST['id'];
        $db->prepare("UPDATE users SET is_active = NOT is_active WHERE id=?")->execute([$id]);
        $msg = 'Status updated.';
    } elseif ($action === 'import') {
        // CSV import
        if (!empty($_FILES['csv']['tmp_name'])) {
            $handle = fopen($_FILES['csv']['tmp_name'], 'r');
            fgetcsv($handle); // skip header
            $added = 0;
            $stmt = $db->prepare("INSERT IGNORE INTO users (student_id, email, full_name, password_hash, role, grade_level, section) VALUES (?,?,?,?,?,?,?)");
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) < 4) continue;
                [$sid, $email, $name, $pwd] = $row;
                $grade = $row[4] ?? '';
                $sec   = $row[5] ?? '';
                $hash  = password_hash(trim($pwd), PASSWORD_BCRYPT, ['cost' => 12]);
                $stmt->execute([trim($sid), trim($email), trim($name), $hash, 'voter', $grade, $sec]);
                $added++;
            }
            fclose($handle);
            auditLog($user['id'], 'users_import', "Imported $added users via CSV");
            $msg = "Imported $added users.";
        }
    }
}

$search = trim($_GET['q'] ?? '');
$role_f = $_GET['role'] ?? '';
$where  = "WHERE 1=1";
$params = [];
if ($search) { $where .= " AND (full_name LIKE ? OR student_id LIKE ? OR email LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }
if ($role_f) { $where .= " AND role=?"; $params[] = $role_f; }

$stmt = $db->prepare("SELECT * FROM users $where ORDER BY created_at DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();

renderHead('Voters');
renderNavbar($user);
renderToast();
?>
<div class="layout">
<?php renderAdminSidebar('Voters'); ?>
<main class="main-content">

  <?php if ($msg): ?><div class="alert alert-success"><i class="fas fa-check"></i> <?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-danger"><i class="fas fa-times"></i> <?= htmlspecialchars($err) ?></div><?php endif; ?>

  <div class="flex-between mb-3">
    <h2 style="font-size:1.2rem;font-weight:700">Voters & Users</h2>
    <div style="display:flex;gap:8px">
    
      <button class="btn btn-primary" onclick="openModal()"><i class="fas fa-plus"></i> Add User</button>
    </div>
  </div>

  <!-- Search/Filter -->
  <form method="GET" style="display:flex;gap:8px;margin-bottom:16px">
    <input type="text" name="q" class="form-control" placeholder="Search name, ID, email..." value="<?= htmlspecialchars($search) ?>" style="max-width:300px">
    <select name="role" class="form-control" style="max-width:150px">
      <option value="">All Roles</option>
      <option value="voter" <?= $role_f==='voter'?'selected':'' ?>>Voter</option>
      <option value="admin" <?= $role_f==='admin'?'selected':'' ?>>Admin</option>
      <option value="officer" <?= $role_f==='officer'?'selected':'' ?>>Officer</option>
    </select>
    <button type="submit" class="btn btn-outline"><i class="fas fa-search"></i></button>
  </form>

  <div class="card">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Student ID</th><th>Name</th><th>Email</th><th>Role</th><th>Grade/Section</th><th>Voted</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td><code style="color:var(--gold)"><?= htmlspecialchars($u['student_id']) ?></code></td>
          <td style="font-weight:600"><?= htmlspecialchars($u['full_name']) ?></td>
          <td style="color:var(--text-muted);font-size:0.85rem"><?= htmlspecialchars($u['email']) ?></td>
          <td><span class="badge <?= $u['role']==='admin'?'badge-gold':($u['role']==='officer'?'badge-success':'badge-muted') ?>"><?= ucfirst($u['role']) ?></span></td>
          <td><?= htmlspecialchars($u['grade_level'] . ' ' . $u['section']) ?></td>
          <td>
            <?php if ($u['has_voted']): ?>
              <span class="badge badge-success"><i class="fas fa-check"></i> Yes</span>
            <?php else: ?>
              <span class="badge badge-muted">No</span>
            <?php endif; ?>
          </td>
          <td><span class="badge <?= $u['is_active']?'badge-success':'badge-danger' ?>"><?= $u['is_active']?'Active':'Inactive' ?></span></td>
          <td style="white-space:nowrap">
            <button class="btn btn-outline btn-sm" onclick='editUser(<?= json_encode($u) ?>)'><i class="fas fa-edit"></i></button>
            <?php if ($u['has_voted'] && $user['role']==='admin'): ?>
            <form method="POST" style="display:inline" onsubmit="return confirm('Reset this user\'s vote?')">
              <input type="hidden" name="action" value="reset_vote">
              <input type="hidden" name="id" value="<?= $u['id'] ?>">
              <button class="btn btn-outline btn-sm" title="Reset Vote"><i class="fas fa-rotate-left"></i></button>
            </form>
            <?php endif; ?>
            <?php if ($u['id'] !== $user['id']): ?>
            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this user?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $u['id'] ?>">
              <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
</div>

<!-- Add/Edit User Modal -->
<div class="modal-overlay" id="user-modal">
  <div class="modal" style="max-width:520px">
    <div class="modal-title" id="modal-title">Add User</div>
    <form method="POST">
      <input type="hidden" name="action" id="form-action" value="add">
      <input type="hidden" name="id" id="form-id">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
        <div class="form-group">
          <label class="form-label">Student ID *</label>
          <input type="text" name="student_id" id="f-sid" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Role</label>
          <select name="role" id="f-role" class="form-control">
            <option value="voter">Voter</option>
            <option value="officer">Officer</option>
            <option value="admin">Admin</option>
          </select>
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label class="form-label">Full Name *</label>
          <input type="text" name="full_name" id="f-name" class="form-control" required>
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label class="form-label">Email *</label>
          <input type="email" name="email" id="f-email" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Grade Level</label>
          <input type="text" name="grade_level" id="f-grade" class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">Section</label>
          <input type="text" name="section" id="f-section" class="form-control">
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label class="form-label" id="pwd-label">Password *</label>
          <input type="password" name="password" id="f-pwd" class="form-control">
        </div>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
      </div>
    </form>
  </div>
</div>

<!-- CSV Import Modal -->
<div class="modal-overlay" id="import-modal">
  <div class="modal">
    <div class="modal-title"><i class="fas fa-file-import"></i> Import Users via CSV</div>
    <p class="text-muted" style="font-size:0.85rem;margin-bottom:12px">
      CSV format: <code>student_id, email, full_name, password, grade_level, section</code>
    </p>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="import">
      <div class="form-group">
        <input type="file" name="csv" class="form-control" accept=".csv" required>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-outline" onclick="document.getElementById('import-modal').classList.remove('show')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-upload"></i> Import</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal() {
  document.getElementById('modal-title').textContent = 'Add User';
  document.getElementById('form-action').value = 'add';
  document.getElementById('form-id').value = '';
  document.getElementById('pwd-label').textContent = 'Password *';
  ['f-sid','f-name','f-email','f-grade','f-section','f-pwd'].forEach(id => document.getElementById(id).value = '');
  document.getElementById('f-role').value = 'voter';
  document.getElementById('user-modal').classList.add('show');
}
function editUser(u) {
  document.getElementById('modal-title').textContent = 'Edit User';
  document.getElementById('form-action').value = 'edit';
  document.getElementById('form-id').value = u.id;
  document.getElementById('f-sid').value = u.student_id;
  document.getElementById('f-name').value = u.full_name;
  document.getElementById('f-email').value = u.email;
  document.getElementById('f-role').value = u.role;
  document.getElementById('f-grade').value = u.grade_level || '';
  document.getElementById('f-section').value = u.section || '';
  document.getElementById('f-pwd').value = '';
  document.getElementById('pwd-label').textContent = 'New Password (leave blank to keep)';
  document.getElementById('user-modal').classList.add('show');
}
function closeModal() {
  document.getElementById('user-modal').classList.remove('show');
}
</script>
<?php renderFoot(); ?>
