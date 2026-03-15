<?php
// session_start();


$cat_conn = new mysqli("localhost", "root", "MagentoA@999", "oop_ecommerce");

if ($cat_conn->connect_error) {
    die("Connection failed");
}


if (!isset($_SESSION['user_admin']) && !isset($_COOKIE['user_admin'])) {
    header("Location: adminLogin.php");
    exit;
}
?>


<link rel="stylesheet" href="css2/admincatheader.css">
<link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">




<div class="cat_header">
    <a href="adminDashboard.php">Dashboard</a>
    <a href="categories.php">Categories</a>
    <a href="adminProduct.php">Products</a>
    <a href="admin.php">Admins</a>
    <a href="activity_logs.php">Activity Logs</a>

</div>

