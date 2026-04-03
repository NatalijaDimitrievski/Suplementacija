<?php

global $pdo;
if (! isset($pdo)) {
    require_once 'config/connection.php';
}
$korisnik = $_SESSION['korisnik'] ?? null;
?>
<footer class="site-footer py-4 mt-5">
    <div class="container">
        <div class="row align-items-center gy-3">
            <div class="col-md-4 text-center text-md-start">
                <p class="mb-0 small text-white-50">&copy; 2026 Suplementacija</p>
            </div>
            <div class="col-md-8">
                <ul class="nav justify-content-center justify-content-md-end flex-wrap gap-2 small">
                    <?php navigacija_ispisi($pdo, 'header'); ?>
                    <?php navigacija_ispisi($pdo, 'footer'); ?>
                    <?php if (! $korisnik): ?>
                        <li class="nav-item"><a class="nav-link px-2 py-1 site-footer-link" href="login.php"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Uloguj se</a></li>
                        <li class="nav-item"><a class="nav-link px-2 py-1 site-footer-link" href="register.php"><i class="bi bi-person-plus" aria-hidden="true"></i> Registruj se</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link px-2 py-1 site-footer-link" href="logout.php"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Odjavi se</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</footer>
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js" defer></script>
</body>
</html>
