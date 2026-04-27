<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'connect.php';

// 1. ตรวจสอบและสร้างตาราง grades อัตโนมัติ
$sql_create = "CREATE TABLE IF NOT EXISTS grades (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    student_id INT(11) NOT NULL,
    subject_id INT(11) NOT NULL,
    semester VARCHAR(10) NOT NULL,
    score INT(3) DEFAULT 0,
    grade VARCHAR(5) DEFAULT '0',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_grade (student_id, subject_id, semester)
)";
$conn->query($sql_create);

// 2. จัดการเมื่อกดปุ่ม "บันทึกผลการเรียน"
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'save_grades') {
    $subject_id = $conn->real_escape_string($_POST['subject_id']);
    $semester = $conn->real_escape_string($_POST['semester']);
    $scores = $_POST['scores']; // รับค่าคะแนนมาเป็น Array (Key = student_id)

    foreach ($scores as $student_id => $score) {
        $student_id = $conn->real_escape_string($student_id);
        $score = $conn->real_escape_string($score);
        
        // คำนวณเกรดด้วย PHP (เพื่อความชัวร์ก่อนลงฐานข้อมูล)
        if ($score == "") $score = 0;
        $grade = '0';
        if($score >= 80) $grade = '4.0';
        elseif($score >= 75) $grade = '3.5';
        elseif($score >= 70) $grade = '3.0';
        elseif($score >= 65) $grade = '2.5';
        elseif($score >= 60) $grade = '2.0';
        elseif($score >= 55) $grade = '1.5';
        elseif($score >= 50) $grade = '1.0';
        else $grade = '0';

        // บันทึกหรืออัปเดตข้อมูล
        $sql_save = "INSERT INTO grades (student_id, subject_id, semester, score, grade) 
                     VALUES ('$student_id', '$subject_id', '$semester', '$score', '$grade') 
                     ON DUPLICATE KEY UPDATE score='$score', grade='$grade'";
        $conn->query($sql_save);
    }
    
    // สร้างลิงก์กลับไปหน้าเดิมพร้อมตัวกรองเดิม
    $redirect_url = "grade_entry.php?class_level=".$_POST['class_level']."&room=".$_POST['room']."&subject_id=$subject_id&semester=$semester";
    echo "<script>alert('บันทึกผลการเรียนเรียบร้อยแล้ว!'); window.location.href='$redirect_url';</script>";
    exit();
}

// 3. รับค่าตัวกรองจาก URL (GET) เพื่อนำไปดึงข้อมูลเด็ก
$filter_class = isset($_GET['class_level']) ? $_GET['class_level'] : '';
$filter_room = isset($_GET['room']) ? $_GET['room'] : '';
$filter_subject = isset($_GET['subject_id']) ? $_GET['subject_id'] : '';
$filter_semester = isset($_GET['semester']) ? $_GET['semester'] : '1/2569'; // ค่าเริ่มต้น
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>บันทึกผลการเรียน - ระบบบริหารจัดการโรงเรียน</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* CSS มาตรฐานระบบ */
        :root {
            --primary-color: #4e73df;
            --dark-sidebar: #1a1c2e;
        }
        body { background-color: #f8f9fc; font-family: 'Prompt', sans-serif; color: #5a5c69; overflow-x: hidden; }
        
        .sidebar { height: 100vh; background: var(--dark-sidebar); padding-top: 20px; position: fixed; width: 250px; z-index: 1000; box-shadow: 4px 0 15px rgba(0,0,0,0.1); }
        .sidebar-brand { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 20px; }
        .school-logo { width: 80px; height: 80px; object-fit: contain; background: white; border-radius: 50%; padding: 5px; margin-bottom: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.3); }
        .sidebar a { color: rgba(255,255,255,0.7); text-decoration: none; padding: 12px 25px; display: flex; align-items: center; transition: 0.3s; font-weight: 300; border-left: 4px solid transparent; }
        .sidebar a i { width: 25px; font-size: 1.1rem; margin-right: 15px; }
        .sidebar a:hover, .sidebar a.active { color: white; background: rgba(255,255,255,0.05); border-left: 4px solid var(--primary-color); }
        
        .main-content { padding: 30px; margin-left: 250px; }
        .topbar { background: white; padding: 15px 30px; margin-bottom: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); display: flex; justify-content: space-between; align-items: center; }
        .card-custom { border-radius: 15px; border: none; box-shadow: 0 4px 20px rgba(0,0,0,0.05); background: white; margin-bottom: 25px; }
        .card-header { border-bottom: 1px solid #f1f1f1; background: white; border-radius: 15px 15px 0 0 !important; padding: 15px 20px; }
        
        /* สไตล์ช่องกรอกคะแนน */
        .score-input { width: 80px; text-align: center; font-weight: bold; border: 2px solid #e3e6f0; border-radius: 8px; transition: 0.3s; }
        .score-input:focus { border-color: #4e73df; box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25); outline: none; }
        .grade-badge { width: 60px; display: inline-block; padding: 8px; font-size: 1rem; border-radius: 8px; font-weight: 600; text-align: center; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    
    <div class="topbar">
        <h4 class="m-0 fw-bold text-dark"><i class="fa-solid fa-star text-warning me-2"></i> บันทึกผลการเรียน (กรอกเกรด)</h4>
        <div class="d-flex align-items-center gap-3">
            <div class="text-end d-none d-md-block">
                <div class="fw-bold text-dark" style="font-size: 0.9rem;"><?php echo isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'ผู้ดูแลระบบ'; ?></div>
            </div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode(isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Admin'); ?>&background=4e73df&color=fff" class="rounded-circle shadow-sm" width="40">
        </div>
    </div>

    <div class="card card-custom border-top border-4 border-primary shadow-sm">
        <div class="card-body">
            <form action="grade_entry.php" method="GET" class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label class="form-label fw-bold small text-muted">ภาคเรียน/ปีการศึกษา</label>
                    <input type="text" name="semester" class="form-control" value="<?php echo $filter_semester; ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold small text-muted">ระดับชั้น</label>
                    <select name="class_level" class="form-select" required>
                        <option value="">เลือกชั้น</option>
                        <?php 
                        $levels = ["ป.1","ป.2","ป.3","ป.4","ป.5","ป.6"];
                        foreach($levels as $l) {
                            $sel = ($filter_class == $l) ? 'selected' : '';
                            echo "<option value='$l' $sel>$l</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold small text-muted">ห้อง</label>
                    <select name="room" class="form-select" required>
                        <option value="">เลือกห้อง</option>
                        <?php 
                        for($i=1; $i<=7; $i++) {
                            $sel = ($filter_room == $i) ? 'selected' : '';
                            echo "<option value='$i' $sel>ห้อง $i</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold small text-muted">รายวิชา</label>
                    <select name="subject_id" class="form-select" required>
                        <option value="">-- เลือกวิชาที่ต้องการกรอก --</option>
                        <?php
                        $sub_sql = "SELECT id, subject_code, subject_name FROM subjects ORDER BY subject_code ASC";
                        $sub_res = $conn->query($sub_sql);
                        while($s = $sub_res->fetch_assoc()) {
                            $sel = ($filter_subject == $s['id']) ? 'selected' : '';
                            echo "<option value='".$s['id']."' $sel>[".$s['subject_code']."] ".$s['subject_name']."</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100 fw-bold"><i class="fa-solid fa-search me-1"></i> ดึงรายชื่อ</button>
                </div>
            </form>
        </div>
    </div>

    <?php if(!empty($filter_class) && !empty($filter_room) && !empty($filter_subject)): ?>
    <div class="card card-custom shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="m-0 fw-bold text-dark">
                รายชื่อนักเรียนชั้น <?php echo $filter_class."/".$filter_room; ?>
            </h5>
            <span class="badge bg-info text-dark border px-3 py-2"><i class="fa-solid fa-pen"></i> โปรดบันทึกข้อมูลเมื่อกรอกเสร็จ</span>
        </div>
        <div class="card-body p-0">
            <form action="grade_entry.php" method="POST">
                <input type="hidden" name="action" value="save_grades">
                <input type="hidden" name="subject_id" value="<?php echo $filter_subject; ?>">
                <input type="hidden" name="semester" value="<?php echo $filter_semester; ?>">
                <input type="hidden" name="class_level" value="<?php echo $filter_class; ?>">
                <input type="hidden" name="room" value="<?php echo $filter_room; ?>">

                <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th width="10%" class="text-center">เลขที่</th>
                                <th width="15%">รหัสนักเรียน</th>
                                <th width="35%">ชื่อ - นามสกุล</th>
                                <th width="20%" class="text-center">คะแนนรวม (100)</th>
                                <th width="20%" class="text-center">เกรดที่ได้</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // ดึงรายชื่อเด็กห้องที่เลือก พร้อมกับเกรดเดิม (ถ้าเคยกรอกแล้ว)
                            $sql_students = "
                                SELECT s.id AS student_id, s.student_code, s.prefix, s.firstname, s.lastname, g.score, g.grade 
                                FROM students s
                                LEFT JOIN grades g ON s.id = g.student_id 
                                    AND g.subject_id = '$filter_subject' 
                                    AND g.semester = '$filter_semester'
                                WHERE s.class_level = '$filter_class' AND s.room = '$filter_room'
                                ORDER BY s.student_code ASC
                            ";
                            $res_students = $conn->query($sql_students);
                            $counter = 1;

                            if($res_students && $res_students->num_rows > 0) {
                                while($row = $res_students->fetch_assoc()) {
                                    $score_val = ($row['score'] !== null) ? $row['score'] : '';
                                    $grade_val = ($row['grade'] !== null) ? $row['grade'] : '-';
                                    
                                    echo "<tr>";
                                    echo "<td class='text-center text-muted fw-bold'>".$counter."</td>";
                                    echo "<td><span class='text-primary fw-bold'>".$row['student_code']."</span></td>";
                                    echo "<td class='fw-medium text-dark'>".$row['prefix'].$row['firstname']." ".$row['lastname']."</td>";
                                    
                                    // ช่องกรอกคะแนน
                                    echo "<td class='text-center'>
                                            <input type='number' min='0' max='100' 
                                                   name='scores[".$row['student_id']."]' 
                                                   class='form-control score-input mx-auto d-block' 
                                                   value='".$score_val."' 
                                                   onkeyup='calculateGrade(this, \"grade_".$row['student_id']."\")'
                                                   onchange='calculateGrade(this, \"grade_".$row['student_id']."\")'>
                                          </td>";
                                    
                                    // ช่องแสดงเกรด
                                    echo "<td class='text-center'>
                                            <span id='grade_".$row['student_id']."' class='grade-badge bg-light border text-muted'>".$grade_val."</span>
                                          </td>";
                                    echo "</tr>";
                                    $counter++;
                                }
                            } else {
                                echo "<tr><td colspan='5' class='text-center py-5 text-muted'>ไม่พบนักเรียนในห้องนี้ กรุณาตรวจสอบการเลือกห้องครับ</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if($res_students && $res_students->num_rows > 0): ?>
                <div class="card-footer bg-light p-3 text-end">
                    <button type="submit" class="btn btn-success btn-lg fw-bold shadow-sm px-5"><i class="fa-solid fa-floppy-disk me-2"></i> บันทึกผลการเรียน</button>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ฟังก์ชันคำนวณเกรดและเปลี่ยนสี (แบบเดิมที่ปรับปรุงให้สมูทขึ้น)
function calculateGrade(inputElement, gradeBadgeId) {
    let score = parseInt(inputElement.value);
    let badge = document.getElementById(gradeBadgeId);
    let grade = "-";
    
    badge.className = "grade-badge border"; 

    if (isNaN(score) || inputElement.value === "") {
        badge.innerText = "-";
        badge.classList.add("bg-light", "text-muted");
        return;
    }

    // แจ้งเตือนถ้าระบุคะแนนเกิน 100 แบบสมูท
    if(score > 100) { 
        inputElement.value = 100; 
        score = 100; 
        inputElement.classList.add("border-danger");
        setTimeout(() => inputElement.classList.remove("border-danger"), 500);
    }
    if(score < 0) { inputElement.value = 0; score = 0; }

    if(score >= 80) { grade = "4.0"; badge.classList.add("bg-success", "text-white"); }
    else if(score >= 75) { grade = "3.5"; badge.classList.add("bg-primary", "text-white"); }
    else if(score >= 70) { grade = "3.0"; badge.classList.add("bg-info", "text-dark"); }
    else if(score >= 65) { grade = "2.5"; badge.classList.add("bg-warning", "text-dark"); }
    else if(score >= 60) { grade = "2.0"; badge.classList.add("bg-warning", "text-dark"); }
    else if(score >= 55) { grade = "1.5"; badge.classList.add("bg-secondary", "text-white"); }
    else if(score >= 50) { grade = "1.0"; badge.classList.add("bg-secondary", "text-white"); }
    else { grade = "0"; badge.classList.add("bg-danger", "text-white"); }

    badge.innerText = grade;
}

// ==========================================
// 🚀 ระบบความสมูทที่เพิ่มเข้ามาใหม่ (Smooth UX)
// ==========================================
document.addEventListener("DOMContentLoaded", function() {
    const inputs = Array.from(document.querySelectorAll('.score-input'));

    inputs.forEach((input, index) => {
        
        // 1. คำนวณเกรดรอไว้เลยตอนเปิดหน้า
        input.dispatchEvent(new Event('change'));

        // 2. Auto-Select: เมื่อคลิกที่ช่อง ให้คลุมดำตัวเลขเดิมทันที
        input.addEventListener('focus', function() {
            this.select();
        });

        // 3. Excel-Like Navigation: ใช้ลูกศร ขึ้น-ลง เพื่อเลื่อนช่อง
        input.addEventListener('keydown', function(e) {
            if (e.key === 'ArrowDown') {
                e.preventDefault(); // ป้องกันหน้าจอเลื่อน
                if (index < inputs.length - 1) {
                    inputs[index + 1].focus();
                }
            } 
            else if (e.key === 'ArrowUp') {
                e.preventDefault(); // ป้องกันหน้าจอเลื่อน
                if (index > 0) {
                    inputs[index - 1].focus();
                }
            }
            else if (e.key === 'Enter') {
                e.preventDefault(); // กด Enter ให้เลื่อนลง แทนการกด Submit ฟอร์ม
                if (index < inputs.length - 1) {
                    inputs[index + 1].focus();
                }
            }
        });
    });
});
</script>
</body>
</html>