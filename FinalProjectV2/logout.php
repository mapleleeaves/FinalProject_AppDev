<?php
session_start();
require_once "config.php";
require_once "functions.php";
init_db();

if (isset($_SESSION["user_id"])) {
    audit("LOGOUT", "User logged out");
}

session_unset();
session_destroy();

header("Location: login.php");
exit();
?>

