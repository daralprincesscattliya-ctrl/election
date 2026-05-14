<?php
require_once __DIR__ . '/../includes/layout.php';
requireRole('admin', 'officer');
$user = currentUser();
$db   = getDB();

$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 50;
$offset = ($page - 1) * $limit;
$action = $_GET['action'] ?? '';

$where  = $action ? "WHERE al.action = ?" : "";
$params = $action ? [$action] : [];

$total = $db->prepare("SELECT COUNT(*) FROM audit_logs al $where");
$total->execute($params);
$count = (int)$total->fetchColumn();

$stmt = $db->prepare("
    SELECT al.*, u.full_name, u.student_id
    FROM audit_logs al LEFT JOIN users u ON al.user_id = u.id
    $where ORDER BY al.created_at DESC LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$logs = $stmt->fetchAll();

$actions = $db->query("SELECT DISTINCT action FROM audit_logs ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);
$pages   = ceil($count / $limit);

renderHead('Audit Logs');
renderNavbar($user);
?>
<div class="layout">
<?php renderAdminSidebar('Audit Logs'); ?>
<main class="main-content">
  <div class="flex-between mb-3">
    <h2 style="font-size:1.2rem;font-weight:700">Audit Logs</h2>
    <span class="badge badge-gold"><?= number_format($count) ?> entries</span>
  </div>

  <form method="GET" style="display:flex;gap:8px;margin-bottom:16px">
    <select name="action" class="form-control" style="max-width:200px" onchange="this.form.submit()">
      <option value="">All Actions</option>
      <?php foreach ($actions as $a): ?>
      <option value="<?= htmlspecialchars($a) ?>" <?= $action===$a?'selected':'' ?>><?= htmlspecialchars($a) ?></option>
      <?php endforeach; ?>
    </select>
  </form>

  <div class="card">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $log): ?>
        <tr>
          <td style="white-space:nowrap;font-size:0.8rem;color:var(--text-muted)"><?= date('M d H:i:s', strtotime($log['created_at'])) ?></td>
          <td>
            <?php if ($log['full_name']): ?>
              <div style="font-weight:600;font-size:0.85rem"><?= htmlspecialchars($log['full_name']) ?></div>
              <div style="font-size:0.75rem;color:var(--text-muted)"><?= htmlspecialchars($log['student_id'] ?? '') ?></div>
            <?php else: ?>
              <span class="text-muted">System</span>
            <?php endif; ?>
          </td>
          <td>
            <?php
            $badgeClass = match(true) {
                str_contains($log['action'], 'login')  => 'badge-success',
                str_contains($log['action'], 'delete') => 'badge-danger',
                str_contains($log['action'], 'vote')   => 'badge-gold',
                default                                => 'badge-muted',
            };
            ?>
            <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($log['action']) ?></span>
          </td>
          <td style="font-size:0.85rem"><?= htmlspecialchars($log['details'] ?? '') ?></td>
          <td style="font-size:0.8rem;color:var(--text-muted)"><?= htmlspecialchars($log['ip_address'] ?? '') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Pagination -->
  <?php if ($pages > 1): ?>
  <div style="display:flex;gap:6px;margin-top:16px;justify-content:center">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
    <a href="?page=<?= $i ?>&action=<?= urlencode($action) ?>"
       class="btn <?= $i===$page?'btn-primary':'btn-outline' ?> btn-sm"><?= $i ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</main>
</div>
<?php renderFoot(); ?>
