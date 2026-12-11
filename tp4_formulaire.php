<?php
declare(strict_types=1);
session_start();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$values = ['nom' => '', 'email' => ''];
$errors = [];
$validated = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Jeton de sécurité invalide. Recharge la page et réessaie.');
    }

    $values['nom'] = trim((string)($_POST['nom'] ?? ''));
    $values['email'] = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['mot_de_passe'] ?? '');
    $confirmation = (string)($_POST['confirmation'] ?? '');

    if ($values['nom'] === '' || mb_strlen($values['nom']) > 100) {
        $errors['nom'] = 'Le nom est obligatoire et ne doit pas dépasser 100 caractères.';
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($values['email']) > 254) {
        $errors['email'] = 'Saisis une adresse e-mail valide.';
    }
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/', $password)) {
        $errors['mot_de_passe'] = 'Utilise au moins 8 caractères, une minuscule, une majuscule, un chiffre et un caractère spécial.';
    }
    if ($confirmation !== $password) {
        $errors['confirmation'] = 'Les deux mots de passe ne correspondent pas.';
    }

    if (!$errors) {
        $validated = true;
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TP04 — Formulaire d’inscription</title>
    <style>
        body{font-family:Arial,sans-serif;max-width:680px;margin:40px auto;padding:0 18px;color:#172033;background:#f4f6fb}
        main{background:#fff;padding:28px;border-radius:12px;box-shadow:0 8px 28px #17203312}h1{color:#2148a0}
        form{display:grid;gap:14px}label{display:grid;gap:6px}input{padding:11px;border:1px solid #cbd2df;border-radius:6px}
        button,.button{border:0;border-radius:6px;padding:11px 14px;background:#2148a0;color:#fff;cursor:pointer;text-decoration:none}
        .error{display:block;color:#b42318;font-size:.92rem}.success{padding:14px;background:#e8f5e9;border-radius:6px}
        .field-error{border-color:#b42318}
    </style>
</head>
<body>
<main>
    <h1>Inscription</h1>
    <?php if ($validated): ?>
        <section class="success">
            <h2>Inscription validée</h2>
            <p>Nom : <?= e($values['nom']) ?></p>
            <p>E-mail : <?= e($values['email']) ?></p>
        </section>
        <p><a class="button" href="<?= e(strtok($_SERVER['REQUEST_URI'], '?')) ?>">Retour au formulaire</a></p>
    <?php else: ?>
        <p>Le mot de passe doit comporter 8 caractères ou plus, avec une minuscule, une majuscule, un chiffre et un caractère spécial.</p>
        <form method="post" novalidate>
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
            <label for="nom">Nom complet</label>
            <input id="nom" name="nom" maxlength="100" required value="<?= e($values['nom']) ?>" class="<?= isset($errors['nom']) ? 'field-error' : '' ?>">
            <?php if (isset($errors['nom'])): ?><span class="error"><?= e($errors['nom']) ?></span><?php endif; ?>
            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" maxlength="254" required value="<?= e($values['email']) ?>" class="<?= isset($errors['email']) ? 'field-error' : '' ?>">
            <?php if (isset($errors['email'])): ?><span class="error"><?= e($errors['email']) ?></span><?php endif; ?>
            <label for="mot_de_passe">Mot de passe</label>
            <input id="mot_de_passe" name="mot_de_passe" type="password" required class="<?= isset($errors['mot_de_passe']) ? 'field-error' : '' ?>">
            <?php if (isset($errors['mot_de_passe'])): ?><span class="error"><?= e($errors['mot_de_passe']) ?></span><?php endif; ?>
            <label for="confirmation">Confirmer le mot de passe</label>
            <input id="confirmation" name="confirmation" type="password" required class="<?= isset($errors['confirmation']) ? 'field-error' : '' ?>">
            <?php if (isset($errors['confirmation'])): ?><span class="error"><?= e($errors['confirmation']) ?></span><?php endif; ?>
            <button type="submit">Valider l’inscription</button>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
