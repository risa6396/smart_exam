<?php
require_once __DIR__ . '/../app/helpers.php';
require_login();
$u=current_user();
if($u['role']!=='teacher'){ header('Location: index.php'); exit; }
$pdo=db_connect();
$tid=$u['id'];
// fetch teacher exams & questions count
$exams = $pdo->prepare("SELECT e.*,
  (SELECT COUNT(*) FROM exam_questions eq WHERE eq.exam_id=e.id) as qcount
  FROM exams e WHERE teacher_id=? ORDER BY e.created_at DESC");
$exams->execute([$tid]);
$exams=$exams->fetchAll();

$questions = $pdo->prepare("SELECT * FROM questions WHERE teacher_id=? ORDER BY created_at DESC");
$questions->execute([$tid]);
$questions=$questions->fetchAll();
?>
<!doctype html>
<html><head><title>Teacher Dashboard</title><link rel="stylesheet" href="assets/css/style.css"></head><body>
<div class="container">
  <div class="nav">
    Welcome <?=htmlspecialchars($u['name'])?> | <a href="create_question.php" class="button">Add Question</a>
    <a href="create_exam.php" class="button">Create Exam</a>
    <a href="logout.php" class="button">Logout</a>
  </div>

  <h4>Your Questions</h4>
  <?php if(!$questions) echo "<div class='card'>No questions yet.</div>"; ?>
  <?php foreach($questions as $q): ?>
    <div class="card">
      <strong><?=htmlspecialchars($q['question'])?></strong>
      <div class="small">Type: <?=$q['qtype']?> | Category: <?=$q['category']?> | Difficulty: <?=$q['difficulty']?></div>
    </div>
  <?php endforeach; ?>

  <h4>Your Exams</h4>
  <?php if(!$exams) echo "<div class='card'>No exams yet.</div>"; ?>
  <?php foreach($exams as $e): ?>
    <div class="card">
      <strong><?=htmlspecialchars($e['title'])?></strong>
      <div class="small">Questions: <?=$e['qcount']?> | Duration: <?=$e['duration_minutes']?> min | Scheduled: <?=$e['scheduled_at']?></div>
      <a class="button" href="list_exams.php?exam_id=<?=$e['id']?>">Manage</a>
    </div>
  <?php endforeach; ?>

</div>
</body></html>
