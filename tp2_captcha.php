<?php
declare(strict_types=1);
session_start();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function newChallenge(): void
{
    $_SESSION['captcha_a'] = random_int(2, 20);
    $_SESSION['captcha_b'] = random_int(2, 20);
    $_SESSION['captcha_result'] = $_SESSION['captcha_a'] + $_SESSION['captcha_b'];
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
if (!isset($_SESSION['captcha_result'])) {
    newChallenge();
}

$error = '';
$success = '';
$nom = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Jeton de sécurité invalide. Recharge la page et réessaie.');
    }

    if (($_POST['action'] ?? '') === 'refresh') {
        newChallenge();
    } else {
        $nom = trim((string)($_POST['nom'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $answer = filter_var($_POST['reponse'] ?? null, FILTER_VALIDATE_INT);
        if ($answer === false || $answer !== (int)$_SESSION['captcha_result']) {
            $error = 'Réponse incorrecte. Un nouveau calcul a été généré.';
            newChallenge();
        } elseif ($nom === '' || mb_strlen($nom) > 100) {
            $error = 'Saisis un nom de 1 à 100 caractères.';
            newChallenge();
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Saisis une adresse e-mail valide.';
            newChallenge();
        } else {
            $success = 'Vérification réussie. Bonjour ' . $nom . ', ton formulaire a été accepté.';
            newChallenge();
            $nom = '';
            $email = '';
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TP02 — Vérification CAPTCHA</title>
    <style>
        body{font-family:Arial,sans-serif;max-width:620px;margin:50px auto;padding:0 18px;color:#172033;background:#f4f6fb}
        main{background:#fff;padding:28px;border-radius:12px;box-shadow:0 8px 28px #17203312}h1{color:#2148a0}
        form{display:grid;gap:14px}label{display:grid;gap:6px}input{padding:11px;border:1px solid #cbd2df;border-radius:6px}
        button{border:0;border-radius:6px;padding:11px 14px;background:#2148a0;color:#fff;cursor:pointer}
        .secondary{background:#65718a}.error{color:#b42318}.success{color:#176b37;background:#e8f5e9;padding:12px}
        .challenge{padding:12px;background:#eef2ff;border-radius:6px;font-size:1.2rem}
    </style>
</head>
<body>
<main>
    <h1>Formulaire anti-robot</h1>
    <?php if ($error !== ''): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($success !== ''): ?><p class="success"><?= e($success) ?></p><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <label>Nom<input name="nom" maxlength="100" required value="<?= e($nom) ?>"></label>
        <label>E-mail<input type="email" name="email" required value="<?= e($email) ?>"></label>
        <div class="challenge">Combien font <?= (int)$_SESSION['captcha_a'] ?> + <?= (int)$_SESSION['captcha_b'] ?> ?</div>
        <label>Ta réponse<input name="reponse" type="number" required inputmode="numeric"></label>
        <button type="submit" name="action" value="submit">Envoyer</button>
        <button class="secondary" type="submit" name="action" value="refresh" formnovalidate>Nouveau calcul</button>
    </form>
</main>
</body>
</html>
