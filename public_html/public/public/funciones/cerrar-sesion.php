<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$base = (strpos($_SERVER['SCRIPT_NAME'], '/ypf/public_html') !== false) ? '/ypf/public_html' : '';
$_SESSION = array();
session_destroy();
header("Location: " . $base . "/index.php");
exit();
?>