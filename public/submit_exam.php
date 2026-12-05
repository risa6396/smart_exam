<?php
require_once __DIR__ . '/../app/helpers.php';
require_login();

$u = current_user();
if ($u['role'] !== 'student') {
    echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
    exit;
}

$action     = $_POST['action'] ?? '';
$attempt_id = (int)($_POST['attempt_id'] ?? 0);
$pdo        = db_connect();

/* =========================
   FETCH ATTEMPT + EXAM
========================= */
$stmt = $pdo->prepare("
    SELECT a.*, e.id AS exam_id
    FROM attempts a
    JOIN exams e ON e.id = a.exam_id
    WHERE a.id = ? AND a.student_id = ?
");
$stmt->execute([$attempt_id, $u['id']]);
$att = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$att) {
    echo json_encode(['success' => false, 'msg' => 'Attempt not found']);
    exit;
}

/* =========================
   SAVE ALL ANSWERS (AUTOSAVE)
========================= */
$question_ids = $_POST['question_ids'] ?? [];

$save = $pdo->prepare("
    UPDATE answers
    SET answer = ?
    WHERE attempt_id = ? AND question_id = ?
");

foreach ($question_ids as $qid) {
    $qid   = (int)$qid;
    $field = 'ans_' . $qid;
    $ans   = $_POST[$field] ?? null;
    $save->execute([$ans, $attempt_id, $qid]);
}

/* =========================
   SUBMIT + AUTO GRADE
========================= */
if ($action === 'submit') {

    // Fetch answers + correct + marks
    $s = $pdo->prepare("
        SELECT 
            a.id AS aid,
            a.answer,
            q.qtype,
            q.correct,
            COALESCE(eq.marks, q.marks, 1) AS marks,
            q.option_a,
            q.option_b,
            q.option_c,
            q.option_d
        FROM answers a
        JOIN questions q ON q.id = a.question_id
        LEFT JOIN exam_questions eq 
               ON eq.question_id = q.id 
              AND eq.exam_id = ?
        WHERE a.attempt_id = ?
    ");
    $s->execute([$att['exam_id'], $attempt_id]);
    $rows = $s->fetchAll(PDO::FETCH_ASSOC);

    $totalMarks    = 0;
    $obtainedMarks = 0;

    $update = $pdo->prepare("
        UPDATE answers
        SET is_correct = ?, marks_awarded = ?
        WHERE id = ?
    ");

    foreach ($rows as $r) {

        $is_correct    = null;
        $marks_awarded = 0;
        $qMarks        = (int)$r['marks'];

        // Only auto-grade MCQ + TF
        if (in_array($r['qtype'], ['mcq', 'tf'])) {

            $totalMarks += $qMarks;

            // Normalize
            $student = strtolower(trim($r['answer'] ?? ''));
            $correct = strtolower(trim($r['correct'] ?? ''));

            $student = preg_replace('/\s+/', '', $student);
            $correct = preg_replace('/\s+/', '', $correct);

            $is_correct = 0;

            // Case 1: correct stored as a/b/c/d/true/false
            if (in_array($correct, ['a','b','c','d','true','false'])) {
                if ($student === $correct) {
                    $is_correct = 1;
                }
            } 
            // Case 2: correct stored as full option text
            else {
                $map = [
                    'a' => strtolower(trim($r['option_a'] ?? '')),
                    'b' => strtolower(trim($r['option_b'] ?? '')),
                    'c' => strtolower(trim($r['option_c'] ?? '')),
                    'd' => strtolower(trim($r['option_d'] ?? '')),
                ];

                if (isset($map[$student])) {
                    $chosenText  = preg_replace('/\s+/', '', $map[$student]);
                    $correctText = preg_replace('/\s+/', '', $correct);

                    if ($chosenText === $correctText) {
                        $is_correct = 1;
                    }
                }
            }

            if ($is_correct === 1) {
                $marks_awarded  = $qMarks;
                $obtainedMarks += $qMarks;
            }
        }

        // Save grading result
        $update->execute([
            $is_correct,
            $marks_awarded,
            $r['aid']
        ]);
    }

    /* =========================
       FINAL SCORE CALCULATION
    ========================= */
    $percent = 0;
    if ($totalMarks > 0) {
        $percent = round(($obtainedMarks / $totalMarks) * 100, 2);
    }

    $up = $pdo->prepare("
    UPDATE attempts
    SET submitted_at = NOW(),
        score = ?,              -- percentage
        total_marks = ?,        -- raw total
        obtained_marks = ?,     -- raw obtained
        status = 'submitted'
    WHERE id = ?
");
$up->execute([
    $percent,
    $totalMarks,
    $obtainedMarks,
    $attempt_id
]);


    echo json_encode([
        'success'         => true,
        'total_marks'    => $totalMarks,
        'obtained_marks' => $obtainedMarks,
        'percentage'     => $percent
    ]);
    exit;
}

/* =========================
   AUTOSAVE RESPONSE
========================= */
echo json_encode(['success' => true]);
exit;
