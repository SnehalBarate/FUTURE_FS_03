<?php
require_once "config/db.php";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (strlen($password) < 6) {
        $error = "Password must be at least 6 characters";
    } else {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                "INSERT INTO users (email, password) VALUES (?, ?)"
            );
            $stmt->bind_param("ss", $email, $hash);
            $stmt->execute();
            header("Location: login.php");
            exit;
        } catch (mysqli_sql_exception $e) {
            $error = "Email already registered";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Register | Coursera AI</title>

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

<h2>Create account</h2>
<p class="subtitle">Start your learning journey</p>

<form method="POST" autocomplete="off">

    <div class="field">
        <label>Email</label>
        <input type="email" name="email" required autocomplete="off">
    </div>

    <div class="field">
        <label>Password</label>
        <input type="password" name="password" required autocomplete="new-password">
    </div>

    <button type="submit">Create account</button>

</form>

<?php if($error): ?>
<div class="error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="footer">
    Already have an account? <a href="login.php">Sign in</a>
</div>

</div>

</body>
</html>
