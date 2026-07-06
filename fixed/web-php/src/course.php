<?php
// FIX (CWE-79): all review comments now escaped with htmlspecialchars() on output.
// FIX: Content-Security-Policy header added to block inline script execution.
require_once __DIR__ . '/db.php';

// FIX (CWE-79): CSP header prevents injected <script> tags from executing
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline';");

include __DIR__ . '/includes/header.php';

$id = intval($_GET['id'] ?? 0);
$stmt = mysqli_prepare($conn, "SELECT * FROM courses WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$course = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
?>
<div class="container">
<?php if ($course): ?>
  <h2><?php echo htmlspecialchars($course['title']); ?></h2>
  <p><?php echo htmlspecialchars($course['description']); ?></p>
  <p class="price">RM <?php echo htmlspecialchars($course['price']); ?></p>
  <a href="/enroll.php?course_id=<?php echo $id; ?>" class="btn">Enrol Now</a>

  <h3 style="margin-top:32px;">Reviews</h3>
  <?php
  $rstmt = mysqli_prepare($conn, "SELECT r.comment, u.name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.course_id = ?");
  mysqli_stmt_bind_param($rstmt, "i", $id);
  mysqli_stmt_execute($rstmt);
  $reviews = mysqli_stmt_get_result($rstmt);
  while ($r = mysqli_fetch_assoc($reviews)):
  ?>
    <div class="review">
      <strong><?php echo htmlspecialchars($r['name']); ?>:</strong>
      <?php
        // FIX (CWE-79): htmlspecialchars() prevents stored XSS from executing
        echo htmlspecialchars($r['comment'], ENT_QUOTES, 'UTF-8');
      ?>
    </div>
  <?php endwhile; ?>

  <?php if (isset($_SESSION['user_id'])): ?>
    <form method="POST" action="/add_review.php" style="margin-top:20px;">
      <input type="hidden" name="course_id" value="<?php echo $id; ?>">
      <textarea name="comment" rows="3" placeholder="Write a review..." required
                style="width:100%;padding:8px;border-radius:6px;border:1px solid #D7DEE5;"></textarea>
      <button type="submit" style="margin-top:8px;">Post Review</button>
    </form>
  <?php endif; ?>

<?php else: ?>
  <p>Course not found.</p>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
