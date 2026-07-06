<?php
// FIX (CWE-916): password_hash() with bcrypt replaces MD5.
require_once __DIR__ . '/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']     ?? '');
    $email    = trim($_POST['email']    ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // FIX: bcrypt hash — cost factor 12 is the current OWASP recommended minimum
    $hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    $stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, username, password, role) VALUES (?, ?, ?, ?, 'student')");
    mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $username, $hashed);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: /login.php");
        exit;
    } else {
        $error = "Registration failed. Username or email may already exist.";
        // FIX: generic error — do not echo mysqli_error() which reveals schema details
    }
}
include __DIR__ . '/includes/header.php';
?>
<div class="auth-card">
  <h2>Create an Account</h2>
  <?php if ($error): ?><p class="alert"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
  <form method="POST">
    <label>Full Name</label>
    <input type="text" name="name" required>
    <label>Email</label>
    <input type="email" name="email" required>
    <label>Username</label>
    <input type="text" name="username" required>
    <label>Password</label>
    <input type="password" name="password" required minlength="8">
    <button type="submit">Register</button>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
