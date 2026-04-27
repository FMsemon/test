<?php
// เรียกใช้ไฟล์เชื่อมต่อฐานข้อมูล
require_once 'connect.php';

// เช็คว่ามีการส่งข้อมูลแบบ POST มาหรือไม่
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // รับค่าที่ส่งมาจากฟอร์ม
    $student_code = $_POST['student_code'];
    $prefix = $_POST['prefix'];
    $firstname = $_POST['firstname'];
    $lastname = $_POST['lastname'];
    $class_level = $_POST['class_level'];
    $room = $_POST['room'];

    $profile_pic_name = ""; // ตัวแปรสำหรับเก็บชื่อไฟล์รูปที่จะบันทึกลงฐานข้อมูล

    // --------------------------------------------------------
    // **กระบวนการจัดการรูปถ่ายนักเรียน**
    // --------------------------------------------------------
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        
        $upload_dir = 'uploads/'; // โฟลเดอร์ที่เก็บรูป
        
        // ดึงข้อมูลไฟล์
        $file_name = $_FILES['profile_pic']['name'];
        $file_tmp = $_FILES['profile_pic']['tmp_name'];
        $file_size = $_FILES['profile_pic']['size'];
        
        // หาบทดนามสกุลไฟล์ (Extension)
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_ext = array('jpg', 'jpeg', 'png');

        // 1. ตรวจสอบนามสกุลไฟล์
        if (in_array($file_ext, $allowed_ext)) {
            // 2. ตรวจสอบขนาดไฟล์ (ไม่เกิน 2MB)
            if ($file_size <= 2 * 1024 * 1024) {
                
                // 3. เปลี่ยนชื่อไฟล์ใหม่ (รหัสนักเรียน + Timestamp) เพื่อกันชื่อซ้ำ
                $new_file_name = $student_code . "_" . time() . "." . $file_ext;
                $target_path = $upload_dir . $new_file_name;

                // 4. ย้ายไฟล์จากโฟลเดอร์ชั่วคราวไปเก็บจริง
                if (move_uploaded_file($file_tmp, $target_path)) {
                    $profile_pic_name = $new_file_name; // ตั้งค่าชื่อไฟล์เพื่อรอบันทึกลงฐานข้อมูล
                } else {
                    echo "<script>alert('เกิดข้อผิดพลาดในการย้ายไฟล์รูปภาพ'); window.history.back();</script>";
                    exit();
                }

            } else {
                echo "<script>alert('ไฟล์รูปภาพใหญ่เกินไป (จำกัด 2MB)'); window.history.back();</script>";
                exit();
            }
        } else {
            echo "<script>alert('อนุญาตเฉพาะไฟล์ .jpg และ .png เท่านั้น'); window.history.back();</script>";
            exit();
        }
    } else {
        // กรณีครูไม่ยอมอัปโหลดรูป (ทั้งที่บังคับ required ในหน้า add_student.php)
        echo "<script>alert('โปรดอัปโหลดรูปถ่ายนักเรียนด้วยครับ'); window.history.back();</script>";
        exit();
    }


    // --------------------------------------------------------
    // **กระบวนการบันทึกข้อมูลลงฐานข้อมูล**
    // --------------------------------------------------------
    
    // คำสั่ง SQL ที่เพิ่ม column `profile_pic` เข้าไป
    $sql = "INSERT INTO students (student_code, prefix, firstname, lastname, class_level, room, profile_pic) 
            VALUES ('$student_code', '$prefix', '$firstname', '$lastname', '$class_level', '$room', '$profile_pic_name')";

    // สั่งให้ฐานข้อมูลทำงานตามคำสั่ง SQL
    if ($conn->query($sql) === TRUE) {
        // ถ้าสำเร็จ ให้เด้งกลับไปที่หน้า index.php
        echo "<script>
                alert('บันทึกข้อมูลและรูปถ่ายนักเรียนสำเร็จ!');
                window.location.href = 'index.php';
              </script>";
    } else {
        // ถ้าผิดพลาด (เช่น รหัสนักเรียนซ้ำ) 
        // ให้ลบรูปที่เพิ่งอัปโหลดไปทิ้งด้วย เพื่อไม่ให้ไฟล์ขยะเต็มเซิร์ฟเวอร์
        if ($profile_pic_name !== "") {
            unlink($upload_dir . $profile_pic_name);
        }
        echo "เกิดข้อผิดพลาดในการบันทึกฐานข้อมูล: " . $conn->error;
    }
}

// ปิดการเชื่อมต่อ
$conn->close();
?>