<?php
session_start();

$user = $_SESSION['user'] ?? null;

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

if (!$user) {
    $loginFailed = isset($_GET['login']) && $_GET['login'] === 'failed';
    ?>
    <!doctype html>
    <html lang="en">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width,initial-scale=1">
      <title>Log in - Arjay Cabusas</title>
      <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
      <link rel="stylesheet" href="styles.css">
    </head>
    <body class="login-page">
      <main class="login-shell">
        <section class="login-intro">
          <p class="eyebrow">Portfolio</p>
          <h1>Welcome to Arjay's workspace.</h1>
          <p>Log in to view the portfolio.</p>
          <a class="folio-text-link" href="wsad.php" target="_blank" rel="noopener noreferrer">View the Web System Analysis and Design project</a>
        </section>
        <section class="login-box" aria-labelledby="login-title">
          <div class="login-mark">AC</div>
          <p class="eyebrow">Member access</p>
          <h2 id="login-title">Log in</h2>
          <?php if ($loginFailed): ?><p class="login-error" role="alert">Incorrect username or password.</p><?php endif; ?>
          <form class="stack-form" action="login.php" method="post">
            <label for="username">Username</label>
            <input id="username" name="username" required autocomplete="username" autofocus>
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password">
            <p class="form-note">Demo account: <strong>arjay</strong> / <strong>arjay123</strong></p>
            <button class="btn primary" type="submit">Continue to portfolio <span aria-hidden="true">&#8594;</span></button>
          </form>
        </section>
      </main>
    </body>
    </html>
    <?php
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Arjay Cabusas - Portfolio</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <div class="site">
    <header>
      <a class="brand" href="index.php" aria-label="Arjay Cabusas home">
        <div class="logo">AC</div>
        <div>
          <div id="header-name" class="brand-name">Arjay Cabusas</div>
          <div class="brand-caption">PORTFOLIO</div>
        </div>
      </a>
      <nav aria-label="Main navigation">
        <button class="nav-link" data-panel="about-panel">About</button>
        <button class="nav-link" data-panel="contact-panel">Contact</button>
        <span class="welcome">Hi, <?= e($user) ?></span>
        <a class="nav-link" href="login.php?logout=1">Log out</a>
      </nav>
    </header>

    <main class="hero">
      <section class="left">
        <p class="eyebrow"> IT Student / Future Web Developer</p>
        <h1>Hi, I'm Arjay P. Cabusas.</h1>
        <p class="lead">I am a 3rd Year College Student taking Bachelor of Science in Information Technology at PSU Asingan. I love playing instruments, different sports, and videogames.</p>
        <div class="actions">
          <button class="btn primary" data-panel="about-panel">About Me</button>
          <a class="btn ghost" href="wsad.php" target="_blank" rel="noopener noreferrer">View portfolio</a>
        </div>
        <div class="skills" aria-label="Skills and tools">
          <div class="skill-group">
            <h2>Programming Languages</h2>
            <div class="skill-list"><span class="skill-tag">CSS</span><span class="skill-tag">HTML</span><span class="skill-tag">Java</span><span class="skill-tag">PHP</span><span class="skill-tag">MySQL</span></div>
          </div>
          <div class="skill-group">
            <h2>Tools</h2>
            <div class="skill-list">
              <a class="skill-tag tool-badge" href="https://code.visualstudio.com/" target="_blank" rel="noopener noreferrer" title="Open VS Code website"><img class="tool-logo" src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/vscode/vscode-original.svg" alt="">VS Code</a>
              <a class="skill-tag tool-badge" href="https://www.apachefriends.org/download.html" target="_blank" rel="noopener noreferrer" title="Open XAMPP website"><img class="tool-logo" src="https://cdn.simpleicons.org/xampp/F37623" alt="">XAMPP</a>
              <a class="skill-tag tool-badge" href="https://github.com/" target="_blank" rel="noopener noreferrer" title="Open GitHub website"><img class="tool-logo" src="https://cdn.simpleicons.org/github/181717" alt="">GitHub</a>
            </div>
          </div>
        </div>
      </section>

      <aside>
        <div class="card">
          <div class="decor" aria-hidden="true"></div><div class="floating" aria-hidden="true"></div>
          <div id="avatar" class="avatar" title="Profile picture">AC</div>
          <div class="name" id="display-name">Arjay Cabusas</div><div class="role">Student / IT Developer</div>
          <div class="status"><span></span> Available for projects</div>
          <div class="socials">
            <a href="https://www.facebook.com/arjay.cabusas.2024" title="Facebook" target="_blank" rel="noopener noreferrer" aria-label="Facebook">
              <svg class="social-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 8h3V4h-3c-3.3 0-5 1.9-5 5v3H6v4h3v8h4v-8h3.5l.5-4H13V9c0-.7.3-1 1-1Z" fill="currentColor"/></svg>
            </a>
            <a href="https://www.instagram.com/arjay_dubidubidapdap/" title="Instagram" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
              <svg class="social-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg>
            </a>
          </div>
        </div>
        <a class="card-action" href="wsad.php" target="_blank" rel="noopener noreferrer">
          <span class="card-action-copy">
            <strong>Open my portfolio</strong>
            <small>Web System Analysis and Design</small>
          </span>
          <span class="card-action-arrow" aria-hidden="true">&#8594;</span>
        </a>
      </aside>
    </main>
  </div>

  <div class="panel-backdrop" id="panel-backdrop" hidden>
    <div class="panel" role="dialog" aria-modal="true" aria-labelledby="panel-title">
      <button class="close-panel" id="close-panel" aria-label="Close panel">&times;</button>
      <div id="about-panel" class="panel-content"><p class="eyebrow">About</p><h2 id="panel-title">A student building useful things.</h2><p>I am a person who is positive about every aspect of life. There are many things I like to do, to see, and to experience.</p></div>
      <div id="contact-panel" class="panel-content"><p class="eyebrow">Contact</p><h2>Let's make something.</h2><p>Email: <a href="mailto:arjaycabusas20@gmail.com">arjaycabusas20@gmail.com</a><br>Phone: <a href="tel:09914978236">09914978236</a></p></div>
      <div id="login-panel" class="panel-content"><p class="eyebrow">Member access</p><h2>Log in to view.</h2><form class="stack-form" action="login.php" method="post"><label for="username">Username</label><input id="username" name="username" required autocomplete="username"><label for="password">Password</label><input id="password" name="password" type="password" required autocomplete="current-password"><p class="form-note">Demo account: <strong>arjay</strong> / <strong>arjay123</strong></p><button class="btn primary" type="submit">Log in <span aria-hidden="true">&#8594;</span></button></form></div>
    </div>
  </div>
  <script src="scripts.js"></script>
</body>
</html>
