<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

/* ================= DATABASE ================= */
$conn = new mysqli("localhost", "root", "", "cfhstreaming");
if ($conn->connect_error) die("Database connection failed");

$msg = "";
$msgType = "";

/* ================= HANDLE UPLOAD ================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!isset($_FILES['video']) || $_FILES['video']['error'] !== UPLOAD_ERR_OK) {
        $msg = "Upload error";
        $msgType = "error";

    } else {

        $title = trim($_POST["title"] ?? "");
        $desc  = trim($_POST["description"] ?? "");
        $file  = $_FILES["video"];

        if ($file['size'] > 500 * 1024 * 1024) {
            $msg = "Video too large (max 500MB)";
            $msgType = "error";

        } else {

            $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
            $allowed = ["mp4", "webm", "ogg"];

            if (!in_array($ext, $allowed)) {
                $msg = "Invalid video format";
                $msgType = "error";

            } else {

                $uploadDir = __DIR__ . "/uploads/videos/";
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

                $newName  = uniqid("video_", true) . "." . $ext;
                $fullPath = $uploadDir . $newName;

                if (move_uploaded_file($file["tmp_name"], $fullPath)) {

                    $dbPath = "uploads/videos/" . $newName;

                    $stmt = $conn->prepare(
                        "INSERT INTO videos (title, description, file_url, uploaded_by, created_at)
                         VALUES (?, ?, ?, 1, NOW())"
                    );
                    $stmt->bind_param("sss", $title, $desc, $dbPath);
                    $stmt->execute();

                    $msg = "Video uploaded successfully";
                    $msgType = "success";

                } else {
                    $msg = "Failed to move uploaded file";
                    $msgType = "error";
                }
            }
        }
    }
}

/* ================= FETCH VIDEOS ================= */
$videos = $conn->query("SELECT * FROM videos ORDER BY id DESC");
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Video Upload & View</title>

<style>
body{
    font-family:Arial;
    background:#f2f4f7;
    padding:40px
}
.container{max-width:900px;margin:auto}
.box{
    background:#fff;
    padding:25px;
    border-radius:10px;
    box-shadow:0 6px 15px rgba(0,0,0,.1);
    margin-bottom:30px
}
input,textarea,button{
    width:100%;
    margin-top:10px;
    padding:12px
}
button{
    background:#1e88e5;
    color:#fff;
    border:none;
    font-weight:700;
    cursor:pointer
}
video{
    width:100%;
    margin-top:10px;
    background:#000;
    border-radius:6px
}
.grid{
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(280px,1fr));
    gap:20px
}
.card{
    background:#fff;
    padding:15px;
    border-radius:10px;
    box-shadow:0 3px 8px rgba(0,0,0,.1)
}

/* ===== POPUP ===== */
.modal{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,.6);
    justify-content:center;
    align-items:center;
    z-index:999;
}
.modal-box{
    background:#fff;
    padding:30px;
    width:360px;
    border-radius:14px;
    text-align:center;
}
.modal-box.success{border-top:6px solid #16a34a}
.modal-box.error{border-top:6px solid #dc2626}
.modal-box button{
    margin-top:20px;
    background:#2563eb
}
</style>
</head>

<body>

<div class="container">

<!-- UPLOAD -->
<div class="box">
<h3>Upload Video</h3>
<form method="POST" enctype="multipart/form-data">
<input name="title" placeholder="Title" required>
<textarea name="description" placeholder="Description"></textarea>
<input type="file" name="video" accept="video/*" required>
<button type="submit">Upload</button>
</form>
</div>

<!-- VIDEOS -->
<div class="box">
<h3>Uploaded Videos</h3>

<div class="grid">
<?php while ($row = $videos->fetch_assoc()): ?>
<div class="card">
<h4><?= htmlspecialchars($row['title']) ?></h4>
<p><?= htmlspecialchars($row['description']) ?></p>

<video controls preload="metadata">
    <source src="/stream/<?= htmlspecialchars($row['file_url']) ?>" type="video/mp4">
</video>
</div>
<?php endwhile; ?>
</div>
</div>

</div>

<!-- POPUP MESSAGE -->
<?php if ($msg): ?>
<div id="msgModal" class="modal" style="display:flex">
    <div class="modal-box <?= $msgType ?>">
        <h3><?= $msgType === "success" ? "✅ Success" : "❌ Error" ?></h3>
        <p><?= htmlspecialchars($msg) ?></p>
        <button onclick="closeMsg()">OK</button>
    </div>
</div>
<?php endif; ?>

<script>
function closeMsg(){
    document.getElementById("msgModal").style.display="none";
}
</script>

</body>
</html>
