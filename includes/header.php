<?php $user = current_user(); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(config('app.name')) ?></title>
    <link rel="stylesheet" href="<?= e(url('/assets/style.css')) ?>">
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= e(url('/index.php')) ?>"><?= e(config('app.name')) ?></a>
    <nav>
        <?php if ($user): ?>
            <a href="<?= e(url('/applications.php')) ?>">Applications</a>
            <a href="<?= e(url('/profile.php')) ?>">Profile</a>
            <a href="<?= e(url('/logout.php')) ?>">Logout</a>
        <?php else: ?>
            <a href="<?= e(url('/login.php')) ?>">Login</a>
            <a href="<?= e(url('/register.php')) ?>">Register</a>
        <?php endif; ?>
    </nav>
</header>
<main class="container">
<?php if ($message = flash('success')): ?><div class="alert success"><?= e($message) ?></div><?php endif; ?>
<?php if ($message = flash('error')): ?><div class="alert error"><?= e($message) ?></div><?php endif; ?>

