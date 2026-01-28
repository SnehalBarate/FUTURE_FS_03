<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit;
}

$user_email = $_SESSION['user_email'];
$course_id = (int)($_GET['course_id'] ?? 0);

if ($course_id <= 0) {
    header("Location: courses.php");
    exit;
}

$check = $conn->prepare(
    "SELECT id FROM enrollments WHERE user_email=? AND course_id=?"
);
$check->bind_param("si", $user_email, $course_id);
$check->execute();

if ($check->get_result()->num_rows === 0) {
    $stmt = $conn->prepare(
        "INSERT INTO enrollments (user_email, course_id) VALUES (?, ?)"
    );
    $stmt->bind_param("si", $user_email, $course_id);
    $stmt->execute();
}

header("Location: profile.php");
exit;
