-- ============================================
-- Social Media Manager - Base de données
-- Compatible WAMP (MySQL 5.7+ / MariaDB 10.3+)
-- ============================================

CREATE DATABASE IF NOT EXISTS social_media_manager
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE social_media_manager;

-- --------------------------------------------
-- Table des pages Facebook gérées
-- --------------------------------------------
CREATE TABLE IF NOT EXISTS fb_pages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  fb_page_id VARCHAR(100) NOT NULL,
  access_token TEXT,
  category VARCHAR(150),
  fans_count INT DEFAULT 0,
  profile_picture VARCHAR(500),
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- --------------------------------------------
-- Catégories de contenu
-- --------------------------------------------
CREATE TABLE IF NOT EXISTS content_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  color VARCHAR(7) DEFAULT '#3b82f6',
  icon VARCHAR(50),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- --------------------------------------------
-- Bibliothèque de contenus (visuels, textes, templates)
-- --------------------------------------------
CREATE TABLE IF NOT EXISTS content_library (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  type ENUM('image', 'video', 'text', 'template') NOT NULL,
  category_id INT,
  file_path VARCHAR(500),
  thumbnail_path VARCHAR(500),
  content_text TEXT,
  tags VARCHAR(500),
  is_template TINYINT(1) DEFAULT 0,
  template_data JSON,
  file_size INT DEFAULT 0,
  created_by INT DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES content_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- --------------------------------------------
-- Publications planifiées et publiées
-- --------------------------------------------
CREATE TABLE IF NOT EXISTS publications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  page_id INT NOT NULL,
  content_library_id INT,
  type ENUM('post', 'story', 'reel', 'carousel') DEFAULT 'post',
  content_text TEXT NOT NULL,
  media_paths JSON,
  scheduled_at DATETIME,
  published_at DATETIME,
  status ENUM('draft', 'scheduled', 'publishing', 'published', 'failed') DEFAULT 'draft',
  fb_post_id VARCHAR(100),
  category_id INT,
  priority ENUM('low', 'normal', 'high') DEFAULT 'normal',
  created_by INT DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (page_id) REFERENCES fb_pages(id) ON DELETE CASCADE,
  FOREIGN KEY (content_library_id) REFERENCES content_library(id) ON DELETE SET NULL,
  FOREIGN KEY (category_id) REFERENCES content_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- --------------------------------------------
-- Statistiques quotidiennes par page
-- --------------------------------------------
CREATE TABLE IF NOT EXISTS page_stats (
  id INT AUTO_INCREMENT PRIMARY KEY,
  page_id INT NOT NULL,
  stat_date DATE NOT NULL,
  fans_total INT DEFAULT 0,
  fans_new INT DEFAULT 0,
  reach INT DEFAULT 0,
  impressions INT DEFAULT 0,
  engagement INT DEFAULT 0,
  engagement_rate DECIMAL(5,2) DEFAULT 0.00,
  likes INT DEFAULT 0,
  comments INT DEFAULT 0,
  shares INT DEFAULT 0,
  clicks INT DEFAULT 0,
  UNIQUE KEY unique_page_date (page_id, stat_date),
  FOREIGN KEY (page_id) REFERENCES fb_pages(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------
-- Messages reçus (inbox)
-- --------------------------------------------
CREATE TABLE IF NOT EXISTS messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  page_id INT NOT NULL,
  sender_id VARCHAR(100),
  sender_name VARCHAR(255),
  sender_avatar VARCHAR(500),
  message_text TEXT,
  attachment_url VARCHAR(500),
  direction ENUM('inbound', 'outbound') DEFAULT 'inbound',
  is_read TINYINT(1) DEFAULT 0,
  fb_message_id VARCHAR(100),
  fb_conversation_id VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (page_id) REFERENCES fb_pages(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------
-- Commentaires sur les publications
-- --------------------------------------------
CREATE TABLE IF NOT EXISTS comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  publication_id INT NOT NULL,
  page_id INT NOT NULL,
  fb_comment_id VARCHAR(100),
  author_name VARCHAR(255),
  author_avatar VARCHAR(500),
  comment_text TEXT NOT NULL,
  like_count INT DEFAULT 0,
  is_replied TINYINT(1) DEFAULT 0,
  reply_text TEXT,
  replied_at DATETIME,
  sentiment ENUM('positive', 'neutral', 'negative') DEFAULT 'neutral',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (publication_id) REFERENCES publications(id) ON DELETE CASCADE,
  FOREIGN KEY (page_id) REFERENCES fb_pages(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------
-- Rapports de performance
-- --------------------------------------------
CREATE TABLE IF NOT EXISTS reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  page_id INT NOT NULL,
  period_start DATE NOT NULL,
  period_end DATE NOT NULL,
  type ENUM('weekly', 'monthly', 'custom') DEFAULT 'monthly',
  summary JSON,
  file_path VARCHAR(500),
  generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (page_id) REFERENCES fb_pages(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------
-- Utilisateurs de la plateforme
-- --------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  email VARCHAR(255) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  full_name VARCHAR(255),
  avatar VARCHAR(500),
  role ENUM('admin', 'editor', 'viewer') DEFAULT 'editor',
  is_active TINYINT(1) DEFAULT 1,
  last_login DATETIME,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- DONNÉES D'EXEMPLE
-- ============================================

-- Utilisateur admin par défaut
INSERT INTO users (username, email, password, full_name, role) VALUES
('admin', 'admin@socialmanager.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrateur', 'admin'),
('marie.dupont', 'marie@socialmanager.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Marie Dupont', 'editor'),
('jean.martin', 'jean@socialmanager.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jean Martin', 'editor');
-- Mot de passe par défaut : password

-- Pages Facebook
INSERT INTO fb_pages (name, fb_page_id, category, fans_count, is_active) VALUES
('Mon Boutique Mode', 'PAGE_001', 'Boutique de mode', 15420, 1),
('Café du Coin', 'PAGE_002', 'Restaurant & Café', 8730, 1),
('TechZone France', 'PAGE_003', 'Technologie', 32100, 1),
('Fitness Life Pro', 'PAGE_004', 'Sport & Bien-être', 22150, 0);

-- Catégories de contenu
INSERT INTO content_categories (name, color, icon) VALUES
('Promotion', '#ef4444', 'fa-tag'),
('Actualité', '#3b82f6', 'fa-newspaper'),
('Engagement', '#10b981', 'fa-comments'),
('Éducatif', '#8b5cf6', 'fa-graduation-cap'),
('Inspiration', '#f59e0b', 'fa-lightbulb'),
('Événement', '#ec4899', 'fa-calendar-star');

-- Contenus dans la bibliothèque
INSERT INTO content_library (title, type, category_id, content_text, tags, is_template, created_at) VALUES
('Nouvelle collection été', 'image', 1, 'Découvrez notre nouvelle collection été ! Des pièces tendance pour un style unique. #Mode #Ete #NouvelleCollection', 'mode, été, collection, tendance', 0, '2026-07-01 10:00:00'),
('Menu spécial semaine', 'image', 1, 'Cette semaine, découvrez notre menu spécial avec des plats de saison préparés avec des produits locaux frais ! #CafeDuCoin #FaitMaison', 'restaurant, menu, saison, local', 0, '2026-07-02 14:30:00'),
('Question du jour', 'text', 3, 'Quel est votre gadget préféré en 2026 ? Dites-le-nous en commentaire !', 'question, engagement, tech', 0, '2026-07-05 09:00:00'),
('Template promotion vente', 'template', 1, '[PRODUIT] est maintenant disponible à [PRIX] au lieu de [ANCIEN_PRIX] ! Offre limitée.', 'promotion, vente, template', 1, '2026-06-28 11:00:00'),
('Citation motivation', 'text', 5, '"Le succès n''est pas final, l''échec n''est pas fatal : c''est le courage de continuer qui compte." - Winston Churchill', 'motivation, citation, inspiration', 0, '2026-07-03 08:15:00'),
('Tutoriel rapide', 'video', 4, 'Apprenez en 60 secondes comment configurer votre nouveau smartphone ! Tutoriel simple et rapide.', 'tutoriel, tech, smartphone, astuce', 0, '2026-07-04 16:00:00');

-- Publications planifiées / publiées
INSERT INTO publications (page_id, type, content_text, scheduled_at, published_at, status, category_id, priority) VALUES
(1, 'post', 'Nouvelle collection été disponible en boutique et en ligne ! Tendez vos tenues avec nos pièces incontournables. #Mode #Ete2026', '2026-07-15 10:00:00', '2026-07-15 10:00:00', 'published', 1, 'high'),
(1, 'post', 'Concours ! Partagez votre look d''été et gagnez une carte cadeau de 100€. Règlement en bio. #ConcoursMode', '2026-07-18 14:00:00', '2026-07-18 14:00:00', 'published', 3, 'high'),
(2, 'post', 'Happy Hour tous les vendredis de 17h à 19h ! Cocktails à 5€ et tapas à partager. Venez vous détendre ! #HappyHour #CafeDuCoin', '2026-07-17 16:00:00', '2026-07-17 16:00:00', 'published', 1, 'normal'),
(3, 'post', 'Test du nouveau MacBook Pro M4 Ultra : notre avis complet après 2 semaines d''utilisation intensive. #TechReview #MacBook', '2026-07-19 09:00:00', '2026-07-19 09:00:00', 'published', 4, 'normal'),
(3, 'post', 'Les 5 tendances tech qui vont dominer le second semestre 2026. Thread complet ci-dessous. #TechTrends #Innovation', '2026-07-20 11:00:00', NULL, 'scheduled', 2, 'normal'),
(1, 'carousel', 'Découvrez les coulisses de notre shooting photo estival ! Swipez pour voir les images exclusives. #BehindTheScenes', '2026-07-22 10:00:00', NULL, 'scheduled', 2, 'normal'),
(2, 'post', 'Notre chef vous présente le plat du jour : Ratatouille provençale revisitée ! Disponible ce midi uniquement. #ChefSpecial', '2026-07-21 11:30:00', NULL, 'scheduled', 1, 'normal'),
(3, 'reel', 'Unboxing du Samsung Galaxy Z Fold 6 - Premières impressions ! #Unboxing #Samsung #GalaxyZFold6', '2026-07-23 15:00:00', NULL, 'draft', 2, 'low');

-- Statistiques des 30 derniers jours (données simulées)
INSERT INTO page_stats (page_id, stat_date, fans_total, fans_new, reach, impressions, engagement, engagement_rate, likes, comments, shares, clicks) VALUES
-- Page 1 : Mon Boutique Mode
(1, '2026-06-21', 15200, 45, 8500, 12400, 320, 3.76, 180, 85, 55, 120),
(1, '2026-06-22', 15245, 38, 7200, 10800, 280, 3.89, 160, 72, 48, 95),
(1, '2026-06-23', 15280, 52, 9800, 14200, 410, 4.18, 220, 110, 80, 145),
(1, '2026-06-24', 15330, 41, 6500, 9800, 250, 3.85, 145, 65, 40, 88),
(1, '2026-06-25', 15370, 48, 11200, 16500, 520, 4.64, 290, 135, 95, 180),
(1, '2026-06-26', 15415, 35, 7800, 11500, 300, 3.85, 170, 78, 52, 110),
(1, '2026-06-27', 15450, 42, 8900, 13100, 350, 3.93, 195, 92, 63, 128),
(1, '2026-06-28', 15490, 55, 12500, 18200, 580, 4.64, 310, 148, 102, 195),
(1, '2026-06-29', 15540, 60, 13800, 20100, 650, 4.71, 345, 165, 118, 220),
(1, '2026-06-30', 15595, 48, 10200, 15000, 430, 4.21, 240, 112, 78, 155),
(1, '2026-07-01', 15640, 52, 11800, 17300, 510, 4.32, 280, 130, 90, 178),
(1, '2026-07-02', 15688, 44, 9400, 13800, 380, 4.04, 210, 98, 72, 132),
(1, '2026-07-03', 15730, 38, 7600, 11200, 290, 3.82, 165, 75, 50, 100),
(1, '2026-07-04', 15765, 42, 10500, 15400, 460, 4.38, 250, 118, 82, 162),
(1, '2026-07-05', 15805, 50, 12200, 17900, 540, 4.43, 295, 140, 98, 188),
(1, '2026-07-06', 15850, 55, 13100, 19200, 590, 4.50, 320, 152, 105, 200),
(1, '2026-07-07', 15900, 48, 9800, 14400, 400, 4.08, 225, 105, 70, 140),
(1, '2026-07-08', 15945, 42, 8700, 12800, 350, 4.02, 195, 90, 65, 122),
(1, '2026-07-09', 15985, 46, 10800, 15800, 470, 4.35, 260, 122, 85, 168),
(1, '2026-07-10', 16028, 50, 12000, 17600, 530, 4.42, 290, 138, 95, 185),
(1, '2026-07-11', 16075, 44, 9200, 13500, 380, 4.13, 215, 100, 68, 128),
(1, '2026-07-12', 16118, 48, 11500, 16900, 500, 4.35, 275, 130, 90, 175),
(1, '2026-07-13', 16160, 52, 12800, 18800, 570, 4.45, 310, 148, 100, 195),
(1, '2026-07-14', 16208, 45, 8900, 13100, 370, 4.16, 210, 98, 66, 132),
(1, '2026-07-15', 16250, 58, 14500, 21200, 680, 4.69, 365, 175, 120, 225),
(1, '2026-07-16', 16305, 62, 15200, 22300, 720, 4.74, 385, 185, 128, 238),
(1, '2026-07-17', 16360, 55, 11800, 17300, 510, 4.32, 280, 132, 90, 178),
(1, '2026-07-18', 16410, 60, 14800, 21700, 700, 4.73, 380, 180, 125, 230),
(1, '2026-07-19', 16465, 52, 10500, 15400, 440, 4.19, 245, 115, 78, 155),
(1, '2026-07-20', 16515, 48, 9800, 14400, 400, 4.08, 225, 105, 70, 140),
(1, '2026-07-21', 16570, 50, 11200, 16400, 480, 4.29, 265, 125, 85, 170),
-- Page 2 : Café du Coin
(2, '2026-06-21', 8400, 22, 4200, 6100, 180, 4.29, 100, 45, 35, 65),
(2, '2026-06-22', 8420, 18, 3800, 5500, 150, 3.95, 85, 38, 27, 55),
(2, '2026-06-23', 8438, 25, 5100, 7400, 220, 4.31, 120, 55, 42, 78),
(2, '2026-06-24', 8460, 20, 3600, 5200, 140, 3.89, 78, 35, 25, 50),
(2, '2026-06-25', 8478, 28, 5800, 8400, 250, 4.31, 135, 62, 48, 88),
(2, '2026-06-26', 8505, 24, 4400, 6400, 190, 4.32, 105, 48, 38, 70),
(2, '2026-06-27', 8528, 30, 6200, 9000, 270, 4.35, 148, 68, 52, 95),
(2, '2026-06-28', 8555, 35, 7500, 10900, 340, 4.53, 185, 85, 65, 120),
(2, '2026-06-29', 8588, 32, 6800, 9900, 300, 4.41, 165, 75, 58, 108),
(2, '2026-06-30', 8618, 28, 5500, 8000, 240, 4.36, 132, 60, 46, 85),
(2, '2026-07-01', 8645, 26, 5200, 7600, 220, 4.23, 125, 55, 42, 80),
(2, '2026-07-02', 8670, 24, 4800, 7000, 200, 4.17, 115, 50, 38, 72),
(2, '2026-07-03', 8694, 22, 4200, 6100, 175, 4.17, 100, 45, 35, 65),
(2, '2026-07-04', 8715, 30, 6800, 9900, 300, 4.41, 165, 75, 58, 108),
(2, '2026-07-05', 8742, 28, 6200, 9000, 270, 4.35, 148, 68, 52, 95),
(2, '2026-07-06', 8768, 32, 7200, 10500, 320, 4.44, 175, 80, 62, 112),
(2, '2026-07-07', 8798, 26, 5500, 8000, 240, 4.36, 132, 60, 46, 85),
(2, '2026-07-08', 8822, 24, 5000, 7300, 210, 4.20, 118, 52, 40, 75),
(2, '2026-07-09', 8845, 28, 5800, 8400, 250, 4.31, 135, 62, 48, 88),
(2, '2026-07-10', 8870, 30, 6500, 9500, 290, 4.46, 160, 72, 55, 100),
(2, '2026-07-11', 8898, 25, 5200, 7600, 230, 4.42, 128, 58, 44, 80),
(2, '2026-07-12', 8922, 28, 6000, 8700, 260, 4.33, 142, 65, 50, 90),
(2, '2026-07-13', 8948, 32, 7000, 10200, 310, 4.43, 170, 78, 60, 108),
(2, '2026-07-14', 8978, 26, 5400, 7900, 240, 4.44, 135, 60, 46, 85),
(2, '2026-07-15', 9003, 30, 6500, 9500, 290, 4.46, 160, 72, 55, 100),
(2, '2026-07-16', 9030, 28, 6000, 8700, 265, 4.42, 148, 65, 50, 92),
(2, '2026-07-17', 9055, 32, 7200, 10500, 320, 4.44, 175, 80, 62, 112),
(2, '2026-07-18', 9085, 30, 6500, 9500, 290, 4.46, 160, 72, 55, 100),
(2, '2026-07-19', 9112, 26, 5600, 8200, 245, 4.38, 138, 62, 48, 85),
(2, '2026-07-20', 9138, 28, 6000, 8700, 260, 4.33, 142, 65, 50, 90),
(2, '2026-07-21', 9165, 30, 6500, 9500, 290, 4.46, 160, 72, 55, 100),
-- Page 3 : TechZone France
(3, '2026-06-21', 31200, 85, 18000, 26400, 720, 4.00, 400, 180, 140, 280),
(3, '2026-06-22', 31280, 78, 15500, 22700, 620, 4.00, 345, 155, 120, 240),
(3, '2026-06-23', 31355, 92, 21000, 30800, 850, 4.05, 470, 215, 165, 330),
(3, '2026-06-24', 31445, 80, 14200, 20800, 560, 3.94, 315, 140, 108, 220),
(3, '2026-06-25', 31520, 88, 19500, 28600, 780, 4.00, 430, 195, 150, 300),
(3, '2026-06-26', 31600, 75, 16800, 24600, 680, 4.05, 380, 170, 132, 260),
(3, '2026-06-27', 31672, 90, 22000, 32200, 900, 4.09, 495, 225, 175, 345),
(3, '2026-06-28', 31758, 95, 24500, 35900, 1020, 4.16, 560, 255, 198, 390),
(3, '2026-06-29', 31850, 100, 26000, 38100, 1100, 4.23, 600, 275, 215, 420),
(3, '2026-06-30', 31945, 88, 20000, 29300, 840, 4.20, 465, 210, 162, 330),
(3, '2026-07-01', 32030, 92, 22000, 32200, 920, 4.18, 510, 230, 178, 360),
(3, '2026-07-02', 32118, 82, 18500, 27100, 760, 4.11, 425, 190, 148, 295),
(3, '2026-07-03', 32198, 78, 16000, 23400, 660, 4.13, 370, 165, 128, 255),
(3, '2026-07-04', 32272, 85, 20500, 30000, 850, 4.14, 475, 215, 165, 330),
(3, '2026-07-05', 32355, 90, 22500, 32900, 940, 4.18, 520, 235, 182, 365),
(3, '2026-07-06', 32442, 95, 24000, 35100, 1010, 4.21, 560, 252, 195, 390),
(3, '2026-07-07', 32535, 88, 20000, 29300, 840, 4.20, 465, 210, 162, 330),
(3, '2026-07-08', 32620, 82, 18000, 26400, 750, 4.17, 420, 188, 145, 295),
(3, '2026-07-09', 32700, 88, 21000, 30700, 880, 4.19, 490, 220, 170, 345),
(3, '2026-07-10', 32785, 92, 23000, 33700, 970, 4.22, 540, 242, 188, 380),
(3, '2026-07-11', 32872, 85, 19500, 28600, 820, 4.21, 455, 205, 158, 320),
(3, '2026-07-12', 32955, 90, 21500, 31500, 910, 4.23, 505, 228, 176, 355),
(3, '2026-07-13', 33042, 95, 23500, 34400, 1000, 4.25, 555, 250, 193, 390),
(3, '2026-07-14', 33132, 88, 20000, 29300, 850, 4.25, 470, 210, 162, 330),
(3, '2026-07-15', 33218, 100, 26000, 38100, 1120, 4.31, 620, 280, 218, 435),
(3, '2026-07-16', 33315, 105, 28000, 41000, 1200, 4.29, 665, 300, 232, 465),
(3, '2026-07-17', 33418, 95, 23000, 33700, 980, 4.26, 545, 245, 190, 385),
(3, '2026-07-18', 33510, 98, 25000, 36600, 1070, 4.28, 595, 268, 208, 420),
(3, '2026-07-19', 33605, 90, 21500, 31500, 920, 4.28, 510, 230, 178, 360),
(3, '2026-07-20', 33692, 88, 20000, 29300, 860, 4.30, 480, 215, 165, 335),
(3, '2026-07-21', 33780, 92, 22500, 32900, 960, 4.27, 535, 240, 185, 375);

-- Messages d'exemple
INSERT INTO messages (page_id, sender_id, sender_name, message_text, direction, is_read, created_at) VALUES
(1, 'USR_101', 'Sophie Laurent', 'Bonjour, la nouvelle collection est-elle disponible en taille XS ?', 'inbound', 1, '2026-07-21 09:30:00'),
(1, 'USR_101', 'Sophie Laurent', 'Merci beaucoup ! Je vais commander en ligne.', 'inbound', 1, '2026-07-21 09:35:00'),
(1, NULL, 'Mon Boutique Mode', 'Bonjour Sophie ! Oui, la collection estivale est disponible du XS au XL. N\'hésitez pas à consulter notre site web.', 'outbound', 1, '2026-07-21 09:32:00'),
(1, 'USR_102', 'Pierre Moreau', 'Est-ce que vous faites la livraison en express ?', 'inbound', 1, '2026-07-21 10:15:00'),
(1, 'USR_102', 'Pierre Moreau', 'Parfait, combien de temps pour la livraison ?', 'inbound', 0, '2026-07-21 10:18:00'),
(2, 'USR_201', 'Claire Dubois', 'Hello ! Pouvez-vous me réserver une table pour 4 ce samedi soir ?', 'inbound', 1, '2026-07-21 11:00:00'),
(2, 'USR_201', 'Claire Dubois', 'À 20h, merci !', 'inbound', 1, '2026-07-21 11:05:00'),
(2, NULL, 'Café du Coin', 'Bonjour Claire ! Bien sûr, nous avons de la disponibilité ce samedi. À quelle heure souhaitez-vous venir ?', 'outbound', 1, '2026-07-21 11:02:00'),
(2, NULL, 'Café du Coin', 'Parfait Claire, c\'est noté ! Table pour 4 personnes ce samedi à 20h. Au plaisir !', 'outbound', 1, '2026-07-21 11:06:00'),
(3, 'USR_301', 'Lucas Bernard', 'Votre article sur le MacBook Pro M4 est très complet. Avez-vous testé la batterie en vidéo ?', 'inbound', 1, '2026-07-21 14:00:00'),
(3, 'USR_301', 'Lucas Bernard', 'Super, je patiente pour la vidéo alors !', 'inbound', 0, '2026-07-21 14:10:00'),
(3, 'USR_302', 'Emma Petit', 'Salut ! Quand sort votre test du Galaxy Z Fold 6 ?', 'inbound', 0, '2026-07-21 15:30:00'),
(3, 'USR_303', 'Marc Leroy', 'Excellent contenu comme toujours ! Continuez ainsi.', 'inbound', 1, '2026-07-21 16:00:00');

-- Commentaires d'exemple
INSERT INTO comments (publication_id, page_id, author_name, comment_text, like_count, is_replied, sentiment, created_at) VALUES
(1, 1, 'Sophie Laurent', 'J\'adore cette collection ! Les couleurs sont magnifiques.', 12, 1, 'positive', '2026-07-15 10:30:00'),
(1, 1, 'Pierre Moreau', 'Un peu cher pour les étudiants quand même...', 5, 1, 'negative', '2026-07-15 11:00:00'),
(1, 1, 'Claire Dubois', 'Superbe ! Je vais en boutique cette semaine.', 8, 0, 'positive', '2026-07-15 12:15:00'),
(1, 1, 'Marc Leroy', 'Les robes sont canon !', 3, 0, 'positive', '2026-07-15 13:00:00'),
(1, 1, 'Emma Petit', 'Trop beau, où est la boutique exactement ?', 2, 1, 'neutral', '2026-07-15 14:30:00'),
(2, 1, 'Lucas Bernard', 'Je participe ! Bonne chance à tous.', 15, 0, 'positive', '2026-07-18 15:00:00'),
(2, 1, 'Julie Fontaine', 'Concours super sympa, j\'adore votre marque !', 22, 1, 'positive', '2026-07-18 15:30:00'),
(2, 1, 'Thomas Roux', 'Le règlement n\'est pas clair sur les conditions de participation.', 8, 1, 'negative', '2026-07-18 16:00:00'),
(3, 2, 'Nathalie Simon', 'Les happy hours c\'est le meilleur moment de la semaine !', 18, 0, 'positive', '2026-07-17 17:00:00'),
(3, 2, 'David Lefevre', 'Les tapas sont incroyables, j\'y retourne ce vendredi !', 10, 0, 'positive', '2026-07-17 18:00:00'),
(4, 3, 'Alexandre Chen', 'Test très objectif, merci pour ce contenu de qualité.', 45, 0, 'positive', '2026-07-19 10:00:00'),
(4, 3, 'Marie Leclerc', 'Par rapport au précédent modèle, le gain est-il vraiment significatif ?', 12, 1, 'neutral', '2026-07-19 10:30:00'),
(4, 3, 'François Martin', 'J\'attends votre comparatif avec le HP Spectre !', 28, 0, 'neutral', '2026-07-19 11:00:00');

-- Réponses aux commentaires
UPDATE comments SET reply_text = 'Merci Sophie ! On a hâte de vous voir en boutique.', replied_at = '2026-07-15 11:00:00' WHERE id = 1;
UPDATE comments SET reply_text = 'Bonjour Pierre, nous proposons des réductions étudiantes de 15% sur présentation de votre carte. N\'hésitez pas à demander en caisse !', replied_at = '2026-07-15 11:30:00' WHERE id = 2;
UPDATE comments SET reply_text = 'Merci Julie ! Bonne chance à vous aussi.', replied_at = '2026-07-18 15:45:00' WHERE id = 7;
UPDATE comments SET reply_text = 'Bonjour Thomas, le règlement complet est disponible sur notre site web à la page Concours. N\'hésitez pas si vous avez d\'autres questions !', replied_at = '2026-07-18 16:30:00' WHERE id = 8;
UPDATE comments SET reply_text = 'Nous sommes situés au 25 Rue de la Paix, 75002 Paris. Métro Opéra.', replied_at = '2026-07-15 15:00:00' WHERE id = 5;
UPDATE comments SET reply_text = 'Bonjour Marie, le gain en performance CPU est d\'environ 40% et l\'autonomie a augmenté de 3h en usage intensif. Un vrai bond en avant !', replied_at = '2026-07-19 11:00:00' WHERE id = 12;

-- Rapports d'exemple
INSERT INTO reports (title, page_id, period_start, period_end, type, generated_at) VALUES
('Rapport hebdomadaire - Mon Boutique Mode', 1, '2026-07-14', '2026-07-20', 'weekly', '2026-07-21 08:00:00'),
('Rapport mensuel - Juin 2026 - Café du Coin', 2, '2026-06-01', '2026-06-30', 'monthly', '2026-07-01 09:00:00'),
('Rapport hebdomadaire - TechZone France', 3, '2026-07-14', '2026-07-20', 'weekly', '2026-07-21 08:30:00');

-- Fin du script