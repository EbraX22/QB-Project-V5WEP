<?php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'POST only'], 405);
}

$quiz = $_SESSION['quiz'] ?? null;
if (!$quiz) {
    json_out(['error' => 'No active quiz'], 400);
}

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) {
    json_out(['error' => 'Bad JSON'], 400);
}

// CSRF check
if (!hash_equals($_SESSION['csrf'] ?? '', (string)($in['csrf'] ?? ''))) {
    json_out(['error' => 'Bad token'], 403);
}

$index    = filter_var($in['index'] ?? null, FILTER_VALIDATE_INT);
$choiceId = filter_var($in['choice_id'] ?? null, FILTER_VALIDATE_INT);
$total    = count($quiz['ids']);

if ($index === false || $choiceId === false || $index < 0 || $index >= $total) {
    json_out(['error' => 'Bad input'], 400);
}
// One answer per question, in order
if (isset($quiz['answers'][$index]) || $index !== count($quiz['answers'])) {
    json_out(['error' => 'Already answered or out of order'], 403);
}

$qid = $quiz['ids'][$index];

// Make sure the chosen choice belongs to this question
$stmt = db()->prepare('SELECT id, is_correct FROM choices WHERE question_id = ?');
$stmt->execute([$qid]);
$choices = $stmt->fetchAll();

$ids = array_column($choices, 'id');
if (!in_array($choiceId, array_map('intval', $ids), true)) {
    json_out(['error' => 'Invalid choice'], 400);
}

$correctId = null;
foreach ($choices as $c) {
    if ((int)$c['is_correct'] === 1) {
        $correctId = (int)$c['id'];
    }
}

$isCorrect = ($choiceId === $correctId);
$_SESSION['quiz']['answers'][$index] = [
    'choice_id' => $choiceId,
    'correct'   => $isCorrect,
];

json_out([
    'correct'           => $isCorrect,
    'correct_choice_id' => $correctId,
    'finished'          => count($_SESSION['quiz']['answers']) === $total,
]);
