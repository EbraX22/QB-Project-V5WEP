<?php
require 'config.php';

// Returns ONE question (without the correct answer) by its index in the quiz.
$quiz = $_SESSION['quiz'] ?? null;
if (!$quiz) {
    json_out(['error' => 'No active quiz'], 400);
}

$index = filter_input(INPUT_GET, 'index', FILTER_VALIDATE_INT);
$total = count($quiz['ids']);
$answered = count($quiz['answers']);

if ($index === false || $index === null || $index < 0) {
    json_out(['error' => 'Bad index'], 400);
}
if ($index >= $total) {
    json_out(['done' => true]);
}
// The student can't skip ahead: only the current (first unanswered) question
if ($index > $answered) {
    json_out(['error' => 'Answer the previous questions first'], 403);
}

$qid = $quiz['ids'][$index];

$q = db()->prepare('SELECT id, type, text FROM questions WHERE id = ?');
$q->execute([$qid]);
$question = $q->fetch();

// NOTE: is_correct is NOT selected on purpose
$c = db()->prepare('SELECT id, text FROM choices WHERE question_id = ? ORDER BY id');
$c->execute([$qid]);
$choices = $c->fetchAll();

json_out([
    'done'     => false,
    'index'    => $index,
    'total'    => $total,
    'type'     => $question['type'],
    'text'     => $question['text'],
    'choices'  => $choices,
    'answered' => isset($quiz['answers'][$index]),
]);
