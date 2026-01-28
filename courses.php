<?php
session_start();
require_once "config/db.php";

$user_email = $_SESSION['user_email'] ?? '';

/* ================= HANDLE RATING SUBMIT ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rate_course'])) {

    if (!$user_email) {
        header("Location: login.php");
        exit;
    }

    $course_id = (int) $_POST['course_id'];
    $rating    = (int) $_POST['rating'];
    $review    = trim($_POST['review'] ?? '');

    if ($rating >= 1 && $rating <= 5) {
        $stmt = $conn->prepare("
            INSERT INTO ratings (user_email, course_id, rating, review)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
            rating = VALUES(rating),
            review = VALUES(review)
        ");
        $stmt->bind_param("siis", $user_email, $course_id, $rating, $review);
        $stmt->execute();
    }

    header("Location: courses.php");
    exit;
}

/* ================= WISHLIST TOGGLE ================= */
if (isset($_GET['wishlist']) && $user_email !== '') {

    $course_id = (int) $_GET['wishlist'];

    $check = $conn->prepare(
        "SELECT id FROM wishlist WHERE user_email=? AND course_id=?"
    );
    $check->bind_param("si", $user_email, $course_id);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
        $del = $conn->prepare(
            "DELETE FROM wishlist WHERE user_email=? AND course_id=?"
        );
        $del->bind_param("si", $user_email, $course_id);
        $del->execute();
    } else {
        $add = $conn->prepare(
            "INSERT INTO wishlist (user_email, course_id) VALUES (?, ?)"
        );
        $add->bind_param("si", $user_email, $course_id);
        $add->execute();
    }

    header("Location: courses.php");
    exit;
}

/* ================= HELPER: COURSE RATING ================= */
function getCourseRating($conn, $course_id) {
    $stmt = $conn->prepare("
        SELECT ROUND(AVG(rating),1) AS avg_rating, COUNT(*) AS total
        FROM ratings WHERE course_id=?
    ");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/* ================= USER WISHLIST IDS ================= */
$wishlist_ids = [];
if ($user_email) {
    $w = $conn->prepare("SELECT course_id FROM wishlist WHERE user_email=?");
    $w->bind_param("s", $user_email);
    $w->execute();
    $wr = $w->get_result();
    while ($row = $wr->fetch_assoc()) {
        $wishlist_ids[] = $row['course_id'];
    }
}

/* ================= FILTERS ================= */
$search   = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');
$level    = trim($_GET['level'] ?? '');

/* ================= PAGINATION ================= */
$limit = 5;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

/* ================= BUILD QUERY ================= */
$sql = "SELECT * FROM courses WHERE 1=1";
$params = [];
$types  = "";

if ($search !== '') {
    $sql .= " AND (title LIKE ? OR category LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "sss";
}

if ($category !== '') {
    $sql .= " AND category=?";
    $params[] = $category;
    $types .= "s";
}

if ($level !== '') {
    $sql .= " AND level=?";
    $params[] = $level;
    $types .= "s";
}

$sql .= " LIMIT $limit OFFSET $offset";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Courses | Coursera AI</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="logo">🎓 Coursera AI</div>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="courses.php" class="active">Courses</a>
        <a href="assessment.php">Assessment</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="logout">Logout</a>
        <button id="themeToggle" class="theme-btn">🌙</button>
    </div>
</nav>

<div class="layout layout-dashboard">

<!-- SIDEBAR -->
<div class="sidebar">
    <h3>Coursera AI</h3>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="courses.php" class="active">📚 Courses</a>
    <a href="assessment.php">🧠 AI Roadmap</a>
    <a href="profile.php">👤 Profile</a>
    <button id="themeToggleSide" class="toggle" style="margin-top:20px;">Toggle Theme</button>
</div>

<!-- MAIN -->
<div class="main">
<div class="roadmap-card">

<h2>📚 Explore Courses</h2>

<form method="GET" style="display:flex;gap:14px;margin-bottom:35px;flex-wrap:wrap;">
    <input type="text" name="search" placeholder="Search..."
           value="<?= htmlspecialchars($search) ?>" style="flex:1;padding:12px;">
    <select name="category" style="padding:12px;">
        <option value="">All Categories</option>
        <?php foreach (['Development','Data Science','Design','Business'] as $cat): ?>
            <option value="<?= $cat ?>" <?= $category===$cat?'selected':'' ?>><?= $cat ?></option>
        <?php endforeach; ?>
    </select>
    <select name="level" style="padding:12px;">
        <option value="">All Levels</option>
        <?php foreach (['Beginner','Intermediate','Advanced'] as $lvl): ?>
            <option value="<?= $lvl ?>" <?= $level===$lvl?'selected':'' ?>><?= $lvl ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filter</button>
</form>

<?php if ($result->num_rows > 0): ?>
<?php while ($row = $result->fetch_assoc()): ?>
<?php $ratingData = getCourseRating($conn, $row['id']); ?>

<div class="course-item">
    <strong><?= htmlspecialchars($row['title']) ?></strong>
    <p><?= htmlspecialchars($row['description']) ?></p>

    <p>⭐ <?= $ratingData['avg_rating'] ?? '0' ?>/5 (<?= $ratingData['total'] ?> ratings)</p>

    <span class="badge"><?= $row['level'] ?></span>

    <div style="margin-top:12px;display:flex;gap:14px;flex-wrap:wrap;">
        <a href="enroll.php?course_id=<?= $row['id'] ?>" class="btn-outline">Enroll →</a>

        <a href="courses.php?wishlist=<?= $row['id'] ?>" style="font-size:1.4rem;">
            <?= in_array($row['id'], $wishlist_ids) ? '❤️' : '🤍' ?>
        </a>
    </div>

    <?php if ($user_email): ?>
    <form method="POST" style="margin-top:14px;">
        <input type="hidden" name="course_id" value="<?= $row['id'] ?>">
        <select name="rating" required>
            <option value="">Rate</option>
            <option value="5">⭐⭐⭐⭐⭐</option>
            <option value="4">⭐⭐⭐⭐</option>
            <option value="3">⭐⭐⭐</option>
            <option value="2">⭐⭐</option>
            <option value="1">⭐</option>
        </select>
        <input type="text" name="review" placeholder="Short review (optional)" style="padding:6px;">
        <button type="submit" name="rate_course" class="btn-outline">Submit</button>
    </form>
    <?php endif; ?>
</div>

<?php endwhile; ?>

<div style="text-align:center;margin-top:30px;">
    <?php if ($page > 1): ?><a href="?page=<?= $page-1 ?>" class="btn-outline">← Prev</a><?php endif; ?>
    <span style="margin:0 12px;">Page <?= $page ?></span>
    <?php if ($result->num_rows === $limit): ?><a href="?page=<?= $page+1 ?>" class="btn-outline">Next →</a><?php endif; ?>
</div>

<?php else: ?>
<p>No courses found.</p>
<?php endif; ?>

</div>
</div>
</div>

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
