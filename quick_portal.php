<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'connect.php';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quick Portal | ระบบอัปโหลดเอกสารด่วน</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root { --primary-color: #4e73df; --dark-sidebar: #1a1c2e; }
        body { background-color: #f8f9fc; font-family: 'Prompt', sans-serif; }
        .sidebar { height: 100vh; background: var(--dark-sidebar); padding-top: 20px; position: fixed; width: 250px; z-index: 1000; }
        .main-content { padding: 30px; margin-left: 250px; }
        .card-custom { border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        
        /* สไตล์ช่องค้นหาขนาดใหญ่ */
        .search-box {
            font-size: 1.5rem;
            padding: 15px 25px;
            border-radius: 50px;
            border: 2px solid #e3e6f0;
            transition: 0.3s;
            text-align: center;
        }
        .search-box:focus { border-color: #4e73df; box-shadow: 0 0 15px rgba(78, 115, 223, 0.2); outline: none; }
        
        /* แอนิเมชันตอนผลลัพธ์เด้งขึ้นมา */
        #result-area { display: none; animation: slideUp 0.4s ease-out; }
        @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="container py-4">
        <div class="text-center mb-5">
            <h2 class="fw-bold text-dark"><i class="fa-solid fa-bolt text-warning me-2"></i> ระบบค้นหาและอัปโหลดด่วน</h2>
            <p class="text-muted">พิมพ์รหัสนักเรียนเพื่อเริ่มต้นจัดการเอกสาร ปพ.</p>
        </div>

        <div class="row justify-content-center mb-5">
            <div class="col-md-6">
                <input type="text" id="student_id_search" class="form-control search-box shadow-sm" placeholder="ระบุรหัสนักเรียน (เช่น 69001)..." autocomplete="off">
                <div id="search-status" class="text-center mt-3 small text-muted"></div>
            </div>
        </div>

        <div id="result-area" class="row justify-content-center">
            <div class="col-md-8">
                <div class="card card-custom">
                    <div class="card-body p-5">
                        <div class="row align-items-center">
                            <div class="col-md-4 text-center border-end">
                                <img id="res_pic" src="" class="rounded-circle shadow mb-3" width="120" height="120" style="object-fit: cover;">
                                <h4 id="res_name" class="fw-bold text-dark mb-1"></h4>
                                <div id="res_class" class="badge bg-primary px-3 py-2"></div>
                            </div>
                            
                            <div class="col-md-8 ps-md-5 mt-4 mt-md-0">
                                <h5 class="fw-bold mb-3">อัปโหลดเอกสาร ปพ. / อื่นๆ</h5>
                                <form id="uploadForm" action="manage_documents.php" method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="action" value="upload">
                                    <input type="hidden" id="res_student_id" name="student_id" value="">
                                    
                                    <div class="mb-3">
                                        <label class="small fw-bold">เลือกชื่อเอกสาร</label>
                                        <select name="document_name" class="form-select" required>
                                            <option value="ปพ.1 (ระเบียนแสดงผลการเรียน)">ปพ.1 (ระเบียนแสดงผลการเรียน)</option>
                                            <option value="ปพ.7 (ใบรับรองผลการเรียน)">ปพ.7 (ใบรับรองผลการเรียน)</option>
                                            <option value="สำเนาทะเบียนบ้าน">สำเนาทะเบียนบ้าน</option>
                                            <option value="อื่นๆ">อื่นๆ</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="small fw-bold">แนบไฟล์ (PDF, JPG)</label>
                                        <input type="file" name="document_file" class="form-control" accept=".pdf, .jpg, .jpeg, .png" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100 fw-bold py-2"><i class="fa-solid fa-cloud-arrow-up me-2"></i> บันทึกลงแฟ้มดิจิทัล</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script>
$(document).ready(function() {
    // เมื่อมีการพิมพ์ในช่องค้นหา
    $('#student_id_search').on('keyup', function() {
        let studentCode = $(this).val();
        
        if (studentCode.length >= 3) {
            $('#search-status').html('<i class="fa-solid fa-spinner fa-spin"></i> กำลังค้นหา...');
            
            // ส่งข้อมูลไปถาม PHP แบบ AJAX (ไม่ต้องรีเฟรชหน้า)
            $.ajax({
                url: 'fetch_student_api.php',
                method: 'POST',
                data: { student_code: studentCode },
                dataType: 'json',
                success: function(data) {
                    if (data.status === 'success') {
                        $('#res_name').text(data.prefix + data.firstname + ' ' + data.lastname);
                        $('#res_class').text('ชั้น ' + data.class_level + '/' + data.room);
                        $('#res_student_id').val(data.id);
                        
                        // ถ้านักเรียนมีรูป
                        let picUrl = data.profile_pic ? 'uploads/' + data.profile_pic : 'https://ui-avatars.com/api/?name=' + data.firstname + '&background=random&color=fff&size=128';
                        $('#res_pic').attr('src', picUrl);
                        
                        $('#result-area').fadeIn();
                        $('#search-status').html('<span class="text-success"><i class="fa-solid fa-check-circle"></i> พบข้อมูลนักเรียนเรียบร้อย</span>');
                    } else {
                        $('#result-area').fadeOut();
                        $('#search-status').html('<span class="text-danger">ไม่พบรหัสนักเรียนนี้ในฐานข้อมูล</span>');
                    }
                }
            });
        } else {
            $('#result-area').fadeOut();
            $('#search-status').text('');
        }
    });
});
</script>
</body>
</html>