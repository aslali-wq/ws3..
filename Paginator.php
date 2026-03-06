<?php
/**
 * Paginator.php — Exercice / Livrable 4 : Pagination avec POO
 *
 * La classe Paginator encapsule toute la logique de pagination :
 *   - Calcul de l'offset
 *   - Extraction des items de la page courante
 *   - Génération des liens de navigation HTML
 *
 * Elle peut fonctionner avec n'importe quel tableau PHP (sans SQL).
 *
 * Déploiement :
 *   - Placer ce fichier dans /var/www/html/
 *   - Accéder via http://localhost/Paginator.php
 */


// ═══════════════════════════════════════════════════════════════
// CLASSE PAGINATOR
// ═══════════════════════════════════════════════════════════════

class Paginator
{
    // ─── Attributs privés ────────────────────────────────────────

    /** @var array Tableau complet des données à paginer */
    private array $items;

    /** @var int Nombre d'items par page */
    private int $perPage;

    /** @var int Page courante (lue et sécurisée depuis $_GET) */
    private int $currentPage;

    /** @var int Nombre total de pages (calculé dans le constructeur) */
    private int $totalPages;


    // ─── Constructeur ────────────────────────────────────────────

    /**
     * @param array $items   Tableau complet des données à paginer
     * @param int   $perPage Nombre d'items par page (défaut : 10)
     */
    public function __construct(array $items, int $perPage = 10)
    {
        $this->items   = $items;
        $this->perPage = $perPage;

        // Calcul du nombre total de pages
        // ceil() : arrondit au supérieur (ex: 53/10 = 5.3 → 6 pages)
        $this->totalPages = (int) ceil(count($items) / $perPage);

        // Lecture et sécurisation de la page courante depuis l'URL
        // On appelle la méthode privée dédiée
        $this->currentPage = $this->readCurrentPage();
    }


    // ─── Méthodes publiques ──────────────────────────────────────

    /**
     * getCurrentPageItems() — Retourne les items de la page courante.
     *
     * Utilise array_slice() pour extraire la tranche du tableau correspondante.
     *
     * @return array Sous-tableau des items de la page
     */
    public function getCurrentPageItems(): array
    {
        // Calcul de l'index de départ (offset)
        // Page 1 → 0, Page 2 → 10, Page 3 → 20, etc.
        $start = ($this->currentPage - 1) * $this->perPage;

        // array_slice($tableau, $debut, $longueur) extrait la tranche
        return array_slice($this->items, $start, $this->perPage);
    }


    /**
     * getTotalPages() — Retourne le nombre total de pages.
     *
     * Getter permettant d'accéder à l'attribut privé $totalPages.
     *
     * @return int
     */
    public function getTotalPages(): int
    {
        return $this->totalPages;
    }


    /**
     * getCurrentPage() — Retourne la page courante.
     *
     * @return int
     */
    public function getCurrentPage(): int
    {
        return $this->currentPage;
    }


    /**
     * getOffset() — Retourne l'offset (index de départ) de la page courante.
     *
     * Utile pour afficher "Affichage 11 à 20 sur 50".
     *
     * @return int
     */
    public function getOffset(): int
    {
        return ($this->currentPage - 1) * $this->perPage;
    }


    /**
     * getLastItemIndex() — Retourne l'index du dernier item de la page courante.
     *
     * @return int
     */
    public function getLastItemIndex(): int
    {
        return min($this->getOffset() + $this->perPage, count($this->items));
    }


    /**
     * renderLinks() — Génère et affiche le HTML des liens de navigation.
     *
     * Affiche : « Précédent  1 2 [3] 4 5  Suivant »
     * La page courante est mise en gras/surbrillance.
     * Les boutons Précédent/Suivant sont désactivés aux extrémités.
     *
     * @param string $paramName Nom du paramètre GET (défaut : 'page')
     */
    public function renderLinks(string $paramName = 'page'): void
    {
        $cur   = $this->currentPage;
        $total = $this->totalPages;

        echo '<nav class="pagination" aria-label="Navigation pages">';

        // ── Bouton "Précédent" ──
        if ($cur > 1) {
            echo '<a href="?' . $paramName . '=' . ($cur - 1) . '">← Précédent</a>';
        } else {
            echo '<span class="disabled">← Précédent</span>';
        }

        // ── Numéros de pages avec ellipsis ──
        for ($i = 1; $i <= $total; $i++) {
            // Afficher seulement : première, dernière, et les 2 autour de la courante
            if ($i === 1 || $i === $total || abs($i - $cur) <= 2) {
                if ($i === $cur) {
                    // Page courante : mise en évidence
                    echo '<strong class="current">' . $i . '</strong>';
                } else {
                    echo '<a href="?' . $paramName . '=' . $i . '">' . $i . '</a>';
                }
            } elseif (abs($i - $cur) === 3) {
                // Ellipsis entre les blocs
                echo '<span>…</span>';
            }
        }

        // ── Bouton "Suivant" ──
        if ($cur < $total) {
            echo '<a href="?' . $paramName . '=' . ($cur + 1) . '">Suivant →</a>';
        } else {
            echo '<span class="disabled">Suivant →</span>';
        }

        echo '</nav>';
    }


    // ─── Méthode privée ─────────────────────────────────────────

    /**
     * readCurrentPage() — Lit et sécurise la page depuis $_GET.
     *
     * Méthode private : logique interne, pas accessible de l'extérieur.
     *
     * Règles de sécurité :
     *   - isset() : paramètre présent ?
     *   - is_numeric() : valeur numérique ? (protège contre "abc" ou "<script>")
     *   - (int) cast : supprime les décimales
     *   - max(1, ...) : page minimum = 1
     *   - min($totalPages, ...) : page maximum = dernière page
     *
     * @return int Page courante sécurisée
     */
    private function readCurrentPage(): int
    {
        if (!isset($_GET['page']) || !is_numeric($_GET['page'])) {
            return 1; // Page par défaut
        }

        $page = (int) $_GET['page'];
        return max(1, min($page, $this->totalPages));
    }
}


// ═══════════════════════════════════════════════════════════════
// FONCTION validateInput() — Exercice 3
// ═══════════════════════════════════════════════════════════════

/**
 * validateInput() — Valide et sécurise une entrée utilisateur.
 *
 * Étapes :
 *   1. trim() : supprime les espaces avant/après
 *   2. htmlspecialchars() : échappe les chars HTML (anti-XSS)
 *   3. preg_match() : valide le format avec une regex
 *
 * @param string $input       Donnée brute à sécuriser
 * @param string $pattern     Regex de validation (défaut : alphanumérique + espaces)
 * @param bool   $dieOnError  Si true, arrête le script en cas d'erreur
 * @return string Donnée nettoyée et échappée
 */
function validateInput(
    string $input,
    string $pattern = '/^[a-zA-Z0-9\s\-_\.]+$/u',
    bool   $dieOnError = true
): string {
    // Étape 1 : supprimer les espaces inutiles
    $input = trim($input);

    // Étape 2 : échapper les caractères HTML spéciaux
    // ENT_QUOTES : échappe aussi les guillemets simples (')
    // 'UTF-8'    : encodage correct pour les accents
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');

    // Étape 3 : vérifier le format avec une regex
    // preg_match retourne 1 si match, 0 sinon, false en cas d'erreur
    if ($input !== '' && !preg_match($pattern, $input)) {
        if ($dieOnError) {
            die('Entrée invalide : caractères non autorisés détectés.');
        }
        return ''; // Retourner vide si on ne veut pas mourir
    }

    return $input;
}


// ═══════════════════════════════════════════════════════════════
// DONNÉES EXEMPLE — 50 entreprises
// ═══════════════════════════════════════════════════════════════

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


// ═══════════════════════════════════════════════════════════════
// UTILISATION
// ═══════════════════════════════════════════════════════════════

/*
 * On instancie le Paginator avec le tableau complet et 10 items par page.
 * Le constructeur lit automatiquement $_GET['page'] et le sécurise.
 */
$paginator = new Paginator($entreprises, 10);

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paginator POO – Page <?= $paginator->getCurrentPage() ?></title>
    <style>
            body { font-family: 'Segoe UI', Arial; background: #3A6EA5; color: #000000;
                margin: 0; padding: 2rem; }

            h1   { color: #0A246A; }

            .sub { color: #555555; font-size: 0.88rem; margin-bottom: 1.5rem; }

            table { border-collapse: collapse; width: 100%; max-width: 820px;
                    background: #ECE9D8; border-radius: 10px; overflow: hidden; }

            th    { background: #5A8BD6; color: #FFFFFF; padding: 0.75rem 1rem; text-align: left; }

            td    { padding: 0.65rem 1rem; border-bottom: 1px solid #7F9DB9; }

            tr:last-child td { border-bottom: none; }

            tr:hover td { background: #EAF3FF; }

            .rn   { color: #666666; text-align: right; }

            .pagination { display: flex; gap: 0.5rem; margin-top: 1.5rem;
                        flex-wrap: wrap; align-items: center; }

            .pagination a, .pagination span, .pagination strong {
                padding: 0.4rem 0.75rem; border-radius: 5px; text-decoration: none;
                font-size: 0.9rem; background: #D6E3F3; color: #000000;
                border: 1px solid #7F9DB9;
            }

            .pagination a:hover { background: #C7DCF7; color: #000000; }

            .pagination strong.current { background: #3A6EA5; color: #FFFFFF; font-weight: 700; }

            .pagination .disabled { opacity: 0.35; cursor: default; }

            .info { font-size: 0.83rem; color: #555555; margin-top: 0.7rem; }

            code  { background: #D6E3F3; padding: 0.15rem 0.4rem; border-radius: 3px;
                    font-size: 0.82rem; color: #0A246A; }
    </style>
</head>
<body>

<h1>🏢 Entreprises – Classe Paginator (POO)</h1>
<p class="sub">
    Livrable 4 – Workshop PHP |
    Page <strong><?= $paginator->getCurrentPage() ?></strong> /
    <?= $paginator->getTotalPages() ?> |
    <?= count($entreprises) ?> entreprises
</p>

<!-- Tableau des entreprises de la page courante -->
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Nom</th>
            <th>Secteur d'activité</th>
            <th>Ville</th>
        </tr>
    </thead>
    <tbody>
        <?php
        /*
         * getCurrentPageItems() retourne le sous-tableau des items de la page.
         * On itère dessus avec foreach.
         * htmlspecialchars() est appliqué sur chaque cellule affichée (anti-XSS).
         */
        foreach ($paginator->getCurrentPageItems() as $index => $e):
            $globalNum = $paginator->getOffset() + $index + 1;
        ?>
        <tr>
            <td class="rn"><?= $globalNum ?></td>
            <td><?= htmlspecialchars($e['nom'],     ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($e['secteur'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($e['ville'],   ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!--
    renderLinks() génère automatiquement les liens de navigation.
    On n'a pas à recalculer manuellement les numéros de page.
-->
<?php $paginator->renderLinks(); ?>

<p class="info">
    Affichage <?= $paginator->getOffset() + 1 ?> – <?= $paginator->getLastItemIndex() ?>
    sur <?= count($entreprises) ?> |
    Classe : <code>Paginator</code> |
    Méthodes : <code>getCurrentPageItems()</code> <code>renderLinks()</code>
</p>

</body>
</html>
