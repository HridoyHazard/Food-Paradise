<?php
/**
 * Legacy URL — the services manager now lives in the admin area.
 */
require __DIR__ . '/includes/bootstrap.php';
redirect(url('admin/services.php'));
