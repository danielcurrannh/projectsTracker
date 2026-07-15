<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_auth();
$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM applications WHERE id = ? AND owner_id = ?');
$stmt->execute([$id, $user['id']]);
$app = $stmt->fetch();
if (!$app) { redirect('/applications.php'); }

$stmt = db()->prepare('SELECT t.*, u.username FROM tickets t JOIN users u ON u.id = t.creator_id WHERE t.application_id = ? ORDER BY t.created_at DESC');
$stmt->execute([$app['id']]);
$tickets = $stmt->fetchAll();
?>
<?php require __DIR__ . '/../includes/header.php'; ?>
<section class="panel">
    <h1><?= e($app['name']) ?> <span class="badge"><?= e($app['application_uid']) ?></span></h1>
    <p><?= nl2br(e($app['description'])) ?></p>
    <p class="muted"><?= e($app['url']) ?> <?= $app['github_repo'] ? ' · ' . e($app['github_repo']) : '' ?></p>
    <a class="button" href="<?= e(url('/ticket_form.php?application_id=' . (int)$app['id'])) ?>">Create Ticket</a>
</section>
<section class="panel">
    <h2>Associated Tickets</h2>
    <table>
        <thead><tr><th>Ticket</th><th>Type</th><th>Priority</th><th>Status</th><th>Title</th><th>Branch</th><th>Creator</th></tr></thead>
        <tbody>
        <?php foreach ($tickets as $ticket): ?>
            <tr>
                <td><a href="<?= e(url('/ticket_view.php?id=' . (int)$ticket['id'])) ?>"><?= e($ticket['ticket_number']) ?></a></td>
                <td><?= e($ticket['type']) ?></td>
                <td><?= e($ticket['priority']) ?></td>
                <td><?= e($ticket['status']) ?></td>
                <td><?= e($ticket['title']) ?></td>
                <td><?= e($ticket['github_branch']) ?></td>
                <td><?= e($ticket['username']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

