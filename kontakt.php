<?php

session_start();

require_once 'config/connection.php';

global $pdo;

$greskaKontakt = '';
if (isset($_SESSION['kontakt_greska'])) {
    $greskaKontakt = (string) $_SESSION['kontakt_greska'];
    unset($_SESSION['kontakt_greska']);
}

$uspehKontakt = false;
if (! empty($_SESSION['kontakt_uspeh'])) {
    $uspehKontakt = true;
    unset($_SESSION['kontakt_uspeh']);
}

$mailUpozorenjeKontakt = '';
if (isset($_SESSION['kontakt_mail_upozorenje'])) {
    $mailUpozorenjeKontakt = (string) $_SESSION['kontakt_mail_upozorenje'];
    unset($_SESSION['kontakt_mail_upozorenje']);
}

$imeVal = '';
$prezimeVal = '';
$emailVal = '';
$porukaVal = '';
if (isset($_SESSION['kontakt_ime'])) {
    $imeVal = (string) $_SESSION['kontakt_ime'];
    $prezimeVal = (string) ($_SESSION['kontakt_prezime'] ?? '');
    $emailVal = (string) ($_SESSION['kontakt_email'] ?? '');
    $porukaVal = (string) ($_SESSION['kontakt_poruka'] ?? '');
    unset($_SESSION['kontakt_ime'], $_SESSION['kontakt_prezime'], $_SESSION['kontakt_email'], $_SESSION['kontakt_poruka']);
}

$naslov = 'Kontakt';
require 'views/head.php';
require 'views/nav.php';
?>
<div class="page-main"><div class="container py-4 py-md-5">
    <div class="row justify-content-center"><div class="col-lg-8 col-xl-7">
        <h1 class="h2 mb-4 text-white">Kontakt</h1>
        <?php if ($uspehKontakt): ?>
            <?php if ($mailUpozorenjeKontakt !== ''): ?><div class="alert alert-warning small"><?= htmlspecialchars($mailUpozorenjeKontakt, ENT_QUOTES, 'UTF-8') ?></div>
            <?php else: ?><div class="alert alert-success small">Poruka je poslata.</div><?php endif; ?>
        <?php elseif ($greskaKontakt !== ''): ?><div class="alert alert-danger small"><?= htmlspecialchars($greskaKontakt, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <div class="card border"><div class="card-body p-4">
            <h2 class="h6 text-white mb-3">Poruka administratoru</h2>
            <form id="forma-kontakt" method="post" action="models/obradakontakt.php" novalidate>
                <div id="greske-kontakt" class="small mb-3" role="alert"></div>
                <div class="mb-3">
                    <label class="form-label small text-white-50" for="kontakt-ime">Ime</label>
                    <input type="text" class="form-control bg-dark text-white border-secondary" name="ime" id="kontakt-ime" maxlength="100" autocomplete="given-name"
                        value="<?= htmlspecialchars($imeVal, ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label small text-white-50" for="kontakt-prezime">Prezime</label>
                    <input type="text" class="form-control bg-dark text-white border-secondary" name="prezime" id="kontakt-prezime" maxlength="100" autocomplete="family-name"
                        value="<?= htmlspecialchars($prezimeVal, ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label small text-white-50" for="kontakt-email">E-pošta</label>
                    <input type="text" class="form-control bg-dark text-white border-secondary" name="email" id="kontakt-email" inputmode="email" maxlength="190" autocomplete="email"
                        value="<?= htmlspecialchars($emailVal, ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label small text-white-50" for="kontakt-poruka">Poruka</label>
                    <textarea class="form-control bg-dark text-white border-secondary" name="poruka" id="kontakt-poruka" rows="5" maxlength="4000"><?=
                        htmlspecialchars($porukaVal, ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <button type="submit" name="btnKontakt" value="1" class="btn btn-accent">Pošalji</button>
            </form>
        </div></div>
    </div></div>
</div></div>
<?php require 'views/footer.php';
