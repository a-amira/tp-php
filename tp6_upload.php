<?php
declare(strict_types=1);
session_start();

function e(string $value): string 
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(): never
{
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

$uploadDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
$uploadUrl = 'uploads/';
$maximumSize = 5 * 1024 * 1024;
$allowedFiles = [
    'jpg' => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png' => ['image/png'],
    'gif' => ['image/gif'],
    'webp' => ['image/webp'],
    'pdf' => ['application/pdf'],
    'txt' => ['text/plain']
];

if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0750, true) && !is_dir($uploadDirectory)) {
    http_response_code(500);
    exit('Impossible de créer le dossier de téléversement.');
}
if (!is_writable($uploadDirectory)) {
    http_response_code(500);
    exit('Le dossier de téléversement n’est pas accessible en écriture.');
}
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Jeton de sécurité invalide. Recharge la page et réessaie.');
    }

    if (($_POST['action'] ?? '') === 'delete') {
        $fileName = (string)($_POST['file'] ?? '');
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|gif|webp|pdf|txt)$/', $fileName)) {
            $error = 'Nom de fichier invalide.';
        } elseif (!is_file($uploadDirectory . DIRECTORY_SEPARATOR . $fileName)) {
            $error = 'Le fichier demandé n’existe pas.';
        } elseif (!unlink($uploadDirectory . DIRECTORY_SEPARATOR . $fileName)) {
            $error = 'La suppression du fichier a échoué.';
        } else {
            $success = 'Le fichier a été supprimé.';
        }
    } else {
        $file = $_FILES['fichier'] ?? null;
        if (!is_array($file)) {
            $error = 'Choisis un fichier à envoyer.';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $errorMessages = [
                UPLOAD_ERR_INI_SIZE => 'Le fichier dépasse la limite définie par le serveur.',
                UPLOAD_ERR_FORM_SIZE => 'Le fichier dépasse la limite autorisée par le formulaire.',
                UPLOAD_ERR_PARTIAL => 'Le fichier n’a été envoyé que partiellement.',
                UPLOAD_ERR_NO_FILE => 'Aucun fichier n’a été sélectionné.',
                UPLOAD_ERR_NO_TMP_DIR => 'Le dossier temporaire du serveur est manquant.',
                UPLOAD_ERR_CANT_WRITE => 'Le serveur n’a pas pu écrire le fichier.',
                UPLOAD_ERR_EXTENSION => 'Une extension PHP a interrompu le téléversement.'
            ];
            $error = $errorMessages[$file['error']] ?? 'Une erreur inconnue est survenue pendant le téléversement.';
        } elseif (!is_uploaded_file($file['tmp_name'])) {
            $error = 'Le fichier reçu n’est pas un téléversement valide.';
        } elseif ($file['size'] <= 0 || $file['size'] > $maximumSize) {
            $error = 'La taille du fichier doit être comprise entre 1 octet et 5 Mo.';
        } else {
            $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $fileInfo->file($file['tmp_name']);
            if (!isset($allowedFiles[$extension]) || !in_array($mimeType, $allowedFiles[$extension], true)) {
                $error = 'Type de fichier refusé. Formats acceptés : JPG, PNG, GIF, WEBP, PDF et TXT.';
            } else {
                $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
                if (!move_uploaded_file($file['tmp_name'], $uploadDirectory . DIRECTORY_SEPARATOR . $storedName)) {
                    $error = 'Le déplacement du fichier vers le dossier de destination a échoué.';
                } else {
                    $success = 'Le fichier a été envoyé avec succès.';
                }
            }
        }
    }
}

$files = [];
foreach (new DirectoryIterator($uploadDirectory) as $entry) {
    if ($entry->isFile() && preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|gif|webp|pdf|txt)$/', $entry->getFilename())) {
        $files[] = [
            'name' => $entry->getFilename(),
            'size' => $entry->getSize(),
            'modified' => $entry->getMTime(),
            'extension' => strtolower($entry->getExtension())
        ];
    }
}
usort($files, static fn(array $first, array $second): int => $second['modified'] <=> $first['modified']);
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TP06 — Téléversement de fichiers</title>
    <style>
        body{font-family:Arial,sans-serif;max-width:850px;margin:40px auto;padding:0 18px;color:#172033;background:#f4f6fb}
        main{background:#fff;padding:28px;border-radius:12px;box-shadow:0 8px 28px #17203312}h1{color:#2148a0}
        form{display:flex;gap:12px;align-items:end;flex-wrap:wrap;margin:18px 0}label{display:grid;gap:6px;flex:1}
        input{padding:11px;border:1px solid #cbd2df;border-radius:6px}button{border:0;border-radius:6px;padding:11px 14px;background:#2148a0;color:white;cursor:pointer}
        .danger{background:#b42318}.notice{padding:12px;background:#e8f5e9}.error{padding:12px;background:#fdecea;color:#b42318}
        table{width:100%;border-collapse:collapse;margin-top:24px}th,td{text-align:left;padding:11px;border-bottom:1px solid #e1e5ed}
        img{max-width:100px;max-height:70px;object-fit:contain}
    </style>
</head>
<body>
<main>
    <h1>Gestion des fichiers</h1>
    <p>Formats acceptés : JPG, PNG, GIF, WEBP, PDF et TXT. Taille maximale : 5 Mo.</p>
    <?php if ($error !== ''): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($success !== ''): ?><p class="notice"><?= e($success) ?></p><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <input type="hidden" name="MAX_FILE_SIZE" value="<?= $maximumSize ?>">
        <label>Choisir un fichier<input type="file" name="fichier" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.txt" required></label>
        <button type="submit">Téléverser</button>
    </form>
    <h2>Fichiers importés</h2>
    <table>
        <thead><tr><th>Aperçu</th><th>Nom enregistré</th><th>Taille</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($files as $file): ?>
            <tr>
                <td>
                    <?php if (in_array($file['extension'], ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)): ?>
                        <a href="<?= e($uploadUrl . rawurlencode($file['name'])) ?>" target="_blank" rel="noopener"><img src="<?= e($uploadUrl . rawurlencode($file['name'])) ?>" alt="Aperçu du fichier"></a>
                    <?php else: ?>
                        <?= e(strtoupper($file['extension'])) ?>
                    <?php endif; ?>
                </td>
                <td><?= e($file['name']) ?></td>
                <td><?= number_format($file['size'] / 1024, 1, ',', ' ') ?> Ko</td>
                <td>
                    <a href="<?= e($uploadUrl . rawurlencode($file['name'])) ?>" target="_blank" rel="noopener">Ouvrir</a>
                    <form method="post" onsubmit="return confirm('Supprimer ce fichier ?')">
                        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="file" value="<?= e($file['name']) ?>">
                        <button class="danger" type="submit">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$files): ?><tr><td colspan="4">Aucun fichier téléversé.</td></tr><?php endif; ?>
        </tbody>
    </table>
</main>
</body>
</html>
