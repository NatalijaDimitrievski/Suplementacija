<?php

session_start();

require_once 'config/connection.php';

$naslov = 'Suplementacija';
require 'views/head.php';
require 'views/nav.php';
?>
<div class="page-main">
    <div class="hero-section hero-section--full overflow-hidden position-relative" aria-labelledby="hero-naslov">
        <?php if (! empty($_SESSION['poruka'])): ?>
            <?php
            $porukaTekst = (string) $_SESSION['poruka'];
            $porukaTip = $_SESSION['poruka_tip'] ?? 'success';
            if (! in_array($porukaTip, ['success', 'danger', 'warning'], true)) {
                $porukaTip = 'success';
            }
            unset($_SESSION['poruka'], $_SESSION['poruka_tip']);
            ?>
            <div class="container-fluid px-3 px-md-4 px-xl-5 pt-3 pb-2">
                <div class="alert alert-<?= htmlspecialchars($porukaTip, ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show mb-0" role="alert">
                    <?= htmlspecialchars($porukaTekst, ENT_QUOTES, 'UTF-8') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Zatvori"></button>
                </div>
            </div>
        <?php endif; ?>
        <div class="container-fluid hero-panel position-relative px-3 px-md-4 px-xl-5 py-4 py-md-5 py-lg-6">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-6 col-xl-6">
                    <p class="hero-eyebrow d-inline-flex align-items-center gap-2 small fw-semibold text-uppercase letter-spacing-wide mb-3">
                        <i class="bi bi-shield-fill-check text-accent-green" aria-hidden="true"></i> Provereni proizvodi
                    </p>
                    <h1 id="hero-naslov" class="display-5 fw-bold mb-3 lh-sm text-white">Snaga ishrane koja prati <span class="text-accent-green">tvoje ciljeve</span></h1>
                    <p class="lead text-secondary mb-4 pe-lg-4">Proteini, vitamini i dodaci prilagođeni treningu i zdravlju.</p>
                    <div class="d-flex flex-column flex-sm-row flex-wrap gap-3">
                        <a class="btn btn-accent btn-lg px-4" href="suplementi.php"><i class="bi bi-arrow-right-short fs-4" aria-hidden="true"></i> Pogledaj suplemente</a>
                        <a class="btn btn-outline-light btn-lg px-4" href="register.php">Otvori nalog</a>
                    </div>
                </div>
                <div class="col-lg-6 col-xl-6">
                    <figure class="hero-image-wrap mb-0 w-100">
                        <img src="assets/images/hero.jpg" width="1000" height="800" class="hero-image w-100" alt="Teretana" loading="lazy" decoding="async">
                    </figure>
                </div>
            </div>
        </div>
    </div>
    <div class="home-fill py-5"><div class="container py-md-2">
        <h2 class="h4 text-white text-center mb-4">Brzi pregled</h2>
        <div class="row g-4 text-center">
            <div class="col-md-4"><div class="card border-secondary bg-dark h-100"><div class="card-body p-4">
                <i class="bi bi-clock-history text-accent-green fs-2 mb-2 d-block" aria-hidden="true"></i>
                <h3 class="h6 text-white">Uvek sveže</h3>
                <p class="small text-secondary mb-0">Redovno dopunjavanje zaliha.</p>
            </div></div></div>
            <div class="col-md-4"><div class="card border-secondary bg-dark h-100"><div class="card-body p-4">
                <i class="bi bi-geo-alt text-accent-green fs-2 mb-2 d-block" aria-hidden="true"></i>
                <h3 class="h6 text-white">Dostava</h3>
                <p class="small text-secondary mb-0">Brza isporuka.</p>
            </div></div></div>
            <div class="col-md-4"><div class="card border-secondary bg-dark h-100"><div class="card-body p-4">
                <i class="bi bi-chat-dots text-accent-green fs-2 mb-2 d-block" aria-hidden="true"></i>
                <h3 class="h6 text-white">Podrška</h3>
                <p class="small text-secondary mb-0">Tu smo za pitanja.</p>
            </div></div></div>
        </div>
    </div></div>
    <div id="kontaktiraj" class="kontakt-poziv py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 col-xl-7">
                    <div class="card border-secondary bg-dark text-white shadow">
                        <div class="card-body p-4 p-md-5">
                            <h2 class="h5 mb-3"><i class="bi bi-chat-dots text-accent-green me-2" aria-hidden="true"></i>Kontaktirajte nas</h2>
                            <p class="text-secondary small mb-4 mb-md-3">Imate pitanje o proizvodima, porudžbini ili saradnji? Pišite nam preko kontakt forme — odgovaramo u najkraćem roku.</p>
                            <a href="kontakt.php" class="btn btn-accent btn-lg">Idi na kontakt</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php
require 'views/footer.php';
