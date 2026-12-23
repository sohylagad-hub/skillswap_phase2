<?php
/* =====================================================================
 * SkillSwap - configuration (Phase 2)
 * Course : Network and Web Programming (CNC111) - E-JUST
 * ---------------------------------------------------------------------
 * This is the only file a student normally has to touch.
 *
 * DB_DRIVER = 'mysql'  -> XAMPP / phpMyAdmin (the normal course setup)
 * DB_DRIVER = 'sqlite' -> one single file database, useful for a quick
 *                         test on a machine without MySQL running.
 * Everything else in the project works the same way on both drivers.
 * ===================================================================== */

/* ---- 1. Which database server are we using? ------------------------- */
const DB_DRIVER = 'mysql';          // 'mysql' or 'sqlite'

/* ---- 2. MySQL settings (XAMPP defaults) ----------------------------- */
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'skillswap';
const DB_USER = 'root';
const DB_PASS = '';                 // XAMPP's root user has no password
const DB_CHARSET = 'utf8mb4';

/* ---- 3. SQLite settings (used only when DB_DRIVER = 'sqlite') ------- */
const SQLITE_PATH = __DIR__ . '/../database/skillswap.sqlite';

/* ---- 4. Application settings ---------------------------------------- */
const APP_NAME = 'SkillSwap';
const APP_PHASE = 'Phase 2';

/* The demo accounts created by database.sql all use this password. */
const DEMO_PASSWORD = 'Demo@1234';

/* Limits used by both the PHP validation and the JavaScript validation. */
const LIMIT_NAME = 60;
const LIMIT_MAJOR = 60;
const LIMIT_BIO = 300;
const LIMIT_EXPERIENCE = 600;
const LIMIT_SKILL = 40;
const LIMIT_SKILLS = 15;
const LIMIT_RESOURCES = 10;
const LIMIT_MESSAGE = 300;
const LIMIT_URL = 300;
const LIMIT_RESOURCE_TITLE = 80;

/* The fixed value lists of the database (also used to check form input). */
const TEACHING_PREFS = ['one-on-one', 'resources', 'both'];
const RESOURCE_TYPES = ['course', 'website', 'video', 'book', 'notes'];
const REQUEST_STATUSES = ['pending', 'accepted', 'rejected'];
