<?php
// ================================================================
// FIX 1: SQL Injection (CWE-89) — prepared statement replaces
//         raw string concatenation in the original login query.
// FIX 2: Weak password hashing (CWE-916) — password_verify()
//         with bcrypt replaces MD5 comparison.
// FIX 3: Session fixation — session_regenerate_id() on login.
// ================================================================
require_once __DIR__ . '/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // FIX (CWE-89): parameterized query — no user input touches the SQL string
    $stmt = mysqli_prepare($conn, "SELECT id, username, role, password FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    // FIX (CWE-916): password_verify() checks bcrypt hash stored in DB
    if ($user && password_verify($password, $user['password'])) {
        // FIX: regenerate session ID on privilege change (prevents session fixation)
        session_regenerate_id(true);
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role'];
        header("Location: /index.php");
        exit;
    } else {
        // FIX: single generic error — do not reveal whether username or password was wrong
        $error = "Invalid username or password.";
    }
}
include __DIR__ . '/includes/header.php';
?>
<div class="auth-card">
  <h2>Log in to MyEduConnect</h2>
  <?php if ($error): ?><p class="alert"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
  <form method="POST">
    <label>Username</label>
    <input type="text" name="username" required autocomplete="username">
    <label>Password</label>
    <input type="password" name="password" required autocomplete="current-password">
    <button type="submit">Log In</button>
  </form>
  <p style="margin-top:16px;font-size:0.85rem;color:var(--muted);">No account? <a href="/register.php">Register here</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
