<?php
require_once __DIR__ . '/../includes/layout.php';
requireRole('admin', 'officer');
$user = currentUser();
$db   = getDB();

$results     = getResults();
$settings    = getElectionSettings();
$totalVoters = getTotalVoters();
$totalVoted  = getTotalVoted();

// Group by position
$byPosition = [];
foreach ($results as $r) {
    $byPosition[$r['position_id']][] = $r;
}

renderHead('Results');
renderNavbar($user);
?>
<div class="layout">
<?php renderAdminSidebar('Results'); ?>
<main class="main-content">

  <div class="flex-between mb-3">
    <h2 style="font-size:1.2rem;font-weight:700">Election Results</h2>
    <div style="display:flex;gap:8px">
      <a href="/election_system/admin/export.php?format=pdf" class="btn btn-outline btn-sm" target="_blank">
        <i class="fas fa-file-pdf"></i> PDF
      </a>
      <a href="/election_system/admin/export.php?format=excel" class="btn btn-outline btn-sm">
        <i class="fas fa-file-excel"></i> Excel
      </a>
    </div>
  </div>

  <!-- Summary -->
  <div class="stats-grid mb-3">
    <div class="stat-card"><div class="stat-value"><?= $totalVoters ?></div><div class="stat-label">Total Voters</div></div>
    <div class="stat-card"><div class="stat-value"><?= $totalVoted ?></div><div class="stat-label">Votes Cast</div></div>
    <div class="stat-card"><div class="stat-value"><?= $totalVoters > 0 ? round($totalVoted/$totalVoters*100,1) : 0 ?>%</div><div class="stat-label">Turnout</div></div>
  </div>

  <?php foreach ($byPosition as $posId => $candidates): ?>
  <?php
    usort($candidates, fn($a,$b) => $b['vote_count'] - $a['vote_count']);
    $totalPosVotes = array_sum(array_column($candidates, 'vote_count'));
  ?>
  <div class="card mb-3">
    <div class="card-header">
      <span class="card-title"><i class="fas fa-trophy"></i> <?= htmlspecialchars($candidates[0]['position_title']) ?></span>
      <span class="badge badge-gold"><?= $totalPosVotes ?> total votes</span>
    </div>
    <div style="display:flex;flex-direction:column;gap:12px">
      <?php foreach ($candidates as $i => $c): ?>
      <?php $pct = $totalPosVotes > 0 ? round($c['vote_count'] / $totalPosVotes * 100, 1) : 0; ?>
      <div style="display:flex;align-items:center;gap:12px">
        <div style="width:32px;height:32px;border-radius:50%;background:<?= $i===0?'var(--gold)':'var(--bg3)' ?>;display:flex;align-items:center;justify-content:center;font-weight:700;color:<?= $i===0?'var(--bg)':'var(--text-muted)' ?>;flex-shrink:0">
          <?= $i+1 ?>
        </div>
        <div style="flex:1">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
            <div>
              <span style="font-weight:600"><?= htmlspecialchars($c['full_name']) ?></span>
              <?php if ($c['partylist_name']): ?>
              <span class="badge" style="margin-left:6px;background:<?= htmlspecialchars($c['partylist_color']??'#999') ?>22;color:<?= htmlspecialchars($c['partylist_color']??'#999') ?>"><?= htmlspecialchars($c['partylist_name']) ?></span>
              <?php endif; ?>
              <?php if ($i === 0 && $c['vote_count'] > 0): ?>
              <span class="badge badge-gold" style="margin-left:4px">🏆 Winner</span>
              <?php endif; ?>
            </div>
            <div style="text-align:right">
              <span style="font-weight:700;color:var(--gold)"><?= $c['vote_count'] ?></span>
              <span style="color:var(--text-muted);font-size:0.8rem"> (<?= $pct ?>%)</span>
            </div>
          </div>
          <div class="progress">
            <div class="progress-bar" style="width:<?= $pct ?>%;background:<?= $c['partylist_color'] ?? 'var(--gold)' ?>"></div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; ?>

</main>
</div>
<?php renderFoot(); ?>
