<?php
$pageTitle = 'Calendrier éditorial';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDBConnection();

// ===== Paramètres de filtrage =====
$pageCondition = $selectedPageId ? "AND page_id = $selectedPageId" : "";
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$statusFilter = $_GET['status'] ?? 'all';

// Normaliser le mois (1-12) et ajuster l'année si nécessaire
if ($month < 1) { $month = 12; $year--; }
if ($month > 12) { $month = 1; $year++; }

// Construire la condition de statut
$statusCondition = '';
if ($statusFilter !== 'all') {
    $statusCondition = "AND p.status = '$statusFilter'";
}

// ===== Publications du mois =====
$startDate = "$year-$month-01";
$endDate = date('Y-m-t', strtotime($startDate));

$stmt = $pdo->query("SELECT p.*, cat.name as cat_name, cat.color as cat_color, pg.name as page_name
    FROM publications p
    LEFT JOIN content_categories cat ON p.category_id = cat.id
    LEFT JOIN fb_pages pg ON p.page_id = pg.id
    WHERE (p.scheduled_at BETWEEN '$startDate' AND '$endDate 23:59:59'
           OR (p.scheduled_at IS NULL AND p.created_at BETWEEN '$startDate' AND '$endDate 23:59:59'))
    $pageCondition $statusCondition
    ORDER BY COALESCE(p.scheduled_at, p.created_at)");
$publications = $stmt->fetchAll();

// Grouper les publications par date
$eventsByDate = [];
foreach ($publications as $pub) {
    $eventDate = $pub['scheduled_at'] ?? $pub['created_at'];
    $dayKey = substr($eventDate, 0, 10);
    $eventsByDate[$dayKey][] = $pub;
}

// ===== Publications à venir (5 prochaines planifiées) =====
$upcoming = $pdo->query("SELECT p.*, pg.name as page_name, cat.name as cat_name, cat.color as cat_color
    FROM publications p
    LEFT JOIN fb_pages pg ON p.page_id = pg.id
    LEFT JOIN content_categories cat ON p.category_id = cat.id
    WHERE p.status = 'scheduled' $pageCondition
    ORDER BY p.scheduled_at LIMIT 5")->fetchAll();

// ===== Catégories =====
$categories = $pdo->query("SELECT * FROM content_categories ORDER BY name")->fetchAll();

// ===== Génération de la grille du calendrier =====
$firstDayOfMonth = strtotime("$year-$month-01");
$dayOfWeek = (int)date('w', $firstDayOfMonth); // 0=Dim, 1=Lun, ...
$mondayOffset = ($dayOfWeek + 6) % 7; // Monday=0
$daysInMonth = (int)date('t', $firstDayOfMonth);
$todayStr = date('Y-m-d');

// Navigation : mois précédent / suivant
$prevMonth = $month - 1;
$prevYear = $year;
if ($prevMonth < 1) { $prevMonth = 12; $prevYear--; }
$nextMonth = $month + 1;
$nextYear = $year;
if ($nextMonth > 12) { $nextMonth = 1; $nextYear++; }

// Construction de l'URL de base (sans month/year/status)
$baseUrlQuery = [];
if ($selectedPageId) $baseUrlQuery[] = "page_id=$selectedPageId";
$baseParamStr = $baseUrlQuery ? '&' . implode('&', $baseUrlQuery) : '';

// ===== Statuts pour les onglets =====
$filterTabs = [
    'all'       => 'Tous',
    'published' => 'Publiés',
    'scheduled' => 'Planifiés',
    'draft'     => 'Brouillons',
];
?>

<!-- Toolbar -->
<div class="toolbar">
    <div class="toolbar-left">
        <a href="?month=<?php echo $prevMonth; ?>&year=<?php echo $prevYear; ?><?php echo $baseParamStr; ?>&status=<?php echo $statusFilter; ?>" class="btn btn-icon" title="Mois précédent">
            <i class="fas fa-chevron-left"></i>
        </a>
        <span class="toolbar-title"><?php echo getFrenchMonth($month); ?> <?php echo $year; ?></span>
        <a href="?month=<?php echo $nextMonth; ?>&year=<?php echo $nextYear; ?><?php echo $baseParamStr; ?>&status=<?php echo $statusFilter; ?>" class="btn btn-icon" title="Mois suivant">
            <i class="fas fa-chevron-right"></i>
        </a>
    </div>
    <div class="toolbar-right">
        <div class="filter-tabs">
            <?php foreach ($filterTabs as $key => $label): ?>
                <a href="?month=<?php echo $month; ?>&year=<?php echo $year; ?><?php echo $baseParamStr; ?>&status=<?php echo $key; ?>"
                   class="filter-tab <?php echo $statusFilter === $key ? 'active' : ''; ?>">
                    <?php echo $label; ?>
                </a>
            <?php endforeach; ?>
        </div>
        <a href="<?php echo BASE_URL; ?>/pages/publish.php?action=new" class="btn btn-primary">
            <i class="fas fa-plus"></i> Nouvelle publication
        </a>
    </div>
</div>

<!-- Grille Calendrier + Sidebar -->
<div class="grid-2">
    <!-- Calendrier principal -->
    <div class="card">
        <div class="card-body" style="padding: 0;">
            <div class="calendar-grid">
                <!-- En-têtes des jours -->
                <div class="calendar-header-cell">Lun</div>
                <div class="calendar-header-cell">Mar</div>
                <div class="calendar-header-cell">Mer</div>
                <div class="calendar-header-cell">Jeu</div>
                <div class="calendar-header-cell">Ven</div>
                <div class="calendar-header-cell">Sam</div>
                <div class="calendar-header-cell">Dim</div>

                <?php
                // Total de cellules : toujours 6 rangées × 7 = 42
                $totalCells = 42;

                // Jours du mois précédent (remplissage avant le 1er)
                $prevMonthDays = (int)date('t', strtotime("$prevYear-$prevMonth-01"));
                for ($i = $mondayOffset - 1; $i >= 0; $i--):
                    $day = $prevMonthDays - $i;
                    $cellDate = sprintf("%04d-%02d-%02d", $prevYear, $prevMonth, $day);
                    $dayEvents = $eventsByDate[$cellDate] ?? [];
                ?>
                    <div class="calendar-cell other-month">
                        <span class="calendar-date"><?php echo $day; ?></span>
                        <?php
                        $shown = 0;
                        foreach ($dayEvents as $pub):
                            if ($shown >= 3) break;
                            $statusClass = $pub['status'];
                            $truncated = mb_strlen($pub['content_text']) > 25 ? mb_substr($pub['content_text'], 0, 25) . '…' : $pub['content_text'];
                            $scheduledDate = $pub['scheduled_at'] ?? $pub['created_at'];
                            $formattedDate = $scheduledDate ? (new DateTime($scheduledDate))->format('d/m/Y H:i') : '—';
                        ?>
                            <div class="calendar-event <?php echo $statusClass; ?>"
                                 onclick="openModal('Détails de la publication',
                                    '<div class=&quot;modal-pub-detail&quot;>' +
                                    '<p><strong>Statut :</strong> <?php echo clean(getStatusLabel($pub['status'])); ?></p>' +
                                    '<p><strong>Planifié le :</strong> <?php echo clean($formattedDate); ?></p>' +
                                    '<p><strong>Page :</strong> <?php echo clean($pub['page_name'] ?? '—'); ?></p>' +
                                    '<?php if (!empty($pub['cat_name'])): ?>' +
                                    '<p><strong>Catégorie :</strong> <?php echo clean($pub['cat_name']); ?></p>' +
                                    '<?php endif; ?>' +
                                    '<hr style=&quot;margin:12px 0;border-color:var(--border-color);&quot;>' +
                                    '<p><?php echo clean($pub['content_text']); ?></p>' +
                                    '</div>',
                                    '540px')">
                                <?php echo clean($truncated); ?>
                            </div>
                        <?php
                            $shown++;
                        endforeach;
                        if (count($dayEvents) > 3):
                        ?>
                            <span class="calendar-more" style="cursor:pointer;"
                                  onclick="openModal('Publications du <?php echo $day; ?>/<?php echo $prevMonth; ?>/<?php echo $prevYear; ?>',
                                    '<?php
                                        $modalContent = "<ul style=\"list-style:none;padding:0;margin:0;\">";
                                        foreach ($dayEvents as $pub) {
                                            $refDate = $pub['scheduled_at'] ?? $pub['created_at'];
                                            $fDate = $refDate ? (new DateTime($refDate))->format('H:i') : '—';
                                            $modalContent .= "<li style=\"padding:8px 0;border-bottom:1px solid var(--border-color);\">" .
                                                "<strong>[" . getStatusLabel($pub['status']) . "]</strong> " . clean($fDate) . " — " .
                                                clean($pub['content_text']) .
                                                "</li>";
                                        }
                                        $modalContent .= "</ul>";
                                        echo addslashes($modalContent);
                                    ?>',
                                    '540px')">+<?php echo count($dayEvents) - 3; ?> plus</span>
                        <?php endif; ?>
                    </div>
                <?php endfor; ?>

                <?php
                // Jours du mois courant
                for ($day = 1; $day <= $daysInMonth; $day++):
                    $cellDate = sprintf("%04d-%02d-%02d", $year, $month, $day);
                    $isToday = ($cellDate === $todayStr);
                    $dayEvents = $eventsByDate[$cellDate] ?? [];
                ?>
                    <div class="calendar-cell <?php echo $isToday ? 'today' : ''; ?>">
                        <span class="calendar-date"><?php echo $day; ?></span>
                        <?php
                        $shown = 0;
                        foreach ($dayEvents as $pub):
                            if ($shown >= 3) break;
                            $statusClass = $pub['status'];
                            $truncated = mb_strlen($pub['content_text']) > 25 ? mb_substr($pub['content_text'], 0, 25) . '…' : $pub['content_text'];
                            $scheduledDate = $pub['scheduled_at'] ?? $pub['created_at'];
                            $formattedDate = $scheduledDate ? (new DateTime($scheduledDate))->format('d/m/Y H:i') : '—';
                        ?>
                            <div class="calendar-event <?php echo $statusClass; ?>"
                                 onclick="openModal('Détails de la publication',
                                    '<div class=&quot;modal-pub-detail&quot;>' +
                                    '<p><strong>Statut :</strong> <?php echo clean(getStatusLabel($pub['status'])); ?></p>' +
                                    '<p><strong>Planifié le :</strong> <?php echo clean($formattedDate); ?></p>' +
                                    '<p><strong>Page :</strong> <?php echo clean($pub['page_name'] ?? '—'); ?></p>' +
                                    '<?php if (!empty($pub['cat_name'])): ?>' +
                                    '<p><strong>Catégorie :</strong> <?php echo clean($pub['cat_name']); ?></p>' +
                                    '<?php endif; ?>' +
                                    '<hr style=&quot;margin:12px 0;border-color:var(--border-color);&quot;>' +
                                    '<p><?php echo clean($pub['content_text']); ?></p>' +
                                    '</div>',
                                    '540px')">
                                <?php echo clean($truncated); ?>
                            </div>
                        <?php
                            $shown++;
                        endforeach;
                        if (count($dayEvents) > 3):
                        ?>
                            <span class="calendar-more" style="cursor:pointer;"
                                  onclick="openModal('Publications du <?php echo $day; ?>/<?php echo $month; ?>/<?php echo $year; ?>',
                                    '<?php
                                        $modalContent = "<ul style=\"list-style:none;padding:0;margin:0;\">";
                                        foreach ($dayEvents as $pub) {
                                            $refDate = $pub['scheduled_at'] ?? $pub['created_at'];
                                            $fDate = $refDate ? (new DateTime($refDate))->format('H:i') : '—';
                                            $modalContent .= "<li style=\"padding:8px 0;border-bottom:1px solid var(--border-color);\">" .
                                                "<strong>[" . getStatusLabel($pub['status']) . "]</strong> " . clean($fDate) . " — " .
                                                clean($pub['content_text']) .
                                                "</li>";
                                        }
                                        $modalContent .= "</ul>";
                                        echo addslashes($modalContent);
                                    ?>',
                                    '540px')">+<?php echo count($dayEvents) - 3; ?> plus</span>
                        <?php endif; ?>
                    </div>
                <?php endfor; ?>

                <?php
                // Jours du mois suivant (remplissage après le dernier jour)
                $remainingCells = $totalCells - $mondayOffset - $daysInMonth;
                for ($day = 1; $day <= $remainingCells; $day++):
                    $cellDate = sprintf("%04d-%02d-%02d", $nextYear, $nextMonth, $day);
                    $dayEvents = $eventsByDate[$cellDate] ?? [];
                ?>
                    <div class="calendar-cell other-month">
                        <span class="calendar-date"><?php echo $day; ?></span>
                        <?php
                        $shown = 0;
                        foreach ($dayEvents as $pub):
                            if ($shown >= 3) break;
                            $statusClass = $pub['status'];
                            $truncated = mb_strlen($pub['content_text']) > 25 ? mb_substr($pub['content_text'], 0, 25) . '…' : $pub['content_text'];
                            $scheduledDate = $pub['scheduled_at'] ?? $pub['created_at'];
                            $formattedDate = $scheduledDate ? (new DateTime($scheduledDate))->format('d/m/Y H:i') : '—';
                        ?>
                            <div class="calendar-event <?php echo $statusClass; ?>"
                                 onclick="openModal('Détails de la publication',
                                    '<div class=&quot;modal-pub-detail&quot;>' +
                                    '<p><strong>Statut :</strong> <?php echo clean(getStatusLabel($pub['status'])); ?></p>' +
                                    '<p><strong>Planifié le :</strong> <?php echo clean($formattedDate); ?></p>' +
                                    '<p><strong>Page :</strong> <?php echo clean($pub['page_name'] ?? '—'); ?></p>' +
                                    '<?php if (!empty($pub['cat_name'])): ?>' +
                                    '<p><strong>Catégorie :</strong> <?php echo clean($pub['cat_name']); ?></p>' +
                                    '<?php endif; ?>' +
                                    '<hr style=&quot;margin:12px 0;border-color:var(--border-color);&quot;>' +
                                    '<p><?php echo clean($pub['content_text']); ?></p>' +
                                    '</div>',
                                    '540px')">
                                <?php echo clean($truncated); ?>
                            </div>
                        <?php
                            $shown++;
                        endforeach;
                        if (count($dayEvents) > 3):
                        ?>
                            <span class="calendar-more" style="cursor:pointer;"
                                  onclick="openModal('Publications du <?php echo $day; ?>/<?php echo $nextMonth; ?>/<?php echo $nextYear; ?>',
                                    '<?php
                                        $modalContent = "<ul style=\"list-style:none;padding:0;margin:0;\">";
                                        foreach ($dayEvents as $pub) {
                                            $refDate = $pub['scheduled_at'] ?? $pub['created_at'];
                                            $fDate = $refDate ? (new DateTime($refDate))->format('H:i') : '—';
                                            $modalContent .= "<li style=\"padding:8px 0;border-bottom:1px solid var(--border-color);\">" .
                                                "<strong>[" . getStatusLabel($pub['status']) . "]</strong> " . clean($fDate) . " — " .
                                                clean($pub['content_text']) .
                                                "</li>";
                                        }
                                        $modalContent .= "</ul>";
                                        echo addslashes($modalContent);
                                    ?>',
                                    '540px')">+<?php echo count($dayEvents) - 3; ?> plus</span>
                        <?php endif; ?>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar-col">
        <!-- Publications à venir -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Publications à venir</h2>
            </div>
            <div class="card-body">
                <?php if (empty($upcoming)): ?>
                    <p class="table-empty">Aucune publication planifiée</p>
                <?php else: ?>
                    <ul class="upcoming-list">
                        <?php foreach ($upcoming as $item):
                            $schedDate = $item['scheduled_at'] ? (new DateTime($item['scheduled_at'])) : null;
                            $truncated = mb_strlen($item['content_text']) > 40
                                ? mb_substr($item['content_text'], 0, 40) . '…'
                                : $item['content_text'];
                        ?>
                            <li class="upcoming-item" style="cursor:pointer;"
                                onclick="openModal('Détails de la publication',
                                    '<div class=&quot;modal-pub-detail&quot;>' +
                                    '<p><strong>Statut :</strong> <?php echo clean(getStatusLabel($item['status'])); ?></p>' +
                                    '<p><strong>Planifié le :</strong> <?php echo $schedDate ? clean($schedDate->format('d/m/Y H:i')) : '—'; ?></p>' +
                                    '<p><strong>Page :</strong> <?php echo clean($item['page_name'] ?? '—'); ?></p>' +
                                    '<?php if (!empty($item['cat_name'])): ?>' +
                                    '<p><strong>Catégorie :</strong> <?php echo clean($item['cat_name']); ?></p>' +
                                    '<?php endif; ?>' +
                                    '<hr style=&quot;margin:12px 0;border-color:var(--border-color);&quot;>' +
                                    '<p><?php echo clean($item['content_text']); ?></p>' +
                                    '</div>',
                                    '540px')">
                                <div class="upcoming-item-date">
                                    <?php if ($schedDate): ?>
                                        <span class="upcoming-day"><?php echo $schedDate->format('d'); ?></span>
                                        <span class="upcoming-month"><?php echo getFrenchMonth((int)$schedDate->format('m')); ?></span>
                                    <?php else: ?>
                                        <span class="upcoming-day">—</span>
                                    <?php endif; ?>
                                </div>
                                <div class="upcoming-item-content">
                                    <div class="upcoming-item-text"><?php echo clean($truncated); ?></div>
                                    <div class="upcoming-item-meta">
                                        <?php echo clean($item['page_name'] ?? ''); ?>
                                        <?php if (!empty($item['cat_name'])): ?>
                                            <span class="category-badge" style="background-color: <?php echo clean($item['cat_color'] ?? '#6b7280'); ?>20; color: <?php echo clean($item['cat_color'] ?? '#6b7280'); ?>;">
                                                <?php echo clean($item['cat_name']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- Catégories -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Catégories</h2>
            </div>
            <div class="card-body">
                <?php if (empty($categories)): ?>
                    <p class="table-empty">Aucune catégorie définie</p>
                <?php else: ?>
                    <ul class="category-list">
                        <?php foreach ($categories as $cat): ?>
                            <li class="category-list-item">
                                <span class="category-dot" style="background-color: <?php echo clean($cat['color'] ?? '#6b7280'); ?>;"></span>
                                <span class="category-list-name"><?php echo clean($cat['name']); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php $pageScript = 'calendar.js'; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>