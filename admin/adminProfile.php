<?php
session_start();

// echo $_SESSION['user_admin'];

if (isset($_SESSION['user_admin'])) {
    $id = (int) $_SESSION['user_admin'];
} elseif (isset($_COOKIE['user_admin'])) {
    $id = (int) $_COOKIE['user_admin'];
    $_SESSION['user_admin'] = $id;
} else {
    header("Location: adminLogout.php");
    exit;
}


/* ===== DB CONNECTION ===== */
$conn = new mysqli("localhost", "root", "MagentoA@999", "oop_ecommerce");
if ($conn->connect_error) {
    die("Database connection failed");
}

/* ===== LOGGED-IN USER ID ===== */

// $id = (int) $_SESSION['user'];
$stmt = $conn->prepare("select * from users where user_id=?");
$stmt->bind_param("i",$id);
$stmt->execute();
$result=$stmt->get_result();
$row=$result->fetch_assoc();



?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>MyProfile</title>
    <link rel="stylesheet" href="css2/profile.css">
</head>

<body>

    <div class="layout">

        <div class="main-area">
            <?php include 'includes/header.php'; ?>
            <?php include 'includes/cat-header.php'; ?>


            <div class="content">

                <div class="profile-box">
                    <h2>User Profile</h2>

                    <div class="profile-row">
                        <strong>Name:</strong> <?= htmlspecialchars($row['name']) ?>
                    </div>
                    <div class="profile-row">
                        <strong>Email:</strong> <?= htmlspecialchars($row['email']) ?>
                    </div>
                    <div class="profile-row">
                        <strong>Password:</strong> <?= htmlspecialchars($row['password']) ?>
                    </div>
                    <div class="profile-row">
                        <strong>Phone:</strong> <?= htmlspecialchars($row['phone']) ?>
                    </div>
                    
                </div>

            </div>
        </div>
    </div>

</body>

</html>