<?php
session_start();
require_once __DIR__ . '/database.php';

if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

$editingId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editingProject = null;

if ($editingId) {
    $statement = db()->prepare('SELECT id, title, category, description, link_url FROM portfolio_items WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $editingId]);
    $editingProject = $statement->fetch();

    if (!$editingProject) {
        header('Location: projects.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $title = trim((string) ($_POST['title'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? 'Project'));
        $description = trim((string) ($_POST['description'] ?? ''));
        $linkUrl = trim((string) ($_POST['link_url'] ?? ''));

        if ($title === '' || $description === '') {
            setFlash('error', 'Title and description are required.');
            header('Location: projects.php');
            exit;
        }

        if ($linkUrl !== '' && !filter_var($linkUrl, FILTER_VALIDATE_URL)) {
            setFlash('error', 'The project link must be a valid URL.');
            header('Location: projects.php');
            exit;
        }

        if ($id) {
            $update = db()->prepare('UPDATE portfolio_items SET title = :title, category = :category, description = :description, link_url = :link_url WHERE id = :id');
            $update->execute([
                'title' => $title,
                'category' => $category === '' ? 'Project' : $category,
                'description' => $description,
                'link_url' => $linkUrl,
                'id' => $id,
            ]);
            setFlash('success', 'Project updated successfully.');
        } else {
            $insert = db()->prepare('INSERT INTO portfolio_items (title, category, description, link_url) VALUES (:title, :category, :description, :link_url)');
            $insert->execute([
                'title' => $title,
                'category' => $category === '' ? 'Project' : $category,
                'description' => $description,
                'link_url' => $linkUrl,
            ]);
            setFlash('success', 'Project created successfully.');
        }

        header('Location: projects.php');
        exit;
    }

    if ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if (!$id) {
            setFlash('error', 'Invalid project selected for deletion.');
            header('Location: projects.php');
            exit;
        }

        $delete = db()->prepare('DELETE FROM portfolio_items WHERE id = :id LIMIT 1');
        $delete->execute(['id' => $id]);

        setFlash('success', 'Project deleted successfully.');
        header('Location: projects.php');
        exit;
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$projects = db()->query('SELECT id, title, category, description, link_url, created_at FROM portfolio_items ORDER BY created_at DESC')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Manage Projects - Arjay Portfolio</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <main class="project-page">
    <header class="data-header">
      <div>
        <p class="eyebrow">Portfolio items</p>
        <h1>Manage projects</h1>
        <p>Add or edit the work shown on your portfolio.</p>
      </div>
      <div class="header-actions">
        <a class="btn ghost" href="index.php">Back to portfolio</a>
        <a class="btn primary" href="login.php?logout=1">Log out</a>
      </div>
    </header>

    <?php if ($flash): ?>
      <div class="flash-message flash-<?= e($flash['type']) ?>" role="alert">
        <?= e($flash['message']) ?>
      </div>
    <?php endif; ?>

    <section class="data-section">
      <div class="table-heading">
        <h2><?= $editingProject ? 'Edit project' : 'Add new project' ?></h2>
      </div>

      <form class="project-form" method="post" action="projects.php">
        <input type="hidden" name="action" value="save">
        <?php if ($editingProject): ?>
          <input type="hidden" name="id" value="<?= e((string) $editingProject['id']) ?>">
        <?php endif; ?>

        <div class="project-form-grid">
          <label>
            <span>Title</span>
            <input type="text" name="title" value="<?= $editingProject ? e($editingProject['title']) : '' ?>" required>
          </label>

          <label>
            <span>Category</span>
            <input type="text" name="category" value="<?= $editingProject ? e($editingProject['category']) : 'Project' ?>">
          </label>
        </div>

        <label>
          <span>Description</span>
          <textarea name="description" required><?= $editingProject ? e($editingProject['description']) : '' ?></textarea>
        </label>

        <label>
          <span>Project link</span>
          <input type="url" name="link_url" value="<?= $editingProject ? e($editingProject['link_url']) : '' ?>" placeholder="https://example.com">
        </label>

        <div class="form-actions">
          <button class="btn primary" type="submit"><?= $editingProject ? 'Update project' : 'Create project' ?></button>
          <?php if ($editingProject): ?>
            <a class="btn ghost" href="projects.php">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </section>

    <section class="data-section">
      <div class="table-heading">
        <h2>Current projects</h2>
        <span><?= count($projects) ?> records</span>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Title</th>
              <th>Category</th>
              <th>Description</th>
              <th>Link</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($projects as $project): ?>
              <tr>
                <td><?= e($project['title']) ?></td>
                <td><?= e($project['category']) ?></td>
                <td><?= e(substr($project['description'], 0, 90)) ?><?= strlen((string) $project['description']) > 90 ? '...' : '' ?></td>
                <td><?= $project['link_url'] ? '<a href="' . e($project['link_url']) . '" target="_blank" rel="noopener noreferrer">Open</a>' : '—' ?></td>
                <td>
                  <div class="table-actions">
                    <a class="btn-sm" href="projects.php?edit=<?= e((string) $project['id']) ?>">Edit</a>
                    <form method="post" action="projects.php" onsubmit="return confirm('Delete this project?');">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= e((string) $project['id']) ?>">
                      <button class="btn-sm danger" type="submit">Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</body>
</html>
