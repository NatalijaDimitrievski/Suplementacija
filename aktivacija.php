<?php

require_once 'config/connection.php';

$token = isset($_GET['token']) ? trim((string) $_GET['token']) : '';
if ($token === '' || strlen($token) !== 64 || ! ctype_xdigit($token)) {
    header('Location: login.php?aktivacija=los_token');
    exit;
}

$st = $pdo->prepare('UPDATE korisnik SET aktivan = 1, aktivacioni_token = NULL WHERE aktivacioni_token = ?');
$st->execute([$token]);

if ($st->rowCount() > 0) {
    header('Location: login.php?aktivacija=ok');
} else {
    header('Location: login.php?aktivacija=los_token');
}
exit;
