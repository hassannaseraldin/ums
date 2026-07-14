<?php
require_once __DIR__ . '/helpers.php';
$user = current_user();
$pageTitle = $pageTitle ?? 'University System';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
<div class="app-shell">
    <?php if ($user): ?>
        <?php include __DIR__ . '/sidebar.php'; ?>
    <?php endif; ?>
    <main class="main-content <?= $user ? '' : 'auth-layout' ?>">
        <?php if ($user): ?>
            <header class="topbar">
                <div>
                    <h1><?= e($pageTitle) ?></h1>
                    <p>Welcome back, <?= e($user['full_name']) ?></p>
                </div>
                <div class="topbar-actions">
                    <span class="pill <?= e(role_badge($user['role_name'])) ?>"><?= e(str_replace('_', ' ', ucfirst($user['role_name']))) ?></span>
                    <a class="btn btn-outline" href="<?= e(base_url('auth/logout.php')) ?>">Logout</a>
                </div>
            </header>
        <?php endif; ?>
        <div class="content-wrap">
            <?php flash(); ?>
