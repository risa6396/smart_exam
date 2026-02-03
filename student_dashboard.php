<?php
require_once 'helpers.php';
require_login();
$u=current_user();
if($u['role']!=='student'){ header('Location:index.php'); exit; }

$pdo=db_connect();
$stmt = $pdo->query("
  SELECT e.*, u.name AS teacher
  FROM exams e
  JOIN users u ON u.id = e.teacher_id
  ORDER BY e.scheduled_at DESC
");
$exams = $stmt->fetchAll();
?>
<!doctype html>
<html>
<head>
  <title>Student Dashboard</title>
  <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="container">

  <!-- NAV -->
  <div class="nav">
    <div>
      <strong>Welcome, <?=htmlspecialchars($u['name'])?></strong>
      <div class="small">Student Dashboard</div>
    </div>
    <a class="button" href="logout.php">Logout</a>
    <button id="themeToggle" class="button">🌙</button>
  </div>

  <!-- PAGE TITLE -->
  <h3>Available Exams</h3>
  <div class="small mb">Click an exam to begin. Make sure you are prepared before starting.</div>

  <?php if(!$exams): ?>
    <div class="card text-center">
      <strong>No exams available</strong>
      <div class="small">Please check back later.</div>
    </div>
  <?php endif; ?>

  <?php foreach($exams as $e): ?>
    <div class="card">

      <!-- EXAM TITLE -->
      <h4><?=htmlspecialchars($e['title'])?></h4>

      <!-- META INFO -->
      <div class="small">
        👨‍🏫 <?=htmlspecialchars($e['teacher'])?> &nbsp; | &nbsp;
        ⏱ <?=$e['duration_minutes']?> min &nbsp; | &nbsp;
        📅 <?= $e['scheduled_at'] ?: 'Not scheduled' ?>
      </div>

      <hr style="border:none;border-top:1px solid #eee;margin:14px 0;">

      <!-- ACTION -->
      <a class="button" href="take_exam.php?exam_id=<?=$e['id']?>">Start Exam</a>

    </div>
  <?php endforeach; ?>

</div>
<script src="app.js"></script>

</body>
</html>

