<?php
require_once __DIR__ . '/includes/layout.php';
requireRole('voter');
$user = currentUser();

if (!$user['has_voted']) {
    header('Location: /election_system/vote.php');
    exit;
}

$db = getDB();
$votes = $db->prepare("
    SELECT v.voted_at, c.full_name AS candidate_name, pos.title AS position_title,
           pl.name AS partylist_name, pl.color AS partylist_color
    FROM votes v
    JOIN candidates c ON v.candidate_id = c.id
    JOIN positions pos ON v.position_id = pos.id
    LEFT JOIN partylists pl ON c.partylist_id = pl.id
    WHERE v.voter_id = ?
    ORDER BY pos.display_order
");
$votes->execute([$user['id']]);
$myVotes = $votes->fetchAll();

$settings = getElectionSettings();
renderHead('Vote Receipt');
renderNavbar($user);
?>
<div style="max-width:600px;margin:0 auto;padding:24px 16px">
  <div class="card" style="border-color:var(--gold)">
    <div style="text-align:center;padding:20px 0 16px;border-bottom:1px solid var(--border)">
      <div style="font-size:3rem;margin-bottom:8px">🗳️</div>
      <h2 class="text-gold" style="font-size:1.3rem">Vote Receipt</h2>
      <p class="text-muted" style="font-size:0.85rem"><?= htmlspecialchars($settings['election_name'] ?? '') ?></p>
    </div>

    <div style="padding:16px 0;border-bottom:1px solid var(--border)">
      <div style="display:flex;justify-content:space-between;margin-bottom:8px">
        <span class="text-muted" style="font-size:0.85rem">Voter</span>
        <span style="font-weight:600"><?= htmlspecialchars($user['full_name']) ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;margin-bottom:8px">
        <span class="text-muted" style="font-size:0.85rem">Student ID</span>
        <span><?= htmlspecialchars($user['student_id']) ?></span>
      </div>
      <?php if (!empty($myVotes[0]['voted_at'])): ?>
      <div style="display:flex;justify-content:space-between">
        <span class="text-muted" style="font-size:0.85rem">Voted At</span>
        <span><?= date('M d, Y h:i A', strtotime($myVotes[0]['voted_at'])) ?></span>
      </div>
      <?php endif; ?>
    </div>

    <div style="padding:16px 0">
      <div style="font-size:0.8rem;color:var(--text-muted);margin-bottom:12px;text-transform:uppercase;letter-spacing:0.5px">Your Selections</div>
      <?php foreach ($myVotes as $v): ?>
      <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--border)">
        <div>
          <div style="font-size:0.8rem;color:var(--text-muted)"><?= htmlspecialchars($v['position_title']) ?></div>
          <div style="font-weight:600"><?= htmlspecialchars($v['candidate_name']) ?></div>
        </div>
        <?php if ($v['partylist_name']): ?>
        <span class="badge" style="background:<?= htmlspecialchars($v['partylist_color']??'#999') ?>22;color:<?= htmlspecialchars($v['partylist_color']??'#999') ?>">
          <?= htmlspecialchars($v['partylist_name']) ?>
        </span>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>

    <div style="text-align:center;padding-top:16px">
      <div class="badge badge-success" style="font-size:0.85rem;padding:8px 16px">
        <i class="fas fa-shield-halved"></i> Vote Verified & Recorded
      </div>
      <p class="text-muted mt-2" style="font-size:0.78rem">Your vote is confidential. This receipt confirms your participation.</p>
      <button onclick="window.print()" class="btn btn-outline mt-2 btn-sm">
        <i class="fas fa-print"></i> Print Your Vote Receipt
      </button>
    </div>
  </div>
</div>
<?php renderFoot(); ?>
