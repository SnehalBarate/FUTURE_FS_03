<?php
session_start();
require_once "config/db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === "" || $password === "") {
        $error = "All fields are required";
    } else {

        $stmt = $conn->prepare("SELECT email, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if (!$row) {
            $error = "Invalid email or password";
        } else {

            $dbPassword = $row['password'];

            // ✅ SUPPORT BOTH HASHED & PLAIN PASSWORDS
            $isValid =
                password_verify($password, $dbPassword) ||
                $password === $dbPassword;

            if (!$isValid) {
                $error = "Invalid email or password";
            } else {

                // ✅ AUTO-CONVERT PLAIN PASSWORD TO HASH
                if ($password === $dbPassword) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $update = $conn->prepare(
                        "UPDATE users SET password = ? WHERE email = ?"
                    );
                    $update->bind_param("ss", $newHash, $email);
                    $update->execute();
                }

                $_SESSION['user_email'] = $row['email'];
                header("Location: dashboard.php");
                exit;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login | Coursera AI</title>

<style>
*{
    box-sizing:border-box;
    font-family: Inter, Arial, sans-serif;
}

body{
    margin:0;
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    background:#f9fafb;
    color:#0f172a;
}

/* CARD */
.container{
    width:100%;
    max-width:380px;
    background:#ffffff;
    padding:38px;
    border-radius:18px;

    border:1px solid #e5e7eb;
    box-shadow:
        0 18px 45px rgba(0,0,0,0.12),
        inset 0 1px 0 rgba(255,255,255,0.6);

    transition: all 0.25s ease;
}

.container:hover{
    transform: translateY(-4px);
    box-shadow:
        0 22px 55px rgba(0,0,0,0.14),
        inset 0 1px 0 rgba(255,255,255,0.6);
}

h2{
    margin:0 0 6px;
    font-size:24px;
    font-weight:600;
    text-align:center;
}

.subtitle{
    text-align:center;
    font-size:14px;
    color:#6b7280;
    margin-bottom:28px;
}

/* Fields */
.field{
    margin-bottom:18px;
}

.field label{
    display:block;
    font-size:13px;
    font-weight:600;
    margin-bottom:6px;
    color:#374151;
}

.field input{
    width:100%;
    padding:11px 12px;
    border-radius:8px;
    border:1px solid #d1d5db;
    font-size:14px;
}

.field input:focus{
    outline:none;
    border-color:#2563eb;
    box-shadow:0 0 0 3px rgba(37,99,235,0.15);
}

/* Button */
button{
    width:100%;
    padding:12px;
    background:#2563eb;
    color:#ffffff;
    border:none;
    border-radius:10px;
    font-size:15px;
    font-weight:600;
    cursor:pointer;
    margin-top:6px;
}

button:hover{
    background:#1d4ed8;
}

/* Footer */
.footer{
    margin-top:22px;
    text-align:center;
    font-size:14px;
    color:#6b7280;
}

.footer a{
    color:#2563eb;
    font-weight:600;
    text-decoration:none;
}

/* Error */
.error{
    margin-top:14px;
    text-align:center;
    color:#dc2626;
    font-size:14px;
}
</style>
</head>

<body>

<div class="container">

<h2>Sign in</h2>
<p class="subtitle">Welcome back to Coursera AI</p>

<form method="POST" autocomplete="off">

    <div class="field">
        <label>Email</label>
        <input type="email" name="email" required autocomplete="off">
    </div>

    <div class="field">
        <label>Password</label>
        <input type="password" name="password" required autocomplete="new-password">
    </div>

    <button type="submit">Continue</button>

</form>

<?php if($error): ?>
<div class="error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="footer">
    New here? <a href="register.php">Create account</a>
</div>

</div>

</body>
</html>
