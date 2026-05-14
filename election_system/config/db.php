<?php
// Database configuration
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'election_system');
define('DB_CHARSET', 'utf8mb4');
define('DB_PORT', 3307);

// App config
define('APP_NAME', 'School Election System');
define('APP_URL', 'http://localhost/election_system');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', APP_URL . '/uploads/');
define('SESSION_TIMEOUT', 3600); // 1 hour

// Create PDO connection
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            $msg = $e->getMessage();
            // Show helpful setup page instead of raw JSON
            if (php_sapi_name() !== 'cli' && !str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
                http_response_code(500);
                die('<!DOCTYPE html><html><head><meta charset="UTF-8"><title>DB Setup</title>
                <style>body{font-family:sans-serif;background:#1F1F1F;color:#F8F8F8;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
                .box{background:#2a2a2a;border:1px solid #FFB400;border-radius:10px;padding:32px;max-width:560px;width:90%}
                h2{color:#FFB400;margin-bottom:12px}code{background:#333;padding:2px 8px;border-radius:4px;font-size:0.9em}
                pre{background:#111;padding:12px;border-radius:6px;overflow-x:auto;font-size:0.85em;color:#0f0}
                .step{margin:12px 0;padding:12px;background:#333;border-radius:6px;font-size:0.9em}
                .err{color:#ff6b6b;font-size:0.85em;margin-top:8px}</style></head>
                <body><div class="box">
                <h2>🗳️ Database Setup Required</h2>
                <p class="err">Error: ' . htmlspecialchars($msg) . '</p>
                <div class="step"><strong>Step 1</strong> — Open MySQL Workbench or phpMyAdmin and run:<br><br>
                <pre>source C:/xampp/htdocs/election_system/database/schema.sql</pre></div>
                <div class="step"><strong>Step 2</strong> — Edit <code>config/db.php</code> with your MySQL credentials:<br><br>
                <pre>define(\'DB_PASS\', \'your_password_here\');</pre></div>
                <div class="step"><strong>Step 3</strong> — If using MySQL 8+, run in SQL editor:<br><br>
                <pre>ALTER USER \'root\'@\'localhost\' IDENTIFIED WITH mysql_native_password BY \'\';\nFLUSH PRIVILEGES;</pre></div>
                <p style="margin-top:16px;color:#999;font-size:0.85em">After setup, <a href="/" style="color:#FFB400">refresh this page</a>.</p>
                </div></body></html>');
            }
            http_response_code(500);
            die(json_encode(['error' => 'Database connection failed']));
        }
    }
    return $pdo;
}
