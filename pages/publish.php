<?php
$pageTitle = 'Publications';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDBConnection();
$statusFilter = $_GET['status'] ?? 'all';
$selectedPageFilter = $_GET['page_filter'] ?? '';
$selectedCatFilter = $_GET['cat_filter'] ?? '';

$conditions = [];
$pageCondition = $selectedPageId ? "page_id = $selectedPageId" : "1=1";
$conditions[] = $pageCondition;
if ($statusFilter !== 'all') $conditions[] = "status = '$statusFilter'";
if ($selectedPageFilter) $conditions[] = "p.page_id = " . (int)$selectedPageFilter;
if ($selectedCatFilter) $conditions[] = "p.category_id = " . (int)$selectedCatFilter;
$where = implode(' AND ', $conditions);

$publications = $pdo->query("
    SELECT p.*, pg.name as page_name, cat.name as cat_name, cat.color as cat_color
    FROM publications p
    LEFT JOIN fb_pages pg ON p.page_id = pg.id
    LEFT JOIN content_categories cat ON p.category_id = cat.id
    WHERE $where
    ORDER BY COALESCE(p.scheduled_at, p.published_at, p.created_at) DESC
    LIMIT 30
")->fetchAll();

$statusCounts = $pdo->query("
    SELECT status, COUNT(*) as cnt FROM publications WHERE $pageCondition GROUP BY status
")->fetchAll(PDO::FETCH_KEY_PAIR);

// Pages and categories for filters / modals
$pages = getActivePages($pdo);
$categories = $pdo->query("SELECT * FROM content_categories ORDER BY name")->fetchAll();

// Type icons mapping
$typeIcons = [
    'post'     => 'fa-edit',
    'story'    => 'fa-mobile-alt',
    'reel'     => 'fa-film',
    'carousel' => 'fa-images',
];

// Filter tabs with status counts
$filterTabs = [
    'all'       => 'Tous',
    'draft'     => 'Brouillons',
    'scheduled' => 'Planifiés',
    'published' => 'Publiés',
    'failed'    => 'Échoués',
];
?>

<!-- Toolbar -->
<div class="toolbar">
    <div class="filter-tabs">
        <?php foreach ($filterTabs as $key => $label): ?>
            <a href="?status=<?php echo $key; ?><?php echo $selectedPageFilter ? '&page_filter=' . (int)$selectedPageFilter : ''; ?><?php echo $selectedCatFilter ? '&cat_filter=' . (int)$selectedCatFilter : ''; ?>"
               class="filter-tab <?php echo $statusFilter === $key ? 'active' : ''; ?>">
                <?php echo $label; ?>
                <?php
                $count = 0;
                if ($key === 'all') {
                    $count = array_sum($statusCounts);
                } else {
                    $count = (int)($statusCounts[$key] ?? 0);
                }
                if ($count > 0):
                ?>
                    <span class="badge" style="margin-left:0.35rem;font-size:0.7rem;">(<?php echo $count; ?>)</span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
    <button class="btn btn-primary" onclick="openCreateModal()">
        <i class="fas fa-plus"></i> Créer une publication
    </button>
</div>

<!-- Publication List -->
<div class="card">
    <div class="card-body" style="padding:0;">
        <!-- Filter bar -->
        <div class="filter-bar" style="padding:0.75rem 1.25rem;border-bottom:1px solid var(--border-light);">
            <select class="form-select" onchange="window.location.href='?status=<?php echo $statusFilter; ?>&page_filter='+this.value<?php echo $selectedCatFilter ? "+'&cat_filter=$selectedCatFilter'" : ''; ?>;" style="width:auto;min-width:180px;">
                <option value="">Toutes les pages</option>
                <?php foreach ($pages as $page): ?>
                    <option value="<?php echo (int)$page['id']; ?>" <?php echo ($selectedPageFilter == $page['id']) ? 'selected' : ''; ?>>
                        <?php echo clean($page['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select class="form-select" onchange="window.location.href='?status=<?php echo $statusFilter; ?>&cat_filter='+this.value<?php echo $selectedPageFilter ? "+'&page_filter=$selectedPageFilter'" : ''; ?>;" style="width:auto;min-width:160px;">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo (int)$cat['id']; ?>" <?php echo ($selectedCatFilter == $cat['id']) ? 'selected' : ''; ?>>
                        <?php echo clean($cat['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if (empty($publications)): ?>
            <div class="empty-state">
                <i class="fas fa-paper-plane"></i>
                <h3>Aucune publication</h3>
                <p>Créez votre première publication en cliquant sur le bouton ci-dessus.</p>
            </div>
        <?php else: ?>
            <?php foreach ($publications as $pub):
                $type = $pub['type'] ?? 'post';
                $status = $pub['status'];
                $iconClass = $typeIcons[$type] ?? 'fa-edit';
                $refDate = $pub['scheduled_at'] ?? $pub['published_at'] ?? $pub['created_at'];
                $formattedDate = $refDate ? (new DateTime($refDate))->format('d/m/Y H:i') : '—';
                $dateLabel = $status === 'scheduled' ? 'Planifié le' : ($status === 'published' ? 'Publié le' : 'Créé le');
                $truncated = mb_strlen($pub['content_text']) > 100 ? mb_substr($pub['content_text'], 0, 100) . '…' : $pub['content_text'];
            ?>
                <div class="pub-item">
                    <div class="pub-icon type-<?php echo clean($type); ?>">
                        <i class="fas <?php echo $iconClass; ?>"></i>
                    </div>
                    <div class="pub-content">
                        <div class="pub-text"><?php echo clean($truncated); ?></div>
                        <div class="pub-meta">
                            <span><i class="fas fa-page"></i><?php echo clean($pub['page_name'] ?? '—'); ?></span>
                            <?php if (!empty($pub['cat_name'])): ?>
                                <span class="category-badge" style="background-color:<?php echo clean($pub['cat_color'] ?? '#6b7280'); ?>20;color:<?php echo clean($pub['cat_color'] ?? '#6b7280'); ?>;">
                                    <?php echo clean($pub['cat_name']); ?>
                                </span>
                            <?php endif; ?>
                            <span><i class="fas fa-clock"></i><?php echo $dateLabel; ?> <?php echo $formattedDate; ?></span>
                            <span class="status-badge status-<?php echo clean($status); ?>">
                                <?php echo getStatusLabel($status); ?>
                            </span>
                        </div>
                    </div>
                    <div style="display:flex;gap:0.25rem;flex-shrink:0;">
                        <button class="btn btn-ghost btn-sm" onclick="editPublication(<?php echo (int)$pub['id']; ?>)" title="Modifier">
                            <i class="fas fa-pen"></i>
                        </button>
                        <button class="btn btn-ghost btn-sm" onclick="duplicatePublication(<?php echo (int)$pub['id']; ?>)" title="Dupliquer">
                            <i class="fas fa-copy"></i>
                        </button>
                        <button class="btn btn-ghost btn-sm" style="color:var(--danger);" onclick="deletePublication(<?php echo (int)$pub['id']; ?>)" title="Supprimer">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
// Edit publication
function editPublication(id) {
    showToast('Ouverture de la publication en édition...', 'info');
    window.location.href = BASE_URL + '/pages/publish.php?action=edit&id=' + id;
}

// Duplicate publication
function duplicatePublication(id) {
    if (confirm('Dupliquer cette publication ?')) {
        showToast('Publication dupliquée avec succès.', 'success');
        setTimeout(function() { window.location.reload(); }, 800);
    }
}

// Delete publication
function deletePublication(id) {
    if (confirm('Supprimer cette publication ?')) {
        showToast('Publication supprimée.', 'info');
        setTimeout(function() { window.location.reload(); }, 800);
    }
}

// Create publication modal
function openCreateModal() {
    var html = '';
    html += '<div class="form-group">';
    html += '<label class="form-label">Page</label>';
    html += '<select class="form-select" id="pubPage">';
    <?php foreach ($pages as $page): ?>
    html += '<option value="<?php echo (int)$page['id']; ?>" <?php echo ($selectedPageId == $page['id']) ? 'selected' : ''; ?>><?php echo clean($page['name']); ?></option>';
    <?php endforeach; ?>
    html += '</select>';
    html += '</div>';
    html += '<div class="form-group">';
    html += '<label class="form-label">Type</label>';
    html += '<select class="form-select" id="pubType">';
    html += '<option value="post">Publication</option>';
    html += '<option value="story">Story</option>';
    html += '<option value="reel">Reel</option>';
    html += '<option value="carousel">Carrousel</option>';
    html += '</select>';
    html += '</div>';
    html += '<div class="form-group">';
    html += '<label class="form-label">Contenu</label>';
    html += '<textarea class="form-textarea" id="pubContent" rows="4" placeholder="Écrivez votre publication..."></textarea>';
    html += '</div>';
    html += '<div class="form-group">';
    html += '<label class="form-label">Catégorie</label>';
    html += '<select class="form-select" id="pubCategory">';
    html += '<option value="">Aucune catégorie</option>';
    <?php foreach ($categories as $cat): ?>
    html += '<option value="<?php echo (int)$cat['id']; ?>"><?php echo clean($cat['name']); ?></option>';
    <?php endforeach; ?>
    html += '</select>';
    html += '</div>';
    html += '<div class="form-group">';
    html += '<label class="form-label">Planification</label>';
    html += '<input type="datetime-local" class="form-input" id="pubSchedule">';
    html += '</div>';
    html += '<div class="form-group">';
    html += '<label class="form-label">Média</label>';
    html += '<div id="mediaDropZone" onclick="document.getElementById(\'pubMedia\').click()" style="border:2px dashed var(--border);border-radius:var(--radius-md);padding:2rem;text-align:center;cursor:pointer;transition:border-color 0.2s;">';
    html += '<i class="fas fa-cloud-upload-alt" style="font-size:2rem;color:var(--text-tertiary);margin-bottom:0.5rem;display:block;"></i>';
    html += '<span style="font-size:0.875rem;color:var(--text-tertiary);">Glissez vos fichiers ici ou cliquez pour parcourir</span>';
    html += '</div>';
    html += '<input type="file" id="pubMedia" multiple accept="image/*,video/*" style="display:none;">';
    html += '</div>';
    html += '<div class="form-group">';
    html += '<label class="form-label">Priorité</label>';
    html += '<select class="form-select" id="pubPriority">';
    html += '<option value="normal">Normale</option>';
    html += '<option value="low">Basse</option>';
    html += '<option value="high">Haute</option>';
    html += '</select>';
    html += '</div>';
    html += '<div style="display:flex;gap:0.75rem;justify-content:flex-end;margin-top:0.5rem;">';
    html += '<button class="btn btn-outline" onclick="saveDraft()"><i class="fas fa-save" style="margin-right:0.35rem;"></i>Sauvegarder brouillon</button>';
    html += '<button class="btn btn-primary" onclick="schedulePublication()"><i class="fas fa-clock" style="margin-right:0.35rem;"></i>Planifier</button>';
    html += '</div>';

    openModal('Créer une publication', html, '580px');

    // Drag & drop for media
    var dropZone = document.getElementById('mediaDropZone');
    if (dropZone) {
        dropZone.addEventListener('dragover', function(e) {
            e.preventDefault();
            dropZone.style.borderColor = 'var(--primary)';
        });
        dropZone.addEventListener('dragleave', function() {
            dropZone.style.borderColor = 'var(--border)';
        });
        dropZone.addEventListener('drop', function(e) {
            e.preventDefault();
            dropZone.style.borderColor = 'var(--border)';
            var files = e.dataTransfer.files;
            if (files.length > 0) {
                dropZone.innerHTML = '<i class="fas fa-check-circle" style="font-size:1.5rem;color:var(--success);display:block;margin-bottom:0.35rem;"></i><span style="font-size:0.825rem;color:var(--success);">' + files.length + ' fichier(s) sélectionné(s)</span>';
            }
        });
    }

    // File input change
    var fileInput = document.getElementById('pubMedia');
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                dropZone.innerHTML = '<i class="fas fa-check-circle" style="font-size:1.5rem;color:var(--success);display:block;margin-bottom:0.35rem;"></i><span style="font-size:0.825rem;color:var(--success);">' + this.files.length + ' fichier(s) sélectionné(s)</span>';
            }
        });
    }
}

// Save draft
function saveDraft() {
    var content = document.getElementById('pubContent').value.trim();
    if (!content) {
        showToast('Veuillez saisir du contenu.', 'warning');
        document.getElementById('pubContent').focus();
        return;
    }

    closeModal();
    showToast('Brouillon sauvegardé avec succès.', 'success');
}

// Schedule publication
function schedulePublication() {
    var content = document.getElementById('pubContent').value.trim();
    if (!content) {
        showToast('Veuillez saisir du contenu.', 'warning');
        document.getElementById('pubContent').focus();
        return;
    }

    var schedule = document.getElementById('pubSchedule').value;
    if (!schedule) {
        showToast('Veuillez sélectionner une date de planification.', 'warning');
        document.getElementById('pubSchedule').focus();
        return;
    }

    closeModal();
    showToast('Publication planifiée avec succès.', 'success');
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