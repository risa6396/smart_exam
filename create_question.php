<?php
require_once 'helpers.php';
require_login();

$u = current_user();
if ($u['role'] !== 'teacher') {
  header('Location:index.php');
  exit;
}

$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  $q        = trim($_POST['question'] ?? '');
  $type     = $_POST['qtype'] ?? 'mcq';
  $a        = trim($_POST['option_a'] ?? '');
  $b        = trim($_POST['option_b'] ?? '');
  $c        = trim($_POST['option_c'] ?? '');
  $d        = trim($_POST['option_d'] ?? '');
  $mcq_corr = strtolower(trim($_POST['correct_mcq'] ?? ''));
  $tf_corr  = strtolower(trim($_POST['correct_tf'] ?? ''));
  $category = trim($_POST['category'] ?? '');
  $diff     = $_POST['difficulty'] ?? 'easy';
  $marks = (int)($_POST['marks'] ?? 1);
if ($marks <= 0) $marks = 1;


  // Decide correct based on type
  if ($type === 'mcq') {
    $correct = $mcq_corr;
  } elseif ($type === 'tf') {
    $correct = $tf_corr;
  } else {
    $correct = null; // short answer
  }

  /* =========================
     VALIDATION
  ========================= */
  if (!$q) {
    $err = 'Question text required';
  }

  else if ($type === 'mcq') {
    if (!$a || !$b || !$c || !$d) {
      $err = 'All MCQ options are required';
    }
    if (!in_array($correct, ['a','b','c','d'])) {
      $err = 'Select correct option (A/B/C/D)';
    }
  }

  else if ($type === 'tf') {
    if (!in_array($correct, ['true','false'])) {
      $err = 'Select True or False';
    }
  }

  if (!$err) {
    $pdo = db_connect();

    $stmt = $pdo->prepare("
      INSERT INTO questions 
(teacher_id, qtype, question, option_a, option_b, option_c, option_d, correct, category, difficulty, marks)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)

    ");

   $stmt->execute([
  $u['id'],
  $type,
  $q,
  $a ?: null,
  $b ?: null,
  $c ?: null,
  $d ?: null,
  $correct,
  $category,
  $diff,
  $marks
]);

    flash('Question added successfully');
    header('Location: teacher_dashboard.php');
    exit;
  }
}
?>
<!doctype html>
<html>
<head>
  <title>Add Question</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">

  <a href="teacher_dashboard.php" class="button">Back</a>
  <h3>Add Question</h3>

  <?php if ($err): ?>
    <div class="card"><?=htmlspecialchars($err)?></div>
  <?php endif; ?>

  <form method="post">

    <label>Question</label>
    <textarea name="question" required></textarea>

    <label>Type</label>
    <select name="qtype" id="qtype" onchange="toggleOptions()">
      <option value="mcq">MCQ</option>
      <option value="tf">True / False</option>
      <option value="sa">Short Answer</option>
    </select>

    <div id="mcqOptions">
      <label>Option A</label><input name="option_a">
      <label>Option B</label><input name="option_b">
      <label>Option C</label><input name="option_c">
      <label>Option D</label><input name="option_d">

      <label>Correct option</label>
      <select name="correct_mcq">
        <option value="">-- Select --</option>
        <option value="a">A</option>
        <option value="b">B</option>
        <option value="c">C</option>
        <option value="d">D</option>
      </select>
    </div>

    <div id="tfOptions" style="display:none;">
      <label>Correct answer</label>
      <select name="correct_tf">
        <option value="">-- Select --</option>
        <option value="true">True</option>
        <option value="false">False</option>
      </select>
    </div>

    <label>Category</label>
    <input name="category">

    <label>Difficulty</label>
    <select name="difficulty">
      <option value="easy">Easy</option>
      <option value="medium">Medium</option>
      <option value="hard">Hard</option>
    </select>

    <label>Marks for this question</label>
<input type="number" name="marks" value="1" min="1" required>


    <button class="button" type="submit">Save Question</button>
  </form>

</div>

<script>
function toggleOptions(){
  var t = document.getElementById('qtype').value;
  document.getElementById('mcqOptions').style.display = (t === 'mcq') ? 'block' : 'none';
  document.getElementById('tfOptions').style.display  = (t === 'tf')  ? 'block' : 'none';
}
toggleOptions();
</script>
</body>
</html>

