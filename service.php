<?php
/**
 * Legacy URL — the public services page now lives at services.php.
 */
require __DIR__ . '/includes/bootstrap.php';
redirect(url('services.php'));
