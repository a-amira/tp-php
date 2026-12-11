<?php
declare(strict_types=1);
session_start();

$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPassword = '';
$database = 'members_db';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $page): never
{
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . '?page=' . rawurlencode($page));
    exit;
}

try {
    $server = new PDO("mysql:host=$dbHost;charset=utf8mb4", $dbUser, $dbPassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    $server->exec("CREATE DATABASE IF NOT EXISTS `members_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo = new PDO("mysql:host=$dbHost;dbname=$database;charset=utf8mb4", $dbUser, $dbPassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    $pdo->exec('CREATE TABLE IF NOT EXISTS `users` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `nom` VARCHAR(100) NOT NULL,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `email` VARCHAR(254) NOT NULL UNIQUE,
        `password_hash` VARCHAR(255) NOT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
} catch (PDOException $exception) {
    http_response_code(500);
    exit('Erreur de connexion ou de préparation MySQL : ' . e($exception->getMessage()));
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$page = (string)($_GET['page'] ?? 'login');
$error = '';

if ($page === 'dashboard' && empty($_SESSION['user'])) {
    redirect('login');
}
if ($page === 'login' && !empty($_SESSION['user'])) {
    redirect('dashboard');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Jeton de sécurité invalide. Recharge la page et réessaie.');
    }
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
        }
        session_destroy();
        redirect('login');
    }

    if ($action === 'register') {
        $nom = trim((string)($_POST['nom'] ?? ''));
        $username = trim((string)($_POST['username'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($nom === '' || mb_strlen($nom) > 100) {
            $error = 'Le nom est obligatoire et ne doit pas dépasser 100 caractères.';
        } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
            $error = 'L’identifiant doit contenir 3 à 50 caractères (lettres, chiffres, point, tiret ou souligné).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) {
            $error = 'Saisis une adresse e-mail valide.';
        } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/', $password)) {
            $error = 'Le mot de passe doit contenir au moins 8 caractères, une minuscule, une majuscule, un chiffre et un caractère spécial.';
        } else {
            $statement = $pdo->prepare('SELECT `id` FROM `users` WHERE `username` = :username OR `email` = :email');
            $statement->execute(['username' => $username, 'email' => $email]);
            if ($statement->fetch()) {
                $error = 'Cet identifiant ou cette adresse e-mail est déjà utilisé.';
            } else {
                $statement = $pdo->prepare('INSERT INTO `users` (`nom`, `username`, `email`, `password_hash`) VALUES (:nom, :username, :email, :password_hash)');
                $statement->execute([
                    'nom' => $nom,
                    'username' => $username,
                    'email' => $email,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT)
                ]);
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int)$pdo->lastInsertId(),
                    'nom' => $nom,
                    'username' => $username,
                    'email' => $email
                ];
                redirect('dashboard');
            }
        }
    } elseif ($action === 'login') {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $statement = $pdo->prepare('SELECT `id`, `nom`, `username`, `email`, `password_hash` FROM `users` WHERE `username` = :username LIMIT 1');
        $statement->execute(['username' => $username]);
        $user = $statement->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Identifiant ou mot de passe incorrect.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int)$user['id'],
                'nom' => $user['nom'],
                'username' => $user['username'],
                'email' => $user['email']
            ];
            redirect('dashboard');
        }
    }
}

$page = (string)($_GET['page'] ?? 'login');
if ($page === 'dashboard' && empty($_SESSION['user'])) {
    redirect('login');
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TP05 — Espace membre</title>
    <style>
        body{font-family:Arial,sans-serif;max-width:760px;margin:40px auto;padding:0 18px;color:#172033;background:#f4f6fb}
        main{background:#fff;padding:28px;border-radius:12px;box-shadow:0 8px 28px #17203312}h1{color:#2148a0}
        form{display:grid;gap:12px;margin:20px 0}label{display:grid;gap:6px}input{padding:11px;border:1px solid #cbd2df;border-radius:6px}
        button,.button{border:0;border-radius:6px;padding:11px 14px;background:#2148a0;color:white;cursor:pointer;text-decoration:none}
        .error{color:#b42318}.profile{padding:16px;background:#eef2ff;border-radius:8px}
        .columns{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:22px}
    </style>
</head>
<body>
<main>
    <?php if ($page === 'dashboard' && !empty($_SESSION['user'])): ?>
        <h1>Espace membre</h1>
        <section class="profile">
            <h2>Bonjour <?= e($_SESSION['user']['nom']) ?></h2>
            <p>Identifiant : <?= e($_SESSION['user']['username']) ?></p>
            <p>E-mail : <?= e($_SESSION['user']['email']) ?></p>
        </section>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
            <input type="hidden" name="action" value="logout">
            <button type="submit">Se déconnecter</button>
        </form>
    <?php else: ?>
        <h1>Authentification</h1>
        <?php if ($error !== ''): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
        <div class="columns">
            <section>
                <h2>Connexion</h2>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                    <input type="hidden" name="action" value="login">
                    <label>Identifiant<input name="username" maxlength="50" required autocomplete="username"></label>
                    <label>Mot de passe<input name="password" type="password" required autocomplete="current-password"></label>
                    <button type="submit">Se connecter</button>
                </form>
            </section>
            <section>
                <h2>Créer un compte</h2>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                    <input type="hidden" name="action" value="register">
                    <label>Nom complet<input name="nom" maxlength="100" required autocomplete="name"></label>
                    <label>Identifiant<input name="username" maxlength="50" required autocomplete="username"></label>
                    <label>E-mail<input name="email" type="email" maxlength="254" required autocomplete="email"></label>
                    <label>Mot de passe<input name="password" type="password" required autocomplete="new-password"></label>
                    <button type="submit">Créer mon compte</button>
                </form>
            </section>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
