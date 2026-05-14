<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

requireLogin();

$settings = getElectionSettings();
if (empty($settings['allow_view_results']) && $_SESSION['role'] === 'voter') {
    jsonResponse(['error' => 'Results not yet available'], 403);
}

$results    = getResults();
$totalVoters = getTotalVoters();
$totalVoted  = getTotalVoted();

// Group by position
$byPosition = [];
foreach ($results as $r) {
    $byPosition[$r['position_id']][] = $r;
}

jsonResponse([
    'success'      => true,
    'total_voters' => $totalVoters,
    'total_voted'  => $totalVoted,
    'turnout'      => $totalVoters > 0 ? round($totalVoted / $totalVoters * 100, 1) : 0,
    'positions'    => $byPosition,
    'timestamp'    => time(),
]);
