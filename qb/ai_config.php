<?php
// ===== AI + Admin settings =====

// الأفضل تحط الـ key كـ environment variable (ANTHROPIC_API_KEY) بدل ما تكتبه هنا.
// ماترفعش الملف ده على GitHub لو فيه key حقيقي!
define('AI_API_KEY', getenv('GEMINI_API_KEY') ?: 'AIzaSy...');
const AI_API_URL = 'https://generativelanguage.googleapis.com/v1beta/models/https://generativelanguage.googleapis.com/v1beta/models/' . AI_MODEL . ':generateContent';
const AI_MODEL = 'gemini-2.5-flash';
// true  => الأسئلة اللي الـ AI لقى إجابتها الصح في الصورة بتتحفظ 'approved' على طول
// false => كل الأسئلة بتتحفظ 'pending' ومش هتظهر للطلبة لحد ما تتراجع
const AUTO_APPROVE = true;

const MAX_IMAGE_BYTES = 20 * 1024 * 1024; // 20 MB
'application/pdf' 
const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'];
// الباسورد الافتراضي: change-me-now  ← غيّره!
// لتوليد hash جديد:  php -r "echo password_hash('باسوردك', PASSWORD_DEFAULT);"
const ADMIN_PASSWORD_HASH = '$2y$10$apDZ0CpsC0MBFBkPQk4tOeX7RtLc85ThvNY8DSJaiSCTCApp3sD0a';
