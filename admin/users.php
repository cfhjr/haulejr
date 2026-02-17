<?php
session_start();

/* ================= DATABASE ================= */
$conn = new mysqli("localhost", "root", "", "cfhstreaming");
if ($conn->connect_error) die("Database connection failed");

/* ================= ADMIN ACCESS ================= */
/*
if (!isset($_SESSION['user']) || $_SESSION['user']['user_type'] !== 'Admin') {
    die("Access denied");
}
*/

$popupMessage = "";

/* ================= ADD USER ================= */
if (isset($_POST['add_user'])) {
    $stmt = $conn->prepare(
        "INSERT INTO users (name,email,password,user_type) VALUES (?,?,?,?)"
    );
    $stmt->bind_param(
        "ssss",
        $_POST['name'],
        $_POST['email'],
        password_hash($_POST['password'], PASSWORD_DEFAULT),
        $_POST['user_type']
    );
    $stmt->execute();
    $popupMessage = "✅ User added successfully";
}

/* ================= UPDATE USER ================= */
if (isset($_POST['edit_user'])) {
    $stmt = $conn->prepare(
        "UPDATE users SET name=?, email=?, user_type=? WHERE id=?"
    );
    $stmt->bind_param(
        "sssi",
        $_POST['edit_name'],
        $_POST['edit_email'],
        $_POST['edit_user_type'],
        $_POST['edit_id']
    );
    $stmt->execute();
    $popupMessage = "✏️ User updated successfully";
}

/* ================= DELETE USER ================= */
if (isset($_POST['delete_user'])) {
    if ((int)$_POST['user_id'] === (int)($_SESSION['user']['id'] ?? 0)) {
        $popupMessage = "❌ You cannot delete your own account";
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
        $stmt->bind_param("i", $_POST['user_id']);
        $stmt->execute();
        $popupMessage = "🗑 User deleted successfully";
    }
}

/* ================= LIMIT ================= */
$limitOptions = [5,10,25,50,100];
$limit = $_GET['limit'] ?? 10;
if ($limit !== 'all' && !in_array((int)$limit,$limitOptions)) $limit = 10;

/* ================= PAGINATION ================= */
$page = max(1,(int)($_GET['page'] ?? 1));
$offset = ($limit==='all') ? 0 : ($page-1)*$limit;

$total = $conn->query("SELECT COUNT(*) t FROM users")->fetch_assoc()['t'];
$totalPages = ($limit==='all') ? 1 : ceil($total/$limit);

/* ================= FETCH USERS ================= */
$sql="SELECT * FROM users ORDER BY id DESC";
if($limit!=='all') $sql.=" LIMIT $offset,$limit";
$users=$conn->query($sql);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Admin | User Management</title>

<style>
*{box-sizing:border-box;margin:0;padding:0;font-family:Inter,Arial}
body{background:#f1f3f8}
.layout{display:grid;grid-template-columns:240px 1fr;min-height:100vh}

.sidebar{background:linear-gradient(180deg,darkblue,#0f172a);color:#e5e7eb;padding:24px 18px}
.sidebar h2{text-align:center;margin-bottom:30px}
.sidebar a{display:block;padding:12px 14px;margin-bottom:8px;color:#c7d2fe;text-decoration:none;border-radius:10px}
.sidebar a.active,.sidebar a:hover{background:purple;color:#fff}
.sidebar .logout{background:#7f1d1d;margin-top:20px;text-align:center}

.main{display:flex;flex-direction:column}
.header{background:#1e88e5;color:#fff;padding:18px 30px;font-size:20px;font-weight:600}

.toolbar{background:#fff;padding:16px 30px;display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;border-bottom:1px solid #e5e7eb}
.toolbar input,.toolbar select{width:100%;padding:10px;border-radius:8px;border:1px solid #cbd5f5}
.add{background:#2563eb;color:#fff;border:none;padding:10px 14px;border-radius:8px;cursor:pointer}

.container{padding:30px}
.msg{background:#ecfdf5;color:#065f46;padding:14px;border-radius:10px;margin-bottom:20px}

.card{background:#fff;border-radius:14px;box-shadow:0 10px 25px rgba(0,0,0,.05);padding:10px}

table{width:100%;border-collapse:collapse}
th,td{padding:14px;text-align:left}
th{background:#f8fafc;border-bottom:1px solid #e5e7eb}
td{border-bottom:1px solid #f1f5f9}

.badge{padding:6px 12px;border-radius:999px;font-size:12px;font-weight:600;color:#fff}
.Admin{background:#7c3aed}
.User{background:#64748b}
.Creator{background:#0ea5e9}

.edit{background:#f59e0b;border:none;padding:8px 12px;border-radius:6px;color:#fff}
.delete{background:#ef4444;border:none;padding:8px 12px;border-radius:6px;color:#fff}

.pagination{text-align:center;margin:20px 0}
.pagination a{padding:8px 14px;margin:0 4px;border-radius:8px;background:#e5e7eb;text-decoration:none}
.pagination a.active{background:#2563eb;color:#fff}

.modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,.65);justify-content:center;align-items:center}
.modal-box{background:#fff;padding:26px;border-radius:14px;width:420px}
.modal-box input,.modal-box select{width:100%;margin-top:14px;padding:12px;border-radius:8px;border:1px solid #cbd5f5}
.close{float:right;cursor:pointer}
</style>
</head>

<body>

<div class="layout">

<aside class="sidebar">
<h2>ADMIN</h2>
<a class="active">Users</a>
<a href="dashboard.php">Dashboard</a>
<a href="../index.php" class="logout">Logout</a>
</aside>

<div class="main">

<div class="header">👮 User Management</div>

<div class="toolbar">
<input id="search" placeholder="Search user">
<form>
<select name="limit" onchange="this.form.submit()">
<?php foreach($limitOptions as $o): ?>
<option value="<?= $o ?>" <?= $limit==$o?'selected':'' ?>><?= $o ?></option>
<?php endforeach; ?>
<option value="all" <?= $limit==='all'?'selected':'' ?>>ALL</option>
</select>
</form>
<button class="add" onclick="addModal.style.display='flex'">➕ Add User</button>
</div>

<div class="container">
<?php if($popupMessage): ?><div class="msg"><?= $popupMessage ?></div><?php endif; ?>

<div class="card">
<table id="userTable">
<tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Action</th></tr>

<?php $n=$offset+1; while($u=$users->fetch_assoc()): ?>
<tr>
<td><?= $n++ ?></td>
<td><?= htmlspecialchars($u['name']) ?></td>
<td><?= htmlspecialchars($u['email']) ?></td>
<td><span class="badge <?= $u['user_type'] ?>"><?= $u['user_type'] ?></span></td>
<td>
<button class="edit" onclick="openEdit('<?= $u['id'] ?>','<?= htmlspecialchars($u['name'],ENT_QUOTES) ?>','<?= htmlspecialchars($u['email'],ENT_QUOTES) ?>','<?= $u['user_type'] ?>')">Edit</button>
<form method="POST" style="display:inline">
<input type="hidden" name="user_id" value="<?= $u['id'] ?>">
<button name="delete_user" class="delete">Delete</button>
</form>
</td>
</tr>
<?php endwhile; ?>
</table>

<?php if($limit!=='all'): ?>
<div class="pagination">
<?php for($i=1;$i<=$totalPages;$i++): ?>
<a href="?page=<?= $i ?>&limit=<?= $limit ?>" class="<?= $i==$page?'active':'' ?>"><?= $i ?></a>
<?php endfor; ?>
</div>
<?php endif; ?>
</div>
</div>
</div>
</div>

<!-- ADD MODAL -->
<div class="modal" id="addModal">
<div class="modal-box">
<span class="close" onclick="addModal.style.display='none'">✖</span>
<form method="POST">
<input name="name" placeholder="Full name" required>
<input name="email" type="email" placeholder="Email" required>
<input name="password" type="password" placeholder="Password" required>
<select name="user_type">
<option>User</option>
<option>Creator</option>
<option>Admin</option>
</select>
<button name="add_user" class="add" style="width:100%;margin-top:16px">Add User</button>
</form>
</div>
</div>

<!-- EDIT MODAL -->
<div class="modal" id="editModal">
<div class="modal-box">
<span class="close" onclick="editModal.style.display='none'">✖</span>
<form method="POST">
<input type="hidden" name="edit_id" id="edit_id">
<input name="edit_name" id="edit_name" required>
<input name="edit_email" id="edit_email" required>
<select name="edit_user_type" id="edit_user_type">
<option>User</option>
<option>Creator</option>
<option>Admin</option>
</select>
<button name="edit_user" class="add" style="width:100%;margin-top:16px">Update</button>
</form>
</div>
</div>

<script>
function openEdit(id,n,e,r){
edit_id.value=id;
edit_name.value=n;
edit_email.value=e;
edit_user_type.value=r;
editModal.style.display="flex";
}
search.onkeyup=function(){
[...userTable.rows].slice(1).forEach(r=>{
r.style.display=r.innerText.toLowerCase().includes(this.value.toLowerCase())?"":"none";
});
};
</script>

</body>
</html>
