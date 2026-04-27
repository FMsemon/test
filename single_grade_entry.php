<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'connect.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$student_id = $conn->real_escape_string($_GET['id']);
$semester = isset($_GET['semester']) ? $_GET['semester'] : '1/2569'; // ค่าเริ่มต้นเทอม

// ดึงข้อมูลนักเรียน
$res_student = $conn->query("SELECT * FROM students WHERE id = '$student_id'");
if ($res_student->num_rows == 0) {
    echo "<script>alert('ไม่พบข้อมูลนักเรียน'); window.location.href='index.php';</script>";
    exit();
}
$student = $res_student->fetch_assoc();

// จัดการเมื่อกดปุ่มบันทึก
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'save_single_grades') {
    $sem = $conn->real_escape_string($_POST['semester']);
    $scores = $_POST['scores']; // อาร์เรย์ของคะแนน (Key = subject_id)

    foreach ($scores as $subject_id => $score) {
        $subject_id = $conn->real_escape_string($subject_id);
        $score = trim($conn->real_escape_string($score));
        
        if ($score === "") continue; // ถ้าไม่ได้กรอกช่องนั้น ให้ข้ามไป
        
        // คำนวณเกรด
        $grade = '0';
        if($score >= 80) $grade = '4.0';
        elseif($score >= 75) $grade = '3.5';
        elseif($score >= 70) $grade = '3.0';
        elseif($score >= 65) $grade = '2.5';
        elseif($score >= 60) $grade = '2.0';
        elseif($score >= 55) $grade = '1.5';
        elseif($score >= 50) $grade = '1.0';
        else $grade = '0';

        // บันทึกแบบอัปเดตทับถ้ามีข้อมูลอยู่แล้ว
        $sql_save = "INSERT INTO grades (student_id, subject_id, semester, score, grade) 
                     VALUES ('$student_id', '$subject_id', '$sem', '$score', '$grade') 
                     ON DUPLICATE KEY UPDATE score='$score', grade='$grade'";
        $conn->query($sql_save);
    }
    
    echo "<script>alert('บันทึกผลการเรียนเรียบร้อยแล้ว!'); window.location.href='single_grade_entry.php?id=$student_id&semester=$sem';</script>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>บันทึกเกรดรายบุคคล | <?php echo $student['firstname']; ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root { --primary-color: #4e73df; --dark-sidebar: #1a1c2e; }
        body { background-color: #f8f9fc; font-family: 'Prompt', sans-serif; color: #5a5c69; overflow-x: hidden; }
        .sidebar { height: 100vh; background: var(--dark-sidebar); padding-top: 20px; position: fixed; width: 250px; z-index: 1000; box-shadow: 4px 0 15px rgba(0,0,0,0.1); }
        .sidebar-brand { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 20px; }
        .school-logo { width: 80px; height: 80px; object-fit: contain; background: white; border-radius: 50%; padding: 5px; margin-bottom: 10px; }
        .sidebar a { color: rgba(255,255,255,0.7); text-decoration: none; padding: 12px 25px; display: flex; align-items: center; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { color: white; background: rgba(255,255,255,0.05); border-left: 4px solid var(--primary-color); }
        .main-content { padding: 30px; margin-left: 250px; }
        .card-custom { border-radius: 15px; border: none; box-shadow: 0 4px 20px rgba(0,0,0,0.05); background: white; margin-bottom: 25px; }
        .profile-header { background: linear-gradient(135deg, #4e73df 0%, #224abe 100%); color: white; border-radius: 15px; padding: 20px 30px; margin-bottom: 25px; }
        
        .score-input { width: 90px; text-align: center; font-weight: bold; border: 2px solid #e3e6f0; border-radius: 8px; transition: 0.3s; }
        .score-input:focus { border-color: #4e73df; box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25); outline: none; }
        .grade-badge { width: 60px; display: inline-block; padding: 8px; font-size: 1rem; border-radius: 8px; font-weight: 600; text-align: center; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="index.php#student-section" class="btn btn-light border shadow-sm"><i class="fa-solid fa-arrow-left me-2"></i> กลับหน้ารายชื่อ</a>
        <h4 class="m-0 fw-bold text-dark"><i class="fa-solid fa-star text-warning me-2"></i> บันทึกผลการเรียนรายบุคคล</h4>
    </div>

    <div class="profile-header shadow-sm">
        <div class="row align-items-center">
            <div class="col-md-auto text-center">
                <?php if(!empty($student['profile_pic'])): ?>
                    <img src="uploads/<?php echo $student['profile_pic']; ?>" class="rounded-circle border border-4 border-white shadow" width="90" height="90" style="object-fit: cover;">
                <?php else: ?>
                    <div class="bg-white rounded-circle d-flex align-items-center justify-content-center text-primary shadow mx-auto" style="width: 90px; height: 90px; font-size: 2.5rem;">
                        <i class="fa-solid fa-user"></i>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-md text-center text-md-start mt-3 mt-md-0">
                <h3 class="fw-bold mb-1"><?php echo $student['prefix'].$student['firstname']." ".$student['lastname']; ?></h3>
                <p class="mb-0 opacity-75 fs-6">รหัส: <b><?php echo $student['student_code']; ?></b> | ชั้น ป.<?php echo $student['class_level']."/".$student['room']; ?></p>
            </div>
            <div class="col-md-auto text-center text-md-end mt-3 mt-md-0">
                <form action="single_grade_entry.php" method="GET" class="d-inline-block bg-white p-2 rounded-3 shadow-sm">
                    <input type="hidden" name="id" value="<?php echo $student_id; ?>">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light fw-bold">ภาคเรียน</span>
                        <input type="text" name="semester" class="form-control text-center fw-bold text-primary" value="<?php echo $semester; ?>" style="width: 80px;">
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-rotate"></i></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="card card-custom shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="m-0 fw-bold text-dark">แบบฟอร์มบันทึกคะแนน (รายวิชา)</h5>
        </div>
        <div class="card-body p-0">
            <form action="single_grade_entry.php?id=<?php echo $student_id; ?>" method="POST">
                <input type="hidden" name="action" value="save_single_grades">
                <input type="hidden" name="semester" value="<?php echo $semester; ?>">

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th width="15%" class="text-center">รหัสวิชา</th>
                                <th width="35%">ชื่อรายวิชา</th>
                                <th width="15%" class="text-center">ประเภท</th>
                                <th width="20%" class="text-center">คะแนนรวม (100)</th>
                                <th width="15%" class="text-center">เกรด</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // ดึงวิชาทั้งหมดมาโชว์ และ Left Join กับคะแนนของเด็กคนนี้ในเทอมนี้
                            $sql_subjects = "
                                SELECT s.id as subject_id, s.subject_code, s.subject_name, s.type, g.score, g.grade 
                                FROM subjects s
                                LEFT JOIN grades g ON s.id = g.subject_id 
                                    AND g.student_id = '$student_id' 
                                    AND g.semester = '$semester'
                                ORDER BY s.type ASC, s.subject_code ASC
                            ";
                            $res_subjects = $conn->query($sql_subjects);
                            
                            $current_type = '';
                            if($res_subjects && $res_subjects->num_rows > 0) {
                                while($row = $res_subjects->fetch_assoc()) {
                                    
                                    // แถบแยกหมวดหมู่วิชา
                                    if($current_type != $row['type']) {
                                        echo "<tr class='table-secondary'><td colspan='5' class='fw-bold text-dark py-2'><i class='fa-solid fa-layer-group me-2'></i> วิชา".$row['type']."</td></tr>";
                                        $current_type = $row['type'];
                                    }

                                    $score_val = ($row['score'] !== null) ? $row['score'] : '';
                                    $grade_val = ($row['grade'] !== null) ? $row['grade'] : '-';

                                    echo "<tr>";
                                    echo "<td class='text-center fw-bold text-primary'>".$row['subject_code']."</td>";
                                    echo "<td class='fw-medium'>".$row['subject_name']."</td>";
                                    echo "<td class='text-center'><span class='badge bg-light text-muted border'>".$row['type']."</span></td>";
                                    
                                    // ช่องกรอกคะแนน
                                    echo "<td class='text-center'>
                                            <input type='number' min='0' max='100' 
                                                   name='scores[".$row['subject_id']."]' 
                                                   class='form-control score-input mx-auto d-block' 
                                                   value='".$score_val."' 
                                                   onkeyup='calculateGrade(this, \"grade_".$row['subject_id']."\")'
                                                   onchange='calculateGrade(this, \"grade_".$row['subject_id']."\")'>
                                          </td>";
                                    
                                    // ช่องโชว์เกรด
                                    echo "<td class='text-center'>
                                            <span id='grade_".$row['subject_id']."' class='grade-badge bg-light border text-muted'>".$grade_val."</span>
                                          </td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5' class='text-center py-5 text-muted'>ยังไม่ได้สร้างรายวิชาในระบบ</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="card-footer bg-light p-3 text-end">
                    <button type="submit" class="btn btn-success btn-lg fw-bold shadow-sm px-5"><i class="fa-solid fa-floppy-disk me-2"></i> บันทึกผลการเรียนทั้งหมด</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ฟังก์ชันคำนวณเกรดแบบสมูท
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

    if(score > 100) { inputElement.value = 100; score = 100; inputElement.classList.add("border-danger"); setTimeout(() => inputElement.classList.remove("border-danger"), 500); }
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

// ระบบเลื่อนลูกศรลงกรอกเกรดรัวๆ (Excel-Like)
document.addEventListener("DOMContentLoaded", function() {
    const inputs = Array.from(document.querySelectorAll('.score-input'));

    inputs.forEach((input, index) => {
        input.dispatchEvent(new Event('change'));

        input.addEventListener('focus', function() {
            this.select(); // คลุมดำอัตโนมัติ
        });

        input.addEventListener('keydown', function(e) {
            if (e.key === 'ArrowDown' || e.key === 'Enter') {
                e.preventDefault();
                if (index < inputs.length - 1) inputs[index + 1].focus();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (index > 0) inputs[index - 1].focus();
            }
        });
    });
});
</script>
</body>
</html>