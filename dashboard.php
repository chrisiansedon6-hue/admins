<?php
require_once '../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

function safeQuery($conn, $query){
    $result = $conn->query($query);
    return $result ? $result->fetch_assoc()['total'] ?? 0 : 0;
}

/* ===== Stats ===== */
$products_count   = safeQuery($conn,"SELECT COUNT(*) as total FROM products");
$orders_count     = safeQuery($conn,"SELECT COUNT(*) as total FROM orders");
$completed_orders = safeQuery($conn,"SELECT COUNT(*) as total FROM orders WHERE status='Completed'");
$total_revenue    = safeQuery($conn,"SELECT SUM(total_price) as total FROM orders WHERE status='Completed'");

/* ===== Daily Sales ===== */
$sales_data = [];
$days = [];
for($i=6;$i>=0;$i--){
    $date = date('Y-m-d', strtotime("-$i days"));
    $days[] = date('M d', strtotime($date));
    $result = $conn->query("SELECT SUM(total_price) as total FROM orders WHERE DATE(created_at)='$date' AND status='Completed'");
    $row = $result ? $result->fetch_assoc() : null;
    $sales_data[] = $row && $row['total'] ? $row['total'] : 0;
}

/* ===== Monthly Sales ===== */
$monthly_labels = [];
$monthly_sales = [];
for($i=5;$i>=0;$i--){
    $month = date('Y-m', strtotime("-$i months"));
    $monthly_labels[] = date('M Y', strtotime($month));
    $result = $conn->query("SELECT SUM(total_price) as total FROM orders WHERE DATE_FORMAT(created_at,'%Y-%m')='$month' AND status='Completed'");
    $row = $result ? $result->fetch_assoc() : null;
    $monthly_sales[] = $row && $row['total'] ? $row['total'] : 0;
}

$latest_products = $conn->query("SELECT * FROM products ORDER BY id DESC LIMIT 5");
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>

:root{
--primary:#ff7a18;
--gradient:linear-gradient(135deg,#ff7a18,#ffb347);
--bg:#f4f6fb;
--card:#ffffff;
--text:#2d3436;
--shadow:0 10px 30px rgba(0,0,0,0.08);
}

body.dark{
--bg:#1e1e2f;
--card:#2c2c3e;
--text:#f5f6fa;
--shadow:0 10px 30px rgba(0,0,0,0.4);
}

body{
margin:0;
font-family:'Segoe UI',sans-serif;
background:var(--bg);
color:var(--text);
display:flex;
transition:0.3s;
}

/* Sidebar */
.sidebar{
width:240px;
background:#111827;
color:#fff;
min-height:100vh;
padding:2rem 1.5rem;
}
.sidebar h2{
color:#ffb347;
margin-bottom:2rem;
}
.sidebar a{
display:block;
padding:0.7rem 1rem;
border-radius:8px;
color:#d1d5db;
text-decoration:none;
margin-bottom:0.5rem;
transition:0.3s;
}
.sidebar a:hover,
.sidebar a.active{
background:var(--gradient);
color:#fff;
}

/* Main */
.main{
flex:1;
padding:2rem 3rem;
}

/* Header */
.header{
display:flex;
justify-content:space-between;
align-items:center;
margin-bottom:2rem;
}

.toggle-btn{
background:var(--gradient);
border:none;
color:#fff;
padding:0.5rem 1rem;
border-radius:30px;
cursor:pointer;
font-weight:bold;
box-shadow:var(--shadow);
}

/* Cards */
.cards{
display:grid;
grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
gap:1.5rem;
margin-bottom:2.5rem;
}

.card{
background:var(--card);
padding:1.8rem;
border-radius:18px;
box-shadow:var(--shadow);
transition:0.3s;
position:relative;
overflow:hidden;
}

.card:hover{
transform:translateY(-5px);
}

.card h3{
margin:0;
font-size:0.9rem;
color:gray;
}

.card p{
font-size:1.8rem;
font-weight:bold;
margin-top:0.5rem;
background:var(--gradient);
-webkit-background-clip:text;
-webkit-text-fill-color:transparent;
}

/* Charts */
.chart-grid{
display:grid;
grid-template-columns:1fr 1fr;
gap:1.5rem;
margin-bottom:2rem;
}

/* Table */
.table-wrapper{
margin-top:2rem;
}

table{
width:100%;
border-collapse:collapse;
background:var(--card);
border-radius:15px;
overflow:hidden;
box-shadow:var(--shadow);
}

th{
background:var(--gradient);
color:#fff;
padding:14px;
}

td{
padding:14px;
border-bottom:1px solid #eee;
}

tr:hover{
background:rgba(255,122,24,0.05);
}

@media(max-width:1000px){
.chart-grid{
grid-template-columns:1fr;
}
}

</style>
</head>
<body>

<div class="sidebar">
<h2>Artisan Admin</h2>
<a href="#" class="active">Dashboard</a>
<a href="add_product.php">Add Product</a>
<a href="orders.php">Orders</a>
<a href="archive.php">Archive</a>
<a href="logout.php">Logout</a>
</div>

<div class="main">

<div class="header">
<h1>Welcome back, <?php echo htmlspecialchars($_SESSION['admin_name']); ?> 👋</h1>
<button class="toggle-btn" onclick="toggleDark()">Toggle Dark</button>
</div>

<div class="cards">
<div class="card"><h3>Total Products</h3><p><?php echo $products_count; ?></p></div>
<div class="card"><h3>Total Orders</h3><p><?php echo $orders_count; ?></p></div>
<div class="card"><h3>Completed Orders</h3><p><?php echo $completed_orders; ?></p></div>
<div class="card"><h3>Total Revenue</h3><p>₱<?php echo number_format($total_revenue,2); ?></p></div>
</div>

<div class="chart-grid">
<div class="card">
<h3>Daily Sales</h3>
<canvas id="dailyChart"></canvas>
</div>

<div class="card">
<h3>Monthly Sales</h3>
<canvas id="monthlyChart"></canvas>
</div>
</div>

<?php if($latest_products && $latest_products->num_rows > 0): ?>
<div class="table-wrapper">
<h3>Latest Products</h3>
<table>
<thead>
<tr>
<th>ID</th>
<th>Name</th>
<th>Price</th>
<th>Category</th>
<th>Status</th>
<th>Stock</th>
</tr>
</thead>
<tbody>
<?php while($row = $latest_products->fetch_assoc()): ?>
<tr>
<td><?php echo $row['id'];?></td>
<td><?php echo htmlspecialchars($row['name']);?></td>
<td>₱<?php echo number_format($row['price'],2);?></td>
<td><?php echo htmlspecialchars($row['category']);?></td>
<td><?php echo $row['status'];?></td>
<td><?php echo $row['stock'];?></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>
<?php endif; ?>

</div>

<script>
function toggleDark(){
document.body.classList.toggle('dark');
}

new Chart(document.getElementById('dailyChart'),{
type:'line',
data:{
labels: <?php echo json_encode($days); ?>,
datasets:[{
data: <?php echo json_encode($sales_data); ?>,
borderColor:'#ff7a18',
backgroundColor:'rgba(255,122,24,0.2)',
fill:true,
tension:0.4
}]
}
});

new Chart(document.getElementById('monthlyChart'),{
type:'bar',
data:{
labels: <?php echo json_encode($monthly_labels); ?>,
datasets:[{
data: <?php echo json_encode($monthly_sales); ?>,
backgroundColor:'#ff7a18'
}]
}
});
</script>

</body>
</html>