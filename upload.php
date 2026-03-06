<?php
/**
 * upload.php — Exercice 1 : Téléversement sécurisé de fichiers
 *
 * Déploiement Apache :
 *   - Copier ce fichier et upload.html dans /var/www/html/ (Linux/LAMP)
 *     ou dans C:\xampp\htdocs\ (Windows/XAMPP)
 *   - Créer le sous-dossier "uploads/" avec les droits d'écriture :
 *       mkdir uploads && chmod 755 uploads
 *   - Accéder via http://localhost/upload.html
 */

// ─────────────────────────────────────────────
// 1. CONSTANTES DE CONFIGURATION
// ─────────────────────────────────────────────

/** Taille maximale autorisée en octets (2 Mo) */
const MAX_FILE_SIZE = 2 * 1024 * 1024;

/** Type MIME accepté */
const ALLOWED_MIME = 'application/pdf';

/** Répertoire de stockage (relatif à ce script) */
const UPLOAD_DIR = 'uploads/';


// ─────────────────────────────────────────────
// 2. VÉRIFICATION DE LA MÉTHODE HTTP
// ─────────────────────────────────────────────

/*
 * $_SERVER['REQUEST_METHOD'] contient la méthode HTTP utilisée.
 * On ne traite le formulaire que si la requête est POST.
 * Cela évite les erreurs si quelqu'un accède directement à upload.php via GET.
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Rediriger vers le formulaire si accès direct
    header('Location: upload.html');
    exit;
}


// ─────────────────────────────────────────────
// 3. VÉRIFICATION QU'UN FICHIER A BIEN ÉTÉ ENVOYÉ
// ─────────────────────────────────────────────

/*
 * isset() vérifie que la clé 'file' existe dans $_FILES.
 * Sans enctype="multipart/form-data" dans le formulaire, $_FILES est vide.
 */
if (!isset($_FILES['file'])) {
    die('Erreur : aucun fichier reçu. Assurez-vous que le formulaire '
      . 'possède enctype="multipart/form-data".');
}

// On travaille avec un raccourci sur le fichier reçu
$file = $_FILES['file'];


// ─────────────────────────────────────────────
// 4. VÉRIFICATION DU CODE D'ERREUR D'UPLOAD
// ─────────────────────────────────────────────

/*
 * PHP génère automatiquement un code d'erreur pour chaque upload.
 * UPLOAD_ERR_OK (= 0) signifie que tout s'est bien passé.
 * Les autres codes indiquent diverses erreurs (fichier trop grand, annulé, etc.)
 */
if ($file['error'] !== UPLOAD_ERR_OK) {
    $errMessages = [
        UPLOAD_ERR_INI_SIZE   => 'Fichier trop volumineux (limite php.ini).',
        UPLOAD_ERR_FORM_SIZE  => 'Fichier trop volumineux (limite du formulaire).',
        UPLOAD_ERR_PARTIAL    => 'Le fichier n\'a été que partiellement téléversé.',
        UPLOAD_ERR_NO_FILE    => 'Aucun fichier sélectionné.',
        UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire manquant sur le serveur.',
        UPLOAD_ERR_CANT_WRITE => 'Impossible d\'écrire sur le disque.',
        UPLOAD_ERR_EXTENSION  => 'Upload bloqué par une extension PHP.',
    ];
    $msg = $errMessages[$file['error']] ?? 'Erreur inconnue (code: ' . $file['error'] . ')';
    die('Erreur lors du téléversement : ' . htmlspecialchars($msg));
}


// ─────────────────────────────────────────────
// 5. VÉRIFICATION DE LA TAILLE DU FICHIER
// ─────────────────────────────────────────────

/*
 * $file['size'] contient la taille en octets.
 * On compare avec notre constante MAX_FILE_SIZE.
 * Note : configurer aussi upload_max_filesize dans php.ini pour les gros fichiers.
 */
if ($file['size'] > MAX_FILE_SIZE) {
    $sizeMo = round($file['size'] / 1024 / 1024, 2);
    die("Fichier trop volumineux : {$sizeMo} Mo (maximum autorisé : 2 Mo).");
}

if ($file['size'] === 0) {
    die('Le fichier est vide.');
}


// ─────────────────────────────────────────────
// 6. VÉRIFICATION DU TYPE MIME RÉEL
// ─────────────────────────────────────────────

/*
 * ATTENTION : $file['type'] (ex. "application/pdf") est fourni par le navigateur
 * et peut être falsifié ! On doit utiliser mime_content_type() qui analyse
 * le contenu réel du fichier sur le serveur (fichier temporaire).
 */
$realMime = mime_content_type($file['tmp_name']);

if ($realMime !== ALLOWED_MIME) {
    // htmlspecialchars() protège contre XSS si le type MIME contient du code
    die('Type de fichier invalide : ' . htmlspecialchars($realMime)
      . '. Seuls les fichiers PDF sont acceptés.');
}

/*
 * Double vérification : extension du nom de fichier original.
 * pathinfo() extrait l'extension de manière sûre.
 */
$originalName = $file['name'];
$extension    = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

if ($extension !== 'pdf') {
    die('Extension de fichier invalide. Le fichier doit avoir l\'extension .pdf');
}


// ─────────────────────────────────────────────
// 7. CRÉATION DU RÉPERTOIRE DE STOCKAGE
// ─────────────────────────────────────────────

/*
 * On vérifie et crée le dossier uploads/ si nécessaire.
 * mkdir() avec le 3e paramètre true crée les dossiers parents aussi.
 * chmod 755 = lecture/exécution pour tous, écriture réservée au propriétaire.
 */
if (!is_dir(UPLOAD_DIR)) {
    if (!mkdir(UPLOAD_DIR, 0755, true)) {
        die('Impossible de créer le répertoire de stockage.');
    }
}


// ─────────────────────────────────────────────
// 8. GÉNÉRATION D'UN NOM DE FICHIER SÉCURISÉ
// ─────────────────────────────────────────────

/*
 * On ne réutilise JAMAIS le nom original fourni par l'utilisateur car :
 *   - Il peut contenir des caractères spéciaux ou des chemins (../../etc/passwd)
 *   - Deux utilisateurs pourraient avoir le même nom → écrasement
 *   - Il peut contenir du code si utilisé dans un contexte dangereux
 *
 * uniqid('cv_', true) génère un identifiant unique basé sur le temps.
 * Le 2e paramètre true ajoute de l'entropie pour éviter les collisions.
 */
$safeFileName = uniqid('cv_', true) . '.pdf';
$destination  = UPLOAD_DIR . $safeFileName;


// ─────────────────────────────────────────────
// 9. DÉPLACEMENT DU FICHIER TEMPORAIRE
// ─────────────────────────────────────────────

/*
 * move_uploaded_file() déplace le fichier du dossier temporaire vers
 * notre dossier de stockage. Cette fonction :
 *   - Vérifie que le fichier vient bien d'un upload PHP (sécurité)
 *   - Renvoie false si le déplacement échoue
 *   - Supprime automatiquement le fichier temporaire après déplacement
 *
 * À NE PAS utiliser : copy() ou rename() pour les uploads (moins sécurisé).
 */
if (move_uploaded_file($file['tmp_name'], $destination)) {
    // Succès — afficher un message avec le nom sécurisé (pas l'original)
    echo 'CV téléversé : ' . htmlspecialchars($safeName);
} else {
echo 'Erreur déplacement. Vérifiez les droits du dossier uploads/';
}
?>
    <!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Succès Upload</title>
    <style>
        body { font-family: Arial, sans-serif; background: #1a1a2e; color: #e0e0e0;
               display: flex; justify-content: center; align-items: center;
               min-height: 100vh; margin: 0; }
        .msg { background: #16213e; padding: 2rem; border-radius: 10px;
               max-width: 480px; text-align: center; }
        .success { color: #06d6a0; font-size: 2rem; }
        a { color: #00b4d8; }
        .info { font-size: 0.85rem; color: #888; margin-top: 1rem; }
    </style>
</head>
<body>
<div class="msg">
    <div class="success">✅</div>
    <h2>Fichier téléversé avec succès !</h2>
    <p>Nom de stockage (sécurisé) :<br>
       <code>' . htmlspecialchars($safeFileName) . '</code></p>
    <p><a href="upload.html">← Téléverser un autre fichier</a></p>
    <p class="info">Nom original : ' . htmlspecialchars($originalName) . '</p>
</div>
</body>
</html>';
 else {
    // Échec — vérifier les droits sur le dossier uploads/
    die('Erreur lors du déplacement du fichier. Vérifiez les droits '
      . 'du répertoire uploads/ (chmod 755).');
}
