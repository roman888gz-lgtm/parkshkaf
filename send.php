<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, max-age=0');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

const RATE_LIMIT = 8;
const RATE_WINDOW = 600;

function clientIp(): string
{
    // nginx на хостинге передаёт реальный адрес в X-Real-IP / X-Forwarded-For.
    // Приватные и служебные диапазоны отбрасываем, иначе все клиенты получат один ключ.
    $candidates = array();
    if (!empty($_SERVER['HTTP_X_REAL_IP'])) {
        $candidates[] = (string) $_SERVER['HTTP_X_REAL_IP'];
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
        $candidates[] = trim($parts[0]);
    }
    $candidates[] = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    foreach ($candidates as $candidate) {
        if (filter_var($candidate, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return $candidate;
        }
    }
    $fallback = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    return $fallback !== '' ? $fallback : '0.0.0.0';
}

/**
 * Простой файловый лимит по IP: хранит метки времени в _data/ratelimit (закрыт снаружи).
 * Возвращает true, если лимит уже исчерпан.
 */
function rateLimitHit(string $bucket, int $limit, int $window): bool
{
    $dir = __DIR__ . '/_data/ratelimit';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return false;
    }
    $file = $dir . '/' . hash('sha256', $bucket) . '.json';
    $now = time();
    $hits = array();
    if (is_file($file)) {
        $data = json_decode((string) @file_get_contents($file), true);
        if (is_array($data) && isset($data['hits']) && is_array($data['hits'])) {
            $hits = $data['hits'];
        }
    }
    $hits = array_values(array_filter($hits, function ($ts) use ($now, $window) {
        return is_int($ts) && $ts > $now - $window;
    }));
    if (count($hits) >= $limit) {
        return true;
    }
    $hits[] = $now;
    @file_put_contents($file, json_encode(array('hits' => $hits)), LOCK_EX);
    if (function_exists('random_int') && random_int(1, 50) === 1) {
        foreach ((array) glob($dir . '/*.json') as $old) {
            if (is_file($old) && filemtime($old) < $now - 86400) {
                @unlink($old);
            }
        }
    }
    return false;
}

// Honeypot: скрытое поле заполняют только боты. Отвечаем «ok», чтобы не подсказывать.
if (trim((string) ($_POST['company'] ?? '')) !== '') {
    echo json_encode(['ok' => true]);
    exit;
}

if (rateLimitHit('lead:' . clientIp(), RATE_LIMIT, RATE_WINDOW)) {
    http_response_code(429);
    header('Retry-After: ' . RATE_WINDOW);
    echo json_encode(['ok' => false, 'error' => 'Too many requests']);
    exit;
}

function cleanValue(string $value, int $limit = 1000): string
{
    $value = trim(str_replace(["\r", "\n"], ' ', $value));
    return function_exists('mb_substr')
        ? mb_substr($value, 0, $limit, 'UTF-8')
        : substr($value, 0, $limit);
}

function postValue(string $key, int $limit = 1000): string
{
    return cleanValue((string) ($_POST[$key] ?? ''), $limit);
}

function stringLength(string $value): int
{
    return function_exists('mb_strlen')
        ? mb_strlen($value, 'UTF-8')
        : strlen($value);
}

// Reject cross-site browser requests. Requests without an Origin header are allowed
// so that ordinary HTML form submissions keep working.
$origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origin !== '') {
    $host = parse_url($origin, PHP_URL_HOST);
    $allowedHosts = ['parkshkaf.ru', 'www.parkshkaf.ru'];
    if (!is_string($host) || !in_array($host, $allowedHosts, true)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Forbidden origin']);
        exit;
    }
}

$name = postValue('name', 120);
$phone = postValue('phone', 64);
$model = postValue('model', 160);
$quizAnswers = postValue('quiz_answers', 1200);
$message = postValue('message', 2000);
$pageUrl = postValue('page_url', 1200);
$formName = preg_replace('/[^a-z0-9_-]/i', '', postValue('form-name', 80)) ?: 'website';
$consent = strtolower(postValue('consent', 16));
$consentVersion = postValue('consent_version', 32);
$privacyVersion = postValue('privacy_version', 32);

const CONSENT_VERSION = '2026-07-15';
const PRIVACY_VERSION = '2026-07-15';

if (stringLength(preg_replace('/\D+/', '', $phone)) < 5) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Invalid phone']);
    exit;
}

// Server-side verification prevents a direct POST from bypassing the consent checkbox.
if ($consent !== 'yes'
    || !hash_equals(CONSENT_VERSION, $consentVersion)
    || !hash_equals(PRIVACY_VERSION, $privacyVersion)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Consent is required']);
    exit;
}

$submittedAt = date('c');

$lines = [
    'Новая заявка с сайта ПАРКШКАФ',
    '',
    'Имя: ' . ($name !== '' ? $name : 'Не указано'),
    'Телефон: ' . $phone,
    'Форма: ' . $formName,
];

// These fields are the consent evidence retained with the lead in the mailbox.
$lines[] = 'PD consent: confirmed';
$lines[] = 'Consent version: ' . CONSENT_VERSION;
$lines[] = 'Privacy policy version: ' . PRIVACY_VERSION;
$lines[] = 'Server timestamp: ' . $submittedAt;

if ($model !== '') {
    $lines[] = 'Модель: ' . $model;
}
if ($quizAnswers !== '') {
    $lines[] = 'Ответы квиза: ' . $quizAnswers;
}
if ($message !== '') {
    $lines[] = 'Комментарий: ' . $message;
}
if ($pageUrl !== '') {
    $lines[] = 'Страница: ' . $pageUrl;
}
$lines[] = 'Время сервера: ' . date('c');

$recipient = 'master@parkshkaf.ru';
$subject = '=?UTF-8?B?' . base64_encode('Новая заявка с сайта ПАРКШКАФ') . '?=';
$headers = [
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'From: Parkshkaf <no-reply@parkshkaf.ru>',
];

if (!mail($recipient, $subject, implode("\n", $lines), implode("\r\n", $headers))) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Could not send message']);
    exit;
}

echo json_encode(['ok' => true]);
