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
$old     = ['name' => $name, 'email' => $email, 'subject' => $subject, 'message' => $message];
$fail    = static function (string $error) use ($old): void {
    form_stash_set('contact', $old);
    flash_set('error', $error);
    redirect(url('index.php#contact'));
};

$lastSent = (int) ($_SESSION['contact_last_sent'] ?? 0);
if ($lastSent > 0 && time() - $lastSent < CONTACT_COOLDOWN_SECONDS) {
    $fail('Your last message was just sent. Please wait a moment before sending another.');
}

if ($name === '' || mb_strlen($name) > 100) {
    $fail('Please enter your name (up to 100 characters).');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 200) {
    $fail('Please enter a valid email address.');
}
if ($subject === '' || mb_strlen($subject) > 200) {
    $fail('Please enter a subject (up to 200 characters).');
}
if ($message === '' || mb_strlen($message) > 3000) {
    $fail('Please write a message (up to 3000 characters).');
}

db_insert(
    'INSERT INTO contact_messages (name, email, subject, message, created_at) VALUES (?, ?, ?, ?, NOW())',
    [$name, $email, $subject, $message]
);
$_SESSION['contact_last_sent'] = time();
unset($_SESSION['form_stash']['contact']);

flash_set('success', 'Thanks for reaching out! Your message has been sent — we usually reply within a day.');
redirect(url('index.php#contact'));
