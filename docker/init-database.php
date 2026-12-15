<?php

declare(strict_types=1);

$database = getenv('MYSQL_DATABASE') ?: 'kchat';
$username = getenv('MYSQL_USER') ?: 'kchat';
$password = getenv('MYSQL_PASSWORD') ?: 'kchat-local-password';
$rootPassword = getenv('MYSQL_ROOT_PASSWORD') ?: 'kchat-local-root-password';

if (!preg_match('/^[a-zA-Z0-9_]+$/', $database) || !preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    fwrite(STDERR, "MySQL database and user names may contain only letters, numbers, and underscores.\n");
    exit(1);
}

$pdo = new PDO('mysql:unix_socket=/run/mysqld/mysqld.sock;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$pdo->exec('ALTER USER \'root\'@\'localhost\' IDENTIFIED BY '.$pdo->quote($rootPassword));
$pdo->exec('CREATE DATABASE IF NOT EXISTS `'.$database.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$pdo->exec('CREATE USER IF NOT EXISTS '.$pdo->quote($username).'@\'%\' IDENTIFIED BY '.$pdo->quote($password));
$pdo->exec('ALTER USER '.$pdo->quote($username).'@\'%\' IDENTIFIED BY '.$pdo->quote($password));
$pdo->exec('GRANT ALL PRIVILEGES ON `'.$database.'`.* TO '.$pdo->quote($username).'@\'%\'');
