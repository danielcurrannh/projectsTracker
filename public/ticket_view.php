<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_auth();
verify_csrf();
$id = (int)($_GET['id'] ?? 0);

$stmt = db()->prepare('SELECT t.*, a.name AS application_name, a.github_repo, a.owner_id, u.username FROM tickets t JOIN applications a ON a.id = t.application_id JOIN users u ON u.id = t.creator_id WHERE t.id = ? AND a.owner_id = ?');
$stmt->execute([$id, $user['id']]);
$ticket = $stmt->fetch();
if (!$ticket) { redirect('/applications.php'); }
$canModify = (int)$ticket['creator_id'] === (int)$user['id'];

function save_ticket_commit_snapshots(int $ticketId, array $commits): void
{
    $stmt = db()->prepare('INSERT IGNORE INTO ticket_commit_snapshots (ticket_id, sha, message, author_name, author_email, committed_at, html_url) VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ($commits as $commit) {
        $sha = $commit['sha'] ?? '';
        if ($sha === '') {
            continue;
        }
        $commitData = $commit['commit'] ?? [];
        $author = $commitData['author'] ?? [];
        $date = $author['date'] ?? null;
        $stmt->execute([
            $ticketId,
            $sha,
            $commitData['message'] ?? '',
            $author['name'] ?? '',
            $author['email'] ?? '',
            $date ? date('Y-m-d H:i:s', strtotime($date)) : null,
            $commit['html_url'] ?? '',
        ]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'comment') {
        $body = trim($_POST['body'] ?? '');
        if ($body !== '') {
            db()->prepare('INSERT INTO ticket_comments (ticket_id, user_id, body) VALUES (?, ?, ?)')->execute([$ticket['id'], $user['id'], $body]);
        }
        redirect('/ticket_view.php?id=' . $ticket['id']);
    }
    if ($action === 'delete' && $canModify) {
        db()->prepare('DELETE FROM tickets WHERE id = ? AND creator_id = ?')->execute([$ticket['id'], $user['id']]);
        redirect('/application_view.php?id=' . $ticket['application_id']);
    }
    if ($action === 'create_branch' && $canModify && $ticket['status'] !== 'Closed') {
        try {
            if (!$ticket['github_repo']) {
                throw new RuntimeException('Application needs a GitHub repo first.');
            }
            $repo = normalize_github_repo($ticket['github_repo']);
            if (!valid_github_repo($repo)) {
                throw new RuntimeException('Application GitHub Repo must be owner/repo, for example octocat/Hello-World. Edit the application and update the GitHub Repo field.');
            }
            $branchName = $ticket['ticket_number'] . '-' . slugify($ticket['title']);
            $token = $user['github_token'] ?: config('github.token');
            (new GitHubClient($token))->createBranch($repo, $branchName);
            db()->prepare('UPDATE tickets SET github_branch = ?, branch_created_at = NOW() WHERE id = ?')->execute([$branchName, $ticket['id']]);
            flash('success', 'GitHub branch created: ' . $branchName);
        } catch (Throwable $e) {
            flash('error', 'Branch creation failed: ' . $e->getMessage());
        }
        redirect('/ticket_view.php?id=' . $ticket['id']);
    }
    if ($action === 'close_ticket' && $canModify && $ticket['status'] !== 'Closed') {
        try {
            $commitsToSave = [];
            if ($ticket['github_repo'] && $ticket['github_branch']) {
                $repo = normalize_github_repo($ticket['github_repo']);
                if (valid_github_repo($repo)) {
                    $token = $user['github_token'] ?: config('github.token');
                    $commitsToSave = (new GitHubClient($token))->recentCommits($repo, $ticket['github_branch'], 100, $ticket['branch_created_at']);
                }
            }
            db()->beginTransaction();
            save_ticket_commit_snapshots((int)$ticket['id'], $commitsToSave);
            db()->prepare('UPDATE tickets SET status = \'Closed\', closed_at = NOW() WHERE id = ? AND creator_id = ?')->execute([$ticket['id'], $user['id']]);
            db()->commit();
            flash('success', 'Ticket closed and commit history saved.');
        } catch (Throwable $e) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            flash('error', 'Ticket close failed: ' . $e->getMessage());
        }
        redirect('/ticket_view.php?id=' . $ticket['id']);
    }
}

$stmt = db()->prepare('SELECT c.*, u.username FROM ticket_comments c JOIN users u ON u.id = c.user_id WHERE c.ticket_id = ? ORDER BY c.created_at DESC');
$stmt->execute([$ticket['id']]);
$comments = $stmt->fetchAll();

$commits = [];
$savedCommits = [];
if ($ticket['status'] === 'Closed') {
    $stmt = db()->prepare('SELECT * FROM ticket_commit_snapshots WHERE ticket_id = ? ORDER BY committed_at DESC, id DESC');
    $stmt->execute([$ticket['id']]);
    $savedCommits = $stmt->fetchAll();
} elseif ($ticket['github_repo'] && $ticket['github_branch']) {
    try {
        $token = $user['github_token'] ?: config('github.token');
        $repo = normalize_github_repo($ticket['github_repo']);
        if (valid_github_repo($repo)) {
            $commits = (new GitHubClient($token))->recentCommits($repo, $ticket['github_branch'], 20, $ticket['branch_created_at']);
        }
    } catch (Throwable $e) {
        flash('error', 'Could not load commits: ' . $e->getMessage());
    }
}
?>
<?php require __DIR__ . '/../includes/header.php'; ?>
<section class="panel">
    <h1><?= e($ticket['ticket_number']) ?>: <?= e($ticket['title']) ?></h1>
    <p><span class="badge"><?= e($ticket['type']) ?></span> <span class="badge"><?= e($ticket['priority']) ?></span> <span class="badge"><?= e($ticket['status']) ?></span></p>
    <p><strong>Application:</strong> <?= e($ticket['application_name']) ?> · <strong>Creator:</strong> <?= e($ticket['username']) ?></p>
    <p><strong>Associated GitHub Branch:</strong> <?= e($ticket['github_branch'] ?: 'None') ?></p>
    <?php if ($ticket['branch_created_at']): ?><p><strong>Branch Created:</strong> <?= e($ticket['branch_created_at']) ?></p><?php endif; ?>
    <?php if ($ticket['closed_at']): ?><p><strong>Closed:</strong> <?= e($ticket['closed_at']) ?></p><?php endif; ?>
    <div class="row">
        <?php if ($canModify && $ticket['status'] !== 'Closed'): ?>
            <a class="button secondary" href="<?= e(url('/ticket_form.php?id=' . (int)$ticket['id'])) ?>">Edit Ticket</a>
            <form method="post" onsubmit="return confirm('Delete this ticket?')">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <button class="danger">Delete Ticket</button>
            </form>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="create_branch">
                <button>Create Branch</button>
            </form>
            <form method="post" onsubmit="return confirm('Close this ticket and save current branch commit history?')">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="close_ticket">
                <button>Close Ticket</button>
            </form>
        <?php endif; ?>
    </div>
</section>
<section class="panel">
    <h2><?= $ticket['status'] === 'Closed' ? 'Saved Commit History' : 'Most Recent Branch Commits Since Branch Creation' ?></h2>
    <?php if ($ticket['status'] === 'Closed'): ?>
        <?php if (!$savedCommits): ?><p class="muted">No commit history was saved with this closed ticket.</p><?php endif; ?>
        <?php foreach ($savedCommits as $commit): ?>
            <p><strong><?= e(substr($commit['sha'], 0, 7)) ?></strong> <?= e($commit['message']) ?><br><span class="muted"><?= e($commit['committed_at']) ?> <?= $commit['html_url'] ? ' · ' : '' ?><?php if ($commit['html_url']): ?><a href="<?= e($commit['html_url']) ?>" target="_blank" rel="noopener">View on GitHub</a><?php endif; ?></span></p>
        <?php endforeach; ?>
    <?php else: ?>
        <?php if (!$commits): ?><p class="muted">No commits loaded after branch creation.</p><?php endif; ?>
        <?php foreach ($commits as $commit): ?>
            <p><strong><?= e(substr($commit['sha'] ?? '', 0, 7)) ?></strong> <?= e($commit['commit']['message'] ?? '') ?><br><span class="muted"><?= e($commit['commit']['author']['date'] ?? '') ?></span></p>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<section class="panel">
    <h2>Comments</h2>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="comment">
        <label>Add Comment <textarea name="body" required></textarea></label>
        <button>Add Comment</button>
    </form>
    <?php foreach ($comments as $comment): ?>
        <article class="panel">
            <p><?= nl2br(e($comment['body'])) ?></p>
            <p class="muted">By <?= e($comment['username']) ?> on <?= e($comment['created_at']) ?></p>
        </article>
    <?php endforeach; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

