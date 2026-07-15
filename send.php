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
