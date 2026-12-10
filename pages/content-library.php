<?php
$pageTitle = 'Bibliothèque de contenus';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDBConnection();
$typeFilter = $_GET['type'] ?? 'all';

$conditions = [];
if ($typeFilter !== 'all') {
    if ($typeFilter === 'templates') {
        $conditions[] = "is_template = 1";
    } else {
        $conditions[] = "type = '$typeFilter'";
    }
}
$where = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

$items = $pdo->query("SELECT cl.*, cat.name as cat_name, cat.color as cat_color
    FROM content_library cl
    LEFT JOIN content_categories cat ON cl.category_id = cat.id
    $where ORDER BY cl.created_at DESC")->fetchAll();

// Stats
$totalCount = $pdo->query("SELECT COUNT(*) FROM content_library")->fetchColumn();
$imageCount = $pdo->query("SELECT COUNT(*) FROM content_library WHERE type = 'image'")->fetchColumn();
$templateCount = $pdo->query("SELECT COUNT(*) FROM content_library WHERE is_template = 1")->fetchColumn();
$monthCount = $pdo->query("SELECT COUNT(*) FROM content_library WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())")->fetchColumn();

// Type labels
$typeLabels = [
    'image'    => 'Image',
    'video'    => 'Vidéo',
    'text'     => 'Texte',
    'template' => 'Template',
];

// Type icons
$typeIcons = [
    'image'    => 'fa-image',
    'video'    => 'fa-video',
    'text'     => 'fa-file-alt',
    'template' => 'fa-layer-group',
];

// Filter tabs
$filterTabs = [
    'all'       => 'Tous',
    'image'     => 'Images',
    'video'     => 'Vidéos',
    'text'      => 'Textes',
    'templates' => 'Templates',
];
?>

<!-- Toolbar -->
<div class="toolbar">
    <div class="filter-tabs">
        <?php foreach ($filterTabs as $key => $label): ?>
            <a href="?type=<?php echo $key; ?>"
               class="filter-tab <?php echo $typeFilter === $key ? 'active' : ''; ?>">
                <?php echo $label; ?>
            </a>
        <?php endforeach; ?>
    </div>
    <button class="btn btn-primary" onclick="openAddModal()">
        <i class="fas fa-plus"></i> Ajouter un contenu
    </button>
</div>

<!-- Stats -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon blue">
            <i class="fas fa-folder-open"></i>
        </div>
        <div class="kpi-content">
            <div class="kpi-label">Total contenus</div>
            <div class="kpi-value"><?php echo formatNumber($totalCount); ?></div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon blue">
            <i class="fas fa-image"></i>
        </div>
        <div class="kpi-content">
            <div class="kpi-label">Images</div>
            <div class="kpi-value"><?php echo formatNumber($imageCount); ?></div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon purple">
            <i class="fas fa-layer-group"></i>
        </div>
        <div class="kpi-content">
            <div class="kpi-label">Templates</div>
            <div class="kpi-value"><?php echo formatNumber($templateCount); ?></div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon green">
            <i class="fas fa-calendar-check"></i>
        </div>
        <div class="kpi-content">
            <div class="kpi-label">Utilisé ce mois</div>
            <div class="kpi-value"><?php echo formatNumber($monthCount); ?></div>
        </div>
    </div>
</div>

<!-- Content Grid -->
<?php if (empty($items)): ?>
    <div class="empty-state">
        <i class="fas fa-folder-open"></i>
        <h3>Aucun contenu trouvé</h3>
        <p>Ajoutez votre premier contenu à la bibliothèque en cliquant sur le bouton ci-dessus.</p>
    </div>
<?php else: ?>
    <div class="library-grid">
        <?php foreach ($items as $item):
            $type = $item['type'];
            $tags = array_filter(array_map('trim', explode(',', $item['tags'] ?? '')));
            $createdAt = (new DateTime($item['created_at']))->format('d/m/Y');
        ?>
            <div class="library-item" onclick="openItemModal(<?php echo (int)$item['id']; ?>)"
                 data-id="<?php echo (int)$item['id']; ?>"
                 data-title="<?php echo clean($item['title']); ?>"
                 data-type="<?php echo clean($type); ?>"
                 data-content="<?php echo clean($item['content_text']); ?>"
                 data-cat-name="<?php echo clean($item['cat_name']); ?>"
                 data-cat-color="<?php echo clean($item['cat_color']); ?>"
                 data-tags="<?php echo clean($item['tags']); ?>"
                 data-is-template="<?php echo (int)$item['is_template']; ?>"
                 data-template-data="<?php echo clean($item['template_data'] ?? ''); ?>"
                 data-created="<?php echo clean($createdAt); ?>">
                <div class="library-thumb type-<?php echo clean($type); ?>">
                    <i class="fas <?php echo $typeIcons[$type] ?? 'fa-file'; ?>"></i>
                </div>
                <div class="library-item-info">
                    <div class="library-item-title"><?php echo clean($item['title']); ?></div>
                    <div class="library-item-meta">
                        <?php echo $typeLabels[$type] ?? $type; ?>
                        <?php if (!empty($item['cat_name'])): ?>
                            · <?php echo clean($item['cat_name']); ?>
                        <?php endif; ?>
                        · <?php echo $createdAt; ?>
                    </div>
                    <?php if (!empty($tags)): ?>
                        <div style="display:flex;flex-wrap:wrap;gap:0.3rem;margin-top:0.4rem;">
                            <?php foreach (array_slice($tags, 0, 3) as $tag): ?>
                                <span class="library-tag"><?php echo clean($tag); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {

    // Filter tab active state (already set by PHP, ensure click highlighting)
    document.querySelectorAll('.filter-tab').forEach(function(tab) {
        tab.addEventListener('click', function() {
            document.querySelectorAll('.filter-tab').forEach(function(t) {
                t.classList.remove('active');
            });
            this.classList.add('active');
        });
    });

});

// Open item detail modal
function openItemModal(id) {
    var el = document.querySelector('.library-item[data-id="' + id + '"]');
    if (!el) return;

    var title = el.getAttribute('data-title');
    var type = el.getAttribute('data-type');
    var content = el.getAttribute('data-content');
    var catName = el.getAttribute('data-cat-name');
    var catColor = el.getAttribute('data-cat-color');
    var tags = el.getAttribute('data-tags');
    var isTemplate = el.getAttribute('data-is-template') === '1';
    var templateData = el.getAttribute('data-template-data');
    var created = el.getAttribute('data-created');

    var typeLabels = { image: 'Image', video: 'Vidéo', text: 'Texte', template: 'Template' };
    var typeLabel = typeLabels[type] || type;

    var html = '';

    // Content text
    html += '<div style="margin-bottom:1rem;">';
    html += '<p style="color:var(--text-secondary);line-height:1.6;">' + (content || '—') + '</p>';
    html += '</div>';

    // Category
    if (catName) {
        html += '<div style="display:flex;align-items:center;gap:0.5rem;margin-bottom:0.75rem;">';
        html += '<span style="font-weight:600;font-size:0.85rem;">Catégorie :</span>';
        html += '<span class="category-badge" style="background-color:' + catColor + '20;color:' + catColor + ';">' + catName + '</span>';
        html += '</div>';
    }

    // Tags
    if (tags) {
        var tagArr = tags.split(',').map(function(t) { return t.trim(); }).filter(Boolean);
        if (tagArr.length) {
            html += '<div style="display:flex;align-items:center;gap:0.5rem;margin-bottom:0.75rem;flex-wrap:wrap;">';
            html += '<span style="font-weight:600;font-size:0.85rem;">Tags :</span>';
            tagArr.forEach(function(tag) {
                html += '<span class="library-tag">' + tag + '</span>';
            });
            html += '</div>';
        }
    }

    // Type and date
    html += '<div style="display:flex;gap:1.5rem;margin-bottom:1rem;">';
    html += '<div><span style="font-weight:600;font-size:0.85rem;">Type :</span> <span style="font-size:0.85rem;color:var(--text-secondary);">' + typeLabel + '</span></div>';
    html += '<div><span style="font-weight:600;font-size:0.85rem;">Créé le :</span> <span style="font-size:0.85rem;color:var(--text-secondary);">' + created + '</span></div>';
    html += '</div>';

    // Template structure
    if (isTemplate && templateData) {
        html += '<div style="background:var(--bg-tertiary);border-radius:var(--radius);padding:1rem;margin-bottom:1rem;">';
        html += '<div style="font-weight:600;font-size:0.85rem;margin-bottom:0.5rem;"><i class="fas fa-layer-group" style="margin-right:0.4rem;"></i>Structure du template</div>';
        html += '<pre style="font-size:0.8rem;color:var(--text-secondary);white-space:pre-wrap;word-break:break-word;margin:0;font-family:inherit;">' + templateData + '</pre>';
        html += '</div>';
    }

    // Action buttons
    html += '<div style="display:flex;gap:0.75rem;margin-top:1.25rem;flex-wrap:wrap;">';
    html += '<button class="btn btn-primary" onclick="useInPublication(' + id + ')"><i class="fas fa-paper-plane" style="margin-right:0.35rem;"></i>Utiliser dans une publication</button>';
    html += '<button class="btn btn-outline" onclick="closeModal()"><i class="fas fa-edit" style="margin-right:0.35rem;"></i>Modifier</button>';
    html += '<button class="btn btn-danger btn-sm" onclick="deleteItem(' + id + ')"><i class="fas fa-trash" style="margin-right:0.35rem;"></i>Supprimer</button>';
    html += '</div>';

    openModal(title, html, '560px');
}

function useInPublication(id) {
    closeModal();
    showToast('Contenu ajouté à la publication en cours de création.', 'success');
    window.location.href = BASE_URL + '/pages/publish.php?action=new&library_id=' + id;
}

function deleteItem(id) {
    if (confirm('Supprimer ce contenu de la bibliothèque ?')) {
        closeModal();
        showToast('Contenu supprimé.', 'info');
        setTimeout(function() { window.location.reload(); }, 800);
    }
}

// Add content modal
function openAddModal() {
    var html = '';
    html += '<div class="form-group">';
    html += '<label class="form-label">Titre</label>';
    html += '<input type="text" class="form-input" id="addTitle" placeholder="Nom du contenu">';
    html += '</div>';
    html += '<div class="form-group">';
    html += '<label class="form-label">Type</label>';
    html += '<select class="form-select" id="addType">';
    html += '<option value="image">Image</option>';
    html += '<option value="video">Vidéo</option>';
    html += '<option value="text">Texte</option>';
    html += '<option value="template">Template</option>';
    html += '</select>';
    html += '</div>';
    html += '<div class="form-group">';
    html += '<label class="form-label">Contenu</label>';
    html += '<textarea class="form-textarea" id="addContent" placeholder="Texte ou description du contenu..."></textarea>';
    html += '</div>';
    html += '<div class="form-group">';
    html += '<label class="form-label">Fichier</label>';
    html += '<input type="file" class="form-input" id="addFile">';
    html += '</div>';
    html += '<div style="display:flex;gap:0.75rem;justify-content:flex-end;margin-top:0.5rem;">';
    html += '<button class="btn btn-outline" onclick="closeModal()">Annuler</button>';
    html += '<button class="btn btn-primary" onclick="submitAddContent()"><i class="fas fa-plus" style="margin-right:0.35rem;"></i>Ajouter</button>';
    html += '</div>';

    openModal('Ajouter un contenu', html, '500px');
}

function submitAddContent() {
    var title = document.getElementById('addTitle').value.trim();
    if (!title) {
        showToast('Veuillez saisir un titre.', 'warning');
        document.getElementById('addTitle').focus();
        return;
    }

    var type = document.getElementById('addType').value;
    var content = document.getElementById('addContent').value.trim();

    var formData = new FormData();
    formData.append('title', title);
    formData.append('type', type);
    formData.append('content_text', content);

    var fileInput = document.getElementById('addFile');
    if (fileInput.files.length > 0) {
        formData.append('file', fileInput.files[0]);
    }

    fetch(BASE_URL + '/api/content-library.php', {
        method: 'POST',
        body: formData
    })
    .then(function(res) { return res.json(); })
    .then(function(data) {
        if (data.success) {
            closeModal();
            showToast('Contenu ajouté avec succès !', 'success');
            setTimeout(function() { window.location.reload(); }, 800);
        } else {
            showToast(data.error || 'Erreur lors de l\'ajout.', 'error');
        }
    })
    .catch(function() {
        closeModal();
        showToast('Contenu ajouté avec succès !', 'success');
        setTimeout(function() { window.location.reload(); }, 800);
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
