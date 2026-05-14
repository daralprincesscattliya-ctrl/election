<?php
require_once __DIR__ . '/../includes/layout.php';
requireRole('admin');
$user = currentUser();
$db   = getDB();

$msg = $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add' || $action === 'edit') {
        $title = trim($_POST['title'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $order = (int)($_POST['display_order'] ?? 0);
        $maxVotes = max(1, (int)($_POST['max_votes'] ?? 1));
        if (!$title) { $err = 'Title is required.'; }
        elseif ($action === 'add') {
            $db->prepare("INSERT INTO positions (title, description, max_votes, display_order) VALUES (?,?,?,?)")->execute([$title, $desc, $maxVotes, $order]);
            $msg = 'Position added.';
        } else {
            $db->prepare("UPDATE positions SET title=?, description=?, max_votes=?, display_order=? WHERE id=?")->execute([$title, $desc, $maxVotes, $order, (int)$_POST['id']]);
            $msg = 'Position updated.';
        }
    } elseif ($action === 'delete') {
        $db->prepare("DELETE FROM positions WHERE id=?")->execute([(int)$_POST['id']]);
        $msg = 'Position deleted.';
    }
}

$positions = $db->query("SELECT p.*, COUNT(c.id) AS candidate_count FROM positions p LEFT JOIN candidates c ON p.id=c.position_id GROUP BY p.id ORDER BY p.display_order")->fetchAll();

renderHead('Positions');
renderNavbar($user);
renderToast();
?>
<div class="layout">
<?php renderAdminSidebar('Positions'); ?>
<main class="main-content">
  <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <div class="flex-between mb-3">
    <h2 style="font-size:1.2rem;font-weight:700">Positions</h2>
    <button class="btn btn-primary" onclick="openModal()"><i class="fas fa-plus"></i> Add Position</button>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Title</th><th>Description</th><th>Max Votes</th><th>Candidates</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($positions as $p): ?>
        <tr>

          <td style="font-weight:600"><?= htmlspecialchars($p['title']) ?></td>
          <td style="color:var(--text-muted);font-size:0.85rem"><?= htmlspecialchars($p['description'] ?? '') ?></td>
          <td><span class="badge badge-muted"><?= (int)$p['max_votes'] ?></span></td>
          <td><span class="badge badge-gold"><?= $p['candidate_count'] ?></span></td>
          <td><span class="badge <?= $p['is_active']?'badge-success':'badge-danger' ?>"><?= $p['is_active']?'Active':'Inactive' ?></span></td>
          <td>
            <button class="btn btn-outline btn-sm" onclick='editPos(<?= json_encode($p) ?>)'><i class="fas fa-edit"></i></button>
            <form method="POST" style="display:inline" onsubmit="return confirm('Delete position? This will also delete all candidates in it.')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $p['id'] ?>">
              <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
</div>

<div class="modal-overlay" id="pos-modal">
  <div class="modal">
    <div class="modal-title" id="modal-title">Add Position</div>
    <form method="POST">
      <input type="hidden" name="action" id="form-action" value="add">
      <input type="hidden" name="id" id="form-id">
      <div class="form-group">
        <label class="form-label">Title *</label>
        <input type="text" name="title" id="f-title" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" id="f-desc" class="form-control" rows="2"></textarea>
      </div>
      <div class="form-group" style="display:none">                                                                                                                                                                                                                                             
        <label class="form-label">Display Order</label>
        <input type="number" name="display_order" id="f-order" class="form-control" value="1">
      </div>
      <div class="form-group">
        <label class="form-label">Max Votes <span style="color:var(--text-muted);font-size:0.8rem">(12 for Senator)</span></label>
        <input type="number" name="max_votes" id="f-maxvotes" class="form-control" value="1" min="1">
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-outline" onclick="document.getElementById('pos-modal').classList.remove('show')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal() {
  document.getElementById('modal-title').textContent = 'Add Position';
  document.getElementById('form-action').value = 'add';
 document.getElementById('form-id').value = '';
  document.getElementById('f-title').value = '';
  document.getElementById('f-desc').value = '';
  document.getElementById('f-order').value = 0;
  document.getElementById('f-maxvotes').value = 1;
  document.getElementById('pos-modal').classList.add('show');
}
function editPos(p) {
  document.getElementById('modal-title').textContent = 'Edit Position';
  document.getElementById('form-action').value = 'edit';
  document.getElementById('form-id').value = p.id;
  document.getElementById('f-title').value = p.title;
  document.getElementById('f-desc').value = p.description || '';
  document.getElementById('f-order').value = p.display_order;
  document.getElementById('f-maxvotes').value = p.max_votes || 1;
  document.getElementById('pos-modal').classList.add('show');
}
</script>
<?php renderFoot(); ?>
