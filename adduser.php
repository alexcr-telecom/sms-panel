<?php
require_once 'includes/database.php';
$hash = password_hash('admin123', PASSWORD_DEFAULT);
Database::getInstance()->query(
    "UPDATE users SET password = ? WHERE username = 'admin'",
    [$hash]
);
echo "Password updated!";
