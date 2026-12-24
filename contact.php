<?php
/**
 * Contact form handler — stores messages in the database.
 */
require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(url('index.php#contact'));
}

csrf_verify();

// Honeypot: real visitors never see or fill the "website" field.
if (trim(input_str($_POST['website'] ?? '')) !== '') {
    flash_set('success', 'Thanks for reaching out! Your message has been sent — we usually reply within a day.');
    redirect(url('index.php#contact'));
}

if (!content_tables_ready()) {
    flash_set('error', 'The contact form is not available until the database upgrade has been run (open upgrade.php once).');
    redirect(url('index.php#contact'));
}

$name    = trim(input_str($_POST['name'] ?? ''));
$email   = trim(input_str($_POST['email'] ?? ''));
$subject = trim(input_str($_POST['subject'] ?? ''));
$message = trim(input_str($_POST['message'] ?? ''));

if ($name === '' || mb_strlen($name) > 100) {
    flash_set('error', 'Please enter your name (up to 100 characters).');
    redirect(url('index.php#contact'));
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 200) {
    flash_set('error', 'Please enter a valid email address.');
    redirect(url('index.php#contact'));
}
if ($subject === '' || mb_strlen($subject) > 200) {
    flash_set('error', 'Please enter a subject (up to 200 characters).');
    redirect(url('index.php#contact'));
}
if ($message === '' || mb_strlen($message) > 3000) {
    flash_set('error', 'Please write a message (up to 3000 characters).');
    redirect(url('index.php#contact'));
}

db_insert(
    'INSERT INTO contact_messages (name, email, subject, message, created_at) VALUES (?, ?, ?, ?, NOW())',
    [$name, $email, $subject, $message]
);

flash_set('success', 'Thanks for reaching out! Your message has been sent — we usually reply within a day.');
redirect(url('index.php#contact'));
