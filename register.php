<?php

session_start();

require_once 'config/connection.php';

if (! empty($_SESSION['korisnik'])) {
    header('Location: index.php');
    exit;
}

$naslov = 'Registracija';
require 'views/head.php';
require 'views/nav.php';
?>
<div class="page-main"><div class="container py-4 py-md-5" style="max-width:420px">
    <h1 class="h4 text-white mb-3">Registracija</h1>
    <p class="small text-secondary mb-3">Posle registracije na e-poštu stiže link za <strong class="text-white-50">aktivaciju naloga</strong>; bez toga se ne možeš ulogovati.</p>
    <form id="forma-registracija" method="post" action="models/obradaregistracije.php" class="card border-secondary bg-dark text-white" novalidate>
        <div class="card-body p-3">
            <div id="greske-registracija" class="small mb-3" role="alert"></div>
            <div class="mb-3">
                <label class="form-label small" for="ime">Ime</label>
                <input type="text" class="form-control form-control-sm bg-black text-white border-secondary" name="ime" id="ime" autocomplete="given-name" maxlength="80">
            </div>
            <div class="mb-3">
                <label class="form-label small" for="prezime">Prezime</label>
                <input type="text" class="form-control form-control-sm bg-black text-white border-secondary" name="prezime" id="prezime" autocomplete="family-name" maxlength="80">
            </div>
            <div class="mb-3">
                <label class="form-label small" for="email">E-mail</label>
                <input type="text" class="form-control form-control-sm bg-black text-white border-secondary" name="email" id="email" inputmode="email" autocomplete="email">
            </div>
            <div class="mb-3">
                <label class="form-label small" for="reg-loz">Lozinka</label>
                <input type="password" class="form-control form-control-sm bg-black text-white border-secondary" name="lozinka" id="reg-loz" autocomplete="new-password">
            </div>
            <div class="mb-3">
                <label class="form-label small" for="reg-loz2">Ponovi lozinku</label>
                <input type="password" class="form-control form-control-sm bg-black text-white border-secondary" name="lozinka_ponovo" id="reg-loz2" autocomplete="new-password">
            </div>
            <button type="submit" name="btnRegistracija" value="1" class="btn btn-accent btn-sm w-100">Registruj se</button>
        </div>
    </form>
    <p class="small text-secondary mt-3 mb-0"><a href="login.php" class="text-white">Uloguj se</a></p>
</div></div>
<?php require 'views/footer.php';
