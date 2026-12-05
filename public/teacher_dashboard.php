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

  <!-- NAV -->
  <div class="nav">
    <div>
      <strong>Welcome, <?=htmlspecialchars($u['name'])?></strong>
      <div class="small">Teacher Dashboard</div>
    </div>

    <div>
      <a href="create_question.php" class="button">➕ Question</a>
      <a href="create_exam.php" class="button">📝 Exam</a>
      <button id="themeToggle" class="button">🌙</button>
      <a href="logout.php" class="button">Logout</a>
    </div>
  </div>

  <!-- QUESTIONS -->
  <h3>Your Question Bank</h3>
  <div class="small mb">Questions you’ve created for exams.</div>

  <?php if(!$questions): ?>
    <div class="card text-center">
      <strong>No questions yet</strong>
      <div class="small">Start by adding your first question.</div>
    </div>
  <?php endif; ?>

  <?php foreach($questions as $q): ?>
    <div class="card">
      <strong><?=htmlspecialchars($q['question'])?></strong>
      <div class="small">
        🧠 <?=$q['qtype']?> &nbsp; | &nbsp;
        📂 <?=$q['category'] ?: 'General'?> &nbsp; | &nbsp;
        ⚡ <?=$q['difficulty']?>
      </div>
    </div>
  <?php endforeach; ?>

  <!-- EXAMS -->
  <h3 class="mt">Your Exams</h3>
  <div class="small mb">Manage exams and view student attempts.</div>

  <?php if(!$exams): ?>
    <div class="card text-center">
      <strong>No exams created</strong>
      <div class="small">Create an exam to get started.</div>
    </div>
  <?php endif; ?>

  <?php foreach($exams as $e): ?>
    <div class="card">
      <h4><?=htmlspecialchars($e['title'])?></h4>
      <div class="small">
        ❓ <?=$e['qcount']?> Questions &nbsp; | &nbsp;
        ⏱ <?=$e['duration_minutes']?> min &nbsp; | &nbsp;
        📅 <?= $e['scheduled_at'] ?: 'Not scheduled' ?>
        <a class="button" href="exam_analytics.php?exam_id=<?=$e['id']?>">📊 Analytics</a>

      </div>

      <div class="mt">
        <a class="button" href="list_exams.php?exam_id=<?=$e['id']?>">Manage Exam</a>
      </div>
    </div>
  <?php endforeach; ?>

</div>

<script src="app.js"></script>

</body></html>
