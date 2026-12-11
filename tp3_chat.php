<?php
declare(strict_types=1);
session_start();

$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPassword = '';
$database = 'chat_db';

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
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    $server->exec("CREATE DATABASE IF NOT EXISTS `chat_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo = new PDO("mysql:host=$dbHost;dbname=$database;charset=utf8mb4", $dbUser, $dbPassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    $pdo->exec('CREATE TABLE IF NOT EXISTS `messages` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `pseudonyme` VARCHAR(40) NOT NULL,
        `message` VARCHAR(1000) NOT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
} catch (PDOException $exception) {
    http_response_code(500);
    exit('Erreur de connexion ou de préparation MySQL : ' . e($exception->getMessage()));
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$error = '';
$pseudonyme = (string)($_SESSION['pseudonyme'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Jeton de sécurité invalide. Recharge la page et réessaie.');
    }
    $pseudonyme = trim((string)($_POST['pseudonyme'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));

    if ($pseudonyme === '' || mb_strlen($pseudonyme) > 40) {
        $error = 'Le pseudonyme doit contenir de 1 à 40 caractères.';
    } elseif ($message === '' || mb_strlen($message) > 1000) {
        $error = 'Le message doit contenir de 1 à 1000 caractères.';
    } else {
        $_SESSION['pseudonyme'] = $pseudonyme;
        $statement = $pdo->prepare('INSERT INTO `messages` (`pseudonyme`, `message`) VALUES (:pseudonyme, :message)');
        $statement->execute(['pseudonyme' => $pseudonyme, 'message' => $message]);
        redirect();
    }
}

$statement = $pdo->query('SELECT `pseudonyme`, `message`, `created_at` FROM `messages` ORDER BY `id` DESC LIMIT 30');
$messages = array_reverse($statement->fetchAll());
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TP03 — Salon de discussion</title>
    <style>
        body{font-family:Arial,sans-serif;max-width:760px;margin:40px auto;padding:0 18px;color:#172033;background:#f4f6fb}
        main{background:#fff;padding:28px;border-radius:12px;box-shadow:0 8px 28px #17203312}h1{color:#2148a0}
        form{display:grid;gap:12px}label{display:grid;gap:6px}input,textarea{padding:11px;border:1px solid #cbd2df;border-radius:6px;font:inherit}
        button{border:0;border-radius:6px;padding:11px 14px;background:#2148a0;color:#fff;cursor:pointer}
        .refresh{display:inline-block;margin-top:18px;color:#2148a0}
        .messages{display:grid;gap:12px;margin:20px 0}.message{padding:13px;background:#eef2ff;border-radius:8px}
        time{display:block;color:#65718a;font-size:.85rem;margin-top:6px}.error{color:#b42318}
    </style>
</head>
<body>
<main>
    <h1>Salon de discussion</h1>
    <p>Actualise la page pour voir les nouveaux messages.</p>
    <?php if ($error !== ''): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <label>Pseudonyme<input name="pseudonyme" maxlength="40" required value="<?= e($pseudonyme) ?>"></label>
        <label>Message<textarea name="message" maxlength="1000" rows="3" required><?= e((string)($_POST['message'] ?? '')) ?></textarea></label>
        <button type="submit">Publier</button>
    </form>
    <a class="refresh" href="<?= e(strtok($_SERVER['REQUEST_URI'], '?')) ?>">Actualiser les messages</a>
    <section class="messages" aria-label="Messages récents">
        <?php foreach ($messages as $chatMessage): ?>
            <article class="message">
                <strong><?= e($chatMessage['pseudonyme']) ?></strong>
                <div><?= nl2br(e($chatMessage['message'])) ?></div>
                <time datetime="<?= e($chatMessage['created_at']) ?>"><?= e($chatMessage['created_at']) ?></time>
            </article>
        <?php endforeach; ?>
        <?php if (!$messages): ?><p>Aucun message pour le moment.</p><?php endif; ?>
    </section>
</main>
</body>
</html>
