<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_auth();
verify_csrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    db()->prepare('DELETE FROM applications WHERE id = ? AND owner_id = ?')->execute([(int)$_POST['id'], $user['id']]);
    flash('success', 'Application deleted.');
    redirect('/applications.php');
}

$stmt = db()->prepare('SELECT a.*, COUNT(t.id) AS ticket_count FROM applications a LEFT JOIN tickets t ON t.application_id = a.id WHERE a.owner_id = ? GROUP BY a.id ORDER BY a.created_at DESC');
$stmt->execute([$user['id']]);
$applications = $stmt->fetchAll();
?>
<?php require __DIR__ . '/../includes/header.php'; ?>
<div class="row"><h1>Applications</h1><a class="button" href="<?= e(url('/application_form.php')) ?>">Create Application</a></div>
<div class="grid">
<?php foreach ($applications as $app): ?>
    <section class="panel">
        <h2><?= e($app['name']) ?> <span class="badge"><?= e($app['application_uid']) ?></span></h2>
        <p><?= nl2br(e($app['description'])) ?></p>
        <p class="muted"><?= e($app['url']) ?> <?= $app['github_repo'] ? ' · ' . e($app['github_repo']) : '' ?></p>
        <p><?= (int)$app['ticket_count'] ?> associated tickets</p>
        <a class="button" href="<?= e(url('/application_view.php?id=' . (int)$app['id'])) ?>">Open</a>
        <a class="button secondary" href="<?= e(url('/application_form.php?id=' . (int)$app['id'])) ?>">Edit</a>
        <form method="post" style="display:inline" onsubmit="return confirm('Delete this application?')">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int)$app['id'] ?>">
            <button class="danger">Delete</button>
        </form>
    </section>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

