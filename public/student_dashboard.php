<?php
require_once __DIR__ . '/../app/helpers.php';
require_login();
$u=current_user(); if($u['role']!=='student'){ header('Location:index.php'); exit; }
$pdo=db_connect();
// list upcoming exams (scheduled in past or now)
$stmt = $pdo->query("SELECT e.*, u.name as teacher FROM exams e JOIN users u ON u.id=e.teacher_id ORDER BY e.scheduled_at DESC");
$exams = $stmt->fetchAll();
?>
<!doctype html>
<html><head><title>Student Dashboard</title><link rel="stylesheet" href="assets/css/style.css"></head><body>
<div class="container">
  <div class="nav">
    Welcome <?=htmlspecialchars($u['name'])?> | <a class="button" href="logout.php">Logout</a>
  </div>

  <h4>Available Exams</h4>
  <?php foreach($exams as $e): ?>
    <div class="card">
      <strong><?=htmlspecialchars($e['title'])?></strong>
      <br>
      <br>
      <div class="small">By <?=$e['teacher']?> | Scheduled: <?=$e['scheduled_at']?> | Duration: <?=$e['duration_minutes']?> min</div>
      <br>
      <br>
      <a class="button" href="take_exam.php?exam_id=<?=$e['id']?>">Take Exam</a>
      <br>
      <br>
      <br>
    </div>
  <?php endforeach; ?>
</div>
</body></html>
