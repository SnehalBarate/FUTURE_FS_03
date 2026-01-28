<?php
session_start();
require_once "config/db.php";
$isLoggedIn = isset($_SESSION['user_email']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Coursera AI | Smart Learning</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<nav class="navbar">
    <div class="logo">🎓 Coursera AI</div>
    <div class="nav-links">
        <a href="index.php" class="active">Home</a>
        <a href="courses.php">Courses</a>

        <?php if ($isLoggedIn): ?>
            <a href="dashboard.php">Dashboard</a>
            <a href="assessment.php">Assessment</a>
            <a href="profile.php">Profile</a>
            <a href="logout.php" class="logout">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        <?php endif; ?>

        <button id="themeToggle" class="theme-btn">🌙</button>
    </div>
</nav>

<div class="layout">
<div class="main">

<div class="roadmap-card hero-card">
    <h1>AI-Powered Learning & Career Roadmaps</h1>
    <p style="opacity:.75;margin:20px 0 30px;">
        Personalized learning paths powered by AI
    </p>

    <?php if ($isLoggedIn): ?>
        <a href="dashboard.php" class="btn-primary">Go to Dashboard</a>
    <?php else: ?>
        <a href="register.php" class="btn-primary">Get Started</a>
        <a href="login.php" class="btn-outline">Login</a>
    <?php endif; ?>
</div>

<!-- ✅ POPULAR COURSES -->
<div class="roadmap-card course-section">
    <h2>🔥 Popular Courses</h2>
    <p style="opacity:.7;text-align:center;margin-bottom:30px;">
        Based on student enrollments
    </p>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:24px;">
        <?php
        $stmt = $conn->prepare("
            SELECT c.id, c.title, c.description, c.level,
                   COUNT(e.id) AS enroll_count
            FROM courses c
            LEFT JOIN enrollments e ON c.id = e.course_id
            GROUP BY c.id
            ORDER BY enroll_count DESC
            LIMIT 6
        ");
        $stmt->execute();
        $res = $stmt->get_result();

        while ($course = $res->fetch_assoc()):
        ?>
            <div class="course-item">
                <strong><?= htmlspecialchars($course['title']) ?></strong>
                <p><?= htmlspecialchars($course['description']) ?></p>
                <span class="badge"><?= $course['level'] ?></span>
                <p style="font-size:.75rem;opacity:.6;margin-top:6px;">
                    👥 Enrolled: <?= $course['enroll_count'] ?>
                </p>
            </div>
        <?php endwhile; ?>
    </div>

    <div style="text-align:center;margin-top:40px;">
        <a href="courses.php" class="btn-primary">View All Courses →</a>
    </div>
</div>

</div>
</div>

<footer class="footer">
    <span>© <?= date("Y") ?> Coursera AI</span>
</footer>

<script>
const toggle = document.getElementById("themeToggle");
if (localStorage.getItem("theme") === "light") {
    document.body.classList.add("light");
    toggle.textContent = "🌞";
}
toggle.onclick = () => {
    document.body.classList.toggle("light");
    const light = document.body.classList.contains("light");
    localStorage.setItem("theme", light ? "light" : "dark");
    toggle.textContent = light ? "🌞" : "🌙";
};
</script>

</body>
</html>
