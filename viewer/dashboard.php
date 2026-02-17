<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

/* 🔒 Protect page */
if (!isset($_SESSION["user"])) {
    header("Location: ../login.php");
    exit;
}

$user = $_SESSION["user"];

/* ================= DATABASE CONNECTION ================= */
$conn = new mysqli("localhost", "root", "", "cfhstreaming");
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

/* =====================================================
   🔴 VIDEO STREAMING (APPROVED FILES ONLY)
===================================================== */
if (isset($_GET['stream'])) {
    $baseDir = "C:/xampp/htdocs/haule/uploads/videos/";
    $file = realpath($baseDir . basename($_GET['stream']));

    if (!$file || strpos($file, realpath($baseDir)) !== 0 || !file_exists($file)) {
        http_response_code(404);
        exit;
    }

    $size  = filesize($file);
    $start = 0;
    $end   = $size - 1;

    header("Content-Type: video/mp4");
    header("Accept-Ranges: bytes");

    if (isset($_SERVER['HTTP_RANGE'])) {
        preg_match('/bytes=(\d+)-(\d+)?/', $_SERVER['HTTP_RANGE'], $matches);
        $start = intval($matches[1]);
        if (isset($matches[2])) $end = intval($matches[2]);
        header("HTTP/1.1 206 Partial Content");
    }

    $length = $end - $start + 1;
    header("Content-Length: $length");
    header("Content-Range: bytes $start-$end/$size");

    $fp = fopen($file, "rb");
    fseek($fp, $start);

    while (!feof($fp) && ftell($fp) <= $end) {
        echo fread($fp, 8192);
        flush();
    }
    fclose($fp);
    exit;
}

/* ================= FETCH APPROVED VIDEOS ================= */
$result = $conn->query("SELECT * FROM videos WHERE status='Approved' ORDER BY created_at DESC");
$videos = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $videos[] = [
            'title' => $row['title'],
            'description' => $row['description'],
            'file_url' => $row['video_path']
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>CfH_Stream – Viewer</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<style>
*{margin:0;padding:0;box-sizing:border-box}
html,body{width:100%;height:100%}
body{
    font-family:"Inter",Arial,sans-serif;
    background:linear-gradient(135deg,#f8fafc,#eef2ff);
    display:flex;
    overflow:hidden;
}
.sidebar{width:240px;background:#fff;border-right:1px solid #e5e7eb;padding:22px 18px;display:flex;flex-direction:column;gap:18px}
.brand{font-size:22px;font-weight:900;color:#2563eb;text-align:center}
.welcome{text-align:center;padding:14px;background:#f1f5ff;border-radius:12px}
.welcome small{font-size:12px;color:#6b7280}
.welcome b{display:block;color:#1e40af;font-weight:800}
.logout{margin-top:auto;background:#2563eb;color:#fff;border:none;padding:12px;border-radius:10px;cursor:pointer;font-weight:600}
.main{flex:1;height:90vh;display:flex;flex-direction:column;padding:12px;overflow:hidden}

.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:24px}
.card{background:#fff;border-radius:16px;padding:12px;cursor:pointer;box-shadow:0 12px 30px rgba(0,0,0,.08);transition:.25s}
.card:hover{transform:translateY(-6px);box-shadow:0 20px 45px rgba(0,0,0,.12)}
.thumb{height:150px;border-radius:12px;background:linear-gradient(135deg,#1e40af,#60a5fa);position:relative}
.thumb::after{content:"▶";position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:44px;color:#fff}
.title{margin-top:10px;font-weight:700}
.desc{font-size:13px;color:#6b7280}
#empty{text-align:center;margin-top:40px;color:#6b7280}
.pagination{margin-top:12px;display:flex;justify-content:center;gap:10px;flex-wrap:wrap}
.pagination button{padding:8px 14px;border:none;border-radius:10px;background:#e5e7eb;font-weight:600;cursor:pointer}
.pagination button.active{background:#2563eb;color:#fff}
.modal{display:none;position:fixed;inset:0;background:rgba(15,23,42,.9);z-index:999;align-items:center;justify-content:center}
.modal-box{background:#fff;max-width:960px;width:96%;border-radius:18px;padding:20px;position:relative}
.close{position:absolute;top:12px;right:16px;cursor:pointer;font-size:22px}
video{width:100%;aspect-ratio:16/9;background:#000;border-radius:14px}
</style>
</head>
<body>

<aside class="sidebar">
    <div class="brand">▶ CfH_Stream</div>
    <div class="welcome">
        <small>Welcome</small>
        <b><?= htmlspecialchars($user["name"]) ?></b>
    </div>
    <form method="POST" action="../index.php">
        <button class="logout">Logout</button>
    </form>
</aside>

<main class="main">

<div class="video-wrap">
<div id="videos" class="grid"></div>
<p id="empty" style="display:none;">No approved videos available</p>
</div>

<div id="pagination" class="pagination"></div>
</main>

<div id="modal" class="modal">
<div class="modal-box">
<span class="close" onclick="closeModal()">✖</span>
<video id="player" controls>
<source id="playerSrc" type="video/mp4">
</video>
<h3 id="mTitle"></h3>
<p id="mDesc"></p>
</div>
</div>

<script>
const videosDiv = document.getElementById("videos");
const emptyMsg = document.getElementById("empty");
const paginationDiv = document.getElementById("pagination");
const modal = document.getElementById("modal");
const player = document.getElementById("player");
const playerSrc = document.getElementById("playerSrc");
const mTitle = document.getElementById("mTitle");
const mDesc = document.getElementById("mDesc");

const perPage = 8;
let currentPage = 1;
let allVideos = <?php echo json_encode($videos); ?>;

if (!allVideos || allVideos.length === 0) {
    emptyMsg.style.display = "block";
} else {
    renderPage(1);
    renderPagination();
}

function renderPage(page) {
    currentPage = page;
    videosDiv.innerHTML = "";
    const start = (page - 1) * perPage;
    const end = start + perPage;

    allVideos.slice(start, end).forEach(v => {
        videosDiv.innerHTML += `
        <div class="card" onclick="openModal(
            '${esc(v.title)}',
            '${encodeURIComponent(v.file_url)}',
            '${esc(v.description || "")}'
        )">
            <div class="thumb"></div>
            <div class="title">${esc(v.title)}</div>
            <div class="desc">${esc(v.description || "No description")}</div>
        </div>`;
    });
}

function renderPagination() {
    paginationDiv.innerHTML = "";
    const pages = Math.ceil(allVideos.length / perPage);
    for (let i = 1; i <= pages; i++) {
        const btn = document.createElement("button");
        btn.innerText = i;
        if (i === currentPage) btn.classList.add("active");
        btn.onclick = () => { renderPage(i); renderPagination(); };
        paginationDiv.appendChild(btn);
    }
}

/* ✅ STREAM FROM SERVER */
function openModal(title, file, desc) {
    mTitle.innerText = title;
    mDesc.innerText = desc;
    playerSrc.src = "?stream=" + file;
    player.load();
    modal.style.display = "flex";
}

function closeModal() {
    player.pause();
    playerSrc.src = "";
    modal.style.display = "none";
}

window.onclick = e => { if (e.target === modal) closeModal(); }

function esc(t) {
    return t.replace(/[&<>"']/g, m => ({
        '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'
    }[m]));
}
</script>

</body>
</html>
