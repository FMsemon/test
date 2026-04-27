<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'connect.php';

// ส่วนการดึงข้อมูลเพื่อเตรียมแก้ไข (Edit)
$edit_data = ['id' => '', 'subject_code' => '', 'subject_name' => '', 'credit' => '', 'type' => 'พื้นฐาน'];
if (isset($_GET['edit_id'])) {
    $edit_id = $_GET['edit_id'];
    $res_edit = $conn->query("SELECT * FROM subjects WHERE id = '$edit_id'");
    if ($res_edit->num_rows > 0) {
        $edit_data = $res_edit->fetch_assoc();
    }
}

// ส่วนการบันทึกข้อมูล (เพิ่มใหม่ หรือ อัปเดต)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $subject_code = $conn->real_escape_string($_POST['subject_code']);
    $subject_name = $conn->real_escape_string($_POST['subject_name']);
    $credit = $conn->real_escape_string($_POST['credit']);
    $type = $conn->real_escape_string($_POST['type']);
    $id = $_POST['id'];

    if (!empty($id)) {
        // กรณี อัปเดต
        $sql = "UPDATE subjects SET subject_code='$subject_code', subject_name='$subject_name', credit='$credit', type='$type' WHERE id='$id'";
        $msg = "อัปเดตข้อมูลวิชาเรียบร้อย!";
    } else {
        // กรณี เพิ่มใหม่
        $sql = "INSERT INTO subjects (subject_code, subject_name, credit, type) VALUES ('$subject_code', '$subject_name', '$credit', '$type')";
        $msg = "เพิ่มรายวิชาใหม่เรียบร้อย!";
    }

    if ($conn->query($sql)) {
        echo "<script>alert('$msg'); window.location.href='manage_subjects.php';</script>";
        exit();
    } else {
        echo "<script>alert('เกิดข้อผิดพลาด: รหัสวิชาอาจซ้ำ กรุณาตรวจสอบข้อมูลอีกครั้ง');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการรายวิชา - ระบบบริหารจัดการโรงเรียน</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* CSS มาตรฐานของระบบ */
        :root {
            --primary-color: #4e73df;
            --dark-sidebar: #1a1c2e;
        }
        body { background-color: #f8f9fc; font-family: 'Prompt', sans-serif; color: #5a5c69; overflow-x: hidden; }
        
        /* Sidebar CSS (สำหรับการโหลดผ่าน include) */
        .sidebar { height: 100vh; background: var(--dark-sidebar); padding-top: 20px; position: fixed; width: 250px; z-index: 1000; box-shadow: 4px 0 15px rgba(0,0,0,0.1); }
        .sidebar-brand { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 20px; }
        .school-logo { width: 80px; height: 80px; object-fit: contain; background: white; border-radius: 50%; padding: 5px; margin-bottom: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.3); }
        .sidebar a { color: rgba(255,255,255,0.7); text-decoration: none; padding: 12px 25px; display: flex; align-items: center; transition: 0.3s; font-weight: 300; border-left: 4px solid transparent; }
        .sidebar a i { width: 25px; font-size: 1.1rem; margin-right: 15px; }
        .sidebar a:hover, .sidebar a.active { color: white; background: rgba(255,255,255,0.05); border-left: 4px solid var(--primary-color); }
        
        /* Main Content CSS */
        .main-content { padding: 30px; margin-left: 250px; }
        .topbar { background: white; padding: 15px 30px; margin-bottom: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); display: flex; justify-content: space-between; align-items: center; }
        .card-custom { border-radius: 15px; border: none; box-shadow: 0 4px 20px rgba(0,0,0,0.05); background: white; margin-bottom: 25px; }
        .card-header { border-bottom: 1px solid #f1f1f1; background: white; border-radius: 15px 15px 0 0 !important; padding: 15px 20px; }
        .table thead th { background: #f8f9fc; border-bottom: 2px solid #e3e6f0; font-weight: 600; font-size: 0.85rem; color: #4e73df; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    
    <div class="topbar">
        <h4 class="m-0 fw-bold text-dark"><i class="fa-solid fa-book-open text-primary me-2"></i> จัดการรายวิชาและหลักสูตร</h4>
        <div class="d-flex align-items-center gap-3">
            <div class="text-end d-none d-md-block">
                <div class="fw-bold text-dark" style="font-size: 0.9rem;"><?php echo isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'ผู้ดูแลระบบ'; ?></div>
                <small class="text-muted">Administrator</small>
            </div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode(isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Admin'); ?>&background=4e73df&color=fff" class="rounded-circle shadow-sm" width="40">
        </div>
    </div>

    <div class="row">
        <div class="col-xl-4 col-lg-5 mb-4">
            <div class="card card-custom border-top border-4 <?php echo !empty($edit_data['id']) ? 'border-warning' : 'border-primary'; ?> shadow-sm">
                <div class="card-header">
                    <h5 class="m-0 fw-bold text-dark">
                        <?php echo !empty($edit_data['id']) ? '<i class="fa-solid fa-pen-to-square text-warning me-2"></i>แก้ไขข้อมูลวิชา' : '<i class="fa-solid fa-plus-circle text-primary me-2"></i>เพิ่มวิชาใหม่'; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <form action="manage_subjects.php" method="POST">
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
                        
                        <div class="mb-3">
                            <label class="small fw-bold text-muted mb-1">รหัสวิชา</label>
                            <input type="text" name="subject_code" class="form-control" placeholder="เช่น ท11101" value="<?php echo $edit_data['subject_code']; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="small fw-bold text-muted mb-1">ชื่อรายวิชา</label>
                            <input type="text" name="subject_name" class="form-control" placeholder="เช่น ภาษาไทย" value="<?php echo $edit_data['subject_name']; ?>" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="small fw-bold text-muted mb-1">หน่วยกิต</label>
                                <input type="number" step="0.5" name="credit" class="form-control" placeholder="เช่น 1.0" value="<?php echo $edit_data['credit']; ?>" required>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label class="small fw-bold text-muted mb-1">ประเภทวิชา</label>
                                <select name="type" class="form-select">
                                    <option value="พื้นฐาน" <?php if($edit_data['type'] == 'พื้นฐาน') echo 'selected'; ?>>พื้นฐาน</option>
                                    <option value="เพิ่มเติม" <?php if($edit_data['type'] == 'เพิ่มเติม') echo 'selected'; ?>>เพิ่มเติม</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn <?php echo !empty($edit_data['id']) ? 'btn-warning text-dark' : 'btn-primary'; ?> w-100 fw-bold shadow-sm">
                                <i class="fa-solid fa-save me-1"></i> บันทึกข้อมูล
                            </button>
                            <?php if(!empty($edit_data['id'])): ?>
                                <a href="manage_subjects.php" class="btn btn-light border w-50">ยกเลิก</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-8 col-lg-7">
            <div class="card card-custom shadow-sm">
                <div class="card-header">
                    <h5 class="m-0 fw-bold text-dark">รายวิชาในหลักสูตรทั้งหมด</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="text-center">
                                <tr>
                                    <th width="20%">รหัสวิชา</th>
                                    <th width="35%" class="text-start">ชื่อวิชา</th>
                                    <th width="15%">หน่วยกิต</th>
                                    <th width="15%">ประเภท</th>
                                    <th width="15%">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $res_list = $conn->query("SELECT * FROM subjects ORDER BY subject_code ASC");
                                if ($res_list && $res_list->num_rows > 0) {
                                    while($row = $res_list->fetch_assoc()):
                                ?>
                                <tr>
                                    <td class="text-center fw-bold text-primary"><?php echo $row['subject_code']; ?></td>
                                    <td class="fw-medium text-dark"><?php echo $row['subject_name']; ?></td>
                                    <td class="text-center"><?php echo number_format($row['credit'], 1); ?></td>
                                    <td class="text-center">
                                        <span class="badge <?php echo ($row['type'] == 'พื้นฐาน') ? 'bg-success bg-opacity-10 text-success border border-success' : 'bg-info bg-opacity-10 text-info border border-info'; ?>">
                                            <?php echo $row['type']; ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <a href="manage_subjects.php?edit_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-warning text-dark"><i class="fa-solid fa-pen-to-square"></i> แก้ไข</a>
                                    </td>
                                </tr>
                                <?php 
                                    endwhile; 
                                } else {
                                    echo "<tr><td colspan='5' class='text-center py-5 text-muted'><i class='fa-solid fa-book-open fs-2 mb-3 opacity-50'></i><br>ยังไม่มีข้อมูลรายวิชา</td></tr>";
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