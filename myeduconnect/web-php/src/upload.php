<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}
include __DIR__ . '/includes/header.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    // VULNERABLE: Unrestricted File Upload - no extension or MIME-type whitelist,
    // file is saved directly into a web-accessible, world-writable folder (CWE-434).
    // A file named shell.php containing PHP code achieves remote code execution.
    $target = __DIR__ . '/uploads/' . basename($_FILES['avatar']['name']);
    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $target)) {
        $msg = "Uploaded successfully to /uploads/" . basename($_FILES['avatar']['name']);
    } else {
        $msg = "Upload failed.";
    }
}
?>
<div class="container auth-card">
  <h2>Update Profile Picture</h2>
  <?php if ($msg): ?><p class="alert"><?php echo htmlspecialchars($msg); ?></p><?php endif; ?>
  <form method="POST" enctype="multipart/form-data">
    <input type="file" name="avatar" required>
    <button type="submit">Upload</button>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
