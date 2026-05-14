<?php
// API: Election settings (public, for timer)
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

requireLogin();
$s = getElectionSettings();
jsonResponse([
    'election_name'      => $s['election_name'] ?? '',
    'start_time'         => $s['start_time'] ?? null,
    'end_time'           => $s['end_time'] ?? null,
    'is_active'          => (bool)($s['is_active'] ?? false),
    'allow_view_results' => (bool)($s['allow_view_results'] ?? false),
    'is_election_active' => isElectionActive(),
]);
