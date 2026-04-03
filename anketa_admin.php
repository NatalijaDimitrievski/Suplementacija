<?php

session_start();

require_once 'config/connection.php';

auth_require_admin();

global $pdo;

$poruka = '';
$greska = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['unesi'])) {
    $pitanje = trim((string) ($_POST['pitanje'] ?? ''));
    $odgovori_raw = trim((string) ($_POST['odgovori'] ?? ''));
    $niz = array_values(array_filter(array_map('trim', explode(';', $odgovori_raw)), static function ($x) {
        return $x !== '';
    }));
    if ($pitanje === '' || mb_strlen($pitanje) > 255) {
        $greska = 'Unesi pitanje (do 255 znakova).';
    } elseif (count($niz) < 2) {
        $greska = 'Unesi bar 2 odgovora, odvojena tačka-zarezom (;).';
    } else {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO anketa (pitanje, aktivan) VALUES (?, 0)')->execute([$pitanje]);
            $idAnk = (int) $pdo->lastInsertId();
            $insO = $pdo->prepare('INSERT INTO odgovor (anketaId, tekst) VALUES (?, ?)');
            foreach ($niz as $odg) {
                if ($odg !== '' && mb_strlen($odg) <= 255) {
                    $insO->execute([$idAnk, $odg]);
                }
            }
            $pdo->commit();
            $poruka = 'Anketa je upisana (neaktivna). Aktiviraj je ispod.';
        } catch (Throwable $e) {
            $pdo->rollBack();
            $greska = 'Greška pri upisu.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aktiviraj'])) {
    $izbor = $_POST['aktivnost_ankete'] ?? '';
    if ($izbor === '' || $izbor === '0') {
        $greska = 'Izaberi anketu.';
    } else {
        $idA = (int) $izbor;
        $st = $pdo->prepare('SELECT idAnketa FROM anketa WHERE idAnketa = ? LIMIT 1');
        $st->execute([$idA]);
        if (! $st->fetch()) {
            $greska = 'Anketa ne postoji.';
        } else {
            $pdo->exec('UPDATE anketa SET aktivan = 0');
            $pdo->prepare('UPDATE anketa SET aktivan = 1 WHERE idAnketa = ?')->execute([$idA]);
            $poruka = 'Anketa je aktivirana. Ostale su neaktivne.';
        }
    }
}

$lista = $pdo->query('SELECT idAnketa, pitanje, aktivan FROM anketa ORDER BY idAnketa DESC')->fetchAll();

$statistika = [];
foreach ($lista as $a) {
    $idA = (int) $a['idAnketa'];
    $sql = 'SELECT o.tekst, COUNT(r.idRezultat) AS broj
            FROM odgovor o
            LEFT JOIN rezultat r ON r.odgovorId = o.idOdgovor
            WHERE o.anketaId = ?
            GROUP BY o.idOdgovor, o.tekst
            ORDER BY o.idOdgovor ASC';
    $st = $pdo->prepare($sql);
    $st->execute([$idA]);
    $statistika[$idA] = [
        'pitanje' => $a['pitanje'],
        'aktivan' => (int) $a['aktivan'],
        'redovi' => $st->fetchAll(),
    ];
}

$naslov = 'Anketa — admin';
require 'views/head.php';
require 'views/nav.php';
?>
<div class="page-main"><div class="container py-4 py-md-5 col-lg-7">
    <h1 class="h3 text-white mb-4">Upravljanje anketama</h1>
    <?php if ($greska !== ''): ?><div class="alert alert-danger small"><?= htmlspecialchars($greska, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($poruka  !== ''): ?><div class="alert alert-success small"><?= htmlspecialchars($poruka, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <div class="card bg-dark text-white border-secondary mb-4">
        <div class="card-body p-4">
            <h2 class="h6 mb-3">Nova anketa</h2>
            <form method="post" action="anketa_admin.php">
                <div class="mb-3">
                    <label class="form-label small" for="pitanje">Pitanje</label>
                    <input type="text" class="form-control form-control-sm bg-black text-white border-secondary" name="pitanje" id="pitanje" maxlength="255" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small" for="odgovori">Odgovori (odvojeni sa <code>;</code>)</label>
                    <textarea class="form-control form-control-sm bg-black text-white border-secondary" name="odgovori" id="odgovori" rows="4" placeholder="Opcija A; Opcija B; Opcija C" required></textarea>
                </div>
                <button type="submit" name="unesi" value="1" class="btn btn-accent btn-sm">Unesi</button>
            </form>
        </div>
    </div>

    <div class="card bg-dark text-white border-secondary mb-4">
        <div class="card-body p-4">
            <h2 class="h6 mb-3">Aktivna anketa</h2>
            <p class="small text-secondary">Samo jedna anketa može biti aktivna.</p>
            <form method="post" action="anketa_admin.php">
                <div class="mb-3">
                    <select class="form-select form-select-sm bg-black text-white border-secondary" name="aktivnost_ankete" required>
                        <option value="">Izaberi</option>
                        <?php foreach ($lista as $a): ?>
                            <option value="<?= (int) $a['idAnketa'] ?>">
                                <?= htmlspecialchars($a['pitanje'], ENT_QUOTES, 'UTF-8') ?>
                                <?= (int) $a['aktivan'] ? ' (trenutno aktivna)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" name="aktiviraj" value="1" class="btn btn-accent btn-sm">Aktiviraj</button>
            </form>
        </div>
    </div>

    <div class="card bg-dark text-white border-secondary mb-4">
        <div class="card-body p-4">
            <h2 class="h6 mb-3">Statistika glasova</h2>
            <p class="small text-secondary mb-3">Pregled za sve ankete</p>
            <?php foreach ($statistika as $idA => $blok): ?>
                <div class="border border-secondary rounded p-3 mb-3">
                    <h3 class="h6"><?= htmlspecialchars($blok['pitanje'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="small text-secondary mb-2">Anketa #<?= (int) $idA ?> — <?= $blok['aktivan'] ? 'aktivna' : 'neaktivna' ?></p>
                    <table class="table table-sm table-dark mb-0">
                        <thead><tr><th>Odgovor</th><th class="text-end">Glasova</th></tr></thead>
                        <tbody>
                            <?php foreach ($blok['redovi'] as $r): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) $r['tekst'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-end"><?= (int) $r['broj'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
            <?php if ($statistika === []): ?><p class="text-secondary small mb-0">Nema anketa.</p><?php endif; ?>
        </div>
    </div>

    <p class="small mb-1"><a href="admin.php" class="link-secondary">← Admin panel</a></p>
    <p class="small mb-0"><a href="suplementi.php#anketa" class="link-secondary">Anketa (na strani Suplementi)</a></p>
</div></div>
<?php require 'views/footer.php';
