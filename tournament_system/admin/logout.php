<?php
session_start();
// تمام ایڈمن سیشنز ختم کر دیں
unset($_SESSION['admin_id']);
unset($_SESSION['admin_name']);
unset($_SESSION['is_admin_logged_in']);

// واپس لاگ ان پیج پر بھیج دیں
header("Location: admin_login.php");
exit();
?>