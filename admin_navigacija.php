<?php

session_start();

require_once 'config/connection.php';

auth_require_admin();

global $pdo;

$greska = '';
$poruka = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['obrisi'])) {
        $id = (int) ($_POST['idLink'] ?? 0);
        if ($id > 0) {
            $pdo->prepare('DELETE FROM navigacija WHERE idLink = ?')->execute([$id]);
            $poruka = 'Stavka obrisana.';
        }
    } elseif (isset($_POST['dodaj'])) {
        $naziv = trim((string) ($_POST['Naziv'] ?? ''));
        $putanja = trim((string) ($_POST['Putanja'] ?? ''));
        $zona = strtolower(trim((string) ($_POST['zona'] ?? 'header')));
        $redosled = (int) ($_POST['redosled'] ?? 0);
        if ($naziv === '' || $putanja === '') {
            $greska = 'Naziv i putanja su obavezni.';
        } elseif (! in_array($zona, ['header', 'footer'], true)) {
            $greska = 'Zona mora biti header ili footer.';
        } else {
            $pdo->prepare(
                'INSERT INTO navigacija (Naziv, Putanja, zona, redosled) VALUES (?,?,?,?)'
            )->execute([$naziv, $putanja, $zona, $redosled]);
            $poruka = 'Dodata stavka.';
        }
    } elseif (isset($_POST['sacuvaj'])) {
        $id = (int) ($_POST['idLink'] ?? 0);
        $naziv = trim((string) ($_POST['Naziv'] ?? ''));
        $putanja = trim((string) ($_POST['Putanja'] ?? ''));
        $zona = strtolower(trim((string) ($_POST['zona'] ?? 'header')));
        $redosled = (int) ($_POST['redosled'] ?? 0);
        if ($id <= 0 || $naziv === '' || $putanja === '') {
            $greska = 'Neispravan unos.';
        } elseif (! in_array($zona, ['header', 'footer'], true)) {
            $greska = 'Zona mora biti header ili footer.';
        } else {
            $pdo->prepare(
                'UPDATE navigacija SET Naziv = ?, Putanja = ?, zona = ?, redosled = ? WHERE idLink = ?'
            )->execute([$naziv, $putanja, $zona, $redosled, $id]);
            $poruka = 'Sačuvano.';
        }
    }
}

$redovi = $pdo->query('SELECT idLink, Naziv, Putanja, zona, redosled FROM navigacija ORDER BY zona ASC, redosled ASC, idLink ASC')->fetchAll();

$izmeniId = isset($_GET['izmeni']) ? (int) $_GET['izmeni'] : 0;
$zaIzmenu = null;
if ($izmeniId > 0) {
    $st = $pdo->prepare('SELECT idLink, Naziv, Putanja, zona, redosled FROM navigacija WHERE idLink = ? LIMIT 1');
    $st->execute([$izmeniId]);
    $zaIzmenu = $st->fetch() ?: null;
}

$naslov = 'Admin — navigacija';
require 'views/head.php';
require 'views/nav.php';
?>
<div class="page-main"><div class="container py-4 py-md-5 col-lg-10">
    <p class="small mb-2"><a href="admin.php" class="link-secondary">← Admin panel</a></p>
    <h1 class="h3 text-white mb-3">Navigacija</h1>
    <?php if ($greska !== ''): ?><div class="alert alert-danger small"><?= htmlspecialchars($greska, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($poruka !== ''): ?><div class="alert alert-success small"><?= htmlspecialchars($poruka, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <div class="card bg-dark text-white border-secondary mb-4">
        <div class="card-body p-4">
            <h2 class="h6 mb-3"><?= $zaIzmenu ? 'Izmeni stavku' : 'Nova stavka' ?></h2>
            <form method="post" action="admin_navigacija.php<?= $zaIzmenu ? '?izmeni=' . (int) $zaIzmenu['idLink'] : '' ?>">
                <?php if ($zaIzmenu): ?>
                    <input type="hidden" name="idLink" value="<?= (int) $zaIzmenu['idLink'] ?>">
                <?php endif; ?>
                <div class="row g-2 mb-2">
                    <div class="col-md-4">
                        <label class="form-label small" for="Naziv">Naziv</label>
                        <input type="text" class="form-control form-control-sm bg-black text-white border-secondary" name="Naziv" id="Naziv" required maxlength="120"
                            value="<?= htmlspecialchars((string) ($zaIzmenu['Naziv'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small" for="Putanja">Putanja</label>
                        <input type="text" class="form-control form-control-sm bg-black text-white border-secondary" name="Putanja" id="Putanja" required maxlength="255" placeholder="npr. suplementi.php"
                            value="<?= htmlspecialchars((string) ($zaIzmenu['Putanja'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small" for="zona">Zona</label>
                        <select class="form-select form-select-sm bg-black text-white border-secondary" name="zona" id="zona">
                            <?php $z = strtolower(trim((string) ($zaIzmenu['zona'] ?? 'header'))); ?>
                            <option value="header"<?= $z === 'header' ? ' selected' : '' ?>>header — gornji meni</option>
                            <option value="footer"<?= $z === 'footer' ? ' selected' : '' ?>>footer — podnožje</option>
                        </select>
                        <p class="small text-secondary mt-1 mb-0">U gornjoj traci menija vide se samo stavke sa <strong>header</strong>.</p>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small" for="redosled">Redosled</label>
                        <input type="number" class="form-control form-control-sm bg-black text-white border-secondary" name="redosled" id="redosled"
                            value="<?= (int) ($zaIzmenu['redosled'] ?? 0) ?>">
                    </div>
                </div>
                <?php if ($zaIzmenu): ?>
                    <button type="submit" name="sacuvaj" value="1" class="btn btn-accent btn-sm">Sačuvaj</button>
                    <a class="btn btn-outline-light btn-sm" href="admin_navigacija.php">Otkaži</a>
                <?php else: ?>
                    <button type="submit" name="dodaj" value="1" class="btn btn-accent btn-sm">Dodaj</button>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-dark table-sm align-middle border-secondary">
            <thead><tr><th>ID</th><th>Naziv</th><th>Putanja</th><th>Zona</th><th>Red.</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($redovi as $r): ?>
                    <tr>
                        <td><?= (int) $r['idLink'] ?></td>
                        <td><?= htmlspecialchars((string) $r['Naziv'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><code class="text-secondary"><?= htmlspecialchars((string) $r['Putanja'], ENT_QUOTES, 'UTF-8') ?></code></td>
                        <td><?= htmlspecialchars((string) $r['zona'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int) $r['redosled'] ?></td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-outline-light btn-sm py-0" href="admin_navigacija.php?izmeni=<?= (int) $r['idLink'] ?>">Izmeni</a>
                            <form method="post" action="admin_navigacija.php" class="d-inline" onsubmit="return confirm('Obrisati?');">
                                <input type="hidden" name="idLink" value="<?= (int) $r['idLink'] ?>">
                                <button type="submit" name="obrisi" value="1" class="btn btn-outline-danger btn-sm py-0">Obriši</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($redovi === []): ?><p class="text-secondary small">Nema stavki.</p><?php endif; ?>
</div></div>
<?php require 'views/footer.php';
