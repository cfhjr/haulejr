<?php
/* ================= SESSION ================= */
session_start();

/* ================= DATABASE ================= */
$conn = new mysqli("localhost", "root", "", "cfhstreaming");
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$msg = "";

/* ================= HANDLE REGISTRATION ================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name       = trim($_POST["name"]);
    $email      = trim($_POST["email"]);
    $password   = $_POST["password"];
    $user_type  = $_POST["user_type"]; // User or Creator
    $phone      = trim($_POST["phone"] ?? "");
    $birth_date = trim($_POST["birth_date"] ?? "");

    if (!$name || !$email || !$password || !$user_type) {
        $msg = "❌ All required fields must be filled.";
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $msg = "❌ Email is already registered.";
        } else {
            // Hash the password
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // Insert user
            $stmt = $conn->prepare(
                "INSERT INTO users (name, phone, user_type, birth_date, email, password) 
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("ssssss", $name, $phone, $user_type, $birth_date, $email, $hash);
            if ($stmt->execute()) {
                $msg = "✅ Registration successful. Redirecting to login...";
                header("refresh:2;url=login.php");
            } else {
                $msg = "❌ Registration failed. Try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>StreamX | Register</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{
    min-height:100vh;
    font-family:Arial, Helvetica, sans-serif;
    background: linear-gradient(to right, rgba(0,0,0,.85), rgba(0,0,0,.3)),
                url("https://images.unsplash.com/photo-1497032205916-ac775f0649ae");
    background-size:cover;
    background-position:center;
    display:flex;
    align-items:center;
    justify-content:center;
    color:#fff;
}
.register-card{
    width:380px;
    background:rgba(15,15,26,.85);
    backdrop-filter:blur(10px);
    padding:30px;
    border-radius:12px;
    box-shadow:0 20px 40px rgba(0,0,0,.6);
}
.register-card h2{text-align:center;margin-bottom:10px;font-size:26px;color:#ff3d00;}
.register-card p.subtitle{text-align:center;font-size:14px;color:#bbb;margin-bottom:20px;}
.register-card input,
.register-card select{width:100%;padding:12px;margin-bottom:14px;border-radius:6px;border:none;outline:none;background:#1b1b2f;color:#fff;}
.register-card input::placeholder{color:#aaa;}
.register-card select{color:#ddd;}
.register-card button{width:100%;padding:12px;border:none;border-radius:6px;background:#ff3d00;color:#fff;font-size:16px;font-weight:bold;cursor:pointer;transition:.3s;}
.register-card button:hover{background:#e63600;}
#msg{text-align:center;margin-top:12px;font-size:14px;}
.register-footer{margin-top:18px;text-align:center;font-size:14px;}
.register-footer a{color:#ff3d00;text-decoration:none;font-weight:bold;}
.register-footer a:hover{text-decoration:underline;}
@media(max-width:420px){.register-card{width:90%;}}
</style>
</head>
<body>

<div class="register-card">
    <h2>🎬 StreamX</h2>
    <p class="subtitle">Create your streaming account</p>

    <form method="POST">
        <input type="text" name="name" placeholder="Full Name" required>
        <input type="email" name="email" placeholder="Email address" required>
        <input type="password" name="password" placeholder="Password" required>
        <input type="text" name="phone" placeholder="Phone Number (Optional)">
        <input type="date" name="birth_date" placeholder="Birth Date (Optional)">

        <select name="user_type" required>
            <option value="User">Viewer</option>
            <option value="Creator">Content Creator</option>
        </select>

        <button type="submit">Create Account</button>
    </form>

    <div id="msg"><?= htmlspecialchars($msg) ?></div>

    <div class="register-footer">
        Already have an account? <a href="login.php">Login</a>
    </div>
</div>

</body>
</html>
