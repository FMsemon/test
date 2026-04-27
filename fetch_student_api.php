<?php
require_once 'connect.php';

if (isset($_POST['student_code'])) {
    $code = $conn->real_escape_string($_POST['student_code']);
    
    $sql = "SELECT id, prefix, firstname, lastname, class_level, room, profile_pic 
            FROM students WHERE student_code = '$code' LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $data = $result->fetch_assoc();
        $data['status'] = 'success';
        echo json_encode($data);
    } else {
        echo json_encode(['status' => 'error']);
    }
}
?>