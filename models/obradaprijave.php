<?php

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['btnPrijava'])) {
    header('Location: ../login.php');
    exit;
}

require_once '../config/connection.php';

if (! empty($_SESSION['korisnik'])) {
    header('Location: ../index.php');
    exit;
}

$email = trim((string) ($_POST['email'] ?? ''));
$lozinka = (string) ($_POST['lozinka'] ?? '');
$cilj = trim((string) ($_POST['redirect'] ?? ''));
if ($cilj !== '' && ! preg_match('/^[A-Za-z0-9_-]+\.php$/', $cilj)) {
    $cilj = '';
}

$korisnik = users_find_by_email($email);

if ($korisnik === null || ! password_verify($lozinka, $korisnik['lozinka'])) {
    $_SESSION['prijava_greska'] = 'Pogrešan e-mail ili lozinka.';
    $_SESSION['prijava_email'] = $email;
    $_SESSION['prijava_redirect'] = $cilj;
    header('Location: ../login.php');
    exit;
}

auth_set_user($korisnik);
if ($cilj === '') {
    $cilj = 'index.php';
}
header('Location: ../' . $cilj);
exit;
