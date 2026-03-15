<?php
session_start();
session_unset();
session_destroy();
setcookie('user',$_COOKIE['user_id'],-time()+3600,"/");

header('Location: dashboard.php');
exit;

?>
