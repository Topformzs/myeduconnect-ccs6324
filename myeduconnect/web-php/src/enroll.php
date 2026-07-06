<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}
$course_id = intval($_GET['course_id']);
header("Location: /payment.php?course_id=$course_id");
exit;
