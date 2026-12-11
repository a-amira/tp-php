<?php
declare(strict_types=1);
session_start();

$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPassword = '';
$database = 'biblio_gestion';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(): never
{
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

try {
    $server = new PDO("mysql:host=$dbHost;charset=utf8mb4", $dbUser, $dbPassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    $server->exec("CREATE DATABASE IF NOT EXISTS `biblio_gestion` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo = new PDO("mysql:host=$dbHost;dbname=$database;charset=utf8mb4", $dbUser, $dbPassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    $pdo->exec('CREATE TABLE IF NOT EXISTS `livres` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `titre` VARCHAR(180) NOT NULL,
        `auteur` VARCHAR(140) NOT NULL,
        `annee_publ` SMALLINT UNSIGNED NOT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
} catch (PDOException $exception) {
    http_response_code(500);
    exit('Erreur de connexion ou de préparation MySQL : ' . e($exception->getMessage()));
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Jeton de sécurité invalide. Recharge la page et réessaie.');
    }

    $action = (string)($_POST['action'] ?? '');
    if ($action === 'delete') {
        $statement = $pdo->prepare('DELETE FROM `livres` WHERE `id` = :id');
        $statement->execute(['id' => (int)($_POST['id'] ?? 0)]);
        $_SESSION['message'] = 'Le livre a été supprimé.';
        redirect();
    }

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $titre = trim((string)($_POST['titre'] ?? ''));
        $auteur = trim((string)($_POST['auteur'] ?? ''));
        $annee = filter_var($_POST['annee_publ'] ?? null, FILTER_VALIDATE_INT);

        if ($titre === '' || mb_strlen($titre) > 180) {
            $error = 'Le titre est obligatoire et ne doit pas dépasser 180 caractères.';
        } elseif ($auteur === '' || mb_strlen($auteur) > 140) {
            $error = 'L’auteur est obligatoire et ne doit pas dépasser 140 caractères.';
        } elseif ($annee === false || $annee < 0 || $annee > (int)date('Y') + 1) {
            $error = 'Saisis une année de publication valide.';
        } else {
            if ($id > 0) {
                $statement = $pdo->prepare('UPDATE `livres` SET `titre` = :titre, `auteur` = :auteur, `annee_publ` = :annee WHERE `id` = :id');
                $statement->execute(['titre' => $titre, 'auteur' => $auteur, 'annee' => $annee, 'id' => $id]);
                $_SESSION['message'] = 'Le livre a été modifié.';
            } else {
                $statement = $pdo->prepare('INSERT INTO `livres` (`titre`, `auteur`, `annee_publ`) VALUES (:titre, :auteur, :annee)');
                $statement->execute(['titre' => $titre, 'auteur' => $auteur, 'annee' => $annee]);
                $_SESSION['message'] = 'Le livre a été ajouté.';
            }
            redirect();
        }
    }
}

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editLivre = null;
if ($editId) {
    $statement = $pdo->prepare('SELECT `id`, `titre`, `auteur`, `annee_publ` FROM `livres` WHERE `id` = :id');
    $statement->execute(['id' => $editId]);
    $editLivre = $statement->fetch() ?: null;
}

$search = trim((string)($_GET['q'] ?? ''));
$statement = $pdo->prepare('SELECT `id`, `titre`, `auteur`, `annee_publ` FROM `livres`
    WHERE `titre` LIKE :search OR `auteur` LIKE :search
    ORDER BY `id` DESC');
$statement->execute(['search' => '%' . $search . '%']);
$livres = $statement->fetchAll();

$form = [
    'id' => (string)($_POST['id'] ?? $editLivre['id'] ?? ''),
    'titre' => (string)($_POST['titre'] ?? $editLivre['titre'] ?? ''),
    'auteur' => (string)($_POST['auteur'] ?? $editLivre['auteur'] ?? ''),
    'annee_publ' => (string)($_POST['annee_publ'] ?? $editLivre['annee_publ'] ?? date('Y'))
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TP01 — Gestion des livres</title>
    <style>
        body{font-family:Arial,sans-serif;max-width:1000px;margin:40px auto;padding:0 18px;color:#172033;background:#f4f6fb}
        main{background:#fff;padding:28px;border-radius:12px;box-shadow:0 8px 28px #17203312}
        h1{margin-top:0;color:#2148a0}form,.search{display:flex;gap:12px;flex-wrap:wrap;align-items:end}
        label{display:grid;gap:6px;flex:1;min-width:160px}input{padding:10px;border:1px solid #cbd2df;border-radius:6px}
        button,.button{border:0;border-radius:6px;padding:10px 14px;background:#2148a0;color:white;cursor:pointer;text-decoration:none}
        .danger{background:#b42318}.notice{padding:12px;background:#e8f5e9}.error{color:#b42318}
        table{width:100%;border-collapse:collapse;margin-top:24px}th,td{text-align:left;padding:11px;border-bottom:1px solid #e1e5ed}
        .inline{display:inline}
    </style>
</head>
<body>
<main>
    <h1>Gestion des livres</h1>
    <?php if ($message !== ''): ?><p class="notice"><?= e((string)$message) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
    <h2><?= $form['id'] !== '' ? 'Modifier un livre' : 'Ajouter un livre' ?></h2>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= e($form['id']) ?>">
        <label>Titre<input name="titre" maxlength="180" required value="<?= e($form['titre']) ?>"></label>
        <label>Auteur<input name="auteur" maxlength="140" required value="<?= e($form['auteur']) ?>"></label>
        <label>Année de publication<input name="annee_publ" type="number" min="0" max="<?= (int)date('Y') + 1 ?>" required value="<?= e($form['annee_publ']) ?>"></label>
        <button type="submit"><?= $form['id'] !== '' ? 'Enregistrer' : 'Ajouter' ?></button>
        <?php if ($form['id'] !== ''): ?><a class="button" href="<?= e(strtok($_SERVER['REQUEST_URI'], '?')) ?>">Annuler</a><?php endif; ?>
    </form>
    <h2>Catalogue</h2>
    <form class="search" method="get">
        <label>Rechercher par titre ou auteur<input name="q" value="<?= e($search) ?>"></label>
        <button type="submit">Rechercher</button>
    </form>
    <table>
        <thead><tr><th>Titre</th><th>Auteur</th><th>Année</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($livres as $livre): ?>
            <tr>
                <td><?= e($livre['titre']) ?></td>
                <td><?= e($livre['auteur']) ?></td>
                <td><?= e((string)$livre['annee_publ']) ?></td>
                <td>
                    <a href="?edit=<?= (int)$livre['id'] ?>">Modifier</a>
                    <form class="inline" method="post" onsubmit="return confirm('Supprimer ce livre ?')">
                        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$livre['id'] ?>">
                        <button class="danger" type="submit">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$livres): ?><tr><td colspan="4">Aucun livre trouvé.</td></tr><?php endif; ?>
        </tbody>
    </table>
</main>
</body>
</html>
