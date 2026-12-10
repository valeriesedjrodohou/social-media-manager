<?php
/**
 * Point d'entrée principal
 * Redirige vers le tableau de bord
 */
session_start();

// Simuler une connexion auto pour la démo
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['user_name'] = 'Administrateur';
    $_SESSION['user_role'] = 'admin';
}

// Si pas de page sélectionnée, choisir la première active
if (!isset($_SESSION['selected_page_id'])) {
    header('Location: pages/dashboard.php');
    exit;
}

header('Location: pages/dashboard.php');
exit;