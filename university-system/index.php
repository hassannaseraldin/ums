<?php
require_once __DIR__ . '/includes/helpers.php';
if (is_logged_in()) {
    redirect_to(dashboard_path_by_role(current_user()['role_name']));
}
redirect_to('auth/login.php');
