<?php
session_start();

if(isset($_GET['value'])){
    $_SESSION['cookie_consent'] = $_GET['value'];
}
