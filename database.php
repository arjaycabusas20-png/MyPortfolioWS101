<?php

function db(): PDO
{
    static $connection;

    if ($connection instanceof PDO) {
        return $connection;
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $rootConnection = new PDO(
        'mysql:host=127.0.0.1;port=3306;charset=utf8mb4',
        'root',
        '',
        $options
    );

    $rootConnection->exec(
        'CREATE DATABASE IF NOT EXISTS arjay_portfolio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );

    $connection = new PDO(
        'mysql:host=127.0.0.1;port=3306;dbname=arjay_portfolio;charset=utf8mb4',
        'root',
        '',
        $options
    );

    $connection->exec(
        'CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            username VARCHAR(50) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY users_username_unique (username)
        ) ENGINE=InnoDB'
    );

    $connection->exec(
        'CREATE TABLE IF NOT EXISTS portfolio_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(120) NOT NULL,
            category VARCHAR(60) NOT NULL DEFAULT "Project",
            description TEXT NOT NULL,
            link_url VARCHAR(255) DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB'
    );

    $connection->exec(
        'CREATE TABLE IF NOT EXISTS wsad_projects (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(120) NOT NULL,
            category VARCHAR(60) NOT NULL DEFAULT "Project",
            description TEXT NOT NULL,
            link_url VARCHAR(255) DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB'
    );

    $connection->exec(
        'INSERT INTO users (username, password_hash)
        VALUES (\'arjay\', \'$2y$10$YncTO1eSKL8z6Xp8P24NreMlVXMVPzLV0aHAIgP6BlekHYX0wYtjK\')
        ON DUPLICATE KEY UPDATE username = VALUES(username)'
    );

    $connection->exec(
        "INSERT INTO portfolio_items (title, category, description, link_url)
        SELECT
            'Portfolio Website',
            'Web Development',
            'A portfolio website built with HTML, CSS, and PHP for presenting work and managing content through a MySQL-backed admin panel.',
            '#'
        WHERE NOT EXISTS (
            SELECT 1 FROM portfolio_items
            WHERE title = 'Portfolio Website' AND category = 'Web Development'
        )"
    );

    return $connection;
}
