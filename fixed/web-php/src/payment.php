<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}
include __DIR__ . '/includes/header.php';

$course_id = intval($_GET['course_id'] ?? $_POST['course_id'] ?? 0);
$confirmed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $card = substr(preg_replace('/\D/', '', $_POST['card_number'] ?? '0000'), -4);
    $course = mysqli_fetch_assoc(mysqli_query($conn, "SELECT price FROM courses WHERE id = $course_id"));
    $amount = $course['price'] ?? 0;

    $stmt = mysqli_prepare($conn, "INSERT INTO payments (user_id, course_id, amount, card_last4, status) VALUES (?, ?, ?, ?, 'paid')");
    mysqli_stmt_bind_param($stmt, "iids", $user_id, $course_id, $amount, $card);
    mysqli_stmt_execute($stmt);

    mysqli_query($conn, "INSERT INTO enrolments (user_id, course_id) VALUES ($user_id, $course_id)");
    $confirmed = true;
}
?>
<div class="container auth-card">
<?php if ($confirmed): ?>
  <h2>Payment Successful</h2>
  <p>You are now enrolled. This is a mock payment form &mdash; no real card data is processed or stored beyond the last 4 digits for the demo.</p>
  <a href="/index.php" class="btn">Back to Home</a>
<?php else: ?>
  <h2>Mock Checkout</h2>
  <form method="POST">
    <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
    <label>Card Number (any digits &mdash; this is a mock form, no gateway is called)</label>
    <input type="text" name="card_number" maxlength="19" placeholder="4111 1111 1111 1111" required>
    <label>Expiry</label>
    <input type="text" name="expiry" placeholder="MM/YY" required>
    <button type="submit">Pay Now</button>
  </form>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
