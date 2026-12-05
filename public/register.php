<?php
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/helpers.php';
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $name=trim($_POST['name']);
    $email=trim($_POST['email']);
    $pass=$_POST['password'];
    $role=$_POST['role'] ?? 'student';
    if(!$name || !$email || !$pass) $err='All fields required';
    else {
        $pdo=db_connect();
        $stmt=$pdo->prepare("SELECT id FROM users WHERE email=?");
        $stmt->execute([$email]);
        if($stmt->fetch()) $err='Email already registered';
        else {
            $hash=password_hash($pass,PASSWORD_DEFAULT);
            $stmt=$pdo->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)");
            $stmt->execute([$name,$email,$hash,$role]);
            flash('Registered! You can login now.');
            header('Location: login.php'); exit;
        }
    }
}
?>
<!doctype html>
<html><head><title>Register</title><link rel="stylesheet" href="assets/css/style.css"></head><body>
<div class="container">
  <h3>Register</h3>
  <?php if($err) echo "<div class='card'>$err</div>"; ?>
  <form method="post">
    <label>Name</label><input name="name" required>
    <label>Email</label><input name="email" type="email" required>
    <label>Password</label><input name="password" type="password" required>
    <label>Role</label>
    <select name="role">
      <option value="student">Student</option>
      <option value="teacher">Teacher</option>
    </select>
    <button class="button" type="submit">Register</button>
    <a href="login.php" class="small">Already have account? Login</a>
  </form>
</div>
</body></html>
