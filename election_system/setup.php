<?php


$step    = $_POST['step'] ?? 'form';
$host    = trim($_POST['host'] ?? 'localhost');
$user    = trim($_POST['user'] ?? 'root');
$pass    = $_POST['pass'] ?? '';
$port    = (int)($_POST['port'] ?? 3307);
$dbname  = 'election_system';
$error   = '';
$success = '';

if ($step === 'install') {
    try {
        // Connect WITHOUT selecting a database first
        $pdo = new PDO(
            "mysql:host=$host;port=$port;charset=utf8mb4",
            $user, $pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        // Run schema, handling USE db switching
        $sql = file_get_contents(__DIR__ . '/database/schema.sql');
        $sql = preg_replace('/--[^\n]*\n/', "\n", $sql); // strip comments
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $query) {
            if (!$query) continue;
            if (preg_match('/^USE\s+`?(\w+)`?$/i', $query, $m)) {
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$m[1]}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo = new PDO("mysql:host=$host;port=$port;dbname={$m[1]};charset=utf8mb4", $user, $pass,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                continue;
            }
            $pdo->exec($query);
        }

        // Update config/db.php with correct credentials
        $config = file_get_contents(__DIR__ . '/config/db.php');
        $config = preg_replace("/define\('DB_HOST',\s*'[^']*'\)/",  "define('DB_HOST', '" . addslashes($host) . "')",  $config);
        $config = preg_replace("/define\('DB_USER',\s*'[^']*'\)/",  "define('DB_USER', '" . addslashes($user) . "')",  $config);
        $config = preg_replace("/define\('DB_PASS',\s*'[^']*'\)/",  "define('DB_PASS', '" . addslashes($pass) . "')",  $config);
        $config = preg_replace("/define\('DB_PORT',\s*\d+\)/",      "define('DB_PORT', $port)",                         $config);
        file_put_contents(__DIR__ . '/config/db.php', $config);

        $success = 'true';
    } catch (PDOException $e) {
        $error = $e->getMessage();
        // Try native password fix automatically
        if (str_contains($error, 'caching_sha2') || str_contains($error, 'Access denied')) {
            $error .= '<br><br><strong>Tip:</strong> Run this in MySQL Workbench as root:<br>
            <code>ALTER USER \'root\'@\'localhost\' IDENTIFIED WITH mysql_native_password BY \'' . htmlspecialchars($pass) . '\';<br>FLUSH PRIVILEGES;</code>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Election System Setup</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',sans-serif;background:#1F1F1F;color:#F8F8F8;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.card{background:#2a2a2a;border:1px solid #FFB400;border-radius:12px;padding:36px;width:100%;max-width:480px;box-shadow:0 20px 60px rgba(0,0,0,.5)}
h1{color:#FFB400;font-size:1.4rem;margin-bottom:6px}
p{color:#999;font-size:.9rem;margin-bottom:24px}
label{display:block;font-size:.82rem;color:#999;margin-bottom:5px}
input{width:100%;background:#333;border:1px solid #444;border-radius:8px;color:#F8F8F8;padding:10px 14px;font-size:.9rem;margin-bottom:14px;outline:none}
input:focus{border-color:#FFB400}
button{width:100%;background:#FFB400;color:#1F1F1F;border:none;border-radius:8px;padding:12px;font-size:1rem;font-weight:700;cursor:pointer;margin-top:4px}
button:hover{background:#e0a000}
.err{background:rgba(255,68,68,.1);border:1px solid #ff4444;border-radius:8px;padding:12px;font-size:.85rem;color:#ff6b6b;margin-bottom:16px}
.ok{background:rgba(0,200,83,.1);border:1px solid #00c853;border-radius:8px;padding:20px;text-align:center}
.ok h2{color:#00c853;margin-bottom:8px}
.ok a{color:#FFB400;font-weight:700}
code{background:#111;padding:2px 7px;border-radius:4px;font-size:.85em}
.warn{background:rgba(255,180,0,.08);border:1px solid #FFB400;border-radius:8px;padding:12px;font-size:.82rem;color:#FFB400;margin-top:16px}
</style>
</head>
<body>
<div class="card">
  <h1>🗳️ Election System Setup</h1>
  <p>Enter your MySQL credentials to create the database and seed data.</p>

  <?php if ($success === 'true'): ?>
  <div class="ok">
    <h2>✅ Setup Complete!</h2>
    <p style="color:#999;margin:8px 0 16px">Database created and configured successfully.</p>
    <a href="/election_system/login.php" style="display:inline-block;background:#FFB400;color:#1F1F1F;padding:10px 24px;border-radius:8px;font-weight:700;text-decoration:none">Go to Login →</a>
    <p style="margin-top:16px;font-size:.8rem;color:#666">⚠️ Delete <code>setup.php</code> after logging in.</p>
  </div>

  <?php else: ?>
  <?php if ($error): ?>
  <div class="err">❌ <?= $error ?></div>
  <?php endif; ?>

  <form method="POST">
    <input type="hidden" name="step" value="install">
    <label>MySQL Host</label>
    <input type="text" name="host" value="<?= htmlspecialchars($host) ?>" placeholder="localhost">
    <label>Port</label>
    <input type="number" name="port" value="<?= $port ?>" placeholder="3306">
    <label>Username</label>
    <input type="text" name="user" value="<?= htmlspecialchars($user) ?>" placeholder="root">
    <label>Password</label>
    <input type="password" name="pass" value="<?= htmlspecialchars($pass) ?>" placeholder="Leave blank if none">
    <button type="submit">⚡ Install Database</button>
  </form>

  <div class="warn">
    <strong>MySQL 8+ / 9.x users:</strong> If you get an auth error, open MySQL Workbench and run:<br><br>
    <code>ALTER USER 'root'@'localhost' IDENTIFIED WITH mysql_native_password BY 'your_password';</code><br>
    <code>FLUSH PRIVILEGES;</code>
  </div>
  <?php endif; ?>
</div>
</body>
</html>
