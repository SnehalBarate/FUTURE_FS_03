<?php
session_start();
require_once "config/db.php";
$user_email = $_SESSION['user_email'];

/* Stats */
$totalCourses = $conn->query("SELECT COUNT(*) c FROM courses")->fetch_assoc()['c'];

$enrolled = $conn->prepare("SELECT COUNT(*) c FROM enrollments WHERE user_email=?");
$enrolled->bind_param("s", $user_email);
$enrolled->execute();
$enrolledCount = $enrolled->get_result()->fetch_assoc()['c'];

$wishlist = $conn->prepare("SELECT COUNT(*) c FROM wishlist WHERE user_email=?");
$wishlist->bind_param("s", $user_email);
$wishlist->execute();
$wishlistCount = $wishlist->get_result()->fetch_assoc()['c'];


/* Protect dashboard */
if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit;
}
$email = $_SESSION['user_email'];

/* Get filter & search */
$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['search'] ?? '');

/* Fetch enrolled courses */
$stmt = $conn->prepare(
    "SELECT enrollments.id,
            courses.title,
            courses.description,
            enrollments.completed
     FROM enrollments
     JOIN courses ON enrollments.course_id = courses.id
     WHERE enrollments.user_email = ?"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

/* Analytics + store courses */
$total = 0;
$completed = 0;
$courses = [];

while ($row = $result->fetch_assoc()) {
    $courses[] = $row;
    $total++;
    if ($row['completed']) {
        $completed++;
    }
}

$progress = ($total > 0) ? round(($completed / $total) * 100) : 0;

/* Apply filter */
$courses = array_filter($courses, function ($c) use ($filter) {
    if ($filter === 'completed') return $c['completed'];
    if ($filter === 'active') return !$c['completed'];
    return true;
});

/* Apply search */
if ($search !== '') {
    $courses = array_filter($courses, function ($c) use ($search) {
        return stripos($c['title'], $search) !== false;
    });
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dashboard | Coursera AI</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<!-- NAVBAR (ADDED ONLY) -->
<nav class="navbar">
    <div class="logo">🎓 Coursera AI</div>

    <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="assessment.php">Assessment</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="logout">Logout</a>

        <!-- Theme toggle (uses existing theme.js) -->
        <button id="themeToggle" class="theme-btn">🌙</button>
    </div>
</nav>
<!-- END NAVBAR -->

<!-- 🔒 ORIGINAL DASHBOARD CODE (UNCHANGED) -->
<div class="layout layout-dashboard">

    <!-- SIDEBAR -->
    <div class="sidebar">
        <h3>Coursera AI</h3>

        <a href="dashboard.php">📊 Dashboard</a>
        <a href="assessment.php">🧠 AI Roadmap</a>
        <a href="profile.php">👤 Profile</a>
        <a href="profile_edit.php">✏️ Edit Profile</a>
        <a href="logout.php">🚪 Logout</a>

        <button id="themeToggle" class="toggle">Toggle Theme</button>
    </div>

    <!-- MAIN -->
    <div class="main">
        <div class="roadmap-card">

            <h2>📊 Learning Dashboard</h2>
            <p style="text-align:center; opacity:0.7; margin-bottom:35px;">
                Logged in as <strong><?= htmlspecialchars($email) ?></strong>
            </p>

            <!-- ================= ANALYTICS ================= -->
            <div style="
                display:grid;
                grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
                gap:20px;
                margin-bottom:35px;
            ">
                <div class="course-item">
                    <strong>📚 Total Courses</strong>
                    <p style="font-size:1.6rem;font-weight:800;margin-top:8px;">
                        <?= $total ?>
                    </p>
                </div>

                <div class="course-item">
                    <strong>✅ Completed</strong>
                    <p style="font-size:1.6rem;font-weight:800;margin-top:8px;">
                        <?= $completed ?>
                    </p>
                </div>

                <div class="course-item">
                    <strong>📈 Progress</strong>
                    <p style="font-size:1.6rem;font-weight:800;margin-top:8px;">
                        <?= $progress ?>%
                    </p>
                    <div style="
                        margin-top:10px;
                        height:8px;
                        background:rgba(255,255,255,0.15);
                        border-radius:20px;
                        overflow:hidden;
                    ">
                        <div style="
                            width:<?= $progress ?>%;
                            height:100%;
                            background:linear-gradient(135deg,var(--brand),var(--accent));
                        "></div>
                    </div>
                </div>
            </div>
            <!-- ================= END ANALYTICS ================= -->

            <!-- ================= SEARCH ================= -->
            <form method="GET" style="display:flex;gap:12px;margin-bottom:25px;">
                <input
                    name="search"
                    placeholder="Search course..."
                    value="<?= htmlspecialchars($search) ?>"
                >
                <button>Search</button>
            </form>

            <!-- ================= FILTER ================= -->
            <div style="display:flex;gap:14px;margin-bottom:25px;">
                <a href="?filter=all" class="badge">All</a>
                <a href="?filter=active" class="badge">In Progress</a>
                <a href="?filter=completed" class="badge">Completed</a>
            </div>

            <!-- ================= COURSE LIST ================= -->
            <?php if (count($courses) > 0): ?>
                <?php foreach ($courses as $course): ?>
                    <div class="course-item">
                        <strong><?= htmlspecialchars($course['title']) ?></strong>
                        <p><?= htmlspecialchars($course['description']) ?></p>

                        <?php if ($course['completed']): ?>
                            <span class="badge">Completed</span>
                        <?php else: ?>
                            <a href="toggle_complete.php?id=<?= $course['id'] ?>">
                                Mark as Completed →
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align:center; opacity:0.7;">
                    No courses found.
                </p>
            <?php endif; ?>

        </div>
    </div>

</div>

<!-- ================= THEME SYNC (TOP + SIDEBAR) ================= -->
<script>
const topToggle = document.getElementById("themeToggleTop");
const sideToggle = document.getElementById("themeToggle");

function applyTheme() {
    const isLight = localStorage.getItem("theme") === "light";
    document.body.classList.toggle("light", isLight);
    if (topToggle) topToggle.textContent = isLight ? "🌞" : "🌙";
}

applyTheme();

function toggleTheme() {
    const isLight = document.body.classList.toggle("light");
    localStorage.setItem("theme", isLight ? "light" : "dark");
    if (topToggle) topToggle.textContent = isLight ? "🌞" : "🌙";
}

topToggle?.addEventListener("click", toggleTheme);
sideToggle?.addEventListener("click", toggleTheme);
</script>

</body>
</html>
