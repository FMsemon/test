<?php 
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'connect.php'; 

// ดึงสถิติจริงจากฐานข้อมูล
$total_students = $conn->query("SELECT COUNT(id) as total FROM students")->fetch_assoc()['total'];
$total_teachers = $conn->query("SELECT COUNT(id) as total FROM users")->fetch_assoc()['total'];
$total_subjects = $conn->query("SELECT COUNT(id) as total FROM subjects")->fetch_assoc()['total'];

// เตรียมข้อมูลสำหรับกราฟ (นับจำนวนนักเรียนแยกรายชั้น)
$chart_data = [];
$levels = ["ป.1","ป.2","ป.3","ป.4","ป.5","ป.6"];
foreach($levels as $l) {
    $res = $conn->query("SELECT COUNT(id) as c FROM students WHERE class_level = '$l'");
    $chart_data[] = $res->fetch_assoc()['c'];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | ระบบบริหารจัดการโรงเรียน</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">

    <style>
        html { scroll-behavior: smooth; }
        :root {
            --primary-gradient: linear-gradient(135deg, #4e73df 0%, #224abe 100%);
            --secondary-gradient: linear-gradient(135deg, #1cc88a 0%, #13855c 100%);
            --dark-sidebar: #1a1c2e;
        }
        body { background-color: #f8f9fc; font-family: 'Prompt', sans-serif; color: #5a5c69; overflow-x: hidden; }
        
        .sidebar { height: 100vh; background: var(--dark-sidebar); padding-top: 20px; position: fixed; width: 250px; z-index: 1000; box-shadow: 4px 0 15px rgba(0,0,0,0.1); }
        .sidebar-brand { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 20px; }
        .school-logo { width: 80px; height: 80px; object-fit: contain; background: white; border-radius: 50%; padding: 5px; margin-bottom: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.3); }
        .sidebar a { color: rgba(255,255,255,0.7); text-decoration: none; padding: 12px 25px; display: flex; align-items: center; transition: 0.3s; font-weight: 300; border-left: 4px solid transparent; }
        .sidebar a i { width: 25px; font-size: 1.1rem; margin-right: 15px; }
        .sidebar a:hover, .sidebar a.active { color: white; background: rgba(255,255,255,0.05); border-left: 4px solid #4e73df; }
        
        .main-content { padding: 30px; margin-left: 250px; }
        .topbar { background: white; padding: 15px 30px; margin-bottom: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); display: flex; justify-content: space-between; align-items: center; }
        
        .stat-card { border: none; border-radius: 15px; transition: 0.3s; color: white; position: relative; overflow: hidden; }
        .stat-card:hover { transform: translateY(-5px); }
        .card-body-icon { position: absolute; right: 10px; top: 10px; font-size: 3.5rem; opacity: 0.2; transform: rotate(15deg); }
        
        .card-custom { border-radius: 15px; border: none; box-shadow: 0 4px 20px rgba(0,0,0,0.05); background: white; margin-bottom: 25px; }
        .card-header { border-bottom: 1px solid #f1f1f1; background: white; border-radius: 15px 15px 0 0 !important; padding: 15px 20px; }
        
        .table thead th { background: #f8f9fc; border-bottom: 2px solid #e3e6f0; font-weight: 600; text-transform: uppercase; font-size: 0.8rem; color: #4e73df; }
        .avatar-img { width: 40px; height: 40px; border-radius: 8px; object-fit: cover; }
        
        .btn-action { border-radius: 8px; font-size: 0.85rem; padding: 6px 12px; transition: 0.2s; }
        .btn-action:hover { transform: translateY(-2px); box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="topbar">
        <h4 class="m-0 fw-bold text-dark"><i class="fa-solid fa-chart-line text-primary me-2"></i> แผงควบคุมระบบ</h4>
        <div class="d-flex align-items-center gap-3">
            <div class="text-end d-none d-md-block">
                <div class="fw-bold text-dark" style="font-size: 0.9rem;"><?php echo isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'ผู้ดูแลระบบ'; ?></div>
                <small class="text-muted">Administrator</small>
            </div>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode(isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Admin'); ?>&background=4e73df&color=fff" class="rounded-circle shadow-sm" width="40">
        </div>
    </div>

    <div class="row mb-2">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card h-100 shadow-sm" style="background: var(--primary-gradient);">
                <div class="card-body">
                    <div class="small text-uppercase fw-bold opacity-75">นักเรียนทั้งหมด</div>
                    <div class="h2 mb-0 fw-bold mt-1"><?php echo number_format($total_students); ?> <span class="fs-6 fw-normal">คน</span></div>
                    <i class="fa-solid fa-user-graduate card-body-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card h-100 shadow-sm" style="background: var(--secondary-gradient);">
                <div class="card-body">
                    <div class="small text-uppercase fw-bold opacity-75">บุคลากรครู</div>
                    <div class="h2 mb-0 fw-bold mt-1"><?php echo number_format($total_teachers); ?> <span class="fs-6 fw-normal">คน</span></div>
                    <i class="fa-solid fa-chalkboard-user card-body-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card h-100 shadow-sm" style="background: linear-gradient(135deg, #f6c23e 0%, #dda20a 100%);">
                <div class="card-body">
                    <div class="small text-uppercase fw-bold opacity-75 text-dark">วิชาในระบบ</div>
                    <div class="h2 mb-0 fw-bold mt-1 text-dark"><?php echo number_format($total_subjects); ?> <span class="fs-6 fw-normal">วิชา</span></div>
                    <i class="fa-solid fa-book card-body-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card h-100 shadow-sm" style="background: linear-gradient(135deg, #36b9cc 0%, #258391 100%);">
                <div class="card-body">
                    <div class="small text-uppercase fw-bold opacity-75 text-white">สถานะเซิร์ฟเวอร์</div>
                    <div class="h2 mb-0 fw-bold mt-1 text-white">ปกติ (Active)</div>
                    <i class="fa-solid fa-server card-body-icon"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-xl-8 col-lg-7">
            <div class="card card-custom h-100 shadow-sm">
                <div class="card-header"><h6 class="m-0 fw-bold text-primary">สถิติจำนวนนักเรียนแยกรายชั้น (คน)</h6></div>
                <div class="card-body"><div style="height: 280px;"><canvas id="studentBarChart"></canvas></div></div>
            </div>
        </div>
        <div class="col-xl-4 col-lg-5">
            <div class="card card-custom h-100 shadow-sm">
                <div class="card-header"><h6 class="m-0 fw-bold text-primary">สัดส่วนเกรดเฉลี่ยโรงเรียน</h6></div>
                <div class="card-body"><div style="height: 280px;"><canvas id="gradeDoughnutChart"></canvas></div></div>
            </div>
        </div>
    </div>

    <div class="card card-custom shadow-sm" id="student-section" style="scroll-margin-top: 30px;">
        <div class="card-header d-flex justify-content-between align-items-center py-3">
            <h5 class="m-0 fw-bold text-dark"><i class="fa-solid fa-database text-primary me-2"></i> ฐานข้อมูลนักเรียน</h5>
            <div class="d-flex gap-2">
               <a href="export_dmc.php" id="btn_export" class="btn btn-outline-success btn-sm px-3"><i class="fa-solid fa-file-excel me-1"></i> ส่งออก</a>
                <a href="import_students.php" class="btn btn-outline-info btn-sm px-3 fw-bold"><i class="fa-solid fa-file-import me-1"></i> นำเข้า</a>
                <a href="add_student.php" class="btn btn-primary btn-sm px-3 fw-bold"><i class="fa-solid fa-plus me-1"></i> เพิ่มนักเรียน</a>
            </div>
        </div>
        <div class="card-body">
            
            <div class="filter-box mb-4 d-flex align-items-center gap-3 bg-light p-3 rounded-3 border">
                <span class="small fw-bold text-muted"><i class="fa-solid fa-filter me-1"></i> กรองชั้นเรียน:</span>
                <select id="select_class" class="form-select form-select-sm w-auto shadow-sm">
                    <option value="">ทุกระดับชั้น</option>
                    <?php foreach($levels as $l) echo "<option value='$l'>$l</option>"; ?>
                </select>
                <select id="select_room" class="form-select form-select-sm w-auto shadow-sm" disabled>
                    <option value="">ทุกห้อง</option>
                    <?php for($i=1; $i<=7; $i++) echo "<option value='/$i'>ห้อง $i</option>"; ?>
                </select>
                <button id="reset_filter" class="btn btn-sm btn-danger fw-bold d-none shadow-sm"><i class="fa-solid fa-xmark"></i> ล้างค่า</button>
            </div>

            <div class="table-responsive">
                <table id="studentTable" class="table table-hover align-middle w-100 border-top">
                    <thead>
                        <tr>
                            <th width="15%">รหัสนักเรียน</th>
                            <th width="10%">รูปถ่าย</th>
                            <th width="30%">ชื่อ-นามสกุล</th>
                            <th width="15%">ระดับชั้น/ห้อง</th>
                            <th width="30%" class="text-end">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT * FROM students ORDER BY class_level ASC, room ASC, student_code ASC";
                        $result = $conn->query($sql);
                        while($row = $result->fetch_assoc()):
                        ?>
                        <tr>
                            <td><span class="text-primary fw-bold"><?php echo $row['student_code']; ?></span></td>
                            <td>
                                <?php if(!empty($row['profile_pic'])): ?>
                                    <img src="uploads/<?php echo $row['profile_pic']; ?>" class="avatar-img shadow-sm">
                                <?php else: ?>
                                    <div class="avatar-img bg-light border d-flex align-items-center justify-content-center text-muted small"><i class="fa-solid fa-user"></i></div>
                                <?php endif; ?>
                            </td>
                            <td class="fw-medium text-dark"><?php echo $row['prefix'].$row['firstname']." ".$row['lastname']; ?></td>
                            <td><span class="badge bg-light text-primary border border-primary-subtle px-3 py-2 fs-6"><?php echo $row['class_level']."/".$row['room']; ?></span></td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1" style="white-space: nowrap;">
                                    
                                    <a href="student_profile.php?id=<?php echo $row['id']; ?>" class="btn btn-action btn-light text-info border" title="แฟ้มเอกสาร ปพ. / โปรไฟล์"><i class="fa-solid fa-folder-open"></i></a>
                                    
                                    <a href="student_profile.php?id=<?php echo $row['id']; ?>" class="btn btn-action btn-light text-warning border" title="แก้ไขประวัติ"><i class="fa-solid fa-pen"></i></a>
                                    
                                    <a href="single_grade_entry.php?id=<?php echo $row['id']; ?>" class="btn btn-action btn-light text-primary border" title="กรอกเกรดเฉพาะบุคคล"><i class="fa-solid fa-star"></i></a>
                                    
                                    <a href="print_transcript.php?id=<?php echo $row['id']; ?>" target="_blank" class="btn btn-action btn-light text-success border" title="พิมพ์ ปพ.1"><i class="fa-solid fa-print"></i></a>
                                    
                                    <a href="delete_student.php?id=<?php echo $row['id']; ?>" class="btn btn-action btn-light text-danger border" onclick="return confirm('ยืนยันการลบข้อมูลของ <?php echo $row['firstname']; ?> หรือไม่?')" title="ลบข้อมูล"><i class="fa-solid fa-trash"></i></a>
                                    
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

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
$(document).ready(function() {
    var table = $('#studentTable').DataTable({
        "language": { "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/th.json" },
        "pageLength": 10
    });

    // 1. ระบบกรองตารางบนหน้าเว็บ
    $('#select_class').on('change', function() {
        var val = $(this).val();
        if (val) { 
            $('#select_room').prop('disabled', false); 
            $('#reset_filter').removeClass('d-none'); 
        } else { 
            $('#select_room').val('').prop('disabled', true); 
            $('#reset_filter').addClass('d-none'); 
        }
        applyFilter();
    });

    $('#select_room').on('change', applyFilter);

    $('#reset_filter').on('click', function() {
        $('#select_class, #select_room').val('');
        $('#select_room').prop('disabled', true);
        $(this).addClass('d-none');
        applyFilter();
    });

    function applyFilter() {
        var classVal = $('#select_class').val();
        var roomVal = $('#select_room').val();
        table.column(3).search(classVal + roomVal).draw();
    }

    // 2. ไม้ตาย: ดักการกดปุ่มส่งออก Excel
    $('#btn_export').on('click', function(e) {
        e.preventDefault(); // หยุดการทำงานเดิมของปุ่ม
        
        // ดึงค่าชั้นและห้องที่กำลังเลือกอยู่ ณ วินาทีที่กดปุ่ม
        var classVal = $('#select_class').val();
        var roomVal = $('#select_room').val();
        
        // บังคับให้หน้าเว็บวิ่งไปโหลดไฟล์ตามตัวกรองเป๊ะๆ
        var exportUrl = "export_dmc.php?class_level=" + encodeURIComponent(classVal) + "&room=" + encodeURIComponent(roomVal);
        window.location.href = exportUrl;
    });

    // ส่วนของกราฟคงไว้เหมือนเดิม...
    const ctxBar = document.getElementById('studentBarChart').getContext('2d');
    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: ['ป.1', 'ป.2', 'ป.3', 'ป.4', 'ป.5', 'ป.6'],
            datasets: [{
                label: 'จำนวนนักเรียน',
                data: <?php echo json_encode($chart_data); ?>,
                backgroundColor: '#4e73df',
                borderRadius: 5
            }]
        },
        options: { maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
    });

    const ctxPie = document.getElementById('gradeDoughnutChart').getContext('2d');
    new Chart(ctxPie, {
        type: 'doughnut',
        data: {
            labels: ['เกรด 4', 'เกรด 3', 'เกรด 2', 'เกรด 1'],
            datasets: [{
                data: [40, 35, 15, 10],
                backgroundColor: ['#1cc88a', '#4e73df', '#f6c23e', '#e74a3b']
            }]
        },
        options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });
});
</script>
</body>
</html>