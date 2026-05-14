<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

header('Content-Type: application/json');
requireRole('voter');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

$user = currentUser();
if ($user['has_voted']) {
    jsonResponse(['success' => false, 'message' => 'You have already voted.'], 409);
}

if (!isElectionActive()) {
    jsonResponse(['success' => false, 'message' => 'Election is not currently active.'], 403);
}

$input = json_decode(file_get_contents('php://input'), true);
$votes = $input['votes'] ?? [];

if (empty($votes) || !is_array($votes)) {
    jsonResponse(['success' => false, 'message' => 'No votes provided.'], 400);
}

$db = getDB();

// Load active positions with their max_votes
$positions = $db->query("SELECT id, max_votes FROM positions WHERE is_active=1")->fetchAll(PDO::FETCH_KEY_PAIR);
// PDO::FETCH_KEY_PAIR gives id => max_votes

// Group submitted votes by position
$byPosition = [];
foreach ($votes as $v) {
    $pid = (int)$v['position_id'];
    $cid = (int)$v['candidate_id'];
    $byPosition[$pid][] = $cid;
}

// Check all positions are covered
if (count($byPosition) !== count($positions)) {
    jsonResponse(['success' => false, 'message' => 'You must vote for all positions.'], 400);
}

// Validate each position's vote count and candidate validity
$stmt = $db->prepare("SELECT id FROM candidates WHERE id=? AND position_id=? AND is_active=1");
foreach ($positions as $pid => $maxVotes) {
    if (!isset($byPosition[$pid])) {
        jsonResponse(['success' => false, 'message' => 'Missing vote for a position.'], 400);
    }
    $submitted = $byPosition[$pid];
    if (count($submitted) !== (int)$maxVotes) {
        jsonResponse(['success' => false, 'message' => "You must select exactly {$maxVotes} candidate(s) for this position."], 400);
    }
    if (count($submitted) !== count(array_unique($submitted))) {
        jsonResponse(['success' => false, 'message' => 'Duplicate candidate selected for a position.'], 400);
    }
    foreach ($submitted as $cid) {
        $stmt->execute([$cid, $pid]);
        if (!$stmt->fetch()) {
            jsonResponse(['success' => false, 'message' => 'Invalid candidate selection.'], 400);
        }
    }
}

// Insert votes in a transaction
try {
    $db->beginTransaction();

    $insertVote = $db->prepare("INSERT INTO votes (voter_id, candidate_id, position_id, ip_address) VALUES (?,?,?,?)");
    $updateCount = $db->prepare("UPDATE candidates SET vote_count = vote_count + 1 WHERE id=?");
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    foreach ($votes as $v) {
        $insertVote->execute([$user['id'], (int)$v['candidate_id'], (int)$v['position_id'], $ip]);
        $updateCount->execute([(int)$v['candidate_id']]);
    }

    $db->prepare("UPDATE users SET has_voted=1 WHERE id=?")->execute([$user['id']]);
    $db->commit();

    auditLog($user['id'], 'vote_cast', 'Voted for ' . count($votes) . ' candidates across ' . count($byPosition) . ' positions');
    jsonResponse(['success' => true, 'message' => 'Vote submitted successfully.']);

} catch (PDOException $e) {
    $db->rollBack();
    if ($e->getCode() === '23000') {
        jsonResponse(['success' => false, 'message' => 'Duplicate vote detected.'], 409);
    }
    jsonResponse(['success' => false, 'message' => 'Failed to record vote.'], 500);
}
