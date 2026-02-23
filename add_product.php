<?php
require_once '../config.php';
if(session_status()===PHP_SESSION_NONE) session_start();
if(!isset($_SESSION['admin_id'])) header("Location: admin_login.php");

$message = "";
$error = "";

if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['add_product'])){
    $name = trim($_POST['name']);
    $details = trim($_POST['details']);
    $price = floatval($_POST['price']);
    $category = $_POST['category'];
    $stock = intval($_POST['stock']);
    $status = $_POST['status'];

    if(empty($name)||empty($details)||empty($price)||empty($category)){
        $error = "Please fill all required fields.";
    } else {
        $stmt = $conn->prepare("INSERT INTO products(name,details,price,category,stock,status) VALUES(?,?,?,?,?,?)");
        $stmt->bind_param("ssdiss",$name,$details,$price,$category,$stock,$status);
        $stmt->execute();
        $product_id = $stmt->insert_id;

        $allowed = ['jpg','jpeg','png','webp'];
        foreach($_FILES['images']['name'] as $key => $img){
            $tmp = $_FILES['images']['tmp_name'][$key];
            $ext = strtolower(pathinfo($img, PATHINFO_EXTENSION));
            if(in_array($ext,$allowed)){
                $new_name = uniqid().".".$ext;
                move_uploaded_file($tmp,"uploaded_img/".$new_name);
                $stmt2 = $conn->prepare("INSERT INTO product_images(product_id,image) VALUES(?,?)");
                $stmt2->bind_param("is",$product_id,$new_name);
                $stmt2->execute();
            }
        }
        $message = "Product added successfully!";
    }
}

$latest_products = $conn->query("SELECT * FROM products WHERE is_archived=0 ORDER BY id DESC");
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Products Management</title>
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

/* Card */
.card{
background:var(--card);
padding:2.5rem;
border-radius:25px;
box-shadow:var(--shadow);
margin-bottom:3rem;
}

.card h2{
margin-top:0;
}

/* Form */
.form-grid{
display:grid;
grid-template-columns:1fr 1fr;
gap:1.5rem;
}

.form-group{
display:flex;
flex-direction:column;
}

label{
font-weight:600;
margin-bottom:0.5rem;
}

input, select, textarea{
padding:0.9rem;
border-radius:12px;
border:1px solid #ddd;
font-size:0.95rem;
}

textarea{
grid-column:span 2;
min-height:120px;
}

button{
margin-top:2rem;
padding:1rem;
border:none;
border-radius:30px;
background:var(--gradient);
color:#fff;
font-weight:bold;
cursor:pointer;
transition:0.3s;
}

button:hover{
transform:translateY(-3px);
box-shadow:0 10px 25px rgba(255,122,24,0.3);
}

/* Dropzone */
.drop-zone{
grid-column:span 2;
border:2px dashed var(--primary);
padding:40px;
border-radius:20px;
text-align:center;
cursor:pointer;
transition:0.3s;
}
.drop-zone:hover{
background:rgba(255,122,24,0.05);
}

.preview{
display:flex;
flex-wrap:wrap;
gap:12px;
margin-top:1rem;
}
.preview div{
position:relative;
}
.preview img{
width:100px;
height:100px;
object-fit:cover;
border-radius:15px;
}
.preview span{
position:absolute;
top:-8px;
right:-8px;
background:red;
color:#fff;
width:20px;
height:20px;
border-radius:50%;
font-size:12px;
display:flex;
align-items:center;
justify-content:center;
cursor:pointer;
}

/* Table */
table{
width:100%;
border-collapse:collapse;
background:var(--card);
border-radius:20px;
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

.action-btn{
padding:6px 12px;
border-radius:20px;
text-decoration:none;
color:#fff;
font-size:0.8rem;
}
.edit{background:#3498db;}
.delete{background:#e74c3c;}

.alert{
padding:12px;
border-radius:12px;
margin-bottom:1rem;
font-weight:500;
}
.success{background:#d4edda;color:#155724;}
.error{background:#f8d7da;color:#721c24;}

@media(max-width:900px){
.form-grid{
grid-template-columns:1fr;
}
textarea,.drop-zone{
grid-column:span 1;
}
.main{
margin-left:0;
}
.sidebar{
position:relative;
width:100%;
height:auto;
}
}

</style>
</head>
<body>

<div class="sidebar">
<h2>Artisan Admin</h2>
<a href="dashboard.php">Dashboard</a>
<a href="#" class="active">Products</a>
<a href="orders.php">Orders</a>
<a href="archive.php">Archive</a>
<a href="logout.php">Logout</a>
<a onclick="toggleDark()">🌙 Toggle Dark</a>
</div>

<div class="main">

<div class="card">
<h2>Add New Product</h2>

<?php if($message): ?><div class="alert success"><?php echo $message;?></div><?php endif;?>
<?php if($error): ?><div class="alert error"><?php echo $error;?></div><?php endif;?>

<form method="POST" enctype="multipart/form-data">

<div class="form-grid">

<div class="form-group">
<label>Product Name</label>
<input type="text" name="name" required>
</div>

<div class="form-group">
<label>Price (₱)</label>
<input type="number" step="0.01" name="price" required>
</div>

<textarea name="details" placeholder="Product Details" required></textarea>

<div class="form-group">
<label>Category</label>
<select name="category" required>
<option value="">Select Category</option>
<option>Drinks</option>
<option>Breads</option>
<option>Cakes</option>
<option>Pastries</option>
<option>Cookies</option>
<option>Sandwiches</option>
<option>Others</option>
</select>
</div>

<div class="form-group">
<label>Stock</label>
<input type="number" name="stock" value="0">
</div>

<div class="form-group">
<label>Status</label>
<select name="status">
<option value="Active">Active</option>
<option value="Hidden">Hidden</option>
</select>
</div>

<div class="drop-zone" id="dropZone">
Click or Drag Images Here
<input type="file" name="images[]" id="fileInput" multiple hidden>
<div class="preview" id="preview"></div>
</div>

</div>

<button type="submit" name="add_product">Add Product</button>

</form>
</div>

<?php if($latest_products && $latest_products->num_rows > 0): ?>
<h2>Active Products</h2>
<table>
<thead>
<tr>
<th>ID</th>
<th>Name</th>
<th>Price</th>
<th>Category</th>
<th>Status</th>
<th>Stock</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php while($row=$latest_products->fetch_assoc()): ?>
<tr>
<td><?php echo $row['id'];?></td>
<td><?php echo htmlspecialchars($row['name']);?></td>
<td>₱<?php echo number_format($row['price'],2);?></td>
<td><?php echo htmlspecialchars($row['category']);?></td>
<td><?php echo $row['status'];?></td>
<td><?php echo $row['stock'];?></td>
<td>
<a href="edit_product.php?id=<?php echo $row['id'];?>" class="action-btn edit">Edit</a>
<a href="delete_product.php?id=<?php echo $row['id'];?>" onclick="return confirm('Delete this product?');" class="action-btn delete">Delete</a>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
<?php endif; ?>

</div>

<script>
function toggleDark(){
document.body.classList.toggle('dark');
}

const dropZone=document.getElementById("dropZone");
const fileInput=document.getElementById("fileInput");
const preview=document.getElementById("preview");

dropZone.addEventListener("click",()=>fileInput.click());
fileInput.addEventListener("change",handleFiles);

function handleFiles(){
preview.innerHTML="";
Array.from(fileInput.files).forEach((file,index)=>{
if(file.type.startsWith("image/")){
const reader=new FileReader();
reader.onload=e=>{
const wrapper=document.createElement("div");
const img=document.createElement("img");
const remove=document.createElement("span");
remove.innerHTML="×";
remove.onclick=()=>wrapper.remove();
img.src=e.target.result;
wrapper.appendChild(img);
wrapper.appendChild(remove);
preview.appendChild(wrapper);
};
reader.readAsDataURL(file);
}
});
}
</script>

</body>
</html>