/**
 * Calendrier éditorial - Interactions
 */
document.addEventListener('DOMContentLoaded', function() {
    // Voir les détails d'une publication dans le calendrier
    window.viewCalendarEvent = function(pubId) {
        // Recharger la page avec le modal ou ouvrir via AJAX
        fetch(BASE_URL + '/api/get-publication.php?id=' + pubId)
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    const p = data.publication;
                    const html = `
                        <div style="margin-bottom: 1rem">
                            <span class="status-badge status-${p.status}">${getStatusLabel(p.status)}</span>
                            <span style="margin-left: 0.5rem; font-size: 0.8rem; color: var(--text-tertiary)">
                                ${getTypeLabel(p.type)}
                            </span>
                        </div>
                        <p style="margin-bottom: 1rem; line-height: 1.6; color: var(--text-secondary)">${p.content_text}</p>
                        ${p.page_name ? `<p style="font-size: 0.8rem; color: var(--text-tertiary)"><i class="fas fa-page"></i> ${p.page_name}</p>` : ''}
                        ${p.scheduled_at ? `<p style="font-size: 0.8rem; color: var(--text-tertiary); margin-top: 0.5rem"><i class="fas fa-clock"></i> Planifié le ${p.scheduled_at}</p>` : ''}
                        ${p.category_name ? `<p style="font-size: 0.8rem; margin-top: 0.5rem"><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:${p.category_color};margin-right:4px"></span>${p.category_name}</p>` : ''}
                    `;
                    openModal(p.content_text.substring(0, 50) + '...', html);
                }
            })
            .catch(() => {
                showToast('Erreur lors du chargement', 'error');
            });
    };

    // Navigation clavier sur le calendrier
    document.addEventListener('keydown', function(e) {
        if (e.key === 'ArrowLeft') {
            const prev = document.querySelector('.calendar-nav-prev');
            if (prev) prev.click();
        } else if (e.key === 'ArrowRight') {
            const next = document.querySelector('.calendar-nav-next');
            if (next) next.click();
        }
    });
});