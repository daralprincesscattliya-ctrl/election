<?php
// Auto-lock cron endpoint: call via cron or scheduled task
// e.g. */1 * * * * php /path/to/election_system/api/autolock.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/functions.php';

$s = getElectionSettings();
if (empty($s)) exit;

$now   = time();
$start = $s['start_time'] ? strtotime($s['start_time']) : 0;
$end   = $s['end_time']   ? strtotime($s['end_time'])   : 0;

$db = getDB();

// Auto-activate when start time reached
if ($start && $now >= $start && !$s['is_active'] && (!$end || $now < $end)) {
    $db->prepare("UPDATE election_settings SET is_active=1 WHERE id=1")->execute();
    echo "Election activated at " . date('Y-m-d H:i:s') . "\n";
}

// Auto-lock when end time reached
if ($end && $now >= $end && $s['is_active']) {
    $db->prepare("UPDATE election_settings SET is_active=0 WHERE id=1")->execute();
    echo "Election locked at " . date('Y-m-d H:i:s') . "\n";
}
