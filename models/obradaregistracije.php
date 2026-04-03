<?php

session_start();

if (! isset($_POST['btnRegistracija'])) {
    header('Location: ../index.php');
    exit;
}

require_once '../config/connection.php';

if (! empty($_SESSION['korisnik'])) {
    header('Location: ../index.php');
    exit;
}

$ime = trim((string) ($_POST['ime'] ?? ''));
$prezime = trim((string) ($_POST['prezime'] ?? ''));
$email = $_POST['email'];
$lozinka = $_POST['lozinka'];
$ponovo = $_POST['lozinka_ponovo'];


$deoImenaRegex = '/^[A-ZČĆŽŠĐ][a-zčćžšđ]{2,}$/u';
$emailRegex = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';
$lozinkaRegex = '/^[\S]{6,50}$/';

$greske = [];
if ($ime === '' || ! preg_match($deoImenaRegex, $ime)) {
    $greske[] = 'Ime mora imati početno veliko slovo, bar 3 slova.';
}
if ($prezime === '' || ! preg_match($deoImenaRegex, $prezime)) {
    $greske[] = 'Prezime mora imati početno veliko slovo, bar 3 slova.';
}
if ($email === '' || ! preg_match($emailRegex, $email)) {
    $greske[] = 'Email adresa nije ispravna.';
}
if ($lozinka === '' || ! preg_match($lozinkaRegex, $lozinka)) {
    $greske[] = 'Lozinka: 6–50 znakova, bez razmaka.';
}
if ($lozinka !== $ponovo) {
    $greske[] = 'Lozinke se ne poklapaju.';
}
if ($greske === [] && users_find_by_email($email) !== null) {
    $_SESSION['poruka'] = 'Nalog sa tim e-mailom već postoji — uloguj se ispod.';
    $_SESSION['poruka_tip'] = 'warning';
    $_SESSION['prijava_email'] = $email;
    header('Location: ../login.php');
    exit;
}

if ($greske !== []) {
    $_SESSION['poruka'] = implode(' ', $greske);
    $_SESSION['poruka_tip'] = 'danger';
    header('Location: ../index.php');
    exit;
}

$rez = users_register($ime, $prezime, $email, $lozinka);
if (! $rez['ok']) {
    $_SESSION['poruka'] = $rez['msg'];
    $_SESSION['poruka_tip'] = 'danger';
    header('Location: ../index.php');
    exit;
}

$tokenAkt = $rez['aktivacioni_token'] ?? null;
if ($tokenAkt !== null && $tokenAkt !== '') {
    email_posalji_aktivacioni_link($email, $ime . ' ' . $prezime, $tokenAkt);
    $_SESSION['poruka'] = 'Nalog je kreiran. Na e-adresu je poslat link za aktivaciju — nakon klika možeš da se uloguješ.';
    $_SESSION['poruka_tip'] = 'success';
    $_SESSION['prijava_email'] = $email;
    header('Location: ../login.php');
    exit;
}

$korisnik = users_find_by_email($email);
if ($korisnik === null) {
    $_SESSION['poruka'] = 'Registracija trenutno nije moguća. Pokušajte ponovo za nekoliko trenutaka.';
    $_SESSION['poruka_tip'] = 'danger';
    header('Location: ../index.php');
    exit;
}

auth_set_user($korisnik);
$_SESSION['poruka'] = 'Uspešna registracija — dobrodošli!';
$_SESSION['poruka_tip'] = 'success';
header('Location: ../index.php');
exit;
