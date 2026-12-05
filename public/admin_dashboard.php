<?php
require_once __DIR__ . '/../app/helpers.php';
require_login();
$u=current_user(); if($u['role']!=='admin'){ header('Location:index.php'); exit; }
$pdo=db_connect();
$users = $pdo->query("SELECT id,name,email,role,created_at FROM users ORDER BY created_at DESC")->fetchAll();
?>
<!doctype html>
<html><head><title>Admin</title><link rel="stylesheet" href="assets/css/style.css"></head><body>
<div class="container">
  <div class="nav"><a class="button" href="logout.php">Logout</a></div>
  <h3>Users</h3>
  <?php foreach($users as $us): ?>
    <div class="card"><?=htmlspecialchars($us['name'])?> (<?=htmlspecialchars($us['email'])?>) - <?= $us['role'] ?></div>
  <?php endforeach; ?>
</div>
</body></html>
