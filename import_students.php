<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>นำเข้าข้อมูลนักเรียน - ระบบ ปพ.1</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

    <style>
        body { background-color: #f5f8fa; font-family: 'Prompt', sans-serif; }
        .card-custom { border-radius: 12px; box-shadow: 0 0 20px rgba(0,0,0,0.05); border: none; border-top: 5px solid #28a745; }
        .upload-zone { border: 2px dashed #dbdfe9; border-radius: 10px; padding: 40px; text-align: center; background-color: #f8f9fa; cursor: pointer; transition: 0.3s; }
        .upload-zone:hover { border-color: #28a745; background-color: #eafbee; }
        .excel-table th { background-color: #e9ecef; font-size: 0.9rem; }
    </style>
</head>
<body>

<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card card-custom p-4 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="m-0 fw-bold text-success"><i class="fa-solid fa-file-excel me-2"></i>นำเข้าข้อมูลนักเรียน (Excel)</h4>
                    <a href="index.php" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> กลับหน้าแรก</a>
                </div>
                
                <div class="alert alert-warning">
                    <strong><i class="fa-solid fa-triangle-exclamation"></i> คำแนะนำก่อนอัปโหลด:</strong><br>
                    1. รองรับไฟล์นามสกุล <b>.xlsx</b> และ <b>.csv</b><br>
                    2. แถวแรกสุด (บรรทัดที่ 1) ต้องเป็นหัวคอลัมน์ ระบบจะเริ่มอ่านข้อมูลจากบรรทัดที่ 2<br>
                    3. ลำดับคอลัมน์ใน Excel ต้องเรียงตามนี้เป๊ะๆ ห้ามสลับที่:
                </div>

                <table class="table table-bordered excel-table text-center mb-4">
                    <thead>
                        <tr>
                            <th>คอลัมน์ A</th><th>คอลัมน์ B</th><th>คอลัมน์ C</th><th>คอลัมน์ D</th><th>คอลัมน์ E</th><th>คอลัมน์ F</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>รหัสนักเรียน</td><td>คำนำหน้า</td><td>ชื่อจริง</td><td>นามสกุล</td><td>ระดับชั้น</td><td>ห้อง</td>
                        </tr>
                    </tbody>
                </table>

                <hr class="mb-4">

                <form action="process_import.php" method="POST" id="uploadForm">
                    <input type="file" id="excel_file" class="d-none" accept=".xlsx, .xls, .csv" required onchange="handleFile(event)">
                    
                    <textarea name="csv_data" id="csv_data" class="d-none"></textarea>
                    
                    <div class="upload-zone mb-4" onclick="document.getElementById('excel_file').click();">
                        <i class="fa-solid fa-file-excel mb-3 text-success" style="font-size: 3.5rem;"></i>
                        <h5 class="fw-bold text-dark">คลิกเพื่อเลือกไฟล์ .xlsx หรือ .csv</h5>
                        <div id="file_name_display" class="text-muted mt-2">ยังไม่ได้เลือกไฟล์</div>
                    </div>

                    <div class="text-end">
                        <button type="submit" id="submit_btn" class="btn btn-success btn-lg fw-bold" disabled><i class="fa-solid fa-cloud-arrow-up"></i> เริ่มนำเข้าข้อมูล</button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<script>
    // ฟังก์ชันนี้จะทำงานทันทีที่คุณครูเลือกไฟล์
    function handleFile(e) {
        var file = e.target.files[0];
        if (!file) return;
        
        // แสดงชื่อไฟล์บนหน้าจอ
        document.getElementById('file_name_display').innerHTML = "<span class='text-success fw-bold'><i class='fa-solid fa-check-circle'></i> เลือกไฟล์: " + file.name + " แล้ว</span>";
        
        // ใช้ตัวอ่านไฟล์
        var reader = new FileReader();
        reader.onload = function(e) {
            var data = new Uint8Array(e.target.result);
            
            // อ่านไฟล์ Excel ด้วย SheetJS
            var workbook = XLSX.read(data, {type: 'array'});
            
            // ดึงข้อมูลจากชีทแรก (Sheet 1)
            var first_sheet_name = workbook.SheetNames[0];
            var worksheet = workbook.Sheets[first_sheet_name];
            
            // แปลงข้อมูลใน Excel เป็นข้อความดิบ (CSV String)
            var csvText = XLSX.utils.sheet_to_csv(worksheet);
            
            // เอาข้อความยัดใส่ช่อง Textarea เพื่อเตรียมส่งไปให้ PHP
            document.getElementById('csv_data').value = csvText;
            
            // เปิดให้กดปุ่มนำเข้าได้
            document.getElementById('submit_btn').disabled = false;
        };
        
        // สั่งให้อ่านไฟล์
        reader.readAsArrayBuffer(file);
    }
</script>
</body>
</html>