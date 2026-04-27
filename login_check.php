<?php
session_start();
require_once 'connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // รับค่าและป้องกันอักขระพิเศษเบื้องต้น
    $username = $conn->real_escape_string($_POST['username']);
    $password = $conn->real_escape_string($_POST['password']);

    // เช็คว่ามี Username และ Password นี้ในฐานข้อมูลหรือไม่
    $sql = "SELECT * FROM users WHERE username = '$username' AND password = '$password'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // รหัสถูก! สร้างบัตรผ่าน (Session) ให้จำชื่อและไอดีไว้
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['user_name'] = $row['name']; 
        
        // พาไปหน้าหลัก
        header("Location: index.php");
        exit();
    } else {
        // รหัสผิด เด้งกลับไปหน้าล็อกอินพร้อมแจ้งเตือน
        echo "<script>
                alert('ชื่อผู้ใช้ หรือ รหัสผ่านไม่ถูกต้อง!'); 
                window.location.href = 'login.php';
              </script>";
        exit();
    }
} else {
    // ถ้ามีคนพยายามเข้าไฟล์นี้ตรงๆ โดยไม่กดปุ่ม submit
    header("Location: login.php");
    exit();
}
?>