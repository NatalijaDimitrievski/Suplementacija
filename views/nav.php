<?php
global $pdo;
if (! isset($pdo)) {
    require_once 'config/connection.php';
}
global $SAJT;
$adminMejlNav = htmlspecialchars((string) ($SAJT['admin_email'] ?? ''), ENT_QUOTES, 'UTF-8');
$korisnik = $_SESSION['korisnik'] ?? null;
?>

<header class="top-bar">
    <div class="container py-2 small">
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-lg-between gap-2 gap-lg-3">
            <span class="top-bar-text">
                <i class="bi bi-shield-fill-check top-bar-icon top-bar-icon--lab" aria-hidden="true"></i>
                Serije testirane u nezavisnim laboratorijama
            </span>
            <span class="top-bar-text text-lg-center flex-lg-grow-1 px-lg-2">
                <i class="bi bi-truck top-bar-icon" aria-hidden="true"></i>
                Besplatna isporuka iznad 8.000 RSD
            </span>
            <div class="top-bar-contact text-lg-end flex-shrink-0">
                <a class="top-bar-link" href="tel:+381601234567"><i class="bi bi-telephone-fill" aria-hidden="true"></i> 060 123 4567</a>
                <span class="top-bar-sep" aria-hidden="true">·</span>
                <a class="top-bar-link" href="mailto:<?= $adminMejlNav ?>"><i class="bi bi-envelope-fill" aria-hidden="true"></i> <?= $adminMejlNav ?></a>
            </div>
        </div>
    </div>
</header>

<nav class="navbar navbar-expand-lg navbar-dark navbar-suplement">
    <div class="container">
        <a class="navbar-brand d-inline-flex align-items-center gap-2" href="index.php">
            <i class="bi bi-lightning-charge-fill bi-brand" aria-hidden="true"></i>
            <span>Suplementacija</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#glavniMeni"
            aria-controls="glavniMeni" aria-expanded="false" aria-label="Meni">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="glavniMeni">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php navigacija_ispisi($pdo, 'header'); ?>
                <?php if ($korisnik && (int) ($korisnik['uloga'] ?? 0) === 2): ?>
                    <li class="nav-item"><a class="nav-link" href="admin.php"><i class="bi bi-speedometer2 nav-icon" aria-hidden="true"></i><span>Admin panel</span></a></li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav ms-auto">
                <?php if (! $korisnik): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php"><i class="bi bi-box-arrow-in-right nav-icon" aria-hidden="true"></i><span>Uloguj se</span></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php"><i class="bi bi-person-plus nav-icon" aria-hidden="true"></i><span>Registruj se</span></a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <span class="nav-link disabled text-white-50 d-inline-flex align-items-center gap-1 mb-0">
                            <i class="bi bi-person-circle nav-icon" aria-hidden="true"></i>
                            <span>Zdravo, <?= htmlspecialchars($korisnik['ime'], ENT_QUOTES, 'UTF-8') ?></span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php"><i class="bi bi-box-arrow-right nav-icon" aria-hidden="true"></i><span>Odjavi se</span></a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
