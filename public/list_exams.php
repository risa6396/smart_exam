<?php
require_once __DIR__ . '/../app/helpers.php';
require_login();
$u=current_user(); if($u['role']!=='teacher'){ header('Location:index.php'); exit; }
$pdo=db_connect();
$exam_id = $_GET['exam_id'] ?? null;
if(!$exam_id) { header('Location: teacher_dashboard.php'); exit; }
// fetch exam
$stmt=$pdo->prepare("SELECT * FROM exams WHERE id=? AND teacher_id=?");
$stmt->execute([$exam_id,$u['id']]); $exam=$stmt->fetch(); if(!$exam){ echo "Exam not found"; exit; }
// fetch attempts
$at=$pdo->prepare("SELECT a.*, u.name FROM attempts a JOIN users u ON u.id=a.student_id WHERE a.exam_id=? ORDER BY a.started_at DESC");
$at->execute([$exam_id]); $attempts = $at->fetchAll();
?>
<!doctype html>
<html><head><title>Manage Exam</title><link rel="stylesheet" href="assets/css/style.css"></head><body>
<div class="container">
  <a href="teacher_dashboard.php" class="button">Back</a>
  <h3><?=htmlspecialchars($exam['title'])?></h3>
  <div class="card small">Duration: <?=$exam['duration_minutes']?> min | Total Questions: <?=$exam['total_questions']?></div>

  <h4>Attempts</h4>
  <?php if(!$attempts) echo "<div class='card'>No attempts yet.</div>"; ?>
  <?php foreach($attempts as $a): ?>
    <div class="card">
      <strong><?=htmlspecialchars($a['name'])?></strong>
      <div class="small">Started: <?=$a['started_at']?> | Submitted: <?=$a['submitted_at']?> | Score: <?=$a['score']?></div>
      <a class="button" href="view_result.php?attempt_id=<?=$a['id']?>">View</a>
    </div>
  <?php endforeach; ?>
</div>
</body></html>
