<?php
/* =====================================================================
 * SkillSwap - database connection
 * ---------------------------------------------------------------------
 * One PDO connection for the whole request. The driver comes from
 * includes/config.php, so the pages never talk to MySQL or SQLite
 * directly; they only use PDO.
 *
 * Every query in this project is a prepared statement, so user input is
 * never glued into SQL text.
 * ===================================================================== */

require_once __DIR__ . '/config.php';

/**
 * The shared PDO connection (created on first use).
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    if (DB_DRIVER === 'sqlite') {
        $file = SQLITE_PATH;
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0775, true);
        }
        $isNew = !file_exists($file);
        $pdo = new PDO('sqlite:' . $file, null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON');
        if ($isNew) {
            // First run on SQLite: build the tables and the demo data.
            $pdo->exec((string) file_get_contents(__DIR__ . '/../database.sqlite.sql'));
        }
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    return $pdo;
}

/**
 * Friendly message for the "database is not reachable" case, so a broken
 * setup shows a readable page instead of a stack trace.
 */
function db_error_message(Throwable $error): string
{
    if (DB_DRIVER === 'sqlite') {
        return 'The SQLite database could not be opened. Check that the database folder is writable.';
    }
    return 'Could not connect to MySQL. Start Apache and MySQL in XAMPP, then import database.sql in phpMyAdmin.';
}
