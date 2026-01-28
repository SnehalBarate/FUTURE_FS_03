<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $career_goal = $_POST['career_goal'] ?? '';
    $domain      = $_POST['domain'] ?? '';
    $difficulty  = $_POST['difficulty'] ?? '';
    $quiz_ans    = $_POST['quiz_ans'] ?? '';

    if (!$career_goal || !$domain || !$difficulty || !$quiz_ans) {
        $error = "Please complete all fields";
    } elseif ($quiz_ans !== "mysqli_connect()") {
        $error = "Verification failed. Please select the correct answer.";
    } else {

        // ✅ MATCHES DB CATEGORIES
        if ($domain === "Web Development") {
            $mapped_category = "Development";
        } elseif ($domain === "Machine Learning") {
            $mapped_category = "Data Science";
        } else {
            $mapped_category = "Development";
        }

        $_SESSION['ai_category'] = $mapped_category;
        $_SESSION['ai_level'] = $difficulty;

        header("Location: courses.php?category=" . urlencode($mapped_category) . "&level=" . urlencode($difficulty));
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>AI Assessment | Coursera AI</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<!-- ================= NAVBAR ================= -->
<nav class="navbar">
    <div class="logo">🎓 Coursera AI</div>
    <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="dashboard.php">Dashboard</a>
        <a href="assessment.php" class="active">Assessment</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="logout">Logout</a>
        <button id="themeToggle" class="theme-btn">🌙</button>
    </div>
</nav>

<div class="layout layout-dashboard">

    <!-- ================= SIDEBAR ================= -->
    <div class="sidebar">
        <h3>Coursera AI</h3>
        <a href="dashboard.php">📊 Dashboard</a>
        <a href="assessment.php" class="active">🧠 Assessment</a>
        <a href="profile.php">👤 Profile</a>
        <a href="logout.php">🚪 Logout</a>
        <button id="themeToggleSide" class="toggle">Toggle Theme</button>
    </div>

    <!-- ================= MAIN ================= -->
    <div class="main">
        <div class="roadmap-card" style="max-width:820px;">

            <h2>🧠 AI Career Assessment</h2>
            <p style="text-align:center;opacity:.7;margin-bottom:32px;">
                Follow the steps to unlock your personalized roadmap
            </p>

            <!-- STEP INDICATOR -->
            <div style="
                display:flex;
                justify-content:space-between;
                font-size:.9rem;
                opacity:.75;
                margin-bottom:35px;
            ">
                <span>① Goal</span>
                <span>② Domain</span>
                <span>③ Level</span>
                <span>④ Verify</span>
            </div>

            <?php if (!empty($error)): ?>
                <div class="course-item" style="border-left-color:#ef4444;margin-bottom:25px;">
                    <strong><?= htmlspecialchars($error) ?></strong>
                </div>
            <?php endif; ?>

            <!-- ================= FORM ================= -->
            <form method="POST" class="course-item" style="padding:40px;max-width:520px;margin:auto;">

                <div style="margin-bottom:22px;">
                    <label style="font-weight:600;display:block;margin-bottom:6px;">
                        Career Goal
                    </label>
                    <select name="career_goal" required style="width:100%;padding:12px;">
                        <option value="">Select</option>
                        <option>Full Stack Developer</option>
                        <option>Data Scientist</option>
                    </select>
                </div>

                <div style="margin-bottom:22px;">
                    <label style="font-weight:600;display:block;margin-bottom:6px;">
                        Target Domain
                    </label>
                    <select name="domain" required style="width:100%;padding:12px;">
                        <option value="">Select</option>
                        <option>Web Development</option>
                        <option>Machine Learning</option>
                    </select>
                </div>

                <div style="margin-bottom:22px;">
                    <label style="font-weight:600;display:block;margin-bottom:6px;">
                        Difficulty Level
                    </label>
                    <select name="difficulty" required style="width:100%;padding:12px;">
                        <option value="">Select</option>
                        <option>Beginner</option>
                        <option>Intermediate</option>
                        <option>Advanced</option>
                    </select>
                </div>

                <div style="margin-bottom:30px;">
                    <label style="font-weight:600;display:block;margin-bottom:6px;">
                        Verification Question
                    </label>
                    <p style="font-size:.85rem;opacity:.7;margin-bottom:6px;">
                        Which PHP function is used to connect MySQL?
                    </p>
                    <select name="quiz_ans" required style="width:100%;padding:12px;">
                        <option value="">Select</option>
                        <option>mysqli_connect()</option>
                        <option>connect()</option>
                    </select>
                </div>

                <button style="width:100%;padding:14px;font-weight:700;">
                    Generate Roadmap
                </button>

            </form>

        </div>
    </div>
</div>

<script src="assets/js/theme.js"></script>
</body>
</html>
