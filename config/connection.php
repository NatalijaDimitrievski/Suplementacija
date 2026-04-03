<?php

$url = getenv('DATABASE_URL') ?: getenv('MYSQL_URL');
if ($url !== false && $url !== '' && strpos($url, 'mysql://') === 0) {
    $u = parse_url($url);
    if ($u === false) {
        $host = 'localhost';
        $port = '3306';
        $dbname = 'suplementi';
        $username = 'root';
        $password = '';
    } else {
        $host = $u['host'] ?? 'localhost';
        $port = isset($u['port']) ? (string) $u['port'] : '3306';
        $dbname = isset($u['path']) ? ltrim((string) $u['path'], '/') : 'suplementi';
        $username = isset($u['user']) ? rawurldecode((string) $u['user']) : 'root';
        $password = isset($u['pass']) ? rawurldecode((string) $u['pass']) : '';
    }
} elseif (getenv('MYSQLHOST') !== false && getenv('MYSQLHOST') !== '') {
    $host = (string) getenv('MYSQLHOST');
    $port = (string) (getenv('MYSQLPORT') ?: '3306');
    $dbname = (string) (getenv('MYSQLDATABASE') ?: 'suplementi');
    $username = (string) (getenv('MYSQLUSER') ?: 'root');
    $password = (string) (getenv('MYSQLPASSWORD') ?: '');
} elseif (getenv('MYSQL_HOST') !== false && getenv('MYSQL_HOST') !== '') {
    $host = (string) getenv('MYSQL_HOST');
    $port = (string) (getenv('MYSQL_PORT') ?: '3306');
    $dbname = (string) (getenv('MYSQL_DATABASE') ?: 'suplementi');
    $username = (string) (getenv('MYSQL_USER') ?: 'root');
    $password = (string) (getenv('MYSQL_PASSWORD') ?: '');
} else {
    $host = 'localhost';
    $port = '3306';
    $dbname = 'suplementi';
    $username = 'root';
    $password = '';
}

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $username,
        $password
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    exit('Konekcija sa bazom podataka nije uspela.');
}

$db = $pdo;

$functionsPhp = 'models/functions.php';
if (! is_file($functionsPhp)) {
    $functionsPhp = '../models/functions.php';
}
if (! is_file($functionsPhp)) {
    exit('Greška u učitavanju aplikacije.');
}
require_once $functionsPhp;
