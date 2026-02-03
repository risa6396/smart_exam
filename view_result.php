<?php
require_once 'helpers.php';
require_login();
$u=current_user();
$attempt_id = intval($_GET['attempt_id'] ?? 0);
$pdo=db_connect();

$stmt = $pdo->prepare("
    SELECT 
        a.*, 
        e.title, 
        u.name as student_name 
    FROM attempts a 
    JOIN exams e ON e.id=a.exam_id 
    JOIN users u ON u.id=a.student_id 
    WHERE a.id=?
");
$stmt->execute([$attempt_id]); 
$att = $stmt->fetch();

if(!$att) { echo "Attempt not found"; exit; }

// fetch answers
$s = $pdo->prepare("
    SELECT 
        ans.*, 
        q.question, 
        q.qtype, 
        q.option_a, 
        q.option_b, 
        q.option_c, 
        q.option_d, 
        q.correct
    FROM answers ans 
    JOIN questions q ON q.id=ans.question_id 
    WHERE ans.attempt_id=?
");
$s->execute([$attempt_id]); 
$rows = $s->fetchAll();
?>
<!doctype html>
<html>
<head>
  <title>Result</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
  <a href="<?php echo ($u['role']=='teacher'?'teacher_dashboard.php':'student_dashboard.php'); ?>" class="button">Back</a>

  <h3>Result: <?=htmlspecialchars($att['title'])?></h3>

  <!-- ✅ MARKS + PERCENTAGE -->
  <div class="card small">
    Student: <?=htmlspecialchars($att['student_name'])?> |
    Marks: <?= $att['obtained_marks'] ?> / <?= $att['total_marks'] ?> |
    Percentage: <?= number_format($att['score'],2) ?>% |
    Status: <?= htmlspecialchars($att['status']) ?>
  </div>

  <?php foreach($rows as $r): ?>
    <div class="card">
      <strong><?=htmlspecialchars($r['question'])?></strong>

      <?php if($r['qtype']=='mcq'): ?>
        <div class="small">
          A: <?=htmlspecialchars($r['option_a'])?> |
          B: <?=htmlspecialchars($r['option_b'])?> |
          C: <?=htmlspecialchars($r['option_c'])?> |
          D: <?=htmlspecialchars($r['option_d'])?>
        </div>
      <?php endif; ?>

      <div>Your answer: <?=htmlspecialchars($r['answer'])?></div>
      <div>Correct answer: <?=htmlspecialchars($r['correct'])?></div>
      <div>
        Auto-graded: 
        <?= $r['is_correct']===null ? 'Pending' : ($r['is_correct'] ? 'Correct' : 'Wrong') ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
</body>
</html>
