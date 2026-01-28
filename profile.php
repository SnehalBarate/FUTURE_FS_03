<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit;
}

$email = $_SESSION['user_email'];

/* ================= USER INFO ================= */
$stmt = $conn->prepare("SELECT email, created_at FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

/* ================= WISHLIST COURSES ================= */
$stmtWish = $conn->prepare("
    SELECT c.*
    FROM courses c
    JOIN wishlist w ON c.id = w.course_id
    WHERE w.user_email = ?
");
$stmtWish->bind_param("s", $email);
$stmtWish->execute();
$wishlist_courses = $stmtWish->get_result();

$current = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Profile | Coursera AI</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<!-- ✅ NAVBAR (UNCHANGED) -->
<nav class="navbar">
    <div class="logo">🎓 Coursera AI</div>

    <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="dashboard.php">Dashboard</a>
        <a href="assessment.php">Assessment</a>
        <a href="profile.php" class="active">Profile</a>
        <a href="logout.php" class="logout">Logout</a>
        <button id="themeToggle" class="theme-btn">🌙</button>
    </div>
</nav>

<!-- 🔒 OLD LAYOUT (UNCHANGED) -->
<div class="layout layout-dashboard">

    <!-- SIDEBAR (UNCHANGED) -->
    <div class="sidebar">
        <h3>Coursera AI</h3>
        <a href="dashboard.php">📊 Dashboard</a>
        <a href="assessment.php">🧠 AI Roadmap</a>
        <a href="profile.php">👤 Profile</a>
        <a href="logout.php">🚪 Logout</a>
        <button id="themeToggleSide" class="toggle">Toggle Theme</button>
    </div>

    <!-- MAIN -->
    <div class="main">
        <div class="roadmap-card">

            <!-- ================= PROFILE INFO (UNCHANGED) ================= -->
            <h2>👤 My Profile</h2>
            <p style="text-align:center; opacity:0.7; margin-bottom:35px;">
                Manage your account
            </p>

            <div style="
                display:grid;
                grid-template-columns:repeat(auto-fit,minmax(240px,1fr));
                gap:20px;
                margin-bottom:35px;
            ">
                <div class="course-item">
                    <strong>Email</strong>
                    <p><?= htmlspecialchars($user['email']) ?></p>
                </div>

                <div class="course-item">
                    <strong>Joined On</strong>
                    <p><?= date("d M Y", strtotime($user['created_at'])) ?></p>
                </div>

                <div class="course-item">
                    <strong>Status</strong>
                    <span class="badge">Active</span>
                </div>
            </div>

            <!-- ACTIONS (UNCHANGED) -->
            <div style="display:flex;gap:14px;flex-wrap:wrap;margin-bottom:60px;">
                <a href="profile_edit.php" class="badge" style="padding:12px 18px;">
                    ✏️ Edit Profile
                </a>

                <a href="delete_account.php"
                   class="badge"
                   style="padding:12px 18px;background:rgba(239,68,68,.15);color:#ef4444;"
                   onclick="return confirm('Are you sure? This action cannot be undone.')">
                    🗑 Delete Account
                </a>
            </div>

            <!-- ================= WISHLIST SECTION (NEW) ================= -->
            <h2 style="text-align:center;">❤️ My Wishlist</h2>
            <p style="text-align:center;opacity:0.65;margin-bottom:30px;">
                Courses you’ve saved for later
            </p>

            <?php if ($wishlist_courses->num_rows > 0): ?>
                <?php while ($row = $wishlist_courses->fetch_assoc()): ?>
                    <div class="course-item">
                        <strong><?= htmlspecialchars($row['title']) ?></strong>
                        <p><?= htmlspecialchars($row['description']) ?></p>
                        <span class="badge"><?= htmlspecialchars($row['level']) ?></span>

                        <div style="margin-top:12px;display:flex;gap:14px;">
                            <a href="enroll.php?course_id=<?= $row['id'] ?>" class="btn-outline">
                                Enroll →
                            </a>
                            <a href="courses.php?wishlist=<?= $row['id'] ?>"
                               style="font-size:1.4rem;text-decoration:none;">
                                ❤️
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="text-align:center;opacity:0.7;">
                    No courses in wishlist yet.
                </p>
            <?php endif; ?>

        </div>
    </div>
</div>

<!-- ✅ THEME JS (UNCHANGED) -->
<script>
const toggleTop = document.getElementById("themeToggle");
const toggleSide = document.getElementById("themeToggleSide");

if (localStorage.getItem("theme") === "light") {
    document.body.classList.add("light");
    if (toggleTop) toggleTop.textContent = "🌞";
}

function toggleTheme() {
    document.body.classList.toggle("light");
    const isLight = document.body.classList.contains("light");
    localStorage.setItem("theme", isLight ? "light" : "dark");
    if (toggleTop) toggleTop.textContent = isLight ? "🌞" : "🌙";
}

toggleTop?.addEventListener("click", toggleTheme);
toggleSide?.addEventListener("click", toggleTheme);
</script>

</body>
</html>
