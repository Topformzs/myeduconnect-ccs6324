<?php
// FIX: security headers added to every page response
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
// Note: Content-Security-Policy is set per-page for pages with inline styles
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>MyEduConnect</title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<nav class="navbar">
  <a href="/index.php" class="logo">MyEduConnect</a>
  <div class="nav-links">
    <a href="/courses.php">Courses</a>
    <?php if (isset($_SESSION['user_id'])): ?>
      <a href="/profile.php">My Profile</a>
      <a href="/upload.php">Avatar</a>
      <?php if (($_SESSION['role'] ?? '') === 'admin'): ?><a href="/admin/index.php">Admin</a><?php endif; ?>
      <a href="/logout.php">Log Out</a>
    <?php else: ?>
      <a href="/login.php">Log In</a>
      <a href="/register.php">Register</a>
    <?php endif; ?>
  </div>
</nav>
<main>
