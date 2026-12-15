<?php
// Usage, in a terminal only: php bin/create-admin.php
if (PHP_SAPI !== 'cli') exit;

chdir(dirname(__DIR__));
require 'Core/function.php';
require 'Core/DbManager.php';

$username = trim(readline('Username: '));
$email = trim(readline('Email: '));
$password = readline('Password (12 characters minimum): ');

if ($username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) < 12
) {
    exit("Invalid username, email or password.\n");
}

(new DbManager())->db
    ->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)')
    ->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), 'admin']);

echo "Admin created.\n";