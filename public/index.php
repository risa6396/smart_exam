<?php
require_once __DIR__ . '/../app/helpers.php';
if(is_logged_in()){
    $u=current_user();
    if($u['role']=='teacher') header('Location: teacher_dashboard.php');
    elseif($u['role']=='admin') header('Location: admin_dashboard.php');
    else header('Location: student_dashboard.php');
    exit;
}
?>
<!doctype html>
<html>
<head><title>Smart Exam System</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body>
<div class="container">
  <h2>Smart Online Examination System</h2>
  <div class="card">
    <a class="button" href="register.php">Register</a>
    <a class="button" href="login.php">Login</a>
  </div>
  <div class="card small">
    Login as teacher to create questions/exams and as student to take exams.
  </div>
</div>
</body>
</html>

