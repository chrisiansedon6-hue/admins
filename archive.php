<?php
require_once '../config.php';
if(session_status()===PHP_SESSION_NONE) session_start();
if(!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

$archived_products = $conn->query("SELECT * FROM products WHERE is_archived=1 ORDER BY id DESC");

function countArchived($conn){
    $res = $conn->query("SELECT COUNT(*) as total FROM products WHERE is_archived=1");
    return $res ? $res->fetch_assoc()['total'] ?? 0 : 0;
}
$total_archived = countArchived($conn);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Archived Products</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<style>
:root{
--primary:#ff7a18;
--gradient:linear-gradient(135deg,#ff7a18,#ffb347);
--bg:#f4f6fb;
--card:#ffffff;
--text:#2d3436;
--shadow:0 15px 40px rgba(0,0,0,0.08);
}

body.dark{
--bg:#1e1e2f;
--card:#2c2c3e;
--text:#f5f6fa;
--shadow:0 15px 40px rgba(0,0,0,0.4);
}

body{
margin:0;
font-family:'Segoe UI',sans-serif;
background:var(--bg);
color:var(--text);
transition:0.3s;
}

/* Sidebar */
.sidebar{
position:fixed;
width:240px;
height:100%;
background:#111827;
padding:2rem 1.5rem;
color:#fff;
}
.sidebar h2{
color:#ffb347;
margin-bottom:2rem;
}
.sidebar a{
display:block;
padding:0.8rem 1rem;
border-radius:10px;
color:#d1d5db;
text-decoration:none;
margin-bottom:0.6rem;
transition:0.3s;
}
.sidebar a:hover,
.sidebar a.active{
background:var(--gradient);
color:#fff;
}

/* Main */
.main{
margin-left:260px;
padding:2.5rem 3rem;
}

/* Header */
.header{
display:flex;
justify-content:space-between;
align-items:center;
margin-bottom:2rem;
}

/* Stat Card */
.stat-card{
background:var(--card);
padding:1.5rem 2rem;
border-radius:20px;
box-shadow:var(--shadow);
display:inline-block;
margin-bottom:2rem;
}
.stat-card h3{
margin:0;
font-size:0.9rem;
color:gray;
}
.stat-card p{
font-size:1.6rem;
font-weight:bold;
margin-top:0.5rem;
background:var(--gradient);
-webkit-background-clip:text;
-webkit-text-fill-color:transparent;
}

/* Table */
.table-wrapper{
background:var(--card);
border-radius:20px;
box-shadow:var(--shadow);
overflow:hidden;
}

table{
width:100%;
border-collapse:collapse;
}

th{
background:var(--gradient);
color:#fff;
padding:14px;
text-align:left;
}

td{
padding:14px;
border-bottom:1px solid #eee;
}

tr:hover{
background:rgba(255,122,24,0.05);
}

/* Restore Button */
.restore-btn{
border:none;
padding:6px 14px;
border-radius:20px;
background:linear-gradient(135deg,#2ecc71,#27ae60);
color:#fff;
cursor:pointer;
font-size:0.8rem;
transition:0.3s;
}
.restore-btn:hover{
transform:translateY(-2px);
box-shadow:0 8px 20px rgba(39,174,96,0.3);
}

/* Empty State */
.empty{
background:var(--card);
padding:3rem;
border-radius:20px;
box-shadow:var(--shadow);
text-align:center;
color:gray;
font-size:1.1rem;
}

/* Dark toggle */
.toggle{
cursor:pointer;
color:#ffb347;
font-weight:500;
}

@media(max-width:900px){
.main{margin-left:0;}
.sidebar{position:relative;width:100%;height:auto;}
}
</style>
</head>

<body>

<div class="sidebar">
<h2>Artisan Admin</h2>
<a href="dashboard.php">Dashboard</a>
<a href="add_product.php">Products</a>
<a href="orders.php">Orders</a>
<a href="#" class="active">Archive</a>
<a href="logout.php">Logout</a>
<a class="toggle" onclick="toggleDark()">🌙 Toggle Dark</a>
</div>

<div class="main">

<div class="header">
<h1>📦 Archived Products</h1>
</div>

<div class="stat-card">
<h3>Total Archived</h3>
<p><?php echo $total_archived; ?></p>
</div>

<?php if($total_archived > 0): ?>
<div class="table-wrapper">
<table>
<thead>
<tr>
<th>ID</th>
<th>Name</th>
<th>Price</th>
<th>Category</th>
<th>Stock</th>
<th>Status</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php while($row=$archived_products->fetch_assoc()): ?>
<tr>
<td><?php echo $row['id'];?></td>
<td><?php echo htmlspecialchars($row['name']);?></td>
<td>₱<?php echo number_format($row['price'],2);?></td>
<td><?php echo htmlspecialchars($row['category']);?></td>
<td><?php echo $row['stock'];?></td>
<td><?php echo $row['status'];?></td>
<td>
<form method="POST" action="restore_product.php">
<input type="hidden" name="id" value="<?php echo $row['id']; ?>">
<button type="submit" class="restore-btn">Restore</button>
</form>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>
<?php else: ?>
<div class="empty">
🚫 No archived products found.
</div>
<?php endif; ?>

</div>

<script>
function toggleDark(){
document.body.classList.toggle("dark");
}
</script>

</body>
</html>