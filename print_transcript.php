<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'connect.php';

// รับค่า ID นักเรียน
if (!isset($_GET['id'])) {
    echo "ไม่พบรหัสนักเรียน";
    exit();
}

$student_id = $conn->real_escape_string($_GET['id']);

// ดึงข้อมูลนักเรียน
$sql_student = "SELECT * FROM students WHERE id = '$student_id'";
$res_student = $conn->query($sql_student);
if ($res_student->num_rows == 0) {
    echo "ไม่พบข้อมูลนักเรียนในระบบ";
    exit();
}
$student = $res_student->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ใบรายงานผลการเรียน - <?php echo $student['firstname'] . " " . $student['lastname']; ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&family=Prompt:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* สไตล์สำหรับหน้าจอเว็บ (พื้นหลังสีเทา ให้กระดาษ A4 ลอยเด่นขึ้นมา) */
        body {
            background-color: #525659;
            font-family: 'Sarabun', sans-serif; /* ใช้ฟอนต์ราชการเป็นหลัก */
            margin: 0;
            padding: 20px 0;
        }

        /* 🎯 ตั้งค่าหน้ากระดาษ A4 */
        .a4-paper {
            width: 210mm;
            min-height: 297mm;
            padding: 20mm;
            margin: 0 auto;
            background: white;
            box-shadow: 0 0 15px rgba(0,0,0,0.5);
            box-sizing: border-box;
            position: relative;
        }

        /* ส่วนหัวเอกสาร */
        .doc-header {
            text-align: center;
            margin-bottom: 25px;
            border-bottom: 2px solid #000;
            padding-bottom: 15px;
        }
        .school-logo {
            width: 80px;
            height: auto;
            margin-bottom: 10px;
        }
        .school-name {
            font-size: 24pt;
            font-weight: 700;
            margin: 0;
        }
        .doc-title {
            font-size: 18pt;
            font-weight: 600;
            margin: 5px 0 0 0;
        }

        /* ข้อมูลส่วนตัวนักเรียน */
        .student-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            font-size: 14pt;
            line-height: 1.6;
        }
        .info-group span {
            font-weight: 600;
        }

        /* 🎯 ตารางเกรดที่ดูเป็นทางการ */
        .grade-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
            font-size: 14pt;
        }
        .grade-table th, .grade-table td {
            border: 1px solid #000;
            padding: 8px 12px;
            text-align: center;
        }
        .grade-table th {
            background-color: #f2f2f2;
            font-weight: 600;
        }
        .grade-table td.text-left {
            text-align: left;
        }
        .summary-row td {
            font-weight: 600;
            border-top: 2px solid #000;
        }

        /* ส่วนลายเซ็นด้านล่าง */
        .signature-section {
            display: flex;
            justify-content: space-around;
            margin-top: 50px;
            font-size: 14pt;
            text-align: center;
        }
        .sign-box {
            width: 40%;
        }
        .sign-line {
            border-bottom: 1px dashed #000;
            margin: 40px 20px 10px 20px;
        }

        /* 🎯 ปุ่มเครื่องมือ (จะแสดงเฉพาะบนจอ) */
        .tool-bar {
            width: 210mm;
            margin: 0 auto 15px auto;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            font-family: 'Prompt', sans-serif;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            color: white;
            text-decoration: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .btn-print { background: #4e73df; }
        .btn-print:hover { background: #224abe; }
        .btn-back { background: #858796; }
        .btn-back:hover { background: #60616f; }

        /* 🖨️ คำสั่ง CSS สำหรับตอนสั่งปริ้นท์จริงๆ */
        @media print {
            body { 
                background-color: white; 
                margin: 0; 
                padding: 0; 
            }
            .a4-paper { 
                box-shadow: none; 
                margin: 0; 
                padding: 15mm; 
                width: 100%; 
            }
            .tool-bar { 
                display: none !important; /* ซ่อนปุ่มตอนปริ้นท์ */
            }
        }
    </style>
</head>
<body>

    <div class="tool-bar">
        <a href="index.php" class="btn btn-back"><i class="fa-solid fa-arrow-left"></i> กลับหน้าหลัก</a>
        <button onclick="window.print();" class="btn btn-print"><i class="fa-solid fa-print"></i> พิมพ์เอกสาร</button>
    </div>

    <div class="a4-paper">
        
        <div class="doc-header">
            <img src="images/Logo.png" class="school-logo" alt="โลโก้โรงเรียน">
            <h1 class="school-name">โรงเรียนอนุบาลเลย</h1>
            <h2 class="doc-title">รายงานผลการพัฒนาคุณภาพผู้เรียนรายบุคคล</h2>
            <div style="font-size: 14pt; margin-top: 5px;">ปีการศึกษา 2569</div>
        </div>

        <div class="student-info">
            <div class="info-group">
                <div><span>รหัสประจำตัว:</span> <?php echo $student['student_code']; ?></div>
                <div><span>ชื่อ-นามสกุล:</span> <?php echo $student['prefix'] . $student['firstname'] . " " . $student['lastname']; ?></div>
            </div>
            <div class="info-group" style="text-align: right;">
                <div><span>ระดับชั้น:</span> <?php echo $student['class_level']; ?> ห้อง <?php echo $student['room']; ?></div>
                <div><span>วันที่พิมพ์:</span> <?php echo date('d/m/Y'); ?></div>
            </div>
        </div>

        <table class="grade-table">
            <thead>
                <tr>
                    <th width="15%">รหัสวิชา</th>
                    <th width="45%">รายวิชา</th>
                    <th width="15%">หน่วยกิต</th>
                    <th width="25%">ผลการเรียน (เกรด)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>ท11101</td>
                    <td class="text-left">ภาษาไทยพื้นฐาน</td>
                    <td>2.0</td>
                    <td>4.0</td>
                </tr>
                <tr>
                    <td>ค11101</td>
                    <td class="text-left">คณิตศาสตร์พื้นฐาน</td>
                    <td>2.0</td>
                    <td>3.5</td>
                </tr>
                <tr>
                    <td>ว11101</td>
                    <td class="text-left">วิทยาศาสตร์และเทคโนโลยี</td>
                    <td>1.5</td>
                    <td>4.0</td>
                </tr>
                <tr>
                    <td>ส11101</td>
                    <td class="text-left">สังคมศึกษา ศาสนาฯ</td>
                    <td>1.0</td>
                    <td>3.0</td>
                </tr>
                <tr>
                    <td>อ11101</td>
                    <td class="text-left">ภาษาอังกฤษพื้นฐาน</td>
                    <td>1.5</td>
                    <td>4.0</td>
                </tr>
                
                <tr class="summary-row">
                    <td colspan="2" style="text-align: right; padding-right: 20px;">รวมหน่วยกิต / เกรดเฉลี่ยสะสม (GPA)</td>
                    <td>8.0</td>
                    <td>3.75</td>
                </tr>
            </tbody>
        </table>

        <div class="signature-section">
            <div class="sign-box">
                <div class="sign-line"></div>
                <div>( ...................................................... )</div>
                <div style="margin-top: 5px;">ครูประจำชั้น</div>
            </div>
            <div class="sign-box">
                <div class="sign-line"></div>
                <div>( ...................................................... )</div>
                <div style="margin-top: 5px;">ผู้อำนวยการสถานศึกษา</div>
            </div>
        </div>

    </div>

</body>
</html>