<?php
require_once __DIR__ . '/../app/helpers.php';
require_login();
$u=current_user(); if($u['role']!=='teacher') { header('Location:index.php'); exit; }
$err=''; if($_SERVER['REQUEST_METHOD']==='POST'){
    $q = trim($_POST['question']);
    $type = $_POST['qtype'];
    $a = $_POST['option_a'] ?? null;
    $b = $_POST['option_b'] ?? null;
    $c = $_POST['option_c'] ?? null;
    $d = $_POST['option_d'] ?? null;
    $correct = $_POST['correct'] ?? null;
    $category = $_POST['category'] ?? '';
    $diff = $_POST['difficulty'] ?? 'easy';
    if(!$q) $err='Question text required';
    else {
        $pdo=db_connect();
        $stmt=$pdo->prepare("INSERT INTO questions (teacher_id,qtype,question,option_a,option_b,option_c,option_d,correct,category,difficulty)
            VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$u['id'],$type,$q,$a,$b,$c,$d,$correct,$category,$diff]);
        flash('Question added'); header('Location: teacher_dashboard.php'); exit;
    }
}
?>
<!doctype html>
<html><head><title>Add Question</title><link rel="stylesheet" href="assets/css/style.css"></head><body>
<div class="container">
  <a href="teacher_dashboard.php" class="button">Back</a>
  <h3>Add Question</h3>
  <?php if($err) echo "<div class='card'>$err</div>"; ?>
  <form method="post">
    <label>Question</label><textarea name="question" required></textarea>
    <label>Type</label>
    <select name="qtype" id="qtype" onchange="toggleOptions()">
      <option value="mcq">MCQ</option>
      <option value="tf">True/False</option>
      <option value="sa">Short Answer</option>
    </select>

    <div id="mcqOptions">
      <label>Option A</label><input name="option_a">
      <label>Option B</label><input name="option_b">
      <label>Option C</label><input name="option_c">
      <label>Option D</label><input name="option_d">
      <label>Correct option (a/b/c/d)</label><input name="correct">
    </div>

    <div id="tfOptions" style="display:none;">
      <label>Correct (true/false)</label><input name="correct">
    </div>

    <label>Category</label><input name="category">
    <label>Difficulty</label>
    <select name="difficulty"><option>easy</option><option>medium</option><option>hard</option></select>

    <button class="button" type="submit">Save Question</button>
  </form>
</div>

<script>
function toggleOptions(){
  var t=document.getElementById('qtype').value;
  document.getElementById('mcqOptions').style.display = t==='mcq' ? 'block' : 'none';
  document.getElementById('tfOptions').style.display = t==='tf' ? 'block' : 'none';
}
toggleOptions();
</script>
</body></html>
