<?php

session_start();

require_once 'config/connection.php';

if (! empty($_SESSION['korisnik'])) {
    header('Location: index.php');
    exit;
}

$greskaLogin = '';
if (isset($_SESSION['prijava_greska'])) {
    $greskaLogin = (string) $_SESSION['prijava_greska'];
    unset($_SESSION['prijava_greska']);
}

$porukaSaSesije = '';
$porukaSaSesijeTip = 'warning';
$emailZaPolje = '';
if (isset($_SESSION['prijava_email'])) {
    $emailZaPolje = (string) $_SESSION['prijava_email'];
    unset($_SESSION['prijava_email']);
}

$aktivacijaBanner = null;
if (isset($_GET['aktivacija'])) {
    if ($_GET['aktivacija'] === 'ok') {
        $aktivacijaBanner = ['msg' => 'Nalog je aktiviran. Možeš se ulogovati.', 'tip' => 'success'];
    } elseif ($_GET['aktivacija'] === 'los_token') {
        $aktivacijaBanner = ['msg' => 'Link za aktivaciju nije ispravan ili je već korišćen.', 'tip' => 'danger'];
    }
}
if (! empty($_SESSION['poruka'])) {
    $porukaSaSesije = (string) $_SESSION['poruka'];
    $porukaSaSesijeTip = (string) ($_SESSION['poruka_tip'] ?? 'warning');
    if (! in_array($porukaSaSesijeTip, ['success', 'danger', 'warning', 'info'], true)) {
        $porukaSaSesijeTip = 'warning';
    }
    unset($_SESSION['poruka'], $_SESSION['poruka_tip']);
}

$naslov = 'Prijava';
require 'views/head.php';
require 'views/nav.php';
$rNazad = trim((string) ($_GET['redirect'] ?? ''));
if (array_key_exists('prijava_redirect', $_SESSION)) {
    $rNazad = (string) $_SESSION['prijava_redirect'];
    unset($_SESSION['prijava_redirect']);
}
$redirectPolje = htmlspecialchars($rNazad, ENT_QUOTES, 'UTF-8');
?>
<div class="page-main"><div class="container py-4 py-md-5" style="max-width:420px">
    <h1 class="h4 text-white mb-3">Prijava</h1>
    <?php if ($aktivacijaBanner !== null): ?><div class="alert alert-<?= htmlspecialchars($aktivacijaBanner['tip'], ENT_QUOTES, 'UTF-8') ?> py-2 small"><?= htmlspecialchars($aktivacijaBanner['msg'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($porukaSaSesije !== ''): ?><div class="alert alert-<?= htmlspecialchars($porukaSaSesijeTip, ENT_QUOTES, 'UTF-8') ?> py-2 small"><?= htmlspecialchars($porukaSaSesije, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($greskaLogin !== ''): ?><div class="alert alert-danger py-2 small"><?= htmlspecialchars($greskaLogin, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <form id="forma-prijava" method="post" action="models/obradaprijave.php" class="card border-secondary bg-dark text-white" novalidate>
        <div class="card-body p-3">
            <div id="greske-prijava" class="small mb-3" role="alert"></div>
            <input type="hidden" name="redirect" value="<?= $redirectPolje ?>">
            <div class="mb-3">
                <label class="form-label small" for="prijava-email">E-mail</label>
                <input type="text" class="form-control form-control-sm bg-black text-white border-secondary" name="email" id="prijava-email" inputmode="email" autocomplete="email"
                    value="<?= htmlspecialchars($emailZaPolje, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label small" for="prijava-lozinka">Lozinka</label>
                <input type="password" class="form-control form-control-sm bg-black text-white border-secondary" name="lozinka" id="prijava-lozinka" autocomplete="current-password">
            </div>
            <button type="submit" name="btnPrijava" value="1" class="btn btn-accent btn-sm w-100">Uloguj se</button>
        </div>
    </form>
    <p class="small text-secondary mt-3 mb-0">Nemaš nalog? <a href="register.php" class="text-white">Registruj se</a></p>
</div></div>
<?php require 'views/footer.php';
