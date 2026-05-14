<?php
require_once __DIR__ . '/../includes/layout.php';
requireRole('admin', 'officer');
$user = currentUser();
renderHead('Dashboard');
renderNavbar($user);
?>
<div class="layout">
<?php renderAdminSidebar('Dashboard'); ?>
<main class="main-content">

  <div class="flex-between mb-3">
    <div>
      <h2 style="font-size:1.3rem;font-weight:700">Live Dashboard</h2>
      <p class="text-muted" style="font-size:0.85rem">
        <span class="live-dot"></span> Auto-refreshing every 5 seconds
      </p>
    </div>
    <div class="election-timer" id="timer-box">
      <i class="fas fa-clock text-gold"></i>
      <div>
        <div class="timer-value" id="timer-display">--:--:--</div>
        <div class="timer-label" id="timer-label">Loading...</div>
      </div>
    </div>
  </div>

  <!-- Stats -->
  <div class="stats-grid" id="stats-grid">
    <div class="stat-card"><div class="stat-value" id="stat-voters">--</div><div class="stat-label">Total Voters</div></div>
    <div class="stat-card"><div class="stat-value" id="stat-voted">--</div><div class="stat-label">Votes Cast</div></div>
    <div class="stat-card"><div class="stat-value" id="stat-turnout">--%</div><div class="stat-label">Voter Turnout</div></div>
    <div class="stat-card"><div class="stat-value" id="stat-remaining">--</div><div class="stat-label">Yet to Vote</div></div>
  </div>

  <!-- Turnout Chart -->
  <div style="display:grid;grid-template-columns:1fr 2fr;gap:16px;margin-bottom:24px" class="chart-row">
    <div class="card">
      <div class="card-header"><span class="card-title">Voter Turnout</span></div>
      <canvas id="turnout-chart" height="200"></canvas>
    </div>
    <div class="card">
      <div class="card-header"><span class="card-title">Votes Over Time</span></div>
      <canvas id="timeline-chart" height="200"></canvas>
    </div>
  </div>

  <!-- Results per position -->
  <div id="results-container"></div>

</main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
Chart.defaults.color = '#999';
Chart.defaults.borderColor = '#3a3a3a';

let turnoutChart, timelineChart, barCharts = {};
let electionEnd = 0, electionStart = 0;

// Init charts
function initCharts() {
  turnoutChart = new Chart(document.getElementById('turnout-chart'), {
    type: 'doughnut',
    data: {
      labels: ['Voted', 'Not Yet'],
      datasets: [{ data: [0, 100], backgroundColor: ['#FFB400', '#333'], borderWidth: 0 }]
    },
    options: {
      cutout: '70%',
      plugins: {
        legend: { position: 'bottom', labels: { color: '#999', font: { size: 11 } } }
      }
    }
  });

  timelineChart = new Chart(document.getElementById('timeline-chart'), {
    type: 'line',
    data: { labels: [], datasets: [{ label: 'Votes Cast', data: [], borderColor: '#FFB400', backgroundColor: 'rgba(255,180,0,0.1)', fill: true, tension: 0.4 }] },
    options: {
      scales: {
        x: { ticks: { color: '#999', maxTicksLimit: 8 } },
        y: { ticks: { color: '#999' }, beginAtZero: true }
      },
      plugins: { legend: { display: false } }
    }
  });
}

function updateStats(data) {
  document.getElementById('stat-voters').textContent   = data.total_voters;
  document.getElementById('stat-voted').textContent    = data.total_voted;
  document.getElementById('stat-turnout').textContent  = data.turnout + '%';
  document.getElementById('stat-remaining').textContent = data.total_voters - data.total_voted;

  // Turnout doughnut
  turnoutChart.data.datasets[0].data = [data.total_voted, data.total_voters - data.total_voted];
  turnoutChart.update('none');

  // Timeline: append current point
  const now = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
  const labels = timelineChart.data.labels;
  const pts    = timelineChart.data.datasets[0].data;
  if (!labels.length || labels[labels.length-1] !== now) {
    labels.push(now);
    pts.push(data.total_voted);
    if (labels.length > 20) { labels.shift(); pts.shift(); }
    timelineChart.update('none');
  }
}

function updateResults(positions) {
  const container = document.getElementById('results-container');
  let html = '';
  for (const [posId, candidates] of Object.entries(positions)) {
    const posTitle = candidates[0].position_title;
    const maxVotes = Math.max(...candidates.map(c => c.vote_count), 1);
    html += `<div class="card mb-3">
      <div class="card-header">
        <span class="card-title"><i class="fas fa-trophy"></i> ${posTitle}</span>
        <span class="badge badge-gold">${candidates.reduce((s,c)=>s+parseInt(c.vote_count),0)} votes</span>
      </div>
      <div style="display:flex;flex-direction:column;gap:10px">`;
    candidates.sort((a,b) => b.vote_count - a.vote_count).forEach((c, i) => {
      const pct = maxVotes > 0 ? Math.round(c.vote_count / maxVotes * 100) : 0;
      const isLeading = i === 0 && c.vote_count > 0;
      html += `<div style="display:flex;align-items:center;gap:12px">
        <div style="width:28px;text-align:center;font-weight:700;color:${isLeading?'#FFB400':'#666'}">${i+1}</div>
        <div style="flex:1">
          <div style="display:flex;justify-content:space-between;margin-bottom:4px">
            <span style="font-weight:600;font-size:0.9rem">${c.full_name} ${isLeading?'<span class="badge badge-gold">Leading</span>':''}</span>
            <span style="color:#FFB400;font-weight:700">${c.vote_count} votes</span>
          </div>
          <div class="progress">
            <div class="progress-bar" style="width:${pct}%;background:${c.partylist_color||'#FFB400'}"></div>
          </div>
        </div>
      </div>`;
    });
    html += '</div></div>';
  }
  container.innerHTML = html;
}

async function fetchResults() {
  try {
    const res  = await fetch('/election_system/api/results.php');
    const data = await res.json();
    if (data.success) {
      updateStats(data);
      updateResults(data.positions);
    }
  } catch(e) {}
}

async function fetchSettings() {
  try {
    const res  = await fetch('/election_system/api/settings.php');
    const data = await res.json();
    if (data) {
      electionEnd   = data.end_time   ? new Date(data.end_time).getTime()   : 0;
      electionStart = data.start_time ? new Date(data.start_time).getTime() : 0;
    }
  } catch(e) {}
}

function updateTimer() {
  if (!electionEnd) return;
  const now  = Date.now();
  const diff = Math.max(0, electionEnd - now);
  const label = document.getElementById('timer-label');
  if (now < electionStart) {
    label.textContent = 'Starts in';
    const d2 = electionStart - now;
    document.getElementById('timer-display').textContent = formatTime(d2);
  } else if (diff === 0) {
    document.getElementById('timer-display').textContent = 'ENDED';
    document.getElementById('timer-box').style.borderColor = 'var(--danger)';
    label.textContent = 'Election closed';
  } else {
    label.textContent = 'Time Remaining';
    document.getElementById('timer-display').textContent = formatTime(diff);
  }
}

function formatTime(ms) {
  const h = Math.floor(ms/3600000), m = Math.floor((ms%3600000)/60000), s = Math.floor((ms%60000)/1000);
  return String(h).padStart(2,'0')+':'+String(m).padStart(2,'0')+':'+String(s).padStart(2,'0');
}

initCharts();
fetchSettings();
fetchResults();
setInterval(fetchResults, 5000);
setInterval(updateTimer, 1000);
</script>
<?php renderFoot(); ?>
