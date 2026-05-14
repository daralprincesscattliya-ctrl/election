<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/functions.php';

if (!empty($_SESSION['logged_in'])) {
    $role = $_SESSION['role'] ?? 'voter';
    header('Location: ' . ($role === 'voter' ? '/election_system/vote.php' : '/election_system/admin/dashboard.php'));
    exit;
}

$error = $regError = $regSuccess = '';

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $sid   = trim($_POST['student_id'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $name  = trim($_POST['full_name'] ?? '');
    $pwd   = $_POST['reg_password'] ?? '';
    $pwd2  = $_POST['reg_password2'] ?? '';

    $grade   = trim($_POST['grade_level'] ?? '');
    $section = trim($_POST['section'] ?? '');

    if (!$sid || !$email || !$name || !$pwd) {
        $regError = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $regError = 'Invalid email address.';
    } elseif (strlen($pwd) < 6) {
        $regError = 'Password must be at least 6 characters.';
    } elseif ($pwd !== $pwd2) {
        $regError = 'Passwords do not match.';
    } else {
        try {
            $db   = getDB();
            $hash = password_hash($pwd, PASSWORD_BCRYPT, ['cost' => 12]);
            $db->prepare("INSERT INTO users (student_id, email, full_name, password_hash, role, grade_level, section) VALUES (?,?,?,?,'voter',?,?)")
               ->execute([$sid, $email, $name, $hash, $grade ?: null, $section ?: null]);
            $regSuccess = 'Account created! You can now sign in.';
        } catch (PDOException $e) {
            $regError = 'Student ID or email already exists.';
        }
    }
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $id  = trim($_POST['identifier'] ?? '');
    $pwd = $_POST['password'] ?? '';
    if ($id && $pwd) {
        $result = login($id, $pwd);
        if ($result['success']) {
            header('Location: ' . ($result['role'] === 'voter' ? '/election_system/vote.php' : '/election_system/admin/dashboard.php'));
            exit;
        }
        $error = $result['message'];
    } else {
        $error = 'Please fill in all fields.';
    }
}

$settings = getElectionSettings();
$appName  = $settings['election_name'] ?? 'School Election System';
$school   = $settings['school_name']   ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | ElctionSystem</title>
<link rel="stylesheet" href="/election_system/assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="login-page">
  <div class="login-card">
    <div class="login-logo">
      <div class="logo-icon">🗳️</div>
    <h1>
  <span style="color:white">Election</span>
  <span style="background-color: var(--gold); color: black; padding: 3px 6px; border-radius: 5px;">
    System
  </span>
</h1>
      <p>With Real Time And Monitoring</p>
    </div>



    <!-- LOGIN FORM -->
    <div id="form-login">
      <?php if ($error): ?>
      <div class="alert alert-danger"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <?php if ($regSuccess): ?>
      <div class="alert alert-success"><i class="fas fa-check"></i> <?= htmlspecialchars($regSuccess) ?></div>
      <?php endif; ?>

      <form method="POST" autocomplete="off">
        <input type="hidden" name="login" value="1">
        <div class="form-group">
          <label class="form-label"><i class="fas fa-id-card"></i> Student ID or Email</label>
          <input type="text" name="identifier" class="form-control" placeholder="Enter Student ID or Email"
                 value="<?= htmlspecialchars($_POST['identifier'] ?? '') ?>" required autofocus>
        </div>
        <div class="form-group">
          <label class="form-label"><i class="fas fa-lock"></i> Password</label>
          <div style="position:relative">
            <input type="password" name="password" id="pwd" class="form-control" placeholder="Enter your password" required>
            <button type="button" onclick="togglePwd()" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer">
              <i class="fas fa-eye" id="eye-icon"></i>
            </button>
          </div>
        </div>
     <button type="submit" class="btn btn-primary w-100"
  style="margin-top:8px;padding:12px;font-size:1rem;
  display:flex;align-items:center;justify-content:center;gap:8px;">
  
  <i class="fas fa-right-to-bracket"></i>
  <span>Sign In</span>
</button>
      </form>
    </div>

    <!-- REGISTER FORM -->
    <div id="form-register" style="display:none">
      <?php if ($regError): ?>
      <div class="alert alert-danger"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($regError) ?></div>
      <?php endif; ?>

      <form method="POST" autocomplete="off">
        <input type="hidden" name="register" value="1">
        <div class="form-group">
          <label class="form-label"><i class="fas fa-id-card"></i> Student ID</label>
          <input type="text" name="student_id" class="form-control" placeholder="e.g. 2026-0001"
                 value="<?= htmlspecialchars($_POST['student_id'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label"><i class="fas fa-user"></i> Full Name</label>
          <input type="text" name="full_name" class="form-control" placeholder="Junjun Desiohan"
                 value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label"><i class="fas fa-envelope"></i> Email</label>
          <input type="email" name="email" class="form-control" placeholder="jun@school.edu"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>
        <div style="display:flex;gap:10px">
          <div class="form-group" style="flex:1">
            <label class="form-label"><i class="fas fa-layer-group"></i> Grade Level</label>
            <input type="text" name="grade_level" class="form-control" placeholder=""Grade
                   value="<?= htmlspecialchars($_POST['grade_level'] ?? '') ?>">
          </div>
          <div class="form-group" style="flex:1">
            <label class="form-label"><i class="fas fa-door-open"></i> Section</label>
            <input type="text" name="section" class="form-control" placeholder="Section"
                   value="<?= htmlspecialchars($_POST['section'] ?? '') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label"><i class="fas fa-lock"></i> Password</label>
          <input type="password" name="reg_password" class="form-control" placeholder="Min. 6 characters" required>
        </div>
        <div class="form-group">
          <label class="form-label"><i class="fas fa-lock"></i> Confirm Password</label>
          <input type="password" name="reg_password2" class="form-control" placeholder="Repeat password" required>
        </div>
       <button type="submit" class="btn btn-primary w-100"
          style="margin-top:8px;padding:12px;font-size:1rem;
          display:flex;align-items:center;justify-content:center;gap:8px;">
          <i class="fas fa-user-plus"></i> Create Account
        </button>
      </form>
    </div>

    <!-- LOGIN footer -->
  <div id="footer-login" style="
  margin-top:20px;
  padding-top:16px;
  border-top:1px solid var(--border);
  display:flex;
  flex-direction:column;
  align-items:center;
  justify-content:center;
  text-align:center;
  gap:10px;
">
  
  <div style="font-size:0.9rem;color:var(--text-muted)">
    Don’t have an account?
  </div>

  <button type="button" onclick="showTab('register')" id="tab-register"
    class="btn btn-outline btn-sm"
    style="border-radius:20px;padding:6px 16px;">
    <i class="fas fa-user-plus"></i> Register
  </button>

</div>

    <!-- REGISTER footer -->
    <div id="footer-register" style="display:none;margin-top:20px;padding-top:16px;border-top:1px solid var(--border);text-align:center">
      <button type="button" onclick="showTab('login')" class="btn btn-outline btn-sm">
        <i class="fas fa-arrow-left"></i> Back to Sign In
      </button>
    </div>
  </div>
</div>

<script>
function showTab(tab) {
  const isLogin = tab === 'login';
  document.getElementById('form-login').style.display     = isLogin ? '' : 'none';
  document.getElementById('form-register').style.display  = isLogin ? 'none' : '';
  document.getElementById('footer-login').style.display   = isLogin ? '' : 'none';
  document.getElementById('footer-register').style.display= isLogin ? 'none' : '';
}

function togglePwd() {
  const p = document.getElementById('pwd');
  const i = document.getElementById('eye-icon');
  if (p.type === 'password') { p.type = 'text'; i.className = 'fas fa-eye-slash'; }
  else { p.type = 'password'; i.className = 'fas fa-eye'; }
}

// If register had an error, show register tab automatically
<?php if ($regError): ?>showTab('register');<?php endif; ?>
</script>
</body>
</html>
