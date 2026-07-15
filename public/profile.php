<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_auth();
verify_csrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $githubUsername = trim($_POST['github_username'] ?? '');
    $githubToken = trim($_POST['github_token'] ?? '');
    $stmt = db()->prepare('UPDATE users SET github_username = ?, github_token = COALESCE(NULLIF(?, \'\'), github_token) WHERE id = ?');
    $stmt->execute([$githubUsername ?: null, $githubToken, $user['id']]);
    flash('success', 'GitHub profile updated.');
    redirect('/profile.php');
}
?>
<?php require __DIR__ . '/../includes/header.php'; ?>
<form class="panel" method="post">
    <h1>Profile</h1>
    <p><strong>Username:</strong> <?= e($user['username']) ?> &nbsp; <strong>Email:</strong> <?= e($user['email']) ?></p>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label>GitHub Username <input name="github_username" value="<?= e($user['github_username']) ?>"></label>
    <label>GitHub Token <input name="github_token" type="password" placeholder="Leave blank to keep current token"></label>
    <button>Link GitHub Account</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>

