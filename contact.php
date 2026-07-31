<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

// Honeypot — bots fill this; humans leave it empty
if (!empty($_POST['website'] ?? '')) {
    echo json_encode(['ok' => true, 'message' => 'Thanks! We will get back to you shortly.']);
    exit;
}

function clip(string $value, int $max): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $max);
    }
    return substr($value, 0, $max);
}

function text_len(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value);
    }
    return strlen($value);
}

function clean_text(string $value, int $max = 2000): string
{
    $value = trim(strip_tags($value));
    $value = preg_replace('/[\r\n]+/', ' ', $value) ?? $value;
    return clip($value, $max);
}

function clean_multiline(string $value, int $max = 5000): string
{
    $value = trim(strip_tags($value));
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    return clip($value, $max);
}

$name = clean_text((string) ($_POST['name'] ?? ''), 120);
$email = trim((string) ($_POST['email'] ?? ''));
$phone = clean_text((string) ($_POST['phone'] ?? ''), 40);
$company = clean_text((string) ($_POST['company'] ?? ''), 120);
$interest = clean_text((string) ($_POST['interest'] ?? ''), 120);
$message = clean_multiline((string) ($_POST['message'] ?? ''), 4000);

$errors = [];
if ($name === '' || text_len($name) < 2) {
    $errors[] = 'Please enter your name.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}
if ($message === '' || text_len($message) < 10) {
    $errors[] = 'Please enter a message (at least 10 characters).';
}

if ($errors) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => implode(' ', $errors)]);
    exit;
}

$to = 'coditiumpms@gmail.com';
$subject = 'Coditium contact: ' . ($interest !== '' ? $interest : 'General inquiry') . ' — ' . $name;

$bodyLines = [
    'New contact request from the Coditium website',
    str_repeat('-', 48),
    'Name: ' . $name,
    'Email: ' . $email,
    'Phone: ' . ($phone !== '' ? $phone : '—'),
    'Company: ' . ($company !== '' ? $company : '—'),
    'Interest: ' . ($interest !== '' ? $interest : '—'),
    '',
    'Message:',
    $message,
    '',
    str_repeat('-', 48),
    'Sent: ' . gmdate('Y-m-d H:i:s') . ' UTC',
    'IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'),
];
$body = implode("\n", $bodyLines);

$host = preg_replace('/[^a-zA-Z0-9.-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
$fromAddress = 'noreply@' . $host;

$headers = [
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'From: Coditium Website <' . $fromAddress . '>',
    'Reply-To: ' . $name . ' <' . $email . '>',
    'X-Mailer: PHP/' . PHP_VERSION,
];

$encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
$sent = @mail($to, $encodedSubject, $body, implode("\r\n", $headers));

if (!$sent) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => 'Sorry, we could not send your message right now. Please email coditiumpms@gmail.com or try WhatsApp.',
    ]);
    exit;
}

echo json_encode([
    'ok' => true,
    'message' => 'Thanks! Your message was sent. We will get back to you soon.',
]);
