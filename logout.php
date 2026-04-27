<?php
session_start();
session_unset();     // ล้างค่าตัวแปรใน Session
session_destroy();   // ทำลาย Session ทิ้งทั้งหมด

// เด้งกลับไปหน้าเข้าสู่ระบบ
header("Location: login.php");
exit();
?>