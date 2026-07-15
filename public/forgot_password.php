<?php
require __DIR__ . '/../includes/bootstrap.php';
verify_csrf();
$resetLink = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        $token = bin2hex(random_bytes(32));
        $stmt = db()->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))');
        $stmt->execute([$user['id'], hash('sha256', $token)]);
        $resetLink = rtrim((string)config('app.base_url'), '/') . '/reset_password.php?token=' . urlencode($token);
        @mail($user['email'], 'Password reset', "Reset your password: {$resetLink}", 'From: ' . config('mail.from'));
    }
    flash('success', 'If that email exists, a reset link has been sent.');
}
?>
<?php require __DIR__ . '/../includes/header.php'; ?>
<form class="panel" method="post">
    <h1>Reset Password</h1>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label>Email <input name="email" type="email" required></label>
    <button>Send Reset Link</button>
    <?php if ($resetLink): ?><p class="muted">Local reset link: <a href="<?= e($resetLink) ?>"><?= e($resetLink) ?></a></p><?php endif; ?>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>

