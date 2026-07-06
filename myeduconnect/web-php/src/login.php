<?php
require_once __DIR__ . '/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = md5($_POST['password']); // weak hashing, intentional (CWE-916)

    // VULNERABLE: SQL Injection via string concatenation (CWE-89)
    // Try in the password field:  ' OR '1'='1' -- 
    $query = "SELECT * FROM users WHERE username = '$username' AND password = '$password'";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        header("Location: /index.php");
        exit;
    } else {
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
    <input type="text" name="username" required>
    <label>Password</label>
    <input type="password" name="password" required>
    <button type="submit">Log In</button>
  </form>
  <p style="margin-top:16px;font-size:0.85rem;color:var(--muted);">No account? <a href="/register.php">Register here</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
