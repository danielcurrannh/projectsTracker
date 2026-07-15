<?php require __DIR__ . '/../includes/bootstrap.php'; ?>
<?php require __DIR__ . '/../includes/header.php'; ?>
<section class="panel">
    <h1>Jira-style LAMP Issue Tracker</h1>
    <p>Create applications, track tickets, comment on work, and connect tickets to GitHub branches.</p>
    <?php if (current_user()): ?>
        <a class="button" href="<?= e(url('/applications.php')) ?>">Open Applications</a>
    <?php else: ?>
        <a class="button" href="<?= e(url('/register.php')) ?>">Create Account</a>
        <a class="button secondary" href="<?= e(url('/login.php')) ?>">Sign In</a>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

