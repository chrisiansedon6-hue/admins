<?php
session_start();

// Determine redirect destination before destroying session
$redirect = "index.php"; // default user login
if (isset($_SESSION['admin_id'])) {
    $redirect = "admin_login.php";
}

// Destroy session
$_SESSION = [];
session_unset();
session_destroy();

// Clear cookies
setcookie('user_email', '', time() - 3600, "/");
setcookie('user_name', '', time() - 3600, "/");
?>

<!DOCTYPE html>
<html>
<head>
<title>Logged Out</title>
<meta http-equiv="refresh" content="3;url=<?php echo $redirect; ?>">
<style>
body {
    margin: 0;
    font-family: 'Segoe UI', sans-serif;
    background: linear-gradient(135deg, #667eea, #764ba2);
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
}

.logout-box {
    background: #fff;
    padding: 40px;
    border-radius: 16px;
    text-align: center;
    width: 350px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
    animation: fadeIn 0.6s ease-in-out;
}

.logout-box h2 {
    margin-bottom: 10px;
    color: #333;
}

.logout-box p {
    color: #777;
    font-size: 14px;
    margin-bottom: 20px;
}

.btn {
    display: inline-block;
    padding: 10px 20px;
    background: #667eea;
    color: #fff;
    border-radius: 8px;
    text-decoration: none;
    transition: 0.3s;
}

.btn:hover {
    background: #5563c1;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(15px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>
</head>
<body>

<div class="logout-box">
    <h2>✅ Successfully Logged Out</h2>
    <p>You will be redirected shortly...</p>
    <a href="<?php echo $redirect; ?>" class="btn">Login Again</a>
</div>

</body>
</html>