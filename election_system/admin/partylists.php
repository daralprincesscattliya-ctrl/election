<?php
require_once __DIR__ . '/../includes/layout.php';
requireRole('admin');
$user = currentUser();
$db   = getDB();

$msg = $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add' || $action === 'edit') {
        $name  = trim($_POST['name'] ?? '');
        $acr   = trim($_POST['acronym'] ?? '');
        $color = trim($_POST['color'] ?? '#FFB400');
        $desc  = trim($_POST['description'] ?? '');
        $logo  = null;
        if (!$name) { $err = 'Name is required.'; }
        else {
            if (!empty($_FILES['logo']['name'])) $logo = uploadPhoto($_FILES['logo'], 'party');
            if ($action === 'add') {
                $db->prepare("INSERT INTO partylists (name, acronym, color, description, logo) VALUES (?,?,?,?,?)")->execute([$name,$acr,$color,$desc,$logo]);
                $msg = 'Partylist added.';
            } else {
                $id = (int)$_POST['id'];
                $logoSql = $logo ? ", logo=?" : "";
                $params = [$name,$acr,$color,$desc];
                if ($logo) $params[] = $logo;
                $params[] = $id;
                $db->prepare("UPDATE partylists SET name=?, acronym=?, color=?, description=? $logoSql WHERE id=?")->execute($params);
                $msg = 'Partylist updated.';
            }
        }
    } elseif ($action === 'delete') {
        $db->prepare("DELETE FROM partylists WHERE id=?")->execute([(int)$_POST['id']]);
        $msg = 'Partylist deleted.';
    }
}

$partylists = $db->query("SELECT pl.*, COUNT(c.id) AS candidate_count FROM partylists pl LEFT JOIN candidates c ON pl.id=c.partylist_id GROUP BY pl.id")->fetchAll();

renderHead('Partylists');
renderNavbar($user);
renderToast();
?>
<div class="layout">
<?php renderAdminSidebar('Partylists'); ?>
<main class="main-content">
  <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <div class="flex-between mb-3">
    <h2 style="font-size:1.2rem;font-weight:700">Partylists</h2>
    <button class="btn btn-primary" onclick="openModal()"><i class="fas fa-plus"></i> Add Partylist</button>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Color</th><th>Name</th><th>Text</th><th>Candidates</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($partylists as $pl): ?>
        <tr>
          <td><div style="width:24px;height:24px;border-radius:50%;background:<?= htmlspecialchars($pl['color']) ?>"></div></td>
          <td style="font-weight:600"><?= htmlspecialchars($pl['name']) ?></td>
          <td><span class="badge" style="background:<?= htmlspecialchars($pl['color']) ?>22;color:<?= htmlspecialchars($pl['color']) ?>"><?= htmlspecialchars($pl['acronym']) ?></span></td>
          <td><?= $pl['candidate_count'] ?></td>
          <td>
            <button class="btn btn-outline btn-sm" onclick='editParty(<?= json_encode($pl) ?>)'><i class="fas fa-edit"></i></button>
            <form method="POST" style="display:inline" onsubmit="return confirm('Delete partylist?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $pl['id'] ?>">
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

<div class="modal-overlay" id="party-modal">
  <div class="modal">
    <div class="modal-title" id="modal-title">Add Partylist</div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" id="form-action" value="add">
      <input type="hidden" name="id" id="form-id">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
        <div class="form-group" style="grid-column:1/-1">
          <label class="form-label">Name *</label>
          <input type="text" name="name" id="f-name" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Text</label>
          <input type="text" name="acronym" id="f-acr" class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">Color</label>
          <input type="color" name="color" id="f-color" class="form-control" value="#FFB400" style="height:42px;padding:4px">
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label class="form-label">Description</label>
          <textarea name="description" id="f-desc" class="form-control" rows="2"></textarea>
        </div>
       <!-- <div class="form-group" style="grid-column:1/-1">
          <label class="form-label">Logo</label>
          <input type="file" name="logo" class="form-control" accept="image/*">
        </div> -->
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-outline" onclick="document.getElementById('party-modal').classList.remove('show')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal() {
  document.getElementById('modal-title').textContent = 'Add Partylist';
  document.getElementById('form-action').value = 'add';
  document.getElementById('form-id').value = '';
  ['f-name','f-acr','f-desc'].forEach(id => document.getElementById(id).value = '');
  document.getElementById('f-color').value = '#FFB400';
  document.getElementById('party-modal').classList.add('show');
}
function editParty(p) {
  document.getElementById('modal-title').textContent = 'Edit Partylist';
  document.getElementById('form-action').value = 'edit';
  document.getElementById('form-id').value = p.id;
  document.getElementById('f-name').value = p.name;
  document.getElementById('f-acr').value = p.acronym || '';
  document.getElementById('f-color').value = p.color || '#FFB400';
  document.getElementById('f-desc').value = p.description || '';
  document.getElementById('party-modal').classList.add('show');
}
</script>
<?php renderFoot(); ?>
