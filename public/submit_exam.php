<?php
require_once __DIR__ . '/../app/helpers.php';
require_login();
$u=current_user(); if($u['role']!=='student'){ echo json_encode(['success'=>false]); exit; }
$action = $_POST['action'] ?? '';
$attempt_id = intval($_POST['attempt_id'] ?? 0);
$pdo = db_connect();

// fetch attempt & exam
$stmt = $pdo->prepare("SELECT a.*, e.duration_minutes, e.id as exam_id FROM attempts a JOIN exams e ON e.id=a.exam_id WHERE a.id=? AND a.student_id=?");
$stmt->execute([$attempt_id, $u['id']]); $att = $stmt->fetch();
if(!$att){ echo json_encode(['success'=>false,'msg'=>'Attempt not found']); exit; }

// process each question answer
$question_ids = $_POST['question_ids'] ?? [];
foreach($question_ids as $qid){
    $qid = intval($qid);
    $field = 'ans_'.$qid;
    $ans = $_POST[$field] ?? null;
    // update answers
    $up = $pdo->prepare("UPDATE answers SET answer=? WHERE attempt_id=? AND question_id=?");
    $up->execute([$ans,$attempt_id,$qid]);
}

// if submit -> grade auto for MCQ/TF
if($action==='submit'){
    // grade
    $s = $pdo->prepare("SELECT a.id as aid,a.question_id,a.answer,q.qtype,q.correct FROM answers a JOIN questions q ON q.id=a.question_id WHERE a.attempt_id=?");
    $s->execute([$attempt_id]);
    $rows = $s->fetchAll();
    $correctCount=0; $total= count($rows);
    foreach($rows as $r){
        $is_correct = null;
        if($r['qtype']=='mcq' || $r['qtype']=='tf'){
            $is_correct = (trim(strtolower($r['answer'] ?? '')) === trim(strtolower($r['correct'] ?? ''))) ? 1 : 0;
            if($is_correct) $correctCount++;
        } else {
            $is_correct = null; // needs manual grading
        }
        $uup = $pdo->prepare("UPDATE answers SET is_correct=? WHERE id=?");
        $uup->execute([$is_correct,$r['aid']]);
    }
    // compute score: only count auto-graded ones proportionally
    $autoTotal = 0; $autoCorrect = 0;
    foreach($rows as $r){
        if($r['qtype']=='mcq' || $r['qtype']=='tf'){ $autoTotal++; if(trim(strtolower($r['answer']??''))===trim(strtolower($r['correct']??''))) $autoCorrect++; }
    }
    $score=0;
    if($autoTotal>0) $score = ($autoCorrect / $autoTotal) * 100; // percent of auto-graded questions
    // update attempt
    $up = $pdo->prepare("UPDATE attempts SET submitted_at=NOW(), score=?, status='submitted' WHERE id=?");
    $up->execute([$score,$attempt_id]);
    echo json_encode(['success'=>true,'score'=>$score]);
    exit;
}

// autosave response
echo json_encode(['success'=>true]);
exit;
