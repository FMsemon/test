<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'connect.php';

// 1. ตรวจสอบและสร้างตาราง student_documents อัตโนมัติ
$sql_create = "CREATE TABLE IF NOT EXISTS student_documents (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    student_id INT(11) NOT NULL,
    document_name VARCHAR(100) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($sql_create);

// ตรวจสอบว่ามีการส่ง id นักเรียนมาหรือไม่
if (!isset($_GET['id']) && !isset($_POST['student_id'])) {
    echo "<script>alert('ไม่พบข้อมูลนักเรียน'); window.location.href='index.php';</script>";
    exit();
}

$student_id = isset($_GET['id']) ? $_GET['id'] : $_POST['student_id'];

// ดึงข้อมูลนักเรียนมาแสดงที่หัวเว็บ
$res_student = $conn->query("SELECT * FROM students WHERE id = '$student_id'");
$student = $res_student->fetch_assoc();

// 2. จัดการเมื่อมีการอัปโหลดไฟล์
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'upload') {
    $document_name = $conn->real_escape_string($_POST['document_name']);
    
    // จัดการไฟล์อัปโหลด
    if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] == 0) {
        $allowed_ext = ['pdf', 'jpg', 'jpeg', 'png'];
        $file_name = $_FILES['document_file']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        if (in_array($file_ext, $allowed_ext)) {
            // ตั้งชื่อไฟล์ใหม่ด้วยเวลา เพื่อป้องกันไฟล์ชื่อซ้ำกัน
            $new_filename = "doc_" . $student_id . "_" . time() . "." . $file_ext;
            
            // สร้างโฟลเดอร์ถ้ายังไม่มี
            if (!file_exists('uploads/documents')) {
                mkdir('uploads/documents', 0777, true);
            }
            
            $target_dir = "uploads/documents/";
            $target_file = $target_dir . $new_filename;
            
            if (move_uploaded_file($_FILES["document_file"]["tmp_name"], $target_file)) {
                // บันทึกลงฐานข้อมูล
                $sql_insert = "INSERT INTO student_documents (student_id, document_name, file_path) 
                               VALUES ('$student_id', '$document_name', '$new_filename')";
                if($conn->query($sql_insert)){
                    echo "<script>alert('อัปโหลดเอกสารเรียบร้อยแล้ว!'); window.location.href='manage_documents.php?id=$student_id';</script>";
                    exit();
                }
            } else {
                echo "<script>alert('เกิดข้อผิดพลาดในการอัปโหลดไฟล์');</script>";
            }
        } else {
            echo "<script>alert('รองรับเฉพาะไฟล์ PDF, JPG, PNG เท่านั้นครับ');</script>";
        }
    }
}

// 3. จัดการเมื่อกดปุ่ม "ลบเอกสาร"
if (isset($_GET['delete_id'])) {
    $del_id = $_GET['delete_id'];
    
    // หาชื่อไฟล์เพื่อไปลบไฟล์จริงออกจากเซิร์ฟเวอร์
    $res_file = $conn->query("SELECT file_path FROM student_documents WHERE id = '$del_id'");
    if($res_file->num_rows > 0){
        $file_data = $res_file->fetch_assoc();
        $file_to_delete = "uploads/documents/" . $file_data['file_path'];
        if(file_exists($file_to_delete)){
            unlink($file_to_delete); // ลบไฟล์ออกจากโฟลเดอร์
        }
        // ลบข้อมูลในฐานข้อมูล
        $conn->query("DELETE FROM student_documents WHERE id = '$del_id'");
    }
    echo "<script>alert('ลบเอกสารแล้ว'); window.location.href='manage_documents.php?id=$student_id';</script>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แฟ้มเอกสารนักเรียน - ระบบบริหารจัดการโรงเรียน</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root { --primary-color: #4e73df; --dark-sidebar: #1a1c2e; }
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
        
        .doc-icon { font-size: 2.5rem; color: #e74a3b; }
        .pdf-icon { color: #e74a3b; }
        .img-icon { color: #1cc88a; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    
    <div class="topbar">
        <div class="d-flex align-items-center gap-3">
            <a href="index.php#student-section" class="btn btn-light border shadow-sm"><i class="fa-solid fa-arrow-left"></i> กลับ</a>
            <h4 class="m-0 fw-bold text-dark"><i class="fa-solid fa-folder-open text-info me-2"></i> แฟ้มเอกสารประจำตัวนักเรียน</h4>
        </div>
    </div>

    <div class="card card-custom border-top border-4 border-info shadow-sm mb-4">
        <div class="card-body d-flex align-items-center gap-4">
            <?php if(!empty($student['profile_pic'])): ?>
                <img src="uploads/<?php echo $student['profile_pic']; ?>" class="rounded-circle shadow-sm" width="80" height="80" style="object-fit: cover;">
            <?php else: ?>
                <div class="bg-light rounded-circle d-flex align-items-center justify-content-center text-muted" style="width: 80px; height: 80px; font-size: 2rem;">
                    <i class="fa-solid fa-user"></i>
                </div>
            <?php endif; ?>
            <div>
                <h4 class="fw-bold mb-1 text-dark"><?php echo $student['prefix'].$student['firstname']." ".$student['lastname']; ?></h4>
                <div class="text-muted">
                    รหัสนักเรียน: <span class="fw-bold text-primary me-3"><?php echo $student['student_code']; ?></span>
                    ชั้นเรียน: <span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-2 py-1"><?php echo $student['class_level']."/".$student['room']; ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-4 col-lg-5 mb-4">
            <div class="card card-custom shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="m-0 fw-bold text-dark"><i class="fa-solid fa-cloud-arrow-up text-primary me-2"></i>อัปโหลดเอกสารใหม่</h5>
                </div>
                <div class="card-body">
                    <form action="manage_documents.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="upload">
                        <input type="hidden" name="student_id" value="<?php echo $student_id; ?>">
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">ชื่อเอกสาร / ประเภท</label>
                            <input type="text" name="document_name" class="form-control" placeholder="เช่น ปพ.1, ปพ.7, สำเนาสูติบัตร" required>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label fw-bold small text-muted">แนบไฟล์ (PDF, JPG, PNG)</label>
                            <input type="file" name="document_file" class="form-control" accept=".pdf, .jpg, .jpeg, .png" required>
                            <small class="text-danger mt-1 d-block"><i class="fa-solid fa-circle-info"></i> ขนาดไฟล์ไม่ควรเกิน 5MB</small>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 fw-bold shadow-sm">
                            <i class="fa-solid fa-upload me-1"></i> อัปโหลดเข้าแฟ้ม
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-8 col-lg-7">
            <div class="card card-custom shadow-sm h-100">
                <div class="card-header bg-light">
                    <h5 class="m-0 fw-bold text-dark">รายการเอกสารในระบบ</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="text-center">
                                <tr>
                                    <th width="10%">ไฟล์</th>
                                    <th width="40%" class="text-start">ชื่อเอกสาร</th>
                                    <th width="20%">วันที่บันทึก</th>
                                    <th width="30%">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $sql_docs = "SELECT * FROM student_documents WHERE student_id = '$student_id' ORDER BY uploaded_at DESC";
                                $res_docs = $conn->query($sql_docs);

                                if ($res_docs && $res_docs->num_rows > 0) {
                                    while($doc = $res_docs->fetch_assoc()) {
                                        $ext = strtolower(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
                                        $icon = ($ext == 'pdf') ? '<i class="fa-solid fa-file-pdf pdf-icon fs-3"></i>' : '<i class="fa-solid fa-image img-icon fs-3"></i>';
                                        
                                        echo "<tr class='text-center'>";
                                        echo "<td>{$icon}</td>";
                                        echo "<td class='text-start fw-medium text-dark'>".$doc['document_name']."</td>";
                                        echo "<td class='text-muted small'>".date('d/m/Y', strtotime($doc['uploaded_at']))."</td>";
                                        echo "<td>
                                                <a href='uploads/documents/".$doc['file_path']."' target='_blank' class='btn btn-sm btn-outline-primary me-1'><i class='fa-solid fa-eye'></i> ดูไฟล์</a>
                                                <a href='manage_documents.php?id=$student_id&delete_id=".$doc['id']."' class='btn btn-sm btn-outline-danger' onclick=\"return confirm('ต้องการลบเอกสารนี้ใช่หรือไม่?');\"><i class='fa-solid fa-trash'></i> ลบ</a>
                                              </td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='4' class='text-center py-5 text-muted'><i class='fa-solid fa-folder-open fs-1 mb-3 opacity-25 d-block'></i>ยังไม่มีเอกสารในแฟ้มนี้</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>