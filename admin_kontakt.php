<?php

session_start();

require_once 'config/connection.php';

auth_require_admin();

global $pdo;

$pk = 'id';
foreach ($pdo->query('SHOW COLUMNS FROM kontakt')->fetchAll() as $c) {
    if (($c['Key'] ?? '') === 'PRI') {
        $pk = (string) $c['Field'];
        break;
    }
}

$poruka = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['obrisi'])) {
    $id = (int) ($_POST['id_red'] ?? 0);
    if ($id > 0) {
        $pdo->prepare("DELETE FROM kontakt WHERE `{$pk}` = ?")->execute([$id]);
        $poruka = 'Poruka obrisana.';
    }
}

$redovi = $pdo->query('SELECT * FROM kontakt ORDER BY datum DESC LIMIT 500')->fetchAll();

$naslov = 'Admin — kontakt';
require 'views/head.php';
require 'views/nav.php';
?>
<div class="page-main"><div class="container py-4 py-md-5 col-lg-10">
    <p class="small mb-2"><a href="admin.php" class="link-secondary">← Admin panel</a></p>
    <h1 class="h3 text-white mb-3">Kontakt poruke</h1>
    <?php if ($poruka !== ''): ?><div class="alert alert-success small"><?= htmlspecialchars($poruka, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <?php if ($redovi === []): ?>
        <p class="text-secondary small">Nema poruka.</p>
    <?php else: ?>
        <?php foreach ($redovi as $r): ?>
            <?php $rid = (int) ($r[$pk] ?? 0); ?>
            <div class="card bg-dark text-white border-secondary mb-3">
                <div class="card-body p-3">
                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                        <strong><?= htmlspecialchars(trim((string) ($r['ime'] ?? '') . ' ' . (string) ($r['prezime'] ?? '')), ENT_QUOTES, 'UTF-8') ?></strong>
                        <span class="small text-secondary"><?= htmlspecialchars((string) ($r['datum'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <p class="small mb-1"><a class="link-secondary" href="mailto:<?= htmlspecialchars((string) ($r['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) ($r['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></a></p>
                    <p class="small mb-2 text-break"><?= nl2br(htmlspecialchars((string) ($r['poruka'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></p>
                    <?php if ($rid > 0): ?>
                        <form method="post" action="admin_kontakt.php" class="d-inline" onsubmit="return confirm('Obrisati poruku?');">
                            <input type="hidden" name="id_red" value="<?= $rid ?>">
                            <button type="submit" name="obrisi" value="1" class="btn btn-outline-danger btn-sm">Obriši</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div></div>
<?php

require 'views/footer.php';
