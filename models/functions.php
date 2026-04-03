<?php

$SAJT = [
    'admin_email' => 'adminprojects117@gmail.com',
    'mail_from_address' => 'adminprojects117@gmail.com',
    'mail_from_name' => 'Suplementacija',
    'site_base_url' => 'http://localhost/SuplementacijaProjekat',
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'smtp_user' => 'adminprojects117@gmail.com',
];

$baseFromEnv = getenv('SITE_BASE_URL');
if ($baseFromEnv !== false && $baseFromEnv !== '') {
    $SAJT['site_base_url'] = rtrim($baseFromEnv, '/');
}

$mailSecretFile = 'config/mail_secret.php';
if (! is_file($mailSecretFile)) {
    $mailSecretFile = '../config/mail_secret.php';
}
if (is_file($mailSecretFile)) {
    $s = require $mailSecretFile;
    if (is_string($s) && $s !== '') {
        $SAJT['smtp_pass'] = $s;
    }
}
$smtpPassEnv = getenv('SMTP_PASS');
if ($smtpPassEnv !== false && $smtpPassEnv !== '') {
    $SAJT['smtp_pass'] = $smtpPassEnv;
}


function posalji_mejl($za, $naslov, $telo, $reply_to = null, $html = false)
{
    global $SAJT;
    $fromAddr = $SAJT['mail_from_address'] ?? 'noreply@localhost';
    $fromName = $SAJT['mail_from_name'] ?? 'Sajt';
    $smtpPass = trim((string) ($SAJT['smtp_pass'] ?? ''));

    if ($smtpPass !== '') {
        $base = 'lib/PHPMailer';
        if (! is_file($base . '/PHPMailer.php')) {
            $base = '../lib/PHPMailer';
        }
        if (is_file($base . '/PHPMailer.php')) {
            require_once $base . '/Exception.php';
            require_once $base . '/PHPMailer.php';
            require_once $base . '/SMTP.php';
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = (string) ($SAJT['smtp_host'] ?? 'smtp.gmail.com');
                $mail->SMTPAuth = true;
                $mail->Username = (string) ($SAJT['smtp_user'] ?? $fromAddr);
                $mail->Password = $smtpPass;
                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = (int) ($SAJT['smtp_port'] ?? 587);
                $mail->CharSet = PHPMailer\PHPMailer\PHPMailer::CHARSET_UTF8;
                $mail->setFrom($fromAddr, $fromName);
                $mail->addAddress($za);
                if ($reply_to !== null && filter_var($reply_to, FILTER_VALIDATE_EMAIL)) {
                    $mail->addReplyTo($reply_to);
                }
                $mail->isHTML((bool) $html);
                $mail->Subject = $naslov;
                $mail->Body = $telo;
                if (! $html) {
                    $mail->AltBody = $telo;
                }
                $mail->send();

                return true;
            } catch (Throwable $e) {
                return false;
            }
        }
    }

    $fromNameEnc = mb_encode_mimeheader($fromName, 'UTF-8', 'B', "\r\n");
    $ct = $html ? 'text/html' : 'text/plain';
    $zaglavlja = [
        'MIME-Version: 1.0',
        'Content-type: ' . $ct . '; charset=UTF-8',
        'From: ' . $fromNameEnc . ' <' . $fromAddr . '>',
    ];
    if ($reply_to !== null && filter_var($reply_to, FILTER_VALIDATE_EMAIL)) {
        $zaglavlja[] = 'Reply-To: ' . $reply_to;
    }

    return @mail($za, mb_encode_mimeheader($naslov, 'UTF-8', 'B', "\r\n"), $telo, implode("\r\n", $zaglavlja));
}

function sajt_osnovni_url_sajta()
{
    global $SAJT;
    $u = trim((string) ($SAJT['site_base_url'] ?? ''));
    if ($u !== '') {
        return rtrim($u, '/');
    }
    $https = ! empty($_SERVER['HTTPS']) && (string) $_SERVER['HTTPS'] !== 'off';
    $scheme = $https ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = str_replace('\\', '/', dirname($script));
    if ($dir !== '/' && str_ends_with($dir, '/models')) {
        $dir = dirname($dir);
    }
    if ($dir === '/' || $dir === '.') {
        return $scheme . '://' . $host;
    }

    return $scheme . '://' . $host . rtrim($dir, '/');
}

function email_posalji_aktivacioni_link($email_korisnika, $ime_za_pozdrav, $token)
{
    $link = sajt_osnovni_url_sajta() . '/aktivacija.php?token=' . rawurlencode($token);
    $ime = htmlspecialchars($ime_za_pozdrav, ENT_QUOTES, 'UTF-8');
    $linkE = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
    $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="font-family:sans-serif;">'
        . '<p>Zdravo ' . $ime . ',</p>'
        . '<p>Klikni na link da aktiviraš nalog na sajtu Suplementacija:</p>'
        . '<p><a href="' . $linkE . '">' . $linkE . '</a></p>'
        . '<p>Ako nisi ti kreirao nalog, ignoriši ovaj mejl.</p>'
        . '</body></html>';

    return posalji_mejl($email_korisnika, 'Aktivacija naloga — Suplementacija', $html, $email_korisnika, true);
}

function navigacija_ispisi($pdo, $zona)
{
    $z = strtolower(trim((string) $zona));
    if ($z !== 'header' && $z !== 'footer') {
        return;
    }
    $st = $pdo->prepare(
        'SELECT Naziv, Putanja FROM navigacija WHERE LOWER(TRIM(zona)) = ? ORDER BY redosled ASC, idLink ASC'
    );
    $st->execute([$z]);
    $klasa = $z === 'footer' ? 'nav-link px-2 py-1 site-footer-link' : 'nav-link';
    while ($r = $st->fetch()) {
        $href = htmlspecialchars((string) $r['Putanja'], ENT_QUOTES, 'UTF-8');
        $label = htmlspecialchars((string) $r['Naziv'], ENT_QUOTES, 'UTF-8');
        echo '<li class="nav-item"><a class="' . $klasa . '" href="' . $href . '">' . $label . '</a></li>';
    }
}

function kategorija_lista($pdo)
{
    $sql = "SELECT idKategorija AS id, naziv FROM kategorija ORDER BY
        CASE naziv
            WHEN 'Proteini' THEN 1 WHEN 'Vitamini' THEN 2 WHEN 'Pre-workout' THEN 3
            WHEN 'Post-workout' THEN 4 WHEN 'Suplementacija za trčanje' THEN 5 ELSE 99 END, naziv";

    return $pdo->query($sql)->fetchAll();
}

function auth_set_user($row)
{
    $_SESSION['korisnik'] = [
        'id' => (int) $row['id'],
        'ime' => (string) $row['ime'],
        'email' => (string) $row['email'],
        'uloga' => (int) $row['uloga'],
    ];
}

function auth_require_admin()
{
    $user = $_SESSION['korisnik'] ?? null;
    if ($user && (int) ($user['uloga'] ?? 0) === 2) {
        return;
    }
    if (empty($_SESSION['korisnik'])) {
        $currentPhpFile = basename($_SERVER['SCRIPT_NAME'] ?? 'admin.php');
        header('Location: login.php?redirect=' . rawurlencode($currentPhpFile));
    } else {
        header('Location: index.php');
    }
    exit;
}

function users_find_by_email($email)
{
    global $pdo;
    $st = $pdo->prepare(
        'SELECT k.idKorisnik AS id, k.ime, k.prezime, k.email, k.password AS lozinka, k.aktivan AS status, u.naziv AS uloga_naziv
         FROM korisnik k INNER JOIN uloga u ON u.idUloga = k.ulogaId WHERE k.email = ? LIMIT 1'
    );
    $st->execute([$email]);
    $r = $st->fetch();
    if (! $r) {
        return null;
    }
    $ime = trim((string) ($r['ime'] ?? ''));
    $prez = trim((string) ($r['prezime'] ?? ''));
    if ($prez !== '') {
        $ime = trim($ime . ' ' . $prez);
    }
    $je_admin = isset($r['uloga_naziv']) && strtolower((string) $r['uloga_naziv']) === 'admin';

    return [
        'id' => (int) $r['id'],
        'ime' => $ime,
        'email' => (string) $r['email'],
        'lozinka' => (string) $r['lozinka'],
        'uloga' => $je_admin ? 2 : 1,
        'status' => (int) $r['status'],
    ];
}

function users_register($ime, $prezime, $email, $lozinka)
{
    global $pdo;

    $stU = $pdo->prepare('SELECT idUloga FROM uloga WHERE naziv = ? LIMIT 1');
    $stU->execute(['korisnik']);
    $ulogaId = (int) $stU->fetchColumn();
    if ($ulogaId <= 0) {
        return ['ok' => false, 'msg' => 'Registracija trenutno nije moguća.'];
    }

    $hash = password_hash($lozinka, PASSWORD_DEFAULT);
    $imePolje = trim((string) $ime);
    $prezimePolje = trim((string) $prezime);

    $aktivacioni_token = bin2hex(random_bytes(32));

    try {
        $pdo->prepare(
            'INSERT INTO korisnik (ime, prezime, email, password, ulogaId, aktivan, aktivacioni_token) VALUES (?,?,?,?,?,0,?)'
        )->execute([$imePolje, $prezimePolje, $email, $hash, $ulogaId, $aktivacioni_token]);

        return ['ok' => true, 'msg' => '', 'aktivacioni_token' => $aktivacioni_token];
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        if (str_contains($msg, 'aktivacioni_token') || str_contains($msg, 'Unknown column')) {
            $podaci = [$imePolje, $prezimePolje, $email, $hash, $ulogaId];
            $pdo->prepare(
                'INSERT INTO korisnik (ime, prezime, email, password, ulogaId, aktivan) VALUES (?,?,?,?,?,1)'
            )->execute($podaci);

            return ['ok' => true, 'msg' => '', 'aktivacioni_token' => null];
        }
        throw $e;
    }
}
