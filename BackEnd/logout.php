<?php
session_start();
session_unset(); // XÓA tất cả biến session (user, loggedin, etc.)
session_destroy(); //  HỦY toàn bộ session trên server
header("Location: ../index.php"); // chuyển hướng
exit;
?>