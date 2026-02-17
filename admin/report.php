<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

/* ================= DATABASE ================= */
$conn = new mysqli("localhost", "root", "", "cfhstreaming");
if ($conn->connect_error) {
    die("Database connection failed");
}

/* ================= AUTH ================= */
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit;
}

/* ================= DATE FILTER ================= */
$from_date = $_GET['from'] ?? '';
$to_date   = $_GET['to'] ?? '';

$date_sql = '';
if ($from_date && $to_date) {
    $date_sql = " AND DATE(v.created_at) BETWEEN '$from_date' AND '$to_date' ";
}

/* ================= PDF EXPORT ================= */
if (isset($_GET['pdf'])) {
    require __DIR__ . '/../lib/fpdf/fpdf.php';

    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Arial','B',14);
    $pdf->Cell(0,10,'System Report',0,1,'C');
    $pdf->Ln(5);

    $pdf->SetFont('Arial','B',10);
    $pdf->Cell(10,8,'#',1);
    $pdf->Cell(60,8,'Title',1);
    $pdf->Cell(40,8,'Uploader',1);
    $pdf->Cell(40,8,'Date',1);
    $pdf->Cell(30,8,'Status',1);
    $pdf->Ln();

    $result = $conn->query("
        SELECT v.title, COALESCE(u.name,'Unknown') AS name, v.created_at, v.status
        FROM videos v
        LEFT JOIN users u ON u.id = v.user_id
        WHERE 1=1 $date_sql
        ORDER BY v.created_at DESC
    ");

    $pdf->SetFont('Arial','',10);
    $i = 1;
    while ($row = $result->fetch_assoc()) {
        $pdf->Cell(10,8,$i++,1);
        $pdf->Cell(60,8,$row['title'],1);
        $pdf->Cell(40,8,$row['name'],1);
        $pdf->Cell(40,8,$row['created_at'],1);
        $pdf->Cell(30,8,$row['status'],1);
        $pdf->Ln();
    }

    $pdf->Output();
    exit;
}

/* ================= COUNTS ================= */
$total_users  = $conn->query("SELECT COUNT(*) total FROM users")->fetch_assoc()['total'];
$total_videos = $conn->query("SELECT COUNT(*) total FROM videos")->fetch_assoc()['total'];
$approved     = $conn->query("SELECT COUNT(*) total FROM videos WHERE status='Approved'")->fetch_assoc()['total'];
$pending      = $conn->query("SELECT COUNT(*) total FROM videos WHERE status='Pending'")->fetch_assoc()['total'];
$rejected     = $conn->query("SELECT COUNT(*) total FROM videos WHERE status='Rejected'")->fetch_assoc()['total'];

/* ================= PAGINATION ================= */
$limit  = 10;
$page   = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

$total_rows  = $conn->query("SELECT COUNT(*) total FROM videos")->fetch_assoc()['total'];
$total_pages = max(1, ceil($total_rows / $limit));

/* ================= FETCH DATA ================= */
$videos = $conn->query("
    SELECT v.title, COALESCE(u.name,'Unknown') AS name, v.created_at, v.status
    FROM videos v
    LEFT JOIN users u ON u.id = v.user_id
    WHERE 1=1 $date_sql
    ORDER BY v.created_at DESC
    LIMIT $limit OFFSET $offset
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>System Report</title>

<style>
body{
    margin:0;
    padding:30px;
    font-family:Segoe UI,Arial,sans-serif;
    background:#f1f5f9;
    color:#334155;
}
h1{margin-bottom:25px}

.stats{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
    gap:22px;
    margin-bottom:30px;
}
.stat{
    background:#fff;
    border-radius:16px;
    padding:22px;
    box-shadow:0 10px 25px rgba(0,0,0,.08);
    text-align:center;
}
.stat h2{margin:0;font-size:32px;color:#06b6d4}
.stat p{margin-top:8px;color:#64748b}

.filter-box{
    background:#fff;
    padding:18px 22px;
    border-radius:14px;
    box-shadow:0 8px 20px rgba(0,0,0,.08);
    margin-bottom:25px;
}
.filter-row{
    display:flex;
    justify-content:space-between;
    gap:16px;
    flex-wrap:wrap;
}
.btn{
    padding:10px 18px;
    border-radius:8px;
    border:none;
    cursor:pointer;
    font-weight:600;
    text-decoration:none;
}
.btn-filter{background:#64748b;color:#fff}
.btn-export{background:#06b6d4;color:#fff}
.btn-back{background:#0f172a;color:#fff}

.table-wrap{
    background:#fff;
    border-radius:16px;
    box-shadow:0 10px 25px rgba(0,0,0,.08);
    overflow:hidden;
}
table{width:100%;border-collapse:collapse}
th{
    background:#0f172a;
    color:#e2e8f0;
    padding:14px;
}
td{
    padding:14px;
    border-bottom:1px solid #e5e7eb;
}
.num{text-align:center;font-weight:700}

.status-Approved{color:#16a34a;font-weight:700}
.status-Pending{color:#f59e0b;font-weight:700}
.status-Rejected{color:#dc2626;font-weight:700}

.pagination{text-align:center;margin-top:22px}
.pagination a{
    display:inline-block;
    padding:8px 14px;
    margin:3px;
    border-radius:8px;
    text-decoration:none;
    font-weight:600;
    color:#06b6d4;
    border:1px solid #06b6d4;
}
.pagination a.active{
    background:#06b6d4;
    color:#fff;
}
</style>
</head>

<body>

<h1>📊 System Report</h1>

<div class="stats">
    <div class="stat"><h2><?= $total_users ?></h2><p>Total Users</p></div>
    <div class="stat"><h2><?= $total_videos ?></h2><p>Total Videos</p></div>
    <div class="stat"><h2><?= $approved ?></h2><p>Approved</p></div>
    <div class="stat"><h2><?= $pending ?></h2><p>Pending</p></div>
    <div class="stat"><h2><?= $rejected ?></h2><p>Rejected</p></div>
</div>

<form method="get" class="filter-box">
<div class="filter-row">
    <div>
        From <input type="date" name="from" value="<?= $from_date ?>">
        To <input type="date" name="to" value="<?= $to_date ?>">
        <button class="btn btn-filter">Filter</button>
    </div>
    <div>
        <a class="btn btn-export" href="?pdf=1&from=<?= $from_date ?>&to=<?= $to_date ?>">Export PDF</a>
        <a class="btn btn-back" href="dashboard.php">⬅ Back</a>
    </div>
</div>
</form>

<div class="table-wrap">
<table>
<tr>
    <th>#</th>
    <th>Title</th>
    <th>Uploader</th>
    <th>Date</th>
    <th>Status</th>
</tr>

<?php $n=$offset+1; while($row=$videos->fetch_assoc()): ?>
<tr>
    <td class="num"><?= $n++ ?></td>
    <td><?= htmlspecialchars($row['title']) ?></td>
    <td><?= htmlspecialchars($row['name']) ?></td>
    <td><?= $row['created_at'] ?></td>
    <td class="status-<?= $row['status'] ?>"><?= $row['status'] ?></td>
</tr>
<?php endwhile; ?>
</table>
</div>

<div class="pagination">
<?php for($i=1;$i<=$total_pages;$i++): ?>
<a class="<?= $i==$page?'active':'' ?>" href="?page=<?= $i ?>&from=<?= $from_date ?>&to=<?= $to_date ?>"><?= $i ?></a>
<?php endfor; ?>
</div>

</body>
</html>
