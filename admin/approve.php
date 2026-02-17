<?php
/* =====================================================
   VIDEO STREAMING (RANGE SUPPORT)
===================================================== */
if (isset($_GET['cfhstreaming'])) {
    $cfhstreaming = urldecode($_GET['cfhstreaming']);
    $baseDir = realpath("C:/xampp/htdocs/haule/uploads/videos");
    $file = realpath("C:/xampp/htdocs/" . $cfhstreaming);

    if (!$file || strpos($file, $baseDir) !== 0 || !file_exists($file)) {
        http_response_code(404);
        exit;
    }

    $size = filesize($file);
    $start = 0;
    $end = $size - 1;

    if (isset($_SERVER['HTTP_RANGE'])) {
        if (preg_match('/bytes=(\d+)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
            $start = (int)$m[1];
            if ($m[2] !== '') $end = (int)$m[2];
            header("HTTP/1.1 206 Partial Content");
            header("Content-Range: bytes $start-$end/$size");
        }
    }

    header("Content-Type: video/mp4");
    header("Content-Length: " . ($end - $start + 1));
    header("Accept-Ranges: bytes");
    header("Cache-Control: no-cache");
    header("Pragma: no-cache");

    if (ob_get_level()) ob_end_clean();

    $fp = fopen($file, "rb");
    fseek($fp, $start);

    while (!feof($fp) && ftell($fp) <= $end) {
        echo fread($fp, 8192);
        flush();
    }

    fclose($fp);
    exit;
}

/* =====================================================
   SESSION
===================================================== */
session_start();

/* =====================================================
   DATABASE
===================================================== */
$conn = new mysqli("localhost","root","","cfhstreaming");
if ($conn->connect_error) die("DB Error");

/* =====================================================
   VIDEO ACTIONS
===================================================== */
$msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['approve'])) {
        $id = (int)$_POST['approve'];
        $conn->query("UPDATE videos SET status='Approved' WHERE id=$id");
        $msg = "✅ Video approved";
    }

    if (isset($_POST['deny'])) {
        $id = (int)$_POST['deny'];
        $conn->query("UPDATE videos SET status='Denied' WHERE id=$id"); // Save as Denied
        $msg = "❌ Video denied";
    }

    if (isset($_POST['delete'])) {
        $id = (int)$_POST['delete'];
        $row = $conn->query("SELECT video_path FROM videos WHERE id=$id")->fetch_assoc();
        if ($row) {
            $fp = realpath("C:/xampp/htdocs/" . $row['video_path']);
            if ($fp && file_exists($fp)) unlink($fp);
        }
        $conn->query("DELETE FROM videos WHERE id=$id");
        $msg = "🗑 Video deleted";
    }
}

/* =====================================================
   PAGINATION
===================================================== */
$limit = 10;
$page = isset($_GET['page']) ? max(1,(int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;
$totalVideos = $conn->query("SELECT COUNT(*) AS c FROM videos")->fetch_assoc()['c'];
$totalPages = ceil($totalVideos / $limit);

/* =====================================================
   FETCH VIDEOS
===================================================== */
$videos = $conn->query("
    SELECT v.*, u.name AS uploader
    FROM videos v
    LEFT JOIN users u ON u.id = v.user_id
    ORDER BY v.created_at DESC
    LIMIT $limit OFFSET $offset
");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Admin | Video Moderation</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:Arial}
body{background:#f2f4f7}
.admin-layout{display:flex;min-height:100vh}
.sidebar{width:240px;background:linear-gradient(100deg,lightgray,#0f766e);padding:25px}
.sidebar a{display:block;padding:12px;margin-bottom:8px;color:#000;text-decoration:none;border-radius:8px;font-weight:bold}
.sidebar a.active,.sidebar a:hover{background:purple;color:#fff}
.sidebar .logout{background:#b91c1c;color:#fff}
.main{flex:1}
.header{background:#1e88e5;color:#fff;padding:16px 30px;font-size:18px;font-weight:bold}
.container{padding:30px}
.msg{background:#e8f5e9;color:#065f46;padding:12px;border-radius:6px;margin-bottom:20px}

table{width:100%;background:#fff;border-collapse:collapse}
th,td{padding:14px;text-align:center;border-bottom:1px solid #ddd}
.badge{padding:5px 12px;border-radius:4px;color:#fff;font-size:12px}
.Pending{background:#f59e0b}
.Approved{background:#10b981}
.Denied{background:#ef4444} /* Red for Denied */
.actions{display:flex;gap:6px;justify-content:center}
.actions button{border:none;padding:6px 10px;border-radius:4px;color:#fff;font-weight:bold;cursor:pointer}
.view{background:#06b6d4}
.approve{background:#22c55e}
.deny{background:#ef4444}
.delete{background:#64748b}
.pagination{margin-top:15px;text-align:center}
.pagination a{padding:8px 12px;margin:0 4px;background:#ddd;color:#000;text-decoration:none;border-radius:4px}
.pagination a.active{background:#1e88e5;color:#fff}
.modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);justify-content:center;align-items:center}
.modal-box{width:900px;height:506px;background:#000}
video{width:100%;height:100%;object-fit:contain}
</style>
</head>
<body>

<div class="admin-layout">
<aside class="sidebar">
<a class="active">Moderation</a>
<a href="dashboard.php">Dashboard</a>
<a href="../index.php" class="logout">Logout</a>
</aside>

<div class="main">
<div class="header">Video Moderation Panel</div>
<div class="container">

<?php if($msg): ?>
<div class="msg"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<table>
<tr>
<th>#</th><th>Title</th><th>Uploader</th><th>Status</th><th>Actions</th>
</tr>

<?php 
$counter = $offset + 1;
while($v = $videos->fetch_assoc()): 

    // Normalize the status and force first-letter uppercase
    $status = ucfirst(strtolower($v['status']));
?>
<tr>
<td><?= $counter++ ?></td>
<td><?= htmlspecialchars($v['title']) ?></td>
<td><?= htmlspecialchars($v['uploader'] ?? 'Unknown') ?></td>
<td><span class="badge <?= $status ?>"><?= $status ?></span></td>
<td class="actions">
<button class="view" onclick="openVideo('<?= $v['video_path'] ?>')">View</button>
<form method="POST"><button class="approve" name="approve" value="<?= $v['id'] ?>">✔</button></form>
<form method="POST"><button class="deny" name="deny" value="<?= $v['id'] ?>">✖</button></form>
<form method="POST"><button class="delete" name="delete" value="<?= $v['id'] ?>">🗑</button></form>
</td>
</tr>
<?php endwhile; ?>

</table>

<div class="pagination">
<?php for($i=1;$i<=$totalPages;$i++): ?>
<a href="?page=<?= $i ?>" class="<?= $i==$page?'active':'' ?>"><?= $i ?></a>
<?php endfor; ?>
</div>

</div>
</div>
</div>

<div class="modal" id="modal" onclick="closeVideo()">
<div class="modal-box" onclick="event.stopPropagation()">
<video id="player" controls autoplay>
<source id="src" type="video/mp4">
</video>
</div>
</div>

<script>
function openVideo(f){
    document.getElementById("src").src="?cfhstreaming="+encodeURIComponent(f);
    document.getElementById("player").load();
    document.getElementById("modal").style.display="flex";
}
function closeVideo(){
    document.getElementById("player").pause();
    document.getElementById("modal").style.display="none";
}
</script>

</body>
</html>
<?php
/* =====================================================
   VIDEO STREAMING (RANGE SUPPORT)
===================================================== */
if (isset($_GET['cfhstreaming'])) {
    $cfhstreaming = urldecode($_GET['cfhstreaming']);
    $baseDir = realpath("C:/xampp/htdocs/haule/uploads/videos");
    $file = realpath("C:/xampp/htdocs/" . $cfhstreaming);

    if (!$file || strpos($file, $baseDir) !== 0 || !file_exists($file)) {
        http_response_code(404);
        exit;
    }

    $size = filesize($file);
    $start = 0;
    $end = $size - 1;

    if (isset($_SERVER['HTTP_RANGE'])) {
        if (preg_match('/bytes=(\d+)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
            $start = (int)$m[1];
            if ($m[2] !== '') $end = (int)$m[2];
            header("HTTP/1.1 206 Partial Content");
            header("Content-Range: bytes $start-$end/$size");
        }
    }

    header("Content-Type: video/mp4");
    header("Content-Length: " . ($end - $start + 1));
    header("Accept-Ranges: bytes");
    header("Cache-Control: no-cache");
    header("Pragma: no-cache");

    if (ob_get_level()) ob_end_clean();

    $fp = fopen($file, "rb");
    fseek($fp, $start);

    while (!feof($fp) && ftell($fp) <= $end) {
        echo fread($fp, 8192);
        flush();
    }

    fclose($fp);
    exit;
}

/* =====================================================
   SESSION
===================================================== */
session_start();

/* =====================================================
   DATABASE
===================================================== */
$conn = new mysqli("localhost","root","","cfhstreaming");
if ($conn->connect_error) die("DB Error");

/* =====================================================
   VIDEO ACTIONS
===================================================== */
$msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['approve'])) {
        $id = (int)$_POST['approve'];
        $conn->query("UPDATE videos SET status='Approved' WHERE id=$id");
        $msg = "✅ Video approved";
    }

    if (isset($_POST['deny'])) {
        $id = (int)$_POST['deny'];
        $conn->query("UPDATE videos SET status='Denied' WHERE id=$id"); // Save as Denied
        $msg = "❌ Video denied";
    }

    if (isset($_POST['delete'])) {
        $id = (int)$_POST['delete'];
        $row = $conn->query("SELECT video_path FROM videos WHERE id=$id")->fetch_assoc();
        if ($row) {
            $fp = realpath("C:/xampp/htdocs/" . $row['video_path']);
            if ($fp && file_exists($fp)) unlink($fp);
        }
        $conn->query("DELETE FROM videos WHERE id=$id");
        $msg = "🗑 Video deleted";
    }
}

/* =====================================================
   PAGINATION
===================================================== */
$limit = 10;
$page = isset($_GET['page']) ? max(1,(int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;
$totalVideos = $conn->query("SELECT COUNT(*) AS c FROM videos")->fetch_assoc()['c'];
$totalPages = ceil($totalVideos / $limit);

/* =====================================================
   FETCH VIDEOS
===================================================== */
$videos = $conn->query("
    SELECT v.*, u.name AS uploader
    FROM videos v
    LEFT JOIN users u ON u.id = v.user_id
    ORDER BY v.created_at DESC
    LIMIT $limit OFFSET $offset
");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Admin | Video Moderation</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:Arial}
body{background:#f2f4f7}
.admin-layout{display:flex;min-height:100vh}
.sidebar{width:240px;background:linear-gradient(100deg,lightgray,#0f766e);padding:25px}
.sidebar a{display:block;padding:12px;margin-bottom:8px;color:#000;text-decoration:none;border-radius:8px;font-weight:bold}
.sidebar a.active,.sidebar a:hover{background:purple;color:#fff}
.sidebar .logout{background:#b91c1c;color:#fff}
.main{flex:1}
.header{background:#1e88e5;color:#fff;padding:16px 30px;font-size:18px;font-weight:bold}
.container{padding:30px}
.msg{background:#e8f5e9;color:#065f46;padding:12px;border-radius:6px;margin-bottom:20px}

table{width:100%;background:#fff;border-collapse:collapse}
th,td{padding:14px;text-align:center;border-bottom:1px solid #ddd}
.badge{padding:5px 12px;border-radius:4px;color:#fff;font-size:12px}
.Pending{background:#f59e0b}
.Approved{background:#10b981}
.Denied{background:#ef4444} /* Red for Denied */
.actions{display:flex;gap:6px;justify-content:center}
.actions button{border:none;padding:6px 10px;border-radius:4px;color:#fff;font-weight:bold;cursor:pointer}
.view{background:#06b6d4}
.approve{background:#22c55e}
.deny{background:#ef4444}
.delete{background:#64748b}
.pagination{margin-top:15px;text-align:center}
.pagination a{padding:8px 12px;margin:0 4px;background:#ddd;color:#000;text-decoration:none;border-radius:4px}
.pagination a.active{background:#1e88e5;color:#fff}
.modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);justify-content:center;align-items:center}
.modal-box{width:900px;height:506px;background:#000}
video{width:100%;height:100%;object-fit:contain}
</style>
</head>
<body>

<div class="admin-layout">
<aside class="sidebar">
<a class="active">Moderation</a>
<a href="dashboard.php">Dashboard</a>
<a href="../index.php" class="logout">Logout</a>
</aside>

<div class="main">
<div class="header">Video Moderation Panel</div>
<div class="container">

<?php if($msg): ?>
<div class="msg"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<table>
<tr>
<th>#</th><th>Title</th><th>Uploader</th><th>Status</th><th>Actions</th>
</tr>

<?php 
$counter = $offset + 1;
while($v = $videos->fetch_assoc()): 

    // Normalize the status and force first-letter uppercase
    $status = ucfirst(strtolower($v['status']));
?>
<tr>
<td><?= $counter++ ?></td>
<td><?= htmlspecialchars($v['title']) ?></td>
<td><?= htmlspecialchars($v['uploader'] ?? 'Unknown') ?></td>
<td><span class="badge <?= $status ?>"><?= $status ?></span></td>
<td class="actions">
<button class="view" onclick="openVideo('<?= $v['video_path'] ?>')">View</button>
<form method="POST"><button class="approve" name="approve" value="<?= $v['id'] ?>">✔</button></form>
<form method="POST"><button class="deny" name="deny" value="<?= $v['id'] ?>">✖</button></form>
<form method="POST"><button class="delete" name="delete" value="<?= $v['id'] ?>">🗑</button></form>
</td>
</tr>
<?php endwhile; ?>

</table>

<div class="pagination">
<?php for($i=1;$i<=$totalPages;$i++): ?>
<a href="?page=<?= $i ?>" class="<?= $i==$page?'active':'' ?>"><?= $i ?></a>
<?php endfor; ?>
</div>

</div>
</div>
</div>

<div class="modal" id="modal" onclick="closeVideo()">
<div class="modal-box" onclick="event.stopPropagation()">
<video id="player" controls autoplay>
<source id="src" type="video/mp4">
</video>
</div>
</div>

<script>
function openVideo(f){
    document.getElementById("src").src="?cfhstreaming="+encodeURIComponent(f);
    document.getElementById("player").load();
    document.getElementById("modal").style.display="flex";
}
function closeVideo(){
    document.getElementById("player").pause();
    document.getElementById("modal").style.display="none";
}
</script>

</body>
</html>
