<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}
include __DIR__ . '/includes/header.php';

$id = intval($_GET['id'] ?? $_SESSION['user_id']);

// VULNERABLE: IDOR - no check that $id belongs to the logged-in user, or that the
// requester is an admin (CWE-639). Try changing ?id=1, ?id=2, ?id=3 ... while logged in
// as any low-privilege account.
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id, name, email, username, role FROM users WHERE id = $id"));
?>
<div class="container auth-card">
<?php if ($user): ?>
  <h2>Profile: <?php echo htmlspecialchars($user['name']); ?></h2>
  <p>Email: <?php echo htmlspecialchars($user['email']); ?></p>
  <p>Username: <?php echo htmlspecialchars($user['username']); ?></p>
  <p>Role: <?php echo htmlspecialchars($user['role']); ?></p>
<?php else: ?>
  <p>User not found.</p>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
