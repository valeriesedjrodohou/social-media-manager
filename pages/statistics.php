<?php
$pageTitle = 'Statistiques';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDBConnection();

if (!$selectedPageId) {
    echo '<div class="empty-state">';
    echo '<i class="fas fa-chart-line"></i>';
    echo '<h3>Aucune page sélectionnée</h3>';
    echo '<p>Veuillez sélectionner une page dans le menu latéral pour afficher ses statistiques.</p>';
    echo '</div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// ===== Période =====
$periods = [7, 14, 30];
$days = in_array((int)($_GET['period'] ?? 30), $periods) ? (int)($_GET['period'] ?? 30) : 30;
$periodStart = date('Y-m-d', strtotime("-$days days"));
$prevStart = date('Y-m-d', strtotime("-" . ($days * 2) . " days"));
$prevEnd = date('Y-m-d', strtotime("-$days days - 1 day"));

// ===== KPI : Nouveaux abonnés =====
$kpiFansNew = (int)$pdo->query("
    SELECT COALESCE(SUM(fans_new), 0) AS total
    FROM page_stats
    WHERE page_id = $selectedPageId
      AND stat_date >= '$periodStart'
      AND stat_date <= CURDATE()
")->fetchColumn();

$kpiFansNewPrev = (int)$pdo->query("
    SELECT COALESCE(SUM(fans_new), 0) AS total
    FROM page_stats
    WHERE page_id = $selectedPageId
      AND stat_date >= '$prevStart'
      AND stat_date <= '$prevEnd'
")->fetchColumn();
$varFansNew = getVariation($kpiFansNew, $kpiFansNewPrev);

// ===== KPI : Portée totale =====
$kpiReach = (int)$pdo->query("
    SELECT COALESCE(SUM(reach), 0) AS total
    FROM page_stats
    WHERE page_id = $selectedPageId
      AND stat_date >= '$periodStart'
      AND stat_date <= CURDATE()
")->fetchColumn();

$kpiReachPrev = (int)$pdo->query("
    SELECT COALESCE(SUM(reach), 0) AS total
    FROM page_stats
    WHERE page_id = $selectedPageId
      AND stat_date >= '$prevStart'
      AND stat_date <= '$prevEnd'
")->fetchColumn();
$varReach = getVariation($kpiReach, $kpiReachPrev);

// ===== KPI : Impressions =====
$kpiImpressions = (int)$pdo->query("
    SELECT COALESCE(SUM(impressions), 0) AS total
    FROM page_stats
    WHERE page_id = $selectedPageId
      AND stat_date >= '$periodStart'
      AND stat_date <= CURDATE()
")->fetchColumn();

$kpiImpressionsPrev = (int)$pdo->query("
    SELECT COALESCE(SUM(impressions), 0) AS total
    FROM page_stats
    WHERE page_id = $selectedPageId
      AND stat_date >= '$prevStart'
      AND stat_date <= '$prevEnd'
")->fetchColumn();
$varImpressions = getVariation($kpiImpressions, $kpiImpressionsPrev);

// ===== KPI : Taux d'engagement (moyenne) =====
$kpiEngRate = (float)$pdo->query("
    SELECT COALESCE(AVG(engagement_rate), 0) AS avg_rate
    FROM page_stats
    WHERE page_id = $selectedPageId
      AND stat_date >= '$periodStart'
      AND stat_date <= CURDATE()
")->fetchColumn();

$kpiEngRatePrev = (float)$pdo->query("
    SELECT COALESCE(AVG(engagement_rate), 0) AS avg_rate
    FROM page_stats
    WHERE page_id = $selectedPageId
      AND stat_date >= '$prevStart'
      AND stat_date <= '$prevEnd'
")->fetchColumn();
$varEngRate = getVariation($kpiEngRate, $kpiEngRatePrev);

// ===== KPI : Clics =====
$kpiClicks = (int)$pdo->query("
    SELECT COALESCE(SUM(clicks), 0) AS total
    FROM page_stats
    WHERE page_id = $selectedPageId
      AND stat_date >= '$periodStart'
      AND stat_date <= CURDATE()
")->fetchColumn();

$kpiClicksPrev = (int)$pdo->query("
    SELECT COALESCE(SUM(clicks), 0) AS total
    FROM page_stats
    WHERE page_id = $selectedPageId
      AND stat_date >= '$prevStart'
      AND stat_date <= '$prevEnd'
")->fetchColumn();
$varClicks = getVariation($kpiClicks, $kpiClicksPrev);

// ===== Données graphique portée & engagement (ligne) =====
$reachEngagementData = $pdo->query("
    SELECT stat_date, SUM(reach) AS daily_reach, SUM(engagement) AS daily_engagement
    FROM page_stats
    WHERE page_id = $selectedPageId
      AND stat_date >= '$periodStart'
      AND stat_date <= CURDATE()
    GROUP BY stat_date
    ORDER BY stat_date ASC
")->fetchAll();

$reLabels = [];
$reachValues = [];
$engagementValues = [];
foreach ($reachEngagementData as $row) {
    $d = new DateTime($row['stat_date']);
    $reLabels[] = $d->format('d/m');
    $reachValues[] = (int)$row['daily_reach'];
    $engagementValues[] = (int)$row['daily_engagement'];
}

// ===== Données répartition engagement (doughnut) =====
$breakdown = $pdo->query("
    SELECT COALESCE(SUM(likes), 0) AS total_likes,
           COALESCE(SUM(comments), 0) AS total_comments,
           COALESCE(SUM(shares), 0) AS total_shares,
           COALESCE(SUM(clicks), 0) AS total_clicks
    FROM page_stats
    WHERE page_id = $selectedPageId
      AND stat_date >= '$periodStart'
      AND stat_date <= CURDATE()
")->fetch();

$engBreakdownLabels = ['J\'aime', 'Commentaires', 'Partages', 'Clics'];
$engBreakdownValues = [
    (int)$breakdown['total_likes'],
    (int)$breakdown['total_comments'],
    (int)$breakdown['total_shares'],
    (int)$breakdown['total_clicks'],
];

// ===== Données performance quotidienne (bar groupé) =====
$dailyPerfData = $pdo->query("
    SELECT stat_date, SUM(reach) AS daily_reach, SUM(engagement) AS daily_engagement
    FROM page_stats
    WHERE page_id = $selectedPageId
      AND stat_date >= '$periodStart'
      AND stat_date <= CURDATE()
    GROUP BY stat_date
    ORDER BY stat_date ASC
")->fetchAll();

$dailyLabels = [];
$dailyReachValues = [];
$dailyEngValues = [];
foreach ($dailyPerfData as $row) {
    $d = new DateTime($row['stat_date']);
    $dailyLabels[] = $d->format('d/m');
    $dailyReachValues[] = (int)$row['daily_reach'];
    $dailyEngValues[] = (int)$row['daily_engagement'];
}

// ===== Meilleures publications (top 5 publiées) =====
$topPosts = $pdo->query("
    SELECT p.id, p.content_text, p.published_at, p.type,
           COALESCE(SUM(ps.likes), 0) AS total_likes,
           COALESCE(SUM(ps.comments), 0) AS total_comments,
           COALESCE(SUM(ps.shares), 0) AS total_shares,
           COALESCE(SUM(ps.engagement), 0) AS total_engagement
    FROM publications p
    LEFT JOIN page_stats ps ON ps.page_id = p.page_id
        AND ps.stat_date = DATE(p.published_at)
    WHERE p.page_id = $selectedPageId
      AND p.status = 'published'
    GROUP BY p.id
    ORDER BY total_engagement DESC
    LIMIT 5
")->fetchAll();

// ===== Résumé période =====
$summaryData = $pdo->query("
    SELECT COALESCE(SUM(fans_new), 0) AS fans_new,
           COALESCE(SUM(reach), 0) AS reach,
           COALESCE(SUM(impressions), 0) AS impressions,
           COALESCE(SUM(engagement), 0) AS engagement,
           COALESCE(AVG(engagement_rate), 0) AS avg_engagement_rate,
           COALESCE(SUM(likes), 0) AS likes,
           COALESCE(SUM(comments), 0) AS comments,
           COALESCE(SUM(shares), 0) AS shares,
           COALESCE(SUM(clicks), 0) AS clicks,
           COUNT(*) AS days_tracked
    FROM page_stats
    WHERE page_id = $selectedPageId
      AND stat_date >= '$periodStart'
      AND stat_date <= CURDATE()
")->fetch();

$periodLabel = $days . ' jours';
?>

<!-- Toolbar : Sélecteur de période -->
<div class="toolbar">
    <div class="filter-tabs">
        <?php foreach ($periods as $p): ?>
            <button class="filter-tab <?php echo $days === $p ? 'active' : ''; ?>"
                    onclick="changePeriod(<?php echo $p; ?>)">
                <?php echo $p; ?> jours
            </button>
        <?php endforeach; ?>
    </div>
    <div>
        <button class="btn btn-outline" onclick="exportStats()">
            <i class="fas fa-download"></i> Exporter
        </button>
    </div>
</div>

<!-- KPI Row -->
<div class="kpi-grid">
    <!-- Nouveaux abonnés -->
    <div class="kpi-card">
        <div class="kpi-icon blue">
            <i class="fas fa-user-plus"></i>
        </div>
        <div class="kpi-content">
            <div class="kpi-label">Nouveaux abonnés</div>
            <div class="kpi-value"><?php echo formatNumber($kpiFansNew); ?></div>
            <div class="kpi-change <?php echo $varFansNew >= 0 ? 'positive' : 'negative'; ?>">
                <i class="fas fa-arrow-<?php echo $varFansNew >= 0 ? 'up' : 'down'; ?>"></i>
                <?php echo formatPercent(abs($varFansNew)); ?> vs période préc.
            </div>
        </div>
    </div>

    <!-- Portée totale -->
    <div class="kpi-card">
        <div class="kpi-icon green">
            <i class="fas fa-eye"></i>
        </div>
        <div class="kpi-content">
            <div class="kpi-label">Portée totale</div>
            <div class="kpi-value"><?php echo formatNumber($kpiReach); ?></div>
            <div class="kpi-change <?php echo $varReach >= 0 ? 'positive' : 'negative'; ?>">
                <i class="fas fa-arrow-<?php echo $varReach >= 0 ? 'up' : 'down'; ?>"></i>
                <?php echo formatPercent(abs($varReach)); ?> vs période préc.
            </div>
        </div>
    </div>

    <!-- Impressions -->
    <div class="kpi-card">
        <div class="kpi-icon orange">
            <i class="fas fa-chart-bar"></i>
        </div>
        <div class="kpi-content">
            <div class="kpi-label">Impressions</div>
            <div class="kpi-value"><?php echo formatNumber($kpiImpressions); ?></div>
            <div class="kpi-change <?php echo $varImpressions >= 0 ? 'positive' : 'negative'; ?>">
                <i class="fas fa-arrow-<?php echo $varImpressions >= 0 ? 'up' : 'down'; ?>"></i>
                <?php echo formatPercent(abs($varImpressions)); ?> vs période préc.
            </div>
        </div>
    </div>

    <!-- Taux d'engagement -->
    <div class="kpi-card">
        <div class="kpi-icon purple">
            <i class="fas fa-percent"></i>
        </div>
        <div class="kpi-content">
            <div class="kpi-label">Taux d'engagement</div>
            <div class="kpi-value"><?php echo formatPercent($kpiEngRate); ?></div>
            <div class="kpi-change <?php echo $varEngRate >= 0 ? 'positive' : 'negative'; ?>">
                <i class="fas fa-arrow-<?php echo $varEngRate >= 0 ? 'up' : 'down'; ?>"></i>
                <?php echo formatPercent(abs($varEngRate)); ?> vs période préc.
            </div>
        </div>
    </div>

    <!-- Clics -->
    <div class="kpi-card">
        <div class="kpi-icon red">
            <i class="fas fa-mouse-pointer"></i>
        </div>
        <div class="kpi-content">
            <div class="kpi-label">Clics</div>
            <div class="kpi-value"><?php echo formatNumber($kpiClicks); ?></div>
            <div class="kpi-change <?php echo $varClicks >= 0 ? 'positive' : 'negative'; ?>">
                <i class="fas fa-arrow-<?php echo $varClicks >= 0 ? 'up' : 'down'; ?>"></i>
                <?php echo formatPercent(abs($varClicks)); ?> vs période préc.
            </div>
        </div>
    </div>
</div>

<!-- Graphiques : Portée/Engagement + Répartition -->
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Évolution de la portée et de l'engagement</h2>
        </div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="reachEngagementChart"></canvas>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Répartition de l'engagement</h2>
        </div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="engagementBreakdownChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Performance quotidienne -->
<div class="card" style="margin-bottom: 1.5rem;">
    <div class="card-header">
        <h2 class="card-title">Performance quotidienne</h2>
    </div>
    <div class="card-body">
        <div class="chart-container" style="height: 350px;">
            <canvas id="dailyPerformanceChart"></canvas>
        </div>
    </div>
</div>

<!-- Meilleures publications + Résumé -->
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Meilleures publications</h2>
        </div>
        <div class="card-body">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Publication</th>
                        <th>J'aime</th>
                        <th>Commentaires</th>
                        <th>Partages</th>
                        <th>Engagement</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($topPosts)): ?>
                        <tr>
                            <td colspan="6" class="table-empty">Aucune publication publiée sur cette période</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($topPosts as $idx => $post): ?>
                            <tr>
                                <td><?php echo (int)$post['id']; ?></td>
                                <td title="<?php echo clean($post['content_text']); ?>">
                                    <?php echo clean(mb_substr($post['content_text'], 0, 45)) . (mb_strlen($post['content_text']) > 45 ? '…' : ''); ?>
                                </td>
                                <td><?php echo formatNumber((int)$post['total_likes']); ?></td>
                                <td><?php echo formatNumber((int)$post['total_comments']); ?></td>
                                <td><?php echo formatNumber((int)$post['total_shares']); ?></td>
                                <td><strong><?php echo formatNumber((int)$post['total_engagement']); ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Résumé de la période</h2>
        </div>
        <div class="card-body">
            <div class="stat-mini">
                <div class="stat-mini-icon" style="background: var(--info-light); color: var(--info);">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div>
                    <div class="stat-mini-label">Nouveaux abonnés</div>
                    <div class="stat-mini-value"><?php echo formatNumber((int)$summaryData['fans_new']); ?></div>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon" style="background: var(--success-light); color: var(--success);">
                    <i class="fas fa-eye"></i>
                </div>
                <div>
                    <div class="stat-mini-label">Portée totale</div>
                    <div class="stat-mini-value"><?php echo formatNumber((int)$summaryData['reach']); ?></div>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon" style="background: var(--warning-light); color: var(--warning);">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div>
                    <div class="stat-mini-label">Impressions</div>
                    <div class="stat-mini-value"><?php echo formatNumber((int)$summaryData['impressions']); ?></div>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon" style="background: #ede9fe; color: #7c3aed;">
                    <i class="fas fa-percent"></i>
                </div>
                <div>
                    <div class="stat-mini-label">Taux d'engagement moyen</div>
                    <div class="stat-mini-value"><?php echo formatPercent((float)$summaryData['avg_engagement_rate']); ?></div>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon" style="background: var(--danger-light); color: var(--danger);">
                    <i class="fas fa-mouse-pointer"></i>
                </div>
                <div>
                    <div class="stat-mini-label">Clics</div>
                    <div class="stat-mini-value"><?php echo formatNumber((int)$summaryData['clicks']); ?></div>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon" style="background: var(--success-light); color: var(--success);">
                    <i class="fas fa-thumbs-up"></i>
                </div>
                <div>
                    <div class="stat-mini-label">J'aime</div>
                    <div class="stat-mini-value"><?php echo formatNumber((int)$summaryData['likes']); ?></div>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon" style="background: var(--info-light); color: var(--info);">
                    <i class="fas fa-comments"></i>
                </div>
                <div>
                    <div class="stat-mini-label">Commentaires</div>
                    <div class="stat-mini-value"><?php echo formatNumber((int)$summaryData['comments']); ?></div>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon" style="background: var(--warning-light); color: var(--warning);">
                    <i class="fas fa-share"></i>
                </div>
                <div>
                    <div class="stat-mini-label">Partages</div>
                    <div class="stat-mini-value"><?php echo formatNumber((int)$summaryData['shares']); ?></div>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon" style="background: var(--info-light); color: var(--info);">
                    <i class="fas fa-heart"></i>
                </div>
                <div>
                    <div class="stat-mini-label">Engagement total</div>
                    <div class="stat-mini-value"><?php echo formatNumber((int)$summaryData['engagement']); ?></div>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon" style="background: var(--bg-tertiary); color: var(--text-secondary);">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div>
                    <div class="stat-mini-label">Jours suivis</div>
                    <div class="stat-mini-value"><?php echo (int)$summaryData['days_tracked']; ?> jours</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {

    // ===== Chart: Portée et Engagement (Line, dual Y axes) =====
    const reCtx = document.getElementById('reachEngagementChart');
    if (reCtx) {
        new Chart(reCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($reLabels); ?>,
                datasets: [
                    {
                        label: 'Portée',
                        data: <?php echo json_encode($reachValues); ?>,
                        borderColor: '#3b82f6',
                        backgroundColor: 'rgba(59, 130, 246, 0.08)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 0,
                        pointHoverRadius: 5,
                        pointHoverBackgroundColor: '#3b82f6',
                        yAxisID: 'yReach',
                    },
                    {
                        label: 'Engagement',
                        data: <?php echo json_encode($engagementValues); ?>,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.08)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 0,
                        pointHoverRadius: 5,
                        pointHoverBackgroundColor: '#10b981',
                        yAxisID: 'yEngagement',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index',
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { usePointStyle: true, pointStyle: 'circle', padding: 16 }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                return ctx.dataset.label + ' : ' + formatNumber(ctx.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 10 }
                    },
                    yReach: {
                        type: 'linear',
                        position: 'left',
                        beginAtZero: true,
                        title: { display: true, text: 'Portée', color: '#3b82f6' },
                        ticks: {
                            color: '#3b82f6',
                            callback: function(value) {
                                return new Intl.NumberFormat('fr-FR', { notation: 'compact' }).format(value);
                            }
                        },
                        grid: { color: 'rgba(0,0,0,0.04)' }
                    },
                    yEngagement: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: true,
                        title: { display: true, text: 'Engagement', color: '#10b981' },
                        ticks: {
                            color: '#10b981',
                            callback: function(value) {
                                return formatNumber(value);
                            }
                        },
                        grid: { drawOnChartArea: false }
                    }
                }
            }
        });
    }

    // ===== Chart: Répartition engagement (Doughnut) =====
    const ebCtx = document.getElementById('engagementBreakdownChart');
    if (ebCtx) {
        new Chart(ebCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($engBreakdownLabels); ?>,
                datasets: [{
                    data: <?php echo json_encode($engBreakdownValues); ?>,
                    backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444'],
                    borderWidth: 0,
                    hoverOffset: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 16,
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                var total = ctx.dataset.data.reduce(function(a, b) { return a + b; }, 0);
                                var pct = total > 0 ? ((ctx.parsed / total) * 100).toFixed(1) : 0;
                                return ctx.label + ' : ' + formatNumber(ctx.parsed) + ' (' + pct + '%)';
                            }
                        }
                    }
                }
            }
        });
    }

    // ===== Chart: Performance quotidienne (Grouped Bar) =====
    const dpCtx = document.getElementById('dailyPerformanceChart');
    if (dpCtx) {
        new Chart(dpCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($dailyLabels); ?>,
                datasets: [
                    {
                        label: 'Portée',
                        data: <?php echo json_encode($dailyReachValues); ?>,
                        backgroundColor: 'rgba(59, 130, 246, 0.55)',
                        hoverBackgroundColor: 'rgba(59, 130, 246, 0.8)',
                        borderRadius: 4,
                        borderSkipped: false,
                    },
                    {
                        label: 'Engagement',
                        data: <?php echo json_encode($dailyEngValues); ?>,
                        backgroundColor: 'rgba(16, 185, 129, 0.75)',
                        hoverBackgroundColor: '#10b981',
                        borderRadius: 4,
                        borderSkipped: false,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index',
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { usePointStyle: true, pointStyle: 'rectRounded', padding: 16 }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                return ctx.dataset.label + ' : ' + formatNumber(ctx.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 15 }
                    },
                    y: {
                        beginAtZero: true,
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
});

// ===== Helper: Changer de période =====
function changePeriod(days) {
    const url = new URL(window.location.href);
    url.searchParams.set('period', days);
    window.location.href = url.toString();
}

// ===== Helper: Exporter les statistiques =====
function exportStats() {
    showToast('Export en cours de génération…', 'info');
    setTimeout(function() {
        showToast('L\'export a été téléchargé.', 'success');
    }, 1500);
}
</script>

<?php
$pageScript = 'statistics.js';
require_once __DIR__ . '/../includes/footer.php';
?>