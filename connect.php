<?php
$servername = "localhost";
$username = "root"; 
$password = "12345678"; // ใส่รหัสผ่าน AppServ ของคุณตรงนี้
$dbname = "school_db"; 

// สร้างตัวแปร $conn และเชื่อมต่อฐานข้อมูล
$conn = new mysqli($servername, $username, $password, $dbname);

// เช็คว่าเชื่อมต่อสำเร็จหรือไม่
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ตั้งค่าภาษาไทย
$conn->set_charset("utf8mb4");
