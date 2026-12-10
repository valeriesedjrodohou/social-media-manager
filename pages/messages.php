<?php
$pageTitle = 'Messages';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDBConnection();
$pageCondition = $selectedPageId ? "AND m.page_id = $selectedPageId" : "";

// Get unique conversations with latest message info
$conversations = $pdo->query("
    SELECT m.fb_conversation_id, m.sender_id, m.sender_name, m.sender_avatar,
           m.page_id, pg.name as page_name,
           MAX(m.created_at) as last_message_time,
           (SELECT message_text FROM messages m2
            WHERE m2.fb_conversation_id = m.fb_conversation_id OR (m2.sender_id = m.sender_id AND m2.page_id = m.page_id)
            ORDER BY m2.created_at DESC LIMIT 1) as last_message,
           (SELECT COUNT(*) FROM messages m3
            WHERE (m3.fb_conversation_id = m.fb_conversation_id OR (m3.sender_id = m.sender_id AND m3.page_id = m.page_id))
            AND m3.direction = 'inbound' AND m3.is_read = 0) as unread_count
    FROM messages m
    LEFT JOIN fb_pages pg ON m.page_id = pg.id
    WHERE 1=1 $pageCondition
    GROUP BY m.fb_conversation_id, m.sender_id, m.page_id
    ORDER BY last_message_time DESC
")->fetchAll();

// Build a JS-friendly data structure: all messages indexed by a composite conversation key
$allConversationMessages = [];
if (!empty($conversations)) {
    // Collect all (fb_conversation_id, sender_id, page_id) tuples
    $whereParts = [];
    foreach ($conversations as $conv) {
        $convId = $conv['fb_conversation_id'] ? "'" . addslashes($conv['fb_conversation_id']) . "'" : 'NULL';
        $senderId = $conv['sender_id'] ? "'" . addslashes($conv['sender_id']) . "'" : 'NULL';
        $pageId = (int)$conv['page_id'];
        $whereParts[] = "(fb_conversation_id <=> $convId AND sender_id <=> $senderId AND page_id = $pageId)";
    }
    $whereClause = implode(' OR ', $whereParts);

    $allMessages = $pdo->query("
        SELECT id, fb_conversation_id, sender_id, sender_name, sender_avatar,
               page_id, message_text, direction, created_at
        FROM messages
        WHERE $whereClause
        ORDER BY created_at ASC
    ")->fetchAll();

    // Group messages by conversation key
    foreach ($allMessages as $msg) {
        $key = ($msg['fb_conversation_id'] ?: '') . '|' . ($msg['sender_id'] ?: '') . '|' . $msg['page_id'];
        if (!isset($allConversationMessages[$key])) {
            $allConversationMessages[$key] = [];
        }
        $allConversationMessages[$key][] = $msg;
    }
}

// Get all messages for the first conversation (server-side default)
$firstConv = $conversations[0] ?? null;
$messages = [];
if ($firstConv) {
    $convKey = ($firstConv['fb_conversation_id'] ?: '') . '|' . ($firstConv['sender_id'] ?: '') . '|' . $firstConv['page_id'];
    $messages = $allConversationMessages[$convKey] ?? [];
}
?>

<div class="messages-layout">
    <!-- Left Column: Conversation List -->
    <div class="messages-list" id="messagesList">
        <?php if (empty($conversations)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>Aucune conversation</h3>
                <p>Les messages reçus sur vos pages apparaîtront ici.</p>
            </div>
        <?php else: ?>
            <?php foreach ($conversations as $index => $conv):
                $isUnread = (int)$conv['unread_count'] > 0;
                $isFirst = $index === 0;
                $convKey = ($conv['fb_conversation_id'] ?: '') . '|' . ($conv['sender_id'] ?: '') . '|' . $conv['page_id'];
                // Determine avatar letter: 'FB' if last message is from the page (outbound), otherwise first letter of sender
                $avatarLetter = 'FB';
                if (!empty($conv['sender_name']) && $conv['sender_name'] !== $conv['page_name']) {
                    $avatarLetter = mb_strtoupper(mb_substr($conv['sender_name'], 0, 1));
                }
                $preview = mb_strlen($conv['last_message']) > 45
                    ? mb_substr($conv['last_message'], 0, 45) . '…'
                    : $conv['last_message'];
            ?>
                <div class="message-item <?php echo $isFirst ? 'active' : ''; ?> <?php echo $isUnread ? 'unread' : ''; ?>"
                     data-conv-key="<?php echo clean($convKey); ?>"
                     data-sender-name="<?php echo clean($conv['sender_name']); ?>"
                     data-page-name="<?php echo clean($conv['page_name']); ?>"
                     data-avatar-letter="<?php echo clean($avatarLetter); ?>"
                     data-page-id="<?php echo (int)$conv['page_id']; ?>"
                     data-conversation-id="<?php echo clean($conv['fb_conversation_id'] ?? ''); ?>"
                     data-sender-id="<?php echo clean($conv['sender_id'] ?? ''); ?>"
                     onclick="openConversation(this)">
                    <div class="message-avatar" style="position:relative">
                        <?php echo clean($avatarLetter); ?>
                        <?php if ($isUnread): ?>
                            <span class="notification-dot" style="top:0;right:0;border-color:var(--bg-tertiary);background:var(--primary)"></span>
                        <?php endif; ?>
                    </div>
                    <div class="message-info">
                        <div class="message-sender"><?php echo clean($conv['sender_name']); ?></div>
                        <div class="message-preview"><?php echo clean($preview); ?></div>
                    </div>
                    <div class="message-time"><?php echo timeAgo($conv['last_message_time']); ?></div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Right Column: Conversation Detail -->
    <div class="messages-detail" id="messagesDetail">
        <?php if (empty($conversations)): ?>
            <div class="empty-state">
                <i class="fas fa-comments"></i>
                <h3>Sélectionnez une conversation</h3>
                <p>Choisissez une conversation dans la liste pour afficher les messages.</p>
            </div>
        <?php else: ?>
            <!-- Detail Header -->
            <div class="messages-detail-header" id="detailHeader">
                <div class="message-avatar" id="detailAvatar"><?php echo clean($firstConv['sender_name'] !== $firstConv['page_name'] ? mb_strtoupper(mb_substr($firstConv['sender_name'], 0, 1)) : 'FB'); ?></div>
                <div>
                    <h3 id="detailSenderName"><?php echo clean($firstConv['sender_name']); ?></h3>
                    <span id="detailPageName"><?php echo clean($firstConv['page_name']); ?></span>
                </div>
            </div>

            <!-- Messages Body -->
            <div class="messages-body" id="messagesBody">
                <?php
                $lastDate = null;
                foreach ($messages as $msg):
                    $msgDate = (new DateTime($msg['created_at']))->format('Y-m-d');
                    $displayDate = (new DateTime($msg['created_at']))->format('d/m/Y');
                    $today = (new DateTime())->format('Y-m-d');
                    $yesterday = (new DateTime('-1 day'))->format('Y-m-d');
                    if ($msgDate === $today) {
                        $displayDate = "Aujourd'hui";
                    } elseif ($msgDate === $yesterday) {
                        $displayDate = 'Hier';
                    } else {
                        $displayDate = getFrenchDay($msg['created_at']) . ' ' . (new DateTime($msg['created_at']))->format('d') . ' ' . getFrenchMonth((new DateTime($msg['created_at']))->format('n'));
                    }
                    $formattedTime = (new DateTime($msg['created_at']))->format('H:i');
                ?>
                    <?php if ($msgDate !== $lastDate): ?>
                        <div class="message-time" style="align-self:center;font-size:0.72rem;background:var(--bg-tertiary);padding:0.2rem 0.75rem;border-radius:999px;margin:0.25rem 0"><?php echo $displayDate; ?></div>
                    <?php endif; ?>
                    <div class="msg-bubble <?php echo clean($msg['direction']); ?>">
                        <?php echo clean($msg['message_text']); ?>
                        <div class="msg-time"><?php echo $formattedTime; ?></div>
                    </div>
                    <?php $lastDate = $msgDate; ?>
                <?php endforeach; ?>
            </div>

            <!-- Input Area -->
            <div class="messages-input" id="messagesInput">
                <textarea id="replyText" placeholder="Écrire un message…" rows="1"></textarea>
                <button class="btn btn-primary" onclick="sendMessage()" id="sendBtn">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// ===== ALL CONVERSATION MESSAGES (from PHP) =====
const allMessagesData = <?php echo json_encode($allConversationMessages, JSON_UNESCAPED_UNICODE); ?>;

// ===== FORMAT TIME FOR BUBBLES =====
function formatMsgTime(dateStr) {
    const d = new Date(dateStr);
    return d.getHours().toString().padStart(2, '0') + ':' + d.getMinutes().toString().padStart(2, '0');
}

// ===== FORMAT DATE SEPARATOR =====
function formatDateSeparator(dateStr) {
    const d = new Date(dateStr);
    const today = new Date();
    const yesterday = new Date(today);
    yesterday.setDate(yesterday.getDate() - 1);

    const dDate = d.toISOString().split('T')[0];
    const tDate = today.toISOString().split('T')[0];
    const yDate = yesterday.toISOString().split('T')[0];

    if (dDate === tDate) return "Aujourd'hui";
    if (dDate === yDate) return 'Hier';

    const days = ['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'];
    const months = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
                    'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
    return days[d.getDay()] + ' ' + d.getDate() + ' ' + months[d.getMonth()];
}

// ===== OPEN CONVERSATION =====
function openConversation(el) {
    // Update active class in list
    document.querySelectorAll('.message-item').forEach(item => item.classList.remove('active'));
    el.classList.add('active');
    el.classList.remove('unread');

    // Remove unread dot
    const dot = el.querySelector('.notification-dot');
    if (dot) dot.remove();

    const convKey = el.dataset.convKey;
    const senderName = el.dataset.senderName;
    const pageName = el.dataset.pageName;
    const avatarLetter = el.dataset.avatarLetter;
    const pageId = el.dataset.pageId;
    const conversationId = el.dataset.conversationId;
    const senderId = el.dataset.senderId;

    // Update header
    document.getElementById('detailAvatar').textContent = avatarLetter;
    document.getElementById('detailSenderName').textContent = senderName;
    document.getElementById('detailPageName').textContent = pageName;

    // Get messages for this conversation
    const msgs = allMessagesData[convKey] || [];
    renderMessages(msgs);

    // Mark as read via AJAX (fire and forget)
    markAsRead(conversationId, senderId, pageId);
}

// ===== RENDER MESSAGES IN DETAIL PANEL =====
function renderMessages(msgs) {
    const body = document.getElementById('messagesBody');
    body.innerHTML = '';

    if (msgs.length === 0) {
        body.innerHTML = '<div class="empty-state"><i class="fas fa-comment-slash"></i><h3>Aucun message</h3><p>Aucun message dans cette conversation.</p></div>';
        return;
    }

    let lastDate = null;
    msgs.forEach(msg => {
        const msgDate = msg.created_at.split(' ')[0];
        if (msgDate !== lastDate) {
            const sep = document.createElement('div');
            sep.className = 'message-time';
            sep.style.cssText = 'align-self:center;font-size:0.72rem;background:var(--bg-tertiary);padding:0.2rem 0.75rem;border-radius:999px;margin:0.25rem 0';
            sep.textContent = formatDateSeparator(msg.created_at);
            body.appendChild(sep);
            lastDate = msgDate;
        }

        const bubble = document.createElement('div');
        bubble.className = 'msg-bubble ' + msg.direction;

        const textNode = document.createTextNode(msg.message_text);
        bubble.appendChild(textNode);

        const timeDiv = document.createElement('div');
        timeDiv.className = 'msg-time';
        timeDiv.textContent = formatMsgTime(msg.created_at);
        bubble.appendChild(timeDiv);

        body.appendChild(bubble);
    });

    // Scroll to bottom
    body.scrollTop = body.scrollHeight;
}

// ===== MARK AS READ (AJAX) =====
function markAsRead(conversationId, senderId, pageId) {
    const formData = new FormData();
    formData.append('conversation_id', conversationId);
    formData.append('sender_id', senderId);
    formData.append('page_id', pageId);

    fetch(BASE_URL + '/api/messages/mark-read.php', {
        method: 'POST',
        body: formData
    }).catch(() => {});
}

// ===== SEND MESSAGE =====
function sendMessage() {
    const textarea = document.getElementById('replyText');
    const text = textarea.value.trim();
    if (!text) return;

    // Show sending state
    const btn = document.getElementById('sendBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    // Append optimistic outbound bubble
    const body = document.getElementById('messagesBody');
    const bubble = document.createElement('div');
    bubble.className = 'msg-bubble outbound';
    bubble.textContent = text;

    const timeDiv = document.createElement('div');
    timeDiv.className = 'msg-time';
    const now = new Date();
    timeDiv.textContent = now.getHours().toString().padStart(2, '0') + ':' + now.getMinutes().toString().padStart(2, '0');
    bubble.appendChild(timeDiv);

    body.appendChild(bubble);
    body.scrollTop = body.scrollHeight;

    // Reset input
    textarea.value = '';
    textarea.style.height = 'auto';

    // Simulate sending
    setTimeout(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-paper-plane"></i>';
        showToast('Message envoyé avec succès', 'success');
    }, 600);
}

// ===== TEXTAREA AUTO-RESIZE & ENTER TO SEND =====
document.addEventListener('DOMContentLoaded', function() {
    const textarea = document.getElementById('replyText');
    if (!textarea) return;

    textarea.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 120) + 'px';
    });

    textarea.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    // Scroll messages body to bottom on load
    const body = document.getElementById('messagesBody');
    if (body) body.scrollTop = body.scrollHeight;
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>