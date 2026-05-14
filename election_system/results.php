<?php
require_once __DIR__ . '/includes/layout.php';
requireRole('voter');
$user     = currentUser();
$settings = getElectionSettings();

if (empty($settings['allow_view_results'])) {
    header('Location: /election_system/vote.php');
    exit;
}

renderHead('Live Results');
renderNavbar($user);
?>
<div style="max-width:900px;margin:0 auto;padding:24px 16px">
  <div class="flex-between mb-3">
    <div>
      <h2 style="font-size:1.3rem;font-weight:700">Live Results</h2>
      <p class="text-muted" style="font-size:0.85rem"><span class="live-dot"></span> Auto-updating every 5 seconds</p>
    </div>
  </div>

  <div class="stats-grid mb-3">
    <div class="stat-card"><div class="stat-value" id="stat-voted">--</div><div class="stat-label">Votes Cast</div></div>
    <div class="stat-card"><div class="stat-value" id="stat-turnout">--%</div><div class="stat-label">Turnout</div></div>
  </div>

  <div id="results-container"><div style="text-align:center;padding:40px;color:var(--text-muted)"><i class="fas fa-spinner fa-spin"></i> Loading results...</div></div>
</div>

<script>
async function fetchResults() {
  try {
    const res  = await fetch('/election_system/api/results.php');
    const data = await res.json();
    if (!data.success) return;

    document.getElementById('stat-voted').textContent   = data.total_voted;
    document.getElementById('stat-turnout').textContent = data.turnout + '%';

    let html = '';
    for (const [posId, candidates] of Object.entries(data.positions)) {
      const sorted = [...candidates].sort((a,b) => b.vote_count - a.vote_count);
      const total  = sorted.reduce((s,c) => s + parseInt(c.vote_count), 0);
      const posTitle = sorted[0].position_title;

      html += `<div class="card mb-3">
        <div class="card-header">
          <span class="card-title"><i class="fas fa-trophy"></i> ${posTitle}</span>
          <span class="badge badge-gold">${total} votes</span>
        </div>
        <div style="display:flex;flex-direction:column;gap:10px">`;

      sorted.forEach((c, i) => {
        const pct = total > 0 ? Math.round(c.vote_count / total * 100) : 0;
        html += `<div style="display:flex;align-items:center;gap:12px">
          <div style="width:28px;text-align:center;font-weight:700;color:${i===0?'#FFB400':'#666'}">${i+1}</div>
          <div style="flex:1">
            <div style="display:flex;justify-content:space-between;margin-bottom:4px">
              <span style="font-weight:600">${c.full_name} ${i===0&&c.vote_count>0?'<span class="badge badge-gold">Leading</span>':''}</span>
              <span style="color:#FFB400;font-weight:700">${c.vote_count} <span style="color:#999;font-size:0.8rem">(${pct}%)</span></span>
            </div>
            <div class="progress"><div class="progress-bar" style="width:${pct}%;background:${c.partylist_color||'#FFB400'}"></div></div>
          </div>
        </div>`;
      });
      html += '</div></div>';
    }
    document.getElementById('results-container').innerHTML = html;
  } catch(e) {}
}

fetchResults();
setInterval(fetchResults, 5000);
</script>
<?php renderFoot(); ?>
