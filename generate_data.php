<?php
session_start();
require_once "config/db.php";

/* OPTIONAL SECURITY (recommended) */
if (!isset($_SESSION['user_email'])) {
    die("Access denied");
}

/* MATCHES assessment.php */
$categories = [
    'Full Stack Developer',
    'Data Scientist'
];

$levels = ['Beginner', 'Intermediate', 'Advanced'];

$course_titles = [
    'Full Stack Developer' => [
        'HTML & CSS Foundations',
        'JavaScript Mastery',
        'PHP & MySQL Backend',
        'Laravel Framework',
        'REST API Development',
        'Git & GitHub',
        'Docker Basics'
    ],
    'Data Scientist' => [
        'Python for Data Science',
        'Pandas & NumPy',
        'Data Visualization',
        'Statistics for AI',
        'Machine Learning Basics',
        'TensorFlow Fundamentals'
    ]
];

$count = 0;

foreach ($categories as $cat) {
    foreach ($levels as $lvl) {
        if (!isset($course_titles[$cat])) continue;

        foreach ($course_titles[$cat] as $title) {

            $desc = "A $lvl level course designed for aspiring $cat professionals. 
                     Learn $title with practical, industry-focused examples.";

            /* PREVENT DUPLICATES */
            $stmt = $conn->prepare(
                "INSERT INTO courses (title, category, level, description)
                 SELECT ?, ?, ?, ?
                 WHERE NOT EXISTS (
                    SELECT 1 FROM courses
                    WHERE title = ? AND category = ? AND level = ?
                 )"
            );

            $stmt->bind_param(
                "sssssss",
                $title, $cat, $lvl, $desc,
                $title, $cat, $lvl
            );

            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $count++;
            }
        }
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Generate Courses</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body style="padding:40px;">

<div class="course-item" style="max-width:600px;margin:auto;text-align:center;">
    <h2>✅ Course Data Generated</h2>
    <p><strong><?= $count ?></strong> new courses added successfully.</p>

    <div style="margin-top:20px;">
        <a href="assessment.php">🧠 Test AI Roadmap</a> |
        <a href="courses.php">📚 View Courses</a> |
        <a href="dashboard.php">📊 Dashboard</a>
    </div>
</div>

</body>
</html>
