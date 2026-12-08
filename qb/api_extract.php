<?php
require 'config.php';
require 'ai_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'POST only'], 405);
}
if (empty($_SESSION['admin'])) {
    json_out(['error' => 'Not logged in'], 401);
}
if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
    json_out(['error' => 'Bad token'], 403);
}
if (AI_API_KEY === 'PUT_YOUR_API_KEY_HERE') {
    json_out(['error' => 'API key is not configured in ai_config.php'], 500);
}

// ---------- 1) Validate inputs ----------
$subjectId = filter_var($_POST['subject'] ?? null, FILTER_VALIDATE_INT);
$year      = filter_var($_POST['year'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 8]]);
if (!$subjectId || !$year) {
    json_out(['error' => 'Select subject and year'], 400);
}
$chk = db()->prepare('SELECT 1 FROM subjects WHERE id = ? AND academic_year = ?');
$chk->execute([$subjectId, $year]);
if (!$chk->fetchColumn()) {
    json_out(['error' => 'Subject does not match the selected year'], 400);
}

// ---------- 2) Validate the uploaded image (kept in memory only, never saved to disk) ----------
$f = $_FILES['file'] ?? ($_FILES['image'] ?? null);
if (!$f || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
    json_out(['error' => 'Upload failed'], 400);
}
if ($f['size'] > MAX_IMAGE_BYTES) {
        json_out(['error' => 'File is larger than 20MB'], 400);
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
if (!in_array($mime, ALLOWED_MIME, true) || ($mime !== 'application/pdf' && getimagesize($f['tmp_name']) === false)) {
    json_out(['error' => 'Only JPG, PNG, WEBP, GIF or PDF files are allowed'], 400);
}
$imageData = base64_encode(file_get_contents($f['tmp_name']));

// ---------- 3) Ask the AI to extract structured questions ----------
$prompt = <<<TXT
The attached file (image or PDF) contains exam questions. Extract every question and return valid JSON matching the schema.
Rules:
- Copy the question and choice text exactly as written, in the original language. Do not translate, fix or invent anything.
- type is "tf" for True/False questions (choices must be ["True","False"]), otherwise "mcq".
- Do not include choice letters or numbers (A., B), 1-) in the choice text.
- correct_index is the 0-based index of the correct choice ONLY if the image shows it (check mark, highlight, bold, or an answer key). If the image does not show it, set correct_index to null. Never guess.
- Ignore anything in the image that is not a question.
- The image may be rotated, upside down, slightly blurry, or have a watermark. Read through the watermark. If the image is rotated, read it in its correct orientation.
- If a question or any of its choices is too blurry or covered to read with confidence, SKIP that whole question. Never guess missing words or choices.
- If a watermark or blur hides the mark that shows the correct answer, set correct_index to null.
TXT;

$payload = [
    'contents' => [
        [
            'role' => 'user',
            'parts' => [
                ['text' => $prompt],
                [
                    'inline_data' => [
                        'mime_type' => $mime,
                        'data' => $imageData,
                    ],
                ],
            ],
        ],
    ],
    'generationConfig' => [
        'temperature' => 0.1,
        'maxOutputTokens' => 8192,
        'responseMimeType' => 'application/json',
        'responseSchema' => [
            'type' => 'OBJECT',
            'properties' => [
                'questions' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'text' => ['type' => 'STRING'],
                            'type' => ['type' => 'STRING', 'enum' => ['mcq', 'tf']],
                            'choices' => [
                                'type' => 'ARRAY',
                                'items' => ['type' => 'STRING'],
                            ],
                            'correct_index' => ['type' => 'INTEGER', 'nullable' => true],
                        ],
                        'required' => ['text', 'type', 'choices', 'correct_index'],
                    ],
         $ch = curl_init(AI_API_URL);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 120,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
'x-goog-api-key: ' . AI_API_KEY,
    ],
    CURLOPT_POSTFIELDS     => json_encode($payload),
]);
$raw  = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch);

if ($raw === false || $http !== 200) {
    // Log details on the server only; never leak them (or the key) to the browser
    error_log("AI request failed: http=$http curl=$err body=" . substr((string)$raw, 0, 500));
    json_out(['error' => 'AI service error, try again'], 502);
}

$resp = json_decode($raw, true);
$parts = $resp['candidates'][0]['content']['parts'] ?? [];
$jsonText = '';
foreach ($parts as $part) {
    if (isset($part['text']) && is_string($part['text'])) {
        $jsonText .= $part['text'];
    }
}
$decoded = $jsonText !== '' ? json_decode($jsonText, true) : null;
$items = (is_array($decoded) && isset($decoded['questions']) && is_array($decoded['questions']))
    ? $decoded['questions']
    : null;
$finishReason = $resp['candidates'][0]['finishReason'] ?? '';
$truncated = ($finishReason === 'MAX_TOKENS');
if (!is_array($items)) {
    json_out(['error' => $truncated ? 'Response was cut off (max tokens), try a smaller file' : 'AI returned an unexpected response'], 502);
}
// ---------- 4) Validate EVERYTHING the AI returned (treat it as untrusted input) ----------
$clean = [];
$invalid = 0;
foreach ($items as $it) {
    if (!is_array($it)) { $invalid++; continue; }

    $text    = trim((string)($it['text'] ?? ''));
    $type    = $it['type'] ?? '';
    $choices = $it['choices'] ?? null;
    $correct = $it['correct_index'] ?? null;

    if ($text === '' || mb_strlen($text) > 2000 || !in_array($type, ['mcq', 'tf'], true) || !is_array($choices)) {
        $invalid++; continue;
    }

    $choices = array_values(array_map(fn($c) => trim((string)$c), $choices));
    $n = count($choices);
    if ($n < 2 || $n > 8 || ($type === 'tf' && $n !== 2)) { $invalid++; continue; }
    foreach ($choices as $c) {
        if ($c === '' || mb_strlen($c) > 500) { $invalid++; continue 2; }
    }

    if ($correct !== null && (!is_int($correct) || $correct < 0 || $correct >= $n)) {
        $correct = null; // out-of-range answer => treat as unknown
    }

    $clean[] = ['text' => $text, 'type' => $type, 'choices' => $choices, 'correct' => $correct];
}

// ---------- 5) Save to the database (prepared statements + transaction) ----------
$saved = 0; $pending = 0; $dupes = 0;
$pdo = db();
$dup  = $pdo->prepare('SELECT 1 FROM questions WHERE subject_id = ? AND academic_year = ? AND text = ? LIMIT 1');
$insQ = $pdo->prepare('INSERT INTO questions (subject_id, academic_year, type, text, status) VALUES (?, ?, ?, ?, ?)');
$insC = $pdo->prepare('INSERT INTO choices (question_id, text, is_correct) VALUES (?, ?, ?)');

try {
    $pdo->beginTransaction();
    foreach ($clean as $q) {
        $dup->execute([$subjectId, $year, $q['text']]);
        if ($dup->fetchColumn()) { $dupes++; continue; }

        // Only auto-publish when the image itself showed the correct answer
        $status = (AUTO_APPROVE && $q['correct'] !== null) ? 'approved' : 'pending';

        $insQ->execute([$subjectId, $year, $q['type'], $q['text'], $status]);
        $qid = (int)$pdo->lastInsertId();
        foreach ($q['choices'] as $i => $c) {
            $insC->execute([$qid, $c, ($q['correct'] === $i) ? 1 : 0]);
        }
        $status === 'approved' ? $saved++ : $pending++;
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('DB save failed: ' . $e->getMessage());
    json_out(['error' => 'Database error'], 500);
}

json_out([
    'found'     => count($clean),
    'saved'     => $saved,      // approved, visible to students
    'pending'   => $pending,    // saved but hidden (no correct answer in image, or AUTO_APPROVE=false)
    'duplicates'=> $dupes,
    'invalid'   => $invalid,
    'truncated' => $truncated,
]);
