# Arjay Cabusas Portfolio

The original PHP portfolio is `index.php`; its session-based login and portfolio panels are preserved. The direct static portfolio is `index.html`. Both link to the separate Web System Analysis and Design project at `wsad.php`, which opens without login.

The portfolio also includes an administrator area for managing users and project links.

## Run locally

With XAMPP installed, run this folder from PowerShell:

```powershell
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8000
```

Open `http://127.0.0.1:8000/` for the original PHP portfolio or `http://127.0.0.1:8000/index.html` for the static portfolio.

## Login and project access

The PHP portfolio uses the login form on `index.php`; the seeded demo account is `arjay` / `arjay123`. Change its password before using this site beyond a local demo. The static portfolio at `index.html` and the WSAD project at `wsad.php` open without signing in.

## MySQL database

`database.php` creates the `arjay_portfolio` database and tables when the PHP site connects to MySQL. The SQL setup file is also available for phpMyAdmin:

In XAMPP:

1. Open `http://localhost/phpmyadmin`.
2. Select **Import** and choose `database.sql`.
3. Select **Go**.
