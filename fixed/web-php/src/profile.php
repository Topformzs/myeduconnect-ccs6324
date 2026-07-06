<?php
// FIX (CWE-639): IDOR — now enforces ownership check.
// A student can only view their own profile. Admins can view any profile.
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}
include __DIR__ . '/includes/header.php';

$requested_id = intval($_GET['id'] ?? $_SESSION['user_id']);
$role         = $_SESSION['role'] ?? '';

// FIX (CWE-639): only allow access if the request is for the logged-in user's own
// profile, OR the requester is an admin.
if ($requested_id !== (int)$_SESSION['user_id'] && $role !== 'admin') {
    http_response_code(403);
    echo '<p class="alert">Access denied. You can only view your own profile.</p>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT id, name, email, username, role FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $requested_id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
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
