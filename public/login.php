<?php
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/helpers.php';
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $email=$_POST['email']; $pass=$_POST['password'];
    $pdo=db_connect();
    $stmt=$pdo->prepare("SELECT * FROM users WHERE email=?");
    $stmt->execute([$email]); $user=$stmt->fetch();
    if($user && password_verify($pass, $user['password'])){
        unset($user['password']);
        $_SESSION['user']=$user;
        header('Location: index.php'); exit;
    } else $err='Invalid credentials';
}
$f=flash();
?>
<!doctype html>
<html><head><title>Login</title><link rel="stylesheet" href="assets/css/style.css"></head><body>
<div class="container">
  <h3>Login</h3>
  <?php if($f) echo "<div class='card'>$f</div>"; ?>
  <?php if($err) echo "<div class='card'>$err</div>"; ?>
  <form method="post">
    <label>Email</label><input name="email" type="email" required>
    <label>Password</label><input name="password" type="password" required>
    <button class="button" type="submit">Login</button>
  </form>
</div>
</body></html>
