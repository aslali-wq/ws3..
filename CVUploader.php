<?php
// ═══════════════════════════════════════════════════════════════
// CLASSE CVUploader
// ═══════════════════════════════════════════════════════════════

class CVUploader
{
    // ─── Attributs privés (Encapsulation) ───────────────────────
    // Les attributs private ne sont accessibles QUE depuis cette classe.
    // On ne peut pas faire $uploader->uploadDir depuis l'extérieur.

    /** @var array  Données du fichier (depuis $_FILES['cv']) */
    private array $file;

    /** @var string Répertoire de destination */
    private string $uploadDir;

    /** @var string Type MIME autorisé */
    private string $allowedMime;

    /** @var int    Taille maximale en octets */
    private int $maxSize;

    /** @var string Message d'erreur (null si pas d'erreur) */
    private string $errorMessage = '';


    // ─── Constructeur ────────────────────────────────────────────

    /**
     * __construct() est appelé automatiquement lors de : new CVUploader(...)
     * Il initialise les attributs de l'objet.
     *
     * @param array  $file      Tableau de données fichier (depuis $_FILES['champ'])
     * @param string $uploadDir Répertoire de stockage (défaut : 'uploads/')
     * @param int    $maxSize   Taille max en octets (défaut : 2 Mo)
     */
    public function __construct(
        array  $file,
        string $uploadDir = 'uploads/',
        int    $maxSize   = 2 * 1024 * 1024
    ) {
        // $this-> fait référence à l'instance courante de la classe
        $this->file       = $file;
        $this->uploadDir  = rtrim($uploadDir, '/') . '/'; // S'assurer du slash final
        $this->maxSize    = $maxSize;
        $this->allowedMime = 'application/pdf';
    }


    // ─── Méthodes publiques ──────────────────────────────────────

    /**
     * validate() — Valide le fichier reçu.
     *
     * Vérifie dans l'ordre :
     *   1. Code d'erreur PHP upload
     *   2. Taille du fichier
     *   3. Type MIME réel (lu sur le disque, pas le navigateur)
     *   4. Extension du nom de fichier original
     *
     * @return bool true si valide, false sinon (message dans $this->errorMessage)
     */
    public function validate(): bool
    {
        // Étape 1 : code d'erreur upload PHP
        if ($this->file['error'] !== UPLOAD_ERR_OK) {
            $this->errorMessage = $this->getUploadErrorMessage($this->file['error']);
            return false;
        }

        // Étape 2 : vérification de la taille
        if ($this->file['size'] > $this->maxSize) {
            $sizeMo = round($this->file['size'] / 1024 / 1024, 2);
            $maxMo  = round($this->maxSize / 1024 / 1024, 2);
            $this->errorMessage = "Fichier trop volumineux : {$sizeMo} Mo (max : {$maxMo} Mo).";
            return false;
        }

        if ($this->file['size'] === 0) {
            $this->errorMessage = "Le fichier est vide.";
            return false;
        }

        // Étape 3 : type MIME réel
        // mime_content_type() lit la "signature" binaire du fichier,
        // contrairement à $file['type'] qui vient du navigateur (non fiable).
        $realMime = mime_content_type($this->file['tmp_name']);
        if ($realMime !== $this->allowedMime) {
            $this->errorMessage = "Type de fichier invalide : {$realMime}. Seul PDF est accepté.";
            return false;
        }

        // Étape 4 : extension
        $ext = strtolower(pathinfo($this->file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            $this->errorMessage = "Extension invalide : .{$ext}. Seul .pdf est accepté.";
            return false;
        }

        // Toutes les vérifications sont passées
        return true;
    }


    /**
     * upload() — Déplace le fichier validé vers le répertoire de stockage.
     *
     * Doit être appelé APRÈS validate() pour s'assurer de la sécurité.
     *
     * @return string|false Nom de fichier généré en cas de succès, false sinon
     */
    public function upload(): string|false
    {
        // Créer le répertoire si nécessaire
        if (!is_dir($this->uploadDir)) {
            if (!mkdir($this->uploadDir, 0755, true)) {
                $this->errorMessage = "Impossible de créer le répertoire '{$this->uploadDir}'.";
                return false;
            }
        }

        // Générer un nom unique (jamais le nom original)
        $fileName    = uniqid('cv_', true) . '.pdf';
        $destination = $this->uploadDir . $fileName;

        // move_uploaded_file() est la seule fonction sûre pour déplacer un upload
        if (move_uploaded_file($this->file['tmp_name'], $destination)) {
            return $fileName;
        }

        $this->errorMessage = "Erreur lors du déplacement vers '{$destination}'.";
        return false;
    }


    /**
     * getError() — Retourne le dernier message d'erreur.
     *
     * Getter : méthode d'accès à un attribut privé (encapsulation).
     *
     * @return string Message d'erreur ou chaîne vide si pas d'erreur
     */
    public function getError(): string
    {
        return $this->errorMessage;
    }


    // ─── Méthode privée (helper interne) ────────────────────────

    /**
     * getUploadErrorMessage() — Traduit un code d'erreur PHP en message lisible.
     *
     * Méthode private : utilisée uniquement en interne par validate().
     *
     * @param int $code Code d'erreur $_FILES['error']
     * @return string Message d'erreur correspondant
     */
    private function getUploadErrorMessage(int $code): string
    {
        $messages = [
            UPLOAD_ERR_INI_SIZE   => 'Fichier trop grand (limite php.ini : upload_max_filesize).',
            UPLOAD_ERR_FORM_SIZE  => 'Fichier trop grand (limite MAX_FILE_SIZE du formulaire).',
            UPLOAD_ERR_PARTIAL    => 'Téléversement partiel (connexion interrompue ?).',
            UPLOAD_ERR_NO_FILE    => 'Aucun fichier sélectionné.',
            UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire manquant sur le serveur.',
            UPLOAD_ERR_CANT_WRITE => 'Impossible d\'écrire sur le disque serveur.',
            UPLOAD_ERR_EXTENSION  => 'Upload bloqué par une extension PHP.',
        ];

        return $messages[$code] ?? "Erreur inconnue (code PHP : {$code}).";
    }
}


// ═══════════════════════════════════════════════════════════════
// UTILISATION DE LA CLASSE
// ═══════════════════════════════════════════════════════════════

/*
 * On ne traite le formulaire que si la méthode est POST.
 * Cela évite les erreurs quand on accède directement à cette URL.
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Afficher le formulaire si accès direct
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <title>Upload CV – POO</title>
        <style>
            body { font-family: Arial; background:#1a1a2e; color:#e0e0e0;
                   display:flex; justify-content:center; padding-top:3rem; }
            form { background:#16213e; padding:2rem; border-radius:10px;
                   min-width:400px; }
            h2   { color:#00b4d8; }
            input, textarea { width:100%; padding:0.5rem; margin:0.4rem 0 1rem;
                              background:#0f3460; border:1px solid #333;
                              color:#fff; border-radius:5px; box-sizing:border-box; }
            button { background:#e94560; color:#fff; border:none; padding:0.7rem 2rem;
                     border-radius:5px; cursor:pointer; font-size:1rem; }
        </style>
    </head>
    <body>
    <form action="CVUploader.php" method="post" enctype="multipart/form-data">
        <h2>📋 Postuler à une offre (POO)</h2>
        <label>Nom complet</label>
        <input type="text" name="nom" placeholder="Ex: Jean Dupont" required>
        <label>Email</label>
        <input type="email" name="email" placeholder="jean@exemple.fr" required>
        <label>Lettre de motivation</label>
        <textarea name="lettre" rows="4" placeholder="Votre motivation…" required></textarea>
        <label>CV (PDF, max 2 Mo)</label>
        <input type="file" name="cv" accept=".pdf" required>
        <br><button type="submit">Envoyer ma candidature</button>
    </form>
    </body>
    </html>
    <?php
    exit;
}


// ─── Validation des champs texte ────────────────────────────────

/*
 * Pour chaque champ texte :
 *   - isset() + ?? '' : récupère la valeur ou chaîne vide si absent
 *   - trim() : supprime les espaces inutiles en début/fin
 *   - htmlspecialchars() : échappe < > " ' & pour prévenir XSS
 *   - filter_var(..., FILTER_SANITIZE_EMAIL) : nettoie l'email
 */
$nom    = htmlspecialchars(trim($_POST['nom']    ?? ''), ENT_QUOTES, 'UTF-8');
$email  = filter_var(trim($_POST['email']  ?? ''), FILTER_SANITIZE_EMAIL);
$lettre = htmlspecialchars(trim($_POST['lettre'] ?? ''), ENT_QUOTES, 'UTF-8');

// Validation : tous les champs sont requis
$errors = [];

if (empty($nom)) {
    $errors[] = "Le nom est requis.";
}

// filter_var VALIDATE_EMAIL : vérifie le format de l'email (pas l'existence)
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "L'email est invalide.";
}

if (empty($lettre)) {
    $errors[] = "La lettre de motivation est requise.";
}

// Si des erreurs texte → on arrête
if (!empty($errors)) {
    echo '<ul style="color:#e94560; font-family:Arial;">';
    foreach ($errors as $err) {
        // htmlspecialchars sur le message d'erreur aussi (bonne pratique)
        echo '<li>' . htmlspecialchars($err) . '</li>';
    }
    echo '</ul>';
    echo '<a href="CVUploader.php">← Retour</a>';
    exit;
}

// ─── Traitement du fichier avec la classe CVUploader ────────────

/*
 * On instancie la classe CVUploader en lui passant $_FILES['cv'].
 * new CVUploader() appelle automatiquement __construct().
 */
$uploader = new CVUploader($_FILES['cv']);

// validate() retourne true si tout est OK
if (!$uploader->validate()) {
    echo '<p style="color:#e94560; font-family:Arial;">'
       . '❌ ' . htmlspecialchars($uploader->getError())
       . '</p><a href="CVUploader.php">← Retour</a>';
    exit;
}

// upload() déplace le fichier et retourne le nom généré
$savedFileName = $uploader->upload();

if ($savedFileName === false) {
    echo '<p style="color:#e94560; font-family:Arial;">'
       . '❌ ' . htmlspecialchars($uploader->getError())
       . '</p><a href="CVUploader.php">← Retour</a>';
    exit;
}

// Succès !
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Candidature envoyée</title>
    <style>
        body { font-family:Arial; background:#1a1a2e; color:#e0e0e0;
               display:flex; justify-content:center; padding-top:3rem; }
        .box { background:#16213e; padding:2rem; border-radius:10px;
               max-width:500px; text-align:center; }
        .ok  { font-size:3rem; }
        h2   { color:#06d6a0; }
        code { background:#0f3460; padding:0.2rem 0.5rem; border-radius:4px;
               font-size:0.85rem; color:#00b4d8; }
        a { color:#00b4d8; }
        .info { font-size:0.82rem; color:#666; margin-top:1rem; }
    </style>
</head>
<body>
<div class="box">
    <div class="ok">✅</div>
    <h2>Candidature envoyée !</h2>
    <p>Candidat : <strong><?= $nom ?></strong></p>
    <p>Email    : <strong><?= htmlspecialchars($email) ?></strong></p>
    <p>Fichier  : <code><?= htmlspecialchars($savedFileName) ?></code></p>
    <p><a href="CVUploader.php">← Nouvelle candidature</a></p>
    <p class="info">
        Classe utilisée : <code>CVUploader</code> (POO)<br>
        Méthodes : <code>validate()</code> + <code>upload()</code>
    </p>
</div>
</body>
</html>
