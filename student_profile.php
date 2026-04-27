<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'connect.php';

$show_search = true; // ตัวแปรคุมโหมด: เริ่มต้นให้โชว์หน้าค้นหา
$student = null;
$id = null;
$current_gpa = "0.00";
$error_msg = "";

// 1. ตรวจสอบว่ามีการ "ค้นหาด้วยรหัสนักเรียน" หรือไม่
if (isset($_GET['search_code']) && !empty($_GET['search_code'])) {
    $search_code = $conn->real_escape_string($_GET['search_code']);
    
    // ค้นหา ID จากรหัสนักเรียน
    $check_sql = "SELECT id FROM students WHERE student_code = '$search_code' LIMIT 1";
    $check_res = $conn->query($check_sql);
    
    if ($check_res && $check_res->num_rows > 0) {
        $found = $check_res->fetch_assoc();
        // ถ้าเจอ ให้รีไดเรกต์ไปหา ID นั้นทันที
        header("Location: student_profile.php?id=" . $found['id']);
        exit();
    } else {
        $error_msg = "ไม่พบรหัสนักเรียน <b>'$search_code'</b> ในระบบ กรุณาตรวจสอบอีกครั้ง";
    }
}

// 2. ตรวจสอบว่ามีการส่ง ID มาตรงๆ หรือไม่ (โหมดโปรไฟล์)
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $id = $conn->real_escape_string($_GET['id']);
    $res = $conn->query("SELECT * FROM students WHERE id = '$id'");
    
    if ($res && $res->num_rows > 0) {
        $student = $res->fetch_assoc();
        $show_search = false; // เจอข้อมูลแล้ว ปิดโหมดค้นหา โชว์โปรไฟล์แทน
        
        // คำนวณ GPA
        $res_gpa = $conn->query("SELECT AVG(CAST(grade AS DECIMAL(3,2))) as gpa FROM grades WHERE student_id = '$id' AND grade != '-'");
        if($res_gpa) {
            $gpa_data = $res_gpa->fetch_assoc();
            $current_gpa = $gpa_data['gpa'] ? number_format($gpa_data['gpa'], 2) : "0.00";
        }
    } else {
        $error_msg = "ไม่พบข้อมูลนักเรียน รหัสอ้างอิง: $id";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>โปรไฟล์นักเรียน | <?php echo $show_search ? "ค้นหาข้อมูล" : $student['firstname']; ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root { --primary-color: #4e73df; --dark-sidebar: #1a1c2e; }
        body { background-color: #f8f9fc; font-family: 'Prompt', sans-serif; color: #5a5c69; }
        .sidebar { height: 100vh; background: var(--dark-sidebar); padding-top: 20px; position: fixed; width: 250px; z-index: 1000; box-shadow: 4px 0 15px rgba(0,0,0,0.1); }
        .sidebar-brand { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 20px; }
        .school-logo { width: 80px; height: 80px; object-fit: contain; background: white; border-radius: 50%; padding: 5px; margin-bottom: 10px; }
        .sidebar a { color: rgba(255,255,255,0.7); text-decoration: none; padding: 12px 25px; display: flex; align-items: center; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { color: white; background: rgba(255,255,255,0.05); border-left: 4px solid var(--primary-color); }
        .main-content { padding: 30px; margin-left: 250px; }
        .card-custom { border-radius: 15px; border: none; box-shadow: 0 4px 20px rgba(0,0,0,0.05); background: white; }
        .profile-header { background: linear-gradient(135deg, #4e73df 0%, #224abe 100%); color: white; border-radius: 15px; padding: 30px; margin-bottom: 25px; }
        .nav-tabs-custom .nav-link { border: none; color: #858796; font-weight: 500; padding: 12px 20px; }
        .nav-tabs-custom .nav-link.active { color: #4e73df; border-bottom: 3px solid #4e73df; background: none; }
        
        /* สไตล์สำหรับช่องค้นหาโดยเฉพาะ */
        .search-box-large { font-size: 1.5rem; padding: 15px 25px; text-align: center; border-radius: 50px; border: 2px solid #e3e6f0; transition: 0.3s; }
        .search-box-large:focus { border-color: #4e73df; box-shadow: 0 0 15px rgba(78, 115, 223, 0.2); outline: none; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">

    <?php if (!empty($error_msg)): ?>
        <div class="alert alert-danger shadow-sm border-0 border-start border-4 border-danger">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> <?php echo $error_msg; ?>
        </div>
    <?php endif; ?>

    <?php if ($show_search): ?>
        <div class="container py-5 mt-5">
            <div class="row justify-content-center">
                <div class="col-md-7 text-center">
                    <div class="mb-4">
                        <i class="fa-solid fa-id-badge text-primary opacity-50 mb-3" style="font-size: 5rem;"></i>
                        <h2 class="fw-bold text-dark">ค้นหาประวัติและแฟ้มเอกสารนักเรียน</h2>
                        <p class="text-muted">กรอกรหัสนักเรียนเพื่อเข้าสู่หน้าจัดการข้อมูล หรืออัปโหลดใบ ปพ.</p>
                    </div>
                    
                    <div class="card card-custom shadow p-4 border-top border-4 border-primary">
                        <form action="student_profile.php" method="GET">
                            <div class="mb-4 mt-2">
                                <input type="text" name="search_code" class="form-control search-box-large bg-light" placeholder="ระบุรหัสนักเรียน (เช่น 69001)..." required autofocus autocomplete="off">
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold shadow-sm rounded-pill"><i class="fa-solid fa-magnifying-glass me-2"></i> ค้นหาข้อมูล</button>
                        </form>
                    </div>
                    
                    <div class="mt-4">
                        <a href="index.php#student-section" class="text-decoration-none text-muted"><i class="fa-solid fa-arrow-left me-1"></i> กลับไปดูรายชื่อทั้งหมดที่หน้าตาราง</a>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="student_profile.php" class="btn btn-light border shadow-sm"><i class="fa-solid fa-magnifying-glass me-2"></i> ค้นหาคนอื่น</a>
            <h4 class="m-0 fw-bold text-dark">แฟ้มประวัตินักเรียน</h4>
        </div>

        <div class="profile-header shadow-sm">
            <div class="row align-items-center">
                <div class="col-md-auto text-center">
                    <?php if(!empty($student['profile_pic'])): ?>
                        <img src="uploads/<?php echo $student['profile_pic']; ?>" class="rounded-circle border border-4 border-white shadow" width="120" height="120" style="object-fit: cover;">
                    <?php else: ?>
                        <div class="bg-white rounded-circle d-flex align-items-center justify-content-center text-primary shadow mx-auto" style="width: 120px; height: 120px; font-size: 3rem;">
                            <i class="fa-solid fa-user"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md text-center text-md-start mt-3 mt-md-0">
                    <h2 class="fw-bold mb-1"><?php echo $student['prefix'].$student['firstname']." ".$student['lastname']; ?></h2>
                    <p class="mb-0 opacity-75 fs-5">รหัส: <b><?php echo $student['student_code']; ?></b> | ชั้น ป.<?php echo $student['class_level']."/".$student['room']; ?></p>
                    <div class="mt-3">
                        <span class="badge bg-white text-primary px-3 py-2 fw-bold fs-6"><i class="fa-solid fa-star me-1 text-warning"></i>เกรดเฉลี่ย: <?php echo $current_gpa; ?></span>
                        <a href="print_transcript.php?id=<?php echo $id; ?>" target="_blank" class="btn btn-light ms-2 fw-bold"><i class="fa-solid fa-print text-danger me-1"></i>พิมพ์ ปพ.1</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-custom shadow-sm">
            <div class="card-body p-0">
                <ul class="nav nav-tabs nav-tabs-custom" id="studentTab" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link" id="info-tab" data-bs-toggle="tab" data-bs-target="#info-content" type="button"><i class="fa-solid fa-id-card me-2"></i>แก้ไขประวัติส่วนตัว</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link active" id="doc-tab" data-bs-toggle="tab" data-bs-target="#doc-content" type="button"><i class="fa-solid fa-folder-open me-2"></i>อัปโหลดเอกสาร ปพ.</button>
                    </li>
                </ul>

                <div class="tab-content p-4" id="studentTabContent">
                    
                    <div class="tab-pane fade show active" id="doc-content">
                        <div class="row">
                            <div class="col-md-4 mb-4">
                                <div class="bg-light p-4 rounded-4 border">
                                    <h6 class="fw-bold mb-3 text-dark"><i class="fa-solid fa-cloud-arrow-up me-2 text-primary"></i>เพิ่มเอกสารใหม่เข้าแฟ้ม</h6>
                                    <form action="manage_documents.php" method="POST" enctype="multipart/form-data">
                                        <input type="hidden" name="action" value="upload">
                                        <input type="hidden" name="student_id" value="<?php echo $id; ?>">
                                        
                                        <div class="mb-3">
                                            <label class="small fw-bold text-muted">ชื่อเอกสาร</label>
                                            <select name="document_name" class="form-select" required>
                                                <option value="ปพ.1 (ระเบียนแสดงผลการเรียน)">ปพ.1 (ระเบียนแสดงผลการเรียน)</option>
                                                <option value="ปพ.7 (ใบรับรองผลการเรียน)">ปพ.7 (ใบรับรองผลการเรียน)</option>
                                                <option value="สำเนาสูติบัตร">สำเนาสูติบัตร</option>
                                                <option value="สำเนาทะเบียนบ้าน">สำเนาทะเบียนบ้าน</option>
                                                <option value="อื่นๆ">อื่นๆ</option>
                                            </select>
                                        </div>
                                        <div class="mb-4">
                                            <label class="small fw-bold text-muted">เลือกไฟล์ (PDF หรือรูปภาพ)</label>
                                            <input type="file" name="document_file" class="form-control" accept=".pdf, .jpg, .jpeg, .png" required>
                                        </div>
                                        <button type="submit" class="btn btn-primary w-100 fw-bold shadow-sm py-2">อัปโหลดบันทึกลงแฟ้ม</button>
                                    </form>
                                </div>
                            </div>
                            
                            <div class="col-md-8">
                                <h6 class="fw-bold mb-3"><i class="fa-solid fa-box-archive me-2 text-warning"></i>รายการเอกสารที่เก็บไว้</h6>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle border">
                                        <thead class="table-light">
                                            <tr>
                                                <th>ชื่อเอกสาร</th>
                                                <th class="text-center">วันที่อัปโหลด</th>
                                                <th class="text-end">จัดการ</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $res_docs = $conn->query("SELECT * FROM student_documents WHERE student_id = '$id' ORDER BY uploaded_at DESC");
                                            if($res_docs->num_rows > 0):
                                                while($doc = $res_docs->fetch_assoc()):
                                            ?>
                                            <tr>
                                                <td class="fw-bold text-dark"><i class="fa-solid fa-file-pdf text-danger me-2"></i><?php echo $doc['document_name']; ?></td>
                                                <td class="text-center small text-muted"><?php echo date('d/m/Y', strtotime($doc['uploaded_at'])); ?></td>
                                                <td class="text-end">
                                                    <a href="uploads/documents/<?php echo $doc['file_path']; ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-eye"></i> เปิดดู</a>
                                                    <a href="manage_documents.php?id=<?php echo $id; ?>&delete_id=<?php echo $doc['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('ยืนยันการลบไฟล์เอกสารนี้?')"><i class="fa-solid fa-trash"></i></a>
                                                </td>
                                            </tr>
                                            <?php endwhile; else: ?>
                                            <tr><td colspan="3" class="text-center py-5 text-muted"><i class="fa-solid fa-folder-open fs-2 mb-2 opacity-25"></i><br>แฟ้มว่างเปล่า ยังไม่มีเอกสาร</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="info-content">
                        <form action="process_update_student.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="id" value="<?php echo $id; ?>">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="small fw-bold text-muted">รหัสนักเรียน</label>
                                    <input type="text" name="student_code" class="form-control" value="<?php echo $student['student_code']; ?>" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="small fw-bold text-muted">คำนำหน้า</label>
                                    <select name="prefix" class="form-select" required>
                                        <option value="เด็กชาย" <?php if($student['prefix'] == 'เด็กชาย') echo 'selected'; ?>>เด็กชาย</option>
                                        <option value="เด็กหญิง" <?php if($student['prefix'] == 'เด็กหญิง') echo 'selected'; ?>>เด็กหญิง</option>
                                    </select>
                                </div>
                                <div class="col-md-6"></div>
                                
                                <div class="col-md-6">
                                    <label class="small fw-bold text-muted">ชื่อจริง</label>
                                    <input type="text" name="firstname" class="form-control" value="<?php echo $student['firstname']; ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="small fw-bold text-muted">นามสกุล</label>
                                    <input type="text" name="lastname" class="form-control" value="<?php echo $student['lastname']; ?>" required>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="small fw-bold text-muted">รูปถ่ายนักเรียน (เปลี่ยนใหม่)</label>
                                    <input type="file" name="profile_pic" class="form-control" accept="image/*">
                                </div>
                                
                                <div class="col-md-12 text-end mt-4">
                                    <hr>
                                    <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm">บันทึกการแก้ไขประวัติ</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>