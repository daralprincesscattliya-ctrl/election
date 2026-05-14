<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

requireRole('admin', 'officer');

$db   = getDB();
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 50;
$offset = ($page - 1) * $limit;

$action = $_GET['action'] ?? '';
$where  = $action ? "WHERE action = ?" : "";
$params = $action ? [$action] : [];

$total = $db->prepare("SELECT COUNT(*) FROM audit_logs $where");
$total->execute($params);
$count = (int)$total->fetchColumn();

$stmt = $db->prepare("
    SELECT al.*, u.full_name, u.student_id
    FROM audit_logs al
    LEFT JOIN users u ON al.user_id = u.id
    $where
    ORDER BY al.created_at DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$logs = $stmt->fetchAll();

jsonResponse([
    'success' => true,
    'total'   => $count,
    'page'    => $page,
    'logs'    => $logs,
]);
