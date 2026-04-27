<?php
// เรียกใช้ไฟล์เชื่อมต่อฐานข้อมูล
require_once 'connect.php';

// เช็คว่ามีการส่งค่า id มาทาง URL หรือไม่ (จากการกดปุ่มลบ)
if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // คำสั่ง SQL สำหรับลบข้อมูลนักเรียนตาม ID ที่ส่งมา
    $sql = "DELETE FROM students WHERE id = '$id'";

    // สั่งรันคำสั่ง
    if ($conn->query($sql) === TRUE) {
        // ถ้าลบสำเร็จ ให้เด้งกลับไปหน้าแรก
        echo "<script>
                alert('ลบข้อมูลนักเรียนเรียบร้อยแล้ว');
                window.location.href = 'index.php';
              </script>";
    } else {
        echo "เกิดข้อผิดพลาดในการลบ: " . $conn->error;
    }
} else {
    // ถ้าไม่มี id ส่งมา ให้เด้งกลับหน้าแรก
    header("Location: index.php");
    exit();
}

$conn->close();
?>