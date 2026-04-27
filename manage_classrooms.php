<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'connect.php';

// 1. ตรวจสอบและสร้างตาราง homeroom_teachers อัตโนมัติ (เผื่อยังไม่มีตารางนี้)
$sql_create = "CREATE TABLE IF NOT EXISTS homeroom_teachers (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    class_level VARCHAR(10) NOT NULL,
    room VARCHAR(10) NOT NULL,
    teacher_id INT(11) NOT NULL,
    UNIQUE KEY unique_class_room (class_level, room)
)";
$conn->query($sql_create);

// 2. จัดการเมื่อมีการกดปุ่ม "บันทึก" (เพิ่ม/แก้ไข ครูประจำชั้น)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'assign') {
    $class_level = $conn->real_escape_string($_POST['class_level']);
    $room = $conn->real_escape_string($_POST['room']);
    $teacher_id = $conn->real_escape_string($_POST['teacher_id']);

    // คำสั่ง SQL แบบพิเศษ: ถ้ามีห้องนี้อยู่แล้วให้ Update เปลี่ยนครู ถ้ายังไม่มีให้ Insert เพิ่ม
    $sql_assign = "INSERT INTO homeroom_teachers (class_level, room, teacher_id) 
                   VALUES ('$class_level', '$room', '$teacher_id') 
                   ON DUPLICATE KEY UPDATE teacher_id = '$teacher_id'";
                   
    if ($conn->query($sql_assign) === TRUE) {
        echo "<script>alert('บันทึกข้อมูลครูประจำชั้นเรียบร้อยแล้ว!'); window.location.href='manage_classrooms.php';</script>";
        exit();
    } else {
        echo "<script>alert('เกิดข้อผิดพลาด: " . $conn->error . "');</script>";
    }
}

// 3. จัดการเมื่อมีการกดปุ่ม "ปลดออก" (ลบข้อมูล)
if (isset($_GET['delete_id'])) {
    $del_id = $_GET['delete_id'];
    $conn->query("DELETE FROM homeroom_teachers WHERE id = '$del_id'");
    echo "<script>window.location.href='manage_classrooms.php';</script>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดห้อง/ครูประจำชั้น - ระบบบริหารจัดการโรงเรียน</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* CSS หลักของระบบ */
        :root {
            --primary-color: #4e73df;
            --dark-sidebar: #1a1c2e;
        }
        body { background-color: #f8f9fc; font-family: 'Prompt', sans-serif; color: #5a5c69; overflow-x: hidden; }
        
        /* Sidebar CSS */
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
        .table thead th { background: #f8f9fc; border-bottom: 2px solid #e3e6f0; font-weight: 600; font-size: 0.85rem; color: #4e73df; text-transform: uppercase; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    
    <div class="topbar">
        <h4 class="m-0 fw-bold text-dark"><i class="fa-solid fa-chalkboard-user text-primary me-2"></i> จัดห้อง / ครูประจำชั้น</h4>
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
            <div class="card card-custom border-top border-4 border-success">
                <div class="card-header">
                    <h5 class="m-0 fw-bold text-dark">กำหนดครูประจำชั้น</h5>
                </div>
                <div class="card-body">
                    <form action="manage_classrooms.php" method="POST">
                        <input type="hidden" name="action" value="assign">
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">เลือกระดับชั้น</label>
                            <select name="class_level" class="form-select" required>
                                <option value="">-- เลือกชั้น --</option>
                                <?php 
                                $classes = ["ป.1","ป.2","ป.3","ป.4","ป.5","ป.6"];
                                foreach($classes as $c) echo "<option value='$c'>$c</option>";
                                ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">เลือกห้อง</label>
                            <select name="room" class="form-select" required>
                                <option value="">-- เลือกห้อง --</option>
                                <?php for($i=1; $i<=7; $i++) echo "<option value='$i'>ห้อง $i</option>"; ?>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold small text-muted">แต่งตั้งคุณครู</label>
                            <select name="teacher_id" class="form-select" required>
                                <option value="">-- เลือกคุณครู --</option>
                                <?php
                                // ดึงรายชื่อครูจากตาราง users มาแสดงให้เลือก
                                $sql_teachers = "SELECT id, name FROM users ORDER BY name ASC";
                                $res_teachers = $conn->query($sql_teachers);
                                while($t = $res_teachers->fetch_assoc()) {
                                    echo "<option value='".$t['id']."'>".$t['name']."</option>";
                                }
                                ?>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-success w-100 fw-bold shadow-sm"><i class="fa-solid fa-save me-1"></i> บันทึกข้อมูล</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-8 col-lg-7">
            <div class="card card-custom shadow-sm">
                <div class="card-header">
                    <h5 class="m-0 fw-bold text-dark">ทำเนียบครูประจำชั้นปัจจุบัน</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="text-center">
                                <tr>
                                    <th width="20%">ชั้นเรียน</th>
                                    <th width="50%" class="text-start">ครูประจำชั้น</th>
                                    <th width="30%">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // JOIN ตาราง homeroom_teachers กับ users เพื่อดึงชื่อครูออกมาโชว์
                                $sql_list = "SELECT h.id, h.class_level, h.room, u.name AS teacher_name 
                                             FROM homeroom_teachers h 
                                             LEFT JOIN users u ON h.teacher_id = u.id 
                                             ORDER BY h.class_level ASC, h.room ASC";
                                $res_list = $conn->query($sql_list);

                                if ($res_list && $res_list->num_rows > 0) {
                                    while($row = $res_list->fetch_assoc()) {
                                        // ป้องกันกรณี User ครูถูกลบไปแล้ว แต่ชื่อยังค้างอยู่
                                        $teacher_display = !empty($row['teacher_name']) ? $row['teacher_name'] : "<span class='text-danger'>ไม่พบข้อมูลบัญชีครู</span>";
                                        
                                        echo "<tr class='text-center'>";
                                        
                                        // รวมชั้นกับห้องให้อยู่ใน Badge เดียวกันดูเท่ๆ
                                        echo "<td><span class='badge bg-light text-primary border px-3 py-2 fs-6'>".$row['class_level']."/".$row['room']."</span></td>";
                                        
                                        echo "<td class='text-start fw-medium text-dark'>";
                                        if(!empty($row['teacher_name'])){
                                            echo "<img src='https://ui-avatars.com/api/?name=".urlencode($row['teacher_name'])."&background=random&color=fff' width='30' class='rounded-circle me-2'>";
                                        }
                                        echo $teacher_display."</td>";
                                        
                                        echo "<td>
                                                <a href='manage_classrooms.php?delete_id=".$row['id']."' class='btn btn-sm btn-outline-danger' onclick=\"return confirm('ต้องการยกเลิกครูประจำชั้นห้องนี้ใช่หรือไม่?');\"><i class='fa-solid fa-user-xmark'></i> ปลดออก</a>
                                              </td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='3' class='text-center py-5 text-muted'><i class='fa-solid fa-folder-open fs-2 mb-3 opacity-50'></i><br>ยังไม่มีการกำหนดครูประจำชั้น</td></tr>";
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