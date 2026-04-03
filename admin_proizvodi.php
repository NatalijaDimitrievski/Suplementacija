<?php

session_start();

require_once 'config/connection.php';

auth_require_admin();

global $pdo;

$greska = '';
$poruka = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['obrisi'])) {
        $id = (int) ($_POST['idProizvod'] ?? 0);
        if ($id > 0) {
            $pdo->prepare('DELETE FROM proizvod WHERE idProizvod = ?')->execute([$id]);
            $poruka = 'Proizvod obrisan.';
        }
    } elseif (isset($_POST['snimi'])) {
        $id = (int) ($_POST['idProizvod'] ?? 0);
        $naziv = trim((string) ($_POST['naziv'] ?? ''));
        $opis = trim((string) ($_POST['opis'] ?? ''));
        $cena = str_replace(',', '.', trim((string) ($_POST['cena'] ?? '0')));
        $slika = trim((string) ($_POST['slika'] ?? ''));
        $kid = (int) ($_POST['kategorijaId'] ?? 0);
        if ($naziv === '') {
            $greska = 'Naziv je obavezan.';
        } elseif ($kid <= 0) {
            $greska = 'Izaberi kategoriju.';
        } else {
            $cenaBr = is_numeric($cena) ? (float) $cena : -1;
            if ($cenaBr < 0) {
                $greska = 'Neispravna cena.';
            } elseif ($id > 0) {
                $pdo->prepare(
                    'UPDATE proizvod SET naziv = ?, opis = ?, cena = ?, slika = ?, kategorijaId = ? WHERE idProizvod = ?'
                )->execute([$naziv, $opis, $cenaBr, $slika, $kid, $id]);
                $poruka = 'Proizvod ažuriran.';
            } else {
                $pdo->prepare(
                    'INSERT INTO proizvod (naziv, opis, cena, slika, kategorijaId) VALUES (?,?,?,?,?)'
                )->execute([$naziv, $opis, $cenaBr, $slika, $kid]);
                $poruka = 'Proizvod dodat.';
            }
        }
    }
}

$kategorije = kategorija_lista($pdo);
$redovi = $pdo->query(
    'SELECT p.idProizvod, p.naziv, p.cena, p.slika, k.naziv AS kat FROM proizvod p
     INNER JOIN kategorija k ON k.idKategorija = p.kategorijaId ORDER BY p.naziv ASC'
)->fetchAll();

$izmeniId = isset($_GET['izmeni']) ? (int) $_GET['izmeni'] : 0;
$zaIzmenu = null;
if ($izmeniId > 0) {
    $st = $pdo->prepare('SELECT idProizvod, naziv, opis, cena, slika, kategorijaId FROM proizvod WHERE idProizvod = ? LIMIT 1');
    $st->execute([$izmeniId]);
    $zaIzmenu = $st->fetch() ?: null;
}

$naslov = 'Admin — proizvodi';
require 'views/head.php';
require 'views/nav.php';
?>
<div class="page-main"><div class="container py-4 py-md-5 col-lg-10">
    <p class="small mb-2"><a href="admin.php" class="link-secondary">← Admin panel</a></p>
    <h1 class="h3 text-white mb-3">Proizvodi</h1>
    <?php if ($greska !== ''): ?><div class="alert alert-danger small"><?= htmlspecialchars($greska, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($poruka !== ''): ?><div class="alert alert-success small"><?= htmlspecialchars($poruka, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <div class="card bg-dark text-white border-secondary mb-4">
        <div class="card-body p-4">
            <h2 class="h6 mb-3"><?= $zaIzmenu ? 'Izmeni proizvod' : 'Novi proizvod' ?></h2>
            <form method="post" action="admin_proizvodi.php<?= $zaIzmenu ? '?izmeni=' . (int) $zaIzmenu['idProizvod'] : '' ?>">
                <?php if ($zaIzmenu): ?>
                    <input type="hidden" name="idProizvod" value="<?= (int) $zaIzmenu['idProizvod'] ?>">
                <?php endif; ?>
                <div class="mb-2">
                    <label class="form-label small" for="naziv">Naziv</label>
                    <input type="text" class="form-control form-control-sm bg-black text-white border-secondary" name="naziv" id="naziv" required maxlength="200"
                        value="<?= htmlspecialchars((string) ($zaIzmenu['naziv'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label small" for="opis">Opis</label>
                    <textarea class="form-control form-control-sm bg-black text-white border-secondary" name="opis" id="opis" rows="3" maxlength="4000"><?= htmlspecialchars((string) ($zaIzmenu['opis'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-3">
                        <label class="form-label small" for="cena">Cena (RSD)</label>
                        <input type="text" class="form-control form-control-sm bg-black text-white border-secondary" name="cena" id="cena" required inputmode="decimal"
                            value="<?= $zaIzmenu ? htmlspecialchars((string) $zaIzmenu['cena'], ENT_QUOTES, 'UTF-8') : '0' ?>">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small" for="kategorijaId">Kategorija</label>
                        <select class="form-select form-select-sm bg-black text-white border-secondary" name="kategorijaId" id="kategorijaId" required>
                            <option value="">—</option>
                            <?php
                            $kidSel = (int) ($zaIzmenu['kategorijaId'] ?? 0);
                            foreach ($kategorije as $k) {
                                $kid = (int) $k['id'];
                                $sel = $kid === $kidSel ? ' selected' : '';
                                echo '<option value="' . $kid . '"' . $sel . '>' . htmlspecialchars((string) $k['naziv'], ENT_QUOTES, 'UTF-8') . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small" for="slika">Slika (URL ili putanja)</label>
                        <input type="text" class="form-control form-control-sm bg-black text-white border-secondary" name="slika" id="slika" maxlength="500" placeholder="assets/images/..."
                            value="<?= htmlspecialchars((string) ($zaIzmenu['slika'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
                <?php if ($zaIzmenu): ?>
                    <button type="submit" name="snimi" value="1" class="btn btn-accent btn-sm">Sačuvaj</button>
                    <a class="btn btn-outline-light btn-sm" href="admin_proizvodi.php">Otkaži</a>
                <?php else: ?>
                    <button type="submit" name="snimi" value="1" class="btn btn-accent btn-sm">Dodaj</button>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-dark table-sm align-middle border-secondary">
            <thead><tr><th>Naziv</th><th>Kat.</th><th>Cena</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($redovi as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $r['naziv'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $r['kat'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= number_format((float) $r['cena'], 2, ',', '.') ?></td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-outline-light btn-sm py-0" href="admin_proizvodi.php?izmeni=<?= (int) $r['idProizvod'] ?>">Izmeni</a>
                            <form method="post" action="admin_proizvodi.php" class="d-inline" onsubmit="return confirm('Obrisati proizvod?');">
                                <input type="hidden" name="idProizvod" value="<?= (int) $r['idProizvod'] ?>">
                                <button type="submit" name="obrisi" value="1" class="btn btn-outline-danger btn-sm py-0">Obriši</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($redovi === []): ?><p class="text-secondary small">Nema proizvoda.</p><?php endif; ?>
</div></div>
<?php require 'views/footer.php';
