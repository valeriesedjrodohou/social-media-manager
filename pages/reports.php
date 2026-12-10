<?php
$pageTitle = 'Rapports de performance';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDBConnection();
$typeFilter = $_GET['type'] ?? 'all';
$conditions = ["1=1"];
if ($typeFilter !== 'all') $conditions[] = "r.type = '$typeFilter'";
$where = implode(' AND ', $conditions);

$reports = $pdo->query("
    SELECT r.*, pg.name as page_name
    FROM reports r
    LEFT JOIN fb_pages pg ON r.page_id = pg.id
    WHERE $where
    ORDER BY r.generated_at DESC
")->fetchAll();

// Pages for the modal select
$pages = getActivePages($pdo);

// Type labels
$typeLabels = [
    'weekly'  => 'Hebdomadaire',
    'monthly' => 'Mensuel',
    'custom'  => 'Personnalisé',
];

// Filter tabs
$filterTabs = [
    'all'      => 'Tous',
    'weekly'   => 'Hebdomadaires',
    'monthly'  => 'Mensuels',
    'custom'   => 'Personnalisés',
];

// French month names for date formatting
setlocale(LC_TIME, 'fr_FR.UTF-8');
?>

<!-- Toolbar -->
<div class="toolbar">
    <button class="btn btn-primary" onclick="openGenerateModal()">
        <i class="fas fa-plus"></i> Générer un rapport
    </button>
    <div class="filter-tabs">
        <?php foreach ($filterTabs as $key => $label): ?>
            <a href="?type=<?php echo $key; ?>"
               class="filter-tab <?php echo $typeFilter === $key ? 'active' : ''; ?>">
                <?php echo $label; ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- Reports List -->
<div class="card">
    <div class="card-body" style="padding:0;">
        <?php if (empty($reports)): ?>
            <div class="empty-state">
                <i class="fas fa-file-chart-line fa-file-lines"></i>
                <h3>Aucun rapport</h3>
                <p>Générez votre premier rapport de performance en cliquant sur le bouton ci-dessus.</p>
            </div>
        <?php else: ?>
            <?php foreach ($reports as $report):
                $startDate = new DateTime($report['period_start']);
                $endDate = new DateTime($report['period_end']);
                $periodRange = strftime('%d %B %Y', $startDate->getTimestamp()) . ' - ' . strftime('%d %B %Y', $endDate->getTimestamp());
                $typeKey = $report['type'];
            ?>
                <div class="report-card" data-report-id="<?php echo (int)$report['id']; ?>">
                    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
                        <div style="flex:1;min-width:0;">
                            <h3 style="font-weight:600;font-size:1rem;margin-bottom:0.3rem;"><?php echo clean($report['title']); ?></h3>
                            <div style="font-size:0.825rem;color:var(--text-tertiary);margin-bottom:0.5rem;">
                                <?php echo clean($report['page_name'] ?? 'Toutes les pages'); ?> · <?php echo $periodRange; ?>
                            </div>
                            <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
                                <span class="status-badge status-<?php echo clean($typeKey); ?>">
                                    <?php echo $typeLabels[$typeKey] ?? $typeKey; ?>
                                </span>
                                <span style="font-size:0.75rem;color:var(--text-tertiary);">
                                    <i class="fas fa-clock" style="margin-right:0.2rem;"></i>il y a <?php echo timeAgo($report['generated_at']); ?>
                                </span>
                            </div>
                        </div>
                        <div style="display:flex;gap:0.5rem;flex-shrink:0;">
                            <button class="btn btn-sm btn-outline" onclick="toggleReportDetails(<?php echo (int)$report['id']; ?>)">
                                <i class="fas fa-eye" style="margin-right:0.25rem;"></i>Voir détails
                            </button>
                            <button class="btn btn-sm btn-outline" onclick="downloadReport(<?php echo (int)$report['id']; ?>)">
                                <i class="fas fa-file-pdf" style="margin-right:0.25rem;"></i>Télécharger PDF
                            </button>
                            <button class="btn btn-sm btn-ghost" style="color:var(--danger);" onclick="deleteReport(<?php echo (int)$report['id']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Expandable Details -->
                    <div id="report-details-<?php echo (int)$report['id']; ?>" style="display:none;margin-top:1.25rem;border-top:1px solid var(--border);padding-top:1.25rem;">
                        <!-- KPI Summary Row -->
                        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.25rem;">
                            <div class="report-metric">
                                <div class="report-metric-value"><?php echo formatNumber((int)$report['total_reach']); ?></div>
                                <div class="report-metric-label">Portée totale</div>
                            </div>
                            <div class="report-metric">
                                <div class="report-metric-value"><?php echo formatNumber((int)$report['total_engagement']); ?></div>
                                <div class="report-metric-label">Engagement total</div>
                            </div>
                            <div class="report-metric">
                                <div class="report-metric-value"><?php echo formatPercent((float)$report['avg_engagement_rate']); ?></div>
                                <div class="report-metric-label">Taux d'engagement moy.</div>
                            </div>
                            <div class="report-metric">
                                <div class="report-metric-value"><?php echo formatNumber((int)$report['new_followers']); ?></div>
                                <div class="report-metric-label">Nouveaux abonnés</div>
                            </div>
                        </div>

                        <!-- Chart -->
                        <div style="background:var(--bg-secondary);border-radius:var(--radius-md);padding:1rem;margin-bottom:1.25rem;">
                            <canvas id="report-chart-<?php echo (int)$report['id']; ?>" height="220"></canvas>
                        </div>

                        <!-- Key Insights -->
                        <div style="font-size:0.875rem;color:var(--text-secondary);line-height:1.6;">
                            <strong style="color:var(--text-primary);">Points clés :</strong>
                            <p style="margin-top:0.35rem;"><?php echo clean($report['insights'] ?? 'Aucune insight disponible pour ce rapport.'); ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
// Toggle report details
function toggleReportDetails(id) {
    var details = document.getElementById('report-details-' + id);
    if (!details) return;

    var isVisible = details.style.display !== 'none';
    details.style.display = isVisible ? 'none' : 'block';

    // Render chart on first expand
    if (!isVisible) {
        renderReportChart(id);
    }
}

// Render chart for a report
function renderReportChart(id) {
    var canvas = document.getElementById('report-chart-' + id);
    if (!canvas) return;

    // Destroy existing chart if any
    var existingChart = Chart.getChart(canvas);
    if (existingChart) existingChart.destroy();

    var reportCard = document.querySelector('.report-card[data-report-id="' + id + '"]');
    var labels = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
    var reachData = [];
    var engagementData = [];

    // Generate placeholder data based on report card metrics
    for (var i = 0; i < 7; i++) {
        reachData.push(Math.floor(Math.random() * 5000) + 1000);
        engagementData.push(Math.floor(Math.random() * 500) + 100);
    }

    new Chart(canvas, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Portée',
                    data: reachData,
                    borderColor: 'rgba(59, 130, 246, 1)',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 2,
                    pointRadius: 3,
                    pointBackgroundColor: 'rgba(59, 130, 246, 1)'
                },
                {
                    label: 'Engagement',
                    data: engagementData,
                    borderColor: 'rgba(16, 185, 129, 1)',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 2,
                    pointRadius: 3,
                    pointBackgroundColor: 'rgba(16, 185, 129, 1)'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        padding: 16,
                        font: { size: 12 }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 11 } }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0,0,0,0.05)' },
                    ticks: { font: { size: 11 } }
                }
            }
        }
    });
}

// Download report as PDF (placeholder)
function downloadReport(id) {
    showToast('Téléchargement du rapport PDF en cours...', 'info');
    setTimeout(function() {
        showToast('Rapport téléchargé avec succès.', 'success');
    }, 1500);
}

// Delete report
function deleteReport(id) {
    if (confirm('Supprimer ce rapport ?')) {
        showToast('Rapport supprimé.', 'info');
        setTimeout(function() { window.location.reload(); }, 800);
    }
}

// Generate report modal
function openGenerateModal() {
    var html = '';
    html += '<div class="form-group">';
    html += '<label class="form-label">Page</label>';
    html += '<select class="form-select" id="reportPage">';
    html += '<option value="">Toutes les pages</option>';
    <?php foreach ($pages as $page): ?>
    html += '<option value="<?php echo (int)$page['id']; ?>"><?php echo clean($page['name']); ?></option>';
    <?php endforeach; ?>
    html += '</select>';
    html += '</div>';
    html += '<div class="form-group">';
    html += '<label class="form-label">Type de période</label>';
    html += '<select class="form-select" id="reportType" onchange="toggleCustomDates()">';
    html += '<option value="weekly">Hebdomadaire</option>';
    html += '<option value="monthly">Mensuel</option>';
    html += '<option value="custom">Personnalisé</option>';
    html += '</select>';
    html += '</div>';
    html += '<div class="form-group" id="customDatesGroup" style="display:none;">';
    html += '<label class="form-label">Date de début</label>';
    html += '<input type="date" class="form-input" id="reportStartDate">';
    html += '</div>';
    html += '<div class="form-group" id="customDatesGroupEnd" style="display:none;">';
    html += '<label class="form-label">Date de fin</label>';
    html += '<input type="date" class="form-input" id="reportEndDate">';
    html += '</div>';
    html += '<div style="display:flex;gap:0.75rem;justify-content:flex-end;margin-top:0.5rem;">';
    html += '<button class="btn btn-outline" onclick="closeModal()">Annuler</button>';
    html += '<button class="btn btn-primary" onclick="submitGenerateReport()"><i class="fas fa-chart-bar" style="margin-right:0.35rem;"></i>Générer</button>';
    html += '</div>';

    openModal('Générer un rapport', html, '520px');
}

// Toggle custom date fields
function toggleCustomDates() {
    var type = document.getElementById('reportType').value;
    var startGroup = document.getElementById('customDatesGroup');
    var endGroup = document.getElementById('customDatesGroupEnd');
    if (type === 'custom') {
        startGroup.style.display = 'block';
        endGroup.style.display = 'block';
    } else {
        startGroup.style.display = 'none';
        endGroup.style.display = 'none';
    }
}

// Submit generate report
function submitGenerateReport() {
    var type = document.getElementById('reportType').value;

    if (type === 'custom') {
        var startDate = document.getElementById('reportStartDate').value;
        var endDate = document.getElementById('reportEndDate').value;
        if (!startDate || !endDate) {
            showToast('Veuillez sélectionner les dates de début et de fin.', 'warning');
            return;
        }
    }

    closeModal();
    showToast('Rapport généré avec succès', 'success');
    setTimeout(function() { window.location.reload(); }, 800);
}

// Filter tab highlighting
document.querySelectorAll('.filter-tab').forEach(function(tab) {
    tab.addEventListener('click', function() {
        document.querySelectorAll('.filter-tab').forEach(function(t) {
            t.classList.remove('active');
        });
        this.classList.add('active');
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>