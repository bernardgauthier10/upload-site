<?php
// ---------- Configuration ----------
$dossierUpload = __DIR__ . '/uploads/';
$tailleMax     = 2 * 1024 * 1024; // 2 Mo

// Extensions autorisées => types MIME attendus
$formatsAutorises = [
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'pdf'  => 'application/pdf',
    'txt'  => 'text/plain',
];

$message = '';
$succes  = false;

// ---------- Traitement ----------
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['fichier'])) {
    $message = "Aucun fichier reçu.";
} else {
    $fichier = $_FILES['fichier'];

    // 1. Erreur d'upload côté PHP
    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        $message = "Erreur lors de l'envoi (code " . $fichier['error'] . ").";

    // 2. Taille
    } elseif ($fichier['size'] > $tailleMax) {
        $message = "Fichier trop volumineux (2 Mo maximum).";

    } else {
        // 3. Extension
        $extension = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));

        // 4. Type MIME réel (on ne fait pas confiance au navigateur)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $fichier['tmp_name']);
        finfo_close($finfo);

        if (!array_key_exists($extension, $formatsAutorises)) {
            $message = "Format non autorisé (.$extension).";
        } elseif ($formatsAutorises[$extension] !== $mime) {
            $message = "Le contenu du fichier ne correspond pas à son extension.";
        } else {
            // 5. Création du dossier si besoin
            if (!is_dir($dossierUpload)) {
                mkdir($dossierUpload, 0755, true);
            }

            // 6. Nom unique pour éviter écrasement / injection dans le nom
            $nouveauNom = bin2hex(random_bytes(8)) . '.' . $extension;

            // 7. Dépôt sur le serveur
            if (move_uploaded_file($fichier['tmp_name'], $dossierUpload . $nouveauNom)) {
                $succes  = true;
                $message = "Fichier « " . htmlspecialchars($fichier['name']) . " » envoyé avec succès.";
            } else {
                $message = "Impossible d'enregistrer le fichier sur le serveur.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Résultat de l'upload</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 500px; margin: 50px auto; padding: 0 20px; }
        .ok   { color: green; }
        .err  { color: #c00; }
    </style>
</head>
<body>
    <h1>Résultat</h1>
    <p class="<?= $succes ? 'ok' : 'err' ?>"><?= $message ?></p>
    <a href="index.html">← Envoyer un autre fichier</a>
</body>
</html>
