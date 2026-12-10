<?php
$pageTitle = 'Tableau de bord';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDBConnection();

$pageCondition = $selectedPageId
    ? "WHERE page_id = $selectedPageId"
    : "WHERE page_id IN (SELECT id FROM fb_pages WHERE is_active = 1)";

// ===== KPI : Total Abonnés (dernière valeur de fans_total) =====
$rowFans = $pdo->query("
    SELECT fans_total FROM page_stats
    $pageCondition
    ORDER BY stat_date DESC LIMIT 1
")->fetch();
$kpiFansTotal = (int)($rowFans['fans_total'] ?? 0);

// Total abonnés période précédente (dernier jour de la période -14 à -8)
$rowFansPrev = $pdo->query("
    SELECT fans_total FROM page_stats
    $pageCondition
    ORDER BY stat_date ASC LIMIT 1
")->fetch();
$kpiFansPrev = (int)($rowFansPrev['fans_total'] ?? 0);
$varFans = getVariation($kpiFansTotal, $kpiFansPrev);

// ===== KPI : Portée (somme reach 7 derniers jours) =====
$rowReach = $pdo->query("
    SELECT COALESCE(SUM(reach), 0) AS total
    FROM page_stats
    $pageCondition
      AND stat_date >= CURDATE() - INTERVAL 7 DAY
      AND stat_date < CURDATE()
")->fetch();
$kpiReachCurrent = (int)$rowReach['total'];

$rowReachPrev = $pdo->query("
    SELECT COALESCE(SUM(reach), 0) AS total
    FROM page_stats
    $pageCondition
      AND stat_date >= CURDATE() - INTERVAL 14 DAY
      AND stat_date < CURDATE() - INTERVAL 7 DAY
")->fetch();
$kpiReachPrev = (int)$rowReachPrev['total'];
$varReach = getVariation($kpiReachCurrent, $kpiReachPrev);

// ===== KPI : Engagement (moyenne engagement_rate 7 derniers jours) =====
$rowEng = $pdo->query("
    SELECT COALESCE(AVG(engagement_rate), 0) AS avg_rate
    FROM page_stats
    $pageCondition
      AND stat_date >= CURDATE() - INTERVAL 7 DAY
      AND stat_date < CURDATE()
")->fetch();
$kpiEngCurrent = (float)$rowEng['avg_rate'];

$rowEngPrev = $pdo->query("
    SELECT COALESCE(AVG(engagement_rate), 0) AS avg_rate
    FROM page_stats
    $pageCondition
      AND stat_date >= CURDATE() - INTERVAL 14 DAY
      AND stat_date < CURDATE() - INTERVAL 7 DAY
")->fetch();
$kpiEngPrev = (float)$rowEngPrev['avg_rate'];
$varEng = getVariation($kpiEngCurrent, $kpiEngPrev);

// ===== KPI : Publications publiées =====
$pubCondition = $selectedPageId
    ? "WHERE page_id = $selectedPageId AND status = 'published'"
    : "WHERE page_id IN (SELECT id FROM fb_pages WHERE is_active = 1) AND status = 'published'";

$rowPub = $pdo->query("
    SELECT COUNT(*) AS total FROM publications $pubCondition
")->fetch();
$kpiPubCurrent = (int)$rowPub['total'];

$rowPubPrev = $pdo->query("
    SELECT COUNT(*) AS total FROM publications
    $pubCondition
      AND published_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
      AND published_at < DATE_SUB(NOW(), INTERVAL 7 DAY)
")->fetch();
$kpiPubPrev = (int)$rowPubPrev['total'];
$varPub = getVariation($kpiPubCurrent, $kpiPubPrev);

// ===== Données graphique abonnés (30 jours) =====
$followersData = $pdo->query("
    SELECT stat_date, SUM(fans_total) AS total_fans
    FROM page_stats
    $pageCondition
      AND stat_date >= CURDATE() - INTERVAL 30 DAY
    GROUP BY stat_date
    ORDER BY stat_date ASC
")->fetchAll();

$followersLabels = [];
$followersValues = [];
foreach ($followersData as $row) {
    $d = new DateTime($row['stat_date']);
    $followersLabels[] = $d->format('d/m');
    $followersValues[] = (int)$row['total_fans'];
}

// ===== Données graphique engagement (14 jours) =====
$engagementData = $pdo->query("
    SELECT stat_date, SUM(engagement) AS total_engagement
    FROM page_stats
    $pageCondition
      AND stat_date >= CURDATE() - INTERVAL 14 DAY
    GROUP BY stat_date
    ORDER BY stat_date ASC
")->fetchAll();

$engagementLabels = [];
$engagementValues = [];
foreach ($engagementData as $row) {
    $d = new DateTime($row['stat_date']);
    $engagementLabels[] = $d->format('d/m');
    $engagementValues[] = (int)$row['total_engagement'];
}

// ===== Données graphique activité (7 jours, par page) =====
$activityRaw = $pdo->query("
    SELECT ps.stat_date, ps.page_id, p.name AS page_name, SUM(ps.engagement) AS daily_engagement
    FROM page_stats ps
    JOIN fb_pages p ON p.id = ps.page_id
    WHERE ps.stat_date >= CURDATE() - INTERVAL 7 DAY
      AND p.is_active = 1
      " . ($selectedPageId ? "AND ps.page_id = $selectedPageId" : "") . "
    GROUP BY ps.stat_date, ps.page_id, p.name
    ORDER BY ps.stat_date ASC, ps.page_id ASC
")->fetchAll();

$activityDates = [];
foreach ($activityRaw as $row) {
    $d = new DateTime($row['stat_date']);
    $label = $d->format('d/m');
    if (!in_array($label, $activityDates)) {
        $activityDates[] = $label;
    }
}

$activityPages = [];
foreach ($activityRaw as $row) {
    if (!isset($activityPages[$row['page_name']])) {
        $activityPages[$row['page_name']] = array_fill(0, count($activityDates), 0);
    }
    $idx = array_search((new DateTime($row['stat_date']))->format('d/m'), $activityDates);
    if ($idx !== false) {
        $activityPages[$row['page_name']][$idx] = (int)$row['daily_engagement'];
    }
}

$activityDatasets = [];
$activityColors = ['#3b82f6', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#ef4444'];
$colorIdx = 0;
foreach ($activityPages as $name => $values) {
    $activityDatasets[] = [
        'label' => $name,
        'data' => $values,
        'backgroundColor' => $activityColors[$colorIdx % count($activityColors)],
        'borderRadius' => 4,
        'borderSkipped' => false,
    ];
    $colorIdx++;
}

// ===== Dernières publications (5) =====
$recentPubs = $pdo->query("
    SELECT p.id, p.content_text, p.status, p.scheduled_at, p.published_at, pg.name AS page_name
    FROM publications p
    JOIN fb_pages pg ON pg.id = p.page_id
    " . ($selectedPageId ? "WHERE p.page_id = $selectedPageId " : "") . "
    ORDER BY COALESCE(p.published_at, p.scheduled_at, p.created_at) DESC
    LIMIT 5
")->fetchAll();

// ===== Messages récents (5) =====
$msgCondition = $selectedPageId
    ? "WHERE m.page_id = $selectedPageId AND m.direction = 'inbound'"
    : "WHERE m.direction = 'inbound'";

$recentMessages = $pdo->query("
    SELECT m.sender_name, m.message_text, m.created_at, p.name AS page_name
    FROM messages m
    JOIN fb_pages p ON p.id = m.page_id
    $msgCondition
    ORDER BY m.created_at DESC
    LIMIT 5
")->fetchAll();
?>

<!-- KPI Cards -->
<div class="kpi-grid">
    <!-- Total Abonnés -->
    <div class="kpi-card">
        <div class="kpi-icon kpi-icon-blue">
            <i class="fas fa-users"></i>
        </div>
        <div class="kpi-content">
            <div class="kpi-label">Total Abonnés</div>
            <div class="kpi-value"><?php echo formatNumber($kpiFansTotal); ?></div>
            <div class="kpi-change <?php echo $varFans >= 0 ? 'kpi-positive' : 'kpi-negative'; ?>">
                <i class="fas fa-arrow-<?php echo $varFans >= 0 ? 'up' : 'down'; ?>"></i>
                <?php echo formatPercent(abs($varFans)); ?> vs sem. préc.
            </div>
        </div>
    </div>

    <!-- Portée -->
    <div class="kpi-card">
        <div class="kpi-icon kpi-icon-green">
            <i class="fas fa-eye"></i>
        </div>
        <div class="kpi-content">
            <div class="kpi-label">Portée (7j)</div>
            <div class="kpi-value"><?php echo formatNumber($kpiReachCurrent); ?></div>
            <div class="kpi-change <?php echo $varReach >= 0 ? 'kpi-positive' : 'kpi-negative'; ?>">
                <i class="fas fa-arrow-<?php echo $varReach >= 0 ? 'up' : 'down'; ?>"></i>
                <?php echo formatPercent(abs($varReach)); ?> vs sem. préc.
            </div>
        </div>
    </div>

    <!-- Engagement -->
    <div class="kpi-card">
        <div class="kpi-icon kpi-icon-orange">
            <i class="fas fa-heart"></i>
        </div>
        <div class="kpi-content">
            <div class="kpi-label">Engagement (7j)</div>
            <div class="kpi-value"><?php echo formatPercent($kpiEngCurrent); ?></div>
            <div class="kpi-change <?php echo $varEng >= 0 ? 'kpi-positive' : 'kpi-negative'; ?>">
                <i class="fas fa-arrow-<?php echo $varEng >= 0 ? 'up' : 'down'; ?>"></i>
                <?php echo formatPercent(abs($varEng)); ?> vs sem. préc.
            </div>
        </div>
    </div>

    <!-- Publications -->
    <div class="kpi-card">
        <div class="kpi-icon kpi-icon-purple">
            <i class="fas fa-paper-plane"></i>
        </div>
        <div class="kpi-content">
            <div class="kpi-label">Publications</div>
            <div class="kpi-value"><?php echo formatNumber($kpiPubCurrent); ?></div>
            <div class="kpi-change <?php echo $varPub >= 0 ? 'kpi-positive' : 'kpi-negative'; ?>">
                <i class="fas fa-arrow-<?php echo $varPub >= 0 ? 'up' : 'down'; ?>"></i>
                <?php echo formatPercent(abs($varPub)); ?> vs sem. préc.
            </div>
        </div>
    </div>
</div>

<!-- Graphiques : Abonnés & Engagement -->
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Évolution des abonnés (30 jours)</h2>
        </div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="followersChart"></canvas>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Engagement récent</h2>
        </div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="engagementChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Publications récentes & Messages -->
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Dernières publications</h2>
        </div>
        <div class="card-body">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Contenu</th>
                        <th>Statut</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentPubs)): ?>
                        <tr>
                            <td colspan="4" class="table-empty">Aucune publication trouvée</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentPubs as $pub): ?>
                            <tr>
                                <td><?php echo (int)$pub['id']; ?></td>
                                <td title="<?php echo clean($pub['content_text']); ?>">
                                    <?php echo clean(mb_substr($pub['content_text'], 0, 60)) . (mb_strlen($pub['content_text']) > 60 ? '…' : ''); ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo clean($pub['status']); ?>">
                                        <?php echo clean(getStatusLabel($pub['status'])); ?>
                                    </span>
                                </td>
                                <td class="table-date">
                                    <?php
                                    $refDate = $pub['published_at'] ?? $pub['scheduled_at'];
                                    echo $refDate ? (new DateTime($refDate))->format('d/m/Y H:i') : '—';
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Messages récents</h2>
        </div>
        <div class="card-body">
            <?php if (empty($recentMessages)): ?>
                <p class="table-empty">Aucun message récent</p>
            <?php else: ?>
                <ul class="message-list">
                    <?php foreach ($recentMessages as $msg): ?>
                        <li class="message-item">
                            <div class="message-item-header">
                                <strong class="message-sender"><?php echo clean($msg['sender_name']); ?></strong>
                                <span class="message-meta">
                                    <?php echo clean($msg['page_name']); ?> · <?php echo timeAgo($msg['created_at']); ?>
                                </span>
                            </div>
                            <div class="message-text">
                                <?php echo clean(mb_substr($msg['message_text'], 0, 50)) . (mb_strlen($msg['message_text']) > 50 ? '…' : ''); ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Activité des 7 derniers jours -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Activité des 7 derniers jours</h2>
    </div>
    <div class="card-body">
        <div class="chart-container">
            <canvas id="activityChart"></canvas>
        </div>
    </div>
</div>

<!-- Chart.js Initializations -->
<script>
document.addEventListener('DOMContentLoaded', function() {

    // ===== Followers Chart (Line, 30 jours) =====
    const followersCtx = document.getElementById('followersChart');
    if (followersCtx) {
        new Chart(followersCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($followersLabels); ?>,
                datasets: [{
                    label: 'Abonnés',
                    data: <?php echo json_encode($followersValues); ?>,
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 0,
                    pointHoverRadius: 5,
                    pointHoverBackgroundColor: '#3b82f6',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index',
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                return 'Abonnés : ' + new Intl.NumberFormat('fr-FR').format(ctx.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 10 }
                    },
                    y: {
                        beginAtZero: false,
                        ticks: {
                            callback: function(value) {
                                return new Intl.NumberFormat('fr-FR', { notation: 'compact' }).format(value);
                            }
                        }
                    }
                }
            }
        });
    }

    // ===== Engagement Chart (Bar, 14 jours) =====
    const engagementCtx = document.getElementById('engagementChart');
    if (engagementCtx) {
        new Chart(engagementCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($engagementLabels); ?>,
                datasets: [{
                    label: 'Engagement',
                    data: <?php echo json_encode($engagementValues); ?>,
                    backgroundColor: 'rgba(59, 130, 246, 0.75)',
                    hoverBackgroundColor: '#3b82f6',
                    borderRadius: 6,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                return 'Engagement : ' + new Intl.NumberFormat('fr-FR').format(ctx.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 7 }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return new Intl.NumberFormat('fr-FR').format(value);
                            }
                        }
                    }
                }
            }
        });
    }

    // ===== Activity Chart (Grouped Bar, 7 jours, par page) =====
    const activityCtx = document.getElementById('activityChart');
    if (activityCtx) {
        new Chart(activityCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($activityDates); ?>,
                datasets: <?php echo json_encode($activityDatasets); ?>
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'rectRounded',
                            padding: 20,
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                return ctx.dataset.label + ' : ' + new Intl.NumberFormat('fr-FR').format(ctx.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return new Intl.NumberFormat('fr-FR').format(value);
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>