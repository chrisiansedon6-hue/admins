<?php
require_once '../config.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if(!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

/* Update Status */
if(isset($_POST['update_status'])){
    $order_id = intval($_POST['order_id']);
    $status = $_POST['status'];
    $stmt = $conn->prepare("UPDATE orders SET status=? WHERE id=?");
    if($stmt){
        $stmt->bind_param("si",$status,$order_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: orders.php");
    exit;
}

/* Stats */
function statQuery($conn,$query){
    $res=$conn->query($query);
    return $res ? $res->fetch_assoc()['total'] ?? 0 : 0;
}
$pending = statQuery($conn,"SELECT COUNT(*) as total FROM orders WHERE status='Pending'");
$completed = statQuery($conn,"SELECT COUNT(*) as total FROM orders WHERE status='Completed'");
$cancelled = statQuery($conn,"SELECT COUNT(*) as total FROM orders WHERE status='Cancelled'");
$revenue = statQuery($conn,"SELECT SUM(total_price) as total FROM orders WHERE status='Completed'");

/* Fetch Orders */
$orders = $conn->query("
SELECT o.*, u.name AS user_name
FROM orders o
JOIN users u ON o.user_id=u.id
ORDER BY o.id DESC
");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Orders Management</title>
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
.sidebar h2{color:#ffb347;margin-bottom:2rem;}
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

/* Stats Cards */
.stats{
display:grid;
grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
gap:1.5rem;
margin-bottom:2rem;
}
.stat-card{
background:var(--card);
padding:1.5rem;
border-radius:20px;
box-shadow:var(--shadow);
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

/* Orders Grid */
.orders-grid{
display:grid;
grid-template-columns:repeat(auto-fill,minmax(300px,1fr));
gap:20px;
}

.order-card{
background:var(--card);
border-radius:20px;
padding:20px;
box-shadow:var(--shadow);
display:flex;
flex-direction:column;
transition:0.3s;
}
.order-card:hover{
transform:translateY(-5px);
}

/* Header */
.order-header{
display:flex;
justify-content:space-between;
margin-bottom:12px;
}
.order-id{
font-weight:bold;
color:var(--primary);
}
.order-date{
font-size:13px;
color:gray;
}

/* Badge */
.badge{
padding:6px 14px;
border-radius:20px;
font-size:12px;
font-weight:600;
}
.Pending{background:#ffeaa7;color:#b7791f;}
.Completed{background:#d4edda;color:#2f855a;}
.Cancelled{background:#f8d7da;color:#c0392b;}

/* Update Form */
form{
display:flex;
margin-top:auto;
gap:8px;
}
select{
padding:6px 10px;
border-radius:10px;
border:1px solid #ddd;
}
button{
border:none;
padding:6px 14px;
border-radius:20px;
background:var(--gradient);
color:#fff;
cursor:pointer;
transition:0.3s;
}
button:hover{
transform:translateY(-2px);
}

/* Dark Toggle */
.toggle{
margin-top:2rem;
display:inline-block;
cursor:pointer;
color:#ffb347;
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
<a href="#" class="active">Orders</a>
<a href="archive.php">Archive</a>
<a href="logout.php">Logout</a>
<a class="toggle" onclick="toggleDark()">🌙 Toggle Dark</a>
</div>

<div class="main">

<h1>📦 Orders Overview</h1>

<!-- Stats -->
<div class="stats">
<div class="stat-card"><h3>Pending</h3><p><?php echo $pending; ?></p></div>
<div class="stat-card"><h3>Completed</h3><p><?php echo $completed; ?></p></div>
<div class="stat-card"><h3>Cancelled</h3><p><?php echo $cancelled; ?></p></div>
<div class="stat-card"><h3>Total Revenue</h3><p>₱<?php echo number_format($revenue,2); ?></p></div>
</div>

<!-- Orders -->
<div class="orders-grid">
<?php while($o=$orders->fetch_assoc()): ?>
<div class="order-card">
<div class="order-header">
<span class="order-id">#<?php echo $o['id']; ?></span>
<span class="order-date"><?php echo date("M d, Y", strtotime($o['created_at'])); ?></span>
</div>

<p><strong>User:</strong> <?php echo htmlspecialchars($o['user_name']); ?></p>
<p><strong>Total:</strong> ₱<?php echo number_format($o['total_price'],2); ?></p>
<p><strong>Status:</strong>
<span class="badge <?php echo $o['status']; ?>">
<?php echo $o['status']; ?>
</span>
</p>

<form method="POST">
<input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
<select name="status">
<option value="Pending" <?php if($o['status']=='Pending') echo 'selected'; ?>>Pending</option>
<option value="Completed" <?php if($o['status']=='Completed') echo 'selected'; ?>>Completed</option>
<option value="Cancelled" <?php if($o['status']=='Cancelled') echo 'selected'; ?>>Cancelled</option>
</select>
<button type="submit" name="update_status">Update</button>
</form>

</div>
<?php endwhile; ?>
</div>

</div>

<script>
function toggleDark(){
document.body.classList.toggle("dark");
}
</script>

</body>
</html>