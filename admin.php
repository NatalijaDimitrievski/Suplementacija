<?php


session_start();

require_once 'config/connection.php';

auth_require_admin();

$naslov = 'Admin panel';
require 'views/head.php';
require 'views/nav.php';
?>
<div class="page-main"><div class="container py-4 py-md-5">
    <h1 class="h3 text-white mb-2">Admin panel</h1>
    <p class="text-secondary small mb-4">Upravljanje dinamičkim sadržajem sajta.</p>

    <ul class="list-unstyled row g-3">
        <li class="col-md-6 col-xl-4">
            <a class="card bg-dark text-white border-secondary text-decoration-none h-100 p-3 d-block" href="admin_proizvodi.php">
                <span class="fw-semibold d-block mb-1 text-white"><i class="bi bi-box-seam me-1"></i> Proizvodi</span>
                <span class="small text-secondary">Dodaj, izmeni, obriši suplemente.</span>
            </a>
        </li>
        <li class="col-md-6 col-xl-4">
            <a class="card bg-dark text-white border-secondary text-decoration-none h-100 p-3 d-block" href="admin_navigacija.php">
                <span class="fw-semibold d-block mb-1 text-white"><i class="bi bi-list-ul me-1"></i> Navigacija</span>
                <span class="small text-secondary">Linkovi u meniju i podnožju.</span>
            </a>
        </li>
        <li class="col-md-6 col-xl-4">
            <a class="card bg-dark text-white border-secondary text-decoration-none h-100 p-3 d-block" href="admin_korisnici.php">
                <span class="fw-semibold d-block mb-1 text-white"><i class="bi bi-people me-1"></i> Korisnici</span>
                <span class="small text-secondary">Pregled registrovanih naloga.</span>
            </a>
        </li>
        <li class="col-md-6 col-xl-4">
            <a class="card bg-dark text-white border-secondary text-decoration-none h-100 p-3 d-block" href="admin_kontakt.php">
                <span class="fw-semibold d-block mb-1 text-white"><i class="bi bi-envelope me-1"></i> Kontakt poruke</span>
                <span class="small text-secondary">Poruke iz forme.</span>
            </a>
        </li>
        <li class="col-md-6 col-xl-4">
            <a class="card bg-dark text-white border-secondary text-decoration-none h-100 p-3 d-block" href="anketa_admin.php">
                <span class="fw-semibold d-block mb-1 text-white"><i class="bi bi-bar-chart me-1"></i> Ankete</span>
                <span class="small text-secondary">Pitanja, odgovori, statistika.</span>
            </a>
        </li>
    </ul>
</div></div>
<?php require 'views/footer.php';
