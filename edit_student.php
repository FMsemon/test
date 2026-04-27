<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); // ถ้าไม่มีบัตรผ่าน ให้เด้งกลับไปหน้า login
    exit();
}
?>
<?php
require_once 'connect.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $sql = "SELECT * FROM students WHERE id = '$id'";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
} else {
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>แก้ไขข้อมูลนักเรียน</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f5f8fa; font-family: 'Prompt', sans-serif; }
        .card-custom { border-radius: 12px; box-shadow: 0 0 20px rgba(0,0,0,0.05); border: none; border-top: 5px solid #ffc107; }
        
        .photo-upload-zone { border: 2px dashed #dbdfe9; border-radius: 10px; padding: 20px; text-align: center; background-color: #ffffff; transition: all 0.3s ease; cursor: pointer; }
        .photo-upload-zone:hover { border-color: #ffc107; background-color: #fffdf5; }
        .photo-upload-zone i { font-size: 2.5rem; color: #a1a5b7; }
        
        .current-photo { max-width: 150px; height: auto; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-bottom: 10px; }
    </style>
</head>
<body>
<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-9">
            <div class="card card-custom p-4 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="m-0 fw-bold text-dark"><i class="fa-solid fa-user-pen text-warning me-2"></i>แก้ไขข้อมูลนักเรียน</h4>
                    <a href="index.php" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> กลับหน้าแรก</a>
                </div>
                
                <hr class="mb-4">

                <form action="update_student.php" method="POST" enctype="multipart/form-data">
                    
                    <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                    <input type="hidden" name="old_profile_pic" value="<?php echo $row['profile_pic']; ?>">

                    <div class="row">
                        <div class="col-md-4 mb-4 text-center">
                            <label class="form-label fw-bold d-block text-start">รูปถ่ายปัจจุบัน</label>
                            
                            <div id="old_photo_container">
                                <?php if(!empty($row['profile_pic']) && file_exists("uploads/" . $row['profile_pic'])): ?>
                                    <img src="uploads/<?php echo $row['profile_pic']; ?>" class="current-photo" alt="รูปปัจจุบัน">
                                <?php else: ?>
                                    <div class="bg-light rounded p-4 mb-2 text-muted border">
                                        <i class="fa-solid fa-user-slash fs-1 mb-2 d-block"></i> ไม่มีรูปถ่าย
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div id="new_photo_container" style="display: none;">
                                <span class="badge bg-warning text-dark mb-2">รูปใหม่ที่จะอัปเดต</span>
                                <br>
                                <img id="photo_preview" src="#" class="current-photo" alt="ตัวอย่างรูปใหม่">
                            </div>

                            <input type="file" name="profile_pic" id="profile_pic" class="d-none" accept="image/jpeg, image/png">
                            <div class="photo-upload-zone mt-2" onclick="document.getElementById('profile_pic').click();">
                                <i class="fa-solid fa-camera mb-2 text-warning"></i>
                                <div class="fw-medium text-dark" style="font-size: 0.9rem;">คลิกเพื่อเปลี่ยนรูปใหม่</div>
                                <div class="text-muted" style="font-size: 0.75rem;">(ปล่อยว่างไว้ถ้าใช้รูปเดิม)</div>
                            </div>
                        </div>

                        <div class="col-md-8">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">รหัสนักเรียน*</label>
                                    <input type="text" name="student_code" class="form-control" value="<?php echo $row['student_code']; ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">คำนำหน้า*</label>
                                    <select name="prefix" class="form-select" required>
                                        <option value="เด็กชาย" <?php if($row['prefix']=="เด็กชาย") echo "selected"; ?>>เด็กชาย</option>
                                        <option value="เด็กหญิง" <?php if($row['prefix']=="เด็กหญิง") echo "selected"; ?>>เด็กหญิง</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">ชื่อจริง*</label>
                                    <input type="text" name="firstname" class="form-control" value="<?php echo $row['firstname']; ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">นามสกุล*</label>
                                    <input type="text" name="lastname" class="form-control" value="<?php echo $row['lastname']; ?>" required>
                                </div>
                            </div>

                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">ระดับชั้น*</label>
                                    <select name="class_level" class="form-select" required>
                                        <?php
                                        $classes = array("ป.1", "ป.2", "ป.3", "ป.4", "ป.5", "ป.6");
                                        foreach($classes as $c) {
                                            $selected = ($row['class_level'] == $c) ? "selected" : "";
                                            echo "<option value='$c' $selected>$c</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">ห้อง*</label>
                                    <select name="room" class="form-select" required>
                                        <?php
                                        for($i=1; $i<=7; $i++) {
                                            $selected = ($row['room'] == $i) ? "selected" : "";
                                            echo "<option value='$i' $selected>$i</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="mb-4">
                    <div class="d-flex justify-content-end gap-2">
                        <a href="index.php" class="btn btn-light btn-custom text-dark"><i class="fa-solid fa-xmark"></i> ยกเลิก</a>
                        <button type="submit" class="btn btn-warning btn-custom text-dark fw-bold"><i class="fa-solid fa-save"></i> บันทึกการเปลี่ยนแปลง</button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<script>
    // สคริปต์สำหรับแสดงตัวอย่างรูปใหม่ทันทีที่เลือก
    const photoInput = document.getElementById('profile_pic');
    const oldPhotoContainer = document.getElementById('old_photo_container');
    const newPhotoContainer = document.getElementById('new_photo_container');
    const photoPreview = document.getElementById('photo_preview');

    photoInput.onchange = function(evt) {
        const [file] = photoInput.files;
        if (file) {
            if (file.size > 2 * 1024 * 1024) { alert('ไฟล์ภาพใหญ่เกินไปครับ (จำกัด 2MB)'); photoInput.value = ""; return; }
            if (file.type !== 'image/jpeg' && file.type !== 'image/png') { alert('อนุญาตเฉพาะ .jpg และ .png'); photoInput.value = ""; return; }

            // ซ่อนรูปเก่า โชว์รูปใหม่
            oldPhotoContainer.style.display = 'none';
            photoPreview.src = URL.createObjectURL(file);
            newPhotoContainer.style.display = 'block';
        }
    }
</script>
</body>
</html>