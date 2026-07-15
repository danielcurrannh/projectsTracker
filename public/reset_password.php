<?php
require __DIR__ . '/../includes/bootstrap.php';
verify_csrf();

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$tokenHash = hash('sha256', $token);
$stmt = db()->prepare('SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()');
$stmt->execute([$tokenHash]);
$reset = $stmt->fetch();

if (!$reset) {
    flash('error', 'Invalid or expired reset token.');
    redirect('/forgot_password.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    if (strlen($password) < 8) {
        flash('error', 'Password must be at least 8 characters.');
    } else {
        db()->beginTransaction();
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $reset['user_id']]);
        db()->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?')->execute([$reset['id']]);
        db()->commit();
        flash('success', 'Password updated. Please sign in.');
        redirect('/login.php');
    }
}
?>
<?php require __DIR__ . '/../includes/header.php'; ?>
<form class="panel" method="post">
    <h1>Choose New Password</h1>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <label>New Password <input name="password" type="password" minlength="8" required></label>
    <button>Update Password</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>

