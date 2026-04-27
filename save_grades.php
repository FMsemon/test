<?php
require_once 'connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $subject_id = $_POST['subject_id'];
    $year = $_POST['year'];
    $semester = $_POST['semester'];
    
    // ข้อมูลที่จะถูกส่งมาเป็น Array (ชุดข้อมูล) ตามจำนวนเด็กในห้อง
    $student_ids = $_POST['student_id'];
    $scores = $_POST['score'];
    $grades = $_POST['grade'];

    $success_count = 0;

    // ใช้การ Loop เพื่อบันทึกข้อมูลเด็กลงฐานข้อมูลทีละคน
    for ($i = 0; $i < count($student_ids); $i++) {
        
        $std_id = $student_ids[$i];
        $score = $scores[$i];
        $grade = $grades[$i];

        // ตรวจสอบว่าครูกรอกคะแนนมาหรือไม่ (ถ้าเว้นว่างไว้คือยังไม่ให้คะแนน)
        if ($score !== "" && $grade !== "") {
            
            // 1. เช็คก่อนว่า เด็กคนนี้เคยมีคะแนนวิชานี้ ในเทอมนี้หรือยัง?
            $check_sql = "SELECT id FROM grades WHERE student_id='$std_id' AND subject_id='$subject_id' AND academic_year='$year' AND semester='$semester'";
            $check_res = $conn->query($check_sql);

            if ($check_res->num_rows > 0) {
                // ถ้าเคยมีแล้ว ให้ UPDATE ทับของเดิม
                $sql = "UPDATE grades SET score='$score', grade='$grade' 
                        WHERE student_id='$std_id' AND subject_id='$subject_id' AND academic_year='$year' AND semester='$semester'";
            } else {
                // ถ้ายังไม่เคยมี ให้ INSERT ของใหม่ลงไป
                $sql = "INSERT INTO grades (student_id, subject_id, academic_year, semester, score, grade) 
                        VALUES ('$std_id', '$subject_id', '$year', '$semester', '$score', '$grade')";
            }

            if ($conn->query($sql) === TRUE) {
                $success_count++;
            }
        }
    }

    echo "<script>
            alert('บันทึกผลการเรียนสำเร็จจำนวน $success_count รายการ!');
            window.history.back(); // เด้งกลับไปหน้ากรอกคะแนนเหมือนเดิม เผื่อครูจะแก้
          </script>";
} else {
    header("Location: index.php");
}

$conn->close();
?>