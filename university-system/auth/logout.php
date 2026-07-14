<?php
require_once __DIR__ . '/../includes/auth.php';
if (is_logged_in()) {
    log_action($conn, (int)current_user()['id'], 'Logged out', 'auth', null);
}
session_destroy();
session_start();
set_flash('success', 'You have been logged out.');
redirect_to('auth/login.php');
