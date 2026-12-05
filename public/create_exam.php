<?php
require_once __DIR__ . '/../app/helpers.php';
require_login();
$u=current_user(); if($u['role']!=='teacher'){ header('Location:index.php'); exit; }
$pdo=db_connect();
$tid = $u['id'];
$questions = $pdo->prepare("SELECT id,question FROM questions WHERE teacher_id=?");
$questions->execute([$tid]);
$questions = $questions->fetchAll();

$err=''; if($_SERVER['REQUEST_METHOD']==='POST'){
    $title = trim($_POST['title']); $total = (int)$_POST['total_questions']; $dur=(int)$_POST['duration'];
    $scheduled = $_POST['scheduled_at'] ? $_POST['scheduled_at'] : null;
    if(!$title || !$total) $err='Title and total questions required';
    else {
        $pdo->beginTransaction();
        $stmt=$pdo->prepare("INSERT INTO exams (teacher_id,title,total_questions,duration_minutes,scheduled_at) VALUES (?,?,?,?,?)");
        $stmt->execute([$tid,$title,$total,$dur,$scheduled]);
        $exid = $pdo->lastInsertId();
        // optional manual assignment of questions
        $selected = $_POST['selected_questions'] ?? [];
        if(!empty($selected)){
            $ins = $pdo->prepare("
  INSERT INTO exam_questions (exam_id, question_id, marks)
  SELECT ?, id, marks FROM questions WHERE id = ?
");

foreach ($selected as $qid) {
  $ins->execute([$exid, (int)$qid]);
}

        }
        $pdo->commit();
        flash('Exam created'); header('Location: teacher_dashboard.php'); exit;
    }
}
?>
<!doctype html>
<html><head><title>Create Exam</title><link rel="stylesheet" href="assets/css/style.css"></head><body>
<div class="container">
<a href="teacher_dashboard.php" class="button">Back</a><h3>Create Exam</h3>
<?php if($err) echo "<div class='card'>$err</div>"; ?>
<form method="post">
  <label>Title</label><input name="title" required>
  <label>Total Questions</label><input name="total_questions" type="number" value="10" required>
  <label>Duration (minutes)</label><input name="duration" type="number" value="30" required>
  <label>Schedule (optional)</label><input name="scheduled_at" type="datetime-local">
  <label>Optionally pick specific questions (or leave blank to randomize)</label>
  <?php foreach($questions as $q): ?>
    <div><input type="checkbox" name="selected_questions[]" value="<?=$q['id']?>"> <?=htmlspecialchars($q['question'])?></div>
  <?php endforeach; ?>
  <button class="button" type="submit">Create</button>
</form>
</div>
</body></html>
