<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); // ถ้าไม่มีบัตรผ่าน ให้เด้งกลับไปหน้า login
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>เพิ่มข้อมูลนักเรียนใหม่ (พร้อมรูปถ่าย)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f5f8fa; font-family: 'Prompt', sans-serif; }
        .card-custom { border-radius: 12px; box-shadow: 0 0 20px rgba(0,0,0,0.05); border: none; }
        
        /* สไตล์สำหรับโซนอัปโหลดรูปภาพ */
        .photo-upload-zone {
            border: 2px dashed #dbdfe9;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            background-color: #ffffff;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .photo-upload-zone:hover { border-color: #1b84ff; background-color: #f1faff; }
        .photo-upload-zone i { font-size: 3rem; color: #a1a5b7; }
        
        #photo_preview_container { display: none; margin-top: 15px; }
        #photo_preview { max-width: 150px; height: auto; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-9">
            <div class="card card-custom p-4 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="m-0 fw-bold text-primary"><i class="fa-solid fa-user-plus me-2"></i>เพิ่มข้อมูลนักเรียนใหม่</h4>
                    <a href="index.php" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> กลับหน้าแรก</a>
                </div>
                
                <hr class="mb-4">

                <form action="save_student.php" method="POST" enctype="multipart/form-data">
                    <div class="row">
                        
                        <div class="col-md-4 mb-4">
                            <label class="form-label fw-bold">รูปถ่ายนักเรียน (ชุดนักเรียน พื้นหลังสีฟ้า)*</label>
                            
                            <input type="file" name="profile_pic" id="profile_pic" class="d-none" accept="image/jpeg, image/png" required>
                            
                            <div class="photo-upload-zone" onclick="document.getElementById('profile_pic').click();">
                                <i class="fa-solid fa-cloud-arrow-up mb-2"></i>
                                <div class="fw-medium text-dark">คลิกเพื่ออัปโหลด</div>
                                <div class="text-muted fs-7">เฉพาะ .jpg, .png (ไม่เกิน 2MB)</div>
                            </div>
                            
                            <div id="photo_preview_container" class="text-center">
                                <img id="photo_preview" src="#" alt="ตัวอย่างรูปถ่าย">
                                <div class="mt-2">
                                    <button type="button" class="btn btn-sm btn-light-danger text-danger border-0" onclick="removePhoto()"><i class="fa-solid fa-trash"></i> ลบรูป</button>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-8">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">รหัสนักเรียน*</label>
                                    <input type="text" name="student_code" class="form-control" required placeholder="เช่น 10003">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">คำนำหน้า*</label>
                                    <select name="prefix" class="form-select" required>
                                        <option value="">เลือกคำนำหน้า...</option>
                                        <option value="เด็กชาย">เด็กชาย</option>
                                        <option value="เด็กหญิง">เด็กหญิง</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">ชื่อจริง*</label>
                                    <input type="text" name="firstname" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">นามสกุล*</label>
                                    <input type="text" name="lastname" class="form-control" required>
                                }
                            </div>

                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">ระดับชั้น*</label>
                                    <select name="class_level" class="form-select" required>
                                        <option value="">เลือกระดับชั้น...</option>
                                        <option value="ป.1">ป.1</option>
                                        <option value="ป.2">ป.2</option>
                                        <option value="ป.3">ป.3</option>
                                        <option value="ป.4">ป.4</option>
                                        <option value="ป.5">ป.5</option>
                                        <option value="ป.6">ป.6</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">ห้อง*</label>
                                    <select name="room" class="form-select" required>
                                        <option value="">เลือกห้อง...</option>
                                        <?php for($i=1; $i<=7; $i++) echo "<option value='$i'>$i</option>"; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="mb-4">
                    <div class="d-flex justify-content-end gap-2">
                        <a href="index.php" class="btn btn-light btn-custom text-dark"><i class="fa-solid fa-xmark"></i> ยกเลิก</a>
                        <button type="submit" class="btn btn-primary btn-custom fw-bold"><i class="fa-solid fa-save"></i> บันทึกข้อมูลและรูปถ่าย</button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<script>
    const photoInput = document.getElementById('profile_pic');
    const photoPreviewContainer = document.getElementById('photo_preview_container');
    const photoPreview = document.getElementById('photo_preview');
    const uploadZone = document.querySelector('.photo-upload-zone');

    photoInput.onchange = function(evt) {
        const [file] = photoInput.files;
        if (file) {
            // ตรวจสอบขนาดไฟล์ (ไม่เกิน 2MB)
            if (file.size > 2 * 1024 * 1024) {
                alert('ไฟล์ภาพใหญ่เกินไปครับ (จำกัดไม่เกิน 2MB)');
                removePhoto();
                return;
            }
            // ตรวจสอบประเภทไฟล์
            if (file.type !== 'image/jpeg' && file.type !== 'image/png') {
                alert('อนุญาตเฉพาะไฟล์ .jpg และ .png เท่านั้นครับ');
                removePhoto();
                return;
            }

            photoPreview.src = URL.createObjectURL(file);
            photoPreviewContainer.style.display = 'block';
            uploadZone.style.display = 'none';
        }
    }

    function removePhoto() {
        photoInput.value = ""; // ล้างค่าใน input
        photoPreview.src = "#";
        photoPreviewContainer.style.display = 'none';
        uploadZone.style.display = 'block';
    }
</script>
</body>
</html>