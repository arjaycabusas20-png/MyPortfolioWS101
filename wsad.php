<?php
session_start();
require_once __DIR__ . '/database.php';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function wsadInputString(array $input, string $key, string $default = ''): string
{
    $value = $input[$key] ?? $default;

    return is_string($value) ? trim($value) : $default;
}

function wsadTextLength(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function wsadSetFlash(string $type, string $message): void
{
    $_SESSION['wsad_projects_flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

$isOwner = !empty($_SESSION['user_id']);
if ($isOwner && empty($_SESSION['wsad_projects_csrf'])) {
    $_SESSION['wsad_projects_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $isOwner ? $_SESSION['wsad_projects_csrf'] : '';
$formValues = [
    'title' => '',
    'category' => 'Project',
    'description' => '',
    'link_url' => '',
];
$editingId = null;
$formError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isOwner) {
        header('Location: index.php');
        exit;
    }

    $submittedToken = wsadInputString($_POST, 'csrf_token');
    if (!hash_equals($csrfToken, $submittedToken)) {
        http_response_code(403);
        $formError = 'This form has expired. Reload the page and try again.';
    } else {
        $action = wsadInputString($_POST, 'action');

        if ($action === 'save') {
            $rawId = wsadInputString($_POST, 'id');
            if ($rawId !== '') {
                $validatedId = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($validatedId === false) {
                    $formError = 'Choose a valid project to update.';
                } else {
                    $editingId = (int) $validatedId;
                }
            }

            $formValues = [
                'title' => wsadInputString($_POST, 'title'),
                'category' => wsadInputString($_POST, 'category', 'Project'),
                'description' => wsadInputString($_POST, 'description'),
                'link_url' => wsadInputString($_POST, 'link_url'),
            ];
            $category = $formValues['category'] === '' ? 'Project' : $formValues['category'];
            $titleLength = wsadTextLength($formValues['title']);
            $categoryLength = wsadTextLength($category);
            $descriptionLength = wsadTextLength($formValues['description']);
            $urlParts = $formValues['link_url'] === '' ? [] : parse_url($formValues['link_url']);

            if ($formError === null && $formValues['title'] === '') {
                $formError = 'Enter a project title.';
            } elseif ($formError === null && $titleLength > 120) {
                $formError = 'Project titles must be 120 characters or fewer.';
            } elseif ($formError === null && $categoryLength > 60) {
                $formError = 'Categories must be 60 characters or fewer.';
            } elseif ($formError === null && $formValues['description'] === '') {
                $formError = 'Enter a project description.';
            } elseif ($formError === null && $descriptionLength > 2000) {
                $formError = 'Descriptions must be 2,000 characters or fewer.';
            } elseif (
                $formError === null
                && $formValues['link_url'] !== ''
                && (
                    strlen($formValues['link_url']) > 255
                    || !filter_var($formValues['link_url'], FILTER_VALIDATE_URL)
                    || !is_array($urlParts)
                    || !in_array(strtolower((string) ($urlParts['scheme'] ?? '')), ['http', 'https'], true)
                )
            ) {
                $formError = 'Use a valid project link beginning with http:// or https://.';
            }

            if ($formError === null && $editingId !== null) {
                $exists = db()->prepare('SELECT id FROM wsad_projects WHERE id = :id LIMIT 1');
                $exists->execute(['id' => $editingId]);
                if (!$exists->fetch()) {
                    $formError = 'That project no longer exists. Refresh the folder and try again.';
                }
            }

            if ($formError === null) {
                $linkUrl = $formValues['link_url'] === '' ? null : $formValues['link_url'];
                if ($editingId !== null) {
                    $save = db()->prepare(
                        'UPDATE wsad_projects
                        SET title = :title, category = :category, description = :description, link_url = :link_url
                        WHERE id = :id'
                    );
                    $save->execute([
                        'title' => $formValues['title'],
                        'category' => $category,
                        'description' => $formValues['description'],
                        'link_url' => $linkUrl,
                        'id' => $editingId,
                    ]);
                    wsadSetFlash('success', 'Project updated.');
                } else {
                    $save = db()->prepare(
                        'INSERT INTO wsad_projects (title, category, description, link_url)
                        VALUES (:title, :category, :description, :link_url)'
                    );
                    $save->execute([
                        'title' => $formValues['title'],
                        'category' => $category,
                        'description' => $formValues['description'],
                        'link_url' => $linkUrl,
                    ]);
                    wsadSetFlash('success', 'Project added to your folder.');
                }

                header('Location: wsad.php#projects');
                exit;
            }
        } elseif ($action === 'delete') {
            $rawId = wsadInputString($_POST, 'id');
            $validatedId = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($validatedId === false) {
                $formError = 'Choose a valid project to remove.';
            } else {
                $delete = db()->prepare('DELETE FROM wsad_projects WHERE id = :id');
                $delete->execute(['id' => (int) $validatedId]);
                if ($delete->rowCount() === 0) {
                    $formError = 'That project no longer exists.';
                } else {
                    wsadSetFlash('success', 'Project removed from your folder.');
                    header('Location: wsad.php#projects');
                    exit;
                }
            }
        } else {
            http_response_code(400);
            $formError = 'Choose a valid project action.';
        }
    }
}

if ($isOwner && $_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $requestedId = filter_var(
        wsadInputString($_GET, 'edit'),
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    if ($requestedId === false) {
        wsadSetFlash('error', 'Choose a valid project to edit.');
        header('Location: wsad.php#projects');
        exit;
    }

    $lookup = db()->prepare(
        'SELECT id, title, category, description, link_url FROM wsad_projects WHERE id = :id LIMIT 1'
    );
    $lookup->execute(['id' => (int) $requestedId]);
    $projectToEdit = $lookup->fetch();
    if (!$projectToEdit) {
        wsadSetFlash('error', 'That project could not be found.');
        header('Location: wsad.php#projects');
        exit;
    }

    $editingId = (int) $projectToEdit['id'];
    $formValues = [
        'title' => $projectToEdit['title'],
        'category' => $projectToEdit['category'],
        'description' => $projectToEdit['description'],
        'link_url' => $projectToEdit['link_url'] ?? '',
    ];
}

$flash = $_SESSION['wsad_projects_flash'] ?? null;
unset($_SESSION['wsad_projects_flash']);
$projects = db()->query(
    'SELECT id, title, category, description, link_url FROM wsad_projects ORDER BY created_at DESC, id DESC'
)->fetchAll();
?>
<!doctype html>
<html lang="en" data-type="software">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="page-type" content="software">
  <meta name="site-kind" content="software">
  <meta name="description" content="A student overview of Web System Analysis and Design, from understanding user needs to planning a web system.">
  <meta property="og:title" content="Web System Analysis and Design — Arjay Cabusas">
  <meta property="og:description" content="A clear overview of the analysis and design work that comes before building a web system.">
  <meta property="og:type" content="website">
  <meta property="og:image" content="me.jpg">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="theme-color" content="#f4f5f0">
  <title>Web System Analysis and Design: student project</title>
  <link rel="icon" href="favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css">
</head>
<body class="wsad-page">
  <a class="skip-link" href="#main">Skip to content</a>
  <div class="folio-shell">
    <header class="portfolio-header">
      <a class="folio-brand" href="index.php" aria-label="Back to Arjay Cabusas portfolio">
        <span class="folio-mark" aria-hidden="true">AC</span>
        <span>Arjay Cabusas</span>
      </a>
      <details class="project-menu">
        <summary class="project-menu-toggle">
          <span class="menu-icon" aria-hidden="true"><i></i><i></i><i></i></span>
          <span>Menu</span>
        </summary>
        <nav class="project-menu-panel" aria-label="Project menu">
          <a class="project-menu-home" href="index.php"><span aria-hidden="true">←</span> Main portfolio</a>
          <a href="#overview">Subject overview</a>
          <a href="#projects">Project folder</a>
          <a href="#principles">Key questions</a>
        </nav>
      </details>
    </header>

    <main id="main">
      <section class="wsad-hero" aria-labelledby="wsad-title">
        <div class="wsad-intro" data-enter>
          <p class="folio-kicker">Third-year BSIT · PSU Asingan</p>
          <h1 id="wsad-title">Web System Analysis and Design</h1>
          <p class="hero-lead">Before development, this subject covers user needs, system requirements, and web system design.</p>
          <a class="folio-text-link" href="#overview">See the subject outline <span aria-hidden="true">↓</span></a>
        </div>
        <aside class="wsad-profile-card" aria-labelledby="wsad-profile-name">
          <img class="wsad-profile-avatar" src="me.jpg" alt="Arjay Cabusas" width="160" height="160" fetchpriority="high">
          <h2 id="wsad-profile-name">Arjay Cabusas</h2>
          <p class="wsad-profile-role">Student / IT Developer</p>
          <p class="wsad-profile-status"><span aria-hidden="true"></span>Available for projects</p>
          <div class="wsad-profile-socials" role="group" aria-label="Social profiles">
            <a href="https://www.facebook.com/arjay.cabusas.2024" title="Facebook" target="_blank" rel="noopener noreferrer" aria-label="Facebook">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 8h3V4h-3c-3.3 0-5 1.9-5 5v3H6v4h3v8h4v-8h3.5l.5-4H13V9c0-.7.3-1 1-1Z" fill="currentColor"/></svg>
            </a>
            <a href="https://www.instagram.com/arjay_dubidubidapdap/" title="Instagram" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
              <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg>
            </a>
          </div>
        </aside>
      </section>

      <section class="folio-section subject-section" id="overview" aria-labelledby="overview-title">
        <div class="section-heading">
          <p class="folio-kicker">Subject outline</p>
          <h2 id="overview-title">From user needs to system design</h2>
        </div>
        <p class="subject-lead">The work moves from understanding users and tasks to defining requirements and planning the system's pages, data, and behavior.</p>
        <div class="subject-grid">
          <article class="subject-card">
            <span class="subject-index">01</span>
            <h3>Analyze user needs</h3>
            <p>Identify who uses the system, what they need to do, and which information matters.</p>
          </article>
          <article class="subject-card">
            <span class="subject-index">02</span>
            <h3>Model the workflow</h3>
            <p>Show how tasks, information, and system steps connect.</p>
          </article>
          <article class="subject-card">
            <span class="subject-index">03</span>
            <h3>Plan the system</h3>
            <p>Organize pages, data, and behavior around the requirements.</p>
          </article>
        </div>
      </section>

      <section class="folio-section project-folder-section" id="projects" aria-labelledby="projects-title">
        <div class="folder-heading">
          <div>
            <p class="folio-kicker">Project folder</p>
            <h2 id="projects-title">Coursework and web projects</h2>
            <p class="subject-lead">Keep project notes and links together in one place.</p>
          </div>
          <?php if ($isOwner): ?>
            <a class="folder-add-link" href="#project-form">Add a project <span aria-hidden="true">+</span></a>
          <?php else: ?>
            <a class="folder-login-link" href="index.php">Log in to manage projects</a>
          <?php endif; ?>
        </div>

        <?php if ($flash): ?>
          <p class="folder-message folder-message-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p>
        <?php endif; ?>
        <?php if ($formError !== null): ?>
          <p class="folder-message folder-message-error" role="alert"><?= e($formError) ?></p>
        <?php endif; ?>

        <div class="project-folder-layout<?= $isOwner ? ' is-editable' : '' ?>">
          <?php if ($isOwner): ?>
            <form class="project-entry-form" id="project-form" method="post" action="wsad.php#projects">
              <h3><?= $editingId !== null ? 'Update project details' : 'Add project details' ?></h3>
              <input type="hidden" name="action" value="save">
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
              <?php if ($editingId !== null): ?>
                <input type="hidden" name="id" value="<?= e((string) $editingId) ?>">
              <?php endif; ?>

              <label for="project-title">Project name</label>
              <input id="project-title" name="title" type="text" maxlength="120" value="<?= e($formValues['title']) ?>" required>

              <label for="project-category">Category</label>
              <input id="project-category" name="category" type="text" maxlength="60" value="<?= e($formValues['category']) ?>">

              <label for="project-description">Description</label>
              <textarea id="project-description" name="description" maxlength="2000" rows="4" required><?= e($formValues['description']) ?></textarea>

              <label for="project-link">Project link <span>(optional)</span></label>
              <input id="project-link" name="link_url" type="url" maxlength="255" value="<?= e($formValues['link_url']) ?>">

              <div class="project-form-actions">
                <button class="project-save-button" type="submit"><?= $editingId !== null ? 'Save changes' : 'Save project' ?></button>
                <?php if ($editingId !== null): ?>
                  <a href="wsad.php#projects">Cancel</a>
                <?php endif; ?>
              </div>
            </form>
          <?php endif; ?>

          <div class="project-folder-list">
            <?php if (!$projects): ?>
              <p class="project-folder-empty">No projects have been added yet.</p>
            <?php else: ?>
              <?php foreach ($projects as $project): ?>
                <article class="project-folder-card">
                  <div class="folder-card-top">
                    <span class="folder-category"><?= e($project['category']) ?></span>
                    <?php if ($isOwner): ?>
                      <div class="folder-card-actions">
                        <a href="wsad.php?edit=<?= e((string) $project['id']) ?>#projects">Edit</a>
                        <form method="post" action="wsad.php#projects" onsubmit="return confirm('Remove this project from your folder?');">
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="id" value="<?= e((string) $project['id']) ?>">
                          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                          <button type="submit">Remove</button>
                        </form>
                      </div>
                    <?php endif; ?>
                  </div>
                  <h3><?= e($project['title']) ?></h3>
                  <p><?= e($project['description']) ?></p>
                  <?php if (!empty($project['link_url'])): ?>
                    <a class="project-open-link" href="<?= e((string) $project['link_url']) ?>" target="_blank" rel="noopener noreferrer">Open project <span aria-hidden="true">↗</span></a>
                  <?php endif; ?>
                </article>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </section>

      <section class="folio-section questions-section" id="principles" aria-labelledby="questions-title">
        <div class="section-heading">
          <p class="folio-kicker">Design review</p>
          <h2 id="questions-title">Questions that check the system plan</h2>
        </div>
        <ul class="question-list">
          <li><span>Who will use the system?</span><span aria-hidden="true">01</span></li>
          <li><span>What task should it help them complete?</span><span aria-hidden="true">02</span></li>
          <li><span>What information does that task need?</span><span aria-hidden="true">03</span></li>
          <li><span>How does the design meet each requirement?</span><span aria-hidden="true">04</span></li>
        </ul>
      </section>
    </main>

    <footer class="folio-footer project-footer">
      <p>Arjay Cabusas · Coursework</p>
      <a class="folio-button" href="index.php">Back to main portfolio <span aria-hidden="true">↗</span></a>
    </footer>
  </div>
  <script>
    const projectMenu = document.querySelector('.project-menu');
    const menuToggle = projectMenu.querySelector('summary');

    projectMenu.addEventListener('click', (event) => {
      if (event.target instanceof Element && event.target.closest('a')) projectMenu.open = false;
    });

    document.addEventListener('click', (event) => {
      if (projectMenu.open && !projectMenu.contains(event.target)) projectMenu.open = false;
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && projectMenu.open) {
        projectMenu.open = false;
        menuToggle.focus();
      }
    });
  </script>
</body>
</html>
