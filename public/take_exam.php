<?php
require_once __DIR__ . '/../app/helpers.php';
require_login(); $u=current_user(); if($u['role']!=='student'){ header('Location:index.php'); exit; }
$pdo=db_connect();
$exam_id = intval($_GET['exam_id'] ?? 0);
if(!$exam_id) { echo "Exam not specified"; exit; }

// fetch exam
$stmt=$pdo->prepare("SELECT * FROM exams WHERE id=?");
$stmt->execute([$exam_id]); $exam=$stmt->fetch(); if(!$exam) { echo "Exam not found"; exit; }

// create attempt or fetch existing in_progress
$stm = $pdo->prepare("SELECT * FROM attempts WHERE exam_id=? AND student_id=? AND status='in_progress' ORDER BY started_at DESC LIMIT 1");
$stm->execute([$exam_id, $u['id']]); $attempt = $stm->fetch();
if(!$attempt){
    $ins = $pdo->prepare("INSERT INTO attempts (exam_id,student_id) VALUES (?,?)");
    $ins->execute([$exam_id,$u['id']]);
    $attempt_id = $pdo->lastInsertId();
} else $attempt_id = $attempt['id'];

// load questions: if exam_questions present, use them; else random from bank
$qidsStmt = $pdo->prepare("SELECT question_id FROM exam_questions WHERE exam_id=?");
$qidsStmt->execute([$exam_id]); $qrows = $qidsStmt->fetchAll();
$qids = array_column($qrows,'question_id');

if(empty($qids)){
    // random selection from all questions
    $limit = (int)$exam['total_questions'];
$stmt = $pdo->prepare("SELECT id FROM questions ORDER BY RAND() LIMIT :limit");
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->execute();
$qids = array_column($stmt->fetchAll(),'id');

    // optionally we could store mapping — skip for minimal implementation
}

// fetch question details
$placeholders = implode(',', array_fill(0,count($qids),'?'));
$stmt = $pdo->prepare("SELECT * FROM questions WHERE id IN ($placeholders)");
$stmt->execute($qids);
$questions = $stmt->fetchAll();
$questions_by_id = [];
foreach($questions as $qq) $questions_by_id[$qq['id']] = $qq;

// ensure answers table has rows for attempt (to preserve auto-save)
foreach($qids as $qid){
    $s=$pdo->prepare("SELECT id FROM answers WHERE attempt_id=? AND question_id=?");
    $s->execute([$attempt_id,$qid]);
    if(!$s->fetch()){
        $ins=$pdo->prepare("INSERT INTO answers (attempt_id,question_id,answer) VALUES (?,?,NULL)");
        $ins->execute([$attempt_id,$qid]);
    }
}

// compute deadline
$startedAt = new DateTime(); // we use attempt.started_at in DB for real app; here we'll set client timer using duration
$duration = (int)$exam['duration_minutes'];
?>
<!doctype html>
<html><head><title>Take Exam</title><link rel="stylesheet" href="assets/css/style.css"></head><body>
<div class="container">
  <a href="student_dashboard.php" class="button">Back</a>
  <h3><?=htmlspecialchars($exam['title'])?></h3>
  <div class="card">
    Time Left: <span id="timer"><?=$duration?>:00</span>
    <form id="examForm">
      <?php $i=1; foreach($qids as $qid): $q = $questions_by_id[$qid]; ?>
        <div class="card">
          <strong>Q<?=$i?>. <?=htmlspecialchars($q['question'])?></strong>
          <input type="hidden" name="question_ids[]" value="<?=$qid?>">
          <?php if($q['qtype']=='mcq'): ?>
            <div><label><input type="radio" name="ans_<?=$qid?>" value="a"> <?=htmlspecialchars($q['option_a'])?></label></div>
            <div><label><input type="radio" name="ans_<?=$qid?>" value="b"> <?=htmlspecialchars($q['option_b'])?></label></div>
            <div><label><input type="radio" name="ans_<?=$qid?>" value="c"> <?=htmlspecialchars($q['option_c'])?></label></div>
            <div><label><input type="radio" name="ans_<?=$qid?>" value="d"> <?=htmlspecialchars($q['option_d'])?></label></div>
          <?php elseif($q['qtype']=='tf'): ?>
            <div><label><input type="radio" name="ans_<?=$qid?>" value="true"> True</label></div>
            <div><label><input type="radio" name="ans_<?=$qid?>" value="false"> False</label></div>
          <?php else: ?>
            <textarea name="ans_<?=$qid?>" rows="3"></textarea>
          <?php endif; ?>
        </div>
      <?php $i++; endforeach; ?>
      <input type="hidden" name="attempt_id" value="<?=$attempt_id?>">
      <button type="button" class="button" onclick="submitExam()">Submit Exam</button>
    </form>
  </div>
</div>

<script>
let durationMinutes = <?=json_encode($duration)?>;
let seconds = durationMinutes*60;
const timerEl = document.getElementById('timer');

function formatTime(s){
  let m=Math.floor(s/60); let sec=s%60;
  return m+':'+(sec<10?'0':'')+sec;
}
timerEl.textContent = formatTime(seconds);
let autosaveInterval = setInterval(()=> {
  seconds--;
  timerEl.textContent = formatTime(seconds);
  autosave();
  if(seconds<=0){ clearInterval(autosaveInterval); alert('Time up! Auto submitting.'); submitExam(true); }
},1000);

function autosave(){
  let fd = new FormData(document.getElementById('examForm'));
  fd.append('action','autosave');
  fetch('submit_exam.php', { method:'POST', body:fd }).then(r=>r.json()).then(data=>{
    // optionally show autosave status
  });
}

function submitExam(auto=false){
  if(!auto && !confirm('Submit exam now?')) return;
  let fd = new FormData(document.getElementById('examForm'));
  fd.append('action','submit');
  fetch('submit_exam.php',{ method:'POST', body:fd }).then(r=>r.json()).then(data=>{
    if(data.success){
      alert('Submitted. Score: ' + (data.score ?? 'Pending'));
      window.location.href = 'view_result.php?attempt_id=' + <?=json_encode($attempt_id)?>;
    } else alert('Error submitting');
  });
}
</script>
</body></html>
