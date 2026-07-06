<?php
// FIX (CWE-434): Unrestricted file upload.
// Changes:
//   1. Strict extension + MIME type whitelist (images only)
//   2. Files stored OUTSIDE the web root (/var/uploads/) — not web-accessible
//   3. Filename randomised with uniqid() — original name discarded
//   4. Max file size enforced (2 MB)
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}
include __DIR__ . '/includes/header.php';

// FIX: storage directory is outside the Apache document root (/var/www/html)
// It is created in the Dockerfile at /var/uploads with mode 750
define('UPLOAD_DIR', '/var/uploads/');
define('MAX_SIZE_BYTES', 2 * 1024 * 1024); // 2 MB

// FIX: strict whitelist of allowed extensions AND MIME types
$allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
$allowed_mimes      = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

$msg   = '';
$error = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $file = $_FILES['avatar'];

    // Check upload error code first
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $msg = "Upload error. Please try again."; $error = true;
    }
    // Check file size
    elseif ($file['size'] > MAX_SIZE_BYTES) {
        $msg = "File too large. Maximum size is 2 MB."; $error = true;
    }
    else {
        // FIX: extension check (lowercase)
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_extensions, true)) {
            $msg = "File type not allowed. Please upload an image (JPG, PNG, GIF, WEBP)."; $error = true;
        } else {
            // FIX: MIME type check using finfo (reads actual file bytes, not the browser-supplied type)
            $finfo    = new finfo(FILEINFO_MIME_TYPE);
            $detected = $finfo->file($file['tmp_name']);
            if (!in_array($detected, $allowed_mimes, true)) {
                $msg = "File content does not match an allowed image type."; $error = true;
            } else {
                // FIX: randomise filename — original name is completely discarded
                $safe_name = uniqid('avatar_', true) . '.' . $ext;
                $dest      = UPLOAD_DIR . $safe_name;
                if (move_uploaded_file($file['tmp_name'], $dest)) {
                    $msg = "Avatar uploaded successfully.";
                } else {
                    $msg = "Upload failed. Please try again."; $error = true;
                }
            }
        }
    }
}
?>
<div class="container auth-card">
  <h2>Update Profile Picture</h2>
  <?php if ($msg): ?>
    <p class="<?php echo $error ? 'alert' : ''; ?>"><?php echo htmlspecialchars($msg); ?></p>
  <?php endif; ?>
  <form method="POST" enctype="multipart/form-data">
    <input type="file" name="avatar" accept="image/*" required>
    <button type="submit">Upload</button>
  </form>
  <p style="font-size:0.8rem;color:var(--muted);">Allowed types: JPG, PNG, GIF, WEBP. Max size: 2 MB.</p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
