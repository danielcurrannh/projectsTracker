<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_auth();
verify_csrf();
$id = (int)($_GET['id'] ?? 0);
$applicationId = (int)($_GET['application_id'] ?? 0);
$ticket = ['type' => 'Issue', 'priority' => 'Mid', 'title' => '', 'github_branch' => '', 'application_id' => $applicationId];

if ($id) {
    $stmt = db()->prepare('SELECT t.* FROM tickets t JOIN applications a ON a.id = t.application_id WHERE t.id = ? AND t.creator_id = ? AND a.owner_id = ?');
    $stmt->execute([$id, $user['id'], $user['id']]);
    $ticket = $stmt->fetch() ?: $ticket;
    $applicationId = (int)$ticket['application_id'];
}

$stmt = db()->prepare('SELECT * FROM applications WHERE id = ? AND owner_id = ?');
$stmt->execute([$applicationId, $user['id']]);
$app = $stmt->fetch();
if (!$app) { redirect('/applications.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? 'Issue';
    $priority = $_POST['priority'] ?? 'Mid';
    $title = trim($_POST['title'] ?? '');
    $branch = trim($_POST['github_branch'] ?? '');

    if ($title === '') {
        flash('error', 'Ticket title is required.');
    } elseif ($id) {
        db()->prepare('UPDATE tickets SET type = ?, priority = ?, title = ?, github_branch = ? WHERE id = ? AND creator_id = ?')
            ->execute([$type, $priority, $title, $branch ?: null, $id, $user['id']]);
        redirect('/ticket_view.php?id=' . $id);
    } else {
        db()->beginTransaction();
        $counter = db()->prepare('SELECT next_number FROM ticket_counters WHERE type = ? FOR UPDATE');
        $counter->execute([$type]);
        $next = (int)$counter->fetchColumn();
        db()->prepare('UPDATE ticket_counters SET next_number = next_number + 1 WHERE type = ?')->execute([$type]);
        $prefix = ['Issue' => 'I', 'Bug' => 'B', 'Feature' => 'F'][$type];
        $ticketNumber = $prefix . $next;
        db()->prepare('INSERT INTO tickets (application_id, creator_id, ticket_number, type, priority, title, github_branch) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$applicationId, $user['id'], $ticketNumber, $type, $priority, $title, $branch ?: null]);
        $newId = db()->lastInsertId();
        db()->commit();
        redirect('/ticket_view.php?id=' . $newId);
    }
}
?>
<?php require __DIR__ . '/../includes/header.php'; ?>
<form class="panel" method="post">
    <h1><?= $id ? 'Edit' : 'Create' ?> Ticket for <?= e($app['name']) ?></h1>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label>Type
        <select name="type">
            <?php foreach (['Issue', 'Bug', 'Feature'] as $type): ?><option <?= $ticket['type'] === $type ? 'selected' : '' ?>><?= e($type) ?></option><?php endforeach; ?>
        </select>
    </label>
    <label>Priority
        <select name="priority">
            <?php foreach (['Critical', 'High', 'Mid', 'Low', 'Ultra Low'] as $priority): ?><option <?= $ticket['priority'] === $priority ? 'selected' : '' ?>><?= e($priority) ?></option><?php endforeach; ?>
        </select>
    </label>
    <label>Title <input name="title" value="<?= e($ticket['title']) ?>" required></label>
    <label>Associated GitHub Branch <input name="github_branch" value="<?= e($ticket['github_branch']) ?>"></label>
    <button>Save Ticket</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>

