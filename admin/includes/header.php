<?php

$conn = new mysqli("localhost", "root", "MagentoA@999", "oop_ecommerce");

$user = null;

if (!isset($_SESSION['user_admin']) && !isset($_COOKIE['user_admin'])) {
    header("Location: adminLogin.php");
    exit;
}

if (isset($_SESSION['user_admin']) || isset($_COOKIE['user_admin'])) {

    $stmt = $conn->prepare("SELECT name FROM users WHERE user_id=?");
    $user_id = $_SESSION['user_admin'] ?? $_COOKIE['user_admin'];
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();


   
}

?>



<link rel="stylesheet" href="css2/header.css">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">



<div class="header">


    <div class="header-left">
        <a href="adminDashboard.php" class="href">
            <h3 class="logo">E-maRt.in</h3>
        </a>
    </div>


    <div class="header-right">
        <div class="store-front">
            <a href="/www/oop_ecommercefn/user/dashboard.php" >Storefront</a>
        </div>
        <div class="account-box">

            <div class="account-text">
                <span>Hello,<?php echo $user['name']; ?></span>
                <strong>Account</strong>
            </div>

            <div class="account-dropdown">
                <a href="adminProfile.php">Profile</a>
                <a href="adminSettings.php">Settings</a>

                <form action="adminLogout.php" method="post">
                    <button class="logout-btn">Logout</button>
                </form>
            </div>
        </div>




    </div>





</div>



<?php $conn->close(); ?>