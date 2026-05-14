<?php
// Admin: Reset all votes (danger zone)
require_once __DIR__ . '/../includes/layout.php';
requireRole('admin');
$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset_votes') {
    $db = getDB();
    $db->beginTransaction();
    $db->exec("DELETE FROM votes");
    $db->exec("UPDATE users SET has_voted=0");
    $db->exec("UPDATE candidates SET vote_count=0");
    $db->commit();
    auditLog($user['id'], 'votes_reset', 'All votes have been reset by admin');
    header('Location: /election_system/admin/settings.php?msg=reset');
    exit;
}

header('Location: /election_system/admin/settings.php');
exit;
