<?php
require_once __DIR__ . '/../includes/layout.php';
requireRole('admin', 'officer');
$user = currentUser();
$db   = getDB();

// Handle actions
$msg = $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $name     = trim($_POST['full_name'] ?? '');
        $posId    = (int)($_POST['position_id'] ?? 0);
        $partyId  = (int)($_POST['partylist_id'] ?? 0) ?: null;
        $platform = trim($_POST['platform'] ?? '');
        $grade    = trim($_POST['grade_level'] ?? '');
        $section  = trim($_POST['section'] ?? '');
        $photo    = null;

        if (!$name || !$posId) { $err = 'Name and position are required.'; }
        else {
            if (!empty($_FILES['photo']['name'])) {
                $photo = uploadPhoto($_FILES['photo'], 'candidate');
            }
            if ($action === 'add') {
                $stmt = $db->prepare("INSERT INTO candidates (full_name, position_id, partylist_id, platform, grade_level, section, photo) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$name, $posId, $partyId, $platform, $grade, $section, $photo]);
                auditLog($user['id'], 'candidate_add', "Added candidate: $name");
                $msg = 'Candidate added successfully.';
            } else {
                $id = (int)$_POST['id'];
                $photoSql = $photo ? ", photo=?" : "";
                $params = [$name, $posId, $partyId, $platform, $grade, $section];
                if ($photo) $params[] = $photo;
                $params[] = $id;
                $db->prepare("UPDATE candidates SET full_name=?, position_id=?, partylist_id=?, platform=?, grade_level=?, section=? $photoSql WHERE id=?")->execute($params);
                auditLog($user['id'], 'candidate_edit', "Edited candidate ID: $id");
                $msg = 'Candidate updated.';
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $db->prepare("DELETE FROM candidates WHERE id=?")->execute([$id]);
        auditLog($user['id'], 'candidate_delete', "Deleted candidate ID: $id");
        $msg = 'Candidate deleted.';
    } elseif ($action === 'toggle') {
        $id = (int)$_POST['id'];
        $db->prepare("UPDATE candidates SET is_active = NOT is_active WHERE id=?")->execute([$id]);
        $msg = 'Status updated.';
    }
}

$candidates = $db->query("
    SELECT c.*, pos.title AS position_title, pl.name AS partylist_name
    FROM candidates c
    JOIN positions pos ON c.position_id = pos.id
    LEFT JOIN partylists pl ON c.partylist_id = pl.id
    ORDER BY pos.display_order, c.full_name
")->fetchAll();

$positions  = getPositions();
$partylists = $db->query("SELECT * FROM partylists WHERE is_active=1")->fetchAll();

renderHead('Candidates');
renderNavbar($user);
renderToast();
?>
<div class="layout">
<?php renderAdminSidebar('Candidates'); ?>
<main class="main-content">

  <?php if ($msg): ?><div class="alert alert-success"><i class="fas fa-check"></i> <?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-danger"><i class="fas fa-times"></i> <?= htmlspecialchars($err) ?></div><?php endif; ?>

  <div class="flex-between mb-3">
    <h2 style="font-size:1.2rem;font-weight:700">Candidates</h2>
    <button class="btn btn-primary" onclick="openModal()"><i class="fas fa-plus"></i> Add Candidate</button>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Photo</th><th>Name</th><th>Position</th><th>Partylist</th><th>Grade/Section</th><th>Votes</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($candidates as $c): ?>
        <tr>
          <td>
            <?php $photo = $c['photo'] ? UPLOAD_URL . $c['photo'] : '/election_system/assets/img/default-avatar.php'; ?>
            <img src="<?= $photo ?>" style="width:36px;height:36px;border-radius:50%;object-fit:cover" onerror="this.src='/election_system/assets/img/default-avatar.php';this.onerror=null">
          </td>
          <td style="font-weight:600"><?= htmlspecialchars($c['full_name']) ?></td>
          <td><?= htmlspecialchars($c['position_title']) ?></td>
          <td><?= htmlspecialchars($c['partylist_name'] ?? 'Independent') ?></td>
          <td><?= htmlspecialchars($c['grade_level'] . ' ' . $c['section']) ?></td>
          <td><strong class="text-gold"><?= $c['vote_count'] ?></strong></td>
          <td>
            <span class="badge <?= $c['is_active'] ? 'badge-success' : 'badge-danger' ?>">
              <?= $c['is_active'] ? 'Active' : 'Inactive' ?>
            </span>
          </td>
          <td>
            <button class="btn btn-outline btn-sm" onclick='editCandidate(<?= json_encode($c) ?>)'><i class="fas fa-edit"></i></button>
            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this candidate?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $c['id'] ?>">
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

<!-- Add/Edit Modal -->
<div class="modal-overlay" id="cand-modal">
  <div class="modal" style="max-width:560px">
    <div class="modal-title" id="modal-title">Add Candidate</div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" id="form-action" value="add">
      <input type="hidden" name="id" id="form-id">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
        <div class="form-group" style="grid-column:1/-1">
          <label class="form-label">Full Name *</label>
          <input type="text" name="full_name" id="f-name" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Select Position</label>
          <select name="position_id" id="f-pos" class="form-control" required>
           
            <?php foreach ($positions as $p): ?>
            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Select Partylist</label>
          <select name="partylist_id" id="f-party" class="form-control">
           
            <?php foreach ($partylists as $pl): ?>
            <option value="<?= $pl['id'] ?>"><?= htmlspecialchars($pl['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Grade Level</label>
          <input type="text" name="grade_level" id="f-grade" class="form-control" placeholder="Grade 12">
        </div>
        <div class="form-group">
          <label class="form-label">Section</label>
          <input type="text" name="section" id="f-section" class="form-control" placeholder="Section">
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label class="form-label">Platform</label>
          <textarea name="platform" id="f-platform" class="form-control" rows="3" placeholder="Candidate's platform..."></textarea>
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label class="form-label">Photo (JPG/PNG, max 2MB)</label>
          <input type="file" name="photo" class="form-control" accept="image/*">
        </div>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal() {
  document.getElementById('modal-title').textContent = 'Add Candidate';
  document.getElementById('form-action').value = 'add';
  document.getElementById('form-id').value = '';
  ['f-name','f-pos','f-party','f-grade','f-section','f-platform'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.value = '';
  });
  document.getElementById('cand-modal').classList.add('show');
}
function editCandidate(c) {
  document.getElementById('modal-title').textContent = 'Edit Candidate';
  document.getElementById('form-action').value = 'edit';
  document.getElementById('form-id').value = c.id;
  document.getElementById('f-name').value = c.full_name;
  document.getElementById('f-pos').value = c.position_id;
  document.getElementById('f-party').value = c.partylist_id || '';
  document.getElementById('f-grade').value = c.grade_level || '';
  document.getElementById('f-section').value = c.section || '';
  document.getElementById('f-platform').value = c.platform || '';
  document.getElementById('cand-modal').classList.add('show');
}
function closeModal() { document.getElementById('cand-modal').classList.remove('show'); }
</script>
<?php renderFoot(); ?>
