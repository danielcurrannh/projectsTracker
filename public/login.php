<?php
require __DIR__ . '/../includes/bootstrap.php';
verify_csrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = (int)$user['id'];
        redirect('/applications.php');
    }
    flash('error', 'Invalid email or password.');
}
?>
<?php require __DIR__ . '/../includes/header.php'; ?>
<form class="panel" method="post">
    <h1>Sign In</h1>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label>Email <input name="email" type="email" required></label>
    <label>Password <input name="password" type="password" required></label>
    <button>Sign In</button>
    <p><a href="<?= e(url('/forgot_password.php')) ?>">Forgot your password?</a></p>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>

