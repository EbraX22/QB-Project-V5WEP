<?php
// ===== AI + Admin settings =====

define('AI_API_KEY','AQ.Ab8RN6JimQuImP49krkZ-wRRYIxDLPRq4fwgpfIgd2oOWnhoHg');

define('AI_MODEL','gemini-3.5-flash-lite');
define('AI_FALLBACK_MODEL','gemini-3.5-flash-lite');
define(
    'AI_URL',
    'https://generativelanguage.googleapis.com/v1beta/models/' .
    AI_MODEL . ':generateContent'
);

define('AUTO_APPROVE',true);

define('AI_SOLVE_MISSING', true);

define('AUTO_APPROVE_AI_SOLVED', true);

define('MAX_IMAGE_BYTES',20*1024*1024);

define('ALLOWED_MIME', [
    'image/jpeg',
    'image/png',
    'image/webp',
    'image/gif',
    'application/pdf'
]);

define('ADMIN_PASSWORD_HASH','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');