<?php
require_once __DIR__ . '/../db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: /login.php");
    exit;
}
include __DIR__ . '/../includes/header.php';

$users = mysqli_query($conn, "SELECT id, name, email, role FROM users");
$courses = mysqli_query($conn, "SELECT id, title, price FROM courses");
?>
<div class="container">
  <h2>Admin Panel</h2>

  <h3>Users</h3>
  <table>
    <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr>
    <?php while ($u = mysqli_fetch_assoc($users)): ?>
    <tr>
      <td><?php echo $u['id']; ?></td>
      <td><?php echo htmlspecialchars($u['name']); ?></td>
      <td><?php echo htmlspecialchars($u['email']); ?></td>
      <td><?php echo htmlspecialchars($u['role']); ?></td>
    </tr>
    <?php endwhile; ?>
  </table>

  <h3>Courses</h3>
  <table>
    <tr><th>ID</th><th>Title</th><th>Price</th></tr>
    <?php while ($c = mysqli_fetch_assoc($courses)): ?>
    <tr>
      <td><?php echo $c['id']; ?></td>
      <td><?php echo htmlspecialchars($c['title']); ?></td>
      <td>RM <?php echo htmlspecialchars($c['price']); ?></td>
    </tr>
    <?php endwhile; ?>
  </table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
