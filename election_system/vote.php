<?php
require_once __DIR__ . '/includes/layout.php';
requireRole('voter');

$user     = currentUser();
$settings = getElectionSettings();
$active   = isElectionActive();
$positions = getPositions();

// Build candidates per position
$byPosition = [];
foreach ($positions as $pos) {
    $byPosition[$pos['id']] = [
        'position' => $pos,
        'candidates' => getCandidatesByPosition($pos['id'])
    ];
}

renderHead('Vote');
renderNavbar($user);
renderToast();
?>

<div style="max-width:900px;margin:0 auto;padding:24px 16px">

  <!-- Election Status Banner -->
  <?php if (!$active): ?>
  <div class="alert alert-warning">
    <i class="fas fa-clock"></i>
    <?= $settings['is_active'] ? 'Election is not currently active.' : 'Election has not started yet.' ?>
    <?php if ($settings['start_time']): ?>
      Scheduled: <strong><?= date('M d, Y h:i A', strtotime($settings['start_time'])) ?></strong>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if ($user['has_voted']): ?>
  <!-- Already Voted -->
  <div class="card" style="text-align:center;padding:48px">
    <div style="font-size:4rem;margin-bottom:16px">✅</div>
    <h2 class="text-gold" style="margin-bottom:8px">Your vote has been recorded!</h2>
    <p class="text-muted">Thank you for participating in the election.</p>
    <a href="/election_system/receipt.php" class="btn btn-outline mt-2">
      <i class="fas fa-receipt"></i> View Receipt
    </a>
    <?php if ($settings['allow_view_results']): ?>
    <a href="/election_system/results.php" class="btn btn-primary mt-2" style="margin-left:8px">
      <i class="fas fa-chart-bar"></i> View Live Results
    </a>
    <?php endif; ?>
  </div>

  <?php else: ?>
  <!-- Voting Form -->
  <div class="flex-between mb-3">
    <div>
      <h2 style="font-size:1.3rem;font-weight:700"><?= htmlspecialchars($settings['election_name'] ?? 'Election') ?></h2>
      <p class="text-muted" style="font-size:0.85rem">Select candidates for each position</p>
    </div>
    <!-- Countdown Timer -->
    <div class="election-timer" id="timer-box">
      <i class="fas fa-clock text-gold"></i>
      <div>
        <div class="timer-value" id="timer-display">--:--:--</div>
        <div class="timer-label">Time Remaining</div>
      </div>
    </div>
  </div>

  <!-- Progress indicator -->
  <div class="card mb-3" style="padding:14px 20px">
    <div class="flex-between mb-1">
      <span style="font-size:0.85rem">Positions filled: <span id="filled-count">0</span> / <?= count($positions) ?></span>
      <span style="font-size:0.85rem;color:var(--text-muted)">Select all to submit</span>
    </div>
    <div class="progress"><div class="progress-bar" id="vote-progress" style="width:0%"></div></div>
  </div>

  <form id="vote-form">
    <?php foreach ($byPosition as $pid => $data): ?>
    <div class="card mb-3" id="pos-card-<?= $pid ?>">
      <div class="card-header">
        <div>
          <div class="card-title"><i class="fas fa-star"></i> <?= htmlspecialchars($data['position']['title']) ?></div>
          <div style="font-size:0.8rem;color:var(--text-muted)">
            <?= htmlspecialchars($data['position']['description'] ?? '') ?>
            <?php if ((int)$data['position']['max_votes'] > 1): ?>
              &nbsp;— <strong>Select up to <?= (int)$data['position']['max_votes'] ?></strong>
            <?php endif; ?>
          </div>
        </div>
        <span class="badge badge-muted" id="pos-badge-<?= $pid ?>">Not selected</span>
      </div>

      <div class="candidates-grid" data-position="<?= $pid ?>" data-maxvotes="<?= (int)$data['position']['max_votes'] ?>">
        <?php foreach ($data['candidates'] as $c): ?>
        <?php
          $photo = $c['photo'] ? UPLOAD_URL . $c['photo'] : '/election_system/assets/img/default-avatar.php';
          $partyColor = $c['partylist_color'] ?? '#999';
        ?>
        <div class="candidate-card" data-position="<?= $pid ?>" data-candidate="<?= $c['id'] ?>"
             onclick="selectCandidate(this, <?= $pid ?>, <?= $c['id'] ?>)">
          <img src="<?= $photo ?>" alt="" class="candidate-photo" onerror="this.src='/election_system/assets/img/default-avatar.php';this.onerror=null">
          <div class="candidate-name"><?= htmlspecialchars($c['full_name']) ?></div>
          <span class="candidate-party" style="background:<?= $partyColor ?>22;color:<?= $partyColor ?>;border:1px solid <?= $partyColor ?>">
            <?= htmlspecialchars($c['partylist_acronym'] ?? 'IND') ?>
          </span>
          <div class="candidate-platform"><?= htmlspecialchars(substr($c['platform'] ?? '', 0, 80)) ?>...</div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>

    <div style="text-align:center;margin-top:24px">
      <button type="button" id="submit-btn" class="btn btn-primary" style="padding:14px 40px;font-size:1rem" disabled onclick="confirmVote()">
        <i class="fas fa-check-circle"></i> Submit My Votes
      </button>
      <p class="text-muted mt-1" style="font-size:0.8rem">You cannot change your vote after submission.</p>
    </div>
  </form>
  <?php endif; ?>
</div>

<!-- Confirmation Modal -->
<div class="modal-overlay" id="confirm-modal">
  <div class="modal">
    <div class="modal-title"><i class="fas fa-shield-halved"></i> Confirm Your Votes</div>
    <p class="text-muted" style="font-size:0.9rem;margin-bottom:16px">Please review your selections before submitting. This action cannot be undone.</p>
    <div id="vote-summary"></div>
    <div class="modal-actions">
      <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary" id="final-submit-btn" onclick="submitVotes()">
        <i class="fas fa-check"></i> Confirm & Submit
      </button>
    </div>
  </div>
</div>

<script>
const selections = {}; // posId -> Set of {candidateId, name}
const totalPositions = <?= count($positions) ?>;
const positionNames = <?= json_encode(array_column($positions, 'title', 'id')) ?>;
const positionMaxVotes = <?= json_encode(array_column($positions, 'max_votes', 'id')) ?>;
const electionEnd = <?= $settings['end_time'] ? strtotime($settings['end_time']) * 1000 : 0 ?>;

// Init selections as empty Sets
<?php foreach ($positions as $p): ?>
selections[<?= $p['id'] ?>] = new Map();
<?php endforeach; ?>

function selectCandidate(el, posId, candId) {
  const maxVotes = parseInt(positionMaxVotes[posId]) || 1;
  const sel = selections[posId];

  if (maxVotes === 1) {
    // Single-select: deselect all others
    document.querySelectorAll(`[data-position="${posId}"]`).forEach(c => c.classList.remove('selected'));
    sel.clear();
    el.classList.add('selected');
    sel.set(candId, el.querySelector('.candidate-name').textContent);
  } else {
    // Multi-select: toggle
    if (sel.has(candId)) {
      sel.delete(candId);
      el.classList.remove('selected');
    } else {
      if (sel.size >= maxVotes) {
        showToast(`⚠️ Maximum ${maxVotes} selections reached for this position.`, 'error');
        return;
      }
      sel.set(candId, el.querySelector('.candidate-name').textContent);
      el.classList.add('selected');
    }
  }

  // Update badge
  const badge = document.getElementById('pos-badge-' + posId);
  if (sel.size === 0) {
    badge.textContent = 'Not selected';
    badge.className = 'badge badge-muted';
  } else if (maxVotes > 1) {
    badge.textContent = `${sel.size} / ${maxVotes} selected`;
    badge.className = sel.size === maxVotes ? 'badge badge-gold' : 'badge badge-muted';
  } else {
    badge.textContent = [...sel.values()][0];
    badge.className = 'badge badge-gold';
  }

  updateProgress();
}

function isPositionFilled(posId) {
  const maxVotes = parseInt(positionMaxVotes[posId]) || 1;
  return selections[posId].size === maxVotes;
}

function updateProgress() {
  const filled = Object.keys(selections).filter(id => isPositionFilled(id)).length;
  document.getElementById('filled-count').textContent = filled;
  document.getElementById('vote-progress').style.width = (filled / totalPositions * 100) + '%';
  document.getElementById('submit-btn').disabled = filled < totalPositions;
}

function confirmVote() {
  let html = '<div style="display:flex;flex-direction:column;gap:8px">';
  for (const [posId, sel] of Object.entries(selections)) {
    const names = [...sel.values()].join(', ');
    html += `<div style="display:flex;justify-content:space-between;padding:8px 12px;background:var(--bg3);border-radius:8px">
      <span style="color:var(--text-muted);font-size:0.85rem">${positionNames[posId]}</span>
      <span style="font-weight:600;color:var(--gold);text-align:right;max-width:60%">${names}</span>
    </div>`;
  }
  html += '</div>';
  document.getElementById('vote-summary').innerHTML = html;
  document.getElementById('confirm-modal').classList.add('show');
}

function closeModal() {
  document.getElementById('confirm-modal').classList.remove('show');
}

async function submitVotes() {
  const btn = document.getElementById('final-submit-btn');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';

  // Flatten: one entry per candidate (multi-vote positions produce multiple entries)
  const votes = [];
  for (const [posId, sel] of Object.entries(selections)) {
    for (const [candId] of sel) {
      votes.push({ position_id: parseInt(posId), candidate_id: candId });
    }
  }

  try {
    const res = await fetch('/election_system/api/vote.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ votes })
    });
    const data = await res.json();
    if (data.success) {
      closeModal();
      showToast('✅ Vote submitted successfully!', 'success');
      setTimeout(() => location.reload(), 1500);
    } else {
      showToast('❌ ' + (data.message || 'Failed to submit vote.'), 'error');
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-check"></i> Confirm & Submit';
    }
  } catch(e) {
    showToast('❌ Network error. Please try again.', 'error');
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-check"></i> Confirm & Submit';
  }
}

// Countdown timer
function updateTimer() {
  if (!electionEnd) return;
  const now = Date.now();
  const diff = Math.max(0, electionEnd - now);
  if (diff === 0) {
    document.getElementById('timer-display').textContent = 'CLOSED';
    document.getElementById('timer-box').style.borderColor = 'var(--danger)';
    document.getElementById('submit-btn').disabled = true;
    return;
  }
  const h = Math.floor(diff / 3600000);
  const m = Math.floor((diff % 3600000) / 60000);
  const s = Math.floor((diff % 60000) / 1000);
  document.getElementById('timer-display').textContent =
    String(h).padStart(2,'0') + ':' + String(m).padStart(2,'0') + ':' + String(s).padStart(2,'0');
}
setInterval(updateTimer, 1000);
updateTimer();
</script>
<?php renderFoot(); ?>
