<?php
$flashMessage = take_flash();
$user = current_user();
$title = $title ?? 'MindWell';
?>
<!doctype html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="MindWell connects people with caring mental health support.">
    <title><?= e($title) ?> | MindWell</title>
    <link rel="stylesheet" href="<?= e($assetBase ?? 'assets') ?>/css/style.css">
</head>
<body data-api-url="<?= e($assetBase ?? 'assets') === '../assets' ? 'api.php' : 'api.php' ?>">
<header class="site-header">
    <a class="brand" href="index.php?page=home" aria-label="MindWell home">
        <span class="brand-mark" aria-hidden="true">m</span>
        <span>mindwell<span class="brand-dot">.</span></span>
    </a>
    <button class="menu-toggle" type="button" aria-label="Open menu" aria-expanded="false">☰</button>
    <nav class="site-nav" aria-label="Main navigation">
        <?php if ($user): ?>
            <a href="index.php?page=dashboard">Dashboard</a>
            <?php if ($user['role'] === 'admin'): ?>
                <a href="index.php?page=users">Users</a>
                <a href="index.php?page=counsellors">Counsellors</a>
                <a href="index.php?page=clients">Clients</a>
            <?php endif; ?>
            <?php if ($user['role'] !== 'client'): ?>
                <a href="index.php?page=sessions">Sessions</a>
            <?php else: ?>
                <a href="index.php?page=sessions">My sessions</a>
            <?php endif; ?>
            <span class="nav-user"><?= e($user['username']) ?></span>
            <form class="inline-form" method="post" action="index.php">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="logout">
                <button class="button button-quiet button-small" type="submit">Sign out</button>
            </form>
        <?php else: ?>
            <a href="index.php?page=home">Home</a>
            <a href="index.php?page=login">Sign in</a>
            <a class="button button-small" href="index.php?page=register">Get started</a>
        <?php endif; ?>
    </nav>
</header>
<main>
    <?php if ($flashMessage): ?>
        <div class="flash flash-<?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></div>
    <?php endif; ?>
