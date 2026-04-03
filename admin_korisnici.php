<?php

session_start();

require_once 'config/connection.php';

auth_require_admin();

global $pdo;

$meId = (int) (($_SESSION['korisnik'] ?? [])['id'] ?? 0);

$greska = '';
$poruka = '';
if (! empty($_SESSION['admin_korisnici_poruka'])) {
    $poruka = (string) $_SESSION['admin_korisnici_poruka'];
    unset($_SESSION['admin_korisnici_poruka']);
}

$uloge = [];
try {
    $uloge = $pdo->query('SELECT idUloga, naziv FROM uloga ORDER BY idUloga ASC')->fetchAll();
} catch (PDOException $e) {
    $uloge = [];
}

$ulogaIds = [];
foreach ($uloge as $u) {
    $ulogaIds[(int) $u['idUloga']] = true;
}

function admin_broj_aktivnih_admina(PDO $pdo): int
{
    $sql = "SELECT COUNT(*) FROM korisnik k
            INNER JOIN uloga u ON u.idUloga = k.ulogaId
            WHERE LOWER(TRIM(u.naziv)) = 'admin' AND k.aktivan = 1";

    return (int) $pdo->query($sql)->fetchColumn();
}

function admin_korisnik_je_admin(PDO $pdo, int $idKorisnik): bool
{
    $st = $pdo->prepare(
        "SELECT 1 FROM korisnik k
         INNER JOIN uloga u ON u.idUloga = k.ulogaId
         WHERE k.idKorisnik = ? AND LOWER(TRIM(u.naziv)) = 'admin' LIMIT 1"
    );
    $st->execute([$idKorisnik]);

    return (bool) $st->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['obrisi'])) {
    $id = (int) ($_POST['id_korisnik'] ?? 0);
    if ($id <= 0) {
        $greska = 'Neispravan korisnik.';
    } elseif ($id === $meId) {
        $greska = 'Ne možeš obrisati sopstveni nalog dok si ulogovan/a.';
    } elseif (admin_korisnik_je_admin($pdo, $id) && admin_broj_aktivnih_admina($pdo) <= 1) {
        $greska = 'Ne možeš obrisati jedinog aktivnog administratora.';
    } else {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM rezultat WHERE korisnikId = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM korisnik WHERE idKorisnik = ?')->execute([$id]);
            $pdo->commit();
            $_SESSION['admin_korisnici_poruka'] = 'Korisnik je obrisan.';
            header('Location: admin_korisnici.php');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $greska = 'Brisanje nije uspelo.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sacuvaj'])) {
    $id = (int) ($_POST['id_korisnik'] ?? 0);
    $ime = trim((string) ($_POST['ime'] ?? ''));
    $prezime = trim((string) ($_POST['prezime'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $ulogaId = (int) ($_POST['ulogaId'] ?? 0);
    $aktivan = ! empty($_POST['aktivan']) ? 1 : 0;
    $novaLoz = (string) ($_POST['nova_lozinka'] ?? '');

    if ($id <= 0) {
        $greska = 'Neispravan korisnik.';
    } elseif ($ime === '' || mb_strlen($ime) > 80) {
        $greska = 'Ime: obavezno, do 80 znakova.';
    } elseif ($prezime === '' || mb_strlen($prezime) > 80) {
        $greska = 'Prezime: obavezno, do 80 znakova.';
    } elseif ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $greska = 'Unesi ispravnu e-adresu.';
    } elseif (! isset($ulogaIds[$ulogaId])) {
        $greska = 'Izaberi ispravnu ulogu.';
    } else {
        $st = $pdo->prepare('SELECT idKorisnik FROM korisnik WHERE email = ? AND idKorisnik != ? LIMIT 1');
        $st->execute([$email, $id]);
        if ($st->fetch()) {
            $greska = 'E-mail je već dodeljen drugom nalogu.';
        } elseif ($novaLoz !== '' && (strlen($novaLoz) < 6 || strlen($novaLoz) > 72)) {
            $greska = 'Nova lozinka: 6–72 znaka (ili ostavi prazno).';
        }
    }

    if ($greska === '') {
        $jeBioAdmin = admin_korisnik_je_admin($pdo, $id);
        $stU = $pdo->prepare('SELECT naziv FROM uloga WHERE idUloga = ? LIMIT 1');
        $stU->execute([$ulogaId]);
        $nazivNove = strtolower(trim((string) ($stU->fetchColumn() ?: '')));
        $biceAdmin = ($nazivNove === 'admin');

        if ($jeBioAdmin && (! $biceAdmin || $aktivan !== 1)) {
            $stOst = $pdo->prepare(
                "SELECT COUNT(*) FROM korisnik k
                 INNER JOIN uloga u ON u.idUloga = k.ulogaId
                 WHERE LOWER(TRIM(u.naziv)) = 'admin' AND k.aktivan = 1 AND k.idKorisnik != ?"
            );
            $stOst->execute([$id]);
            if ((int) $stOst->fetchColumn() < 1) {
                $greska = 'Mora ostati bar jedan aktivan administrator.';
            }
        }
    }

    if ($greska === '') {
        try {
            $pdo->beginTransaction();
            if ($novaLoz !== '') {
                $hash = password_hash($novaLoz, PASSWORD_DEFAULT);
                $pdo->prepare(
                    'UPDATE korisnik SET ime = ?, prezime = ?, email = ?, ulogaId = ?, aktivan = ?, password = ? WHERE idKorisnik = ?'
                )->execute([$ime, $prezime, $email, $ulogaId, $aktivan, $hash, $id]);
            } else {
                $pdo->prepare(
                    'UPDATE korisnik SET ime = ?, prezime = ?, email = ?, ulogaId = ?, aktivan = ? WHERE idKorisnik = ?'
                )->execute([$ime, $prezime, $email, $ulogaId, $aktivan, $id]);
            }
            if (admin_broj_aktivnih_admina($pdo) < 1) {
                $pdo->rollBack();
                $greska = 'Nakon izmene ne bi ostao nijedan aktivan administrator — poništeno.';
            } else {
                $pdo->commit();
                $_SESSION['admin_korisnici_poruka'] = 'Podaci korisnika su sačuvani.';
                header('Location: admin_korisnici.php');
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $greska = 'Čuvanje nije uspelo.';
        }
    }
}

$redovi = [];
try {
    $redovi = $pdo->query(
        'SELECT k.idKorisnik AS id, k.ime, k.prezime, k.email, k.aktivan, k.ulogaId, u.naziv AS uloga_naziv
         FROM korisnik k
         INNER JOIN uloga u ON u.idUloga = k.ulogaId
         ORDER BY k.idKorisnik ASC'
    )->fetchAll();
} catch (PDOException $e) {
    $redovi = [];
}

$izmeniId = isset($_GET['izmeni']) ? (int) $_GET['izmeni'] : 0;
$zaIzmenu = null;
if ($izmeniId > 0) {
    $st = $pdo->prepare(
        'SELECT k.idKorisnik AS id, k.ime, k.prezime, k.email, k.aktivan, k.ulogaId
         FROM korisnik k WHERE k.idKorisnik = ? LIMIT 1'
    );
    $st->execute([$izmeniId]);
    $zaIzmenu = $st->fetch() ?: null;
}

$naslov = 'Admin — korisnici';
require 'views/head.php';
require 'views/nav.php';
?>
<div class="page-main"><div class="container py-4 py-md-5 col-lg-11">
    <p class="small mb-2"><a href="admin.php" class="link-secondary">← Admin panel</a></p>
    <h1 class="h3 text-white mb-3">Korisnici</h1>
    <?php if ($greska !== ''): ?><div class="alert alert-danger small"><?= htmlspecialchars($greska, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($poruka !== ''): ?><div class="alert alert-success small"><?= htmlspecialchars($poruka, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <?php if ($zaIzmenu): ?>
        <div class="card bg-dark text-white border-secondary mb-4">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">Izmena: <?= htmlspecialchars((string) $zaIzmenu['ime'] . ' ' . (string) $zaIzmenu['prezime'], ENT_QUOTES, 'UTF-8') ?></h2>
                <form method="post" action="admin_korisnici.php?izmeni=<?= (int) $zaIzmenu['id'] ?>" class="row g-3">
                    <input type="hidden" name="id_korisnik" value="<?= (int) $zaIzmenu['id'] ?>">
                    <div class="col-md-4">
                        <label class="form-label small" for="ime">Ime</label>
                        <input type="text" class="form-control form-control-sm bg-black text-white border-secondary" name="ime" id="ime" required maxlength="80"
                            value="<?= htmlspecialchars((string) $zaIzmenu['ime'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small" for="prezime">Prezime</label>
                        <input type="text" class="form-control form-control-sm bg-black text-white border-secondary" name="prezime" id="prezime" required maxlength="80"
                            value="<?= htmlspecialchars((string) $zaIzmenu['prezime'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small" for="email">E-pošta</label>
                        <input type="email" class="form-control form-control-sm bg-black text-white border-secondary" name="email" id="email" required maxlength="190"
                            value="<?= htmlspecialchars((string) $zaIzmenu['email'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small" for="ulogaId">Uloga</label>
                        <select class="form-select form-select-sm bg-black text-white border-secondary" name="ulogaId" id="ulogaId">
                            <?php foreach ($uloge as $u): ?>
                                <option value="<?= (int) $u['idUloga'] ?>"<?= (int) $zaIzmenu['ulogaId'] === (int) $u['idUloga'] ? ' selected' : '' ?>><?= htmlspecialchars((string) $u['naziv'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="aktivan" value="1" id="aktivan"<?= (int) $zaIzmenu['aktivan'] === 1 ? ' checked' : '' ?>>
                            <label class="form-check-label small" for="aktivan">Nalog aktivan</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small" for="nova_lozinka">Nova lozinka <span class="text-secondary">(opciono)</span></label>
                        <input type="password" class="form-control form-control-sm bg-black text-white border-secondary" name="nova_lozinka" id="nova_lozinka" autocomplete="new-password" minlength="6" maxlength="72" placeholder="prazno = ne menja se">
                    </div>
                    <div class="col-12">
                        <button type="submit" name="sacuvaj" value="1" class="btn btn-accent btn-sm">Sačuvaj</button>
                        <a class="btn btn-outline-secondary btn-sm" href="admin_korisnici.php">Otkaži</a>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($redovi === []): ?>
        <p class="text-secondary small">Nema prikazanih korisnika.</p>
    <?php else: ?>
        <?php $ukupnoAktivnihAdmina = admin_broj_aktivnih_admina($pdo); ?>
        <div class="table-responsive border border-secondary rounded">
            <table class="table table-dark table-sm table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Ime</th>
                        <th scope="col">Prezime</th>
                        <th scope="col">E-pošta</th>
                        <th scope="col">Uloga</th>
                        <th scope="col">Nalog</th>
                        <th scope="col" class="text-end">Akcije</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($redovi as $r): ?>
                        <?php
                        $rid = (int) ($r['id'] ?? 0);
                            $mojRed = ($rid === $meId);
                            $nazivU = strtolower(trim((string) ($r['uloga_naziv'] ?? '')));
                            $jediniAdmin = ($nazivU === 'admin') && $ukupnoAktivnihAdmina <= 1;
                            $mozeObrisati = ! $mojRed && ! $jediniAdmin;
                        ?>
                        <tr>
                            <td><?= $rid ?></td>
                            <td><?= htmlspecialchars((string) ($r['ime'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($r['prezime'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-break"><a class="link-secondary" href="mailto:<?= htmlspecialchars((string) ($r['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) ($r['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></a></td>
                            <td><?= htmlspecialchars((string) ($r['uloga_naziv'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ((int) ($r['aktivan'] ?? 0) === 1): ?>
                                    <span class="badge text-bg-success">Aktivan</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Neaktivan</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-outline-light btn-sm py-0" href="admin_korisnici.php?izmeni=<?= $rid ?>">Izmeni</a>
                                <?php if ($mozeObrisati): ?>
                                    <form method="post" action="admin_korisnici.php" class="d-inline" onsubmit="return confirm('Obrisati ovog korisnika?');">
                                        <input type="hidden" name="id_korisnik" value="<?= $rid ?>">
                                        <button type="submit" name="obrisi" value="1" class="btn btn-outline-danger btn-sm py-0">Obriši</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="small text-secondary mt-2 mb-0">Ukupno: <?= count($redovi) ?></p>
    <?php endif; ?>
</div></div>
<?php require 'views/footer.php';
