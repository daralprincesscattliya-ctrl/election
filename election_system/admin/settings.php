<?php
require_once __DIR__ . '/../includes/layout.php';
requireRole('admin');
$user = currentUser();
$db   = getDB();

$msg = $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name   = trim($_POST['election_name'] ?? '');
    $school = trim($_POST['school_name'] ?? '');
    $start  = $_POST['start_time'] ? date('Y-m-d H:i:s', strtotime($_POST['start_time'])) : null;
    $end    = $_POST['end_time']   ? date('Y-m-d H:i:s', strtotime($_POST['end_time']))   : null;
    $active = isset($_POST['is_active']) ? 1 : 0;
    $viewR  = isset($_POST['allow_view_results']) ? 1 : 0;

    if (!$name) { $err = 'Election name is required.'; }
    elseif ($start && $end && strtotime($end) <= strtotime($start)) { $err = 'End time must be after start time.'; }
    else {
        $db->prepare("UPDATE election_settings SET election_name=?, school_name=?, start_time=?, end_time=?, is_active=?, allow_view_results=? WHERE id=1")
           ->execute([$name, $school, $start ?: null, $end ?: null, $active, $viewR]);
        auditLog($user['id'], 'settings_update', 'Election settings updated');
        $msg = 'Settings saved.';
    }
}

$s = getElectionSettings();
renderHead('Settings');
renderNavbar($user);
renderToast();
?>
<div class="layout">
<?php renderAdminSidebar('Settings'); ?>
<main class="main-content">
  <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <h2 style="font-size:1.2rem;font-weight:700;margin-bottom:20px">Election Settings</h2>

  <div class="card" style="max-width:600px">
    <form method="POST">
      <div class="form-group">
        <label class="form-label">Election Name *</label>
        <input type="text" name="election_name" class="form-control" value="<?= htmlspecialchars($s['election_name'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">School Name</label>
        <input type="text" name="school_name" class="form-control" value="<?= htmlspecialchars($s['school_name'] ?? '') ?>">
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
        <div class="form-group">
          <label class="form-label">Start Date & Time</label>
          <input type="datetime-local" name="start_time" class="form-control" step="60"
                 value="<?= $s['start_time'] ? date('Y-m-d\TH:i', strtotime($s['start_time'])) : '' ?>">
          <?php if ($s['start_time']): ?>
          <small class="text-muted"><?= date('F d, Y h:i A', strtotime($s['start_time'])) ?></small>
          <?php endif; ?>
        </div>
        <div class="form-group">
          <label class="form-label">End Date & Time</label>
          <input type="datetime-local" name="end_time" class="form-control" step="60"
                 value="<?= $s['end_time'] ? date('Y-m-d\TH:i', strtotime($s['end_time'])) : '' ?>">
          <?php if ($s['end_time']): ?>
          <small class="text-muted"><?= date('F d, Y h:i A', strtotime($s['end_time'])) ?></small>
          <?php endif; ?>
        </div>
      </div>
      <div class="form-group">
        <label style="display:flex;align-items:center;gap:10px;cursor:pointer">
          <input type="checkbox" name="is_active" value="1" <?= !empty($s['is_active'])?'checked':'' ?> style="width:18px;height:18px;accent-color:var(--gold)">
          <span>Election is Active</span>
        </label>
      </div>
      <div class="form-group">
        <label style="display:flex;align-items:center;gap:10px;cursor:pointer">
          <input type="checkbox" name="allow_view_results" value="1" <?= !empty($s['allow_view_results'])?'checked':'' ?> style="width:18px;height:18px;accent-color:var(--gold)">
          <span>Allow voters to view live results</span>
        </label>
      </div>
      <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Settings</button>
    </form>
  </div>

  <!-- Danger Zone -->
  <div class="card mt-3" style="max-width:600px;border-color:var(--danger)">
    <div class="card-header">
      <span class="card-title" style="color:var(--danger)"><i class="fas fa-triangle-exclamation"></i> Danger Zone</span>
    </div>
    <p class="text-muted" style="font-size:0.85rem;margin-bottom:12px">These actions are irreversible. Proceed with caution.</p>
    <form method="POST" action="/election_system/admin/reset.php" onsubmit="return confirm('RESET ALL VOTES? This cannot be undone!')">
      <button type="submit" name="action" value="reset_votes" class="btn btn-danger">
        <i class="fas fa-trash-can"></i> Reset All Votes
      </button>
    </form>
  </div>
</main>
</div>
<?php renderFoot(); ?>
