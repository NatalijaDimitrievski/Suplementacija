<?php

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['btnKontakt'])) {
    header('Location: ../kontakt.php');
    exit;
}

require_once '../config/connection.php';

global $pdo;

$ime = trim((string) ($_POST['ime'] ?? ''));
$prezime = trim((string) ($_POST['prezime'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$poruka = trim((string) ($_POST['poruka'] ?? ''));

$snimiSesijuGreska = static function ($msg) use ($ime, $prezime, $email, $poruka) {
    unset(
        $_SESSION['kontakt_greska'],
        $_SESSION['kontakt_uspeh'],
        $_SESSION['kontakt_mail_upozorenje'],
        $_SESSION['kontakt_ime'],
        $_SESSION['kontakt_prezime'],
        $_SESSION['kontakt_email'],
        $_SESSION['kontakt_poruka']
    );
    $_SESSION['kontakt_greska'] = $msg;
    $_SESSION['kontakt_ime'] = $ime;
    $_SESSION['kontakt_prezime'] = $prezime;
    $_SESSION['kontakt_email'] = $email;
    $_SESSION['kontakt_poruka'] = $poruka;
    header('Location: ../kontakt.php');
    exit;
};

if (mb_strlen($ime) < 2) {
    $snimiSesijuGreska('Ime mora imati bar 2 znaka.');
}
if (mb_strlen($prezime) < 2) {
    $snimiSesijuGreska('Prezime mora imati bar 2 znaka.');
}
if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $snimiSesijuGreska('Unesi ispravnu e-adresu.');
}
if (mb_strlen($poruka) < 10) {
    $snimiSesijuGreska('Poruka mora imati bar 10 znakova.');
}
if (mb_strlen($poruka) > 4000) {
    $snimiSesijuGreska('Poruka je predugačka.');
}

global $SAJT;
$adminMejl = (string) ($SAJT['admin_email'] ?? '');
if ($adminMejl === '' || ! filter_var($adminMejl, FILTER_VALIDATE_EMAIL)) {
    $snimiSesijuGreska('Slanje poruke trenutno nije moguće. Pokušajte kasnije ili pišite direktno na e-adresu iz zaglavlja sajta.');
}

$st = $pdo->prepare('INSERT INTO kontakt (ime, prezime, email, poruka, datum) VALUES (?, ?, ?, ?, NOW())');
$st->execute([$ime, $prezime, $email, $poruka]);
$idPoruke = (int) $pdo->lastInsertId();
$telo = "Nova poruka (#{$idPoruke})\r\n\r\nIme: {$ime}\r\nPrezime: {$prezime}\r\nE-mail: {$email}\r\n\r\n{$poruka}\r\n";
$poslato = posalji_mejl($adminMejl, 'Kontakt forma — Suplementacija', $telo, $email);

unset(
    $_SESSION['kontakt_greska'],
    $_SESSION['kontakt_uspeh'],
    $_SESSION['kontakt_mail_upozorenje'],
    $_SESSION['kontakt_ime'],
    $_SESSION['kontakt_prezime'],
    $_SESSION['kontakt_email'],
    $_SESSION['kontakt_poruka']
);
$_SESSION['kontakt_uspeh'] = true;
if (! $poslato) {
    $_SESSION['kontakt_mail_upozorenje'] = 'Poruka je zabeležena, ali automatska e-pošta nije poslata. Ako želite odgovor, pošaljite poruku ponovo sa iste adrese ili nas kontaktirajte direktno.';
}
header('Location: ../kontakt.php');
exit;
