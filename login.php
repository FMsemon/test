<?php
session_start();
require_once 'connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $conn->real_escape_string($_POST['password']);

    $sql = "SELECT * FROM users WHERE username = '$username' AND password = '$password'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['user_name'] = $row['name'];
        // จุดสำคัญ: ให้ระบบจำสิทธิ์การใช้งาน
        $_SESSION['role'] = $row['role']; 
        
        header("Location: index.php");
        exit();
    } else {
        $error = "Username หรือ Password ไม่ถูกต้อง!";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>เข้าสู่ระบบ | School Intelligence</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #4e73df 0%, #224abe 100%); font-family: 'Prompt', sans-serif; height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-card { background: white; border-radius: 20px; padding: 40px; width: 100%; max-width: 400px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); text-align: center; }
        .school-logo { width: 100px; margin-bottom: 20px; }
        .form-control { border-radius: 10px; padding: 12px 15px; background: #f8f9fc; }
        .btn-primary { border-radius: 10px; padding: 12px; background: #4e73df; border: none; font-weight: 500; }
        .btn-primary:hover { background: #224abe; }
    </style>
</head>
<body>
    <div class="login-card">
        <img src="images/Logo.png" class="school-logo" alt="Logo">
        <h4 class="fw-bold mb-1 text-dark">โรงเรียนอนุบาลเลย</h4>
        <p class="text-muted small mb-4">ระบบบริหารจัดการสถานศึกษา</p>
        
        <?php if(isset($error)) echo "<div class='alert alert-danger small'>$error</div>"; ?>
        
        <form action="login.php" method="POST">
            <div class="mb-3">
                <input type="text" name="username" class="form-control" placeholder="Username (รหัสผู้ใช้งาน)" required>
            </div>
            <div class="mb-4">
                <input type="password" name="password" class="form-control" placeholder="Password (รหัสผ่าน)" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">เข้าสู่ระบบ</button>
        </form>
    </div>
</body>
</html>