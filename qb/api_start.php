<?php
require 'config.php';

// Starts a quiz: picks the approved questions and keeps the quiz state in the session.
$subjectId = filter_input(INPUT_GET, 'subject', FILTER_VALIDATE_INT);
$year      = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 8]]);

if (!$subjectId || !$year) {
    json_out(['error' => 'Missing subject or year'], 400);
}

$stmt = db()->prepare(
    "SELECT q.id FROM questions q
     JOIN subjects s ON s.id = q.subject_id
     WHERE q.subject_id = ? AND q.academic_year = ? AND s.academic_year = q.academic_year
       AND q.status = 'approved'"
);
$stmt->execute([$subjectId, $year]);
$ids = array_map('intval', array_column($stmt->fetchAll(), 'id'));

if (!$ids) {
    unset($_SESSION['quiz']);
    json_out(['empty' => true]);
}

shuffle($ids);
$_SESSION['quiz'] = ['ids' => $ids, 'answers' => []];

json_out(['empty' => false, 'total' => count($ids), 'csrf' => csrf_token()]);
