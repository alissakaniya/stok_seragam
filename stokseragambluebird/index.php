<?php
require_once 'config.php';

if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
} else {
    header("Location: login.php");
}
exit;
?>