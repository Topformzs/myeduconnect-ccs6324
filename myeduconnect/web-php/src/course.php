<?php
require_once __DIR__ . '/db.php';
include __DIR__ . '/includes/header.php';

$id = intval($_GET['id'] ?? 0);
$course = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM courses WHERE id = $id"));
?>
<div class="container">
<?php if ($course): ?>
  <h2><?php echo htmlspecialchars($course['title']); ?></h2>
  <p><?php echo htmlspecialchars($course['description']); ?></p>
  <p class="price">RM <?php echo htmlspecialchars($course['price']); ?></p>
  <a href="/enroll.php?course_id=<?php echo $id; ?>" class="btn">Enrol Now</a>

  <h3 style="margin-top:32px;">Reviews</h3>
  <?php
  $reviews = mysqli_query($conn, "SELECT r.comment, u.name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.course_id = $id");
  while ($r = mysqli_fetch_assoc($reviews)):
  ?>
    <div class="review">
      <strong><?php echo htmlspecialchars($r['name']); ?>:</strong>
      <?php
        // VULNERABLE: Stored XSS - comment rendered without escaping (CWE-79)
        // Try posting a review containing: <script>alert(document.cookie)</script>
        echo $r['comment'];
      ?>
    </div>
  <?php endwhile; ?>

  <?php if (isset($_SESSION['user_id'])): ?>
    <form method="POST" action="/add_review.php" style="margin-top:20px;">
      <input type="hidden" name="course_id" value="<?php echo $id; ?>">
      <textarea name="comment" rows="3" placeholder="Write a review..." required style="width:100%;padding:8px;border-radius:6px;border:1px solid #D7DEE5;"></textarea>
      <button type="submit" style="margin-top:8px;">Post Review</button>
    </form>
  <?php endif; ?>

<?php else: ?>
  <p>Course not found.</p>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
