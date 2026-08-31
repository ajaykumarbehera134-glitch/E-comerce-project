<?php
/**
 * STARK TECHNOLOGIES — Logout Handler
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

auth_logout();
set_flash('info', 'Session safely terminated. Goodbye.');
header('Location: ' . BASE_URL . '/index.php');
exit;
