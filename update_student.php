<?php
require_once 'connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // รับค่าข้อมูลทั่วไปจากฟอร์ม
    $id = $_POST['id'];
    $student_code = $_POST['student_code'];
    $prefix = $_POST['prefix'];
    $firstname = $_POST['firstname'];
    $lastname = $_POST['lastname'];
    $class_level = $_POST['class_level'];
    $room = $_POST['room'];
    
    // รับชื่อไฟล์รูปภาพเดิมที่ซ่อนไว้
    $old_profile_pic = $_POST['old_profile_pic']; 
    
    // ตัวแปรสำหรับต่อคำสั่ง SQL ส่วนของรูปภาพ
    $sql_update_pic = ""; 

    // --------------------------------------------------------
    // เช็คว่ามีการอัปโหลดรูป "ใหม่" เข้ามาหรือไม่
    // --------------------------------------------------------
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        
        $upload_dir = __DIR__ . '/uploads/'; 
        $file_name = $_FILES['profile_pic']['name'];
        $file_tmp = $_FILES['profile_pic']['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // เปลี่ยนชื่อไฟล์ใหม่
        $new_file_name = $student_code . "_updated_" . time() . "." . $file_ext;
        $target_path = $upload_dir . $new_file_name;

        // ย้ายไฟล์รูปใหม่เข้าโฟลเดอร์
        if (move_uploaded_file($file_tmp, $target_path)) {
            
            // เตรียมคำสั่ง SQL เพื่ออัปเดตชื่อไฟล์รูปในฐานข้อมูล
            $sql_update_pic = ", profile_pic = '$new_file_name'";

            // *** สำคัญ: ตามไปลบไฟล์รูป "เก่า" ทิ้ง เพื่อไม่ให้รกเซิร์ฟเวอร์ ***
            if (!empty($old_profile_pic) && file_exists($upload_dir . $old_profile_pic)) {
                unlink($upload_dir . $old_profile_pic);
            }

        } else {
            echo "<script>alert('เกิดข้อผิดพลาดในการอัปโหลดรูปภาพใหม่'); window.history.back();</script>";
            exit();
        }
    }
    // ถ้าไม่ได้อัปโหลดรูปใหม่ (เงื่อนไขไม่ทำงาน) ตัวแปร $sql_update_pic จะเป็นค่าว่าง "" ซึ่งจะทำให้ฐานข้อมูลใช้รูปเดิมต่อไป

    // --------------------------------------------------------
    // อัปเดตข้อมูลลงฐานข้อมูล
    // --------------------------------------------------------
    
    // สังเกตว่าเราเอา $sql_update_pic ไปต่อท้าย เผื่อกรณีที่มีการเปลี่ยนรูป
    $sql = "UPDATE students SET 
            student_code = '$student_code',
            prefix = '$prefix',
            firstname = '$firstname',
            lastname = '$lastname',
            class_level = '$class_level',
            room = '$room'
            $sql_update_pic 
            WHERE id = '$id'";

    if ($conn->query($sql) === TRUE) {
        echo "<script>
                alert('อัปเดตข้อมูลนักเรียนเรียบร้อยแล้ว!');
                window.location.href = 'index.php';
              </script>";
    } else {
        echo "เกิดข้อผิดพลาด: " . $conn->error;
    }
}

$conn->close();
?>