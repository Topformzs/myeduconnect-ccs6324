<?php
require_once __DIR__ . '/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $username = $_POST['username'];
    $password = md5($_POST['password']); // weak hashing, intentional (CWE-916)

    $stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, username, password, role) VALUES (?, ?, ?, ?, 'student')");
    mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $username, $password);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: /login.php");
        exit;
    } else {
        $error = "Registration failed: " . mysqli_error($conn);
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
    <input type="password" name="password" required>
    <button type="submit">Register</button>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
