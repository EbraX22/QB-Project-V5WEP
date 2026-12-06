<?php
require 'config.php';

$quiz = $_SESSION['quiz'] ?? null;
if (!$quiz || count($quiz['answers']) !== count($quiz['ids'])) {
    json_out(['error' => 'No finished quiz'], 409);
}

$total   = count($quiz['ids']);
$correct = count(array_filter($quiz['answers'], fn($a) => $a['correct']));

json_out([
    'total'   => $total,
    'correct' => $correct,
    'wrong'   => $total - $correct,
    'percent' => $total ? (int)round($correct / $total * 100) : 0,
]);
