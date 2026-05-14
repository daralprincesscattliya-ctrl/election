<?php
// Shared layout helpers
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

function renderHead(string $title = 'Election System'): void {
    $settings = getElectionSettings();
    $appName  = $settings['election_name'] ?? APP_NAME;
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$title} | {$appName}</title>
<link rel="stylesheet" href="/election_system/assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
HTML;
}

function renderNavbar(array $user): void {
    $initial = strtoupper(substr($user['full_name'], 0, 1));
    $photo   = $user['photo'] ? UPLOAD_URL . $user['photo'] : '';
    $role    = ucfirst($user['role']);
    $name    = htmlspecialchars($user['full_name']);
    $dashUrl = match($user['role']) {
        'admin', 'officer' => '/election_system/admin/dashboard.php',
        default            => '/election_system/vote.php',
    };
    echo <<<HTML
<nav class="navbar">
  <button class="hamburger" id="sidebarToggle" aria-label="Menu">
    <i class="fas fa-bars"></i>
  </button>
  <a class="navbar-brand" href="{$dashUrl}">
    <span style="color:white">Election</span>
  <span style="background-color: var(--gold); color: black; padding: 3px 6px; border-radius: 5px;">
    System
  </span>
  </a>
  <div class="navbar-nav">
    <span class="live-dot"></span>
    <span style="font-size:0.8rem;color:var(--text-muted);margin-left:4px">LIVE</span>
  </div>
  <div class="nav-user">
    <div class="avatar">
HTML;
    if ($photo) echo "<img src='{$photo}' alt=''>";
    else echo $initial;
    echo <<<HTML
    </div>
    <div>
      <div style="font-weight:600;font-size:0.85rem">{$name}</div>
      <div style="font-size:0.75rem;color:var(--gold)">{$role}</div>
    </div>
    <form method="post" action="/election_system/logout.php" style="margin-left:8px" onsubmit="return confirm('Are you sure you want to logout?')">
      <input type="hidden" name="csrf_token" value="{$_SESSION['csrf_token']}">
      <button type="submit" class="btn btn-outline btn-sm"><i class="fas fa-sign-out-alt"></i></button>
    </form>
  </div>
</nav>
HTML;
}

function renderAdminSidebar(string $active = ''): void {
    $items = [
        ['icon'=>'fa-gauge',       'label'=>'Dashboard',   'href'=>'/election_system/admin/dashboard.php'],
        ['icon'=>'fa-users',       'label'=>'Voters',      'href'=>'/election_system/admin/voters.php'],
        ['icon'=>'fa-user-tie',    'label'=>'Candidates',  'href'=>'/election_system/admin/candidates.php'],
        ['icon'=>'fa-list-ol',     'label'=>'Positions',   'href'=>'/election_system/admin/positions.php'],
        ['icon'=>'fa-flag',        'label'=>'Partylists',  'href'=>'/election_system/admin/partylists.php'],
        ['icon'=>'fa-chart-bar',   'label'=>'Results',     'href'=>'/election_system/admin/results.php'],
        ['icon'=>'fa-file-export', 'label'=>'Export',      'href'=>'/election_system/admin/export.php'],
        ['icon'=>'fa-scroll',      'label'=>'Audit Logs',  'href'=>'/election_system/admin/audit.php'],
        ['icon'=>'fa-gear',        'label'=>'Settings',    'href'=>'/election_system/admin/settings.php'],
    ];
    echo '<div class="sidebar-overlay" id="sidebarOverlay"></div>';
    echo '<aside class="sidebar" id="sidebar">';
    foreach ($items as $item) {
        $cls = ($active === $item['label']) ? 'sidebar-item active' : 'sidebar-item';
        echo "<a href='{$item['href']}' class='{$cls}'><i class='fas {$item['icon']} icon'></i>{$item['label']}</a>";
    }
    echo '</aside>';
    echo <<<HTML
<script>
(function(){
  var btn = document.getElementById('sidebarToggle');
  var sidebar = document.getElementById('sidebar');
  var overlay = document.getElementById('sidebarOverlay');
  if (!btn) return;
  function close() { sidebar.classList.remove('open'); overlay.classList.remove('show'); }
  btn.addEventListener('click', function() {
    var open = sidebar.classList.toggle('open');
    overlay.classList.toggle('show', open);
  });
  overlay.addEventListener('click', close);
})();
</script>
HTML;
}

function renderToast(): void {
    echo '<div id="toast-container"></div>';
}

function renderFoot(): void {
    echo <<<HTML
<script>
function showToast(msg, type='info') {
  const c = document.getElementById('toast-container');
  if (!c) return;
  const t = document.createElement('div');
  t.className = 'toast ' + type;
  t.textContent = msg;
  c.appendChild(t);
  setTimeout(() => t.remove(), 3500);
}
</script>
</body></html>
HTML;
}
