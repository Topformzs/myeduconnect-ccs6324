<?php
require_once __DIR__ . '/db.php';
include __DIR__ . '/includes/header.php';

$search = $_GET['q'] ?? '';

if ($search !== '') {
    // VULNERABLE: SQL Injection via search box, no parameterization (CWE-89)
    // Try: ' UNION SELECT id,username,password,role,1 FROM users -- 
    $query = "SELECT * FROM courses WHERE title LIKE '%$search%' OR description LIKE '%$search%'";
} else {
    $query = "SELECT * FROM courses";
}
$result = mysqli_query($conn, $query);
?>
<div class="container">
  <h2>Browse Courses</h2>
  <form method="GET">
    <input type="text" name="q" placeholder="Search courses..." value="<?php echo htmlspecialchars($search); ?>" style="padding:8px;width:60%;border-radius:6px;border:1px solid #D7DEE5;">
    <button type="submit">Search</button>
  </form>
  <div class="course-grid">
  <?php if ($result): ?>
    <?php while ($course = mysqli_fetch_assoc($result)): ?>
      <div class="course-card">
        <h3><?php echo htmlspecialchars($course['title']); ?></h3>
        <p><?php echo htmlspecialchars($course['description']); ?></p>
        <p class="price">RM <?php echo htmlspecialchars($course['price']); ?></p>
        <a href="/course.php?id=<?php echo (int)$course['id']; ?>">View Course</a>
      </div>
    <?php endwhile; ?>
  <?php else: ?>
    <!-- Intentionally verbose DB error - aids error-based SQLi discovery -->
    <p class="alert">Query error: <?php echo mysqli_error($conn); ?></p>
  <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
