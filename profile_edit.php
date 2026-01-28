<?php
session_start();
require_once "config/db.php";

/* ---------- AUTH CHECK ---------- */
if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit;
}

$message = "";
$message_type = "success";

/* ---------- FETCH USER ---------- */
$session_email = $_SESSION['user_email'];

$stmt = $conn->prepare("SELECT email, password FROM users WHERE email = ?");
$stmt->bind_param("s", $session_email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$current_email = $user['email'];
$db_password   = $user['password'];

/* ---------- HANDLE FORM ---------- */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    /* DELETE ACCOUNT */
    if (isset($_POST['delete_account'])) {
        $stmt = $conn->prepare("DELETE FROM enrollments WHERE user_email=?");
        $stmt->bind_param("s", $current_email);
        $stmt->execute();

        $stmt = $conn->prepare("DELETE FROM users WHERE email=?");
        $stmt->bind_param("s", $current_email);
        $stmt->execute();

        session_destroy();
        header("Location: login.php");
        exit;
    }

    /* VERIFY PASSWORD */
    $input_password = $_POST['current_password'] ?? '';
    $password_ok =
        password_verify($input_password, $db_password) ||
        $input_password === $db_password;

    if (!$password_ok) {
        $message = "Current password is incorrect";
        $message_type = "error";
    } else {

        /* UPDATE EMAIL */
        if (!empty($_POST['new_email'])) {
            if (!filter_var($_POST['new_email'], FILTER_VALIDATE_EMAIL)) {
                $message = "Invalid email address";
                $message_type = "error";
            } else {
                $stmt = $conn->prepare("UPDATE users SET email=? WHERE email=?");
                $stmt->bind_param("ss", $_POST['new_email'], $current_email);
                $stmt->execute();

                $_SESSION['user_email'] = $_POST['new_email'];
                $current_email = $_POST['new_email'];
                $message = "Email updated successfully";
            }
        }

        /* UPDATE PASSWORD */
        if (!empty($_POST['new_password'])) {
            if ($_POST['new_password'] !== ($_POST['confirm_password'] ?? '')) {
                $message = "Passwords do not match";
                $message_type = "error";
            } elseif (strlen($_POST['new_password']) < 6) {
                $message = "Password must be at least 6 characters";
                $message_type = "error";
            } else {
                $new_hash = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password=? WHERE email=?");
                $stmt->bind_param("ss", $new_hash, $current_email);
                $stmt->execute();
                $message = "Password updated successfully";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Profile | Coursera AI</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<!-- ================= NAVBAR ================= -->
<nav class="navbar">
    <div class="logo">🎓 Coursera AI</div>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="courses.php">Courses</a>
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
    <a href="profile.php">👤 Profile</a>
    <a href="logout.php">🚪 Logout</a>
    <button id="themeToggleSide" class="toggle" style="margin-top:20px;">
        Toggle Theme
    </button>
</div>

<!-- ================= MAIN ================= -->
<div class="main">
<div class="roadmap-card">

<h2>✏️ Edit Profile</h2>
<p style="text-align:center;opacity:0.65;margin-bottom:35px;">
Update your email or password securely
</p>

<!-- MESSAGE -->
<?php if ($message): ?>
    <div class="course-item"
         style="margin-bottom:30px;
         border-left-color:<?= $message_type === 'error' ? '#ef4444' : 'var(--accent)' ?>;">
        <strong><?= htmlspecialchars($message) ?></strong>
    </div>
<?php endif; ?>

<!-- CURRENT EMAIL -->
<div class="course-item" style="padding:26px;margin-bottom:30px;">
    <strong>Current Email</strong>
    <input type="email"
           value="<?= htmlspecialchars($current_email) ?>"
           readonly
           style="width:100%;margin-top:10px;padding:12px;">
</div>

<!-- ACCOUNT FORM -->
<div class="course-item" style="padding:36px;max-width:650px;margin:0 auto 60px;">
<form method="POST">

    <div style="margin-bottom:26px;">
        <label><b>Current Password</b> <span style="color:#ef4444">*</span></label>
        <input type="password" name="current_password" required
               placeholder="Enter current password"
               style="width:100%;padding:14px;margin-top:8px;">
    </div>

    <div style="margin-bottom:26px;">
        <label><b>New Email</b></label>
        <input type="email" name="new_email"
               placeholder="Enter new email"
               style="width:100%;padding:14px;margin-top:8px;">
    </div>

    <div style="margin-bottom:18px;">
        <label><b>New Password</b></label>
        <input type="password" name="new_password" id="newPassword"
               onkeyup="checkStrength()"
               placeholder="Enter new password"
               style="width:100%;padding:14px;margin-top:8px;">
        <small id="strengthText" style="opacity:0.75;"></small>
    </div>

    <div style="margin-bottom:30px;">
        <label><b>Confirm New Password</b></label>
        <input type="password" name="confirm_password"
               placeholder="Re-enter new password"
               style="width:100%;padding:14px;margin-top:8px;">
    </div>

    <button style="padding:14px 30px;">Update Profile</button>
</form>
</div>

<!-- DANGER ZONE -->
<div class="course-item"
     style="padding:30px;border-left-color:#ef4444;background:rgba(239,68,68,0.12);">

    <strong style="color:#ef4444;">Danger Zone</strong>
    <p style="margin:12px 0 18px;">
        Permanently delete your account and all data.
    </p>

    <form method="POST"
          onsubmit="return confirm('This will permanently delete your account. Continue?');">
        <input type="hidden" name="delete_account" value="1">
        <button style="background:#ef4444;padding:12px 24px;">
            Delete Account
        </button>
    </form>
</div>

</div>
</div>
</div>

<!-- ================= THEME + PASSWORD JS ================= -->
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

function checkStrength() {
    const pwd = document.getElementById("newPassword").value;
    const text = document.getElementById("strengthText");

    if (!pwd) { text.innerHTML = ""; return; }
    if (pwd.length < 6) {
        text.innerHTML = "Weak password";
        text.style.color = "#ef4444";
    } else if (/[A-Z]/.test(pwd) && /[0-9]/.test(pwd)) {
        text.innerHTML = "Strong password";
        text.style.color = "#22c55e";
    } else {
        text.innerHTML = "Medium strength";
        text.style.color = "#facc15";
    }
}
</script>

</body>
</html>
