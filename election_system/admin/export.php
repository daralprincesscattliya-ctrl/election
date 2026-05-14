<?php
require_once __DIR__ . '/../includes/layout.php';
requireRole('admin', 'officer');

$format  = $_GET['format'] ?? 'excel';
$results = getResults();
$settings = getElectionSettings();
$db = getDB();

$byPosition = [];
foreach ($results as $r) {
    $byPosition[$r['position_id']][] = $r;
}

$totalVoters = getTotalVoters();
$totalVoted  = getTotalVoted();
$turnout     = $totalVoters > 0 ? round($totalVoted / $totalVoters * 100, 1) : 0;

if ($format === 'excel') {
    // Output as CSV (opens in Excel)
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="election_results_' . date('Ymd_His') . '.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, [$settings['election_name'] ?? 'Election Results']);
    fputcsv($out, ['Generated:', date('Y-m-d H:i:s')]);
    fputcsv($out, ['Total Voters:', $totalVoters, 'Voted:', $totalVoted, 'Turnout:', $turnout . '%']);
    fputcsv($out, []);
    fputcsv($out, ['Position', 'Rank', 'Candidate', 'Partylist', 'Votes', 'Percentage', 'Status']);

    foreach ($byPosition as $candidates) {
        usort($candidates, fn($a,$b) => $b['vote_count'] - $a['vote_count']);
        $total = array_sum(array_column($candidates, 'vote_count'));
        foreach ($candidates as $i => $c) {
            $pct = $total > 0 ? round($c['vote_count'] / $total * 100, 1) : 0;
            fputcsv($out, [
                $c['position_title'],
                $i + 1,
                $c['full_name'],
                $c['partylist_name'] ?? 'Independent',
                $c['vote_count'],
                $pct . '%',
                $i === 0 && $c['vote_count'] > 0 ? 'WINNER' : '',
            ]);
        }
        fputcsv($out, []);
    }
    fclose($out);
    exit;
}

if ($format === 'pdf') {
    // Pure HTML/CSS print-to-PDF (no library needed)
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Election Results</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: Arial, sans-serif; font-size: 12px; color: #111; background: #fff; padding: 20px; }
  h1 { font-size: 18px; text-align: center; margin-bottom: 4px; }
  .subtitle { text-align: center; color: #555; margin-bottom: 16px; font-size: 11px; }
  .stats { display: flex; gap: 20px; justify-content: center; margin-bottom: 20px; }
  .stat { text-align: center; border: 1px solid #ddd; padding: 8px 16px; border-radius: 6px; }
  .stat-val { font-size: 20px; font-weight: 700; color: #e6a000; }
  .stat-lbl { font-size: 10px; color: #777; }
  h2 { font-size: 13px; background: #f5f5f5; padding: 6px 10px; margin: 16px 0 8px; border-left: 4px solid #FFB400; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
  th { background: #333; color: #fff; padding: 6px 10px; text-align: left; font-size: 11px; }
  td { padding: 6px 10px; border-bottom: 1px solid #eee; }
  .winner { background: #fffbe6; font-weight: 700; }
  .bar-wrap { background: #eee; border-radius: 4px; height: 8px; }
  .bar { background: #FFB400; height: 8px; border-radius: 4px; }
  @media print { body { padding: 0; } }
</style>
</head>
<body>
<h1><?= htmlspecialchars($settings['election_name'] ?? 'Election Results') ?></h1>
<div class="subtitle"><?= htmlspecialchars($settings['school_name'] ?? '') ?> &bull; Generated: <?= date('F d, Y h:i A') ?></div>

<div class="stats">
  <div class="stat"><div class="stat-val"><?= $totalVoters ?></div><div class="stat-lbl">Total Voters</div></div>
  <div class="stat"><div class="stat-val"><?= $totalVoted ?></div><div class="stat-lbl">Votes Cast</div></div>
  <div class="stat"><div class="stat-val"><?= $turnout ?>%</div><div class="stat-lbl">Turnout</div></div>
</div>

<?php foreach ($byPosition as $candidates): ?>
<?php
  usort($candidates, fn($a,$b) => $b['vote_count'] - $a['vote_count']);
  $total = array_sum(array_column($candidates, 'vote_count'));
?>
<h2><?= htmlspecialchars($candidates[0]['position_title']) ?></h2>
<table>
  <thead><tr><th>#</th><th>Candidate</th><th>Partylist</th><th>Votes</th><th>%</th><th>Bar</th></tr></thead>
  <tbody>
  <?php foreach ($candidates as $i => $c): ?>
  <?php $pct = $total > 0 ? round($c['vote_count'] / $total * 100, 1) : 0; ?>
  <tr class="<?= $i===0&&$c['vote_count']>0?'winner':'' ?>">
    <td><?= $i+1 ?><?= $i===0&&$c['vote_count']>0?' 🏆':'' ?></td>
    <td><?= htmlspecialchars($c['full_name']) ?></td>
    <td><?= htmlspecialchars($c['partylist_name'] ?? 'Independent') ?></td>
    <td><?= $c['vote_count'] ?></td>
    <td><?= $pct ?>%</td>
    <td style="width:120px"><div class="bar-wrap"><div class="bar" style="width:<?= $pct ?>%"></div></div></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endforeach; ?>

<script>window.onload = () => window.print();</script>
</body>
</html>
<?php
    exit;
}

// Default: show export page
renderHead('Export');
renderNavbar(currentUser());
?>
<div class="layout">
<?php renderAdminSidebar('Export'); ?>
<main class="main-content">
  <h2 style="font-size:1.2rem;font-weight:700;margin-bottom:20px">Export Results</h2>
  <div class="card" style="max-width:400px">
    <div class="card-header"><span class="card-title">Download Results</span></div>
    <div style="display:flex;flex-direction:column;gap:12px">
      <a href="?format=excel" class="btn btn-success">
        <i class="fas fa-file-excel"></i> Export as CSV (Excel)
      </a>
      <a href="?format=pdf" class="btn btn-danger" target="_blank">
        <i class="fas fa-file-pdf"></i> Export as PDF (Print)
      </a>
    </div>
  </div>
</main>
</div>
<?php renderFoot(); ?>
