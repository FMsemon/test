<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'connect.php';

// 1. รับค่าตัวกรอง
$class_filter = isset($_GET['class_level']) ? $_GET['class_level'] : '';
$room_filter_raw = isset($_GET['room']) ? $_GET['room'] : '';

// 2. ล้างข้อมูลให้สะอาด ป้องกัน Error
$class_filter = $conn->real_escape_string($class_filter);
$room_filter = $conn->real_escape_string(str_replace("/", "", $room_filter_raw));

// 3. ตั้งชื่อไฟล์ตามชั้นและห้อง
$file_suffix = "";
if ($class_filter != "") $file_suffix .= "_" . $class_filter;
if ($room_filter != "") $file_suffix .= "_" . $room_filter;

$filename = "ข้อมูลนักเรียน_DMC" . $file_suffix . "_" . date('Ymd_Hi') . ".csv";

// ตั้งค่าดาวน์โหลด
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);
$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM แก้ภาษาไทยต่างด้าว

// หัวคอลัมน์
$headers = array('รหัสนักเรียน', 'เลขประจำตัวประชาชน', 'คำนำหน้า', 'ชื่อ', 'นามสกุล', 'ระดับชั้น', 'ห้อง');
fputcsv($output, $headers);

// 4. สร้าง SQL ดึงข้อมูล
$sql = "SELECT * FROM students WHERE 1=1";

if ($class_filter != "") {
    $sql .= " AND class_level = '$class_filter'";
}
if ($room_filter != "") {
    // ค้นหาทั้งแบบ "1" และ "/1"
    $sql .= " AND (room = '$room_filter' OR room = '/$room_filter')";
}

$sql .= " ORDER BY class_level ASC, room ASC, student_code ASC";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $data = array(
            $row['student_code'],
            '', 
            $row['prefix'],
            $row['firstname'],
            $row['lastname'],
            $row['class_level'],
            $row['room']
        );
        fputcsv($output, $data);
    }
}

fclose($output);
$conn->close();
exit();
?>