<?php
// FIX (CWE-89): parameterized LIKE query replaces string concatenation.
// FIX: verbose DB error message removed from public output.
require_once __DIR__ . '/db.php';
include __DIR__ . '/includes/header.php';

$search = trim($_GET['q'] ?? '');

if ($search !== '') {
    // FIX: prepared statement with LIKE wildcards added server-side, not user-controlled
    $like = '%' . $search . '%';
    $stmt = mysqli_prepare($conn, "SELECT * FROM courses WHERE title LIKE ? OR description LIKE ?");
    mysqli_stmt_bind_param($stmt, "ss", $like, $like);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, "SELECT * FROM courses");
}
?>
<div class="container">
  <h2>Browse Courses</h2>
  <form method="GET">
    <input type="text" name="q" placeholder="Search courses..."
           value="<?php echo htmlspecialchars($search); ?>"
           style="padding:8px;width:60%;border-radius:6px;border:1px solid #D7DEE5;">
    <button type="submit">Search</button>
  </form>
  <div class="course-grid">
  <?php if ($result && mysqli_num_rows($result) > 0): ?>
    <?php while ($course = mysqli_fetch_assoc($result)): ?>
      <div class="course-card">
        <h3><?php echo htmlspecialchars($course['title']); ?></h3>
        <p><?php echo htmlspecialchars($course['description']); ?></p>
        <p class="price">RM <?php echo htmlspecialchars($course['price']); ?></p>
        <a href="/course.php?id=<?php echo (int)$course['id']; ?>">View Course</a>
      </div>
    <?php endwhile; ?>
  <?php else: ?>
    <p>No courses found.</p>
    <!-- FIX: mysqli_error() NOT echoed to the user -->
  <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
