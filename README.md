# Social Media Manager v1.0

Plateforme de gestion centralisée des pages Facebook (et autres réseaux sociaux).

## Fonctionnalités

- **Tableau de bord** : Vue d'ensemble avec KPIs et graphiques en temps réel
- **Calendrier éditorial** : Planification visuelle des publications
- **Statistiques** : Suivi de l'engagement, portée, croissance des abonnés
- **Messages** : Gestion centralisée des conversations
- **Commentaires** : Modération et réponse aux commentaires
- **Rapports** : Génération de rapports de performance
- **Bibliothèque** : Gestion des contenus réutilisables (visuels, textes, templates)
- **Publications** : Création et planification de contenus

## Installation sur WAMP

### Prérequis
- WAMP Server (Apache 2.4+, PHP 7.4+, MySQL 5.7+ / MariaDB 10.3+)
- Navigateur moderne (Chrome, Firefox, Edge)

### Étapes d'installation

1. **Décompresser** le dossier `social-media-manager` dans le répertoire `www` de WAMP :
   ```
   C:\wamp64\www\social-media-manager\
   ```

2. **Importer la base de données** :
   - Ouvrir phpMyAdmin : `http://localhost/phpmyadmin`
   - Aller dans l'onglet "Importer"
   - Sélectionner le fichier `database/schema.sql`
   - Cliquer sur "Exécuter"
   - La base `social_media_manager` sera créée avec les données d'exemple

3. **Vérifier la configuration** :
   - Ouvrir le fichier `config/database.php`
   - Les valeurs par défaut WAMP sont pré-configurées :
     - Hôte : `localhost`
     - Utilisateur : `root`
     - Mot de passe : (vide)
   - Si votre WAMP utilise un mot de passe, modifiez `DB_PASS`

4. **Accéder à l'application** :
   - Ouvrir votre navigateur : `http://localhost/social-media-manager/`
   - Pour la démo, cliquez sur "Accès démo rapide"
   - Identifiants de connexion :
     - Email : `admin@socialmanager.com`
     - Mot de passe : `password`

## Structure du projet

```
social-media-manager/
├── index.php                  # Point d'entrée principal
├── config/
│   └── database.php           # Configuration DB et fonctions utilitaires
├── database/
│   └── schema.sql             # Schéma de base de données
├── includes/
│   ├── header.php             # En-tête commun (sidebar + topbar)
│   └── footer.php             # Pied de page commun (JS global)
├── pages/
│   ├── login.php              # Page de connexion
│   ├── dashboard.php          # Tableau de bord
│   ├── calendar.php           # Calendrier éditorial
│   ├── statistics.php         # Statistiques détaillées
│   ├── messages.php           # Gestion des messages
│   ├── comments.php           # Gestion des commentaires
│   ├── reports.php            # Rapports de performance
│   ├── content-library.php    # Bibliothèque de contenus
│   └── publish.php            # Gestion des publications
├── api/
│   ├── mark-read.php          # API: marquer messages comme lus
│   ├── reply-comment.php      # API: répondre à un commentaire
│   └── add-content.php        # API: ajouter un contenu
└── assets/
    ├── css/
    │   └── style.css          # Styles principaux
    ├── js/
    │   ├── calendar.js        # JS du calendrier
    │   └── statistics.js      # JS des statistiques
    └── uploads/               # Répertoire des fichiers uploadés
```

## Comptes de démonstration

| Utilisateur    | Email                        | Mot de passe | Rôle    |
|----------------|------------------------------|-------------|---------|
| Administrateur | admin@socialmanager.com      | password    | admin   |
| Marie Dupont   | marie@socialmanager.com      | password    | editor  |
| Jean Martin    | jean@socialmanager.com       | password    | editor  |

## Pages Facebook de démonstration

- **Mon Boutique Mode** (15 570 fans)
- **Café du Coin** (9 165 fans)
- **TechZone France** (33 780 fans)

## Technologies utilisées

- **Backend** : PHP 7.4+ (PDO)
- **Base de données** : MySQL / MariaDB
- **Frontend** : HTML5, CSS3, JavaScript vanilla
- **Graphiques** : Chart.js 4.4
- **Icônes** : Font Awesome 6.5
- **Polices** : Inter (Google Fonts)

## Configuration de l'API Facebook

Pour connecter de vraies pages Facebook :
1. Créer une application sur [Facebook Developers](https://developers.facebook.com/)
2. Configurer les permissions : `pages_manage_posts`, `pages_read_engagement`, `pages_messaging`
3. Modifier `FB_APP_ID` et `FB_APP_SECRET` dans `config/database.php`
4. Ajouter le token d'accès de chaque page dans la table `fb_pages`

## Licence

Projet éducatif - Usage local uniquement.