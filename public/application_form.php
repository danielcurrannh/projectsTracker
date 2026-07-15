<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_auth();
verify_csrf();
$id = (int)($_GET['id'] ?? 0);
$app = ['name' => '', 'description' => '', 'url' => '', 'github_repo' => ''];

if ($id) {
    $stmt = db()->prepare('SELECT * FROM applications WHERE id = ? AND owner_id = ?');
    $stmt->execute([$id, $user['id']]);
    $app = $stmt->fetch() ?: $app;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $url = trim($_POST['url'] ?? '');
    $githubRepo = normalize_github_repo(trim($_POST['github_repo'] ?? ''));

    if ($name === '') {
        flash('error', 'Application name is required.');
    } elseif ($githubRepo !== '' && !valid_github_repo($githubRepo)) {
        flash('error', 'GitHub Repo must be owner/repo, for example octocat/Hello-World. A repository name by itself will not work.');
    } elseif ($id) {
        db()->prepare('UPDATE applications SET name = ?, description = ?, url = ?, github_repo = ? WHERE id = ? AND owner_id = ?')
            ->execute([$name, $description, $url, $githubRepo, $id, $user['id']]);
        redirect('/application_view.php?id=' . $id);
    } else {
        $uid = 'APP-' . strtoupper(bin2hex(random_bytes(3)));
        db()->prepare('INSERT INTO applications (application_uid, owner_id, name, description, url, github_repo) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$uid, $user['id'], $name, $description, $url, $githubRepo]);
        redirect('/application_view.php?id=' . db()->lastInsertId());
    }
}
?>
<?php require __DIR__ . '/../includes/header.php'; ?>
<form class="panel" method="post">
    <h1><?= $id ? 'Edit' : 'Create' ?> Application</h1>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label>Name <input name="name" value="<?= e($app['name']) ?>" required></label>
    <label>Description <textarea name="description"><?= e($app['description']) ?></textarea></label>
    <label>URL <input name="url" type="url" value="<?= e($app['url']) ?>"></label>
    <label>GitHub Repo <input name="github_repo" placeholder="owner/repo or https://github.com/owner/repo" value="<?= e($app['github_repo']) ?>"></label>
    <p class="muted">GitHub requires the repository owner and repo name, such as <strong>octocat/Hello-World</strong>. A repo name alone, such as <strong>myCookBook</strong>, will return Not Found.</p>
    <button>Save Application</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>

