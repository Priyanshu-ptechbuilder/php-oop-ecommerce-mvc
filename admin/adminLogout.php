<?php
session_start();

// unset session
unset($_SESSION['user_admin']);
session_destroy();

// delete cookie
setcookie("user_admin", "", time() - 3600, "/");

header("Location: adminLogin.php");
exit;
?>