<?php
session_start();

/* ================= DATABASE ================= */
$conn = new mysqli("localhost","root","","cfhstreaming");
if($conn->connect_error) die("DB Error");

/* ================= AUTH ================= */
if(!isset($_SESSION['user'])) header("Location: ../index.php");

/* ================= STATISTICS ================= */
$totalVideos    = $conn->query("SELECT COUNT(*) c FROM videos")->fetch_assoc()['c'];
$pendingVideos  = $conn->query("SELECT COUNT(*) c FROM videos WHERE status='pending'")->fetch_assoc()['c'];
$approvedVideos = $conn->query("SELECT COUNT(*) c FROM videos WHERE status='approved'")->fetch_assoc()['c'];
$deniedVideos   = $conn->query("SELECT COUNT(*) c FROM videos WHERE status='denied'")->fetch_assoc()['c'];

/* ================= PASSWORD CHANGE ================= */
$msg = "";
$success = false;

function strongPassword($p){
    return preg_match(
        "/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/",
        $p
    );
}

if(isset($_POST['change_password'])){
    $current = $_POST['current_password'];
    $new     = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    if($new !== $confirm){
        $msg = "❌ Passwords do not match";
    }
    elseif(!strongPassword($new)){
        $msg = "❌ Password must be at least 8 characters and include uppercase, lowercase, number & symbol";
    } else {
        $row = $conn->query(
            "SELECT password FROM users WHERE id=".$_SESSION['user']['id']
        )->fetch_assoc();

        if($row && password_verify($current,$row['password'])){
            $hash = password_hash($new,PASSWORD_DEFAULT);
            $conn->query(
                "UPDATE users SET password='$hash' WHERE id=".$_SESSION['user']['id']
            );
            $success = true;
        } else {
            $msg = "❌ Current password incorrect";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>

<style>
*{box-sizing:border-box;margin:0;padding:0}
body{
    font-family:"Segoe UI",Arial,sans-serif;
    background:#f1f5f9;
    color:#1e293b;
}

/* ===== SIDEBAR ===== */
.sidebar{
    width:270px;
    height:100vh;
    position:fixed;
    background:linear-gradient(180deg,darkblue,#0f172a);
    padding:30px 0;
    box-shadow:4px 0 25px rgba(0,0,0,.25);
}
.sidebar h2{
    text-align:center;
    color:#e0f2fe;
    margin-bottom:45px;
}
.sidebar a{
    display:flex;
    gap:12px;
    padding:15px 28px;
    color:#94a3b8;
    text-decoration:none;
    transition:.3s;
    border-left:4px solid transparent;
}
.sidebar a:hover{
    background:purple;
    color:#fff;
    border-left-color:#22d3ee;
}
.logout{
    margin:22px;
    padding:13px;
    background:linear-gradient(135deg,#ef4444,#dc2626);
    color:#fff;
    text-align:center;
    border-radius:12px;
    text-decoration:none;
    font-weight:600;
}

/* ===== MAIN ===== */
.main{margin-left:270px;padding:34px}

/* ===== HEADER ===== */
.header{
    background:#fff;
    padding:28px;
    border-radius:16px;
    box-shadow:0 10px 30px rgba(0,0,0,.08);
    margin-bottom:26px;
}
.header p{color:#64748b;margin-top:6px}

/* ===== STATS ===== */
.stats{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:24px;
    margin-bottom:38px;
}
.stat{
    background:#fff;
    padding:26px;
    border-radius:18px;
    text-align:center;
    box-shadow:0 12px 30px rgba(0,0,0,.08);
}
.stat b{font-size:32px}
.total{border-left:6px solid #6366f1}
.pending{border-left:6px solid #facc15}
.approved{border-left:6px solid #22c55e}
.denied{border-left:6px solid #ef4444}

/* ===== CARDS ===== */
.cards{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(260px,1fr));
    gap:28px;
}
.card{
    background:#fff;
    padding:30px;
    border-radius:20px;
    text-align:center;
    box-shadow:0 14px 35px rgba(0,0,0,.08);
}
.card a{
    display:inline-block;
    margin-top:12px;
    padding:12px 26px;
    background:linear-gradient(135deg,#22d3ee,#06b6d4);
    color:#fff;
    border-radius:10px;
    text-decoration:none;
    font-weight:600;
}

/* ===== MODAL ===== */
.modal{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,.7);
    z-index:999;
    align-items:center;
    justify-content:center;
}
.modal-box{
    background:#fff;
    width:430px;
    padding:28px;
    border-radius:18px;
}
.modal-box input{
    width:100%;
    padding:12px;
    margin-top:12px;
}
.modal-box button{
    width:100%;
    padding:12px;
    margin-top:14px;
    border:none;
    border-radius:10px;
    font-weight:600;
}
.save{background:#22d3ee;color:#fff}
.close{background:#e5e7eb}
.msg{margin:10px 0;font-weight:600}
.rules{
    font-size:13px;
    color:#64748b;
    margin-top:8px;
}
</style>
</head>

<body>

<div class="sidebar">
    <h2>🎬 CfH_Stream Admin</h2>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="approve.php">✅ Approve Videos</a>
    <a href="users.php">👥 Manage Users</a>
    <a href="report.php">📈 Reports</a>
    <a href="#" onclick="openProfile()">👤 Profile</a>
    <a href="../index.php" class="logout">🚪 Logout</a>
</div>

<div class="main">

    <div class="header">
        <h2>Admin Dashboard</h2>
        <p>Welcome back, Admin 👋</p>
    </div>

    <div class="stats">
        <div class="stat total"><h4>Total Videos</h4><b><?= $totalVideos ?></b></div>
        <div class="stat pending"><h4>Pending</h4><b><?= $pendingVideos ?></b></div>
        <div class="stat approved"><h4>Approved</h4><b><?= $approvedVideos ?></b></div>
        <div class="stat denied"><h4>Denied</h4><b><?= $deniedVideos ?></b></div>
    </div>

    <div class="cards">
        <div class="card"><h3>🎥 Pending</h3><a href="approve.php">Review</a></div>
        <div class="card"><h3>👥 Users</h3><a href="users.php">Manage</a></div>
        <div class="card"><h3>📊 Reports</h3><a href="report.php">Open</a></div>
    </div>

</div>

<!-- PROFILE MODAL -->
<div id="profileModal" class="modal">
    <div class="modal-box">
        <h3>🔐 Change Password</h3>

        <?php if($msg): ?><div class="msg"><?= $msg ?></div><?php endif; ?>

        <form method="POST">
            <input type="password" name="current_password" placeholder="Current password" required>
            <input type="password" name="new_password" placeholder="New password" required>
            <input type="password" name="confirm_password" placeholder="Confirm new password" required>
            <div class="rules">
                Must be 8+ chars, include uppercase, lowercase, number & symbol
            </div>
            <button class="save" name="change_password">Update Password</button>
        </form>

        <button class="close" onclick="closeProfile()">Close</button>
    </div>
</div>

<?php if($success): ?>
<script>
alert("✅ Password updated successfully");
</script>
<?php endif; ?>

<script>
function openProfile(){
    document.getElementById("profileModal").style.display="flex";
}
function closeProfile(){
    document.getElementById("profileModal").style.display="none";
}
</script>

</body>
</html>
