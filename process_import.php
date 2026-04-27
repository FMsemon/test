<?php
session_start();
require_once 'connect.php';

// เช็คว่ามีการส่งข้อมูล (csv_data) มาหรือไม่
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($_POST['csv_data'])) {
    
    // รับข้อมูลดิบที่แปลงจาก Excel มาแล้ว
    $csv_data = $_POST['csv_data'];

    // สร้างไฟล์จำลอง (Temp File) ในหน่วยความจำ เพื่อให้ฟังก์ชัน fgetcsv ของ PHP อ่านได้
    $temp = fopen('php://memory', 'rw');
    fwrite($temp, $csv_data);
    rewind($temp);
    
    // ข้ามบรรทัดแรกสุด (เพราะเป็นหัวคอลัมน์ในตาราง Excel)
    fgetcsv($temp, 1000, ",");
    
    $success_count = 0;
    $duplicate_count = 0;

    // วนลูปอ่านข้อมูลทีละบรรทัด
    while (($data = fgetcsv($temp, 1000, ",")) !== FALSE) {
        
        // เช็คว่ามีข้อมูลครบ 6 ช่อง และรหัสนักเรียนต้องไม่เป็นค่าว่าง
        if(count($data) >= 6 && trim($data[0]) !== "") {
            
            $student_code = $conn->real_escape_string(trim($data[0]));
            $prefix = $conn->real_escape_string(trim($data[1]));
            $firstname = $conn->real_escape_string(trim($data[2]));
            $lastname = $conn->real_escape_string(trim($data[3]));
            $class_level = $conn->real_escape_string(trim($data[4]));
            $room = $conn->real_escape_string(trim($data[5]));
            $profile_pic = ""; // ว่างไว้ก่อน รอครูมาอัปรูปทีหลัง

            // ตรวจสอบว่ามีรหัสนักเรียนนี้ในระบบหรือยัง
            $check_sql = "SELECT id FROM students WHERE student_code = '$student_code'";
            $check_res = $conn->query($check_sql);

            if ($check_res->num_rows > 0) {
                // ถ้ามีแล้ว ให้นับเป็นข้อมูลซ้ำ และข้ามไปเลย (ไม่ให้พัง)
                $duplicate_count++; 
            } else {
                // ถ้าไม่มี ซัดลงฐานข้อมูลเลย!
                $sql_insert = "INSERT INTO students (student_code, prefix, firstname, lastname, class_level, room, profile_pic) 
                               VALUES ('$student_code', '$prefix', '$firstname', '$lastname', '$class_level', '$room', '$profile_pic')";
                if ($conn->query($sql_insert) === TRUE) {
                    $success_count++;
                }
            }
        }
    }
    
    fclose($temp);
    
    // เด้งกลับไปหน้าแรกพร้อมโชว์ข้อความสรุป
    echo "<script>
            alert('นำเข้าเสร็จสมบูรณ์!\\n- เพิ่มสำเร็จ: $success_count คน\\n- ข้ามข้อมูลซ้ำ: $duplicate_count คน'); 
            window.location.href = 'index.php';
          </script>";
    exit();
    
} else {
    // ถ้าพยายามเข้าหน้านี้ตรงๆ ให้เตะกลับหน้าแรก
    header("Location: index.php");
    exit();
}
?>