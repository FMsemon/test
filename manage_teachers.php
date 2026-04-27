<?php
session_start();

// 1. เช็คว่าล็อกอินหรือยัง
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// 2. ล็อคประตู: เช็คสิทธิ์ว่าเป็น Admin หรือไม่
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo "<script>
            alert('ปฏิเสธการเข้าถึง! เมนูนี้เฉพาะผู้ดูแลระบบ (Admin) เท่านั้น'); 
            window.location.href='index.php';
          </script>";
    exit();
}

require_once 'connect.php';

// --- เตรียมข้อมูลสำหรับโหมดแก้ไข (Edit Mode) ---
$edit_mode = false;
$edit_data = ['id' => '', 'name' => '', 'username' => '', 'role' => 'teacher'];

if (isset($_GET['edit_id'])) {
    $edit_id = $conn->real_escape_string($_GET['edit_id']);
    $res_edit = $conn->query("SELECT * FROM users WHERE id = '$edit_id'");
    if ($res_edit->num_rows > 0) {
        $edit_data = $res_edit->fetch_assoc();
        $edit_mode = true;
    }
}

// --- จัดการการ เพิ่ม/แก้ไข ข้อมูล (POST) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $name = $conn->real_escape_string($_POST['name']);
    $username = $conn->real_escape_string($_POST['username']);
    $password = $conn->real_escape_string($_POST['password']);
    $role = $conn->real_escape_string($_POST['role']);
    $action = $_POST['action'];

    if ($action == 'add') {
        // เช็คชื่อซ้ำก่อนเพิ่ม
        $check = $conn->query("SELECT id FROM users WHERE username = '$username'");
        if ($check->num_rows > 0) {
            echo "<script>alert('Username นี้มีคนใช้แล้ว กรุณาตั้งใหม่ครับ'); window.history.back();</script>";
            exit();
        } else {
            $sql = "INSERT INTO users (name, username, password, role) VALUES ('$name', '$username', '$password', '$role')";
            if ($conn->query($sql)) {
                echo "<script>alert('เพิ่มบัญชีคุณครูเรียบร้อย!'); window.location.href='manage_teachers.php';</script>";
                exit();
            }
        }
    } elseif ($action == 'edit') {
        $id = $conn->real_escape_string($_POST['id']);
        
        // เช็คชื่อซ้ำ (ยกเว้นตัวเอง)
        $check = $conn->query("SELECT id FROM users WHERE username = '$username' AND id != '$id'");
        if ($check->num_rows > 0) {
            echo "<script>alert('Username นี้มีคนอื่นใช้แล้ว กรุณาตั้งใหม่ครับ'); window.history.back();</script>";
            exit();
        } else {
            // ถ้าไม่ได้กรอกรหัสผ่านใหม่ ให้ใช้รหัสผ่านเดิม
            if (empty($password)) {
                $sql = "UPDATE users SET name='$name', username='$username', role='$role' WHERE id='$id'";
            } else {
                $sql = "UPDATE users SET name='$name', username='$username', password='$password', role='$role' WHERE id='$id'";
            }
            
            if ($conn->query($sql)) {
                echo "<script>alert('อัปเดตข้อมูลสำเร็จ!'); window.location.href='manage_teachers.php';</script>";
                exit();
            }
        }
    }
}

// --- จัดการการลบครู ---
if (isset($_GET['delete_id'])) {
    $del_id = $_GET['delete_id'];
    if ($del_id == $_SESSION['user_id']) {
        echo "<script>alert('ไม่สามารถลบบัญชีที่กำลังใช้งานอยู่ได้!'); window.location.href='manage_teachers.php';</script>";
    } else {
        $conn->query("DELETE FROM users WHERE id = '$del_id'");
        echo "<script>window.location.href='manage_teachers.php';</script>";
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการบุคลากร | School Intelligence</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root { 
            --primary-gradient: linear-gradient(135deg, #4e73df 0%, #224abe 100%);
            --warning-gradient: linear-gradient(135deg, #f6c23e 0%, #dda20a 100%); 
        }
        body { background-color: #f4f6f9; font-family: 'Prompt', sans-serif; color: #495057; overflow-x: hidden; }
        
        /* 🎯 ล็อคขนาดโลโก้เสมอ */
        .school-logo { width: 85px !important; height: 85px !important; object-fit: contain; background: white; border-radius: 50%; padding: 8px; margin-bottom: 15px; box-shadow: 0 8px 20px rgba(0,0,0,0.3), 0 0 15px rgba(78, 115, 223, 0.3); border: 2px solid rgba(255,255,255,0.1); }

        .main-content { padding: 30px; margin-left: 260px; }
        .topbar { background: white; padding: 15px 30px; margin-bottom: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); display: flex; justify-content: space-between; align-items: center; }
        
        /* สไตล์การ์ด */
        .card-custom { border-radius: 15px; border: none; box-shadow: 0 4px 20px rgba(0,0,0,0.04); background: white; overflow: hidden; transition: 0.3s; }
        .card-header { border-bottom: 1px solid #f8f9fa; background: white; padding: 18px 25px; }
        
        /* สไตล์ฟอร์ม */
        .form-control, .form-select { border-radius: 10px; padding: 10px 15px; border: 1px solid #e3e6f0; background-color: #f8f9fc; }
        .form-control:focus, .form-select:focus { box-shadow: 0 0 0 0.25rem rgba(78, 115, 223, 0.25); border-color: #4e73df; background-color: #fff; }
        
        .btn-gradient { background: var(--primary-gradient); color: white; border: none; border-radius: 10px; padding: 10px; transition: 0.3s; }
        .btn-gradient:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(78, 115, 223, 0.4); color: white; }
        
        .btn-gradient-warning { background: var(--warning-gradient); color: white; border: none; border-radius: 10px; padding: 10px; transition: 0.3s; }
        .btn-gradient-warning:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(246, 194, 62, 0.4); color: white; }

        /* ตารางและรูปโปรไฟล์ */
        .table thead th { background: #f8f9fc; border-bottom: 2px solid #e3e6f0; font-weight: 600; text-transform: uppercase; font-size: 0.8rem; color: #4e73df; padding: 15px 10px; }
        .table tbody tr { transition: all 0.2s; }
        .table tbody tr:hover { background-color: #f8f9fc; transform: scale(1.005); }
        .avatar-circle { width: 38px; height: 38px; border-radius: 50%; object-fit: cover; border: 2px solid #fff; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        
        /* เอฟเฟกต์โหมดแก้ไข */
        .edit-mode-card { border: 2px solid #f6c23e; box-shadow: 0 0 20px rgba(246, 194, 62, 0.15); }
    </style>
</head>

<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="topbar">
        <h4 class="m-0 fw-bold text-dark"><i class="fa-solid fa-chalkboard-user text-primary me-2"></i> จัดการบุคลากร / ผู้ใช้งานระบบ</h4>
        <div class="d-flex align-items-center gap-3">
            <div class="text-end d-none d-md-block">
                <div class="fw-bold text-dark" style="font-size: 0.95rem;"><?php echo $_SESSION['user_name']; ?></div>
                <small class="text-muted text-uppercase fw-bold"><i class="fa-solid fa-shield-halved text-primary"></i> <?php echo $_SESSION['role']; ?></small>
            </div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['user_name']); ?>&background=4e73df&color=fff&bold=true" class="rounded-circle shadow-sm" width="45">
        </div>
    </div>

    <div class="row">
        <div class="col-lg-4 mb-4">
            <div class="card card-custom h-100 <?php echo $edit_mode ? 'edit-mode-card' : ''; ?>">
                <div class="card-header bg-white">
                    <h6 class="m-0 fw-bold <?php echo $edit_mode ? 'text-warning' : 'text-primary'; ?>">
                        <i class="fa-solid <?php echo $edit_mode ? 'fa-user-pen' : 'fa-user-plus'; ?> me-2"></i> 
                        <?php echo $edit_mode ? 'แก้ไขข้อมูลบัญชี' : 'สร้างบัญชีคุณครูใหม่'; ?>
                    </h6>
                </div>
                <div class="card-body p-4">
                    <form action="manage_teachers.php" method="POST">
                        <input type="hidden" name="action" value="<?php echo $edit_mode ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-dark">ชื่อ-นามสกุล</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-id-card text-muted"></i></span>
                                <input type="text" name="name" class="form-control border-start-0 ps-0" value="<?php echo $edit_data['name']; ?>" placeholder="เช่น คุณครู ใจดี" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-dark">Username (รหัสเข้าระบบ)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-at text-muted"></i></span>
                                <input type="text" name="username" class="form-control border-start-0 ps-0" value="<?php echo $edit_data['username']; ?>" placeholder="กรอกภาษาอังกฤษตัวพิมพ์เล็ก" required autocomplete="off">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-dark">สิทธิ์การใช้งาน (Role)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-user-shield text-muted"></i></span>
                                <select name="role" class="form-select border-start-0 ps-0" required>
                                    <option value="teacher" <?php echo ($edit_data['role'] == 'teacher') ? 'selected' : ''; ?>>คุณครูทั่วไป (Teacher)</option>
                                    <option value="admin" <?php echo ($edit_data['role'] == 'admin') ? 'selected' : ''; ?>>ผู้ดูแลระบบ (Admin)</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold small text-dark">Password (รหัสผ่าน)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-lock text-muted"></i></span>
                                <input type="password" name="password" class="form-control border-start-0 ps-0" placeholder="<?php echo $edit_mode ? 'เว้นว่างไว้หากไม่ต้องการเปลี่ยน' : '••••••••'; ?>" <?php echo $edit_mode ? '' : 'required'; ?> autocomplete="new-password">
                            </div>
                            <?php if($edit_mode): ?>
                                <div class="form-text text-warning small mt-1"><i class="fa-solid fa-circle-info"></i> ปล่อยช่องรหัสผ่านว่างไว้ หากต้องการใช้รหัสผ่านเดิม</div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if($edit_mode): ?>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-gradient-warning w-100 fw-bold"><i class="fa-solid fa-floppy-disk me-1"></i> บันทึกข้อมูล</button>
                                <a href="manage_teachers.php" class="btn btn-light border fw-bold w-100"><i class="fa-solid fa-xmark me-1"></i> ยกเลิก</a>
                            </div>
                        <?php else: ?>
                            <button type="submit" class="btn btn-gradient w-100 fw-bold"><i class="fa-solid fa-check-circle me-1"></i> ยืนยันการเพิ่มบุคลากร</button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8 mb-4">
            <div class="card card-custom h-100">
                <div class="card-header d-flex justify-content-between align-items-center bg-white">
                    <h6 class="m-0 fw-bold text-primary"><i class="fa-solid fa-list-check me-2"></i> รายชื่อบุคลากรในระบบ</h6>
                    <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill">ทั้งหมด <?php echo $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c']; ?> บัญชี</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-4">ID</th>
                                    <th>ข้อมูลผู้ใช้</th>
                                    <th>Username</th>
                                    <th class="text-end pe-4">จัดการบัญชี</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $sql_list = "SELECT * FROM users ORDER BY role ASC, id ASC"; // เรียง Admin ขึ้นก่อน
                                $res_list = $conn->query($sql_list);
                                while($row = $res_list->fetch_assoc()):
                                    $is_me = ($row['id'] == $_SESSION['user_id']);
                                ?>
                                <tr>
                                    <td class="ps-4 text-muted small">#<?php echo $row['id']; ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($row['name']); ?>&background=random&color=fff&bold=true" class="avatar-circle">
                                            <div>
                                                <div class="fw-bold text-dark d-flex align-items-center gap-2">
                                                    <?php echo $row['name']; ?>
                                                    <?php if($row['role'] == 'admin'): ?>
                                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle"><i class="fa-solid fa-crown me-1"></i> Admin</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-light text-dark border px-3 py-2 fw-medium"><i class="fa-solid fa-user text-muted me-1"></i> <?php echo $row['username']; ?></span></td>
                                    <td class="text-end pe-4">
                                        <div class="d-flex justify-content-end gap-2">
                                            <a href="manage_teachers.php?edit_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-light text-warning border px-3 rounded-pill shadow-sm" title="แก้ไขข้อมูล">
                                                <i class="fa-solid fa-pen-to-square"></i> แก้ไข
                                            </a>
                                            
                                            <?php if(!$is_me): ?>
                                                <a href="manage_teachers.php?delete_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-light text-danger border px-3 rounded-pill shadow-sm" onclick="return confirm('ยืนยันการลบบัญชี <?php echo $row['name']; ?> อย่างถาวร?');" title="ลบข้อมูล">
                                                    <i class="fa-solid fa-trash-can"></i> ลบ
                                                </a>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-light text-muted border px-3 rounded-pill" disabled style="cursor: not-allowed;" title="บัญชีที่กำลังใช้งาน">
                                                    <i class="fa-solid fa-shield-halved"></i> คุณ
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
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