<?php
session_start();

// echo $_SESSION["user"];
/* ===== LOGIN CHECK ===== */
if (isset($_SESSION['user'])) {
    $id = (int) $_SESSION['user'];
} elseif (isset($_COOKIE['user'])) {
    $id = (int) $_COOKIE['user'];
    $_SESSION['user'] = $id;
} else {
    header("Location: logout.php");
    exit;
}

/* ===== DB CONNECTION ===== */
$conn = new mysqli("localhost", "root", "MagentoA@999", "oop_ecommerce");
if ($conn->connect_error) {
    die("Database connection failed");
}

/* ===== LOGGED-IN USER ID ===== */
$id = (int) $_SESSION['user'];


$result = $conn->query("select * from users where user_id='$id'");
$row = $result->fetch_assoc();

// print_r($row);
?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>MyProfile</title>
    <link rel="stylesheet" href="css/profile.css">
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