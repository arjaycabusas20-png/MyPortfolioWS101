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
$editingUser = null;

if ($editingId) {
    $statement = db()->prepare('SELECT id, username FROM users WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $editingId]);
    $editingUser = $statement->fetch();

    if (!$editingUser) {
        header('Location: admin.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '') {
            setFlash('error', 'Username is required.');
            header('Location: admin.php');
            exit;
        }

        if ($id) {
            $existingUser = db()->prepare('SELECT id, username FROM users WHERE id = :id LIMIT 1');
            $existingUser->execute(['id' => $id]);
            $userToUpdate = $existingUser->fetch();

            if (!$userToUpdate) {
                setFlash('error', 'The user you tried to edit was not found.');
                header('Location: admin.php');
                exit;
            }

            $duplicate = db()->prepare('SELECT id FROM users WHERE username = :username AND id != :id LIMIT 1');
            $duplicate->execute(['username' => $username, 'id' => $id]);

            if ($duplicate->fetch()) {
                setFlash('error', 'That username is already in use.');
                header('Location: admin.php');
                exit;
            }

            if ($password !== '') {
                $update = db()->prepare('UPDATE users SET username = :username, password_hash = :password_hash WHERE id = :id');
                $update->execute([
                    'username' => $username,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'id' => $id,
                ]);
            } else {
                $update = db()->prepare('UPDATE users SET username = :username WHERE id = :id');
                $update->execute([
                    'username' => $username,
                    'id' => $id,
                ]);
            }

            setFlash('success', 'User updated successfully.');
        } else {
            $duplicate = db()->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
            $duplicate->execute(['username' => $username]);

            if ($duplicate->fetch()) {
                setFlash('error', 'That username is already in use.');
                header('Location: admin.php');
                exit;
            }

            if ($password === '') {
                setFlash('error', 'Password is required when creating a user.');
                header('Location: admin.php');
                exit;
            }

            $create = db()->prepare('INSERT INTO users (username, password_hash) VALUES (:username, :password_hash)');
            $create->execute([
                'username' => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);

            setFlash('success', 'New user added successfully.');
        }

        header('Location: admin.php');
        exit;
    }

    if ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if (!$id) {
            setFlash('error', 'Invalid user selected for deletion.');
            header('Location: admin.php');
            exit;
        }

        if ((int) $id === (int) $_SESSION['user_id']) {
            setFlash('error', 'You cannot delete your own account while logged in.');
            header('Location: admin.php');
            exit;
        }

        $delete = db()->prepare('DELETE FROM users WHERE id = :id LIMIT 1');
        $delete->execute(['id' => $id]);

        setFlash('success', 'User deleted successfully.');
        header('Location: admin.php');
        exit;
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$users = db()->query('SELECT id, username, created_at FROM users ORDER BY created_at DESC')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Manage users - Arjay Portfolio</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <main class="data-page">
    <header class="data-header">
      <div>
        <p class="eyebrow">MySQL / arjay_portfolio</p>
        <h1>Manage users</h1>
        <p>Use this panel to create, update, and delete users.</p>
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
        <h2><?= $editingUser ? 'Edit user' : 'Add new user' ?></h2>
      </div>

      <form class="admin-form" method="post" action="admin.php">
        <input type="hidden" name="action" value="save">
        <?php if ($editingUser): ?>
          <input type="hidden" name="id" value="<?= e((string) $editingUser['id']) ?>">
        <?php endif; ?>

        <div class="admin-form-grid">
          <label>
            <span>Username</span>
            <input type="text" name="username" value="<?= $editingUser ? e($editingUser['username']) : '' ?>" required>
          </label>

          <label>
            <span>Password</span>
            <input type="password" name="password" placeholder="<?= $editingUser ? 'Leave blank to keep current password' : 'Enter a password' ?>">
          </label>
        </div>

        <div class="form-actions">
          <button class="btn primary" type="submit"><?= $editingUser ? 'Update user' : 'Create user' ?></button>
          <?php if ($editingUser): ?>
            <a class="btn ghost" href="admin.php">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </section>

    <section class="data-section">
      <div class="table-heading">
        <h2>Current users</h2>
        <span><?= count($users) ?> records</span>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Username</th>
              <th>Created</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $row): ?>
              <tr>
                <td><?= e((string) $row['id']) ?></td>
                <td><?= e($row['username']) ?></td>
                <td><?= e($row['created_at']) ?></td>
                <td>
                  <div class="table-actions">
                    <a class="btn-sm" href="admin.php?edit=<?= e((string) $row['id']) ?>">Edit</a>
                    <form method="post" action="admin.php" onsubmit="return confirm('Delete this user?');">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= e((string) $row['id']) ?>">
                      <button class="btn-sm danger" type="submit" <?= ((int) $row['id'] === (int) $_SESSION['user_id']) ? 'disabled' : '' ?>>Delete</button>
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