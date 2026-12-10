<?php
/**
 * Configuration de la base de données
 * Modifiez ces valeurs selon votre installation WAMP
 */

// ===== CONFIGURATION WAMP =====
define('DB_HOST', 'localhost');
define('DB_NAME', 'social_media_manager');
define('DB_USER', 'root');       // Utilisateur par défaut WAMP
define('DB_PASS', '');            // Mot de passe par défaut WAMP (vide)
define('DB_CHARSET', 'utf8mb4');

// ===== CONFIGURATION APPLICATION =====
define('APP_NAME', 'Social Media Manager');
define('APP_VERSION', '1.0.0');
define('BASE_URL', '/social-media-manager'); // Chemin depuis la racine WAMP

// ===== CONFIGURATION FACEBOOK API =====
define('FB_APP_ID', 'VOTRE_APP_ID');
define('FB_APP_SECRET', 'VOTRE_APP_SECRET');
define('FB_GRAPH_VERSION', 'v19.0');

// ===== CONFIGURATION FICHIERS =====
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024); // 10 Mo
define('ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'video/mp4']);

// ===== TIMEZONE =====
date_default_timezone_set('Europe/Paris');

// ===== CONNEXION PDO =====
function getDBConnection() {
    static $pdo = null;

    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die("Erreur de connexion à la base de données : " . $e->getMessage() .
                "<br><br>Vérifiez votre configuration dans <code>config/database.php</code>");
        }
    }

    return $pdo;
}

// ===== FONCTIONS UTILITAIRES =====

/**
 * Démarrer une session sécurisée
 */
function startSecureSession() {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', 1);
        ini_set('session.use_only_cookies', 1);
        session_start();
    }
}

/**
 * Vérifier si l'utilisateur est connecté
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Rediriger si non connecté
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/pages/login.php');
        exit;
    }
}

/**
 * Formater un nombre avec séparateurs français
 */
function formatNumber($number) {
    return number_format($number, 0, ',', ' ');
}

/**
 * Formater un pourcentage
 */
function formatPercent($number) {
    return number_format($number, 2, ',', ' ') . '%';
}

/**
 * Calculer la variation entre deux valeurs
 */
function getVariation($current, $previous) {
    if ($previous == 0) return 0;
    return (($current - $previous) / $previous) * 100;
}

/**
 * Obtenir le nom du jour en français
 */
function getFrenchDay($date) {
    $days = ['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'];
    return $days[date('w', strtotime($date))];
}

/**
 * Obtenir le nom du mois en français
 */
function getFrenchMonth($month) {
    $months = [
        1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
        5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
        9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
    ];
    return $months[(int)$month];
}

/**
 * Obtenir la couleur selon le sentiment
 */
function getSentimentColor($sentiment) {
    return match($sentiment) {
        'positive' => '#10b981',
        'negative' => '#ef4444',
        default    => '#f59e0b'
    };
}

/**
 * Obtenir la couleur du statut de publication
 */
function getStatusColor($status) {
    return match($status) {
        'published'  => '#10b981',
        'scheduled'  => '#3b82f6',
        'publishing' => '#f59e0b',
        'draft'      => '#6b7280',
        'failed'     => '#ef4444',
        default      => '#6b7280'
    };
}

/**
 * Obtenir le label du statut en français
 */
function getStatusLabel($status) {
    return match($status) {
        'published'  => 'Publié',
        'scheduled'  => 'Planifié',
        'publishing' => 'En cours',
        'draft'      => 'Brouillon',
        'failed'     => 'Échoué',
        default      => $status
    };
}

/**
 * Obtenir le label du type de publication
 */
function getTypeLabel($type) {
    return match($type) {
        'post'     => 'Publication',
        'story'    => 'Story',
        'reel'     => 'Reel',
        'carousel' => 'Carrousel',
        default    => $type
    };
}

/**
 * Nettoyer les données pour éviter les XSS
 */
function clean($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Obtenir le temps relatif (ex: "il y a 2h")
 */
function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    if ($diff->y > 0) return $diff->y . ' an' . ($diff->y > 1 ? 's' : '');
    if ($diff->m > 0) return $diff->m . ' mois';
    if ($diff->d > 0) return $diff->d . ' j';
    if ($diff->h > 0) return $diff->h . 'h';
    if ($diff->i > 0) return $diff->i . ' min';
    return 'à l\'instant';
}

/**
 * Obtenir les pages actives
 */
function getActivePages($pdo) {
    $stmt = $pdo->query("SELECT * FROM fb_pages WHERE is_active = 1 ORDER BY name");
    return $stmt->fetchAll();
}

/**
 * Obtenir l'ID de la page sélectionnée (depuis session ou première page)
 */
function getSelectedPageId($pdo) {
    if (isset($_SESSION['selected_page_id'])) {
        return (int)$_SESSION['selected_page_id'];
    }
    $pages = getActivePages($pdo);
    if (!empty($pages)) {
        return (int)$pages[0]['id'];
    }
    return null;
}