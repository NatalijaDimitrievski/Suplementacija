<?php

session_start();

require_once 'config/connection.php';

global $pdo;

$korisnik = $_SESSION['korisnik'] ?? null;
$anketa_greska = '';
$anketa_poruka = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['anketa_glasaj'])) {
    if (! $korisnik) {
        $anketa_greska = 'Morate se ulogovati da biste glasali.';
    } elseif (empty($_POST['anketa_odgovor'])) {
        $anketa_greska = 'Izaberi odgovor.';
    } else {
        $idOdg = (int) $_POST['anketa_odgovor'];
        $st = $pdo->prepare(
            'SELECT o.idOdgovor, o.anketaId FROM odgovor o
             INNER JOIN anketa a ON a.idAnketa = o.anketaId
             WHERE o.idOdgovor = ? AND a.aktivan = 1 LIMIT 1'
        );
        $st->execute([$idOdg]);
        $red = $st->fetch();
        if (! $red) {
            $anketa_greska = 'Neispravan izbor ili anketa nije aktivna.';
        } else {
            $idAnk = (int) $red['anketaId'];
            $idKor = (int) $korisnik['id'];
            $stG = $pdo->prepare(
                'SELECT r.idRezultat FROM rezultat r
                 INNER JOIN odgovor o ON o.idOdgovor = r.odgovorId
                 WHERE r.korisnikId = ? AND o.anketaId = ? LIMIT 1'
            );
            $stG->execute([$idKor, $idAnk]);
            if ($stG->fetch()) {
                $anketa_greska = 'Već si glasao u ovoj anketi.';
            } else {
                $pdo->prepare('INSERT INTO rezultat (korisnikId, odgovorId) VALUES (?, ?)')->execute([$idKor, $idOdg]);
                $anketa_poruka = 'Tvoj glas je upisan.';
            }
        }
    }
}

$anketa_aktivna = null;
$anketa_odgovori = [];
try {
    $st = $pdo->query('SELECT idAnketa, pitanje FROM anketa WHERE aktivan = 1 LIMIT 1');
    $anketa_aktivna = $st->fetch() ?: null;
    if ($anketa_aktivna) {
        $sO = $pdo->prepare('SELECT idOdgovor, tekst FROM odgovor WHERE anketaId = ? ORDER BY idOdgovor ASC');
        $sO->execute([(int) $anketa_aktivna['idAnketa']]);
        $anketa_odgovori = $sO->fetchAll();
    }
} catch (PDOException $e) {
}

$qSup = trim((string) ($_GET['q'] ?? $_POST['anketa_zadrzi_q'] ?? ''));
$kidSup = isset($_GET['kat']) ? (int) $_GET['kat'] : (int) ($_POST['anketa_zadrzi_kat'] ?? 0);
$kategorijeSup = [];
$proizvodiSup = [];
try {
    $kategorijeSup = kategorija_lista($pdo);
    $sqlSup = 'SELECT p.idProizvod AS id, p.naziv, p.opis, p.cena, p.slika, k.naziv AS kategorija_naziv FROM proizvod p
        INNER JOIN kategorija k ON k.idKategorija = p.kategorijaId WHERE 1=1';
    $parSup = [];
    if ($qSup !== '') {
        $sqlSup .= ' AND (p.naziv LIKE ? OR p.opis LIKE ?)';
        $like = '%' . $qSup . '%';
        $parSup[] = $like;
        $parSup[] = $like;
    }
    if ($kidSup > 0) {
        $sqlSup .= ' AND p.kategorijaId = ?';
        $parSup[] = $kidSup;
    }
    $sqlSup .= ' ORDER BY p.naziv ASC';
    $stSup = $pdo->prepare($sqlSup);
    $stSup->execute($parSup);
    $proizvodiSup = $stSup->fetchAll();
} catch (PDOException $e) {
}

$proizvodiZaJs = [];
foreach ($proizvodiSup as $pr) {
    $proizvodiZaJs[] = [
        'id' => (int) $pr['id'],
        'name' => (string) $pr['naziv'],
        'price' => (float) ($pr['cena'] ?? 0),
        'image' => ($pr['slika'] !== '' && $pr['slika'] !== null) ? (string) $pr['slika'] : 'assets/images/hero.jpg',
    ];
}

$naslov = 'Suplementi';
require 'views/head.php';
require 'views/nav.php';
?>
<div class="page-main"><div class="container py-3 py-md-4">
    <header class="product-offer-header mb-3 mb-lg-4">
        <h1 class="product-offer-lead text-white mb-2">Pogledajte našu ponudu</h1>
        <p class="product-offer-tagline text-secondary mb-0">Provereni brendovi i fer cene.</p>
        <h2 class="product-offer-section h5 text-white-50 fw-normal mt-3 mb-0">Suplementi — galerija</h2>
    </header>
    <div class="row g-3 g-xl-4 align-items-start">
        <aside class="col-12 col-lg-3 product-filters-aside" aria-label="Filteri pretrage">
            <p class="small text-secondary mb-2">Filteri</p>
            <form class="product-filters d-flex flex-column gap-2" method="get" action="suplementi.php">
                <div>
                    <label class="form-label small text-white-50 mb-0" for="polje-q">Tekst</label>
                    <input type="search" name="q" id="polje-q" class="form-control form-control-sm bg-dark text-white border-secondary w-100" maxlength="120" value="<?= htmlspecialchars($qSup, ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div>
                    <label class="form-label small text-white-50 mb-0" for="polje-kat">Kategorija</label>
                    <select name="kat" id="polje-kat" class="form-select form-select-sm bg-dark text-white border-secondary w-100">
                        <option value="0">Sve</option>
                        <?php foreach ($kategorijeSup as $k): ?>
                            <option value="<?= (int) $k['id'] ?>"<?= $kidSup === (int) $k['id'] ? ' selected' : '' ?>><?= htmlspecialchars((string) $k['naziv'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="d-flex flex-wrap gap-2 pt-1">
                    <button type="submit" class="btn btn-accent btn-sm">Primeni</button>
                    <a class="btn btn-outline-light btn-sm" href="suplementi.php">Reset</a>
                </div>
            </form>
            <div class="card bg-dark text-white border-secondary mt-3" id="korpa-panel">
                <div class="card-header d-flex flex-column gap-2 py-2 px-2">
                    <span class="small mb-0">Korpa — <span id="cartCount">0</span> st.</span>
                    <button type="button" class="btn btn-sm btn-outline-danger w-100" id="btnClearCart">Isprazni korpu</button>
                </div>
                <div id="cartRegion" class="card-body p-0 small"></div>
            </div>
        </aside>
        <div class="col-12 col-lg-9">
            <?php if ($proizvodiSup === []): ?>
                <p class="text-secondary small mb-0">Nema proizvoda za zadate filtere.</p>
            <?php else: ?>
                <div class="row g-2 g-md-3 product-grid">
                    <?php foreach ($proizvodiSup as $pr): ?>
                        <?php
                        $src = $pr['slika'] !== '' ? (string) $pr['slika'] : 'assets/images/hero.jpg';
                        $opisKratko = trim((string) ($pr['opis'] ?? ''));
                        if (mb_strlen($opisKratko) > 120) {
                            $opisKratko = mb_substr($opisKratko, 0, 117) . '…';
                        }
                        $cenaBr = isset($pr['cena']) ? (float) $pr['cena'] : 0.0;
                        $katNaz = trim((string) ($pr['kategorija_naziv'] ?? ''));
                        ?>
                        <div class="col-6 col-md-4 col-xl-3">
                            <article class="product-grid__card product-grid__card--compact d-flex flex-column h-100">
                                <div class="product-grid__img-wrap">
                                    <?php if ($katNaz !== ''): ?>
                                        <span class="product-grid__badge"><?= htmlspecialchars($katNaz, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                    <img class="product-grid__img" src="<?= htmlspecialchars($src, ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars((string) $pr['naziv'], ENT_QUOTES, 'UTF-8') ?>"
                                        width="480" height="360" loading="lazy">
                                </div>
                                <div class="product-grid__body d-flex flex-column flex-grow-1">
                                    <h2 class="product-grid__title text-white"><?= htmlspecialchars((string) $pr['naziv'], ENT_QUOTES, 'UTF-8') ?></h2>
                                    <p class="product-grid__opis text-secondary mb-2 flex-grow-1"><?= htmlspecialchars($opisKratko, ENT_QUOTES, 'UTF-8') ?></p>
                                    <div class="product-grid__footer d-flex flex-column gap-2 mt-auto">
                                        <span class="product-grid__cena"><?= number_format($cenaBr, 2, ',', '.') ?> <span class="product-grid__cena-cur">RSD</span></span>
                                        <button type="button" class="btn btn-accent btn-sm w-100 btn-add-to-cart" data-id="<?= (int) $pr['id'] ?>">Dodaj u korpu</button>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <section id="anketa" class="mt-4 mt-xl-5 pt-3 border-top border-secondary">
        <h2 class="h5 text-white mb-3">Anketa</h2>
        <?php if ($anketa_greska !== ''): ?><div class="alert alert-danger small"><?= htmlspecialchars($anketa_greska, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php if ($anketa_poruka !== ''): ?><div class="alert alert-success small"><?= htmlspecialchars($anketa_poruka, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

        <?php if (! $anketa_aktivna): ?>
            <p class="text-secondary small mb-0">Trenutno nema aktivne ankete.</p>
        <?php else: ?>
            <form method="post" action="suplementi.php#anketa" class="card bg-dark text-white border-secondary">
                <input type="hidden" name="anketa_zadrzi_q" value="<?= htmlspecialchars($qSup, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="anketa_zadrzi_kat" value="<?= (int) $kidSup ?>">
                <div class="card-body p-3 p-md-4">
                    <p class="mb-3 fw-semibold"><?= htmlspecialchars((string) $anketa_aktivna['pitanje'], ENT_QUOTES, 'UTF-8') ?></p>
                    <table class="table table-dark table-borderless table-sm mb-3">
                        <?php foreach ($anketa_odgovori as $o): ?>
                            <tr>
                                <td>
                                    <label class="d-flex align-items-center gap-2 mb-0">
                                        <input type="radio" name="anketa_odgovor" value="<?= (int) $o['idOdgovor'] ?>">
                                        <span><?= htmlspecialchars((string) $o['tekst'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </label>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                    <button type="submit" name="anketa_glasaj" value="1" class="btn btn-accent btn-sm">Glasaj</button>
                </div>
            </form>
        <?php endif; ?>

        <?php if ($korisnik && (int) ($korisnik['uloga'] ?? 0) === 2): ?>
            <p class="mt-2 small mb-0"><a href="admin.php" class="link-secondary">Admin panel</a></p>
        <?php endif; ?>
    </section>
</div></div>
<script>
window.SUPLEMENTI = <?= json_encode(['loggedIn' => $korisnik !== null, 'products' => $proizvodiZaJs], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS) ?>;
</script>
<?php require 'views/footer.php';
