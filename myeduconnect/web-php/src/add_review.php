<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}

$course_id = intval($_POST['course_id']);
$comment = $_POST['comment']; // stored exactly as submitted - no sanitization (stored XSS sink is in course.php on output)
$user_id = $_SESSION['user_id'];

$stmt = mysqli_prepare($conn, "INSERT INTO reviews (course_id, user_id, comment) VALUES (?, ?, ?)");
mysqli_stmt_bind_param($stmt, "iis", $course_id, $user_id, $comment);
mysqli_stmt_execute($stmt);

header("Location: /course.php?id=$course_id");
exit;
