<?php
// Copy this file to config.php and fill in your own values.
// config.php is listed in .gitignore and must never be committed.

// ---- Database ----
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_database_name');
define('DB_USER', 'your_database_user');
define('DB_PASS', 'your_database_password');

// ---- Site ----
define('BASE_URL', '/shelfsense');         // folder the site lives in, e.g. https://your-domain.example/shelfsense/
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_UPLOAD', 3 * 1024 * 1024);   // 3 MB per photo
define('APP_DEBUG', false);              // keep false in production; true shows DB errors and reset links
