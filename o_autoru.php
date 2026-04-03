<?php

session_start();

require_once 'config/connection.php';

$slikaAutor = 'assets/images/autor.jpg';
if (! is_file($slikaAutor)) {
    $slikaAutor = 'assets/images/hero.jpg';
}

$naslov = 'O autoru';
require 'views/head.php';
require 'views/nav.php';
?>
<div class="page-main"><div class="container py-4 py-md-5">
    <div class="row align-items-start g-4">
        <div class="col-md-4 text-center text-md-start">
            <img src="<?= htmlspecialchars($slikaAutor, ENT_QUOTES, 'UTF-8') ?>" class="img-fluid rounded border border-secondary shadow d-block mx-auto mx-md-0" alt="Natalija Dimitrievski" decoding="async" loading="lazy">
        </div>
        <div class="col-md-8">
            <h1 class="h2 text-white mb-3">O autoru</h1>
            <p class="text-secondary">Moje ime je Natalija Dimitrievski. Student sam druge godine i imam 20 godina.</p>
            <p class="text-secondary">Trenirala sam tenis 10 godina, a od prošle godine bavim se trail trčanjem. Paralelno sa tim idem u teretanu.</p>
            <p class="text-secondary mb-0">Ovaj projekat je spojio moju ljubav prema sportu i programiranju.</p>
        </div>
    </div>
</div></div>
<?php require 'views/footer.php';
