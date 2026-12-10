<?php
/**
 * Header commun - Chargé en premier sur chaque page
 */
session_start();
require_once __DIR__ . '/../config/database.php';
startSecureSession();

// Page actuelle pour le menu actif
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$selectedPageId = getSelectedPageId(getDBConnection());

// Compter les messages non lus
$unreadCount = 0;
if (isLoggedIn()) {
    $pdo = getDBConnection();
    $unreadCount = (int)$pdo->query("SELECT COUNT(*) FROM messages WHERE direction = 'inbound' AND is_read = 0")->fetchColumn();
    // Sélectionner la page si spécifiée en GET
    if (isset($_GET['page_id'])) {
        $_SESSION['selected_page_id'] = (int)$_GET['page_id'];
        $selectedPageId = $_SESSION['selected_page_id'];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? clean($pageTitle) . ' - ' : ''; ?><?php echo APP_NAME; ?></title>

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
</head>
<body>
    <!-- Sidebar Navigation -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <i class="fas fa-share-nodes"></i>
                <span class="logo-text">SocialManager</span>
            </div>
            <button class="sidebar-toggle" id="sidebarToggle" title="Réduire le menu">
                <i class="fas fa-chevron-left"></i>
            </button>
        </div>

        <nav class="sidebar-nav">
            <ul>
                <li class="nav-section">
                    <span class="nav-section-title">Principal</span>
                </li>
                <li>
                    <a href="<?php echo BASE_URL; ?>/pages/dashboard.php" class="nav-link <?php echo $currentPage === 'dashboard' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-pie"></i>
                        <span class="nav-label">Tableau de bord</span>
                    </a>
                </li>
                <li>
                    <a href="<?php echo BASE_URL; ?>/pages/calendar.php" class="nav-link <?php echo $currentPage === 'calendar' ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-alt"></i>
                        <span class="nav-label">Calendrier</span>
                    </a>
                </li>
                <li>
                    <a href="<?php echo BASE_URL; ?>/pages/publish.php" class="nav-link <?php echo $currentPage === 'publish' ? 'active' : ''; ?>">
                        <i class="fas fa-paper-plane"></i>
                        <span class="nav-label">Publications</span>
                    </a>
                </li>

                <li class="nav-section">
                    <span class="nav-section-title">Analyse</span>
                </li>
                <li>
                    <a href="<?php echo BASE_URL; ?>/pages/statistics.php" class="nav-link <?php echo $currentPage === 'statistics' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-line"></i>
                        <span class="nav-label">Statistiques</span>
                    </a>
                </li>
                <li>
                    <a href="<?php echo BASE_URL; ?>/pages/reports.php" class="nav-link <?php echo $currentPage === 'reports' ? 'active' : ''; ?>">
                        <i class="fas fa-file-chart-line fa-file-lines"></i>
                        <span class="nav-label">Rapports</span>
                    </a>
                </li>

                <li class="nav-section">
                    <span class="nav-section-title">Gestion</span>
                </li>
                <li>
                    <a href="<?php echo BASE_URL; ?>/pages/messages.php" class="nav-link <?php echo $currentPage === 'messages' ? 'active' : ''; ?>">
                        <i class="fas fa-comments"></i>
                        <span class="nav-label">Messages</span>
                        <?php if ($unreadCount > 0): ?>
                            <span class="badge badge-danger"><?php echo $unreadCount; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo BASE_URL; ?>/pages/comments.php" class="nav-link <?php echo $currentPage === 'comments' ? 'active' : ''; ?>">
                        <i class="fas fa-comment-dots"></i>
                        <span class="nav-label">Commentaires</span>
                    </a>
                </li>
                <li>
                    <a href="<?php echo BASE_URL; ?>/pages/content-library.php" class="nav-link <?php echo $currentPage === 'content-library' ? 'active' : ''; ?>">
                        <i class="fas fa-folder-open"></i>
                        <span class="nav-label">Bibliothèque</span>
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Page Selector -->
        <div class="sidebar-footer">
            <div class="page-selector">
                <label class="page-selector-label">Page active</label>
                <select id="pageSelector" class="page-select" onchange="changePage(this.value)">
                    <?php
                    $pages = getActivePages(getDBConnection());
                    foreach ($pages as $page):
                    ?>
                        <option value="<?php echo $page['id']; ?>" <?php echo ($selectedPageId == $page['id']) ? 'selected' : ''; ?>>
                            <?php echo clean($page['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </aside>

    <!-- Main Content Area -->
    <main class="main-content" id="mainContent">
        <!-- Top Bar -->
        <header class="topbar">
            <div class="topbar-left">
                <button class="mobile-menu-btn" id="mobileMenuBtn">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="page-title"><?php echo isset($pageTitle) ? clean($pageTitle) : 'Tableau de bord'; ?></h1>
            </div>
            <div class="topbar-right">
                <div class="topbar-search">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="Rechercher..." class="search-input">
                </div>
                <div class="topbar-notifications">
                    <button class="notification-btn" id="notifBtn">
                        <i class="fas fa-bell"></i>
                        <?php if ($unreadCount > 0): ?>
                            <span class="notification-dot"></span>
                        <?php endif; ?>
                    </button>
                </div>
                <div class="topbar-user">
                    <div class="user-avatar">
                        <?php if (isLoggedIn() && !empty($_SESSION['user_name'])): ?>
                            <?php echo strtoupper(mb_substr($_SESSION['user_name'], 0, 1)); ?>
                        <?php else: ?>
                            <i class="fas fa-user"></i>
                        <?php endif; ?>
                    </div>
                    <span class="user-name"><?php echo isLoggedIn() ? clean($_SESSION['user_name'] ?? 'Admin') : 'Connexion'; ?></span>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <div class="content-wrapper">