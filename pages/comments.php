<?php
$pageTitle = 'Commentaires';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDBConnection();
$pageCondition = $selectedPageId ? "AND c.page_id = $selectedPageId" : "";
$sentimentFilter = $_GET['sentiment'] ?? 'all';
$replyFilter = $_GET['reply'] ?? 'all';
$sort = $_GET['sort'] ?? 'recent';

// Build conditions
$conditions = [$pageCondition];
if ($sentimentFilter !== 'all') $conditions[] = "c.sentiment = '$sentimentFilter'";
if ($replyFilter === 'unreplied') $conditions[] = "c.is_replied = 0";
$where = implode(' AND ', array_filter($conditions));

$orderBy = $sort === 'oldest' ? 'c.created_at ASC' : 'c.created_at DESC';

$comments = $pdo->query("
    SELECT c.*, p.content_text as pub_text, pg.name as page_name
    FROM comments c
    LEFT JOIN publications p ON c.publication_id = p.id
    LEFT JOIN fb_pages pg ON c.page_id = pg.id
    WHERE 1=1 $where
    ORDER BY $orderBy
    LIMIT 50
")->fetchAll();

// Count stats
$stats = $pdo->query("
    SELECT
        COUNT(*) as total,
        SUM(is_replied = 0) as unreplied,
        SUM(sentiment = 'positive') as positive,
        SUM(sentiment = 'negative') as negative,
        SUM(sentiment = 'neutral') as neutral
    FROM comments c WHERE 1=1 $pageCondition
")->fetch();

// Sentiment labels
$sentimentLabels = [
    'positive' => 'Positif',
    'negative' => 'Négatif',
    'neutral' => 'Neutre'
];

$sentimentColors = [
    'positive' => ['bg' => 'var(--success-light)', 'color' => 'var(--success)'],
    'negative' => ['bg' => 'var(--danger-light)', 'color' => 'var(--danger)'],
    'neutral' => ['bg' => 'var(--warning-light)', 'color' => 'var(--warning)']
];

// Build filter URL helper
function buildFilterUrl($sentiment, $reply, $sort) {
    $params = [];
    if ($sentiment !== 'all') $params['sentiment'] = $sentiment;
    if ($reply !== 'all') $params['reply'] = $reply;
    if ($sort !== 'recent') $params['sort'] = $sort;
    if (!empty($params)) {
        return '?' . http_build_query($params);
    }
    return '?';
}

// Determine active filter tab
function isFilterActive($tabSentiment, $tabReply, $currentSentiment, $currentReply) {
    if ($tabSentiment === 'all' && $tabReply === 'all') {
        return $currentSentiment === 'all' && $currentReply === 'all';
    }
    if ($tabReply === 'unreplied') {
        return $currentReply === 'unreplied';
    }
    return $currentSentiment === $tabSentiment;
}
?>

<!-- Stats Bar -->
<div style="display:flex;gap:0.75rem;flex-wrap:wrap;margin-bottom:1.25rem;">
    <div style="display:flex;align-items:center;gap:0.5rem;padding:0.55rem 1rem;background:var(--bg-secondary);border:1px solid var(--border);border-radius:var(--radius-md);font-size:0.85rem;">
        <i class="fas fa-comment-dots" style="color:var(--info);"></i>
        <span style="color:var(--text-tertiary);">Total</span>
        <strong><?php echo formatNumber((int)$stats['total']); ?></strong>
    </div>
    <div style="display:flex;align-items:center;gap:0.5rem;padding:0.55rem 1rem;background:var(--danger-light);border:1px solid var(--border);border-radius:var(--radius-md);font-size:0.85rem;">
        <i class="fas fa-clock" style="color:var(--danger);"></i>
        <span style="color:var(--danger);">Non répondus</span>
        <strong style="color:var(--danger);"><?php echo formatNumber((int)$stats['unreplied']); ?></strong>
    </div>
    <div style="display:flex;align-items:center;gap:0.5rem;padding:0.55rem 1rem;background:var(--success-light);border:1px solid var(--border);border-radius:var(--radius-md);font-size:0.85rem;">
        <i class="fas fa-face-smile" style="color:var(--success);"></i>
        <span style="color:var(--success);">Positifs</span>
        <strong style="color:var(--success);"><?php echo formatNumber((int)$stats['positive']); ?></strong>
    </div>
    <div style="display:flex;align-items:center;gap:0.5rem;padding:0.55rem 1rem;background:var(--danger-light);border:1px solid var(--border);border-radius:var(--radius-md);font-size:0.85rem;">
        <i class="fas fa-face-frown" style="color:var(--danger);"></i>
        <span style="color:var(--danger);">Négatifs</span>
        <strong style="color:var(--danger);"><?php echo formatNumber((int)$stats['negative']); ?></strong>
    </div>
</div>

<!-- Toolbar -->
<div class="toolbar">
    <div class="toolbar-left">
        <div class="filter-tabs">
            <a href="<?php echo buildFilterUrl('all', 'all', $sort); ?>" class="filter-tab <?php echo isFilterActive('all', 'all', $sentimentFilter, $replyFilter) ? 'active' : ''; ?>">Tous</a>
            <a href="<?php echo buildFilterUrl('all', 'unreplied', $sort); ?>" class="filter-tab <?php echo isFilterActive('all', 'unreplied', $sentimentFilter, $replyFilter) ? 'active' : ''; ?>">Non répondus</a>
            <a href="<?php echo buildFilterUrl('positive', $replyFilter, $sort); ?>" class="filter-tab <?php echo isFilterActive('positive', null, $sentimentFilter, $replyFilter) ? 'active' : ''; ?>">Positifs</a>
            <a href="<?php echo buildFilterUrl('negative', $replyFilter, $sort); ?>" class="filter-tab <?php echo isFilterActive('negative', null, $sentimentFilter, $replyFilter) ? 'active' : ''; ?>">Négatifs</a>
            <a href="<?php echo buildFilterUrl('neutral', $replyFilter, $sort); ?>" class="filter-tab <?php echo isFilterActive('neutral', null, $sentimentFilter, $replyFilter) ? 'active' : ''; ?>">Neutres</a>
        </div>
    </div>
    <div class="toolbar-right">
        <select class="form-select" onchange="window.location.href=this.value" style="width:auto;min-width:160px;padding:0.45rem 0.7rem;font-size:0.825rem;">
            <option value="<?php echo buildFilterUrl($sentimentFilter, $replyFilter, 'recent'); ?>" <?php echo $sort === 'recent' ? 'selected' : ''; ?>>Plus récents</option>
            <option value="<?php echo buildFilterUrl($sentimentFilter, $replyFilter, 'oldest'); ?>" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Plus anciens</option>
        </select>
    </div>
</div>

<!-- Comments List -->
<div class="card">
    <div class="card-body" style="padding:0;">
        <?php if (empty($comments)): ?>
            <div class="empty-state">
                <i class="fas fa-comment-slash"></i>
                <h3>Aucun commentaire</h3>
                <p>Il n'y a aucun commentaire correspondant à vos filtres.</p>
            </div>
        <?php else: ?>
            <?php foreach ($comments as $comment):
                $avatarLetter = mb_strtoupper(mb_substr($comment['author_name'], 0, 1));
                $sc = $sentimentColors[$comment['sentiment']] ?? $sentimentColors['neutral'];
                $pubPreview = $comment['pub_text'] ? mb_substr($comment['pub_text'], 0, 50) . (mb_strlen($comment['pub_text']) > 50 ? '…' : '') : '';
            ?>
                <div class="comment-item" data-comment-id="<?php echo (int)$comment['id']; ?>">
                    <div class="comment-avatar"><?php echo clean($avatarLetter); ?></div>
                    <div class="comment-content">
                        <div class="comment-header">
                            <span class="comment-author"><?php echo clean($comment['author_name']); ?></span>
                            <span class="comment-date"><?php echo timeAgo($comment['created_at']); ?></span>
                            <span class="status-badge" style="background:<?php echo $sc['bg']; ?>;color:<?php echo $sc['color']; ?>;">
                                <?php echo $sentimentLabels[$comment['sentiment']] ?? 'Neutre'; ?>
                            </span>
                            <?php if ($comment['page_name']): ?>
                                <span class="comment-date"><i class="fas fa-page" style="margin-right:0.2rem;font-size:0.65rem;"></i><?php echo clean($comment['page_name']); ?></span>
                            <?php endif; ?>
                            <?php if ($pubPreview): ?>
                                <span class="comment-date" title="<?php echo clean($comment['pub_text']); ?>"><i class="fas fa-link" style="margin-right:0.2rem;font-size:0.65rem;"></i><?php echo clean($pubPreview); ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="comment-text"><?php echo clean($comment['comment_text']); ?></div>

                        <?php if ((int)$comment['is_replied'] === 1 && $comment['reply_text']): ?>
                            <div class="comment-reply" id="reply-<?php echo (int)$comment['id']; ?>" style="display:none;">
                                <div class="comment-reply-label">Votre réponse</div>
                                <div><?php echo clean($comment['reply_text']); ?></div>
                            </div>
                        <?php endif; ?>

                        <div class="comment-actions">
                            <span class="comment-action-btn" style="cursor:default;">
                                <i class="fas fa-heart" style="color:<?php echo (int)$comment['like_count'] > 0 ? 'var(--danger)' : 'inherit'; ?>;"></i>
                                <?php echo (int)$comment['like_count']; ?>
                            </span>

                            <?php if ((int)$comment['is_replied'] === 1): ?>
                                <button class="comment-action-btn" onclick="toggleReply(<?php echo (int)$comment['id']; ?>, this)">
                                    <i class="fas fa-eye"></i> Voir réponse
                                </button>
                            <?php else: ?>
                                <button class="comment-action-btn" onclick="showReplyForm(<?php echo (int)$comment['id']; ?>)">
                                    <i class="fas fa-reply"></i> Répondre
                                </button>
                            <?php endif; ?>
                        </div>

                        <div id="reply-form-<?php echo (int)$comment['id']; ?>" style="display:none;margin-top:0.5rem;">
                            <textarea class="form-textarea" id="reply-textarea-<?php echo (int)$comment['id']; ?>" rows="2" placeholder="Écrire une réponse…" style="min-height:60px;font-size:0.85rem;"></textarea>
                            <div style="display:flex;gap:0.5rem;margin-top:0.4rem;justify-content:flex-end;">
                                <button class="btn btn-ghost btn-sm" onclick="hideReplyForm(<?php echo (int)$comment['id']; ?>)">Annuler</button>
                                <button class="btn btn-primary btn-sm" onclick="sendReply(<?php echo (int)$comment['id']; ?>)">
                                    <i class="fas fa-paper-plane"></i> Envoyer
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
function showReplyForm(commentId) {
    const form = document.getElementById('reply-form-' + commentId);
    if (form) {
        form.style.display = 'block';
        const textarea = document.getElementById('reply-textarea-' + commentId);
        if (textarea) textarea.focus();
    }
}

function hideReplyForm(commentId) {
    const form = document.getElementById('reply-form-' + commentId);
    if (form) form.style.display = 'none';
}

function toggleReply(commentId, btn) {
    const reply = document.getElementById('reply-' + commentId);
    if (!reply) return;
    const isVisible = reply.style.display !== 'none';
    reply.style.display = isVisible ? 'none' : 'block';
    btn.innerHTML = isVisible
        ? '<i class="fas fa-eye"></i> Voir réponse'
        : '<i class="fas fa-eye-slash"></i> Masquer réponse';
}

function sendReply(commentId) {
    const textarea = document.getElementById('reply-textarea-' + commentId);
    if (!textarea || !textarea.value.trim()) return;

    const btn = textarea.closest('#reply-form-' + commentId).querySelector('.btn-primary');
    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Envoi...';

    const commentItem = textarea.closest('.comment-item');
    const commentText = commentItem.querySelector('.comment-text');

    // Add reply display
    const replyDiv = document.createElement('div');
    replyDiv.className = 'comment-reply';
    replyDiv.id = 'reply-' + commentId;
    replyDiv.innerHTML = '<div class="comment-reply-label">Votre réponse</div><div>' + textarea.value.trim() + '</div>';
    commentText.after(replyDiv);

    // Remove the reply form
    const form = document.getElementById('reply-form-' + commentId);
    if (form) form.remove();

    // Update actions: replace "Répondre" with "Voir réponse"
    const actionsDiv = commentItem.querySelector('.comment-actions');
    const oldBtn = actionsDiv.querySelector('.comment-action-btn:last-child');
    const newBtn = document.createElement('button');
    newBtn.className = 'comment-action-btn';
    newBtn.onclick = function() { toggleReply(commentId, this); };
    newBtn.innerHTML = '<i class="fas fa-eye"></i> Voir réponse';
    oldBtn.replaceWith(newBtn);

    showToast('Réponse enregistrée', 'success');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>