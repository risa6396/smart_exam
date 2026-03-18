<?php
require_once 'helpers.php';
require_once 'SimpleXLSX.php';
require_login();

$u = current_user();
if ($u['role'] !== 'teacher') {
  header('Location:index.php');
  exit;
}

$err = '';
$mode = 'single';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  $mode = $_POST['mode'] ?? 'single';

  // ----------------------------
  // Bulk upload (CSV)
  // ----------------------------
  if ($mode === 'bulk') {
    if (!isset($_FILES['bulk_csv'])) {
      $err = 'CSV/XLSX file is required for bulk upload';
    } elseif ($_FILES['bulk_csv']['error'] !== UPLOAD_ERR_OK) {
      $code = $_FILES['bulk_csv']['error'];
      switch ($code) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
          $err = 'Uploaded file is too large. Check `upload_max_filesize` and `post_max_size`.';
          break;
        case UPLOAD_ERR_PARTIAL:
          $err = 'File was only partially uploaded. Please try again.';
          break;
        case UPLOAD_ERR_NO_TMP_DIR:
          $err = 'Server missing temporary folder.';
          break;
        case UPLOAD_ERR_CANT_WRITE:
          $err = 'Failed to write uploaded file to disk.';
          break;
        case UPLOAD_ERR_EXTENSION:
          $err = 'A PHP extension stopped the file upload.';
          break;
        case UPLOAD_ERR_NO_FILE:
        default:
          $err = 'No file was uploaded. Please select a CSV or XLSX file.';
      }
    } else {
      $tmp = $_FILES['bulk_csv']['tmp_name'];
      $ext = strtolower(pathinfo($_FILES['bulk_csv']['name'], PATHINFO_EXTENSION));
      $rows = [];

      if ($ext === 'csv') {
        $handle = fopen($tmp, 'r');
        if ($handle === false) {
          $err = 'Unable to read uploaded file';
        } else {
          while (($r = fgetcsv($handle)) !== false) {
            $rows[] = $r;
          }
          fclose($handle);
          $handle = null;
        }
      } elseif (in_array($ext, ['xlsx','xls'])) {
        if (!class_exists('SimpleXLSX')) {
          require_once 'SimpleXLSX.php';
        }
        $xlsx = SimpleXLSX::parse($tmp);
        if ($xlsx === false) {
          $err = 'Unable to parse XLSX file';
        } else {
          $rows = $xlsx->rows();
        }
      } else {
        $err = 'Please upload a .csv or .xlsx file';
      }

      if (!$err) {
        if (count($rows) === 0) {
          $err = 'Uploaded file is empty';
        } else {
          // Normalize header (trim + lowercase + remove BOM)
          $header = $rows[0];
          $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
          $cols = array_map(fn($c) => strtolower(trim($c)), $header);

          $required = ['question','qtype','option_a','option_b','option_c','option_d','correct','category','difficulty','marks'];
          $map = [];
          foreach ($required as $col) {
            $idx = array_search($col, $cols);
            if ($idx === false) {
              $err = "CSV/XLSX missing required column '$col'";
              break;
            }
            $map[$col] = $idx;
          }

          if (!$err) {
            $pdo = db_connect();
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO questions (teacher_id, qtype, question, option_a, option_b, option_c, option_d, correct, category, difficulty, marks) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $rowNum = 1;
            $imported = 0;
            $skipped = 0;

            for ($i = 1; $i < count($rows); $i++) {
              $rowNum = $i + 1;
              $row = $rows[$i];
              $q        = trim($row[$map['question']] ?? '');
              $type     = strtolower(trim($row[$map['qtype']] ?? 'mcq'));
              $a        = trim($row[$map['option_a']] ?? '');
              $b        = trim($row[$map['option_b']] ?? '');
              $c        = trim($row[$map['option_c']] ?? '');
              $d        = trim($row[$map['option_d']] ?? '');
              $correct  = strtolower(trim($row[$map['correct']] ?? ''));
              $category = trim($row[$map['category']] ?? '');
              $diff     = trim($row[$map['difficulty']] ?? 'easy');
              $marks    = (int)($row[$map['marks']] ?? 1);
              if ($marks <= 0) $marks = 1;

              $rowErr = '';
              if (!$q) {
                $rowErr = 'Question text required';
              } elseif (!in_array($type, ['mcq','tf','sa'])) {
                $rowErr = 'Invalid qtype';
              } elseif ($type === 'mcq') {
                if (!$a || !$b || !$c || !$d) {
                  $rowErr = 'All MCQ options are required';
                }
                if (!in_array($correct, ['a','b','c','d'])) {
                  $rowErr = 'Select correct option (A/B/C/D)';
                }
              } elseif ($type === 'tf') {
                if (!in_array($correct, ['true','false'])) {
                  $rowErr = 'Select True or False';
                }
              }

              if ($rowErr) {
                $skipped++;
                continue;
              }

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
                $marks,
              ]);
              $imported++;
            }

            $pdo->commit();

            flash("Bulk upload complete. Imported $imported questions, skipped $skipped invalid rows.");
            header('Location: teacher_dashboard.php');
            exit;
          }
        }
      }
    }
  }

  // close CSV handle if still open
  if (isset($handle) && is_resource($handle)) {
    fclose($handle);
  }

  // ----------------------------
  // Single question form
  // ----------------------------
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

  <div id="clientError" style="display:none; margin-bottom:10px;" class="card"></div>
  <form id="questionForm" method="post" enctype="multipart/form-data">

    <label>Mode</label>
    <select name="mode" id="mode" onchange="toggleMode()">
      <option value="single" <?= $mode === 'single' ? 'selected' : '' ?>>Single question</option>
      <option value="bulk" <?= $mode === 'bulk' ? 'selected' : '' ?>>Bulk upload (CSV)</option>
    </select>

    <div id="singleForm">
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
    </div>

    <div id="bulkForm" style="display:none;">
      <p>Upload a CSV file with a header row. Required columns:</p>
      <pre>question,qtype,option_a,option_b,option_c,option_d,correct,category,difficulty,marks</pre>
      <p><a href="#" onclick="downloadCsvTemplate(); return false;">Download CSV template</a></p>

      <label>CSV / Excel file</label>
      <input type="file" name="bulk_csv" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" />
    </div>

    <button id="submitBtn" class="button" type="submit">Save Question</button>
  </form>

</div>

<script>
function toggleMode(){
  var mode = document.getElementById('mode').value;
  var singleForm = document.getElementById('singleForm');
  var bulkForm = document.getElementById('bulkForm');
  singleForm.style.display = (mode === 'single') ? 'block' : 'none';
  bulkForm.style.display = (mode === 'bulk') ? 'block' : 'none';
  document.getElementById('submitBtn').textContent = (mode === 'bulk') ? 'Upload CSV' : 'Save Question';

  // Enable/disable single-form controls so HTML5 validation doesn't block when hidden
  var singleControls = singleForm.querySelectorAll('input,textarea,select');
  singleControls.forEach(function(el){
    if (mode === 'bulk') {
      el.disabled = true;
      // remove required to avoid "not focusable" validation error
      if (el.hasAttribute('required')) el.removeAttribute('required');
    } else {
      el.disabled = false;
    }
  });

  var bulkInput = document.querySelector('input[name="bulk_csv"]');
  if (bulkInput) {
    bulkInput.required = (mode === 'bulk');
  }

  toggleOptions();
}

// Client-side submit handling to surface errors and help debug non-submitting button
document.getElementById('questionForm').addEventListener('submit', function(e){
  var mode = document.getElementById('mode').value;
  var clientErr = document.getElementById('clientError');
  clientErr.style.display = 'none';
  clientErr.textContent = '';

  if (mode === 'bulk') {
    var f = document.querySelector('input[name="bulk_csv"]');
    if (!f || !f.files || f.files.length === 0) {
      e.preventDefault();
      clientErr.textContent = 'Please choose a CSV or XLSX file before uploading.';
      clientErr.style.display = 'block';
      return false;
    }
  }

  // Log submission for debugging (visible in browser console)
  console.log('Submitting form, mode=' + mode);
});

function toggleOptions(){
  var t = document.getElementById('qtype').value;
  document.getElementById('mcqOptions').style.display = (t === 'mcq') ? 'block' : 'none';
  document.getElementById('tfOptions').style.display  = (t === 'tf')  ? 'block' : 'none';
}

function downloadCsvTemplate(){
  var csv = 'question,qtype,option_a,option_b,option_c,option_d,correct,category,difficulty,marks\n' +
            'What is 2+2?,mcq,1,2,3,4,d,Math,Easy,1\n' +
            'Is the sky blue?,tf,,,,,true,Science,Easy,1\n' +
            'Explain gravity,sa,,,,,,Physics,Hard,2\n';
  var a = document.createElement('a');
  a.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
  a.download = 'questions-template.csv';
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
}

toggleMode();
</script>
</body>
</html>

