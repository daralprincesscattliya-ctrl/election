<?php
require_once __DIR__ . '/db.php';

function getElectionSettings(): array {
    $db = getDB();
    return $db->query("SELECT * FROM election_settings LIMIT 1")->fetch() ?: [];
}

function isElectionActive(): bool {
    $s = getElectionSettings();
    if (empty($s['is_active'])) return false;
    $now = time();
    $start = $s['start_time'] ? strtotime($s['start_time']) : 0;
    $end   = $s['end_time']   ? strtotime($s['end_time'])   : PHP_INT_MAX;
    return $now >= $start && $now <= $end;
}

function getPositions(): array {
    return getDB()->query("SELECT * FROM positions WHERE is_active=1 ORDER BY display_order")->fetchAll();
}

function getCandidatesByPosition(int $positionId): array {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT c.*, p.name AS partylist_name, p.color AS partylist_color, p.acronym AS partylist_acronym
        FROM candidates c
        LEFT JOIN partylists p ON c.partylist_id = p.id
        WHERE c.position_id = ? AND c.is_active = 1
        ORDER BY c.full_name
    ");
    $stmt->execute([$positionId]);
    return $stmt->fetchAll();
}

function getResults(): array {
    $db = getDB();
    return $db->query("
        SELECT c.id, c.full_name, c.photo, c.vote_count,
               pos.title AS position_title, pos.id AS position_id,
               pl.name AS partylist_name, pl.color AS partylist_color
        FROM candidates c
        JOIN positions pos ON c.position_id = pos.id
        LEFT JOIN partylists pl ON c.partylist_id = pl.id
        WHERE c.is_active = 1
        ORDER BY pos.display_order, c.vote_count DESC
    ")->fetchAll();
}

function getTotalVoters(): int {
    return (int) getDB()->query("SELECT COUNT(*) FROM users WHERE role='voter' AND is_active=1")->fetchColumn();
}

function getTotalVoted(): int {
    return (int) getDB()->query("SELECT COUNT(*) FROM users WHERE role='voter' AND has_voted=1")->fetchColumn();
}

function sanitize(string $input): string {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function uploadPhoto(array $file, string $prefix = 'photo'): ?string {
    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($file['type'], $allowed, true) || $file['size'] > 2 * 1024 * 1024) return null;
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    $ext  = pathinfo($file['name'], PATHINFO_EXTENSION);
    $name = $prefix . '_' . uniqid() . '.' . $ext;
    move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name);
    return $name;
}

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
