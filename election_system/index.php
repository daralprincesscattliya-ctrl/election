<?php
// Root index: redirect based on session
require_once __DIR__ . '/config/auth.php';

if (!empty($_SESSION['logged_in'])) {
    $role = $_SESSION['role'] ?? 'voter';
    header('Location: ' . ($role === 'voter' ? '/election_system/vote.php' : '/election_system/admin/dashboard.php'));
} else {
    header('Location: /election_system/login.php');
}
exit;
