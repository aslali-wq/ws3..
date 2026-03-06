<?php
/**
 * pagination.php — Exercice 2 : Pagination dynamique
 *
 * Déploiement Apache :
 *   - Copier ce fichier dans /var/www/html/ (Linux/LAMP)
 *     ou dans C:\xampp\htdocs\ (Windows/XAMPP)
 *   - Accéder via http://localhost/pagination.php
 *   - Pour changer de page : http://localhost/pagination.php?page=2
 */


// ─────────────────────────────────────────────
// 1. DONNÉES — Tableau des 50 entreprises
// ─────────────────────────────────────────────

/*
 * Dans un cas réel, ces données viendraient d'une base de données (PDO/MySQL).
 * Ici on les stocke en dur dans un tableau PHP associatif multidimensionnel.
 * Chaque entrée est elle-même un tableau avec les clés 'nom', 'secteur', 'ville'.
 */
$entreprises = [
    ['nom' => 'TechCorp',       'secteur' => 'Technologie',    'ville' => 'Paris'],
    ['nom' => 'FinSoft',        'secteur' => 'Finance',         'ville' => 'Londres'],
    ['nom' => 'AutoDrive',      'secteur' => 'Automobile',      'ville' => 'Berlin'],
    ['nom' => 'BioLife',        'secteur' => 'Santé',           'ville' => 'Lyon'],
    ['nom' => 'GreenEnergy',    'secteur' => 'Énergie',         'ville' => 'Bordeaux'],
    ['nom' => 'DataStream',     'secteur' => 'Big Data',        'ville' => 'Paris'],
    ['nom' => 'RetailPro',      'secteur' => 'Commerce',        'ville' => 'Marseille'],
    ['nom' => 'CloudNine',      'secteur' => 'Cloud',           'ville' => 'Toulouse'],
    ['nom' => 'MediCare',       'secteur' => 'Médical',         'ville' => 'Nantes'],
    ['nom' => 'EduTech',        'secteur' => 'Éducation',       'ville' => 'Lille'],
    ['nom' => 'CyberShield',    'secteur' => 'Cybersécurité',   'ville' => 'Rennes'],
    ['nom' => 'LogiFlow',       'secteur' => 'Logistique',      'ville' => 'Strasbourg'],
    ['nom' => 'AgriSmart',      'secteur' => 'Agriculture',     'ville' => 'Dijon'],
    ['nom' => 'TravelEase',     'secteur' => 'Tourisme',        'ville' => 'Nice'],
    ['nom' => 'MediaPulse',     'secteur' => 'Médias',          'ville' => 'Paris'],
    ['nom' => 'ArchDesign',     'secteur' => 'Architecture',    'ville' => 'Montpellier'],
    ['nom' => 'FoodTech',       'secteur' => 'Alimentation',    'ville' => 'Grenoble'],
    ['nom' => 'LegalAI',        'secteur' => 'Juridique',       'ville' => 'Paris'],
    ['nom' => 'TransportGo',    'secteur' => 'Transport',       'ville' => 'Rouen'],
    ['nom' => 'SmartHome',      'secteur' => 'Domotique',       'ville' => 'Caen'],
    ['nom' => 'RoboTech',       'secteur' => 'Robotique',       'ville' => 'Grenoble'],
    ['nom' => 'PrintFab',       'secteur' => 'Impression 3D',   'ville' => 'Clermont-Fd'],
    ['nom' => 'SkyDrones',      'secteur' => 'Aérien',          'ville' => 'Toulouse'],
    ['nom' => 'HealthAI',       'secteur' => 'IA Santé',        'ville' => 'Paris'],
    ['nom' => 'PaySecure',      'secteur' => 'Paiement',        'ville' => 'Nantes'],
    ['nom' => 'InsurBot',       'secteur' => 'Assurance',       'ville' => 'Lyon'],
    ['nom' => 'WaterTech',      'secteur' => 'Eau',             'ville' => 'Montpellier'],
    ['nom' => 'SolarPeak',      'secteur' => 'Énergie solaire', 'ville' => 'Perpignan'],
    ['nom' => 'CinemAI',        'secteur' => 'Cinéma',          'ville' => 'Paris'],
    ['nom' => 'PharmaLink',     'secteur' => 'Pharmacie',       'ville' => 'Strasbourg'],
    ['nom' => 'NetBridge',      'secteur' => 'Télécoms',        'ville' => 'Paris'],
    ['nom' => 'DevOpsHero',     'secteur' => 'DevOps',          'ville' => 'Bordeaux'],
    ['nom' => 'UrbanMove',      'secteur' => 'Mobilité',        'ville' => 'Rennes'],
    ['nom' => 'BlockVault',     'secteur' => 'Blockchain',      'ville' => 'Paris'],
    ['nom' => 'AIFactory',      'secteur' => 'Intelligence IA', 'ville' => 'Sophia Antipolis'],
    ['nom' => 'GreenBuild',     'secteur' => 'Construction',    'ville' => 'Tours'],
    ['nom' => 'SportTech',      'secteur' => 'Sport',           'ville' => 'Paris'],
    ['nom' => 'AudioWave',      'secteur' => 'Audio',           'ville' => 'Nantes'],
    ['nom' => 'MarketDash',     'secteur' => 'Marketing',       'ville' => 'Lille'],
    ['nom' => 'CodeAcademy',    'secteur' => 'Formation',       'ville' => 'Paris'],
    ['nom' => 'VisionLab',      'secteur' => 'Vision par ordi', 'ville' => 'Grenoble'],
    ['nom' => 'EventPro',       'secteur' => 'Événementiel',    'ville' => 'Cannes'],
    ['nom' => 'NanoMat',        'secteur' => 'Matériaux',       'ville' => 'Bordeaux'],
    ['nom' => 'CryptoNet',      'secteur' => 'Cryptographie',   'ville' => 'Paris'],
    ['nom' => 'HotelSmart',     'secteur' => 'Hôtellerie',      'ville' => 'Monaco'],
    ['nom' => 'SpaceLink',      'secteur' => 'Aérospatial',     'ville' => 'Toulouse'],
    ['nom' => 'MusicStream',    'secteur' => 'Streaming',       'ville' => 'Paris'],
    ['nom' => 'RecycloBot',     'secteur' => 'Recyclage',       'ville' => 'Strasbourg'],
    ['nom' => 'QuantumSoft',    'secteur' => 'Quantique',       'ville' => 'Saclay'],
    ['nom' => 'FintechPay',     'secteur' => 'Fintech',         'ville' => 'Paris'],
];


// ─────────────────────────────────────────────
// 2. PARAMÈTRES DE PAGINATION
// ─────────────────────────────────────────────

/**
 * Nombre d'entreprises affichées par page.
 * Le workshop demande 10 par page.
 */
const ITEMS_PER_PAGE = 10;

/*
 * count() retourne le nombre total d'éléments dans le tableau.
 * ceil() arrondit au supérieur pour avoir la bonne dernière page
 * ex : 50 entreprises / 10 par page = 5 pages (exact)
 * ex : 53 entreprises / 10 par page = ceil(5.3) = 6 pages
 */
$totalItems = count($entreprises);
$totalPages = (int) ceil($totalItems / ITEMS_PER_PAGE);


// ─────────────────────────────────────────────
// 3. RÉCUPÉRATION ET SÉCURISATION DE LA PAGE
// ─────────────────────────────────────────────

/*
 * $_GET['page'] contient la valeur du paramètre "page" dans l'URL.
 * ex : http://localhost/pagination.php?page=3 → $_GET['page'] = "3"
 *
 * Sécurisation :
 *   - isset() : vérifie que le paramètre existe
 *   - is_numeric() : vérifie que c'est un nombre (pas "abc" ou "<script>")
 *   - (int) : cast en entier (supprime les décimales et les espaces)
 *   - max(1, ...) : garantit un minimum de 1 (pas de page 0 ou négative)
 *   - min($totalPages, ...) : garantit qu'on ne dépasse pas la dernière page
 */
$page = isset($_GET['page']) && is_numeric($_GET['page'])
    ? (int) $_GET['page']
    : 1;

// Bornes de sécurité
$page = max(1, min($page, $totalPages));


// ─────────────────────────────────────────────
// 4. CALCUL DE L'OFFSET ET DÉCOUPAGE DU TABLEAU
// ─────────────────────────────────────────────

/*
 * L'offset est l'index de départ dans le tableau global.
 * Page 1 → offset 0  (éléments 0 à 9)
 * Page 2 → offset 10 (éléments 10 à 19)
 * Page 3 → offset 20 (éléments 20 à 29)
 * etc.
 */
$offset = ($page - 1) * ITEMS_PER_PAGE;

/*
 * array_slice($tableau, $debut, $longueur) extrait une portion du tableau.
 * $offset = index de début
 * ITEMS_PER_PAGE = nombre d'éléments à extraire
 * Le tableau original $entreprises n'est PAS modifié.
 */
$currentItems = array_slice($entreprises, $offset, ITEMS_PER_PAGE);

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des Entreprises – Page <?= $page ?></title>
    <link rel="stylesheet" href="css/pagination.css">
</head>
<body>

<h1>🏢 Liste des Entreprises Partenaires</h1>
<p class="subtitle">
    Exercice 2 – Workshop PHP | Pagination dynamique<br>
    <?= $totalItems ?> entreprises au total –
    Page <strong><?= $page ?></strong> / <?= $totalPages ?>
</p>

<!-- ─────────────────────────────────────────────
     5. AFFICHAGE DU TABLEAU
     ─────────────────────────────────────────────
     htmlspecialchars() est appliqué sur chaque donnée affichée
     pour prévenir les attaques XSS.
     ENT_QUOTES convertit aussi les guillemets simples et doubles.
     'UTF-8' garantit le bon traitement des caractères accentués.
-->
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Nom de l'entreprise</th>
            <th>Secteur d'activité</th>
            <th>Ville</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($currentItems as $index => $entreprise): ?>
        <tr>
            <!-- Numéro de ligne globale (ex: page 2 commence à 11) -->
            <td class="row-num"><?= $offset + $index + 1 ?></td>

            <!-- htmlspecialchars protège contre XSS -->
            <td><?= htmlspecialchars($entreprise['nom'],     ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($entreprise['secteur'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($entreprise['ville'],   ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>


<!-- ─────────────────────────────────────────────
     6. NAVIGATION ENTRE LES PAGES
     ─────────────────────────────────────────────
     Chaque lien transmet le numéro de page via le paramètre GET "page".
     ex: ?page=2, ?page=3 …
     On désactive "Précédent" à la page 1 et "Suivant" à la dernière page.
-->
<nav class="nav" aria-label="Pagination">

    <!-- Première page -->
    <a href="?page=1" <?= $page <= 1 ? 'class="disabled"' : '' ?>>«</a>

    <!-- Précédent -->
    <a href="?page=<?= $page - 1 ?>" <?= $page <= 1 ? 'class="disabled"' : '' ?>>
        ← Précédent
    </a>

    <?php
    /*
     * Afficher les numéros de page.
     * La page courante est mise en évidence (classe "current").
     * On affiche max 5 pages autour de la page courante pour ne pas surcharger.
     */
    $range = 2; // Pages avant et après la page courante à afficher
    for ($i = 1; $i <= $totalPages; $i++):
        // Afficher seulement les pages proches de la courante
        if ($i === 1 || $i === $totalPages || abs($i - $page) <= $range):
    ?>
        <?php if ($i === $page): ?>
            <span class="current"><?= $i ?></span>
        <?php else: ?>
            <a href="?page=<?= $i ?>"><?= $i ?></a>
        <?php endif; ?>
    <?php
        elseif (abs($i - $page) === $range + 1):
            echo '<span>…</span>'; // Ellipsis
        endif;
    endfor;
    ?>

    <!-- Suivant -->
    <a href="?page=<?= $page + 1 ?>" <?= $page >= $totalPages ? 'class="disabled"' : '' ?>>
        Suivant →
    </a>

    <!-- Dernière page -->
    <a href="?page=<?= $totalPages ?>" <?= $page >= $totalPages ? 'class="disabled"' : '' ?>>»</a>

</nav>

<p class="pag-info">
    Affichage des entreprises <?= $offset + 1 ?> à <?= min($offset + ITEMS_PER_PAGE, $totalItems) ?>
    sur <?= $totalItems ?> au total
</p>

</body>
</html>
