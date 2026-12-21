<?php
require __DIR__ . '/includes/bootstrap.php';

logout_user();
session_start();
flash_set('success', 'You have been signed out. See you soon!');
redirect(url('index.php'));
