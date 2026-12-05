<?php
require_once 'helpers.php';
require_login();

$u = current_user();
if ($u['role'] !== 'teacher') {
  header('Location: index.php');
  exit;
}

$exam_id = intval($_GET['exam_id'] ?? 0);
$pdo = db_connect();

/* =====================
   EXAM INFO
===================== */
$examStmt = $pdo->prepare("
  SELECT e.*, u.name AS teacher
  FROM exams e
  JOIN users u ON u.id = e.teacher_id
  WHERE e.id = ?
");
$examStmt->execute([$exam_id]);
$exam = $examStmt->fetch();

if (!$exam) {
  echo "Exam not found";
  exit;
}

/* =====================
   ATTEMPT STATS
===================== */
$stats = $pdo->prepare("
  SELECT
    COUNT(*) AS total_attempts,
    AVG(score) AS avg_score,
    SUM(status='submitted') AS submitted,
    SUM(status='in_progress') AS in_progress
  FROM attempts
  WHERE exam_id = ?
");
$stats->execute([$exam_id]);
$stats = $stats->fetch();

/* =====================
   STUDENT RESULTS
===================== */
$results = $pdo->prepare("
  SELECT a.*, u.name
  FROM attempts a
  JOIN users u ON u.id = a.student_id
  WHERE a.exam_id = ?
  ORDER BY a.score DESC
");
$results->execute([$exam_id]);
$results = $results->fetchAll();
?>

<!doctype html>
<html>
<head>
  <title>Exam Analytics</title>
  <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="container">

  <!-- NAV -->
  <div class="nav">
    <div>
      <strong><?=htmlspecialchars($exam['title'])?></strong>
      <div class="small">Exam Analytics</div>
    </div>
    <div>
      <a href="teacher_dashboard.php" class="button">← Back</a>
       <button id="themeToggle" class="button">🌙</button>
    </div>
  </div>

  <!-- EXAM META -->
  <div class="card small">
    👨‍🏫 <?=htmlspecialchars($exam['teacher'])?> |
    ⏱ <?=$exam['duration_minutes']?> min |
    📅 <?= !empty($exam['scheduled_at']) ? $exam['scheduled_at'] : 'Not scheduled' ?>

  </div>

  <!-- STATS -->
  <div class="stats-grid mt">

    <div class="card text-center">
      <h3><?=$stats['total_attempts'] ?? 0?></h3>
      <div class="small">Total Attempts</div>
    </div>

    <div class="card text-center">
      <h3><?=round($stats['avg_score'],2) ?? 0?></h3>
      <div class="small">Average Score</div>
    </div>

    <div class="card text-center">
      <h3><?=$stats['submitted'] ?? 0?></h3>
      <div class="small">Submitted</div>
    </div>

    <div class="card text-center">
      <h3><?=$stats['in_progress'] ?? 0?></h3>
      <div class="small">In Progress</div>
    </div>

  </div>

  <!-- RESULTS TABLE -->
  <h4 class="mt">Student Performance</h4>

  <?php if (!$results): ?>
    <div class="card text-center">
      <strong>No attempts yet</strong>
    </div>
  <?php else: ?>
    <div class="card">
      <table width="100%" cellpadding="8">
        <tr style="border-bottom:1px solid #ddd">
          <th align="left">Student</th>
          <th>Score</th>
          <th>Status</th>
          <th>Action</th>
        </tr>

        <?php foreach ($results as $r): ?>
          <tr>
            <td><?=htmlspecialchars($r['name'])?></td>
            <td align="center"><?=$r['score']?></td>
            <td align="center">
              <span class="badge <?= $r['status']=='submitted'?'success':'warning' ?>">
                <?=$r['status']?>
              </span>
            </td>
            <td align="center">
              <a class="button" href="view_result.php?attempt_id=<?=$r['id']?>">View</a>
            </td>
          </tr>
        <?php endforeach; ?>

      </table>
    </div>
  <?php endif; ?>

</div>

<script src="app.js"></script>
</body>
</html>
