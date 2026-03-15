<?php
session_start();
// echo $_SESSION["user"]; // 52


/* LOGIN CHECK */

if (!isset($_SESSION['user'])) {
    header("Location: logout.php");

    exit;
}

/* DB CONNECTION */
$conn = new mysqli("localhost", "root", "MagentoA@999", "oop_ecommerce");
if ($conn->connect_error) {
    die("Database connection failed");
}




$id = (int)$_SESSION['user']; // logged-in user id
// echo $id;

$currErr = $newErr = $confirmErr = $successMsg = "";

/* FORM SUBMIT */
if (isset($_POST['change_password'])) {

    $current  = trim($_POST['current_password']);
    $new      = trim($_POST['new_password']);
    $confirm  = trim($_POST['confirm_password']);

    // fetch current password from DB
    $stmt = $conn->prepare("SELECT password FROM users WHERE user_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();


    // verify entered password against stored hash
    if (!password_verify($current, $user['password'])) {
        $currErr = "Current password is incorrect";
    }


    if (!preg_match("/(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}/", $new)) {
        $newErr = "Min 8 chars with Upper, Lower & Number";
    }

    if ($new !== $confirm) {
        $confirmErr = "Passwords do not match";
    }

    /* ===== UPDATE PASSWORD ===== */
    if (empty($currErr) && empty($newErr) && empty($confirmErr)) {

        $hashedNewPassword = password_hash($new, PASSWORD_DEFAULT);


        $stmt = $conn->prepare("UPDATE users SET password=? WHERE user_id=?");
        // $stmt->bind_param("si", $new, $id);
        $stmt->bind_param("si", $hashedNewPassword, $id);
        $stmt->execute();

        $successMsg = "Password updated successfully";
    }
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyProfile</title>
    <link rel="stylesheet" href="css/settings.css" class="href">
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">


</head>

<body>

    <div class="layout">
        <div class="main-area">
            <?php include 'includes/header.php'; ?>
            <?php include 'includes/cat-header.php'; ?>

            <div class="content">
                <div class="profile-box">
                    <h2>Change Password</h2>

                    <?php if ($successMsg): ?>
                        <p style="color:green; text-align:center;"><?= $successMsg ?></p>
                    <?php endif; ?>



                    <form method="post">

                        <div class="row">
                            <label>Current Password</label>

                            <div class="password-wrapper">
                                <input type="password" id="current_password" name="current_password">
                                <span class="eye" onclick="togglePassword('current_password', this)">
                                    <i class="fa-solid fa-eye"></i>
                                </span>
                            </div>

                            <small style="color:red"><?= $currErr ?></small>
                        </div>

                        <div class="row">
                            <label>New Password </label>

                            <div class="password-wrapper">
                                <input type="password" id="new_password" name="new_password">
                                <span class="eye" onclick="togglePassword('new_password', this)">
                                    <i class="fa-solid fa-eye"></i>
                                </span>
                            </div>

                            <small style="color:red"><?= $newErr ?></small>
                        </div>


                        <div class="row">
                            <label>Confirm Password</label>

                            <div class="password-wrapper">
                                <input type="password" id="confirm_password" name="confirm_password">
                                <span class="eye" onclick="togglePassword('confirm_password', this)">
                                    <i class="fa-solid fa-eye"></i>
                                </span>
                            </div>

                            <small style="color:red"><?= $confirmErr ?></small>
                        </div>


                        <br>
                        <button type="submit" name="change_password">
                            Update Password
                        </button>
                    </form>

                </div>


            </div>

        </div>

    </div>

    <script>
        function togglePassword(id, icon) {
            const input = document.getElementById(id);
            const i = icon.querySelector("i");

            if (input.type === "password") {
                input.type = "text";
                i.classList.remove("fa-eye");
                i.classList.add("fa-eye-slash");
            } else {
                input.type = "password";
                i.classList.remove("fa-eye-slash");
                i.classList.add("fa-eye");
            }
        }
    </script>




</body>

</html>